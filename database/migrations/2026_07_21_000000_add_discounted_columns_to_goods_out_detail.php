<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the "real" post-discount figures to goods_out_detail, computed once
 * at invoice save time (see App\Services\LineDiscountAllocator) instead of
 * being re-derived every time a report or export runs.
 *
 * These are ADDITIVE columns - taxable/tax_amt/amount are left untouched,
 * since other consumers (COGS, SalesIntegrationDetail, XactSalesIntegration
 * Detail, accounting entries) may depend on those pre-discount figures for
 * their own purposes and we don't want to risk changing their meaning.
 *
 * Nullable by design: NULL means "not yet backfilled" - reports fall back
 * to the on-the-fly calculation for those rows until the backfill command
 * has run (see goods-out:backfill-line-discounts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_out_detail', function (Blueprint $table) {
            $table->decimal('discounted_taxable', 15, 3)->nullable()->after('taxable');
            $table->decimal('discounted_tax_amt', 15, 3)->nullable()->after('tax_amt');
            $table->decimal('discounted_amount', 15, 3)->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('goods_out_detail', function (Blueprint $table) {
            $table->dropColumn(['discounted_taxable', 'discounted_tax_amt', 'discounted_amount']);
        });
    }
};
