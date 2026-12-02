<?php

namespace App\Traits;

use App\Models\PayrollDeduction;
use App\Models\LoanManagementEmiDetail;
use App\Models\LoanManagment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Single source of truth for "a payroll deduction that represents a loan EMI
 * has just been paid out — go update the loan accordingly."
 *
 * This used to live only inside PayrollCalculationController, which is
 * exactly how the leased-employee gap happened: a second confirm flow was
 * built (LeasedCalculationController) that deducts money the same way but
 * never learned about loans at all. Any controller that finalizes a payroll
 * (regular or leased) should `use HandlesLoanDeductions;` and call
 * processLoanDeductions() instead of re-implementing this.
 *
 * The actual EMI/loan mutation lives in applyEmiPayment() — a standalone
 * method with no dependency on Auth or deduction status, so it's also safe
 * to call from console commands (e.g. historical backfills) that already
 * have an EmiDetail in hand and just need the loan-side math applied.
 */
trait HandlesLoanDeductions
{
    /**
     * Web-flow entry point: given exact deduction ids captured at calc time
     * (status Confirm/Draft), find each one's EMI, pay it, and flip the
     * deduction to Posted (if no open EMI matches it is still Posted - the money
     * was deducted - but flagged for review).
     *
     * @param array  $deductionSourceIds Exact PayrollDeduction.id values that were
     *               included in the calculation just confirmed — never a
     *               recomputed date window.
     * @param string $paidDate      Date to stamp as the EMI's paid_date.
     * @param string $referenceNo   Voucher/invoice number to stamp on the EMI
     *               and append to the deduction's narration.
     * @param string $sourceLabel   Human-readable label for logs/narration,
     *               e.g. "payroll" or "leased payroll".
     * @param int|null $storeId     Store to scope the lookup to. Defaults to
     *               the logged-in user's store — only safe in a web request.
     *               Console commands must pass this explicitly since there is
     *               no authenticated user in that context.
     */
    protected function processLoanDeductions(array $deductionSourceIds, string $paidDate, string $referenceNo, string $sourceLabel = 'payroll', ?int $storeId = null): void
    {
        if (empty($deductionSourceIds)) {
            return;
        }

        $storeId = $storeId ?? Auth::user()?->store_id;

        $query = PayrollDeduction::whereIn('id', $deductionSourceIds)
            ->whereIn('status', ['Confirm', 'Draft']);

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        $loanDeductions = $query->get();

        // PASS 1 - validate everything BEFORE changing anything. A loan deduction
        // whose EMI is no longer open (already settled/adjusted/paid elsewhere)
        // means the payroll would take money for an installment that is already
        // covered. Refuse the whole confirmation instead of posting it; the
        // caller's transaction rolls back and the user sees the message.
        $plan = [];
        $problems = [];
        foreach ($loanDeductions as $deduction) {
            $employeeId = $deduction->payroll_id;
            if (!$employeeId) {
                continue;
            }

            // Only deductions that represent a loan EMI go through the EMI flow.
            // Fines, POS sales, salary cuts etc. have no loan link and are simply posted.
            $isLoanDeduction = $deduction->loan_id
                || $deduction->loan_emi_detail_id
                || stripos((string) $deduction->narration, 'Loan EMI') === 0;

            if (!$isLoanDeduction) {
                $plan[] = [$deduction, null, $employeeId];
                continue;
            }

            $emiDetail = $this->findOpenEmiForDeduction($deduction, $storeId);

            if (!$emiDetail) {
                $problems[] = "deduction #{$deduction->id} (employee {$employeeId}, amount "
                    . number_format((float) $deduction->amount, 2) . ", loan {$deduction->loan_id}, EMI row {$deduction->loan_emi_detail_id})";

                Log::warning('Confirmation blocked: loan deduction has no open EMI', [
                    'payroll_deduction_id' => $deduction->id,
                    'loan_id' => $deduction->loan_id,
                    'loan_emi_detail_id' => $deduction->loan_emi_detail_id,
                    'employee_id' => $employeeId,
                    'source' => $sourceLabel,
                    'reference_no' => $referenceNo,
                ]);
                continue;
            }

            $plan[] = [$deduction, $emiDetail, $employeeId];
        }

        if (!empty($problems)) {
            throw new \RuntimeException(
                "Cannot confirm {$sourceLabel} {$referenceNo}: these loan deductions have no open EMI "
                . '(already paid or settled elsewhere), so deducting them would be a double payment. '
                . 'Fix or cancel them first, then confirm again - nothing was posted. '
                . implode('; ', $problems)
            );
        }

        // PASS 2 - everything is valid, apply it.
        foreach ($plan as [$deduction, $emiDetail, $employeeId]) {
            if ($emiDetail) {
                $this->applyEmiPayment($emiDetail, $paidDate, $referenceNo, $sourceLabel, $employeeId);
            }

            $deduction->update([
                'status' => 'Posted',
                'narration' => $deduction->narration . " - Processed in {$sourceLabel} {$referenceNo}",
            ]);
        }
    }

