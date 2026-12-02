<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Registers the 'card-reconciliation-reversal' bill_mode sequence for every
 * existing store -- gives Card Reconciliation reversal documents their own
 * distinct prefix (CRR), separate from the original settlement's
 * 'card-reconciliation' sequence, so a reversal never reuses/collides with a
 * settlement number.
 *
 * IMPORTANT: only backfills current stores -- add this bill_mode wherever
 * new stores get their initial invoice_numbers rows provisioned, same note
 * as the customer_refund (CRF) seeder this one is modelled on.
 *
 * bill_prefix ('CRR') -- distinct from 'CRF' (Customer Refund) and 'card-
 * reconciliation's own settlement prefix; verify it's clear against the
 * live invoice_numbers table for your environment before running in
 * production, same as was done for CRF.
 */
return new class extends Migration
{
    public function up()
    {
        $storeIds = DB::table('store')->pluck('id');

        foreach ($storeIds as $storeId) {
            $exists = DB::table('invoice_numbers')
                ->where('bill_mode', 'card-reconciliation-reversal')
                ->where('store_id', $storeId)
                ->exists();

            if (!$exists) {
                DB::table('invoice_numbers')->insert([
                    'bill_mode' => 'card-reconciliation-reversal',
                    'bill_no' => 0,
                    'bill_prefix' => 'CRR',
                    'store_id' => $storeId,
                ]);
            }
        }
    }

    public function down()
    {
        DB::table('invoice_numbers')->where('bill_mode', 'card-reconciliation-reversal')->delete();
    }
};
