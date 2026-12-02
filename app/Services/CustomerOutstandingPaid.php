<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customer-side `paid` building blocks, shared so the collection, PDC and
 * payment controllers stop disagreeing (2026-10-07).
 *
 * Two independent sources can allocate against an invoice_outstanding row:
 *
 *  1. Collections (web receipts, app/van receipts, advance allocations,
 *     PartyOffset) -- collectionSideOnto().
 *     Also credit allocations (customer_credit_allocation, 2026-11-11):
 *     a credit note / sales return settled against an invoice with no
 *     receipt -- creditAllocationOnto().
 *  2. Customer Refund, entered from Payments: accounts_payment rows with
 *     account_type='Customer', allocations in accounts_payment_allocation
 *     -- customerRefundOnto().
 *
 * Previously each side recomputed `paid` from ITS OWN allocations only, so
 * whichever ran last silently wiped the other's contribution: a refunded
 * advance lost its refund the next time a receipt touched it, and a refund
 * overwrote what receipts had already allocated. Now:
 *
 *  - collection-side recalculations add customerRefundOnto() to their own
 *    formula (whatever that formula is for the row type), and
 *  - the Payments side applies only the CHANGE in its own allocation to the
 *    stored paid (it can't know which collection formula applies to a
 *    given row type, so it must not recompute the collection part).
 */
class CustomerOutstandingPaid
{
    /**
     * Collections allocated ONTO an invoice (same four sums as
     * CustomerGroupController::recalculateInvoicePaidFromAllocations()).
     */
    public static function collectionSideOnto($invoiceOutstandingId): float
    {
        $webSum = (float) DB::table('cheque_collection_detail as ccd')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('ccd.invoice_id', $invoiceOutstandingId)
            ->where('ccm.status', 2)
            ->whereNull('ccm.deleted_at')
            ->whereNull('ccd.deleted_at')
            ->sum('ccd.amount');

        $appSum = (float) DB::table('sales_payment_collection as pc')
            ->join('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
            ->where('pc.invoice_outstanding_id', $invoiceOutstandingId)
            ->whereNull('pc.deleted_at')
            ->where(function ($q) {
                $q->whereNull('pc.collection_type')
                  ->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
            })
            ->where('pcm.status', 2)
            ->whereNull('pcm.deleted_at')
            // employee receipts: invoice_outstanding_id holds an emp_outstanding.id
            ->where(function ($q) {
                $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
            })
            ->sum('pc.amount');

        $advanceAllocSum = (float) DB::table('sales_payment_collection')
            ->where('invoice_outstanding_id', $invoiceOutstandingId)
            ->where('collection_type', 'Advance Allocation')
            ->whereNull('deleted_at')
            ->sum('amount');

        $partyOffsetSum = (float) DB::table('sales_payment_collection')
            ->where('invoice_outstanding_id', $invoiceOutstandingId)
            ->where('collection_type', 'PartyOffset')
            ->whereNull('deleted_at')
            ->sum('amount');

        return $webSum + $appSum + $advanceAllocSum + $partyOffsetSum + self::creditAllocationOnto($invoiceOutstandingId)
            + self::fxDifferenceOnto($invoiceOutstandingId);
    }

    /**
     * (2026-11-18) exchange difference closed on a foreign-currency invoice (+ loss: the part the receipt left open,
     * - gain: the part it paid over). One made on a receipt counts while that receipt stands (as its allocation does).
     */
    public static function fxDifferenceOnto($invoiceOutstandingId): float
    {
        static $hasTable = null;
        if ($hasTable === null) {
            $hasTable = Schema::hasTable('fx_settlements');
        }
        if (!$hasTable) {
            return 0.0;
        }
        return (float) DB::table('fx_settlements as f')
            ->leftJoin('cheque_collection_master as ccm', 'ccm.id', '=', 'f.receipt_master_id')
            ->where('f.invoice_outstanding_id', $invoiceOutstandingId)
            ->where('f.status', 1)
            ->where(fn ($q) => $q->whereNull('f.receipt_master_id')->orWhere(fn ($w) => $w->where('ccm.status', 2)->whereNull('ccm.deleted_at')))
            ->sum('f.amount');
    }

    /**
     * Credit allocations (2026-11-11), signed like the row: + onto an
     * invoice (target), - onto the credit it came from (source). Only
     * active rows. Returns 0 until the table exists, so deploying the code
     * before the SQL can't break any recalculation.
     */
    public static function creditAllocationOnto($invoiceOutstandingId): float
    {
        static $hasTable = null;
        if ($hasTable === null) {
            $hasTable = Schema::hasTable('customer_credit_allocation');
        }
        if (!$hasTable) {
            return 0.0;
        }

        $row = DB::table('customer_credit_allocation')
            ->where('status', 1)
            ->where(fn($q) => $q->where('target_id', $invoiceOutstandingId)->orWhere('source_id', $invoiceOutstandingId))
            ->selectRaw('COALESCE(SUM(CASE WHEN target_id = ? THEN amount ELSE 0 END), 0) AS onto, COALESCE(SUM(CASE WHEN source_id = ? THEN amount ELSE 0 END), 0) AS outof', [$invoiceOutstandingId, $invoiceOutstandingId])
            ->first();

        return (float) $row->onto - (float) $row->outof;
    }

    /**
     * Customer Refund allocations ONTO a customer row (signed like the row:
     * negative for a refunded advance/receipt/return). Only live refunds:
     * accounts_payment status 2, account_type 'Customer', not deleted.
     */
    public static function customerRefundOnto($invoiceOutstandingId): float
    {
        return (float) DB::table('accounts_payment_allocation as apa')
            ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->where('apa.transaction_id', $invoiceOutstandingId)
            ->whereNull('apa.deleted_at')
            ->where(fn($q) => $q->whereNull('apa.funding_source_type')->orWhere('apa.funding_source_type', 'accounts_payment'))
            ->where('ap.account_type', 'Customer')
            ->where('ap.status', 2)
            ->whereNull('ap.deleted_at')
            ->sum('apa.paid_amount');
    }

    /** Invoice-type row: collections onto it + customer refunds onto it. */
    public static function invoiceRow($invoiceOutstandingId, int $decimals = 3): float
    {
        return round(self::collectionSideOnto($invoiceOutstandingId) + self::customerRefundOnto($invoiceOutstandingId), $decimals);
    }
}
