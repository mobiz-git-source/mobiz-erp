<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_master', function (Blueprint $table) {
            // 1 = print our manufacturer details on the label (default), 0 = skip them
            // (storage temp + "Made in U.A.E" still print - they come from the store)
            $table->tinyInteger('manufacturer_details_required')->default(1)->after('distributor_id');
        });
    }

    public function down(): void
    {
        Schema::table('production_master', function (Blueprint $table) {
            $table->dropColumn('manufacturer_details_required');
        });
    }
};
