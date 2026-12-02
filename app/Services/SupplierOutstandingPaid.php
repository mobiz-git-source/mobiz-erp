<?php

namespace App\Services;

use App\Models\SupplierInvoiceOutstanding;
use Illuminate\Support\Facades\DB;

/**
 * Recomputes supplier_outstanding.paid from the allocation ledger, for the
 * rows a Supplier Refund can touch. Same formulas as
 * AccountsPaymentsController::computePaymentRowPaid() and
 * supplier:diagnose-allocations, with 'SupplierRefund' allocations counted.
 *
 *  - Payment row:      paid = capacity used = what it allocated out
 *                      (gross/net rule) + what other sources (another
 *                      payment's sweep, a refund) took from it.
 *  - CreditNote /
 *    purchase_return:  paid = capacity consumed = funded out directly +
 *                      allocated onto it by payments/refunds.
 *  - SupplierRefund:   paid = -(sum of its own allocations).
 *  - anything else:    paid = signed sum of allocations onto it.
 *
 * Sources counted onto a row: live Supplier payments, credit funders
 * (DebitNote / purchase_return / CreditNote), live SupplierRefunds and
 * PartyOffset settlements.
 */
class SupplierOutstandingPaid
{
    public const CREDIT_FUNDING_TYPES = ['DebitNote', 'purchase_return', 'CreditNote'];
    public const REFUND = 'SupplierRefund';
    /**
     * Settlement-only sources: they reduce a supplier row but are not a
     * funding row of their own on this ledger. PartyOffset = the AP leg of
     * a customer/supplier offset (funding_source_id = party_offsets.id;
     * cancelling the offset soft-deletes these rows).
     */
    public const SETTLEMENT_TYPES = ['PartyOffset'];

    public static function recalc(SupplierInvoiceOutstanding $row): float
    {
        if ($row->invoice_type === 'Payment' && $row->master_id) {
            $paid = self::paymentRow($row);
        } elseif (in_array($row->invoice_type, ['CreditNote', 'purchase_return'], true)) {
            $paid = self::creditRow($row);
        } elseif ($row->invoice_type === self::REFUND) {
            $paid = self::refundRow($row);
        } else {
            $paid = (float) self::liveAllocationsOnto($row->id, $row->store_id)->sum('apa.paid_amount');
        }

        $row->paid = round($paid, 3);
        $row->save();

        return (float) $row->paid;
    }

    /** Live allocations sitting ON a supplier row, from any valid source. */
    private static function liveAllocationsOnto($rowId, $storeId)
    {
        return DB::table('accounts_payment_allocation as apa')
            ->leftJoin('accounts_payment as ap', 'ap.id', '=', 'apa.accounts_payment_id')
            ->leftJoin('supplier_refund as sr', function ($j) {
                $j->on('sr.id', '=', 'apa.funding_source_id')
                  ->where('apa.funding_source_type', '=', self::REFUND);
            })
            ->where('apa.transaction_id', $rowId)
            ->whereNull('apa.deleted_at')
            ->where(function ($q) use ($storeId) {
                $q->where(function ($q2) use ($storeId) {
                        $q2->where(fn($q3) => $q3->whereNull('apa.funding_source_type')->orWhere('apa.funding_source_type', 'accounts_payment'))
                           ->where('ap.status', 2)->whereNull('ap.deleted_at')
                           ->where('ap.account_type', 'Supplier')->where('ap.store_id', $storeId);
                    })
                  ->orWhereIn('apa.funding_source_type', self::CREDIT_FUNDING_TYPES)
                  ->orWhereIn('apa.funding_source_type', self::SETTLEMENT_TYPES)
                  ->orWhere(function ($q2) {
                        $q2->where('apa.funding_source_type', self::REFUND)
                           ->where('sr.status', 2)->whereNull('sr.deleted_at');
                    });
            });
    }

    private static function paymentRow($row): float
    {
        $out = DB::table('accounts_payment_allocation')
            ->where('accounts_payment_id', $row->master_id)
            ->where('funding_source_type', 'accounts_payment')
            ->whereNull('deleted_at')
            ->selectRaw('SUM(ABS(paid_amount)) as gross_out, ABS(SUM(paid_amount)) as net_out')
            ->first();
        $grossOut = (float) ($out->gross_out ?? 0);
        $netOut   = (float) ($out->net_out ?? 0);
        $funderSide = $grossOut > abs((float) $row->amount) + 0.01 ? $netOut : $grossOut;

        $targetSide = (float) self::liveAllocationsOnto($row->id, $row->store_id)->sum('apa.paid_amount');

        return $funderSide + $targetSide;
    }

    private static function creditRow($row): float
    {
        $asFunder = (float) DB::table('accounts_payment_allocation')
            ->where('funding_source_type', $row->invoice_type)
            ->where('funding_source_id', $row->master_id)
            ->whereNull('deleted_at')
            ->selectRaw('COALESCE(SUM(ABS(paid_amount)),0) as s')
            ->value('s');

        $asTarget = (float) self::liveAllocationsOnto($row->id, $row->store_id)
            ->selectRaw('COALESCE(SUM(ABS(apa.paid_amount)),0) as s')
            ->value('s');

        return $asFunder + $asTarget;
    }

    private static function refundRow($row): float
    {
        $sum = (float) DB::table('accounts_payment_allocation')
            ->where('funding_source_type', self::REFUND)
            ->where('funding_source_id', $row->master_id)
            ->whereNull('deleted_at')
            ->sum('paid_amount');

        // Allocations are positive (they carry the refunded row's sign);
        // the refund row itself is negative, so its paid is the negative sum.
        return -$sum;
    }
}
