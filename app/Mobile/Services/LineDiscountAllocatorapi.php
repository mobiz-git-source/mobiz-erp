<?php

namespace App\Mobile\Services;

use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\GoodsOutDetailApi;
use App\Mobile\Models\GoodsOutReturnApi;
use App\Mobile\Models\GoodsOutReturnDetailApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * Equivalent of the /var/www/erp (web) project's App\Services\
 * LineDiscountAllocator, rebuilt for /var/www/api since this is a
 * separate Laravel install and can't reach that class directly - but both
 * projects point at the SAME goods_out / goods_out_detail tables (and,
 * as of this version, goods_out_return / goods_out_return_detail too), so
 * the math and the columns are identical. Keep all three in sync if any
 * one changes.
 *
 * Distributes an invoice's (or return's) discount across its own product
 * lines and PERSISTS the result - computed ONCE, at save time, rather than
 * being re-derived on every report/export run.
 *
 * Why this exists: taxable/tax_amt/amount are computed BEFORE the
 * invoice's discount is known (see GoodsOutApi::create_van_sale/
 * create_pos_sale, GoodsOutReturnApi::create_van_sales_return) and are
 * never recalculated afterward. Computing the real post-discount figures
 * once, here, and storing them is the stable fix: every consumer (reports
 * on the web side included, since it's the same tables) just reads
 * discounted_amount directly.
 *
 * Discount model: the discount is applied to the line's TAXABLE (pre-VAT)
 * value, and VAT is then computed fresh on what's left - NOT applied to
 * the tax-inclusive amount with VAT backed out afterward. This matches
 * the corrected /var/www/erp LineDiscountAllocator and standard "net of
 * discount, then tax" invoicing:
 *
 *   scaleFactor = (invoice->total - invoice->discount) / sum(original line taxable values)
 *
 * Every line except the last is rounded independently. The LAST line's
 * discounted_tax_amt and discounted_taxable are each set to whatever
 * residual makes their respective running sum land EXACTLY on target
 * (invoice->total - invoice->discount, and the tax total implied by
 * scaling every line's real tax_amt), rather than being rounded
 * independently like every other line - the standard "largest remainder /
 * last-line absorbs the residual" technique, matching the /var/www/erp
 * version. The previous version here rounded every line independently
 * with no reconciliation step, which can drift the summed total by a
 * cent or more on invoices with several lines.
 *
 * round_off is intentionally NOT part of this distribution - it stays an
 * invoice-level figure, not spread across lines.
 *
 * Rounding precision is looked up per invoice's store rather than
 * hardcoded, via the shared `currency` table - queried directly with
 * DB::table() here instead of through a model, since this project may
 * not have a Currency/Currancy model of its own. (Confirmed via SHOW
 * TABLES that the real table is spelled 'currency', not 'currancy' -
 * despite the /var/www/erp project's model being named the misspelled
 * `Currancy`.)
 */
class LineDiscountAllocatorapi
{
    /**
     * Recompute and persist discounted_taxable/discounted_tax_amt/
     * discounted_amount for every goods_out_detail row belonging to the
     * given SALES invoice. Safe to call multiple times (idempotent).
     */
    public static function sync(int $goodsOutId): void
    {
        $invoice = GoodsOutApi::find($goodsOutId);
        if (!$invoice) {
            return;
        }

        $details = GoodsOutDetailApi::where('goods_out_id', $goodsOutId)->get()->values();
        if ($details->isEmpty()) {
            return;
        }

        // (2026-10-28) Sales now use the same math as the web
        // App\Services\LineDiscountAllocator::sync(): VAT is worked out on
        // the discounted taxable at the product's rate and ROUNDED ONCE for
        // the invoice. The old allocate() scaled each line's already-rounded
        // tax_amt, so per-line rounding added up: RF32980 had four 52.50
        // lines at 5% (2.625 -> 2.63 each) and got 21.02 instead of 21.00,
        // and the app's correct 21.00 was rejected. Returns keep allocate().
        $rates = DB::table('products')->leftJoin('taxes', 'taxes.id', '=', 'products.tax_id')
            ->whereIn('products.id', $details->pluck('item_id')->unique()->all())
            ->get(['products.id', 'taxes.percentage', 'products.tax_percentage'])
            ->mapWithKeys(fn ($r) => [$r->id => (float) ($r->percentage ?? $r->tax_percentage ?? 0)]);

        $rows = $details->map(fn ($d) => [
            'id'      => $d->id,
            'amount'  => (float) ($d->amount ?? 0),
            'tax_amt' => (float) ($d->tax_amt ?? 0),
            'rate'    => (float) ($rates[$d->item_id] ?? 0),
        ])->all();

        $result = self::saleFigures($rows, (float) $invoice->discount, self::decimalsFor((int) $invoice->store_id));

        foreach ($details as $d) {
            $r = $result['lines'][$d->id];
            $d->discounted_taxable = $r['taxable'];
            $d->discounted_tax_amt = $r['tax'];
            $d->discounted_amount  = $r['amount'];
            $d->save();
        }
    }

    /**
     * Pure math of sync() -- identical, step for step, to the web
     * LineDiscountAllocator::sync() (keep them in sync):
     *  1. line taxable = round(amount - tax_amt); the (rounded) discount is
     *     spread over the lines in proportion to their taxable, the rounding
     *     residual goes to the largest line;
     *  2. VAT = round(SUM(discounted taxable x product rate)) ONCE for the
     *     invoice, only on lines that carry VAT (tax_amt > 0); each line gets
     *     its rounded share and the residual goes to the largest taxed line;
     *  3. line amount = taxable + VAT.
     *
     * @param array $rows  [['id', 'amount', 'tax_amt', 'rate'], ...]
     * @return array ['taxable', 'tax', 'amount', 'lines' => [id => ['taxable', 'tax', 'amount']]]
     */
    public static function saleFigures(array $rows, float $discount, int $decimals): array
    {
        $base = [];
        foreach ($rows as $r) {
            $base[$r['id']] = round($r['amount'] - $r['tax_amt'], $decimals);
        }
        $baseSum = round(array_sum($base), $decimals);
        $discount = round($discount, $decimals);
        $targetTaxable = round($baseSum - $discount, $decimals);

        // 1. line-wise discount
        $dTaxable = [];
        $largestId = null;
        foreach ($rows as $r) {
            $t = $base[$r['id']];
            $dTaxable[$r['id']] = $baseSum > 0 ? round($t * $targetTaxable / $baseSum, $decimals) : $t;
            if ($largestId === null || $t > $base[$largestId]) {
                $largestId = $r['id'];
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
        foreach ($rows as $r) {
            $rate = $r['tax_amt'] > 0 ? $r['rate'] : 0.0;
            $raw = $dTaxable[$r['id']] * $rate / 100;
            $rawTax += $raw;
            $dTax[$r['id']] = round($raw, $decimals);
            if ($rate > 0 && ($largestTaxedId === null || $dTaxable[$r['id']] > $dTaxable[$largestTaxedId])) {
                $largestTaxedId = $r['id'];
            }
        }
        $targetTax = round($rawTax, $decimals);
        $residual = round($targetTax - array_sum($dTax), $decimals);
        if ($largestTaxedId !== null && $residual != 0) {
            $dTax[$largestTaxedId] = round($dTax[$largestTaxedId] + $residual, $decimals);
        }

        // 3. per line
        $lines = [];
        foreach ($rows as $r) {
            $lines[$r['id']] = ['taxable' => $dTaxable[$r['id']], 'tax' => $dTax[$r['id']], 'amount' => round($dTaxable[$r['id']] + $dTax[$r['id']], $decimals)];
        }
        return ['taxable' => $targetTaxable, 'tax' => $targetTax, 'amount' => round($targetTaxable + $targetTax, $decimals), 'lines' => $lines];
    }

    /**
     * Same as sync(), but for a SALES RETURN - goods_out_return /
     * goods_out_return_detail instead of goods_out / goods_out_detail.
     * Both tables carry the same discounted_taxable/discounted_tax_amt/
     * discounted_amount columns and the same total/discount/grand_total/
     * round_off header fields, so the allocation math is identical; only
     * which models get queried differs.
     */
    public static function syncReturn(int $goodsOutReturnId): void
    {
        $invoice = GoodsOutReturnApi::find($goodsOutReturnId);
        if (!$invoice) {
            return;
        }

        $details = GoodsOutReturnDetailApi::where('goods_out_id', $goodsOutReturnId)->get();

        // discount_type 1 = Percentage: `discount` holds the PERCENT (e.g.
        // 10), not money. Using it raw as the amount skewed the scale
        // factor (SR5424: 10% of 88.70 is 8.87, not 10.00). Resolve the real
        // amount here; for type 0/NULL `discount` already is the amount.
        $decimals = self::decimalsFor((int) $invoice->store_id);
        $discountAmount = \App\Support\Discount::isPercentType($invoice->discount_type)
            ? round(((float) $invoice->total * (float) $invoice->discount) / 100, $decimals)
            : (float) $invoice->discount;

        self::allocate($invoice, $details, $discountAmount);
    }

    /**
     * Allocation used by syncReturn() (sales use sync()/saleFigures() since
     * 2026-10-28). $invoice
     * only needs ->store_id, ->total, ->discount; $details is a collection
     * of rows that each have ->amount, ->tax_amt, and support
     * ->discounted_taxable / ->discounted_tax_amt / ->discounted_amount /
     * ->save().
     */
    private static function allocate($invoice, Collection $details, ?float $discountAmount = null): void
    {
        if ($details->isEmpty()) {
            return;
        }

        $decimals = self::decimalsFor($invoice->store_id);
        $discountAmount = $discountAmount ?? (float) $invoice->discount;

        // Original TAXABLE (pre-VAT) sum, not the tax-inclusive amount -
        // the discount is defined against, and distributed across, the
        // pre-VAT value of each line. Derived as amount - tax_amt per line
        // (see the loop below for why that's preferred over trusting the
        // taxable column directly), not by summing the taxable column,
        // for the same reliability reason.
        $originalTaxableSum = (float) $details->sum(function ($detail) {
            return ((float) ($detail->amount ?? 0)) - ((float) ($detail->tax_amt ?? 0));
        });

        $scaleFactor = $originalTaxableSum > 0
            ? ((float) $invoice->total - $discountAmount) / $originalTaxableSum
            : 1.0;

        // Reconciliation targets are derived from REAL math (the raw
        // per-line tax_amt/taxable scaled by scaleFactor, summed BEFORE any
        // rounding), never from a submitted total_tax directly - that
        // would make the last line bend to match whatever was submitted,
        // including a genuinely wrong submission. targetTaxableSum below is
        // safe to derive from $invoice->total and $invoice->discount
        // specifically because it is ALGEBRAICALLY IDENTICAL to
        // scaleFactor * originalTaxableSum (before rounding) by the
        // scaleFactor's own definition.
        $rawTaxTotal = 0.0;
        foreach ($details as $detail) {
            $rawTaxTotal += ((float) ($detail->tax_amt ?? 0)) * $scaleFactor;
        }

        $targetTaxSum     = round($rawTaxTotal, $decimals);
        $targetTaxableSum = round((float) $invoice->total - $discountAmount, $decimals);

        $runningTaxSum     = 0.0;
        $runningTaxableSum = 0.0;

        $detailsList = $details->values();
        $lastIndex   = $detailsList->count() - 1;

        foreach ($detailsList as $index => $detail) {
            // Derive taxable from amount - tax_amt rather than trusting the
            // taxable column directly. Mirrors the identical fix in the
            // /var/www/erp project's LineDiscountAllocator - taxable/
            // tax_amt/amount are supposed to satisfy taxable + tax_amt ==
            // amount for every line, but that invariant isn't guaranteed
            // at write time (e.g. a zero-VAT line can end up with taxable
            // left NULL/0 while amount is set correctly - see the
            // create_van_sale() zero-VAT bug fixed separately). Trusting
            // taxable as-is in that case silently zeroes out
            // discounted_taxable AND discounted_amount for an otherwise
            // perfectly valid line. Deriving from amount - tax_amt keeps
            // discounted_taxable + discounted_tax_amt == amount *
            // scaleFactor always, regardless of whether the taxable column
            // itself is trustworthy.
            $tax_amt = (float) ($detail->tax_amt ?? 0);
            $taxable = (float) ($detail->amount ?? 0) - $tax_amt;

            $discountedTaxable = $taxable * $scaleFactor;
            $discountedTaxAmt  = $tax_amt * $scaleFactor;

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
     * Every store has one default currency (currency table, is_default = 1)
     * with its own no_of_decimals - 2 for AED, but could be 3 for a Gulf
     * currency like KWD/BHD/OMR on a different store. Queried directly via
     * DB::table() (not a model) so this doesn't depend on this project
     * having its own Currency model - only on the shared table existing,
     * which it does since both projects use the same database. Confirmed
     * via SHOW TABLES that the table is spelled 'currency' (not
     * 'currancy', despite the /var/www/erp project's model being named
     * the misspelled `Currancy`).
     *
     * Public so GoodsOutApi/GoodsOutReturnApi can reuse the same lookup
     * for their own per-line tax rounding, instead of duplicating this
     * query.
     */
    public static function decimalsFor(int $storeId): int
    {
        static $storeDefaults = [];

        if (!array_key_exists($storeId, $storeDefaults)) {
            $storeDefaults[$storeId] = DB::table('currency')
                ->where('store_id', $storeId)
                ->where('is_default', 1)
                ->value('no_of_decimals');
        }

        return (int) ($storeDefaults[$storeId] ?? 2);
    }
}
