<?php

namespace App\Services;

use App\Models\Currancy;
use App\Models\Purchase;
use App\Models\PurchaseDetail;

/**
 * Purchase-side counterpart to App\Services\LineDiscountAllocator (sales).
 * Distributes a purchase invoice's discount across its own product lines
 * and PERSISTS the result - computed ONCE, at confirmation time, by the
 * code that actually knows the discount (WarehousePurchaseController),
 * rather than being re-derived on every report/export run.
 *
 * Same problem this solves as on the sales side: purchase_detail.taxable/
 * tax_amt/amount are computed BEFORE the invoice's discount is known (see
 * WarehousePurchaseController@store / @editPurchase) and are never
 * recalculated afterward. Any report reading those columns directly sees
 * pre-discount figures.
 *
 * ---------------------------------------------------------------------
 * IMPORTANT ADAPTATION FROM THE SALES VERSION - READ BEFORE CHANGING:
 * ---------------------------------------------------------------------
 * On the sales side (GoodsOut), ->discount is ALREADY a currency amount by
 * the time LineDiscountAllocator reads it. On the PURCHASE side, that is
 * NOT true: Purchase->discount is the RAW value the user typed (which,
 * when discount_type == 1, is a PERCENTAGE like "10", not a currency
 * figure), while Purchase->discounted_amount is the already-converted
 * currency amount computed at store()/edit() time from discount +
 * discount_type (see WarehousePurchaseController@store). This allocator
 * MUST use ->discounted_amount, never ->discount directly, or a
 * percentage-type discount would be subtracted as if it were a currency
 * value (e.g. a 10% discount on a 5,000 invoice would be treated as an
 * AED 10 discount instead of AED 500).
 *
 * Note this is also why Purchase->discounted_amount is NOT overwritten
 * with the reconciled taxable total the way GoodsOut->discounted_amount
 * is on the sales side (see the hard-check block in
 * WarehousePurchaseController@confirmation) - on Purchase, that column
 * already means "the currency value of the header discount", a different
 * concept than what it means on GoodsOut. Only the new discounted_taxable/
 * discounted_tax_amt/discounted_amount columns on purchase_detail (this
 * class's actual output) carry the per-line post-discount meaning.
 * ---------------------------------------------------------------------
 *
 * Discount model: identical intent to the sales version - discount is
 * applied to each line's TAXABLE (pre-VAT) value, and VAT is then
 * calculated AFTER discount, on the discounted taxable value - NOT on the
 * pre-discount amount with the discount backed out afterward. Concretely:
 * discounted_taxable = taxable * scaleFactor, and discounted_tax_amt =
 * discounted_taxable * (that line's own original rate, recovered as
 * tax_amt / taxable) - i.e. VAT is recomputed fresh on the post-discount
 * value using each line's own rate, not scaled from the pre-discount
 * tax_amt, so a purchase with lines at different VAT rates is handled
 * correctly. The last line absorbs whatever rounding residual is left over
 * from every other line's independent rounding so the sums land EXACTLY on
 * the real (unrounded) totals. See LineDiscountAllocator's docstring for
 * the full rationale behind that residual-absorption technique - it
 * applies here unchanged.
 *
 *   scaleFactor = (invoice->total - invoice->discounted_amount) / sum(original line taxable values)
 *
 * round_off is intentionally NOT part of this distribution - it stays an
 * invoice-level figure applied once to grand_total, not spread across
 * lines.
 */
