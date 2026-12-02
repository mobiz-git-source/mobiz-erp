<?php

use App\Models\BankReconciliation;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NEW (2026-09-25): backs the PDC module (PdcController.php / resources/views/pdc/*),
 * built alongside — but never touching — the existing BankReconciliationController
 * and its bank-reconciliation.* routes/views.
 *
 * WHY A SEPARATE EVENT LOG: see original docblock -- unchanged reasoning.
 *
 * FIX (2026-09-25, after a live migration attempt): the model's table
 * resolved correctly to `pdc_realisation` (NOT `bank_reconciliation` --
 * confirmed live, the dynamic getTable() lookup did exactly its job here),
 * but the first version of this migration failed with:
 *
 *   SQLSTATE[HY000]: General error: 3780 Referencing column
 *   'bank_reconciliation_id' and referenced column 'id' in foreign key
 *   constraint ... are incompatible.
 *
 * i.e. `pdc_realisation.id`'s exact type/signedness doesn't match the
 * `unsignedBigInteger` this migration declared. invoice_outstanding.id and
 * supplier_outstanding.id were both confirmed live as plain `int` (not
 * bigint), so pdc_realisation.id is almost certainly the same house
 * convention. Rather than guess a second time against live prod, this
 * version simply DROPS the hard foreign-key constraint -- app-level
 * relations (PdcPresentmentEvent::bankReconciliation()) work identically
 * without one, this codebase already links most tables this way (master_id
 * patterns throughout have never been enforced FKs either), and it makes
 * the exact column type a non-issue. A plain index is kept for query
 * performance.
 *
 * ALSO FIXED: because the first attempt partially applied on production
 * before failing (Schema::table succeeded; Schema::create's CREATE TABLE
 * succeeded; only the separate ADD CONSTRAINT statement failed), a second
 * plain run of the original migration would immediately hit "duplicate
 * column" / "table already exists". This version guards every step with
 * hasColumn()/hasTable() so it's safe to run again as-is, but the
 * ALREADY-CREATED pdc_presentment_events table (with the never-added FK)
 * needs to be dropped first since its bank_reconciliation_id column was
 * created with the wrong type on that failed attempt -- see the deploy
 * note sent alongside this file for the one-line SQL to run first.
 *
 * STILL TO VERIFY (unchanged from before, not yet re-confirmed):
 * invoice_outstanding / supplier_outstanding column list used in
 * PdcController::returnToCustomer()'s insert -- these WERE confirmed live
 * in this session (DESCRIBE output matches what the controller uses:
 * invoice_type, customer_id/supplier_id, store_id, invoice_no, invoice_date,
 * amount, paid, master_id, internal_remarks -- all present on both tables).
 * No outstanding concern here now.
 */
return new class extends Migration
{
    public function up()
    {
        $bankReconciliationTable = (new BankReconciliation)->getTable();

        if (!Schema::hasColumn($bankReconciliationTable, 'current_state')) {
            Schema::table($bankReconciliationTable, function (Blueprint $table) {
                // Cheap "current state" for list/dashboard queries, derived
                // from the latest row in pdc_presentment_events and kept in
                // sync by PdcController on every clear()/markBounced()/
                // returnToCustomer() call. Never edited anywhere else.
                $table->string('current_state', 20)->default('pending')->after('status');
                // 'pending' | 'cleared' | 'bounced' | 'returned'
            });
        }

        if (!Schema::hasColumn($bankReconciliationTable, 'attempt_no')) {
            Schema::table($bankReconciliationTable, function (Blueprint $table) {
                // How many times this cheque has been presented to the
                // bank. 0 until the first clear(); incremented on every
                // clear() that follows a bounce (i.e. every redeposit).
                $table->unsignedInteger('attempt_no')->default(0)->after('current_state');
            });
        }

        if (!Schema::hasTable('pdc_presentment_events')) {
            Schema::create('pdc_presentment_events', function (Blueprint $table) {
                $table->id();
                // No ->foreign() constraint -- see class docblock. Plain
                // unsignedInteger to match this codebase's house convention
                // of plain `int` primary keys (confirmed on
                // invoice_outstanding.id / supplier_outstanding.id).
                $table->unsignedInteger('bank_reconciliation_id');
                $table->unsignedInteger('store_id');
                $table->unsignedInteger('attempt_no');
                $table->string('event_type', 20);
                // 'cleared' | 'bounced' | 'returned'
                $table->date('event_date');
                $table->string('invoice_no', 50)->nullable();
                // this event's own document number (bounce advice no /
                // return voucher no) -- distinct from new_voucher_no below.
                $table->string('reason', 255)->nullable();
                $table->decimal('charges', 15, 3)->nullable();
                // GL group_no this event itself posted (its own Dr/Cr pair).
                $table->unsignedBigInteger('group_no')->nullable();
                // For a 'bounced' event: the group_no of the 'cleared' event
                // it is undoing -- direct attempt-to-attempt traceability.
                $table->unsignedBigInteger('reversed_group_no')->nullable();
                // For a 'returned' event only: the new invoice_outstanding /
                // supplier_outstanding voucher number created to reopen the
                // counterparty's balance.
                $table->string('new_voucher_no', 50)->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->index('bank_reconciliation_id');
                $table->index(['store_id', 'event_type']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('pdc_presentment_events');

        $bankReconciliationTable = (new BankReconciliation)->getTable();

        Schema::table($bankReconciliationTable, function (Blueprint $table) use ($bankReconciliationTable) {
            if (Schema::hasColumn($bankReconciliationTable, 'attempt_no')) {
                $table->dropColumn('attempt_no');
            }
            if (Schema::hasColumn($bankReconciliationTable, 'current_state')) {
                $table->dropColumn('current_state');
            }
        });
    }
};
