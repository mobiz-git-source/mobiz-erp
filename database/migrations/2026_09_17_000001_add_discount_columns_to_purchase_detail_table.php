<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * purchase_detail.taxable/tax_amt/amount are computed at store()/edit()
     * time, BEFORE the invoice-level discount is known — same situation
     * goods_out_detail was in before LineDiscountAllocator. These three
     * columns hold the POST-discount figures, computed once by
     * PurchaseLineDiscountAllocator at confirmation time, so every report/
     * export/accounting consumer reads the true post-discount value
     * directly instead of re-deriving it.
     *
     * Precision matches the existing sibling columns' total/places exactly
     * (taxable/tax_amt/amount are double(11,3) on the live schema), but
     * these new columns use DECIMAL rather than DOUBLE - decimal is exact
     * fixed-point storage, so no floating-point rounding drift accumulates
     * across the SUM()s this allocator and its hard-check reconciliation
     * rely on to match exactly.
     */
    public function up(): void
    {
        Schema::table('purchase_detail', function (Blueprint $table) {
            $table->decimal('discounted_taxable', 11, 3)->default(0)->after('amount');
            $table->decimal('discounted_tax_amt', 11, 3)->default(0)->after('discounted_taxable');
            $table->decimal('discounted_amount', 11, 3)->default(0)->after('discounted_tax_amt');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_detail', function (Blueprint $table) {
            $table->dropColumn(['discounted_taxable', 'discounted_tax_amt', 'discounted_amount']);
        });
    }
};
