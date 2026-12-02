<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\PayrollDeduction;
use App\Models\LoanManagementEmiDetail;
use App\Models\LoanManagment;
use App\Models\AllowanceMaster;

class BackfillPayrollDeductionLoanLinks extends Command
{
    /**
     * php artisan loans:backfill-deduction-links            -> dry run, just reports
     * php artisan loans:backfill-deduction-links --apply     -> actually updates rows
     * php artisan loans:backfill-deduction-links --store=5   -> limit to one store
     */
    protected $signature = 'loans:backfill-deduction-links {--apply} {--store=} {--export=}';

    protected $description = 'Backfill loan_id/loan_emi_detail_id on payroll_deductions rows created before those columns existed, matching only unambiguous cases.';

    public function handle()
    {
        $apply = (bool) $this->option('apply');
        $storeId = $this->option('store');
        $exportPath = $this->option('export');

        $this->info($apply ? 'Running in APPLY mode — rows will be updated.' : 'Running in DRY-RUN mode — nothing will be written. Use --apply to commit.');

        $query = PayrollDeduction::whereNull('loan_id')
            ->orWhereNull('loan_emi_detail_id');

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        $deductions = $query->get();

        $this->info("Found {$deductions->count()} deduction row(s) missing loan link.");

        $matched = 0;
        $ambiguous = 0;
        $unmatched = 0;

        $ambiguousRows = [];
        $unmatchedRows = [];

        foreach ($deductions as $deduction) {
            // Only attempt to link rows that look like loan deductions in the first place.
            // A loan deduction allowance is one whose GL matches an ACTUAL loan's
            // loan_liability_gl for this store — not just any allowance_type='Deduction'
            // (uniform/advance/penalty deductions can share that same allowance_type).
            $allowance = AllowanceMaster::where('id', $deduction->allowance_id)
                ->where('allowance_type', 'Deduction')
                ->first();

            if (!$allowance) {
                continue; // not a Deduction-type allowance at all, skip silently
            }

            $isLoanAllowance = LoanManagment::where('loan_liability_gl', $allowance->gl_id)
                ->where('store_id', $deduction->store_id)
                ->exists();

            if (!$isLoanAllowance) {
                continue; // this allowance isn't used by any loan — not a loan deduction, skip silently
            }

            // Candidate EMIs: same employee (via loan->borrower_lender), same due_date,
            // amount matches total_emi, and still in a state consistent with "not yet processed"
            // (the deduction itself is whatever status it currently has — Confirm or Posted).
            $candidates = LoanManagementEmiDetail::whereHas('loan', function ($q) use ($deduction) {
                    $q->where('borrower_lender', $deduction->payroll_id)
                      ->where('store_id', $deduction->store_id)
                      ->where('loan_type', 'Personal')
                      ->where('repayment_method', 'Payroll');
                })
                ->where('due_date', $deduction->date)
                ->where('total_emi', $deduction->amount)
                ->get();

            if ($candidates->count() === 1) {
                $emi = $candidates->first();

                if ($apply) {
                    $deduction->update([
                        'loan_id' => $emi->loan_id,
                        'loan_emi_detail_id' => $emi->id,
                    ]);
                }

                $matched++;
            } elseif ($candidates->count() > 1) {
                $ambiguous++;
                $ambiguousRows[] = [
                    'deduction_id' => $deduction->id,
                    'payroll_id'   => $deduction->payroll_id,
                    'date'         => $deduction->date,
                    'amount'       => $deduction->amount,
                    'candidate_emi_ids' => $candidates->pluck('id')->implode(','),
                    'candidate_loan_ids' => $candidates->pluck('loan_id')->implode(','),
                ];
            } else {
                // No exact match. Run a DIAGNOSTIC-ONLY loose search (date +/-3 days,
                // amount +/- 0.02 to absorb rounding) so we can report *why* it failed —
                // this is never used to auto-apply, only to explain the miss.
                $loose = LoanManagementEmiDetail::whereHas('loan', function ($q) use ($deduction) {
                        $q->where('borrower_lender', $deduction->payroll_id)
                          ->where('store_id', $deduction->store_id);
                    })
                    ->whereBetween('due_date', [
                        \Carbon\Carbon::parse($deduction->date)->subDays(3)->format('Y-m-d'),
                        \Carbon\Carbon::parse($deduction->date)->addDays(3)->format('Y-m-d'),
                    ])
                    ->get();

                $reason = 'no candidate loan/EMI at all for this employee near this date';
                $looseInfo = '';

                if ($loose->isNotEmpty()) {
                    $diffs = $loose->map(function ($e) use ($deduction) {
                        return "emi_id={$e->id} loan_id={$e->loan_id} due={$e->due_date} total_emi={$e->total_emi} status={$e->status} loan_type=" . ($e->loan->loan_type ?? '?') . " repay_method=" . ($e->loan->repayment_method ?? '?');
                    })->implode(' | ');

                    $amountMismatch = $loose->contains(fn($e) => abs($e->total_emi - $deduction->amount) > 0.001 && abs($e->total_emi - $deduction->amount) < 1);
                    $dateMismatch = $loose->contains(fn($e) => $e->due_date != $deduction->date);

                    if ($amountMismatch && !$dateMismatch) {
                        $reason = 'date matches but amount differs (rounding or amended EMI?)';
                    } elseif ($dateMismatch && !$amountMismatch) {
                        $reason = 'amount matches but date differs (off by a few days)';
                    } else {
                        $reason = 'a nearby EMI exists but loan_type/repayment_method or status excluded it';
                    }
                    $looseInfo = $diffs;
                }

                $unmatched++;
                $unmatchedRows[] = [
                    'deduction_id' => $deduction->id,
                    'payroll_id'   => $deduction->payroll_id,
                    'date'         => $deduction->date,
                    'amount'       => $deduction->amount,
                    'status'       => $deduction->status,
                    'likely_reason' => $reason,
                    'nearby_candidates' => $looseInfo,
                ];
            }
        }

        $this->info("Matched (unambiguous): {$matched}");
        $this->warn("Ambiguous (multiple candidate EMIs — NOT touched, needs manual review): {$ambiguous}");
        $this->warn("Unmatched (no exact candidate EMI found — NOT touched): {$unmatched}");

        if ($exportPath) {
            $base = rtrim($exportPath, '/');
            if (!empty($ambiguousRows)) {
                $this->writeCsv($base . '/ambiguous_deductions.csv', $ambiguousRows);
                $this->info("Wrote {$base}/ambiguous_deductions.csv");
            }
            if (!empty($unmatchedRows)) {
                $this->writeCsv($base . '/unmatched_deductions.csv', $unmatchedRows);
                $this->info("Wrote {$base}/unmatched_deductions.csv");
            }
        } else {
            if (!empty($ambiguousRows)) {
                $this->line("\nAmbiguous rows:");
                $this->table(['deduction_id', 'payroll_id', 'date', 'amount', 'candidate_emi_ids', 'candidate_loan_ids'], $ambiguousRows);
            }
            if (!empty($unmatchedRows)) {
                $this->line("\nUnmatched rows (showing reason + nearby candidates):");
                $this->table(['deduction_id', 'payroll_id', 'date', 'amount', 'status', 'likely_reason', 'nearby_candidates'], $unmatchedRows);
            }
        }

        Log::info('Payroll deduction loan-link backfill run', [
            'apply' => $apply,
            'matched' => $matched,
            'ambiguous' => $ambiguous,
            'unmatched' => $unmatched,
        ]);

        if (!$apply && $matched > 0) {
            $this->info("\nRe-run with --apply to write these {$matched} unambiguous matches.");
        }

        return 0;
    }

    private function writeCsv($path, $rows)
    {
        $fh = fopen($path, 'w');
        fputcsv($fh, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        fclose($fh);
    }
}