class PurchaseLineDiscountAllocator
{
    /**
     * Recompute and persist discounted_taxable/discounted_tax_amt/
     * discounted_amount for every purchase_detail row belonging to the
     * given purchase. Safe to call multiple times (idempotent) - e.g. call
     * it again whenever a purchase's discount, round_off, or grand_total
     * changes, or whenever its line items change.
     */
    public static function sync(int $purchaseId): void
    {
        $invoice = Purchase::find($purchaseId);

        if (!$invoice) {
            return;
        }

        $details = PurchaseDetail::where('purchase_id', $purchaseId)->get();

        if ($details->isEmpty()) {
            return;
        }

        $decimals = self::decimalsFor($invoice);

        // Original TAXABLE (pre-VAT) sum, not the tax-inclusive amount -
        // the discount is defined against, and distributed across, the
        // pre-VAT value of each line. Derived as amount - tax_amt per line
        // (see the loop below for why that's preferred over trusting the
        // taxable column directly), not by summing the taxable column, for
        // the same reliability reason.
        $originalTaxableSum = (float) $details->sum(function ($detail) {
            return ((float) ($detail->amount ?? 0)) - ((float) ($detail->tax_amt ?? 0));
        });

        // See the class docblock: discounted_amount (not discount) is the
        // currency-value discount, regardless of discount_type.
        $scaleFactor = $originalTaxableSum > 0
            ? ((float) $invoice->total - (float) $invoice->discounted_amount) / $originalTaxableSum
            : 1.0;

        // Reconciliation targets are derived from REAL math (the raw
        // per-line tax_amt/taxable scaled by scaleFactor, summed BEFORE any
        // rounding), never from $invoice->total_tax directly - see
        // LineDiscountAllocator's docblock for why (the same reasoning
        // applies unchanged here).
        $rawTaxTotal = 0.0;
        foreach ($details as $detail) {
            $tax_amt = (float) ($detail->tax_amt ?? 0);
            $taxable = (float) ($detail->amount ?? 0) - $tax_amt;
            $lineTaxRate = $taxable != 0 ? ($tax_amt / $taxable) : 0;
            $rawTaxTotal += ($taxable * $scaleFactor) * $lineTaxRate;
        }

        $targetTaxSum     = round($rawTaxTotal, $decimals);
        $targetTaxableSum = round((float) $invoice->total - (float) $invoice->discounted_amount, $decimals);

        $runningTaxSum     = 0.0;
        $runningTaxableSum = 0.0;

        $detailsList = $details->values();
        $lastIndex   = $detailsList->count() - 1;

        foreach ($detailsList as $index => $detail) {
            // Derive taxable from amount - tax_amt rather than trusting the
            // taxable column directly - same reliability reasoning as the
            // sales version (a zero-VAT line can end up with taxable left
            // NULL/0 while amount is set correctly).
            $tax_amt = (float) ($detail->tax_amt ?? 0);
            $taxable = (float) ($detail->amount ?? 0) - $tax_amt;

            $discountedTaxable = $taxable * $scaleFactor;

            // VAT is calculated AFTER discount - i.e. on discountedTaxable,
            // not by scaling the original (pre-discount) tax_amt. Each
            // line's own rate is recovered from its own original figures
            // (tax_amt / taxable) so a store with mixed VAT rates across
            // products on the same purchase still gets the correct VAT per
            // line, then that rate is applied fresh to the discounted
            // taxable value.
            $lineTaxRate = $taxable != 0 ? ($tax_amt / $taxable) : 0;
            $discountedTaxAmt = $discountedTaxable * $lineTaxRate;

            if ($index === $lastIndex) {
                // Last line: absorb whatever residual is left over from
                // every other line's independent rounding, so the sums
                // land EXACTLY on the real (unrounded) totals instead of
                // merely close to them.
                $roundedTaxable = round($targetTaxableSum - $runningTaxableSum, $decimals);
                $roundedTaxAmt  = round($targetTaxSum - $runningTaxSum, $decimals);
                $roundedAmount  = round($roundedTaxable + $roundedTaxAmt, $decimals);
            } else {
                $roundedTaxable = round($discountedTaxable, $decimals);
                $roundedTaxAmt  = round($discountedTaxAmt, $decimals);
                $roundedAmount  = round($roundedTaxable + $roundedTaxAmt, $decimals);
            }

            $runningTaxableSum += $roundedTaxable;
            $runningTaxSum     += $roundedTaxAmt;

            $detail->discounted_taxable = $roundedTaxable;
            $detail->discounted_tax_amt = $roundedTaxAmt;
            $detail->discounted_amount  = $roundedAmount;
            $detail->save();
        }
    }

    /**
     * Each store has one default currency (currancy table, is_default = 1)
     * with its own no_of_decimals - 2 for AED, but could be 3 for a Gulf
     * currency like KWD/BHD/OMR on a different store.
     *
     * Unlike GoodsOut, Purchase has no per-invoice currency relation in
     * this codebase (no multi-currency purchase support), so this only
     * looks up the store's default currency - no invoice->currency
     * fallback branch to carry over from the sales version.
     *
     * Cached per store_id within a single request/backfill run so repeated
     * calls don't re-query the same store's default currency every time.
     */
    private static function decimalsFor(Purchase $invoice): int
    {
        static $storeDefaults = [];

        if (!array_key_exists($invoice->store_id, $storeDefaults)) {
            $storeDefaults[$invoice->store_id] = Currancy::where('store_id', $invoice->store_id)
                ->where('is_default', 1)
                ->value('no_of_decimals');
        }

        return (int) ($storeDefaults[$invoice->store_id] ?? 2);
    }
}
