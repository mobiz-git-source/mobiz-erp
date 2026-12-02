<?php

namespace App\Services;

use App\Models\GoodsOut;
use App\Models\GoodsOutDetail;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Foreign-currency sales invoices: the books are in the company currency (AED).
 *
 * When a foreign-currency invoice (e.g. a USD export) is confirmed, its figures are kept as entered in the fc_*
 * columns, and the normal columns (goods_out total / tax / grand_total..., goods_out_detail mrp / taxable / amount...)
 * are converted to AED at the invoice's rate. So every report, the VAT return, the ledger posting and the
 * customer's outstanding read AED with no change, and the print shows the invoice in its own currency (fc_*).
 *
 *   goods_out.fc_grand_total IS NOT NULL  <=>  the invoice was converted (its normal columns are AED)
 *
 * Rounding: lines are converted one by one; the header totals are the sums of the converted lines, the grand total
 * is the document grand total x rate, and the few fils left by rounding go to round_off.
 */
class SalesDocCurrency
{
    /** an exchange difference may close at most this share of the invoice */
    public const FX_CAP = 0.05;

    private const HEAD = ['total', 'discount', 'discounted_amount', 'total_tax', 'round_off', 'grand_total'];
    private const LINE = ['mrp', 'rate', 'taxable', 'tax_amt', 'amount', 'discounted_taxable', 'discounted_tax_amt', 'discounted_amount'];

    public static function ready(): bool
    {
        static $ok = null;
        return $ok ??= \Illuminate\Support\Facades\Schema::hasColumn('goods_out', 'fc_grand_total')
            && \Illuminate\Support\Facades\Schema::hasColumn('goods_out_detail', 'fc_amount');
    }

    public static function isConverted($inv): bool
    {
        return isset($inv->fc_grand_total) && $inv->fc_grand_total !== null;
    }

    /** Converts a just-confirmed invoice to AED (keeps the document figures in fc_*). No-op for AED / converted. */
    public static function toBase(int $goodsOutId): void
    {
        $inv = GoodsOut::find($goodsOutId);
        if (!$inv || self::isConverted($inv)) return;
        $rate = SalesInvoicePosting::baseRate($inv);
        if ($rate == 1.0) return;
        if (!self::ready()) {
            throw new \Exception('Foreign-currency invoices need the fc_ columns: run export_currency_books_v2.sql first (in phpMyAdmin, on mobiz_van).');
        }
        $dec = SalesInvoicePosting::storeDecimals($inv->store_id);
        $r = fn ($v, $d = null) => round((float) $v * $rate, $d ?? $dec);

        $lines = GoodsOutDetail::where('goods_out_id', $inv->id)->orderBy('id')->get();
        $noDiscount = round((float) $inv->discount, 6) == 0.0;
        $sumTaxable = 0.0;
        $sumDiscTaxable = 0.0;
        $sumTax = 0.0;
        foreach ($lines as $l) {
            $upd = [];
            foreach (self::LINE as $c) $upd['fc_' . $c] = $l->{$c};
            $mrp = round((float) $l->mrp * $rate, 3);   // 3 decimals: what the mrp column keeps, so the posting re-derives the same revenue
            $taxable = round($mrp * (float) $l->quantity, $dec);           // what the posting books as revenue
            $tax = $r($l->tax_amt);
            $dTaxable = $noDiscount ? $taxable : $r($l->discounted_taxable);
            $dTax = $r($l->discounted_tax_amt);
            $upd += [
                'mrp' => $mrp, 'rate' => round((float) $l->rate * $rate, 3),
                'taxable' => $taxable, 'tax_amt' => $tax, 'amount' => round($taxable + $tax, $dec),
                'discounted_taxable' => $dTaxable, 'discounted_tax_amt' => $dTax, 'discounted_amount' => round($dTaxable + $dTax, $dec),
            ];
            DB::table('goods_out_detail')->where('id', $l->id)->update($upd);
            $sumTaxable += $taxable;
            $sumDiscTaxable += $dTaxable;
            $sumTax += $dTax;
        }

        $head = [];
        foreach (self::HEAD as $c) $head['fc_' . $c] = $inv->{$c};
        $total = round($sumTaxable, $dec);
        $discounted = round($sumDiscTaxable, $dec);
        $tax = round($sumTax, $dec);
        $grand = $r($inv->grand_total);
        $head += [
            'total' => $total,
            'discount' => round($total - $discounted, $dec),
            'discounted_amount' => $discounted,
            'total_tax' => $tax,
            'round_off' => round($grand - $discounted - $tax, $dec),   // FX rounding lands here
            'grand_total' => $grand,
        ];
        foreach (['receipt', 'balance', 'amount_paid', 'bank_charge', 'other_charge'] as $c) {
            if (isset($inv->{$c}) && (float) $inv->{$c} != 0.0) $head[$c] = $r($inv->{$c});
        }
        DB::table('goods_out')->where('id', $inv->id)->update($head);
    }

