<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The `rate` column on purchase_detail is a per-unit price, not a currency
 * total. At double(11,3) it only keeps 3 decimal places, so any rate that
 * genuinely needs a 4th+ decimal (common for cheap items bought in bulk,
 * e.g. AED 0.0075 per sticker) gets silently rounded on save
 * (0.0075 -> 0.008). At high quantities that tiny per-unit rounding turns
 * into a large absolute difference (e.g. 70,000 pcs * 0.0005 = AED 35),
 * which then throws off downstream GL debit/credit balancing whenever the
 * amount is recalculated as quantity * rate instead of using the stored
 * `taxable` total.
 *
 * Widening rate to 6 decimal places gives enough headroom for low-value,
 * high-volume line items without changing behavior for normal rates.
 * `quantity` is left alone; `taxable` / `amount` / `tax_amt` are currency
 * totals and 3 decimals is already more than enough for those.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `purchase_detail` MODIFY `rate` double(15,6) NOT NULL DEFAULT 0.000000');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `purchase_detail` MODIFY `rate` double(11,3) NOT NULL DEFAULT 0.000');
    }
};
