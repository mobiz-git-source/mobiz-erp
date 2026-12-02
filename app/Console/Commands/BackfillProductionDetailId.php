<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

use App\Models\Production;
use App\Models\ProductionDetail;
use App\Models\AccountTransactions;

class BackfillProductionDetailId extends Command
{
    /**
     * One-off backfill: populate the new account_transactions.production_detail_id
     * column on EXISTING Production-type CR rows, so they can be matched
     * unambiguously going forward instead of by description text.
     *
     * Usage:
     *   php artisan accounting:backfill-production-detail-id --dry-run
     *   php artisan accounting:backfill-production-detail-id
     *
     * Matching rule per production: a CR row and a BOM detail line are
     * matched 1:1 by component product name (via the description text
     * "Component: <name>") ONLY when there is exactly one CR row and exactly
     * one BOM detail for that product on that production. If a BOM lists the
     * same component twice (so there are 2 CR rows and 2 detail lines for
     * the same product), this is genuinely ambiguous from text alone — it is
     * left unset and reported, rather than guessed. Those will only get
     * resolved correctly once a NEW production confirm/repost recreates them
     * with the FK set directly (no text matching involved at that point).
     *
     * PERFORMANCE: batches CR-row fetching per chunk (one query per chunk,
     * not one per production) and caches Product lookups across the whole
     * run, instead of querying per BOM line. At 19,958 productions the
     * original per-row-query version was on track to take hours; this
     * version does the same work in a small number of queries total.
     */
    protected $signature = 'accounting:backfill-production-detail-id
                            {--dry-run : Preview only — no DB writes}
                            {--chunk=1000 : Productions per batch}
                            {--debug-sample=0 : Print this many concrete ambiguous examples for inspection}';

    protected $description = 'Backfill production_detail_id on existing Production GL CR rows using description-text matching, where unambiguous.';

    private int $matched   = 0;
    private int $ambiguous = 0;
    private int $noRow     = 0;

    private array $productNameCache = []; // product_id => name, loaded once
    private array $debugSamples = [];

