<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Corrects historical account_transactions rows created by the confirmed
 * round_off GL bug in PaymentCollection::create_collection() (fixed
 * 2026-07-30). For every receipt with round_off != 0, TWO things were wrong
 * together (and were masking each other in the trial balance):
 *
 *   1. The "Round Off" account posting had DR/CR on the WRONG side
 *      (round_off > 0 was posted as a DEBIT instead of CREDIT, and
 *      round_off < 0 was posted as a CREDIT instead of DEBIT).
 *   2. The Customer Receivable account was credited (total_amount + round_off)
 *      instead of (total_amount - round_off) -- exactly compensating for
 *      bug #1 so DR still equalled CR overall, while under/over-crediting
 *      the customer's real receivable by 2x round_off.
 *
 * Per explicit instruction: correct the EXISTING rows in place (do not post
 * new correcting/reversal journal entries, do not change the date).
 *
 * Row identification is done purely by amount-matching against
 * payment_collection_master (NOT by account_head/customers table lookups,
 * which were not confirmed) -- for each affected master, exactly 3
 * account_transactions rows are expected under transaction_id = pcm.id,
 * transaction_type = 'PaymentCollection':
 *   - the Cash/Bank row: dr == round(pcm.total_amount, 2)
 *   - the Round Off row: dr or cr == round(abs(pcm.round_off), 2)
 *   - the Receivable row: whichever remains
 * If a master does not resolve to exactly 3 matching rows, it is skipped and
 * listed separately for manual review rather than guessed at.
 *
 * Every single correction is verified to keep DR total == CR total for that
 * transaction_id BEFORE it is written; if the arithmetic does not balance,
 * that one master is skipped and flagged, and nothing is written for it.
 */
class FixPaymentCollectionRoundOffGL extends Command
{
    protected $signature = 'customer:fix-round-off-gl
                            {--store_id= : Optional store filter (omit to scan all stores)}
                            {--tolerance=0.01 : Amount difference below which a row is considered already-correct and left alone}
                            {--apply : Actually perform the write. Without this flag, only previews.}';

    protected $description = 'READ-ONLY by default (pass --apply to write). Corrects historical account_transactions rows affected by the round_off GL sign bug in PaymentCollection::create_collection -- in place, same date, no new journal entries.';

