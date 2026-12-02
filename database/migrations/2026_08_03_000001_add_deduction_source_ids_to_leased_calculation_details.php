<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * leased_calculation_details currently stores a single lump 'deduction'
     * amount per employee with no reference back to the payroll_deduction
     * row(s) it came from — which is exactly why loan EMIs deducted through
     * the leased flow never get marked Paid: there's no way to identify
     * which deduction row(s) contributed to that lump sum at confirm time.
     *
     * This column holds a comma-separated list of payroll_deduction.id
     * values that made up the 'deduction' amount for that employee/period,
     * so LeasedCalculationController::confirm() can post back exact rows
     * the same way PayrollCalculationController does.
     */
    public function up(): void
    {
        Schema::table('leased_calc_details', function (Blueprint $table) {
            $table->text('deduction_source_ids')->nullable()->after('deduction');
            $table->text('allowance_source_ids')->nullable()->after('allowance');
        });
    }

    public function down(): void
    {
        Schema::table('leased_calc_details', function (Blueprint $table) {
            $table->dropColumn(['deduction_source_ids', 'allowance_source_ids']);
        });
    }
};
