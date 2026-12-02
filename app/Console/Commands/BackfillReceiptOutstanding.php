<?php

namespace App\Console\Commands;

use App\Models\ChequeCollectionDetail;
use App\Models\GroupChequeCollection;
use App\Models\InvoiceOutstanding;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * ✅ FIX (2026-09-11): backfills the InvoiceOutstanding "Receipt" rows that
 * never got created for receipts posted before the bug in
 * cheque_collection_store() / payment_collection_new_store() was fixed.
 *
 * Two independent gaps are covered, matching the two failure modes found
 * in the live controller:
 *
 *  1. Receipts that DID allocate against one or more invoices -- each
 *     ChequeCollectionDetail row represents one allocation, and should
 *     have a linked InvoiceOutstanding row (invoice_type = 'Receipt',
 *     ccd_id = the detail row's id). Any detail row with no such link is
 *     backfilled here.
 *
 *  2. Receipts with NO allocations at all (a pure advance, or a receipt
 *     that was fully unallocated) -- these never produced a
 *     ChequeCollectionDetail row at all, so (1) can't find them. Any
 *     posted GroupChequeCollection (status = 2) with zero InvoiceOutstanding
 *     rows pointing at it via master_id is backfilled with a single
 *     fallback row here, matching the fallback logic already in the fixed
 *     controller.
 *
 * Every backfilled row is stamped in internal_remarks so it's clearly
 * distinguishable from rows created by the live (fixed) code path, and the
 * original receipt narration is preserved there too, alongside setting the
 * row's own `narration` to that same value.
 *
 * SAFE TO RE-RUN: both parts only ever act on rows that don't already have
 * a matching InvoiceOutstanding row, so running this command twice (or
 * running it after the live code has been fixed and is creating rows
 * normally going forward) is a no-op for anything already covered.
 *
 * Usage:
 *   php artisan receipts:backfill-outstanding --dry-run
 *   php artisan receipts:backfill-outstanding --dry-run --store_id=9
 *   php artisan receipts:backfill-outstanding --store_id=9
 *   php artisan receipts:backfill-outstanding
 */
class BackfillReceiptOutstanding extends Command
{
    protected $signature = 'receipts:backfill-outstanding
                            {--store_id= : Only backfill receipts for this store_id}
                            {--dry-run : List what would be created without writing anything}
                            {--details : Print every LINK/INSERT/SKIP line (default: summary + progress only, to avoid huge output on large stores)}';

    protected $description = 'Backfill missing InvoiceOutstanding "Receipt" rows for receipts affected by the pre-fix missing-insert bug.';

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

        // ✅ FIX (2026-09-11): on store 18 this was run with per-row output
        // for 12,639+ rows, which is very likely part of why the request
        // timed out (524) against a web-terminal proxy. Default is now
        // summary + periodic progress only; pass --details to get the old
        // per-row LINK/INSERT/SKIP lines back for a smaller/scoped run.
        // For large stores, also consider running detached from the web
        // session entirely, e.g.:
        //   nohup php artisan receipts:backfill-outstanding --store_id=18 > backfill_18.log 2>&1 &
        // so a proxy timeout on the web terminal can't interrupt it --
        // the process keeps running server-side either way; tail the log
        // file to check on it.
        if (!$this->showDetails) {
            $this->comment('(Running in summary mode -- pass --details for full per-row LINK/INSERT/SKIP output.)');
        }

        $part1 = $this->backfillPerAllocationRows($storeId, $dryRun);
        $part2 = $this->backfillUnallocatedReceipts($storeId, $dryRun);

        $this->newLine();
        $this->info("Per-allocation Receipt rows backfilled: {$part1}");
        $this->info("Fully-unallocated Receipt rows backfilled: {$part2}");

        if ($dryRun) {
            $this->newLine();
            $this->comment('This was a dry run. Re-run without --dry-run to actually write these rows.');
        }
    }

    /**
     * Part 1, rewritten (2026-09-11): the naive version above inserted a
     * brand-new row for EVERY detail row lacking a ccd_id link. That's
     * wrong whenever a matching row already exists but is simply unlinked
     * -- which turns out to be the common case, not the exception:
     *
     *  a) Group receipts from before ccd_id existed as a traceability
     *     column already have a correct 1-row-per-allocation
     *     InvoiceOutstanding row (same customer_id, same amount) -- just
     *     never linked via ccd_id. These should be UPDATEd (linked), never
     *     re-inserted. This is almost certainly the bulk of the 12,639
     *     "candidates" seen on store 18 -- not 12,639 genuinely missing
     *     rows.
     *
     *  b) Individual receipts from before the original bug was fixed have
     *     ONE lump-sum row per receipt covering ALL of that receipt's
     *     allocations combined (e.g. GR0033: one -4436.78 row covering 10
     *     separate invoice allocations). No single allocation's amount
     *     matches that row, so (a)'s matching can't link it -- but it must
     *     NOT be treated as missing either, or it gets double-counted
     *     exactly like the GR0033 incident. These are detected by amount
     *     reconciliation per customer and skipped entirely, leaving the
     *     existing lump row as the sole record for that money, unlinked.
     *
     *  c) Only allocations with no historical trace at all -- no unlinked
     *     row anywhere that could plausibly be it -- get a new row
     *     INSERTed. This should be a small minority.
     *
     * Processed per receipt (master_id) so matching stays scoped and
     * unambiguous, with unlinked InvoiceOutstanding rows and outstanding
     * ChequeCollectionDetail rows for that receipt both bulk-loaded and
     * matched in memory rather than queried one row at a time.
     */
    protected function backfillPerAllocationRows($storeId, $dryRun): int
    {
        $detailTable = (new ChequeCollectionDetail)->getTable();

        // Every receipt (master_id) that has at least one detail row with
        // no linked InvoiceOutstanding row -- these are the only receipts
        // we need to look at at all.
        $masterIdsQuery = ChequeCollectionDetail::whereNull('deleted_at')
            ->where('amount', '!=', 0)
            ->whereNotExists(function ($sub) use ($detailTable) {
                $sub->select(DB::raw(1))
                    ->from('invoice_outstanding')
                    ->whereColumn('invoice_outstanding.ccd_id', $detailTable . '.id')
                    ->whereNull('invoice_outstanding.deleted_at');
            });

        if ($storeId) {
            $masterIdsQuery->where('store_id', $storeId);
        }

        $masterIds = $masterIdsQuery->distinct()->pluck('cheque_receipt_id')->values();
        $this->comment("  (receipts with at least one unlinked allocation: {$masterIds->count()})");

        $linked   = 0;
        $inserted = 0;
        $skippedLumpSum = 0;
        $processed = 0;
        $totalMasters = $masterIds->count();

        foreach ($masterIds->chunk(100) as $masterIdChunk) {
            $processed += $masterIdChunk->count();
            $this->comment("  ...processed {$processed}/{$totalMasters} receipts (linked={$linked}, inserted={$inserted}, skipped-lumpsum={$skippedLumpSum})");

            DB::transaction(function () use ($masterIdChunk, $dryRun, &$linked, &$inserted, &$skippedLumpSum) {
                // Bulk-load everything needed for this chunk of receipts in
                // a handful of queries instead of per-row lookups.
                $groupChequeCollections = GroupChequeCollection::withTrashed()
                    ->whereIn('id', $masterIdChunk)
                    ->get()
                    ->keyBy('id');

                $details = ChequeCollectionDetail::whereNull('deleted_at')
                    ->whereIn('cheque_receipt_id', $masterIdChunk)
                    ->where('amount', '!=', 0)
                    ->orderBy('id')
                    ->get()
                    ->groupBy('cheque_receipt_id');

                $unlinkedPool = InvoiceOutstanding::whereNull('deleted_at')
                    ->where('invoice_type', 'Receipt')
                    ->whereNull('ccd_id')
                    ->whereIn('master_id', $masterIdChunk)
                    ->orderBy('id')
                    ->get()
                    ->groupBy('master_id');

                // invoice_id -> InvoiceOutstanding, bulk-loaded once for
                // this whole chunk (used to resolve the correct customer
                // and to exclude rebate rows).
                $invoiceIds = $details->flatten()->pluck('invoice_id')->unique();
                $invoicesById = InvoiceOutstanding::withTrashed()
                    ->whereIn('id', $invoiceIds)
                    ->get()
                    ->keyBy('id');

                foreach ($masterIdChunk as $masterId) {
                    $groupChequeCollection = $groupChequeCollections->get($masterId);
                    if (!$groupChequeCollection) {
                        $this->warn("  Skipping receipt #{$masterId}: GroupChequeCollection not found.");
                        continue;
                    }

                    $masterDetails = $details->get($masterId, collect());
                    $pool = $unlinkedPool->get($masterId, collect())->values(); // re-index, we'll splice this
                    $consumedPoolIndexes = [];

                    $stillUnmatched = collect();

                    foreach ($masterDetails as $detail) {
                        $invoiceRow = $invoicesById->get($detail->invoice_id);
                        if (!$invoiceRow) {
                            $this->warn("  Skipping ChequeCollectionDetail #{$detail->id}: invoice_outstanding #{$detail->invoice_id} not found.");
                            continue;
                        }
                        if ((int) $invoiceRow->customer_id !== (int) $detail->customer_id) {
                            // Rebate row or other non-invoice allocation --
                            // not something we can safely backfill.
                            continue;
                        }

                        $target = -1 * (float) $detail->amount;
                        $matchIndex = null;

                        foreach ($pool as $idx => $poolRow) {
                            if (isset($consumedPoolIndexes[$idx])) continue;
                            if ((int) $poolRow->customer_id !== (int) $invoiceRow->customer_id) continue;
                            if (abs((float) $poolRow->amount - $target) < 0.01) {
                                $matchIndex = $idx;
                                break;
                            }
                        }

                        if ($matchIndex !== null) {
                            $consumedPoolIndexes[$matchIndex] = true;
                            $poolRow = $pool[$matchIndex];

                            if ($this->showDetails) {
                                $this->line("  [LINK] pool_row_id={$poolRow->id} <- ccd_id={$detail->id} invoice_no={$groupChequeCollection->invoice_no} amount={$target}");
                            }

                            if (!$dryRun) {
                                $poolRow->ccd_id = $detail->id;
                                $note = 'Linked ' . now()->toDateTimeString()
                                    . ' by receipts:backfill-outstanding (pre-existing unlinked row matched by amount, not a new row).';
                                $poolRow->internal_remarks = trim(($poolRow->internal_remarks ?? '') . ' ' . $note);
                                $poolRow->save();
                            }
                            $linked++;
                        } else {
                            $stillUnmatched->push([
                                'detail' => $detail,
                                'invoice_row' => $invoiceRow,
                                'amount' => $target,
                            ]);
                        }
                    }

                    if ($stillUnmatched->isEmpty()) {
                        continue;
                    }

                    // Any leftover pool rows (not consumed by an exact
                    // per-allocation match) might be a lump-sum row like
                    // GR0033 -- one old row whose amount is the SUM of
                    // several still-unmatched allocations for the same
                    // customer. Check per customer before inserting
                    // anything new.
                    $leftoverPool = $pool->filter(fn ($row, $idx) => !isset($consumedPoolIndexes[$idx]));

                    $byCustomer = $stillUnmatched->groupBy(fn ($row) => $row['invoice_row']->customer_id);

                    foreach ($byCustomer as $customerId => $rows) {
                        $leftoverForCustomer = $leftoverPool->where('customer_id', $customerId);
                        $sumUnmatched = $rows->sum('amount'); // already negated (receipt-side sign)
                        $sumLeftoverPool = $leftoverForCustomer->sum('amount');

                        if ($leftoverForCustomer->isNotEmpty() && abs($sumLeftoverPool - $sumUnmatched) < 0.01) {
                            // Lump-sum case: an existing row (or rows)
                            // already accounts for exactly this total.
                            // Leave it alone -- do NOT insert.
                            $this->warn("  [SKIP-LUMPSUM] receipt #{$masterId} ({$groupChequeCollection->invoice_no}) customer_id={$customerId}: "
                                . $rows->count() . " allocation(s) totalling {$sumUnmatched} already covered by existing unlinked row(s) totalling {$sumLeftoverPool}. Leaving as-is.");
                            $skippedLumpSum += $rows->count();
                            continue;
                        }

                        // No reconciling old row found at all -- genuinely
                        // insert new rows for these.
                        foreach ($rows as $row) {
                            $detail = $row['detail'];
                            $invoiceRow = $row['invoice_row'];
                            $amount = $row['amount'];

                            $this->line("  [INSERT] ccd_id={$detail->id} invoice_no={$groupChequeCollection->invoice_no} customer_id={$customerId} amount={$amount}");

                            if (!$dryRun) {
                                $narration = $groupChequeCollection->narration ?? null;

                                $master_create = new InvoiceOutstanding;
                                $master_create->customer_id = $invoiceRow->customer_id;
                                $master_create->master_id = $groupChequeCollection->id;
                                $master_create->invoice_no = $groupChequeCollection->invoice_no;
                                $master_create->invoice_date = $groupChequeCollection->in_date;
                                $master_create->invoice_type = 'Receipt';
                                $master_create->amount = $amount;
                                $master_create->paid = $amount;
                                $master_create->van_id = 0;
                                $master_create->store_id = $detail->store_id;
                                $master_create->user_id = $detail->user_id;
                                $master_create->narration = $narration;
                                $master_create->reference = '';
                                $master_create->ccd_id = $detail->id;
                                $master_create->transaction_status = 0;
                                $master_create->internal_remarks = 'Backfilled ' . now()->toDateTimeString()
                                    . ' by receipts:backfill-outstanding (no pre-existing row found -- genuinely missing). Narration: '
                                    . ($narration ?? '-');
                                $master_create->save();
                            }

                            $inserted++;
                        }
                    }
                }
            });
        }

        $this->comment("  Linked (existing row, ccd_id set): {$linked}");
        $this->comment("  Skipped as lump-sum (already covered, left as-is): {$skippedLumpSum}");
        $this->comment("  Inserted (genuinely missing): {$inserted}");

        return $linked + $inserted;
    }

    /**
     * Part 2: posted receipts (status = 2) with zero InvoiceOutstanding
     * rows at all -- these never allocated against any invoice, so Part 1
     * never sees them. One fallback row per receipt, mirroring the
     * fallback logic in the fixed controller: Individual receipts are left
     * open against their allocated_amount (so an advance balance stays
     * usable), Group receipts are written fully closed.
     */
    protected function backfillUnallocatedReceipts($storeId, $dryRun): int
    {
        $groupTable = (new GroupChequeCollection)->getTable();

        $query = GroupChequeCollection::whereNull('deleted_at')
            ->where('status', 2)
            ->whereNotExists(function ($sub) use ($groupTable) {
                $sub->select(DB::raw(1))
                    ->from('invoice_outstanding')
                    ->whereColumn('invoice_outstanding.master_id', $groupTable . '.id')
                    ->whereNull('invoice_outstanding.deleted_at');
            });

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        $totalCandidates = (clone $query)->count();
        $this->comment("  (candidate GroupChequeCollection rows with zero InvoiceOutstanding rows at all: {$totalCandidates})");

        $count = 0;

        $query->orderBy('id')->chunkById(200, function ($collections) use (&$count, $dryRun) {
            foreach ($collections as $groupChequeCollection) {
                try {
                    $isIndividual = $groupChequeCollection->payment_type === 'Individual';
                    $roundOff = (float) ($groupChequeCollection->round_off ?? 0);
                    $outstandingAmount = -1 * ((float) $groupChequeCollection->amount - $roundOff);
                    $allocatedAmount = (float) ($groupChequeCollection->allocated_amount ?? 0);

                    $this->line("  [2] receipt_id={$groupChequeCollection->id} invoice_no={$groupChequeCollection->invoice_no} customer_id={$groupChequeCollection->customer_group_id} amount={$outstandingAmount}");

                    if (!$dryRun) {
                        DB::transaction(function () use ($groupChequeCollection, $isIndividual, $outstandingAmount, $allocatedAmount) {
                            $narration = $groupChequeCollection->narration ?? null;

                            $master_create = new InvoiceOutstanding;
                            $master_create->customer_id = $groupChequeCollection->customer_group_id;
                            $master_create->master_id = $groupChequeCollection->id;
                            $master_create->invoice_no = $groupChequeCollection->invoice_no;
                            $master_create->invoice_date = $groupChequeCollection->in_date;
                            $master_create->invoice_type = 'Receipt';
                            $master_create->amount = $outstandingAmount;
                            $master_create->paid = $isIndividual ? (-1 * $allocatedAmount) : $outstandingAmount;
                            $master_create->van_id = 0;
                            $master_create->store_id = $groupChequeCollection->store_id;
                            $master_create->user_id = $groupChequeCollection->user_id;
                            $master_create->narration = $narration;
                            $master_create->reference = '';
                            $master_create->transaction_status = 0;
                            $master_create->internal_remarks = 'Backfilled ' . now()->toDateTimeString()
                                . ' by receipts:backfill-outstanding (pre-fix missing-insert bug, zero allocations). Narration: '
                                . ($narration ?? '-');
                            $master_create->save();
                        });
                    }

                    $count++;
                } catch (\Throwable $e) {
                    $this->error("  Failed on GroupChequeCollection #{$groupChequeCollection->id}: {$e->getMessage()}");
                }
            }
        });

        return $count;
    }
}
