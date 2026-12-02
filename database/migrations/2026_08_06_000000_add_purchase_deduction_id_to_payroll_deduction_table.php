<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * WarehousePurchaseController has been writing 'purchase_deduction_id'
     * into every PayrollDeduction::create() call for purchase-driven
     * deductions, but the column apparently doesn't exist on the real
     * table (confirmed via a direct query failing with "Unknown column").
     * If it's genuinely missing, Eloquent's mass-assignment has been
     * silently dropping that field on every insert - meaning the link
     * between a deduction and the purchase it came from was likely never
     * actually persisted for any existing row.
     *
     * Only run this if DESCRIBE payroll_deduction confirms the column is
     * truly absent (not just named slightly differently) - if it turns out
     * to exist under a different name, this migration should be skipped
     * and the code adjusted to use the real name instead.
     */
    public function up(): void
    {
        Schema::table('payroll_deduction', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_deduction_id')->nullable()->after('loan_emi_detail_id');
            $table->index('purchase_deduction_id');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_deduction', function (Blueprint $table) {
            $table->dropIndex(['purchase_deduction_id']);
            $table->dropColumn('purchase_deduction_id');
        });
    }
};
