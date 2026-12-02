<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\PayrollDeduction;
use App\Models\LoanManagementEmiDetail;
use App\Models\LoanManagment;
use App\Models\LeasedCalculationDetail;
use App\Models\LeasedCalculation;
use App\Traits\HandlesLoanDeductions;

/**
 * BackfillPayrollDeductionLoanLinks fixes the *link* (loan_id / loan_emi_detail_id)
 * on old deduction rows. This command fixes the *status* — cases where a
 * deduction row is already linked to an EMI, was genuinely already deducted,
 * but the loan/EMI itself was never updated to reflect that.
 *
 * Two tracks, reported and handled separately because their confidence level
 * is completely different:
 *
 *   TRACK 1 (safe, --apply supported): deduction.status = 'Posted' but the
 *   linked EMI is still 'Pending'/'Due'. A Posted deduction is an unambiguous
 *   signal — some confirm flow already finalized it — so the EMI/loan can be
 *   safely updated the same way processLoanDeductions() would have done at
 *   the time.
 *
 *   TRACK 2 (diagnostic only — no --apply, ever): deduction still shows
 *   'Confirm'/'Draft' (never flipped, because the leased flow never touches
 *   deduction status at all — see LeasedCalculationController), but its
 *   date/amount falls inside a CONFIRMED LeasedCalculation period for that
 *   same employee. This is a strong hint the money was already withheld via
 *   the leased flow, but there's no exact source-id link for old rows (that
 *   tracking didn't exist yet), so this only reports candidates for manual
 *   confirmation — it never writes anything.
 *
 * php artisan loans:backfill-emi-status                 -> dry run, Track 1 report only
 * php artisan loans:backfill-emi-status --apply          -> apply Track 1 fixes
 * php artisan loans:backfill-emi-status --store=5         -> limit to one store
 * php artisan loans:backfill-emi-status --export=/path    -> write CSVs instead of console tables
 */
class BackfillLoanEmiStatusFromDeductions extends Command
{
    use HandlesLoanDeductions;

    protected $signature = 'loans:backfill-emi-status {--apply} {--store=} {--export=}';

    protected $description = 'Reconcile loan/EMI status for deductions that were already processed but never updated the linked loan (Track 1: Posted deductions, safe to apply). Also reports Track 2 candidates (likely leased-flow deductions) for manual review only.';

    public function handle()
    {
        $apply = (bool) $this->option('apply');
        $storeId = $this->option('store');
        $exportPath = $this->option('export');

        $this->info($apply ? 'Running in APPLY mode — Track 1 rows will be updated.' : 'Running in DRY-RUN mode — nothing will be written. Use --apply to commit Track 1 fixes.');
        $this->line('Track 2 is always diagnostic-only — it never writes, regardless of --apply.');

        $this->runTrack1($apply, $storeId, $exportPath);
        $this->line('');
        $this->runTrack2($storeId, $exportPath);

        return 0;
    }

    /**
     * TRACK 1 — Posted deduction, linked EMI still open. Unambiguous, safe to apply.
     */
    private function runTrack1(bool $apply, $storeId, $exportPath): void
    {
        $this->info("\n=== TRACK 1: Posted deductions whose linked EMI was never updated ===");

        $query = PayrollDeduction::whereNotNull('loan_emi_detail_id')
            ->where('status', 'Posted');

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        $deductions = $query->get();
        $this->info("Checking {$deductions->count()} Posted, loan-linked deduction row(s)...");

        $fixed = 0;
        $alreadyOk = 0;
        $skippedRows = [];
        $fixedRows = [];

        foreach ($deductions as $deduction) {
            $emiDetail = LoanManagementEmiDetail::find($deduction->loan_emi_detail_id);

            if (!$emiDetail) {
                $skippedRows[] = [
                    'deduction_id' => $deduction->id,
                    'payroll_id' => $deduction->payroll_id,
                    'loan_emi_detail_id' => $deduction->loan_emi_detail_id,
                    'reason' => 'linked EMI id no longer exists',
                ];
                continue;
            }

            if (!in_array($emiDetail->status, ['Pending', 'Due'])) {
                // Already Paid/Adjusted/Deferred — nothing to fix
                $alreadyOk++;
                continue;
            }

            $fixedRows[] = [
                'deduction_id' => $deduction->id,
                'payroll_id' => $deduction->payroll_id,
                'deduction_date' => $deduction->date,
                'amount' => $deduction->amount,
                'loan_id' => $emiDetail->loan_id,
                'emi_no' => $emiDetail->emi_no,
                'emi_due_date' => $emiDetail->due_date,
                'emi_total' => $emiDetail->total_emi,
                'emi_status_before' => $emiDetail->status,
            ];

            if ($apply) {
                DB::transaction(function () use ($deduction, $emiDetail) {
                    // Track 1 already knows exactly which EMI this deduction
                    // pays (found above) and the deduction is already Posted —
                    // so we go straight to the loan/EMI mutation instead of
                    // processLoanDeductions(), which requires Confirm/Draft
                    // status and would also try to re-flip the deduction to
                    // Posted (a no-op here, but the wrong tool for this job).
                    $this->applyEmiPayment(
                        $emiDetail,
                        $deduction->date,
                        'backfill',
                        'historical backfill',
                        $deduction->payroll_id
                    );

                    $deduction->update([
                        'narration' => $deduction->narration . ' - EMI/loan status backfilled (historical gap)',
                    ]);
                });
            }

            $fixed++;
        }

        $this->info("Fixed (or would fix with --apply): {$fixed}");
        $this->info("Already correct: {$alreadyOk}");

        if (!empty($fixedRows)) {
            $this->line($apply ? "\nRows fixed:" : "\nRows that WOULD be fixed (review before running --apply):");
            if ($exportPath) {
                $this->writeCsv(rtrim($exportPath, '/') . '/track1_fixed.csv', $fixedRows);
                $this->info('Wrote track1_fixed.csv');
            } else {
                $this->table(
                    ['deduction_id', 'payroll_id', 'deduction_date', 'amount', 'loan_id', 'emi_no', 'emi_due_date', 'emi_total', 'emi_status_before'],
                    $fixedRows
                );
            }

            // Flag anything where the deduction amount doesn't match the EMI total —
            // still gets fixed (amount was never the matching key, id linkage is),
            // but worth a second look since a mismatch here is unusual.
            $amountMismatches = array_filter($fixedRows, fn($r) => abs($r['amount'] - $r['emi_total']) > 0.01);
            if (!empty($amountMismatches)) {
                $this->warn(count($amountMismatches) . ' row(s) above have a deduction amount that differs from the EMI total — double check these specifically.');
            }
        }

        if (!empty($skippedRows)) {
            $this->warn(count($skippedRows) . ' row(s) skipped — linked EMI missing:');
            if ($exportPath) {
                $this->writeCsv(rtrim($exportPath, '/') . '/track1_skipped.csv', $skippedRows);
            } else {
                $this->table(['deduction_id', 'payroll_id', 'loan_emi_detail_id', 'reason'], $skippedRows);
            }
        }

        Log::info('Loan EMI status backfill — Track 1', [
            'apply' => $apply,
            'fixed' => $fixed,
            'already_ok' => $alreadyOk,
            'skipped' => count($skippedRows),
            'fixed_deduction_ids' => array_column($fixedRows, 'deduction_id'),
        ]);

        if (!$apply && $fixed > 0) {
            $this->info("Re-run with --apply to commit these {$fixed} Track 1 fixes.");
        }
    }

