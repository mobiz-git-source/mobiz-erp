<?php

namespace App\Services;

use App\Models\Currancy;
use App\Models\GoodsOut;
use App\Models\GoodsOutDetail;
use App\Models\GoodsOutReturn;
use App\Models\GoodsOutReturnDetail;
use App\Models\Product;
use App\Models\Tax;

/**
 * Distributes an invoice's discount across its own product lines and
 * PERSISTS the result - computed ONCE, at invoice save time, by the code
 * that actually knows the discount (GoodsOutController), rather than being
 * re-derived on every report/export run.
 *
 * Why this exists: goods_out_detail.taxable/tax_amt/amount are computed
 * BEFORE the invoice's discount is known (see GoodsOutController@store) and
 * are never recalculated afterward. Any report reading those columns
 * directly sees pre-discount figures. Recomputing a "correction" in the
 * report layer is fragile - it has to be redone identically everywhere the
 * data is consumed (reports, CSV/Excel exports, accounting integrations),
 * and any subtle mistake in that recomputation silently produces wrong
 * numbers. Computing it once, here, and storing the result is the stable
 * fix: every consumer just reads discounted_amount directly.
 *
 * Discount model: the discount is applied to the line's TAXABLE (pre-VAT)
 * value, and VAT is then computed fresh on what's left - NOT applied to
 * the tax-inclusive amount with VAT backed out afterward. This matches
 * standard "net of discount, then tax" invoicing (and how a customer
 * reading the printed tax invoice would expect Discount + VAT + Total to
 * reconcile): discounted_taxable = taxable * scaleFactor,
 * discounted_tax_amt = tax_amt * scaleFactor (equivalent to
 * discounted_taxable * VAT rate, since every line shares the same rate -
 * scaling tax_amt by the same factor as taxable is just a cheaper way to
 * get the identical number without re-reading the rate per line).
 *
 *   scaleFactor = (invoice->total - invoice->discount) / sum(original line taxable values)
 *
 * Every line except the last is rounded independently. The LAST line's
 * discounted_tax_amt and discounted_taxable are each set to whatever
 * residual makes their respective running sum land EXACTLY on target
 * (invoice->total - invoice->discount, and the tax total implied by
 * scaling every line's real tax_amt), rather than being rounded
 * independently like every other line. This is the standard "largest
 * remainder / last-line absorbs the residual" technique for invoice
 * rounding: independently rounding N lines to the same precision and then
 * summing them does NOT generally reproduce the original unrounded total -
 * each line's rounding error is bounded by half a unit of the currency's
 * smallest denomination, but those bounded errors can compound in the same
 * direction across many lines (e.g. an invoice with 40+ lines can drift by
 * 0.20 or more), and that drift previously showed up as a spurious
 * VAT/total mismatch rejection at the point of sale even though nothing
 * about the invoice was actually wrong. Adjusting the last line guarantees
 * an EXACT match regardless of line count, not just a tolerance-based
 * approximation. discounted_amount (taxable + tax) is then just the sum of
 * the two already-reconciled figures for that line - it doesn't need its
 * own separate residual target.
 *
 * round_off is intentionally NOT part of this distribution - it stays an
 * invoice-level figure applied once to grand_total (see
 * GoodsOutController), not spread across lines.
 *
 * Rounding precision is NOT hardcoded - every store has its own default
 * currency with its own no_of_decimals (e.g. AED = 2, but a 3-decimal Gulf
 * currency like KWD/BHD/OMR is entirely possible on another store), so the
 * correct precision is looked up per invoice, same as the report does.
 */
