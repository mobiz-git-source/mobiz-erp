<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds fee_allocation to card_reconciliation itself. This is a calculation-only
 * field: the create page subtracts it from the raw (allocated - doc) figure to
 * arrive at commission_amount BEFORE the settlement is ever submitted, so by the
 * time store() runs, commission_amount is already the corrected/lower value.
 *
 * fee_allocation is stored here purely as a record of how that commission_amount
 * was arrived at -- it does NOT drive any separate GL posting. It's stamped onto
 * every card_reconciliation row belonging to the settlement, same as
 * settlement_no/settlement_date/etc. already are.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('card_reconciliation', function (Blueprint $table) {
            $table->decimal('fee_allocation', 15, 3)->default(0)->after('applied_commission');
        });
    }

    public function down()
    {
        Schema::table('card_reconciliation', function (Blueprint $table) {
            $table->dropColumn('fee_allocation');
        });
    }
};
