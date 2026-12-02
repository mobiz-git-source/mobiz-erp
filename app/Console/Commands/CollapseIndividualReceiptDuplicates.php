<?php

namespace App\Console\Commands;

use App\Models\GroupChequeCollection;
use App\Models\InvoiceOutstanding;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * FIX (2026-09-23): collapses Individual receipts that were wrongly split
 * into one InvoiceOutstanding row per invoice allocation by the 2026-09-11
 * fix (CustomerGroupController::payment_collection_new_store()), which
 * removed the Individual/Group gate on the per-allocation insert. That fix
 * has since been reverted for Individual (Group receipts correctly keep one
 * row per allocation -- one document funding N invoices; Individual
 * receipts should show as ONE line on the customer's SOA regardless of how
 * many invoices they were applied against).
 *
 * IMPORTANT (found during dry-run on store 17 / GR0009): `master_id` alone
 * is NOT a safe key to group InvoiceOutstanding 'Receipt' rows by. Group
 * receipts (this table, GroupChequeCollection) and other receipt sources
 * (e.g. van/individual receipts, RV#### numbering) each have their own
 * independent auto-increment id sequence, and those ids CAN collide -- a
 * confirmed real case: GR0009 (master_id=3720, store_id=17, created
 * 2026-09-23) collided with an unrelated row RV2529 (master_id=3720,
 * store_id=18, created 2025-05-24) from a completely different source.
 *
 * Given this is live financial data, every row this command touches must
 * pass THREE independent checks before being treated as part of a given
 * receipt -- any one of these failing is enough to reject a coincidental
 * match:
 *   1. store_id matches the owning GroupChequeCollection's store_id.
 *   2. invoice_no matches the owning GroupChequeCollection's invoice_no
 *      (this alone already can't collide across sources -- GR#### vs
 *      RV#### -- but is kept as an explicit, human-readable check).
 *   3. customer_id matches the owning GroupChequeCollection's own
 *      customer_group_id (for Individual receipts, this IS the receiving
 *      customer -- every genuine allocation row for this receipt was
 *      written with that same customer_id).
 *
 * On top of that, before writing anything for a given receipt, the SUM of
 * its matched rows' `amount` is reconciled against the receipt's own header
 * total (`-1 * (collection->amount - collection->round_off)`, within 0.01).
 * If it doesn't reconcile, NOTHING is written for that receipt -- it's
 * reported as a mismatch and left completely untouched for manual review,
 * rather than risk collapsing rows that don't actually represent this
 * receipt's true total.
 *
 * For every receipt that passes all of the above: keeps the earliest
 * matched row, sets its amount/paid to the SUM across all matched rows,
 * clears its ccd_id (a collapsed row no longer traces to one specific
 * allocation -- matching the shape the Individual fallback in the fixed
 * controller already produces), and soft-deletes the rest with a note in
 * internal_remarks pointing back at the kept row.
 *
 * Does NOT touch ChequeCollectionDetail, GL (AccountTransactions), or
 * ChequeBillAllocationIntegration rows -- those are unaffected by this
 * change and remain one-per-allocation regardless of receipt type.
 *
 * SAFE TO RE-RUN: only acts on receipts that currently have more than one
 * genuinely-matched row, so a second run is a no-op for anything already
 * collapsed.
 *
 * Usage:
 *   php artisan receipts:collapse-individual-duplicates --dry-run
 *   php artisan receipts:collapse-individual-duplicates --dry-run --store_id=17 --details
 *   php artisan receipts:collapse-individual-duplicates --store_id=17
 *   php artisan receipts:collapse-individual-duplicates
 */
class CollapseIndividualReceiptDuplicates extends Command
{
    protected $signature = 'receipts:collapse-individual-duplicates
                            {--store_id= : Only process this store_id}
                            {--dry-run : Show what would change without writing anything}
                            {--details : Print every receipt-level action (default: summary + progress only)}';

    protected $description = 'Collapse Individual receipts that were wrongly split into one InvoiceOutstanding row per invoice allocation back into a single row.';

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

        // Candidate GroupChequeCollection receipts: Individual, with more
        // than one linked (ccd_id IS NOT NULL) Receipt row that matches
        // this receipt's own store_id, invoice_no, AND customer_id -- not
        // master_id alone, per the collision found on GR0009.
        // NOTE: the model's actual table is NOT `group_cheque_collection`
        // (that was a wrong guess) -- pulled dynamically via getTable() so
        // this never hardcodes a table name that might be wrong again.
        $groupTable = (new GroupChequeCollection)->getTable();

        $collectionsQuery = GroupChequeCollection::whereNull('deleted_at')
            ->where('payment_type', 'Individual');

        if ($storeId) {
            $collectionsQuery->where('store_id', $storeId);
        }

        $collectionsQuery->whereExists(function ($sub) use ($groupTable) {
            $sub->select(DB::raw(1))
                ->from('invoice_outstanding as io')
                ->whereColumn('io.master_id', $groupTable . '.id')
                ->whereColumn('io.store_id', $groupTable . '.store_id')
                ->whereColumn('io.invoice_no', $groupTable . '.invoice_no')
                ->whereColumn('io.customer_id', $groupTable . '.customer_group_id')
                ->where('io.invoice_type', 'Receipt')
                ->whereNotNull('io.ccd_id')
                ->whereNull('io.deleted_at')
                ->groupBy('io.master_id')
                ->havingRaw('COUNT(*) > 1');
        });

        $totalCandidates = (clone $collectionsQuery)->count();
        $this->comment("  (Individual receipts with multiple matched rows: {$totalCandidates})");

        $collapsed = 0;
        $rowsRemoved = 0;
        $mismatched = 0;
        $processed = 0;

        $collectionsQuery->orderBy('id')->chunkById(100, function ($collections) use ($dryRun, &$collapsed, &$rowsRemoved, &$mismatched, &$processed, $totalCandidates) {
            foreach ($collections as $collection) {
                $processed++;
                if ($processed % 20 === 0 || $processed === $totalCandidates) {
                    $this->comment("  ...processed {$processed}/{$totalCandidates} receipts (collapsed={$collapsed}, rows removed={$rowsRemoved}, mismatched/skipped={$mismatched})");
                }

                DB::transaction(function () use ($collection, $dryRun, &$collapsed, &$rowsRemoved, &$mismatched) {
                    // Every row genuinely belonging to THIS receipt -- matched
                    // on store_id + invoice_no + customer_id, never master_id
                    // alone.
                    $rows = InvoiceOutstanding::whereNull('deleted_at')
                        ->where('invoice_type', 'Receipt')
                        ->where('master_id', $collection->id)
                        ->where('store_id', $collection->store_id)
                        ->where('invoice_no', $collection->invoice_no)
                        ->where('customer_id', $collection->customer_group_id)
                        ->orderBy('id')
                        ->get();

                    if ($rows->count() < 2) {
                        return; // race/edge: already resolved, or the match no longer holds
                    }

                    $sumAmount = $rows->sum('amount');
                    $sumPaid = $rows->sum('paid');

                    // Reconcile against the receipt's own header total before
                    // touching anything -- if the matched rows don't actually
                    // add up to what this receipt was for, something else is
                    // wrong and this receipt must be left alone for manual
                    // review.
                    //
                    // FIX (2026-09-23): GroupChequeCollection.round_off is NOT
                    // reliable -- confirmed via GR2789 (store 16): its own
                    // round_off reads 0, but the REAL round_off (-16.100) and
                    // the gross allocated_amount (27176.100, which is exactly
                    // what the per-allocation rows sum to) live on a separate
                    // cheque_collection_master row (matched by
                    // cheque_receipt_id = this receipt's id). Confirmed via
                    // DESCRIBE: the column is `allocated_amount`, not
                    // `collected_amount`. That table is the ground truth for
                    // what the allocation rows were actually computed from --
                    // use it when it exists.
                    $master = DB::table('cheque_collection_master')
                        ->where('cheque_receipt_id', $collection->id)
                        ->whereNull('deleted_at')
                        ->first();

                    if ($master && $master->allocated_amount !== null) {
                        $expectedAmount = -1 * (float) $master->allocated_amount;
                        $expectedSource = "cheque_collection_master.allocated_amount={$master->allocated_amount}, round_off={$master->round_off}";
                    } else {
                        $roundOff = (float) ($collection->round_off ?? 0);
                        $expectedAmount = -1 * ((float) $collection->amount - $roundOff);
                        $expectedSource = "collection.amount={$collection->amount}, collection.round_off={$roundOff} (no cheque_collection_master row found)";
                    }

                    if (abs($sumAmount - $expectedAmount) >= 0.01) {
                        $this->warn("  [MISMATCH-SKIP] receipt #{$collection->id} ({$collection->invoice_no}, store {$collection->store_id}): "
                            . "matched rows sum to {$sumAmount}, but expected {$expectedAmount} ({$expectedSource}). "
                            . 'Left untouched -- needs manual review. Rows: [' . $rows->pluck('id')->implode(', ') . ']');
                        $mismatched++;
                        return;
                    }

                    $keeper = $rows->first();
                    $others = $rows->slice(1);

                    if ($this->showDetails) {
                        $this->line("  [COLLAPSE] receipt #{$collection->id} ({$collection->invoice_no}, store {$collection->store_id}, customer {$collection->customer_group_id}): "
                            . "keep row #{$keeper->id}, amount {$keeper->amount} -> {$sumAmount} (header amount {$expectedAmount} — reconciled), "
                            . 'remove rows [' . $others->pluck('id')->implode(', ') . ']');
                    }

                    if (!$dryRun) {
                        $keeper->amount = $sumAmount;
                        $keeper->paid = $sumPaid;
                        $keeper->ccd_id = null;
                        $keeper->internal_remarks = trim(($keeper->internal_remarks ?? '') . ' '
                            . 'Collapsed ' . now()->toDateTimeString()
                            . ' by receipts:collapse-individual-duplicates: merged '
                            . $others->count() . ' duplicate allocation row(s) [' . $others->pluck('id')->implode(', ') . '] into this row. '
                            . "Reconciled against header amount {$expectedAmount}.");
                        $keeper->save();

                        foreach ($others as $row) {
                            $row->deleted_at = now();
                            $row->internal_remarks = trim(($row->internal_remarks ?? '') . ' '
                                . 'Removed ' . now()->toDateTimeString()
                                . ' by receipts:collapse-individual-duplicates: merged into row #' . $keeper->id . '.');
                            $row->save();
                        }
                    }

                    $collapsed++;
                    $rowsRemoved += $others->count();
                });
            }
        }, 'id');

        $this->newLine();
        $this->info("Receipts collapsed: {$collapsed}");
        $this->info("Duplicate rows soft-deleted: {$rowsRemoved}");
        $this->info("Mismatched receipts skipped (need manual review): {$mismatched}");

        if ($dryRun) {
            $this->newLine();
            $this->comment('This was a dry run. Re-run without --dry-run to actually write these changes.');
        }
    }
}
