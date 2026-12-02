<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// IMPORTANT: Do not run this migration until every existing row in
// qc_parameters has a qc_parameter_type_id set (backfill via the UI or
// a data-fix script). Run it as a separate deploy step after backfilling.
//
// The original foreign key was created with ->nullOnDelete() (ON DELETE
// SET NULL). MySQL refuses to make the column NOT NULL while that action
// is attached to the FK, since deleting the parent row would then try to
// set NULL into a NOT NULL column (MySQL error 1830). So this migration
// drops the FK, changes the column to NOT NULL, then recreates the FK
// with RESTRICT instead — which also happens to be the right behavior:
// it stops a QC type from being deleted while parameters still use it.

return new class extends Migration
{
    public function up()
    {
        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->dropForeign(['qc_parameter_type_id']);
        });

        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->foreignId('qc_parameter_type_id')->nullable(false)->change();
        });

        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->foreign('qc_parameter_type_id')
                ->references('id')->on('qc_parameter_types')
                ->restrictOnDelete();
        });
    }

    public function down()
    {
        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->dropForeign(['qc_parameter_type_id']);
        });

        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->foreignId('qc_parameter_type_id')->nullable()->change();
        });

        Schema::table('qc_parameters', function (Blueprint $table) {
            $table->foreign('qc_parameter_type_id')
                ->references('id')->on('qc_parameter_types')
                ->nullOnDelete();
        });
    }
};