    /**
     * Finds the open EMI a deduction should pay off — direct link preferred,
     * date-based fallback for legacy rows with no loan_emi_detail_id.
     */
    protected function findOpenEmiForDeduction(PayrollDeduction $deduction, ?int $storeId = null): ?LoanManagementEmiDetail
    {
        if ($deduction->loan_emi_detail_id) {
            return LoanManagementEmiDetail::where('id', $deduction->loan_emi_detail_id)
                ->whereIn('status', ['Pending', 'Due'])
                ->first();
        }

        $storeId = $storeId ?? $deduction->store_id;

        return LoanManagementEmiDetail::whereHas('loan', function ($query) use ($deduction, $storeId) {
            $query->where('borrower_lender', $deduction->payroll_id)
                  ->where('store_id', $storeId);
        })
            ->where('due_date', $deduction->date)
            ->whereIn('status', ['Pending', 'Due'])
            ->first();
    }

    /**
     * Core mutation, independent of where the EMI came from or the state of
     * any deduction row: marks one EMI Paid and updates its loan (paid,
     * outstanding, next_emi, next-EMI status, closure). No Auth dependency —
     * safe to call from console commands with an EmiDetail already in hand.
     */
    protected function applyEmiPayment(LoanManagementEmiDetail $emiDetail, string $paidDate, string $referenceNo, string $sourceLabel, $employeeId = null): void
    {
        $paidAmount = $emiDetail->total_emi;

        $emiDetail->update([
            'status' => 'Paid',
            'paid_date' => $paidDate,
            'payment_mode' => null,
            'reference_no' => $referenceNo,
            'remarks' => "Deducted from {$sourceLabel} ({$referenceNo})",
        ]);

        // Refresh from DB — avoids stale cached relation if multiple EMIs
        // process in the same run.
        $loan = LoanManagment::find($emiDetail->loan_id);
        if (!$loan) {
            return;
        }

        $totalPaid   = $loan->paid + $paidAmount;
        $outstanding = max($loan->total - $totalPaid, 0);

        $nextEmiDate = $this->calculateNextEmiDate($loan->id, $emiDetail->due_date);

        $loan->update([
            'paid' => $totalPaid,
            'outstanding' => $outstanding,
            'next_emi' => $nextEmiDate ? Carbon::parse($nextEmiDate)->format('Y-m-d') : null,
        ]);

        $nextEmi = LoanManagementEmiDetail::where('loan_id', $loan->id)
            ->where('emi_no', $emiDetail->emi_no + 1)
            ->first();

        if ($nextEmi && $nextEmi->status === 'Pending') {
            $nextEmi->update(['status' => 'Due']);
        }

        $remainingEmis = LoanManagementEmiDetail::where('loan_id', $loan->id)
            ->whereNotIn('status', ['Paid', 'Adjusted', 'Deferred'])
            ->count();

        if ($remainingEmis === 0) {
            $loan->update(['status' => 'Closed', 'next_emi' => null]);
        } elseif ($loan->status === 'Draft') {
            // 'Approved' is the correct status once a loan is confirmed and
            // actively being repaid — 'Active' is equivalent to Draft
            // (pre-confirmation) in this system, not a real post-confirm state.
            $loan->update(['status' => 'Approved']);
        }

        Log::info('Loan EMI paid', [
            'loan_id' => $loan->id,
            'emi_no' => $emiDetail->emi_no,
            'employee_id' => $employeeId,
            'paid_date' => $paidDate,
            'source' => $sourceLabel,
            'reference_no' => $referenceNo,
        ]);
    }

    protected function calculateNextEmiDate($loanId, $currentDueDate)
    {
        $nextEmi = LoanManagementEmiDetail::where('loan_id', $loanId)
            ->where('due_date', '>', $currentDueDate)
            ->whereNotIn('status', ['Paid', 'Adjusted', 'Deferred'])
            ->orderBy('emi_no')
            ->first();

        return $nextEmi ? Carbon::parse($nextEmi->due_date)->format('Y-m-d') : null;
    }
}
