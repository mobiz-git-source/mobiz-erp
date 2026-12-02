<?php

namespace App\Console\Commands;

use App\Models\BankReconciliation;
use Illuminate\Console\Command;

/**
 * NEW (2026-09-25): one-time backfill for the PDC module's current_state /
 * attempt_no columns (added by 2026_09_25_000001_create_pdc_module_tables.php).
 *
 * WHY THIS IS NEEDED: that migration gave current_state a column DEFAULT of
 * 'pending', which only applies going forward -- it does NOT retroactively
 * reflect what actually happened to rows that were already cleared (or
 * cleared-then-reversed) under the old BankReconciliationController flow
 * before this module existed. Confirmed live: a Payment PDC with
 * status=2, cleared_on='2026-09-14' (genuinely cleared 11 days before this
 * backfill was written) still read current_state='pending' -- so it never
 * showed up under the new list's "Cleared" tab.
 *
 * RULES (derived from the two fields the old flow actually used --
 * status and cleared_on/reversal_invoice_no -- no new assumptions):
 *   - status = 2 AND cleared_on IS NOT NULL  -> current_state = 'cleared', attempt_no = 1
 *       (genuinely realized under the old flow; attempt_no=1 because it WAS
 *       presented once, even though that predates the new attempt-counter).
 *   - status = 0 AND reversal_invoice_no IS NOT NULL -> current_state = 'pending', attempt_no = 1
 *       (the old reversal() flow already nulls cleared_on and sets status=0
 *       when undoing a clearing, so this looks identical to a never-cleared
 *       row on those two fields alone -- reversal_invoice_no is what
 *       distinguishes "was cleared once, then reversed" from "never
 *       touched". attempt_no=1 records that a real presentment did happen
 *       historically, even though the module now has it queued for a fresh
 *       clear()/bounce()/return() action.)
 *   - Everything else (status = 0 or 1, cleared_on NULL, no reversal_invoice_no)
 *       is left at the migration's own default ('pending', attempt_no 0) --
 *       genuinely never actioned, no update needed.
 *
 * There is no historical signal anywhere in pdc_realisation for a genuine
 * 'bounced' or 'returned' state -- those concepts didn't exist before this
 * module. Any PDC actually bounced/returned before today was necessarily
 * handled via the old cancel-and-recreate-as-cash workaround, which this
 * backfill cannot and does not attempt to reconstruct.
 *
 * SAFE TO RE-RUN: only touches rows whose current_state doesn't already
 * match what these rules would set, so a second run is a no-op.
 *
 * Usage:
 *   php artisan pdc:backfill-current-state --dry-run
 *   php artisan pdc:backfill-current-state --dry-run --store_id=16 --details
 *   php artisan pdc:backfill-current-state --store_id=16
 *   php artisan pdc:backfill-current-state
 */
class BackfillPdcCurrentState extends Command
{
    protected $signature = 'pdc:backfill-current-state
                            {--store_id= : Only process this store_id}
                            {--dry-run : Show what would change without writing anything}
                            {--details : Print every affected row (default: summary + progress only)}';

    protected $description = 'Backfill current_state/attempt_no on historical pdc_realisation rows cleared (or cleared-then-reversed) before the PDC module existed.';

    public function handle()
    {
        $storeId = $this->option('store_id');
        $dryRun = (bool) $this->option('dry-run');
        $details = (bool) $this->option('details');

        $this->info($dryRun ? '=== DRY RUN — no changes will be written ===' : '=== LIVE RUN — changes WILL be written ===');
        if ($storeId) {
            $this->info("Scoped to store_id = {$storeId}");
        }

        $clearedCount = $this->backfillGroup(
            'cleared',
            fn ($q) => $q->where('status', 2)->whereNotNull('cleared_on')->where('current_state', 'pending'),
            ['current_state' => 'cleared', 'attempt_no' => 1],
            $storeId, $dryRun, $details
        );

        $reversedCount = $this->backfillGroup(
            'reversed-back-to-pending (attempt_no set to 1)',
            fn ($q) => $q->where('status', 0)->whereNotNull('reversal_invoice_no')->where('attempt_no', 0),
            ['current_state' => 'pending', 'attempt_no' => 1],
            $storeId, $dryRun, $details
        );

        $this->newLine();
        $this->info("Rows backfilled to 'cleared': {$clearedCount}");
        $this->info("Rows backfilled to 'pending' with attempt_no=1 (previously cleared, then reversed): {$reversedCount}");

        if ($dryRun) {
            $this->newLine();
            $this->comment('This was a dry run. Re-run without --dry-run to actually write these changes.');
        }
    }

    private function backfillGroup(string $label, \Closure $condition, array $updateData, $storeId, bool $dryRun, bool $details): int
    {
        $query = BankReconciliation::query();
        $condition($query);
        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        $total = (clone $query)->count();
        $this->comment("  [{$label}] candidates: {$total}");

        if ($total === 0) {
            return 0;
        }

        $count = 0;
        $query->orderBy('id')->chunkById(200, function ($rows) use (&$count, $updateData, $dryRun, $details, $label) {
            foreach ($rows as $row) {
                if (!$dryRun) {
                    // IMPORTANT: use forceFill(), not update()/fill(). update() silently
                    // drops any key not present in the model's $fillable array (Eloquent
                    // mass-assignment protection fails closed with no error/exception),
                    // which is exactly what happened on the first live run: the console
                    // logged "success" for all 1068 rows (it was only echoing the intended
                    // $updateData, never the row's actual post-save state), but
                    // current_state/attempt_no were never in BankReconciliation's
                    // $fillable, so nothing was actually written. forceFill() bypasses
                    // mass-assignment protection entirely and writes exactly these two
                    // columns regardless of $fillable.
                    $row->forceFill($updateData)->save();
                    $row->refresh();
                }
                if ($details) {
                    $actual = $dryRun ? '(dry-run, not written)' : json_encode([
                        'current_state' => $row->current_state,
                        'attempt_no' => $row->attempt_no,
                    ]);
                    $this->line("  [{$label}] #{$row->id} store {$row->store_id} ref {$row->reference_no} status={$row->status} cleared_on={$row->cleared_on} -> intended " . json_encode($updateData) . " | actual after save: {$actual}");
                }
                $count++;
            }
        });

        return $count;
    }
}
