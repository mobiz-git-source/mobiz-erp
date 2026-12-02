<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Registers the two new bill_mode sequences this feature needs
 * ('party_offset', 'party_offset_reversal') for every EXISTING store.
 *
 * IMPORTANT: this only backfills current stores. Find wherever new stores
 * get their initial invoice_numbers rows provisioned today (a store-setup
 * controller/seeder — not something I have visibility into) and add these
 * two bill_modes there too, or a newly created store will hit the same
 * "No invoice_numbers row configured" exception the moment someone tries
 * to create their first offset.
 *
 * bill_prefix below ('OFF', 'OFR') is a guess at your naming convention
 * (matches PM/PI/RV-style short prefixes seen elsewhere) — adjust to
 * whatever convention the store actually uses before running this.
 *
 * ⚠ NOT populated: 'financial_year' is in InvoiceNumber's own $fillable
 * list, meaning some other bill_mode rows likely set it — I don't know if
 * it's a required NOT NULL column here or how existing rows populate it
 * (current FY string? null until year-end rollover code touches it?).
 * Check an existing row (e.g. `SELECT * FROM invoice_numbers WHERE
 * bill_mode = 'supplier_debit_note' LIMIT 1`) and match its shape before
 * running this.
 */
return new class extends Migration
{
    public function up()
    {
        $storeIds = DB::table('store')->pluck('id'); // adjust table name if different

        foreach ($storeIds as $storeId) {
            foreach (['party_offset' => 'OFF', 'party_offset_reversal' => 'OFR'] as $billMode => $prefix) {
                $exists = DB::table('invoice_numbers')
                    ->where('bill_mode', $billMode)
                    ->where('store_id', $storeId)
                    ->exists();

                if (!$exists) {
                    DB::table('invoice_numbers')->insert([
                        'bill_mode' => $billMode,
                        'bill_no' => 0,
                        'bill_prefix' => $prefix,
                        'store_id' => $storeId,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('invoice_numbers')->whereIn('bill_mode', ['party_offset', 'party_offset_reversal'])->delete();
    }
};
