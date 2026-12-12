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

    /**
     * Any customer row. Invoice-type rows: collections onto it + customer refunds onto it.
     * (2026-12-06) A receipt's own credit row (invoice_type 'Receipt') also counts what the receipt itself applied,
     * see receiptOwnApplied(); before, it counted only uses by other documents, so a receipt that kept an excess
     * open lost its own applied part the moment that excess was used (it then showed more open credit than left).
     */
    /**
     * (2026-12-12) invoiceRow() for many rows at once: the same sums, each one query for all the ids (grouped by
     * row) instead of about nine queries per row. Used by a receipt that pays many invoices (cheque collection of
     * company 18: 2,900 queries, 6 s for one receipt). Keep every clause identical to the per-row functions above;
     * receipt credit rows (invoice_type 'Receipt') still go through receiptOwnApplied() one by one.
     * Returns [id => paid].
     */
    public static function invoiceRows(array $ids, int $decimals = 3): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($ids))));
        if (!$ids) return [];
        $sum = array_fill_keys($ids, 0.0);
        $add = function ($rows) use (&$sum) {
            foreach ($rows as $id => $v) if (array_key_exists((int) $id, $sum)) $sum[(int) $id] += (float) $v;
        };
        foreach (array_chunk($ids, 500) as $chunk) {
            // collectionSideOnto(): web receipts
            $add(DB::table('cheque_collection_detail as ccd')
                ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
                ->whereIn('ccd.invoice_id', $chunk)
                ->where('ccm.status', 2)->whereNull('ccm.deleted_at')->whereNull('ccd.deleted_at')
                ->groupBy('ccd.invoice_id')->selectRaw('ccd.invoice_id AS k, SUM(ccd.amount) AS v')->pluck('v', 'k'));
            // app receipts
            $add(DB::table('sales_payment_collection as pc')
                ->join('payment_collection_master as pcm', 'pcm.id', '=', 'pc.master_id')
                ->whereIn('pc.invoice_outstanding_id', $chunk)
                ->whereNull('pc.deleted_at')
                ->where(function ($q) {
                    $q->whereNull('pc.collection_type')->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']);
                })
                ->where('pcm.status', 2)->whereNull('pcm.deleted_at')
                ->where(function ($q) {
                    $q->whereNull('pcm.account_type')->orWhere('pcm.account_type', '!=', 'Employee');
                })
                ->groupBy('pc.invoice_outstanding_id')->selectRaw('pc.invoice_outstanding_id AS k, SUM(pc.amount) AS v')->pluck('v', 'k'));
            // advance allocations + party offsets
            $add(DB::table('sales_payment_collection')
                ->whereIn('invoice_outstanding_id', $chunk)
                ->whereIn('collection_type', ['Advance Allocation', 'PartyOffset'])
                ->whereNull('deleted_at')
                ->groupBy('invoice_outstanding_id')->selectRaw('invoice_outstanding_id AS k, SUM(amount) AS v')->pluck('v', 'k'));
            // creditAllocationOnto()
            if (Schema::hasTable('customer_credit_allocation')) {
                $add(DB::table('customer_credit_allocation')->where('status', 1)->whereIn('target_id', $chunk)
                    ->groupBy('target_id')->selectRaw('target_id AS k, SUM(amount) AS v')->pluck('v', 'k'));
                $add(DB::table('customer_credit_allocation')->where('status', 1)->whereIn('source_id', $chunk)
                    ->groupBy('source_id')->selectRaw('source_id AS k, -SUM(amount) AS v')->pluck('v', 'k'));
            }
            // fxDifferenceOnto()
            if (Schema::hasTable('fx_settlements')) {
                $add(DB::table('fx_settlements as f')
                    ->leftJoin('cheque_collection_master as ccm', 'ccm.id', '=', 'f.receipt_master_id')
                    ->whereIn('f.invoice_outstanding_id', $chunk)
                    ->where('f.status', 1)
                    ->where(fn ($q) => $q->whereNull('f.receipt_master_id')->orWhere(fn ($w) => $w->where('ccm.status', 2)->whereNull('ccm.deleted_at')))
                    ->groupBy('f.invoice_outstanding_id')->selectRaw('f.invoice_outstanding_id AS k, SUM(f.amount) AS v')->pluck('v', 'k'));
            }
            // customerRefundOnto()
            $add(DB::table('accounts_payment_allocation as apa')
                ->join('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
                ->whereIn('apa.transaction_id', $chunk)
                ->whereNull('apa.deleted_at')
                ->where(fn ($q) => $q->whereNull('apa.funding_source_type')->orWhere('apa.funding_source_type', 'accounts_payment'))
                ->where('ap.account_type', 'Customer')->where('ap.status', 2)->whereNull('ap.deleted_at')
                ->groupBy('apa.transaction_id')->selectRaw('apa.transaction_id AS k, SUM(apa.paid_amount) AS v')->pluck('v', 'k'));
            // a receipt's own credit row: + what the receipt itself applied
            foreach (DB::table('invoice_outstanding')->whereIn('id', $chunk)->where('invoice_type', 'Receipt')
                         ->get(['id', 'invoice_type', 'master_id', 'invoice_no', 'store_id', 'reference', 'ccd_id']) as $row) {
                $own = self::receiptOwnApplied($row);
                if ($own !== null) $sum[(int) $row->id] += $own;
            }
        }
        return array_map(fn ($v) => round($v, $decimals), $sum);
    }

    public static function invoiceRow($invoiceOutstandingId, int $decimals = 3): float
    {
        $onto = self::collectionSideOnto($invoiceOutstandingId) + self::customerRefundOnto($invoiceOutstandingId);
        $row = DB::table('invoice_outstanding')->where('id', $invoiceOutstandingId)
            ->first(['id', 'invoice_type', 'master_id', 'invoice_no', 'store_id', 'reference', 'ccd_id']);
        if ($row && $row->invoice_type === 'Receipt') {
            $own = self::receiptOwnApplied($row);
            if ($own !== null) return round($own + $onto, $decimals);
        }
        return round($onto, $decimals);
    }

    /**
     * (2026-12-06) What a receipt applied out of its own credit row (signed like the row, so <= 0), or null when
     * the row is not one this knows (then only uses by other documents count, as before):
     * Lines onto a cancelled document (status 0) do not count: its cancellation gave that money back to the receipt
     * as open credit (seen on GR1568: allocated to two purchase returns that were later cancelled).
     *  - an advance line (reference 'advance': app or web receipt that kept an excess): 0, only later uses count;
     *  - app receipt (payment_collection_master, voucher_no = invoice_no): its own allocation lines;
     *  - web Individual receipt (cheque_collection_group_customer, consolidated row without ccd_id): its own
     *    cheque_collection_detail lines; for a 100% advance (isadvanceAmount) every draw counts by size (same as
     *    the Advance Allocation screen), plus the old 'Advance Allocation' lines.
     */
    public static function receiptOwnApplied($row): ?float
    {
        if ((string) ($row->reference ?? '') === 'advance') return 0.0;
        $pcm = DB::table('payment_collection_master')->where('id', $row->master_id)->where('voucher_no', $row->invoice_no)
            ->where('store_id', $row->store_id)->first(['id', 'status', 'account_type']);
        if ($pcm) {
            if ((string) $pcm->account_type === 'Employee') return null;
            $sum = (float) DB::table('sales_payment_collection as pc')
                ->join('invoice_outstanding as t', 't.id', '=', 'pc.invoice_outstanding_id')->where('t.status', 1)
                ->where('pc.master_id', $pcm->id)->whereNull('pc.deleted_at')
                ->where(fn ($q) => $q->whereNull('pc.collection_type')->orWhereNotIn('pc.collection_type', ['Advance Allocation', 'PartyOffset']))
                ->sum('pc.amount');
            return -1 * $sum;
        }
        if (!empty($row->ccd_id)) return null;
        $g = DB::table('cheque_collection_group_customer')->where('id', $row->master_id)->where('invoice_no', $row->invoice_no)
            ->where('store_id', $row->store_id)->first(['id', 'payment_type', 'isadvanceAmount']);
        if (!$g || (string) $g->payment_type !== 'Individual') return null;
        $lines = DB::table('cheque_collection_detail as ccd')
            ->join('cheque_collection_master as ccm', 'ccm.id', '=', 'ccd.cheque_collection_master_id')
            ->where('ccm.cheque_receipt_id', $g->id)->where('ccm.store_id', $row->store_id)
            ->where('ccm.status', 2)->whereNull('ccm.deleted_at')->whereNull('ccd.deleted_at')
            ->where(fn ($q) => $q->whereNull('ccd.customer_type')->orWhere('ccd.customer_type', '!=', 'Group'))
            ->join('invoice_outstanding as t', 't.id', '=', 'ccd.invoice_id')->where('t.status', 1)
            ->pluck('ccd.amount');
        if ((int) $g->isadvanceAmount === 1) {
            $legacy = DB::table('sales_payment_collection')->where('master_id', $g->id)->where('collection_type', 'Advance Allocation')
                ->where('store_id', $row->store_id)->whereNull('deleted_at')->pluck('amount');
            return -1 * ($lines->sum(fn ($a) => abs((float) $a)) + $legacy->sum(fn ($a) => abs((float) $a)));
        }
        return -1 * (float) $lines->sum();
    }
}
