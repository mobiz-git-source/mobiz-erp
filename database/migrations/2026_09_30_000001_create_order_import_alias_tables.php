<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Memory" for the order import:
 *  - product_import_aliases : order text / customer barcode  -> product (+ unit)
 *  - customer_import_aliases: order header / chain#branch     -> customer
 * Rows are written only when a Sales Order is actually submitted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_import_aliases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id')->index();
            $table->unsignedBigInteger('customer_id')->nullable()->index(); // null = all customers
            $table->string('alias_type', 10)->default('text');              // text | barcode
            $table->string('alias', 190);                                   // normalised text or barcode
            $table->string('sample_text', 255)->nullable();                 // what was actually written
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'alias_type', 'alias'], 'pia_lookup');
        });

        Schema::create('customer_import_aliases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('store_id')->index();
            $table->string('alias', 190);
            $table->string('sample_text', 255)->nullable();
            $table->unsignedBigInteger('customer_id')->index();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['store_id', 'alias'], 'cia_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_import_aliases');
        Schema::dropIfExists('customer_import_aliases');
    }
};