    /**
     * For the print: puts the document-currency figures (fc_*) on the loaded models, in memory only (never saved).
     * Returns the AED figures they replaced: ['tax' => .., 'grand' => ..].
     */
    public static function showInDocCurrency($inv): ?array
    {
        if (!self::isConverted($inv)) return null;
        $base = ['tax' => (float) $inv->total_tax, 'grand' => (float) $inv->grand_total, 'total' => (float) $inv->total];
        foreach (self::HEAD as $c) $inv->setAttribute($c, $inv->{'fc_' . $c});
        foreach (['goodsoutdetail', 'detail', 'details'] as $rel) {
            if ($inv->relationLoaded($rel)) {
                foreach ($inv->{$rel} as $l) {
                    if (!isset($l->fc_amount) || $l->fc_amount === null) continue;
                    foreach (self::LINE as $c) $l->setAttribute($c, $l->{'fc_' . $c});
                }
            }
        }
        return $base;   // the models must not be saved after this
    }
    /** [io_id => (object) code, fc, rate] for the outstanding rows that are foreign-currency invoices */
    public static function fxForOutstanding($rows): array
    {
        if (!self::ready()) return [];
        $rows = collect($rows)->filter(fn ($r) => ($r->invoice_type ?? '') === 'sales' && (float) $r->amount > 0);
        if ($rows->isEmpty()) return [];
        $inv = DB::table('goods_out as g')->leftJoin('currency as c', 'c.id', '=', 'g.currency_id')
            ->whereIn('g.id', $rows->pluck('master_id')->unique()->all())->whereNotNull('g.fc_grand_total')
            ->get(['g.id', 'g.store_id', 'g.fc_grand_total', 'g.exchange_rate', 'c.code'])->keyBy('id');
        $out = [];
        foreach ($rows as $r) {
            $g = $inv[$r->master_id] ?? null;
            if ($g && (int) $g->store_id === (int) $r->store_id) {
                $out[$r->id] = (object) ['code' => $g->code, 'fc' => (float) $g->fc_grand_total, 'rate' => (float) $g->exchange_rate];
            }
        }
        return $out;
    }

    public static function fxAccount(int $storeId)
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('account_heads', 'is_fx_difference')) return null;
        return \App\Models\AccountHead::where('store_id', $storeId)->where('is_fx_difference', 1)->first();
    }

    /**
     * (2026-11-18) Exchange difference on a receipt: after the receipt's allocation is saved, what is still open on the
     * foreign-currency invoice (loss) or was allocated over it (gain) is posted on the same receipt entry:
     *   loss: Dr exchange gain/loss account, Cr customer      gain: Dr customer, Cr exchange gain/loss account
     * and recorded in fx_settlements (counted in the invoice's paid by CustomerOutstandingPaid, only while the receipt
     * stands). Throws when it is not a foreign invoice, the account is not set, or the difference is over 5%.
     * Returns [dr, cr] posted (equal).
     */
    public static function settleFx(int $ioId, $groupNo, string $voucher, $date, ?int $receiptMasterId, string $narration, int $dec): array
    {
        $io = \App\Models\InvoiceOutstanding::lockForUpdate()->find($ioId);
        if (!$io) throw new \Exception('Exchange difference: invoice not found.');
        if (!isset(self::fxForOutstanding([$io])[$io->id])) {
            throw new \Exception('Exchange difference: ' . $io->invoice_no . ' is not a foreign-currency invoice.');
        }
        $acc = self::fxAccount((int) $io->store_id);
        if (!$acc) throw new \Exception('The exchange gain / loss account is not set: mark it in the chart of accounts (account_heads.is_fx_difference = 1).');
        $paid = CustomerOutstandingPaid::invoiceRow($io->id, $dec);
        $open = round((float) $io->amount - $paid, $dec);
        if (abs($open) < 0.5 / (10 ** $dec)) return [0, 0];
        $cap = round(abs((float) $io->amount) * self::FX_CAP, $dec);
        if (abs($open) > $cap) {
            throw new \Exception('Exchange difference on ' . $io->invoice_no . ' would be ' . number_format(abs($open), $dec)
                . ', more than 5% (' . number_format($cap, $dec) . '): untick "close exchange difference" or correct the amount.');
        }
        $cust = \App\Models\Customer::find($io->customer_id);
        if (!$cust || !$cust->receivable_gl_id) throw new \Exception('Missing Receivable GL for the customer.');
        $amt = abs($open);
        $loss = $open > 0;
        $narr = trim(($loss ? 'Exchange loss on ' : 'Exchange gain on ') . $io->invoice_no . ($narration !== '' ? ' - ' . $narration : ''));
        foreach ([[$acc->id, $loss ? $amt : 0, $loss ? 0 : $amt], [(int) $cust->receivable_gl_id, $loss ? 0 : $amt, $loss ? $amt : 0]] as [$a, $dr, $cr]) {
            $t = new \App\Models\AccountTransactions;
            $t->group_no = $groupNo; $t->date = $date; $t->in_date = date('Y-m-d', strtotime($date));
            $t->account_id = $a; $t->dr = $dr; $t->cr = $cr;
            $t->reference_no = $voucher; $t->transaction_id = $io->id;
            $t->transaction_type = $receiptMasterId ? 'ChequeCollection' : 'FXDifference';
            $t->description = $loss ? 'Exchange loss' : 'Exchange gain'; $t->narration = $narr;
            $t->user_id = \Illuminate\Support\Facades\Auth::id(); $t->store_id = $io->store_id;
            $t->save();
        }
        DB::table('fx_settlements')->insert([
            'store_id' => $io->store_id, 'voucher_no' => $voucher, 'in_date' => date('Y-m-d', strtotime($date)), 'customer_id' => $io->customer_id,
            'invoice_outstanding_id' => $io->id, 'doc_no' => $io->invoice_no, 'doc_type' => $io->invoice_type,
            'receipt_master_id' => $receiptMasterId,
            'amount' => $open, 'account_id' => $acc->id, 'group_no' => $groupNo, 'reason' => $narration,
            'user_id' => \Illuminate\Support\Facades\Auth::id(), 'status' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return [$amt, $amt];
    }
}
