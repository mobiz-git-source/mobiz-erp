@extends('admin::layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            <h4 class="card-title">Payroll Setup</h4>
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                            <a href="{{ route('admin.store.index') }}" class="btn btn-primary">Back to Companies</a>
                        </div>
                    </div>

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{$message}}</p>
                    </div>
                    @endif

                    @if($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <form action="{{ route('admin.payroll.setup.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="store_id" value="{{ $store_id }}">

                        <div class="row">
                            <!-- General Settings -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>General Settings</h5>
                                    </div>
                                    <div class="card-body">
                                    <!-- Weekly Holiday -->
<div class="form-group">
    <label>Weekly Holiday</label>
    <div class="row">
        @php
            // Get the weekly holiday value safely
            $weeklyHoliday = [];
            if ($payrollSetup) {
                $holidayValue = $payrollSetup->weekly_holiday;
                if (is_array($holidayValue)) {
                    $weeklyHoliday = $holidayValue;
                } elseif (is_string($holidayValue)) {
                    $weeklyHoliday = json_decode($holidayValue, true) ?? [];
                }
            }
        @endphp
        @foreach(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day)
        <div class="col-md-4">
            <div class="form-check">
                <input type="checkbox" 
                       class="form-check-input" 
                       name="weekly_holiday[]" 
                       value="{{ $day }}"
                       @if(in_array($day, $weeklyHoliday)) checked @endif>
                <label class="form-check-label">{{ $day }}</label>
            </div>
        </div>
        @endforeach
    </div>
</div>

                                        <!-- Round Off Minutes -->
                                        <div class="form-group">
                                            <label>Round Off Minutes</label>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="round_off_minutes" 
                                                   value="{{ old('round_off_minutes', $payrollSetup->round_off_minutes ?? '') }}"
                                                   placeholder="Enter round off minutes">
                                        </div>

                                        <!-- Annual Leave -->
                                        <div class="form-group">
                                            <label>Annual Leave (Days)</label>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="annual_leave" 
                                                   value="{{ old('annual_leave', $payrollSetup->annual_leave ?? '') }}"
                                                   placeholder="Enter annual leave days">
                                        </div>

                                        <!-- Salary Date -->
                                        <div class="form-group">
                                            <label>Salary Date</label>
                                            <select class="form-control" name="salary_date">
                                                <option value="25" @if(old('salary_date', $payrollSetup->salary_date ?? '') == 25) selected @endif>25th of Month</option>
                                                <option value="31" @if(old('salary_date', $payrollSetup->salary_date ?? '') == 31) selected @endif>Last Day of Month</option>
                                                @for($i=1; $i<=28; $i++)
                                                <option value="{{ $i }}" @if(old('salary_date', $payrollSetup->salary_date ?? '') == $i) selected @endif>{{ $i }}th</option>
                                                @endfor
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Working Hours -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Working Hours</h5>
                                    </div>
                                    <div class="card-body">
                                        <!-- Valid Checkout From -->
                                        <div class="form-group">
                                            <label>Valid Checkout From</label>
                                            <input type="time" 
                                                   class="form-control" 
                                                   name="valid_checkout_from" 
                                                   value="{{ old('valid_checkout_from', $payrollSetup->valid_checkout_from ?? '') }}">
                                        </div>

                                        <!-- Valid Checkout To -->
                                        <div class="form-group">
                                            <label>Valid Checkout To</label>
                                            <input type="time" 
                                                   class="form-control" 
                                                   name="valid_checkout_to" 
                                                   value="{{ old('valid_checkout_to', $payrollSetup->valid_checkout_to ?? '') }}">
                                        </div>

                                        <!-- Min Hours Per Day -->
                                        <div class="form-group">
                                            <label>Minimum Hours Per Day</label>
                                            <input type="time" 
                                                   class="form-control" 
                                                   name="min_hours_per_day" 
                                                   value="{{ old('min_hours_per_day', $payrollSetup->min_hours_per_day ?? '') }}">
                                        </div>

                                        <!-- Max Hours Per Day -->
                                        <div class="form-group">
                                            <label>Maximum Hours Per Day</label>
                                            <input type="time" 
                                                   class="form-control" 
                                                   name="max_hours_per_day" 
                                                   value="{{ old('max_hours_per_day', $payrollSetup->max_hours_per_day ?? '') }}">
                                        </div>

                                        <!-- Lunch Break -->
                                        <div class="form-group">
                                            <label>Lunch Break (Minutes)</label>
                                            <input type="number" 
                                                   class="form-control" 
                                                   name="lunch_break_minutes" 
                                                   value="{{ old('lunch_break_minutes', $payrollSetup->lunch_break_minutes ?? '') }}"
                                                   placeholder="Enter lunch break minutes">
                                        </div>

                                        <!-- Shift -->
                                        <div class="form-group">
                                            <label>Shift Type</label>
                                            <input type="text" 
                                                   class="form-control" 
                                                   name="shift" 
                                                   value="{{ old('shift', $payrollSetup->shift ?? '') }}"
                                                   placeholder="Enter shift type (e.g., Day, Night)">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <!-- Allowance Settings -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Allowance Settings</h5>
                                    </div>
                                    <div class="card-body">
                                        <!-- Commission -->
                                        <div class="form-group">
                                            <label>Commission</label>
                                            <select class="form-control" name="commission_id">
                                                <option value="">Select Commission</option>
                                                @foreach($commissions as $commission)
                                                <option value="{{ $commission->id }}" 
                                                    @if(old('commission_id', $payrollSetup->commission_id ?? '') == $commission->id) selected @endif>
                                                    {{ $commission->name }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- Commission Required -->
                                        <div class="form-group">
                                            <label>Commission Required</label>
                                            <select class="form-control" name="commission_required">
                                                <option value="No" @if(old('commission_required', $payrollSetup->commission_required ?? '') == 'No') selected @endif>No</option>
                                                <option value="Yes" @if(old('commission_required', $payrollSetup->commission_required ?? '') == 'Yes') selected @endif>Yes</option>
                                            </select>
                                        </div>

                                        <!-- Overtime -->
                                        <div class="form-group">
                                            <label>Overtime</label>
                                            <select class="form-control" name="overtime_id">
                                                <option value="">Select Overtime</option>
                                                @foreach($overtimes as $overtime)
                                                <option value="{{ $overtime->id }}" 
                                                    @if(old('overtime_id', $payrollSetup->overtime_id ?? '') == $overtime->id) selected @endif>
                                                    {{ $overtime->name }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- Production Incentive -->
                                        <div class="form-group">
                                            <label>Production Incentive</label>
                                            <select class="form-control" name="prod_incentive_id">
                                                <option value="">Select Production Incentive</option>
                                                @foreach($prodIncentives as $prodIncentive)
                                                <option value="{{ $prodIncentive->id }}" 
                                                    @if(old('prod_incentive_id', $payrollSetup->prod_incentive_id ?? '') == $prodIncentive->id) selected @endif>
                                                    {{ $prodIncentive->name }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- Production Incentive Required -->
                                        <div class="form-group">
                                            <label>Production Incentive Required</label>
                                            <select class="form-control" name="prod_incentive_required">
                                                <option value="No" @if(old('prod_incentive_required', $payrollSetup->prod_incentive_required ?? '') == 'No') selected @endif>No</option>
                                                <option value="Yes" @if(old('prod_incentive_required', $payrollSetup->prod_incentive_required ?? '') == 'Yes') selected @endif>Yes</option>
                                            </select>
                                        </div>

                                        <!-- Salary Editable -->
                                        <div class="form-group">
                                            <label>Salary Editable</label>
                                            <select class="form-control" name="salary_editable">
                                                <option value="No" @if(old('salary_editable', $payrollSetup->salary_editable ?? '') == 'No') selected @endif>No</option>
                                                <option value="Yes" @if(old('salary_editable', $payrollSetup->salary_editable ?? '') == 'Yes') selected @endif>Yes</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- GL Account Settings -->
                           <!-- GL Account Settings -->
<div class="col-md-6">
    <div class="card">
        <div class="card-header">
            <h5>GL Account Settings</h5>
        </div>
        <div class="card-body">
            <!-- Basic Salary Expense GL (Expense type only) -->
            <div class="form-group">
                <label>Basic Salary Expense GL</label>
                <select class="form-control" name="basic_salary_expense_gl">
                    <option value="">Select GL Account</option>
                    @foreach($expenseGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('basic_salary_expense_gl', $payrollSetup->basic_salary_expense_gl ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Leased Expense GL (Expense type only) -->
            <div class="form-group">
                <label>Leased Expense GL</label>
                <select class="form-control" name="leased_expense_gl_id">
                    <option value="">Select GL Account</option>
                    @foreach($expenseGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('leased_expense_gl_id', $payrollSetup->leased_expense_gl_id ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Salary Advance GL (Asset type only) -->
            <div class="form-group">
                <label>Salary Advance GL</label>
                <select class="form-control" name="salary_advance_gl">
                    <option value="">Select GL Account</option>
                    @foreach($assetGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('salary_advance_gl', $payrollSetup->salary_advance_gl ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- WPS Payable GL (All Normal classification) -->
            <div class="form-group">
                <label>WPS Payable GL</label>
                <select class="form-control" name="wps_payble_gl">
                    <option value="">Select GL Account</option>
                    @foreach($otherGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('wps_payble_gl', $payrollSetup->wps_payble_gl ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }} 
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Non-WPS Payable GL (All Normal classification) -->
            <div class="form-group">
                <label>Non-WPS Payable GL</label>
                <select class="form-control" name="non_wps_payble_gl">
                    <option value="">Select GL Account</option>
                    @foreach($otherGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('non_wps_payble_gl', $payrollSetup->non_wps_payble_gl ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- WPS Charge GL (All Normal classification) -->
            <div class="form-group">
                <label>WPS Charge GL</label>
                <select class="form-control" name="wps_charge_gl_id">
                    <option value="">Select GL Account</option>
                    @foreach($otherGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('wps_charge_gl_id', $payrollSetup->wps_charge_gl_id ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }} 
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Employee Payable GL (All Normal classification) -->
            <div class="form-group">
                <label>Employee Payable GL</label>
                <select class="form-control" name="emp_payable_gl">
                    <option value="">Select GL Account</option>
                    @foreach($otherGlAccounts as $gl)
                    <option value="{{ $gl->id }}" 
                        @if(old('emp_payable_gl', $payrollSetup->emp_payable_gl ?? '') == $gl->id) selected @endif>
                        {{ $gl->Code }} - {{ $gl->name }} 
                    </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>
                        <div class="row mt-3">
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fa fa-save"></i> Save Payroll Setup
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Any additional JavaScript for the payroll setup page
    });
</script>
@endsection