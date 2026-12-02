<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds reversal-tracking columns to card_reconciliation, mirroring the
 * reversal_invoice_no / reversal_date / reversal_reason / reversed_by /
 * reversed_at pattern already used on bank_reconciliation for PDC reversals.
 *
 * Without these, a reversed settlement's own row has no record of which
 * reversal document (CRR#) was raised against it, why, by whom, or when —
 * that information only lived in AccountTransactions/AuditLog until now.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::table('card_reconciliation', function (Blueprint $table) {
            $table->string('reversal_invoice_no')->nullable()->after('settlement_no');
            $table->date('reversal_date')->nullable()->after('reversal_invoice_no');
            $table->text('reversal_reason')->nullable()->after('reversal_date');
            $table->unsignedBigInteger('reversed_by')->nullable()->after('reversal_reason');
            $table->timestamp('reversed_at')->nullable()->after('reversed_by');
        });
    }

    public function down()
    {
        Schema::table('card_reconciliation', function (Blueprint $table) {
            $table->dropColumn([
                'reversal_invoice_no',
                'reversal_date',
                'reversal_reason',
                'reversed_by',
                'reversed_at',
            ]);
        });
    }
};
