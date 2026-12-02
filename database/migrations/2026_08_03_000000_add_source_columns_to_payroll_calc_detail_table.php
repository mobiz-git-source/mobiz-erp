<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds columns so PayrollCalcDetail can carry a reference back to the
     * exact row (PayrollOneTimeAllowance / PayrollDeduction) it came from.
     *
     * This is what lets confirm() mark rows as 'Posted' using their exact
     * ids instead of re-deriving a date window — the fix for deductions/
     * allowances silently going unposted (and being deducted twice) or
     * never being picked up at all.
     */
    public function up(): void
    {
        Schema::table('payroll_calc_details', function (Blueprint $table) {
            // 'one_time_allowance' | 'deduction' | null (basic/commission/OT/recurring allowance have no source row)
            $table->string('source_type', 40)->nullable()->after('amount');
            $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::table('payroll_calc_details', function (Blueprint $table) {
            $table->dropIndex(['source_type', 'source_id']);
            $table->dropColumn(['source_type', 'source_id']);
        });
    }
};
