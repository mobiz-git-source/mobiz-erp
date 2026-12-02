<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
{
    Schema::table('job_activities', function (Blueprint $table) {

        // ❌ DROP OLD COLUMNS
        $table->dropColumn([
            'expected_time',
            'start_date',
            'end_date',
            'department_id',
            'assigned_to',
            'actual_time'
        ]);

        // ✅ ADD NEW COLUMNS
        $table->decimal('tax_amount', 10, 2)->default(0)->after('currency_id');
        $table->decimal('total_amount', 10, 2)->default(0)->after('tax_amount');
    });
}

public function down()
{
    Schema::table('job_activities', function (Blueprint $table) {

        // rollback (re-add old columns)
        $table->dateTime('expected_time')->nullable();
        $table->date('start_date')->nullable();
        $table->date('end_date')->nullable();

        $table->unsignedBigInteger('department_id')->nullable();
        $table->unsignedBigInteger('assigned_to')->nullable();

        $table->decimal('actual_time', 10, 2)->nullable();

        // remove new columns
        $table->dropColumn(['tax_amount', 'total_amount']);
    });
}
};
