<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ASSUMPTION (flagged, please adjust to your schema):
 * - `products` table exists with an auto-increment `id` primary key.
 * - `store` table exists with an auto-increment `id` primary key, and
 *   Auth::user()->store_id refers to it (matches the pattern used in the
 *   existing SalesMarginReportController).
 *
 * This table stores the user-entered "Standard Margin %" per product,
 * per store, so it persists and can be edited later. It is intentionally
 * separate from the `products` table so existing product data/migrations
 * are untouched — merge it into `products` instead if you'd rather keep
 * a single row per product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_standard_margins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('store')->cascadeOnDelete();

            // Stored as a percentage value, e.g. 30.00 means 30%.
            $table->decimal('standard_margin', 8, 2);

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // One standard margin per product per store.
            $table->unique(['product_id', 'store_id'], 'product_standard_margins_product_store_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_standard_margins');
    }
};
