<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Narration typed on the Create Sales Order screen (was not being stored).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('goods_out_order', 'narration')) {
            Schema::table('goods_out_order', function (Blueprint $table) {
                $table->text('narration')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('goods_out_order', 'narration')) {
            Schema::table('goods_out_order', function (Blueprint $table) {
                $table->dropColumn('narration');
            });
        }
    }
};
