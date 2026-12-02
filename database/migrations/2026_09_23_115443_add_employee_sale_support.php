<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds "sale to employee" support:
     *  - goods_out: sale_to / employee_id, customer_id made nullable
     *  - pos_payroll_deductions: staging table mirroring purchase_payroll_deductions,
     *    but linked to a goods_out (POS) invoice instead of a purchase invoice
     *  - payroll_deduction: source_type (+ pos_deduction_id) so every deduction row
     *    can be unambiguously traced back to its origin (purchase / pos / loan / manual),
     *    with a backfill for existing rows.
     */
    public function up(): void
    {
        Schema::table('goods_out', function (Blueprint $table) {
            $table->string('sale_to', 20)->default('customer')->after('customer_id');
            $table->unsignedBigInteger('employee_id')->nullable()->after('sale_to');
            $table->index('employee_id');
        });

        // customer_id must be nullable for employee-mode sales (this app's
        // migrations don't consistently have doctrine/dbal installed, so we
        // do this with a raw statement rather than ->nullable()->change()).
        DB::statement('ALTER TABLE goods_out MODIFY customer_id BIGINT UNSIGNED NULL');

        Schema::create('pos_payroll_deductions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('goods_out_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('allowance_id')->nullable();
            $table->date('deduction_date')->nullable();
            $table->decimal('amount', 18, 4)->default(0);
            $table->string('narration')->nullable();
            $table->unsignedBigInteger('store_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('goods_out_id');
            $table->index('employee_id');
        });

        Schema::table('payroll_deduction', function (Blueprint $table) {
            $table->string('source_type', 20)->nullable()->after('purchase_deduction_id');
            $table->unsignedBigInteger('pos_deduction_id')->nullable()->after('source_type');
            $table->index('pos_deduction_id');
        });

        // Backfill source_type on existing rows so nothing is left ambiguous.
        DB::table('payroll_deduction')->whereNotNull('purchase_deduction_id')->update(['source_type' => 'purchase']);
        DB::table('payroll_deduction')->whereNull('purchase_deduction_id')->whereNotNull('loan_id')->update(['source_type' => 'loan']);
        DB::table('payroll_deduction')->whereNull('source_type')->update(['source_type' => 'manual']);
    }

    public function down(): void
    {
        Schema::table('payroll_deduction', function (Blueprint $table) {
            $table->dropIndex(['pos_deduction_id']);
            $table->dropColumn(['source_type', 'pos_deduction_id']);
        });

        Schema::dropIfExists('pos_payroll_deductions');

        DB::statement('ALTER TABLE goods_out MODIFY customer_id BIGINT UNSIGNED NOT NULL');

        Schema::table('goods_out', function (Blueprint $table) {
            $table->dropIndex(['employee_id']);
            $table->dropColumn(['sale_to', 'employee_id']);
        });
    }
};
