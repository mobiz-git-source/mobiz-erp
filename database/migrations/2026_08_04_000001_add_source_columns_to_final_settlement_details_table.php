<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * final_settlement_details only stored a component id, not which
     * specific PayrollDeduction/PayrollOneTimeAllowance row it came from.
     * Worse than the other flows: FinalSettlementController::confirm() had
     * NO loan/EMI handling at all - it blindly marked every outstanding
     * deduction for the employee as Posted, unscoped by date or relevance,
     * silently orphaning any loan-linked ones (marked "used" but the loan
     * never learned the money moved). This migration is step one of fixing
     * that, mirroring payroll_calc_detail / leased_calc_details /
     * leave_settlement_details.
     */
    public function up(): void
    {
        Schema::table('final_settlement_details', function (Blueprint $table) {
            $table->string('source_type', 40)->nullable()->after('amount');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::table('final_settlement_details', function (Blueprint $table) {
            $table->dropIndex(['source_type', 'source_id']);
            $table->dropColumn(['source_type', 'source_id']);
        });
    }
};
