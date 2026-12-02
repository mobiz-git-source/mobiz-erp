<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\PayrollSetup;
use App\Admin\Models\AccountHead;
use App\Admin\Models\AllowanceMaster;
use Illuminate\Support\Facades\Auth;

class PayrollSetupController extends Controller
{
   public function index($store_id)
{
    $payrollSetup = PayrollSetup::where('store_id', $store_id)->first();
    
    // Get GL accounts for dropdowns with different filters
    // For Expense GL accounts (Basic Salary Expense GL, Leased Expense GL)
    $expenseGlAccounts = AccountHead::where('store_id', $store_id)
        ->where('classification', 'Normal')
        ->where('account_type', 'Expense')
        ->orderBy('code')
        ->get();
    
    // For Asset GL accounts (Salary Advance GL)
    $assetGlAccounts = AccountHead::where('store_id', $store_id)
        ->where('classification', 'Normal')
        ->where('account_type', 'Asset')
        ->orderBy('code')
        ->get();
    
    // For other GL accounts (WPS Payable, Non-WPS Payable, WPS Charge, Employee Payable)
    $otherGlAccounts = AccountHead::where('store_id', $store_id)
        ->where('classification', 'Normal')
        ->orderBy('code')
        ->get();
    
    // Get allowances for dropdowns
    $allowances = AllowanceMaster::where('store_id', $store_id)
        ->orderBy('name')
        ->get();
    
    // Commission allowances
    $commissions = AllowanceMaster::where('store_id', $store_id)
        ->where('allowance_type', 'Allowance')
        ->orderBy('name')
        ->get();
    
    // Overtime allowances
    $overtimes = AllowanceMaster::where('store_id', $store_id)
        ->where('allowance_type', 'Allowance')
        ->orderBy('name')
        ->get();
    
    // Production Incentive allowances
    $prodIncentives = AllowanceMaster::where('store_id', $store_id)
        ->where('allowance_type', 'Allowance')
        ->orderBy('name')
        ->get();
    
    return view('admin::store.payroll-setup', compact(
        'payrollSetup', 
        'store_id', 
        'expenseGlAccounts',
        'assetGlAccounts',
        'otherGlAccounts',
        'allowances', 
        'commissions', 
        'overtimes', 
        'prodIncentives'
    ));
}
    public function store(Request $request)
    {
        $request->validate([
            'store_id' => 'required|exists:store,id',
            'weekly_holiday' => 'nullable|array',
            'round_off_minutes' => 'nullable|integer',
            'commission_id' => 'nullable|exists:allowance_master,id',
            'overtime_id' => 'nullable|exists:allowance_master,id',
            'annual_leave' => 'nullable|integer',
            'min_hours_per_day' => 'nullable',
            'max_hours_per_day' => 'nullable',
            'basic_salary_expense_gl' => 'nullable|exists:account_heads,id',
            'wps_payble_gl' => 'nullable|exists:account_heads,id',
            'non_wps_payble_gl' => 'nullable|exists:account_heads,id',
            'salary_advance_gl' => 'nullable|exists:account_heads,id',
            'wps_charge_gl_id' => 'nullable|exists:account_heads,id',
            'leased_expense_gl_id' => 'nullable|exists:account_heads,id',
            'emp_payable_gl' => 'nullable|exists:account_heads,id',
            'valid_checkout_from' => 'nullable',
            'lunch_break_minutes' => 'nullable|integer',
            'shift' => 'nullable|string|max:50',
            'valid_checkout_to' => 'nullable',
            'commission_required' => 'nullable|in:Yes,No',
            'prod_incentive_id' => 'nullable|exists:allowance_master,id',
            'prod_incentive_required' => 'nullable|in:Yes,No',
            'salary_editable' => 'nullable|in:Yes,No',
            'salary_date' => 'nullable|integer|min:1|max:31',
        ]);

        // Prepare data for update/create
        $data = [
            'round_off_minutes' => $request->round_off_minutes,
            'commission_id' => $request->commission_id,
            'overtime_id' => $request->overtime_id,
            'annual_leave' => $request->annual_leave,
            'min_hours_per_day' => $request->min_hours_per_day,
            'max_hours_per_day' => $request->max_hours_per_day,
            'basic_salary_expense_gl' => $request->basic_salary_expense_gl,
            'wps_payble_gl' => $request->wps_payble_gl,
            'non_wps_payble_gl' => $request->non_wps_payble_gl,
            'salary_advance_gl' => $request->salary_advance_gl,
            'wps_charge_gl_id' => $request->wps_charge_gl_id,
            'leased_expense_gl_id' => $request->leased_expense_gl_id,
            'emp_payable_gl' => $request->emp_payable_gl,
            'valid_checkout_from' => $request->valid_checkout_from,
            'lunch_break_minutes' => $request->lunch_break_minutes,
            'shift' => $request->shift,
            'valid_checkout_to' => $request->valid_checkout_to,
            'commission_required' => $request->commission_required ?? 'No',
            'prod_incentive_id' => $request->prod_incentive_id,
            'prod_incentive_required' => $request->prod_incentive_required ?? 'No',
            'salary_editable' => $request->salary_editable ?? 'No',
            'salary_date' => $request->salary_date ?? 31,
        ];

        // Handle weekly_holiday separately
        if ($request->has('weekly_holiday') && is_array($request->weekly_holiday)) {
            $data['weekly_holiday'] = json_encode($request->weekly_holiday);
        } else {
            $data['weekly_holiday'] = null;
        }

        // Use updateOrCreate
        $payrollSetup = PayrollSetup::updateOrCreate(
            ['store_id' => $request->store_id],
            $data
        );

        return redirect()->route('admin.payroll.setup', $request->store_id)
            ->with('success', 'Payroll setup saved successfully!');
    }
}