    public function handle()
    {
        $storeId   = $this->option('store_id');
        $tolerance = (float) $this->option('tolerance');
        $apply     = (bool) $this->option('apply');

        $this->info($apply ? '--- FIX ROUND-OFF GL -- LIVE WRITE (in place, same date) ---' : '--- FIX ROUND-OFF GL -- PREVIEW (pass --apply to write) ---');
        $this->info($storeId ? "Store: {$storeId}" : 'All stores');
        $this->line('');

        // Only stores with account_posting = 'Yes' ever write to account_transactions
        // at all (create_collection() guards the whole GL block on this flag) -- scanning
        // stores where it's 'No' just produces thousands of "found 0 rows" anomalies with
        // nothing to actually correct. invoice_outstanding is unaffected by this flag and
        // is fixed separately by customer:diagnose-allocations --fix-receipt-vs-master-app.
        $postingStoreIds = DB::table('store_settings')
            ->where('account_posting', 'Yes')
            ->pluck('store_id');

        $masters = DB::table('payment_collection_master')
            ->where('round_off', '!=', 0)
            ->where('status', 2)
            ->whereIn('store_id', $postingStoreIds)
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->select('id', 'store_id', 'voucher_no', 'customer_id', 'total_amount', 'round_off')
            ->get();

        if ($masters->isEmpty()) {
            $this->info('No masters with round_off != 0 found in scope (after excluding stores where account_posting != Yes).');
            return;
        }

        $this->info("Scanning {$masters->count()} master(s) with round_off != 0, across " . $postingStoreIds->count() . ' store(s) with account_posting = Yes...');
        $this->line('');

        $toFix = collect();
        $anomalies = collect();
        $alreadyCorrect = 0;

        foreach ($masters as $m) {
            $rows = DB::table('account_transactions')
                ->where('transaction_id', $m->id)
                ->where('transaction_type', 'PaymentCollection')
                ->whereNull('deleted_at')
                ->get();

            if ($rows->count() !== 3) {
                $anomalies->push((object) [
                    'master' => $m, 'reason' => "expected exactly 3 account_transactions rows, found {$rows->count()}",
                ]);
                continue;
            }

            $totalAmount = round((float) $m->total_amount, 2);
            $roundOff    = round((float) $m->round_off, 2);
            $roundAbs    = abs($roundOff);

            // NOTE: dr/cr are normalized to floats throughout (COALESCE-style, treating
            // NULL and stored 0.00 as equivalent "no value"). Confirmed via RV2942
            // (pcm.id 9867) that this DB stores an unused side as literal 0.00 rather
            // than NULL on at least some rows -- an earlier version of this check used
            // strict `!== null`, which misidentified already-correct rows as anomalies
            // whenever the unused column happened to be stored as 0.00 instead of NULL.
            $cashRow = $rows->first(fn($r) => abs((float) ($r->dr ?? 0) - $totalAmount) < 0.005);
            $roundOffRow = $rows->first(fn($r) =>
                abs((float) ($r->dr ?? 0) - $roundAbs) < 0.005 ||
                abs((float) ($r->cr ?? 0) - $roundAbs) < 0.005
            );

            if (!$cashRow || !$roundOffRow || $cashRow->id === $roundOffRow->id) {
                $anomalies->push((object) [
                    'master' => $m, 'reason' => 'could not uniquely identify cash row and round-off row by amount match',
                ]);
                continue;
            }

            $receivableRow = $rows->first(fn($r) => $r->id !== $cashRow->id && $r->id !== $roundOffRow->id);

            if (!$receivableRow) {
                $anomalies->push((object) [
                    'master' => $m, 'reason' => 'could not identify the remaining receivable row',
                ]);
                continue;
            }

            // Target for the round-off row
            $targetRoundOffDr = $roundOff > 0 ? 0.0 : $roundAbs;
            $targetRoundOffCr = $roundOff > 0 ? $roundAbs : 0.0;

            $currentRoundOffDr = round((float) ($roundOffRow->dr ?? 0), 2);
            $currentRoundOffCr = round((float) ($roundOffRow->cr ?? 0), 2);

            $roundOffNeedsFix = abs($currentRoundOffDr - $targetRoundOffDr) > 0.005
                || abs($currentRoundOffCr - $targetRoundOffCr) > 0.005;

            // Target for the receivable row (assumes CR-only posting, consistent
            // with every case observed so far -- flagged as anomaly below if a REAL,
            // nonzero debit is present, not just a stored 0.00 in an unused column)
            $currentReceivableDr = round((float) ($receivableRow->dr ?? 0), 2);
            if (abs($currentReceivableDr) > 0.005) {
                $anomalies->push((object) [
                    'master' => $m, 'reason' => 'receivable row unexpectedly has a nonzero DR value -- does not match the CR-only pattern seen elsewhere',
                ]);
                continue;
            }

            $targetReceivableCr = round($totalAmount - $roundOff, 2);
            $currentReceivableCr = round((float) ($receivableRow->cr ?? 0), 2);
            $receivableDiff = round($currentReceivableCr - $targetReceivableCr, 2);

            if (!$roundOffNeedsFix && abs($receivableDiff) <= $tolerance) {
                $alreadyCorrect++;
                continue;
            }

            // Hard balance assertion before ever proposing a write: recompute
            // DR total vs CR total for all 3 rows using the TARGET values.
            $newCashDr = round((float) $cashRow->dr, 2);
            $totalDr = $newCashDr + ($targetRoundOffDr ?? 0);
            $totalCr = ($targetRoundOffCr ?? 0) + $targetReceivableCr;

            if (abs($totalDr - $totalCr) > 0.005) {
                $anomalies->push((object) [
                    'master' => $m,
                    'reason' => "target values do not balance (DR {$totalDr} != CR {$totalCr}) -- not applying",
                ]);
                continue;
            }

            $toFix->push((object) [
                'master' => $m,
                'roundOffRowId' => $roundOffRow->id,
                'oldRoundOffDr' => $currentRoundOffDr, 'oldRoundOffCr' => $currentRoundOffCr,
                'newRoundOffDr' => $targetRoundOffDr, 'newRoundOffCr' => $targetRoundOffCr,
                'receivableRowId' => $receivableRow->id,
                'oldReceivableCr' => $currentReceivableCr, 'newReceivableCr' => $targetReceivableCr,
            ]);
        }

        $this->info("Already correct (no action needed): {$alreadyCorrect}");
        $this->line('');

        if ($anomalies->isNotEmpty()) {
            $this->warn("ANOMALIES -- skipped, needs manual review -- {$anomalies->count()} master(s):");
            $this->table(
                ['pcm.id', 'voucher_no', 'store_id', 'total_amount', 'round_off', 'reason'],
                $anomalies->map(fn($a) => [
                    $a->master->id, $a->master->voucher_no, $a->master->store_id,
                    number_format($a->master->total_amount, 2), number_format($a->master->round_off, 2),
                    $a->reason,
                ])
            );
            $this->line('');
        }

        if ($toFix->isEmpty()) {
            $this->info('Nothing to correct (see anomalies above, if any).');
            return;
        }

        $this->warn(($apply ? 'CORRECTING' : 'WOULD CORRECT') . " {$toFix->count()} receipt(s):");
        $this->table(
            ['pcm.id', 'voucher_no', 'store', 'roundoff_row: old dr/cr', 'roundoff_row: new dr/cr', 'receivable_row: old cr', 'receivable_row: new cr'],
            $toFix->map(fn($f) => [
                $f->master->id, $f->master->voucher_no, $f->master->store_id,
                number_format($f->oldRoundOffDr ?? 0, 2) . ' / ' . number_format($f->oldRoundOffCr ?? 0, 2),
                number_format($f->newRoundOffDr ?? 0, 2) . ' / ' . number_format($f->newRoundOffCr ?? 0, 2),
                number_format($f->oldReceivableCr ?? 0, 2),
                number_format($f->newReceivableCr, 2),
            ])
        );

        $netReceivableCorrection = $toFix->sum(fn($f) => $f->newReceivableCr - ($f->oldReceivableCr ?? 0));
        $this->line('  Net correction to total Customer Receivable credited: ' . number_format($netReceivableCorrection, 2));

        if (!$apply) {
            $this->line('');
            $this->info('Preview only -- pass --apply to write these changes.');
            return;
        }

        $failedDuringApply = collect();

        DB::transaction(function () use ($toFix, &$failedDuringApply) {
            foreach ($toFix as $f) {
                DB::table('account_transactions')
                    ->where('id', $f->roundOffRowId)
                    ->update(['dr' => $f->newRoundOffDr, 'cr' => $f->newRoundOffCr]);

                DB::table('account_transactions')
                    ->where('id', $f->receivableRowId)
                    ->update(['cr' => $f->newReceivableCr]);

                // Re-verify DR == CR for this transaction_id immediately after
                // writing, inside the same transaction -- abort everything if not.
                $check = DB::table('account_transactions')
                    ->where('transaction_id', $f->master->id)
                    ->where('transaction_type', 'PaymentCollection')
                    ->whereNull('deleted_at')
                    ->selectRaw('SUM(dr) as total_dr, SUM(cr) as total_cr')
                    ->first();

                $dr = round((float) $check->total_dr, 2);
                $cr = round((float) $check->total_cr, 2);

                if (abs($dr - $cr) > 0.005) {
                    throw new \RuntimeException("Post-write balance check FAILED for pcm.id={$f->master->id} (voucher {$f->master->voucher_no}): DR {$dr} != CR {$cr}. Entire transaction rolled back.");
                }
            }
        });

        $this->info("Done. Corrected {$toFix->count()} receipt(s). All post-write DR=CR checks passed.");
    }
}
