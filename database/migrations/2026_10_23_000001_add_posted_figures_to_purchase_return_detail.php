<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-10-23 — purchase_return_detail gets the same POSTED figures that
 * purchase_detail already has (discounted_taxable / discounted_tax_amt /
 * discounted_amount), and every confirmed return is backfilled, so the
 * purchase report adds up to what was posted.
 *
 * Per return (same rule as WarehouseController::purchaseReturnSyncPostedLines):
 *   - each line's taxable minus its share of the header discount
 *     (by line value, rounding remainder to the largest line)
 *   - header VAT shared by each line's own VAT (zero-VAT lines stay zero,
 *     remainder to the line with the most VAT)
 * Lines then add up exactly to the header discount, VAT and grand total
 * less round off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_return_detail', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_return_detail', 'discounted_taxable')) {
                $table->double('discounted_taxable', 11, 3)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('purchase_return_detail', 'discounted_tax_amt')) {
                $table->double('discounted_tax_amt', 11, 3)->nullable()->after('discounted_taxable');
            }
            if (!Schema::hasColumn('purchase_return_detail', 'discounted_amount')) {
                $table->double('discounted_amount', 11, 3)->nullable()->after('discounted_tax_amt');
            }
        });

        $decimalsByStore = [];
        $headerQuery = DB::table('purchase_return')->where('status', 2);
        if (Schema::hasColumn('purchase_return', 'deleted_at')) {
            $headerQuery->whereNull('deleted_at');
        }
        $headers = $headerQuery->get();

        foreach ($headers as $header) {
            if (!array_key_exists($header->store_id, $decimalsByStore)) {
                $decimalsByStore[$header->store_id] = (int) (\App\Models\Currancy::where('store_id', $header->store_id)
                    ->where('is_default', 1)->value('no_of_decimals') ?? 2);
            }
            $dec = $decimalsByStore[$header->store_id];

            $lines = DB::table('purchase_return_detail')
                ->where('purchase_id', $header->id)->whereNull('deleted_at')
                ->orderBy('id')->get(['id', 'taxable', 'tax_amt'])->values();

            foreach (self::posted($lines->all(), (float) $header->discounted_amount, (float) $header->total_tax, $dec) as $id => $row) {
                DB::table('purchase_return_detail')->where('id', $id)->update($row);
            }
        }
    }

    public function down(): void
    {
        Schema::table('purchase_return_detail', function (Blueprint $table) {
            $table->dropColumn(['discounted_taxable', 'discounted_tax_amt', 'discounted_amount']);
        });
    }

    /** @return array<int, array{discounted_taxable: float, discounted_tax_amt: float, discounted_amount: float}> keyed by line id */
    public static function posted(array $lines, float $headerDiscount, float $headerTax, int $dec): array
    {
        if (!$lines) {
            return [];
        }

        $gross = [];
        $grossSum = 0;
        foreach ($lines as $i => $l) {
            $gross[$i] = round((float) $l->taxable, $dec);
            $grossSum += $gross[$i];
        }
        $grossSum = round($grossSum, $dec);

        $discount = round(max(0, min($headerDiscount, $grossSum)), $dec);
        $disc = [];
        $allocated = 0;
        $largest = null;
        foreach ($lines as $i => $l) {
            $disc[$i] = $grossSum > 0 ? round($discount * $gross[$i] / $grossSum, $dec) : 0;
            $allocated += $disc[$i];
            if ($largest === null || $gross[$i] > $gross[$largest]) {
                $largest = $i;
            }
        }
        if ($largest !== null) {
            $disc[$largest] = round($disc[$largest] + round($discount - $allocated, $dec), $dec);
        }

        $taxTotal = round($headerTax, $dec);
        $weightSum = 0;
        foreach ($lines as $l) {
            $weightSum += max(0, (float) $l->tax_amt);
        }
        $tax = [];
        $allocated = 0;
        $largestTax = null;
        foreach ($lines as $i => $l) {
            $w = max(0, (float) $l->tax_amt);
            $tax[$i] = $weightSum > 0 ? round($taxTotal * $w / $weightSum, $dec) : 0;
            $allocated += $tax[$i];
            if ($w > 0 && ($largestTax === null || $w > max(0, (float) $lines[$largestTax]->tax_amt))) {
                $largestTax = $i;
            }
        }
        if ($largestTax !== null) {
            $tax[$largestTax] = round($tax[$largestTax] + round($taxTotal - $allocated, $dec), $dec);
        }

        $out = [];
        foreach ($lines as $i => $l) {
            $net = round($gross[$i] - $disc[$i], $dec);
            $out[$l->id] = [
                'discounted_taxable' => $net,
                'discounted_tax_amt' => $tax[$i],
                'discounted_amount'  => round($net + $tax[$i], $dec),
            ];
        }
        return $out;
    }
};
