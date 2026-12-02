<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dedicated, isolated counter table for global (non-store-scoped)
     * sequence generators used by THIS app (api) -- currently:
     * stock_transaction_group and warehouse_stock_transaction_group group
     * numbers, claimed via SystemCounter::next($key).
     *
     * Previously these lived as two rows in invoice_numbers (store_id=0,
     * bill_type='system', blank bill_prefix), a table that is otherwise a
     * general-purpose, admin-editable voucher-numbering config table. That
     * meant any future work against invoice_numbers -- a bulk bill_prefix
     * correction, a new UNIQUE constraint, an admin screen for managing
     * bill_type/bill_prefix rows -- could touch, duplicate, or delete these
     * two special-purpose rows without anything in the schema distinguishing
     * them from a real voucher-numbering row.
     *
     * NAMED api_system_counters (2026-09-30 decision) rather than a bare
     * system_counters, because stock_transactions/warehouse_stock_transactions
     * are written by BOTH this app (api, via this counter) AND the erp web
     * app (still via its own, separate Model::max('group_no')+1 pattern in
     * ~20+ controllers -- not yet migrated, deliberately deferred given the
     * number of files involved). The two mechanisms are NOT the same
     * counter: erp's max()+1 reads the table's live max each time, so it
     * naturally stays ahead of whatever this table has produced, as long as
     * this app's claim-then-insert happens promptly (no long gap between
     * SystemCounter::next() and the row actually being written/committed --
     * during that gap erp's max() won't see the claimed number yet and could
     * theoretically assign the same value). This is an accepted interim
     * tradeoff, not a full fix.
     *
     * Plan going forward: erp will get its own equivalent counter table,
     * and once every erp call site is migrated onto it, the two can be
     * unified into one genuinely shared counter. Until then, keeping this
     * one prefixed api_ avoids any accidental assumption that it is
     * already the single source of truth for the group_no space.
     *
     * NOTE: this migration creates the empty table only. The two counter
     * rows are seeded manually as part of the cutover (see deployment
     * notes) so the seeded value reflects the invoice_numbers counter's
     * value at the exact moment of cutover, not whatever it was when this
     * migration was written -- the old mechanism keeps incrementing right
     * up until VanRequestApiController is redeployed to use the new one.
     */
    public function up(): void
    {
        Schema::create('api_system_counters', function (Blueprint $table) {
            $table->id();
            $table->string('counter_key', 100)->unique();
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_system_counters');
    }
};