class LineDiscountAllocator
{
    /**
     * Recompute and persist discounted_taxable/discounted_tax_amt/
     * discounted_amount for every goods_out_detail row of the invoice.
     * Idempotent - safe to call again whenever discount or lines change.
     *
     * ✅ REWRITTEN (2026-10-12) - the single place the sales rules live:
     *  1. LINE-WISE DISCOUNT: the discount is spread over the lines in
     *     proportion to each line's taxable. The base is the SUM OF THE LINES
     *     (it used to be the header total sent by the screen - a wrong header
     *     total scaled every line to the wrong figure, and the confirm check
     *     could not see it). Lines add up to (lines - discount) EXACTLY; the
     *     rounding residual goes on the LARGEST line (not the last, which
     *     could be tiny and go negative).
     *  2. VAT AFTER DISCOUNT, RATE FROM THE PRODUCT: each line's VAT =
     *     discounted_taxable x the product's rate (tax_id -> taxes.percentage)
     *     for lines that carry VAT (tax_amt > 0). The invoice VAT is that sum
     *     rounded ONCE (the way the screen does it: subTotal x rate); the
     *     lines carry their own share and the residual goes on the largest
     *     taxed line, so lines add up to the invoice VAT exactly. (It used to
     *     scale each line's already-rounded pre-discount tax_amt, which could
     *     differ from the screen by a fils.)
     *  3. discounted_amount = discounted_taxable + discounted_tax_amt.
     * round_off stays an invoice-level figure (not spread over lines).
     *
     * Returns the sums: ['taxable' => ..., 'tax' => ..., 'amount' => ...]
     * (amount excludes round_off), or null if the invoice/lines don't exist.
     */
    public static function sync(int $goodsOutId): ?array
    {
        $invoice = GoodsOut::find($goodsOutId);
        if (!$invoice) {
            return null;
        }

        $details = GoodsOutDetail::where('goods_out_id', $goodsOutId)->get()->values();
        if ($details->isEmpty()) {
            return null;
        }

        $decimals = self::decimalsFor($invoice);

        // taxable per line - derived as amount - tax_amt (see the original
        // note: the taxable column has been unreliable on some zero-VAT lines)
        $base = [];
        foreach ($details as $d) {
            $base[$d->id] = round(((float) ($d->amount ?? 0)) - ((float) ($d->tax_amt ?? 0)), $decimals);
        }
        $baseSum  = round(array_sum($base), $decimals);
        $discount = round((float) $invoice->discount, $decimals);
        $targetTaxable = round($baseSum - $discount, $decimals);

        // 1. line-wise discount
        $dTaxable = [];
        $largestId = null;
        foreach ($details as $d) {
            $t = $base[$d->id];
            $dTaxable[$d->id] = $baseSum > 0 ? round($t * $targetTaxable / $baseSum, $decimals) : $t;
            if ($largestId === null || $t > $base[$largestId]) {
                $largestId = $d->id;
            }
        }
        $residual = round($targetTaxable - array_sum($dTaxable), $decimals);
        if ($largestId !== null && $residual != 0) {
            $dTaxable[$largestId] = round($dTaxable[$largestId] + $residual, $decimals);
        }

        // 2. VAT after discount at the product's rate, rounded once
        $rawTax = 0.0;
        $dTax = [];
        $largestTaxedId = null;
        foreach ($details as $d) {
            $rate = 0.0;
            if ((float) ($d->tax_amt ?? 0) > 0) {
                $product = Product::find($d->item_id);
                $rate = (float) (optional(Tax::find(optional($product)->tax_id))->percentage ?? 0);
            }
            $raw = $dTaxable[$d->id] * $rate / 100;
            $rawTax += $raw;
            $dTax[$d->id] = round($raw, $decimals);
            if ($rate > 0 && ($largestTaxedId === null || $dTaxable[$d->id] > $dTaxable[$largestTaxedId])) {
                $largestTaxedId = $d->id;
            }
        }
        $targetTax = round($rawTax, $decimals);
        $residual = round($targetTax - array_sum($dTax), $decimals);
        if ($largestTaxedId !== null && $residual != 0) {
            $dTax[$largestTaxedId] = round($dTax[$largestTaxedId] + $residual, $decimals);
        }

        // 3. persist
        foreach ($details as $d) {
            $d->discounted_taxable = $dTaxable[$d->id];
            $d->discounted_tax_amt = $dTax[$d->id];
            $d->discounted_amount  = round($dTaxable[$d->id] + $dTax[$d->id], $decimals);
            $d->save();
        }

        return [
            'taxable' => $targetTaxable,
            'tax'     => $targetTax,
            'amount'  => round($targetTaxable + $targetTax, $decimals),
        ];
    }

