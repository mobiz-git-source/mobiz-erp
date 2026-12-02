<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Stores the "Budget / Standard" purchase cost per Product + Supplier,
     * for a given period (monthly or yearly). Used to power the
     * Purchase Cost Variance Report's Budget columns.
     */
    public function up(): void
    {
        Schema::create('purchase_budgets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('supplier_id');

            // 1 = Monthly, 2 = Yearly
            $table->tinyInteger('period_type')->default(1);
            $table->unsignedSmallInteger('period_year');
            // 1-12, null when period_type = Yearly
            $table->unsignedTinyInteger('period_month')->nullable();

            $table->decimal('budget_amount', 15, 2)->default(0);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['store_id', 'product_id', 'supplier_id', 'period_type', 'period_year', 'period_month'],
                'purchase_budget_unique'
            );
            $table->index(['store_id', 'product_id']);
            $table->index(['store_id', 'supplier_id']);
            $table->index(['store_id', 'period_year', 'period_month']);

            $table->foreign('product_id')->references('id')->on('products');
            $table->foreign('supplier_id')->references('id')->on('suppliers');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_budgets');
    }
};
