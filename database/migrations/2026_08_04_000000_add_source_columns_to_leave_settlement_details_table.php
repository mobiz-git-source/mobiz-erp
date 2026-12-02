<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * leave_settlement_details only stored a component id (the GL/allowance
     * component), not which specific PayrollDeduction/PayrollOneTimeAllowance
     * row it came from — exactly the same gap that caused loan deductions
     * confirmed through a Leave Settlement to never update the linked loan.
     * Mirrors the fix already applied to payroll_calc_detail and
     * leased_calc_details.
     */
    public function up(): void
    {
        Schema::table('leave_settlement_details', function (Blueprint $table) {
            $table->string('source_type', 40)->nullable()->after('amount');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::table('leave_settlement_details', function (Blueprint $table) {
            $table->dropIndex(['source_type', 'source_id']);
            $table->dropColumn(['source_type', 'source_id']);
        });
    }
};