    /**
     * TRACK 2 — diagnostic only. Finds deductions still sitting in Confirm/Draft
     * that overlap a CONFIRMED LeasedCalculation period for the same employee,
     * suggesting the money was already withheld via the leased flow even
     * though the deduction row itself was never flipped. Never writes anything
     * — old rows have no exact source-id link to trust automating this.
     */
    private function runTrack2($storeId, $exportPath): void
    {
        $this->info("=== TRACK 2 (diagnostic only): deductions possibly already paid via the leased flow ===");

        $query = PayrollDeduction::whereNotNull('loan_emi_detail_id')
            ->whereIn('status', ['Confirm', 'Draft']);

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        $deductions = $query->get();
        $this->info("Checking {$deductions->count()} still-open, loan-linked deduction row(s)...");

        $candidates = [];

        // Note: LeasedCalculationDetail.payroll_id actually stores the PARENT
        // LeasedCalculation's id (not the employee's) — employee_id is the
        // employee. Querying directly rather than assuming a named Eloquent
        // relation exists on the model, since that file wasn't available to verify.
        foreach ($deductions as $deduction) {
            $emiDetail = LoanManagementEmiDetail::find($deduction->loan_emi_detail_id);
            if (!$emiDetail || !in_array($emiDetail->status, ['Pending', 'Due'])) {
                continue; // EMI already resolved some other way, not a Track 2 candidate
            }

            $details = LeasedCalculationDetail::where('employee_id', $deduction->payroll_id)
                ->where('deduction', '>', 0)
                ->get();

            $match = null;
            foreach ($details as $detail) {
                $calc = LeasedCalculation::where('id', $detail->payroll_id)
                    ->where('status', 2) // confirmed
                    ->first();

                if ($calc && $calc->in_date && Carbon::parse($calc->in_date)->isSameMonth(Carbon::parse($deduction->date))) {
                    $match = $calc;
                    break;
                }
            }

            if ($match) {
                $candidates[] = [
                    'deduction_id' => $deduction->id,
                    'payroll_id' => $deduction->payroll_id,
                    'date' => $deduction->date,
                    'amount' => $deduction->amount,
                    'loan_emi_detail_id' => $deduction->loan_emi_detail_id,
                    'leased_calculation_id' => $match->id,
                    'leased_invoice_no' => $match->invoice_no,
                    'leased_deduction_total' => $match->deduction_total,
                ];
            }
        }

        $this->warn(count($candidates) . " candidate(s) found — NOT touched, needs manual confirmation before fixing.");

        if (!empty($candidates)) {
            if ($exportPath) {
                $this->writeCsv(rtrim($exportPath, '/') . '/track2_candidates.csv', $candidates);
                $this->info('Wrote track2_candidates.csv');
            } else {
                $this->table(
                    ['deduction_id', 'payroll_id', 'date', 'amount', 'loan_emi_detail_id', 'leased_calculation_id', 'leased_invoice_no', 'leased_deduction_total'],
                    $candidates
                );
            }
            $this->line("\nFor each row above: confirm the employee's leased calculation actually included this exact EMI amount, then either");
            $this->line("(a) manually mark the deduction Posted + update the EMI/loan yourself, or");
            $this->line("(b) once confident, I can add a --apply-track2 flag scoped to just the ids you've verified.");
        }

        Log::info('Loan EMI status backfill — Track 2 (diagnostic)', [
            'candidates' => count($candidates),
        ]);
    }

    private function writeCsv($path, $rows)
    {
        if (empty($rows)) {
            return;
        }
        $fh = fopen($path, 'w');
        fputcsv($fh, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);
    }
}
