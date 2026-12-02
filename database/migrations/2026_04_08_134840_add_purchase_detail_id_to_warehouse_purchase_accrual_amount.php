<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_purchase_accrual_amount', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_detail_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_purchase_accrual_amount', function (Blueprint $table) {
            $table->dropColumn('purchase_detail_id');
        });
    }
};
