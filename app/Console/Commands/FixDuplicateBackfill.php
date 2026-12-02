<?php

namespace App\Console\Commands;

use App\Models\GroupChequeCollection;
use App\Models\InvoiceOutstanding;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * ✅ FIX (2026-09-11): repairs the damage from an earlier version of
 * receipts:backfill-outstanding, which inserted a brand-new
 * InvoiceOutstanding row for every unlinked ChequeCollectionDetail --
 * instead of first checking whether a matching row ALREADY existed
 * (unlinked, from before ccd_id existed as a traceability column) and
 * linking that one instead. Store 18's live run inserted 12,639 rows this
 * way; an unknown share of those are duplicates of pre-existing rows.
 *
 * For every backfilled row (internal_remarks LIKE 'Backfilled%'), this
 * looks for a pre-existing "original" row on the same receipt with the same
 * customer_id and amount (unlinked, i.e. ccd_id IS NULL, and NOT itself a
 * backfilled/linked row from this tooling). Two outcomes:
 *
 *  1. Exact per-allocation match found -> the ORIGINAL row is updated with
 *     the backfilled row's ccd_id (this is what should have happened the
 *     first time), and the wrongly-inserted duplicate is soft-deleted.
 *
 *  2. No single match, but the SUM of several still-unmatched backfilled
 *     rows for the same customer equals an original unlinked row's amount
 *     -> that's the lump-sum case (e.g. GR0033): all of those duplicates
 *     are soft-deleted, the original lump row is left as the sole record,
 *     unlinked (matching how the corrected backfill command already
 *     treats this case).
 *
 * Backfilled rows with NO matching original at all are left completely
 * untouched -- those were genuinely missing and are correct as inserted.
 *
 * Nothing is hard-deleted. Every change is logged to internal_remarks.
 *
 * Usage:
 *   php artisan receipts:fix-duplicate-backfill --dry-run --store_id=18
 *   php artisan receipts:fix-duplicate-backfill --store_id=18
 */
class FixDuplicateBackfill extends Command
{
    protected $signature = 'receipts:fix-duplicate-backfill
                            {--store_id= : Only process this store_id}
                            {--dry-run : Show what would change without writing anything}
                            {--details : Print every row-level action (default: summary + progress only)}';

    protected $description = 'Repair InvoiceOutstanding rows wrongly duplicated by an earlier version of receipts:backfill-outstanding.';

    protected $showDetails = false;

