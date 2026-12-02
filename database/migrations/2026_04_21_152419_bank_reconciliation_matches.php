<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // database/migrations/xxxx_add_match_group_id_to_bank_reconciliation_matches.php
public function up()
{
    Schema::table('bank_reconciliation_matches', function (Blueprint $table) {
        $table->unsignedBigInteger('match_group_id')
              ->nullable()
              ->after('match_type')
              ->comment('Groups all GL entries in a composite match; equals statement_line_id');
        $table->index('match_group_id');
    });
}

public function down()
{
    Schema::table('bank_reconciliation_matches', function (Blueprint $table) {
        $table->dropIndex(['match_group_id']);
        $table->dropColumn('match_group_id');
    });
}
};