    /**
     * Sales-return counterpart of sync(): persists discounted_taxable /
     * discounted_tax_amt / discounted_amount on every ACTIVE (not
     * soft-deleted) goods_out_return_detail row of the given return.
     *
     * Needed because GoodsOutReturnController::update() (web confirm)
     * soft-deletes the app's lines and inserts fresh ones, which left these
     * columns NULL on every confirmed return.
     *
     * Unlike sync(), the targets come from the return HEADER, not from the
     * line tax_amt: update() already stores each line's tax_amt as its share
     * of the header total_tax (i.e. already post-discount), whereas the API
     * stores raw taxable*rate. Scaling tax_amt again would apply the
     * discount twice on web-confirmed rows. So:
     *   discountAmount = discount_type 1 ? total*discount/100 : discount
     *   discounted_taxable  = taxable * (total - discountAmount) / sum(taxable)
     *   discounted_tax_amt  = line tax_amt rescaled to add up to header total_tax
     * The last line absorbs the rounding residual so the sums land EXACTLY
     * on (total - discountAmount) and total_tax.
     */
    public static function syncReturn(int $returnId): void
    {
        $master = GoodsOutReturn::find($returnId);
        if (!$master) {
            return;
        }

        $details = GoodsOutReturnDetail::where('goods_out_id', $returnId)->get()->values();
        if ($details->isEmpty()) {
            return;
        }

        $decimals = (int) (Currancy::where('store_id', $master->store_id)
            ->where('is_default', 1)
            ->value('no_of_decimals') ?? 2);

        $total    = (float) $master->total;
        $discount = (float) $master->discount;
        $discountAmount = \App\Support\Discount::isPercentType($master->discount_type)
            ? round(($total * $discount) / 100, $decimals)
            : $discount;

        $taxableSum = (float) $details->sum(function ($d) {
            return (float) ($d->taxable ?? 0);
        });

        // Truth check: the header total must equal the sum of the line
        // taxables, otherwise the last line would silently absorb the gap
        // (even go negative). Leave such a return untouched and log it for
        // review instead of writing invented figures.
        // zero tolerance (2026-10-12): must be equal to the currency's decimals
        if (round(abs($taxableSum - $total), $decimals) > 0) {
            \Log::warning('syncReturn skipped: header total does not match line taxable sum', [
                'goods_out_return_id' => $returnId,
                'invoice_no'          => $master->invoice_no,
                'header_total'        => $total,
                'line_taxable_sum'    => $taxableSum,
            ]);
            return;
        }

        $targetTaxable = round($total - $discountAmount, $decimals);
        $targetTax     = round((float) $master->total_tax, $decimals);
        $scale         = $taxableSum > 0 ? ($targetTaxable / $taxableSum) : 1.0;

        // VAT weights: the line's own tax_amt (real per-product rate), so
        // mixed-rate / zero-rated returns split correctly. tax_amt may be
        // raw (API: taxable*rate) or already post-discount (web confirm);
        // either way it is rescaled so the lines add up to the header VAT.
        $taxSum = (float) $details->sum(function ($d) {
            return (float) ($d->tax_amt ?? 0);
        });
        if ($taxSum <= 0 && $targetTax > 0) {
            \Log::warning('syncReturn skipped: header has VAT but no line carries tax_amt', [
                'goods_out_return_id' => $returnId,
                'invoice_no'          => $master->invoice_no,
            ]);
            return;
        }
        $taxScale = $taxSum > 0 ? ($targetTax / $taxSum) : 0.0;

        // each line rounded on its own; the rounding residual goes on the
        // LARGEST line (2026-10-12 - was the last line, which could be tiny
        // and go negative) so the sums land exactly on the targets
        $lineTaxable = [];
        $lineTax     = [];
        $largestI    = null;
        $largestTaxI = null;
        foreach ($details as $i => $d) {
            $taxable = (float) ($d->taxable ?? 0);
            $lineTaxable[$i] = round($taxable * $scale, $decimals);
            $lineTax[$i]     = round(((float) ($d->tax_amt ?? 0)) * $taxScale, $decimals);
            if ($largestI === null || $taxable > (float) ($details[$largestI]->taxable ?? 0)) {
                $largestI = $i;
            }
            if ((float) ($d->tax_amt ?? 0) > 0
                && ($largestTaxI === null || $taxable > (float) ($details[$largestTaxI]->taxable ?? 0))) {
                $largestTaxI = $i;
            }
        }
        $resTaxable = round($targetTaxable - array_sum($lineTaxable), $decimals);
        if ($largestI !== null && $resTaxable != 0) {
            $lineTaxable[$largestI] = round($lineTaxable[$largestI] + $resTaxable, $decimals);
        }
        $resTax = round($targetTax - array_sum($lineTax), $decimals);
        if ($resTax != 0) {
            $k = $largestTaxI ?? $largestI;
            $lineTax[$k] = round($lineTax[$k] + $resTax, $decimals);
        }

        foreach ($details as $i => $d) {
            $d->discounted_taxable = $lineTaxable[$i];
            $d->discounted_tax_amt = $lineTax[$i];
            $d->discounted_amount  = round($lineTaxable[$i] + $lineTax[$i], $decimals);
            $d->save();
        }
    }

    /**
     * Each store has one default currency (currancy table, is_default = 1)
     * with its own no_of_decimals - 2 for AED, but could be 3 for a Gulf
     * currency like KWD/BHD/OMR on a different store. Prefer the invoice's
     * own currency relation (covers multi-currency invoices within a
     * store); fall back to the store's default currency; fall back to 2
     * only if neither is configured.
     *
     * Cached per store_id within a single request/backfill run so repeated
     * calls (e.g. from the backfill command looping thousands of invoices)
     * don't re-query the same store's default currency every time.
     */
    private static function decimalsFor(GoodsOut $invoice): int
    {
        static $storeDefaults = [];

        // the invoice's own currency (currency_id, as sent by the screen) if it
        // has decimals set - same rule as GoodsOutController::invoiceDecimals()
        if (!empty($invoice->currency_id)) {
            $d = Currancy::where('id', $invoice->currency_id)->value('no_of_decimals');
            if ($d !== null) {
                return (int) $d;
            }
        }

        if (!array_key_exists($invoice->store_id, $storeDefaults)) {
            $storeDefaults[$invoice->store_id] = Currancy::where('store_id', $invoice->store_id)
                ->where('is_default', 1)
                ->value('no_of_decimals');
        }

        return (int) ($storeDefaults[$invoice->store_id] ?? 2);
    }
}