    public function handle()
    {
        $storeId = $this->option('store_id');
        $dryRun  = (bool) $this->option('dry-run');
        $this->showDetails = (bool) $this->option('details');

        $this->info($dryRun
            ? '=== DRY RUN — no changes will be written ==='
            : '=== LIVE RUN — changes WILL be written ===');

        if ($storeId) {
            $this->info("Scoped to store_id = {$storeId}");
        }

        $groupTable = (new GroupChequeCollection)->getTable();

        // Every receipt that has at least one row we backfilled.
        $masterIdsQuery = InvoiceOutstanding::whereNull('deleted_at')
            ->where('internal_remarks', 'like', 'Backfilled%')
            ->whereNotNull('ccd_id');

        if ($storeId) {
            $masterIdsQuery->where('store_id', $storeId);
        }

        $masterIds = $masterIdsQuery->distinct()->pluck('master_id')->values();
        $totalMasters = $masterIds->count();
        $this->comment("  (receipts with at least one backfilled row to check: {$totalMasters})");

        $linkedNow = 0;
        $deletedAsDuplicate = 0;
        $leftAlone = 0;
        $processed = 0;

        foreach ($masterIds->chunk(100) as $masterIdChunk) {
            $processed += $masterIdChunk->count();
            $this->comment("  ...processed {$processed}/{$totalMasters} receipts (linked={$linkedNow}, duplicates removed={$deletedAsDuplicate}, left alone={$leftAlone})");

            DB::transaction(function () use ($masterIdChunk, $dryRun, &$linkedNow, &$deletedAsDuplicate, &$leftAlone) {
                $allRows = InvoiceOutstanding::whereNull('deleted_at')
                    ->where('invoice_type', 'Receipt')
                    ->whereIn('master_id', $masterIdChunk)
                    ->orderBy('id')
                    ->get()
                    ->groupBy('master_id');

                foreach ($masterIdChunk as $masterId) {
                    $rows = $allRows->get($masterId, collect());

                    $backfilled = $rows->filter(fn ($r) => str_starts_with((string) $r->internal_remarks, 'Backfilled'));
                    $originals  = $rows->filter(fn ($r) => is_null($r->ccd_id)
                        && !str_starts_with((string) $r->internal_remarks, 'Backfilled')
                        && !str_contains((string) $r->internal_remarks, 'receipts:backfill-outstanding'));

                    if ($backfilled->isEmpty() || $originals->isEmpty()) {
                        // Nothing to reconcile against -- these backfilled
                        // rows had no pre-existing counterpart, so they were
                        // genuinely missing and are correct as-is.
                        $leftAlone += $backfilled->count();
                        continue;
                    }

                    $originalsPool = $originals->values();
                    $consumed = [];
                    $stillUnmatched = collect();

                    foreach ($backfilled as $dupRow) {
                        $matchIndex = null;
                        foreach ($originalsPool as $idx => $orig) {
                            if (isset($consumed[$idx])) continue;
                            if ((int) $orig->customer_id !== (int) $dupRow->customer_id) continue;
                            if (abs((float) $orig->amount - (float) $dupRow->amount) < 0.01) {
                                $matchIndex = $idx;
                                break;
                            }
                        }

                        if ($matchIndex !== null) {
                            $consumed[$matchIndex] = true;
                            $orig = $originalsPool[$matchIndex];

                            if ($this->showDetails) {
                                $this->line("  [FIX] receipt #{$masterId}: link original row #{$orig->id} <- ccd_id={$dupRow->ccd_id}, remove duplicate row #{$dupRow->id}");
                            }

                            if (!$dryRun) {
                                $orig->ccd_id = $dupRow->ccd_id;
                                $orig->internal_remarks = trim(($orig->internal_remarks ?? '') . ' '
                                    . 'Corrected ' . now()->toDateTimeString()
                                    . ' by receipts:fix-duplicate-backfill: linked after duplicate row #' . $dupRow->id . ' was found and removed.');
                                $orig->save();

                                $dupRow->deleted_at = now();
                                $dupRow->internal_remarks = trim(($dupRow->internal_remarks ?? '') . ' '
                                    . 'Removed ' . now()->toDateTimeString()
                                    . ' by receipts:fix-duplicate-backfill: duplicate of original row #' . $orig->id . ', which has been linked instead.');
                                $dupRow->save();
                            }

                            $linkedNow++;
                            $deletedAsDuplicate++;
                        } else {
                            $stillUnmatched->push($dupRow);
                        }
                    }

                    if ($stillUnmatched->isEmpty()) {
                        continue;
                    }

                    // Lump-sum case: leftover originals (unconsumed) whose
                    // amount matches the SUM of remaining unmatched
                    // duplicates for the same customer.
                    $leftoverOriginals = $originalsPool->filter(fn ($o, $idx) => !isset($consumed[$idx]));
                    $byCustomer = $stillUnmatched->groupBy('customer_id');

                    foreach ($byCustomer as $customerId => $dupRows) {
                        $leftoverForCustomer = $leftoverOriginals->where('customer_id', $customerId);
                        $sumDup = $dupRows->sum('amount');
                        $sumOrig = $leftoverForCustomer->sum('amount');

                        if ($leftoverForCustomer->isNotEmpty() && abs($sumOrig - $sumDup) < 0.01) {
                            $this->warn("  [FIX-LUMPSUM] receipt #{$masterId} customer_id={$customerId}: "
                                . $dupRows->count() . " duplicate row(s) totalling {$sumDup} match original lump row(s) totalling {$sumOrig}. Removing duplicates, leaving original lump row(s) as-is.");

                            foreach ($dupRows as $dupRow) {
                                if (!$dryRun) {
                                    $dupRow->deleted_at = now();
                                    $dupRow->internal_remarks = trim(($dupRow->internal_remarks ?? '') . ' '
                                        . 'Removed ' . now()->toDateTimeString()
                                        . ' by receipts:fix-duplicate-backfill: lump-sum duplicate, original row(s) already cover this total.');
                                    $dupRow->save();
                                }
                                $deletedAsDuplicate++;
                            }
                        } else {
                            // No reconciling original at all -- genuinely
                            // missing, leave the backfilled row alone.
                            $leftAlone += $dupRows->count();
                        }
                    }
                }
            });
        }

        $this->newLine();
        $this->info("Originals linked (ccd_id set): {$linkedNow}");
        $this->info("Duplicate rows removed (soft-deleted): {$deletedAsDuplicate}");
        $this->info("Backfilled rows left alone (genuinely missing, no original found): {$leftAlone}");

        if ($dryRun) {
            $this->newLine();
            $this->comment('This was a dry run. Re-run without --dry-run to actually write these changes.');
        }
    }
}
