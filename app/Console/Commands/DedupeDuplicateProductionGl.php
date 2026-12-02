<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

use App\Models\AccountTransactions;
use App\Models\Production;

class DedupeDuplicateProductionGl extends Command
{
    /**
     * Some productions have MULTIPLE full sets of Production-type GL rows
     * (different group_no values) that are all still un-deleted — i.e. an
     * old repost/reconfirm inserted a fresh set without soft-deleting the
     * previous one first. Confirmed via direct inspection (production 3098 /
     * "PD0918" had three full postings: 2026-04-10 23:26, 2026-04-10 23:36,
     * and 2026-06-15 23:41 — all live, none deleted).
     *
     * This command finds every production with more than one live
     * (un-deleted) group_no for transaction_type='Production', and
     * soft-deletes every generation EXCEPT THE LATEST (by created_at,
     * tie-broken by group_no). The latest is kept because it represents the
     * most recently recalculated/corrected cost — confirmed in the same
     * inspection, where the final generation's amounts (3736.02) differed
     * from the earlier duplicates (4000.07), i.e. it was a real correction,
     * not just a no-op repeat.
     *
     * IMPORTANT: every query here filters by transaction_id + transaction_type
     * + reference_no together — transaction_id alone is not unique across
     * modules sharing account_transactions (Sales, Purchase, Production all
     * use it), so reference_no (the production's invoice_no) is included as
     * an extra safety check before anything is touched.
     *
     * Usage:
     *   php artisan accounting:dedupe-production-gl --dry-run
     *   php artisan accounting:dedupe-production-gl
     */
    protected $signature = 'accounting:dedupe-production-gl
                            {--dry-run : Preview only — no DB writes}
                            {--chunk=500 : Productions per batch}';

    protected $description = 'Soft-delete duplicate un-deleted Production GL postings, keeping only the latest group_no per production.';

    private int $productionsAffected = 0;
    private int $rowsSoftDeleted     = 0;
    private array $report = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $this->info('Dry-run: ' . ($dryRun ? 'YES' : 'NO'));
        $this->info('');

        // Find every (transaction_id, reference_no) pair with more than one
        // distinct, live group_no for transaction_type='Production'.
        $duplicateGroups = AccountTransactions::where('transaction_type', 'Production')
            ->whereNull('deleted_at')
            ->select('transaction_id', 'reference_no')
            ->groupBy('transaction_id', 'reference_no')
            ->havingRaw('COUNT(DISTINCT group_no) > 1')
            ->get();

        $total = $duplicateGroups->count();
        $this->info("Productions with multiple live GL postings: {$total}");
        $this->info('');

        if ($total === 0) {
            $this->info('Nothing to do.');
            return 0;
        }

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        foreach ($duplicateGroups->chunk((int) $this->option('chunk')) as $chunk) {
            foreach ($chunk as $group) {
                $this->dedupeOne($group->transaction_id, $group->reference_no, $dryRun);
                $bar->advance();
            }
        }

        $bar->finish();
        $this->info('');
        $this->info('══════════════════════ SUMMARY ══════════════════════════');
        $this->info("  Productions affected : {$this->productionsAffected}");
        $this->info("  GL rows soft-deleted  : {$this->rowsSoftDeleted}");
        $this->info('═════════════════════════════════════════════════════════');
        if ($dryRun) {
            $this->info('Dry run — nothing was written. Re-run without --dry-run to apply.');
        }

        if (!empty($this->report)) {
            $this->warn('');
            $this->warn('── Detail (first 50) ──');
            foreach (array_slice($this->report, 0, 50) as $line) {
                $this->line('  ' . $line);
            }
            if (count($this->report) > 50) {
                $this->info('  … ' . (count($this->report) - 50) . ' more — see laravel.log.');
            }
        }

        return 0;
    }

    private function dedupeOne(int $transactionId, ?string $referenceNo, bool $dryRun): void
    {
        // Always scope by all three together — transaction_id alone is not
        // unique across modules sharing account_transactions.
        $rows = AccountTransactions::where('transaction_id', $transactionId)
            ->where('transaction_type', 'Production')
            ->where('reference_no', $referenceNo)
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->get();

        $byGroup = $rows->groupBy('group_no');
        if ($byGroup->count() <= 1) {
            return; // nothing duplicate after all (race/edge case) — leave alone
        }

        // Latest generation = the group_no whose rows have the latest
        // created_at; tie-broken by group_no itself.
        $latestGroupNo = $byGroup->sortByDesc(function ($groupRows) {
            return $groupRows->max('created_at') . '-' . $groupRows->first()->group_no;
        })->keys()->first();

        $latestRows = $byGroup->get($latestGroupNo);
        $latestTotal = round($latestRows->sum('dr') + $latestRows->sum('cr'), 2) / 2; // dr total == cr total when balanced

        $this->productionsAffected++;

        foreach ($byGroup as $groupNo => $groupRows) {
            if ((string) $groupNo === (string) $latestGroupNo) {
                continue; // this is the one we keep
            }

            $oldTotal = round($groupRows->sum('dr') + $groupRows->sum('cr'), 2) / 2;
            $this->report[] = "Production (transaction_id={$transactionId}, ref={$referenceNo}): "
                . "soft-deleting group_no={$groupNo} (" . $groupRows->count() . " rows, total {$oldTotal}) "
                . "— keeping group_no={$latestGroupNo} (total {$latestTotal})";

            $this->rowsSoftDeleted += $groupRows->count();

            if (!$dryRun) {
                AccountTransactions::where('transaction_id', $transactionId)
                    ->where('transaction_type', 'Production')
                    ->where('reference_no', $referenceNo)
                    ->where('group_no', $groupNo)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => now(),
                        'internal_remarks' => DB::raw("CONCAT(COALESCE(internal_remarks,''), ' | Deduped (superseded by group_no {$latestGroupNo}) on " . now()->toDateTimeString() . "')"),
                    ]);
            }
        }
    }
}