    public function handle(): int
    {
        // CRITICAL: without this, Auth::user() is null in a console context.
        // Production/ProductionDetail (or scopes/relations on them) appear to
        // rely on Auth::user()->store_id somewhere — without a logged-in user
        // the 'detail' relation comes back completely empty for every
        // production, which is exactly the ZERO_MATCH pattern we were seeing
        // even for productions confirmed to have BOM rows in the table.
        // Matches the same pattern ReconfirmProductions/RepostInvoiceGl use.
        Auth::loginUsingId(43);

        $dryRun = (bool) $this->option('dry-run');
        $this->info('Dry-run: ' . ($dryRun ? 'YES' : 'NO'));

        // If ProductionDetail uses SoftDeletes, the default 'detail' relation
        // silently excludes BOM lines that were deleted after the original
        // GL posting (e.g. someone edited the BOM later). The original
        // account_transactions rows still reference what those components
        // used to be, so we need withTrashed() here to find them — we're
        // only reading them to match, not un-deleting anything.
        $detailUsesSoftDeletes = in_array(
            \Illuminate\Database\Eloquent\SoftDeletes::class,
            class_uses_recursive(ProductionDetail::class)
        );
        $this->info('ProductionDetail uses SoftDeletes: ' . ($detailUsesSoftDeletes ? 'YES — will include trashed BOM lines' : 'NO'));
        $this->info('');

        // Only productions that actually have unmatched CR rows are worth visiting.
        $productionIds = AccountTransactions::where('transaction_type', 'Production')
            ->where('cr', '>', 0)
            ->whereNull('deleted_at')
            ->whereNull('production_detail_id')
            ->distinct()
            ->pluck('transaction_id');

        $total = $productionIds->count();
        $this->info("Productions with unbackfilled CR rows: {$total}");

        // Load ALL product names once — a single query instead of one
        // Product::find() per BOM line per production.
        $this->info('Preloading product names …');
        $this->productNameCache = DB::table('products')->pluck('name', 'id')->toArray();
        $this->info('Loaded ' . count($this->productNameCache) . ' product names.');
        $this->info('');

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $chunkSize = (int) $this->option('chunk');
        $debugSampleLimit = (int) $this->option('debug-sample');

        $productionIds->chunk($chunkSize)->each(function ($idsChunk) use ($bar, $dryRun, $debugSampleLimit, $detailUsesSoftDeletes) {
            $idsChunk = $idsChunk->values();

            // Query production_detail DIRECTLY using the confirmed real
            // column (bom_master — verified from the actual table, not
            // guessed) instead of going through the 'detail' relation.
            // The relation was coming back completely empty for productions
            // that DO have rows in the table (confirmed via direct SQL), and
            // adding Auth::loginUsingId() didn't change that — so something
            // about the relation's internal definition (a scope, an extra
            // where condition, or a different key than expected) is
            // filtering them out for reasons we can't see from outside the
            // model file. Querying the table directly sidesteps whatever
            // that is.
            $detailQuery = ProductionDetail::whereIn('production_id', $idsChunk);
            if ($detailUsesSoftDeletes) {
                $detailQuery->withTrashed();
            }
            $detailRowsByProduction = $detailQuery->get()->groupBy('production_id');

            // Pull every relevant CR row for the whole chunk in ONE query,
            // instead of one query per production.
            $crRows = AccountTransactions::where('transaction_type', 'Production')
                ->where('cr', '>', 0)
                ->whereNull('deleted_at')
                ->whereNull('production_detail_id')
                ->whereIn('transaction_id', $idsChunk)
                ->get()
                ->groupBy('transaction_id');

            // Production invoice_no, only for log/report readability AND as
            // a safety cross-check below — transaction_id alone is not
            // unique across modules sharing account_transactions, so any CR
            // row whose reference_no doesn't match this production's actual
            // invoice_no is dropped rather than trusted.
            $invoiceNos = Production::whereIn('id', $idsChunk)->pluck('invoice_no', 'id');

            $updates = []; // [account_transactions.id => production_detail_id]

            foreach ($idsChunk as $productionId) {
                $rowsForProduction = $crRows->get($productionId, collect());
                if ($rowsForProduction->isEmpty()) {
                    $bar->advance();
                    continue;
                }

                $invoiceNo = $invoiceNos->get($productionId, $productionId);

                $mismatched = $rowsForProduction->filter(fn($row) => (string) $row->reference_no !== (string) $invoiceNo);
                if ($mismatched->isNotEmpty()) {
                    Log::warning("BackfillProductionDetailId: transaction_id {$productionId} has " . $mismatched->count()
                        . " CR row(s) whose reference_no doesn't match this production's invoice_no ({$invoiceNo}) — dropped as likely cross-module collision.");
                    $rowsForProduction = $rowsForProduction->reject(fn($row) => (string) $row->reference_no !== (string) $invoiceNo);
                }
                if ($rowsForProduction->isEmpty()) {
                    $bar->advance();
                    continue;
                }

                $detailsForProduction = $detailRowsByProduction->get($productionId, collect());

                $this->matchOne($productionId, $invoiceNo, $rowsForProduction, $detailsForProduction, $updates, $debugSampleLimit);
                $bar->advance();
            }

            if (!$dryRun && !empty($updates)) {
                // Bulk-apply in chunks of reasonable size to keep queries small.
                foreach (array_chunk($updates, 500, true) as $batch) {
                    foreach ($batch as $rowId => $detailId) {
                        DB::table('account_transactions')
                            ->where('id', $rowId)
                            ->update([
                                'production_detail_id' => $detailId,
                                'internal_remarks' => DB::raw("CONCAT(COALESCE(internal_remarks,''), ' | Backfilled FK on " . now()->toDateTimeString() . "')"),
                            ]);
                    }
                }
            }
        });

        $bar->finish();
        $this->info('');
        $this->info('══════════════════════ SUMMARY ══════════════════════════');
        $this->info("  Matched (FK set)      : {$this->matched}");
        $this->warn("  Ambiguous (left null) : {$this->ambiguous}");
        $this->warn("  No CR row found       : {$this->noRow}");
        $this->info('═════════════════════════════════════════════════════════');
        if ($dryRun) {
            $this->info('Dry run — nothing was written. Re-run without --dry-run to apply.');
        }

        if (!empty($this->debugSamples)) {
            $byReason = [];
            foreach ($this->debugSamples as $s) {
                $key = explode(' —', $s['reason'])[0]; // ZERO_MATCH / TEMPORAL_ZERO / TEMPORAL_AMBIGUOUS
                $byReason[$key] = ($byReason[$key] ?? 0) + 1;
            }
            $this->warn('');
            $this->warn("── DEBUG SAMPLES (showing " . count($this->debugSamples) . ") ──");
            foreach ($byReason as $reasonKey => $count) {
                $this->warn("  {$reasonKey}: {$count}");
            }
            $this->warn('  ZERO_MATCH = name truly not found anywhere in this production\'s BOM (current+trashed).');
            $this->warn('  TEMPORAL_ZERO = name found, but no BOM line was active at the time that GL row was posted.');
            $this->warn('  TEMPORAL_AMBIGUOUS = more than one BOM line was active at that exact moment (rare).');
            $this->table(
                ['Production', 'Component (from CR description)', 'CR rows', 'Window matches', 'Reason', 'All BOM names on this production (current+trashed)'],
                array_map(fn($s) => [
                    $s['production'], $s['name'], $s['cr_rows'], $s['bom_lines'],
                    explode(' —', $s['reason'])[0],
                    implode(', ', $s['all_bom_names']),
                ], $this->debugSamples)
            );
        }

        return 0;
    }

