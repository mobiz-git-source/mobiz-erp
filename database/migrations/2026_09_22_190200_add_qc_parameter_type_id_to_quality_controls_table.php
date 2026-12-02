<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('quality_controls', function (Blueprint $table) {
            $table->foreignId('qc_parameter_type_id')
                ->nullable()
                ->after('product_id')
                ->constrained('qc_parameter_types')
                ->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('quality_controls', function (Blueprint $table) {
            $table->dropForeign(['qc_parameter_type_id']);
            $table->dropColumn('qc_parameter_type_id');
        });
    }
};
