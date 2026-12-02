<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Registers the 'customer_refund' bill_mode sequence for every existing
 * store -- gives Customer Refund vouchers their own distinct prefix,
 * separate from Supplier Payment's 'pm_payments' (PM####) sequence, per
 * explicit requirement.
 *
 * IMPORTANT: only backfills current stores -- add this bill_mode wherever
 * new stores get their initial invoice_numbers rows provisioned, same
 * note as the party_offset seeder.
 *
 * bill_prefix ('CRF') -- confirmed clear against the live invoice_numbers
 * table (2026-09-08): the only near-collision was 'RF', which turned out
 * to belong to bill_mode='sales_invoice', a per-customer custom prefix
 * override unrelated to this feature. 'CRF' chosen over the shorter 'CR'
 * to avoid any visual ambiguity with CN/CNR/SCN (all Credit Note related)
 * already in heavy use in the same table.
 */
return new class extends Migration
{
    public function up()
    {
        $storeIds = DB::table('store')->pluck('id');

        foreach ($storeIds as $storeId) {
            $exists = DB::table('invoice_numbers')
                ->where('bill_mode', 'customer_refund')
                ->where('store_id', $storeId)
                ->exists();

            if (!$exists) {
                DB::table('invoice_numbers')->insert([
                    'bill_mode' => 'customer_refund',
                    'bill_no' => 0,
                    'bill_prefix' => 'CRF',
                    'store_id' => $storeId,
                ]);
            }
        }
    }

    public function down()
    {
        DB::table('invoice_numbers')->where('bill_mode', 'customer_refund')->delete();
    }
};
