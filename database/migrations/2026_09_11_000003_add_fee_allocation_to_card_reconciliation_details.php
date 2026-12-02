<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds fee_allocation to card_reconciliation_details -- stored on the
 * settlement's COMMISSION-type row (the closest thing this schema has to a
 * settlement "header" record). This is an internally-allocated portion of
 * the gross commission that gets posted to a separate Fee Allocation GL
 * account instead of the supplier's commission payable, so:
 *
 *   posted_amount (COMMISSION row) = GROSS commission for the settlement (unchanged)
 *   fee_allocation                  = the portion carved out of that gross figure
 *   net commission posted to Supplier Payable = posted_amount - fee_allocation
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('card_reconciliation_details', function (Blueprint $table) {
            $table->decimal('fee_allocation', 15, 3)->default(0)->after('posted_amount');
        });
    }

    public function down()
    {
        Schema::table('card_reconciliation_details', function (Blueprint $table) {
            $table->dropColumn('fee_allocation');
        });
    }
};