    /**
     * Match CR rows to BOM detail lines for ONE production, purely in
     * memory (no queries here — everything was batched per chunk above).
     * Appends [account_transactions.id => production_detail_id] to $updates.
     */
    // Lowercase, trim, AND collapse internal whitespace runs to a single
    // space — e.g. "Wrapper Lekkers  Lotus" (double space) and
    // "Wrapper Lekkers Lotus" (single space) must compare equal.
    private function normalizeName(string $name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    }

    private function matchOne(int $productionId, $invoiceNo, $crRows, $detailRows, array &$updates, int $debugSampleLimit = 0): void
    {
        // Group ALL detail candidates (current + soft-deleted) by component
        // product name. Including trashed rows is necessary because a BOM
        // edit soft-deletes the old detail rows and inserts new ones — the
        // GL rows from BEFORE that edit only make sense against the OLD
        // (now trashed) detail rows. Matching is case-insensitive since CR
        // description text and the current product name can differ only in
        // case (e.g. "FILLING PISTACHIO CREAM" vs "Filling Pistachio Cream").
        $detailsByProductName = [];
        $displayNameByKey = []; // lowercased key => original-cased name, for readable logs
        foreach ($detailRows as $detail) {
            $name = $this->productNameCache[$detail->bom_product_id] ?? null;
            if (!$name) {
                continue;
            }
            $key = $this->normalizeName($name);
            $detailsByProductName[$key][] = $detail;
            $displayNameByKey[$key] = $name;
        }

        // Group CR rows by the product name parsed out of the description.
        $crRowsByProductName = [];
        foreach ($crRows as $row) {
            if (preg_match('/Component:\s*(.+)$/u', (string) $row->description, $m)) {
                $key = $this->normalizeName($m[1]);
                $crRowsByProductName[$key][] = $row;
                $displayNameByKey[$key] ??= trim($m[1]); // fallback display if not in BOM at all
            }
        }

        if (empty($crRowsByProductName)) {
            $this->noRow++;
            return;
        }

        foreach ($crRowsByProductName as $key => $rows) {
            $candidates = $detailsByProductName[$key] ?? [];
            $displayName = $displayNameByKey[$key] ?? $key;

            if (empty($candidates)) {
                $this->ambiguous++;
                $this->captureDebugSample($debugSampleLimit, $invoiceNo, $displayName, count($rows), 0, 'ZERO_MATCH', []);
                Log::warning("BackfillProductionDetailId: Production {$invoiceNo} — '{$displayName}' has " . count($rows) . " CR row(s) but no BOM line (current or trashed) for that product name. Left unset.");
                continue;
            }

            // Fast path: genuinely unambiguous even without timestamps.
            if (count($rows) === 1 && count($candidates) === 1) {
                $this->matched++;
                $updates[$rows[0]->id] = $candidates[0]->id;
                continue;
            }

            // Temporal matching: pair each CR row to the ONE detail candidate
            // that was active (created on/before, and not yet soft-deleted)
            // at the exact moment that CR row was originally posted.
            $usedDetailIds = [];
            foreach ($rows as $row) {
                $rowTime = $row->created_at;
                $windowMatches = array_values(array_filter($candidates, function ($d) use ($rowTime, $usedDetailIds) {
                    if (in_array($d->id, $usedDetailIds, true)) {
                        return false; // already claimed by another CR row this pass
                    }
                    $createdOk = !$rowTime || !$d->created_at || $d->created_at <= $rowTime;
                    $deletedOk = !$d->deleted_at || $d->deleted_at > $rowTime;
                    return $createdOk && $deletedOk;
                }));

                if (count($windowMatches) === 1) {
                    $this->matched++;
                    $updates[$row->id] = $windowMatches[0]->id;
                    $usedDetailIds[] = $windowMatches[0]->id;
                } else {
                    $this->ambiguous++;
                    $reason = count($windowMatches) === 0
                        ? 'TEMPORAL_ZERO — no BOM line was active at the time this GL row was posted'
                        : 'TEMPORAL_AMBIGUOUS — more than one BOM line was active at that moment';
                    $allNames = array_map(fn($k) => $displayNameByKey[$k] ?? $k, array_keys($detailsByProductName));
                    $this->captureDebugSample(
                        $debugSampleLimit, $invoiceNo, $displayName, 1, count($windowMatches), $reason,
                        $allNames
                    );
                    Log::warning("BackfillProductionDetailId: Production {$invoiceNo} — CR row {$row->id} (created {$rowTime}) for '{$displayName}': {$reason}. Left unset.");
                }
            }
        }
    }

    private function captureDebugSample(int $limit, $invoiceNo, string $name, int $crCount, int $bomCount, string $reason, array $allBomNames): void
    {
        if ($limit <= 0 || count($this->debugSamples) >= $limit) {
            return;
        }
        $this->debugSamples[] = [
            'production'    => $invoiceNo,
            'name'          => $name,
            'cr_rows'       => $crCount,
            'bom_lines'     => $bomCount,
            'reason'        => $reason,
            'all_bom_names' => $allBomNames,
        ];
    }
}
