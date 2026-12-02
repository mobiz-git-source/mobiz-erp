<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * is_sellable controls whether a unit shows up for sale in the app
     * (Sales/Goods Out dropdowns, price matrix, etc.).
     *
     * This is intentionally separate from `active`:
     *  - `active` is structural — the base unit must always stay active
     *    because other units convert from it (qty conversions, stock math).
     *  - `is_sellable` is purely a "can this unit be sold right now" flag,
     *    and CAN be set to 0 even for the base unit (e.g. blocking loose
     *    PCS sales while still allowing CTN, or vice versa).
     *
     * Defaults to 1 so existing rows keep behaving exactly as before.
     */
    public function up(): void
    {
        Schema::table('product_detail', function (Blueprint $table) {
            $table->boolean('is_sellable')->default(1)->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('product_detail', function (Blueprint $table) {
            $table->dropColumn('is_sellable');
        });
    }
};
