<?php

namespace App\Traits;

use App\Models\PayrollCalculation;
use App\Models\PayrollLeave;
use App\Models\PayrollSetup;
use Illuminate\Support\Facades\Auth;

/**
 * Guards against adding a new one-time allowance or deduction for an
 * employee while a settlement/calculation that could consume it is
 * actively in progress for that same employee.
 *
 * Background: a real case surfaced where a one-time allowance was created,
 * then an Annual Leave settlement for the same employee was staged and
 * confirmed shortly after without including it - the settlement's own
 * selection query missed it (a separate bug, fixed independently). This
 * guard is a second, independent layer of protection: if an Annual Leave
 * settlement is actively being processed for an employee, new items are
 * blocked until it's finished, so the two can never race against each
 * other. Only Annual Leave is checked - other leave types (e.g. Leave
 * Without Pay) don't carry this risk, since they don't compute pay across
 * the leave period the way Annual Leave does, and blocking for them would
 * just be unnecessary friction.
 */
trait PreventsConcurrentSettlementEdits
{
    /**
     * Returns a human-readable description of whatever is blocking new
     * allowance/deduction creation for this employee, or null if nothing
     * is in progress.
     */
    /**
     * Annual-leave-only part of the check below, split out so callers that
     * only care about "is an annual leave settlement holding this employee's
     * salary" (e.g. the monthly payroll run) don't also pick up the final
     * settlement / draft payroll conditions. Those are meant for the
     * allowance/deduction-entry guard, and would wrongly hold salary for
     * anyone sitting in an old unconfirmed draft calculation.
     */
    private function employeeHasInProgressAnnualLeave($employeeId)
    {
        $setup = PayrollSetup::where('store_id', Auth::user()->store_id)->first();

        if ($setup && $setup->annual_leave) {
            $leave = PayrollLeave::where('payroll_id', $employeeId)
                ->where('leave_type_id', $setup->annual_leave)
                ->whereIn('status', ['Draft', 'Approved', 'Approved-Annual'])
                ->whereNull('deleted_at')
                ->first();
            if ($leave) {
                return "an annual leave settlement ({$leave->invoice_no}, status: {$leave->status})";
            }
        }

        return null;
    }

    /**
     * An annual leave whose settlement is finished (Confirm/Posted) but whose
     * rejoin date hasn't been recorded yet. Salary stays on hold in that
     * state: the settlement paid through the leave's to_date, but until
     * someone records the day he actually came back there is no way to tell
     * whether the days after to_date were worked or still unpaid leave.
     * Deliberately NOT part of employeeHasInProgressSettlement(): adding an
     * allowance or deduction for someone awaiting rejoin is fine - it simply
     * waits for the first payroll after rejoining.
     */
    private function employeeAwaitingRejoin($employeeId)
    {
        $setup = PayrollSetup::where('store_id', Auth::user()->store_id)->first();

        if ($setup && $setup->annual_leave) {
            $leave = PayrollLeave::where('payroll_id', $employeeId)
                ->where('leave_type_id', $setup->annual_leave)
                ->whereIn('status', ['Confirm', 'Posted'])
                ->whereNull('rejoin_date')
                ->whereNull('deleted_at')
                ->orderByDesc('to_date')
                ->first();
            if ($leave) {
                return "annual leave {$leave->invoice_no} is settled but the rejoin date is not recorded yet";
            }
        }

        return null;
    }

    private function employeeHasInProgressSettlement($employeeId)
    {
        if ($annual = $this->employeeHasInProgressAnnualLeave($employeeId)) {
            return $annual;
        }

        if (class_exists(\App\Models\FinalSettlement::class)) {
            $final = \App\Models\FinalSettlement::where('employee_id', $employeeId)
                ->whereNotIn('status', ['Confirm', 'Cancelled', 'Rejected'])
                ->first();
            if ($final) {
                return "a final settlement (status: {$final->status})";
            }
        }

        $draftPayroll = PayrollCalculation::where('type', 'Employee')
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->whereIn('id', function ($q) use ($employeeId) {
                $q->select('payroll_calculation_id')
                  ->from('payroll_calc_details')
                  ->where('employee_id', $employeeId);
            })
            ->first();
        if ($draftPayroll) {
            return "a draft payroll calculation ({$draftPayroll->invoice_no})";
        }

        return null;
    }
}
