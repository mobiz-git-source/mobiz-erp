@extends('layouts.layout')
@section('content')
@php
  // (2026-11-27) dates written inside narrations (2026-06-28) shown in the company's date format
  $nd = fn ($t) => preg_replace_callback('/\b(\d{4}-\d{2}-\d{2})\b/', fn ($m) => sys_date($m[1]), (string) $t);
@endphp
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
@php
    // 2026-11-02: every amount shows the store's currency decimals (default currency setup), not the 3 stored in the DB
    $dec = (int) ($currencyDecimals ?? 2);
    $amt = fn ($v) => ($v === null || $v === '') ? '' : number_format((float) $v, $dec, '.', '');
@endphp

<style>
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--single {
        height: 38px;
        line-height: 38px;
    }
    .table-responsive { 
        overflow-x: auto;
    }
    .nav-tabs .nav-link {
        padding: 10px 15px;
    }
    .tab-content {
        border: 1px solid #dee2e6;
        border-top: none;
        padding: 20px;
        background: #fff;
    }
    /* Add this to existing style section */
.iti {
    width: 100%;
    display: block !important;
}

.iti__flag-container {
    z-index: 1;
}

.iti__selected-flag {
    background-color: #f8f9fa;
    border-radius: 4px 0 0 4px;
    height: 38px;
}

.iti--separate-dial-code .iti__selected-dial-code {
    font-size: 14px;
}

.phone-input-with-country {
    padding-left: 100px !important;
    height: 38px;
}
</style>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --pr-ink:        #1e1b3a;
        --pr-primary:    #4f46c7;
        --pr-primary-50: #f0eefb;
        --pr-primary-100:#e4e0f7;
        --pr-line:       #e7e5f0;
        --pr-muted:      #7c7a92;
        --pr-bg:         #f8f8fc;
        --pr-allow:      #0d9367;
        --pr-allow-bg:   #e9f9f2;
        --pr-ded:        #d64545;
        --pr-ded-bg:     #fcecec;
    }

    body, .content-wrapper { font-family: 'Nunito', system-ui, -apple-system, sans-serif; color: var(--pr-ink); }
    h4.card-title, label { font-family: 'Nunito', sans-serif; }
    label { font-size: .8rem; font-weight: 600; color: var(--pr-muted); text-transform: uppercase; letter-spacing: .02em; }

    /* Modern indigo-underline tabs, matching the rest of the payroll design system */
    .nav-tabs { border-bottom: 1px solid var(--pr-line); gap: .25rem; }
    .nav-tabs .nav-link {
        border: none; color: var(--pr-muted); font-weight: 600; font-size: .875rem;
        padding: .65rem 1.1rem; border-bottom: 2px solid transparent; border-radius: 0;
        transition: color .15s ease, border-color .15s ease;
    }
    .nav-tabs .nav-link:hover { color: var(--pr-primary); border-color: var(--pr-primary-100); }
    .nav-tabs .nav-link.active {
        color: var(--pr-primary); border-bottom: 2px solid var(--pr-primary); background: transparent;
    }
    .tab-content { border: 1px solid var(--pr-line); border-top: none; border-radius: 0 0 12px 12px; padding: 1.25rem; background: #fff; }

    /* Modern card + table shell */
    .card { border: 1px solid var(--pr-line); border-radius: 14px; box-shadow: 0 1px 2px rgba(30,27,58,.04); }
    table.table thead { background: var(--pr-primary); }
    table.table thead th { color: #fff; font-size:var(--mz-th-size); font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border: none; padding: .8rem 1rem; }
    table.table tbody td { padding: .6rem 1rem; vertical-align: middle; border-color: var(--pr-line); }
    table.table tbody tr:hover { background: var(--pr-bg); }

    /* Modern pill badges for status, replacing flat default badges */
    .badge { font-weight: 700; font-size: .68rem; letter-spacing: .02em; padding: .35em .7em; border-radius: 20px; }
    .badge-success, .badge.bg-success { background: var(--pr-allow-bg) !important; color: var(--pr-allow) !important; }
    .badge-warning, .badge.bg-warning { background: #fff6e0 !important; color: #a3730a !important; }
    .badge-info, .badge.bg-info { background: var(--pr-primary-50) !important; color: var(--pr-primary) !important; }
    .badge-secondary, .badge.bg-secondary { background: #f1f2f4 !important; color: var(--pr-muted) !important; }

    /* Modern buttons - rounded, no harsh flat colors */
    .btn { border-radius: 8px; font-weight: 600; font-size: .82rem; }
    .btn-primary { background: var(--pr-primary); border-color: var(--pr-primary); }
    .btn-primary:hover { background: #3f3899; border-color: #3f3899; }
    .btn-outline-secondary { border-color: var(--pr-line); color: var(--pr-muted); }

    /* Amount fields: remove number spinner clutter, right-align for readability */
    .amount-input {
        text-align: right;
        -moz-appearance: textfield;
    }
    .amount-input::-webkit-outer-spin-button,
    .amount-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Payroll</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="col-md-12 d-flex justify-content-end heading">
                        @include('partials.back-link', ['url' => route('payroll.index')])
                    </div>
    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    <h4 class="card-title">Payroll edit</h4>

                    <form action="{{ route('payroll.update', $payroll->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="row">
                        <div class="col-md-4"><label>Employee Code:</label><input type="text" name="code" class="form-control" value="{{ $payroll->code }}"></div>

                            <div class="col-md-4">
                                <label>Name:</label>
                                <input type="text" name="name" value="{{ $payroll->name }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label>Status:</label>
                                <input type="text" name="status" value="{{ $payroll->status }}" class="form-control" readonly>
                            </div>
                            <div class="col-md-4">
                                <label>Attach Photo:</label>  
                                @if($payroll->photo)
                                    <img src="{{ asset('storage/payroll_photos/' . $payroll->photo) }}" width="100" class="mb-2">
                                @endif
                                <input type="file" name="photo" class="form-control">
                            </div>

                            <div class="col-md-4">
                                <label>DOB:</label> 
                                <input type="date" name="dob" value="{{ $payroll->dob }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label>Date of Joining:</label>
                                <input type="date" name="contract_start_date" value="{{ $payroll->contract_start_date }}" class="form-control"  {{ $hasPayrollRecords ? 'readonly' : '' }}
           style="{{ $hasPayrollRecords ? 'background-color: #e9ecef; cursor: not-allowed;' : '' }}">
                            </div>
                            <div class="col-md-4">
                                <label>Last Working Day:</label>
                                <input type="date" name="contract_end_date" value="{{ $payroll->contract_end_date }}" class="form-control" readonly>
                            </div>

                            <div class="col-md-4">
                                <label>Type:</label>
                                <select name="type" class="form-control" id="typeSelector"  {{ $hasPayrollRecords ? 'readonly' : '' }}
           style="{{ $hasPayrollRecords ? 'background-color: #e9ecef; cursor: not-allowed;' : '' }}">
                                    <option value="Employee" {{ $payroll->type == 'Employee' ? 'selected' : '' }}>Employee</option>
                                    <option value="Leased" {{ $payroll->type == 'Leased' ? 'selected' : '' }}>Leased</option>
                                </select>
                                <div class="col-md-12" id="suplierDiv" style="display: none;">
                                    <label>Supplier:</label>
                                    <select name="suplier_id" class="form-control select2" id="suplier_id">
                                        <option value="0" {{ empty($payroll->suplier_id) || $payroll->suplier_id == 0 ? 'selected' : '' }}>Select</option>
                                        @foreach ($suplier as $supli)
                                            <option value="{{ $supli->id }}" {{ $payroll->suplier_id == $supli->id ? 'selected' : '' }}>
                                                {{ $supli->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label>Blood Group:</label>
                                <input type="text" name="blood_group" value="{{ $payroll->blood_group }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label>Marital Status:</label>
                                <select name="marital_status" class="form-control">
                                    <option value="Single" {{ $payroll->marital_status == 'Single' ? 'selected' : '' }}>Single</option>
                                    <option value="Married" {{ $payroll->marital_status == 'Married' ? 'selected' : '' }}>Married</option>
                                    <option value="Widowed" {{ $payroll->marital_status == 'Widowed' ? 'selected' : '' }}>Widowed</option>
                                    <option value="Divorced" {{ $payroll->marital_status == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                </select>
                            </div>

                           <div class="col-md-4">
    <label>Official Contact No:</label>
    <input type="tel" class="form-control phone-input-with-country" name="contact_no" id="official_contact" value="{{ old('contact_no', $payroll->contact_no ?? '') }}" />
    <input type="hidden" name="contact_no" id="full_official_contact" value="{{ old('full_contact_no', $payroll->contact_no ?? '') }}" />
</div>

<div class="col-md-4">
    <label>Personal Contact No:</label>
    <input type="tel" class="form-control phone-input-with-country" name="personal_contact_no" id="personal_contact" value="{{ old('personal_contact_no', $payroll->personal_contact_no ?? '') }}" />
    <input type="hidden" name="personal_contact_no" id="full_personal_contact" value="{{ old('full_personal_contact_no', $payroll->personal_contact_no ?? '') }}" />
</div>
                            <div class="col-md-4">
                                <label>Official Email:</label>
                                <input type="email" name="email" value="{{ $payroll->email }}" class="form-control">
                            </div>
                            <div class="col-md-4"><label>Personal Email:</label><input type="email" name="personal_email" class="form-control" value="{{ $payroll->personal_email }}" ></div>

                            <div class="col-md-4">
                                <label>Address:</label>
                                <input type="text" name="address" value="{{ $payroll->address }}" class="form-control">
                            </div>

                            <div class="col-md-4">
                                <label>Nationality:</label>
                                <input type="text" name="nationality" value="{{ $payroll->nationality }}" class="form-control">
                            </div>
                            
                            <div class="col-md-4">
                                <label>Department:</label>
                                <select name="department_id" class="form-control" id="department">
                                    @foreach ($department as $depar)
                                        <option value="{{ $depar->id }}" {{ $payroll->department_id == $depar->id ? 'selected' : '' }}>
                                            {{ $depar->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label>Designation:</label>
                                <select name="designation_id" class="form-control" id="designation">
                                    @foreach ($designation as $desig)
                                        <option value="{{ $desig->id }}" {{ $payroll->designation_id == $desig->id ? 'selected' : '' }}>
                                            {{ $desig->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label>Confidential:</label>
                                <select name="confidential" class="form-control">
                                    <option value="No" {{ $payroll->confidential == 'No' ? 'selected' : '' }}>No</option>
                                    <option value="Yes" {{ $payroll->confidential == 'Yes' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label>Bio Metric Applicable:</label>     
                                <select name="biometric_applicable" class="form-control" id="biometric_applicable">
                                    <option value="No" {{ $payroll->biometric_applicable == 'No' ? 'selected' : '' }}>No</option>
                                    <option value="Yes" {{ $payroll->biometric_applicable == 'Yes' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label>Bank Account No:</label>
                                <input type="text" name="bank_account_no" class="form-control" value="{{ $payroll->bank_account_no}}">
                            </div>
                            <div class="col-md-4">
                                <label>WPS Applicable:</label>     
                                <select name="wps" class="form-control" id="wps">
                                    <option value="No" {{ $payroll->wps == 'No' ? 'selected' : '' }}>No</option>
                                    <option value="Yes" {{ $payroll->wps == 'Yes' ? 'selected' : '' }}>Yes</option>
                                </select>
                            </div>
                            <div class="col-md-4" id="wpsEntityDiv" style="{{ $payroll->wps == 'Yes' ? '' : 'display: none;' }}">
    <label>WPS Entity:</label>
    <select name="wps_entity_id" id="wps_entity_id" class="form-control select2">
        <option value="">Select WPS Entity</option>
        @foreach ($wps_entities as $entity)
            <option value="{{ $entity->id }}" 
                {{ $payroll->wps_entity_id == $entity->id ? 'selected' : '' }}>
                {{ $entity->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="col-md-4" id="PaymentSource" style="">
    <label class="required">Payment Source:</label>
    <select name="payment_source" id="payment_source" class="form-control select2" required>
        <option value="">Select </option>
        @foreach ($paymentSource as $payment)
            <option value="{{ $payment->id }}" {{ $payroll->payment_source == $payment->id ? 'selected' : '' }}>
                {{ $payment->bank_name }}</option>
        @endforeach
    </select>
</div>
                            <div class="col-md-4">
                                <label>ID Number:</label>
                                <input type="text" name="id_number" class="form-control" value="{{ $payroll->id_number}}">
                            </div>
                            <div class="col-md-4">
                                <label>User:</label>
                                <select name="salesman_id" class="form-control select2" id="salesman_id">
                                    <option value="0">Select</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" {{ $payroll->salesman_id == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
 <div class="col-md-4"><label>Personal Home Address:</label> <textarea name="personal_home_address" class="form-control" rows="1" style="resize: both; overflow:hidden;" >{{ $payroll->personal_home_address }}</textarea></div>
<div class="col-md-4">
    <label>Emergency Contact No:</label>
    <input type="tel" class="form-control phone-input-with-country" name="emergency_contact_no" id="emergency_contact" value="{{ old('emergency_contact_no', $payroll->emergency_contact_no ?? '') }}" />
    <input type="hidden" name="emergency_contact_no" id="full_emergency_contact" value="{{ old('full_emergency_contact_no', $payroll->emergency_contact_no ?? '') }}" />
</div>                             <div class="col-md-12"><label>Medical Conditions If any:</label><input type="text" name="medical_conditions" class="form-control" value="{{ $payroll->medical_conditions}}"></div>

                        </div>
    
                        <!-- Tabs -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <ul class="nav nav-tabs" role="tablist">
                                    @php
                                        $isManagement = auth()->user()->role && strtolower(auth()->user()->role->name) === 'management';
                                    @endphp

                                    @if($payroll->confidential == 'No' || $isManagement)
                                        <li class="nav-item">
                                            <a class="nav-link active" data-bs-toggle="tab" href="#salarydetail" role="tab">Salary Details</a>
                                        </li>
                                    @endif
                                    <li class="nav-item">
                                        <a class="nav-link {{ $payroll->confidential == 'Yes' && !$isManagement ? 'active' : '' }}" data-bs-toggle="tab" href="#leavedetail" role="tab">Leave Details</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#documents" role="tab">Documents</a>
                                    </li>
                                    @if($payroll->confidential == 'No' || $isManagement)
                                        <li class="nav-item">
                                            <a class="nav-link" data-bs-toggle="tab" href="#payslip" role="tab">Pay Slip</a>
                                        </li>
                                    @endif
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#one_time_allowance" role="tab">One Time Allowance</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#deduction" role="tab">Deduction</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#shiftLink" role="tab">Shift</a>
                                    </li>
                                    <li class="nav-item">
        <a class="nav-link" data-bs-toggle="tab" href="#statushistory" role="tab">Status History</a>
    </li>
                                </ul>

                                <div class="tab-content pt-3">
                                    @if($payroll->confidential == 'No' || $isManagement)
                                    <!-- Salary Details -->
                                    <div class="tab-pane fade show {{ $payroll->confidential == 'No' || $isManagement ? 'active' : '' }}" id="salarydetail" role="tabpanel">
                                 <div class="row">
    <div class="col-md-4">
        <label>Calculation Type</label>
        <select name="calculation_type" class="form-control" id="calculation_type">
            <option value="Monthly"
                {{ ($salary && $salary->calculation_type == 'Monthly') ? 'selected' : '' }}>
                Monthly
            </option>
        </select>

        {{-- 🔹 Basic Component (NEW) --}}
        <div class="mt-2" id="basic_component_div">
            <label class="required">Basic Component</label>
            <select name="basic_component_id" class="form-control" required>
                <option value="">Select</option>
                @foreach($allowance_basic as $basic)
                    <option value="{{ $basic->id }}"
                        {{ ($salary && $salary->basic_component_id == $basic->id) ? 'selected' : '' }}>
                        {{ $basic->name }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- 🔹 Basic Amount --}}
        <div class="mt-2" id="basic_monthly_div">
            <label>Basic</label>
            <input type="number"
                   name="basic_amount"
                   class="form-control"
                   value="{{ $amt($salary?->basic_amount) }}"
                   step="any">
        </div>

        {{-- 🔹 Hourly Rate --}}
        <div class="mt-2 d-none" id="hourly_rate_div">
            <label>Hourly Rate</label>
            <input type="number"
                   name="hourly_rate"
                   class="form-control"
                   value="{{ $amt($salary?->hourly_rate) }}"
                   step="any">
        </div>
    </div>

    <div class="col-md-4">
        <label>Overtime Applicable</label>
        <select name="ot_applicable" class="form-control">
            <option value="Yes" {{ $salary?->ot_applicable == 'Yes' ? 'selected' : '' }}>Yes</option>
            <option value="No" {{ $salary?->ot_applicable == 'No' ? 'selected' : '' }}>No</option>
        </select>

        <div class="mt-2" id="ot_rate_div">
            <label>OT Rate / Hour</label>
            <input type="number"
                   name="ot_rate"
                   class="form-control"
                   value="{{ $amt($salary?->ot_rate) }}"
                   step="any">
        </div>
    </div>

    <div class="col-md-4">
        <label>No of Hour</label>
        <input type="number"
               name="no_of_hours"
               class="form-control"
               value="{{ $salary?->no_of_hours }}"
               step="any">
    </div>
</div>


                                        <!-- Allowances -->
                                        <div class="row mt-4">
                                            <div class="col-md-12">
                                                <label><strong>Allowances</strong></label>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered" id="allowance_table">
                                                        <thead>
                                                            <tr>
                                                                <th>Allowance</th>
                                                                <th>Amount</th>
                                                                <th>Action</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="allowance_body">
                                                            @foreach($allowances as $index => $allowance)
                                                            <tr>
                                                                <td>
                                                                    <input type="hidden" name="allowances[{{ $index }}][id]" value="{{ $allowance->id }}">
                                                                    <select name="allowances[{{ $index }}][name]" class="form-control">
                                                                        @foreach($allowance_masters as $type)
                                                                            <option value="{{ $type->id }}" {{ $allowance->allowance_id == $type->id ? 'selected' : '' }}>
                                                                                {{ $type->name }}
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </td>
                                                                <td>
                                                                    <input type="number" name="allowances[{{ $index }}][amount]" value="{{ $amt($allowance->amount) }}" class="form-control allowance-amount" step="any">
                                                                </td>
                                                                <td>
                                                                    <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                                                                </td>
                                                            </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                    <button type="button" class="btn btn-sm btn-primary" id="add_allowance_row">Add Row</button>
                                                </div>
                                            </div>
                                            <div class="col-md-4 mt-3">
                                                <label><strong>Total</strong></label>
                                                <input type="text" id="total_salary" name="total" class="form-control" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <!-- Leave Details -->
                                    <div class="tab-pane fade {{ $payroll->confidential == 'Yes' && !$isManagement ? 'active show' : '' }}" id="leavedetail" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-bordered mt-3" id="leaveTable">
                                                <thead>
                                                    <tr>
                                                        <th>Leave Application No</th>
                                                        <th>Date</th>
                                                        <th>Leave Type</th>
                                                        <th>No of Days</th>
                                                        <th>From Date</th>
                                                        <th>To Date</th>
                                                        <th>Status</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead> 
                                                <tbody>
                                                    @foreach($leaves as $index => $lv)
                                                    <tr class="{{ $lv->status != 'Draft' ? 'readonly-row' : '' }}">
                                                       <td><input type="text"  value="{{ $lv->invoice_no }}" class="form-control" readonly></td>
                                                        <td><input type="date" name="leave[{{ $index }}][date]" value="{{ $lv->date }}" class="form-control"
                                                            {{ $lv->status != 'Draft' ? 'readonly' : '' }}></td>
                                                        <input type="hidden" name="leave[{{ $index }}][id]" value="{{ $lv->id }}">
                                                        <td>
                                                            <select name="leave[{{ $index }}][type_id]" class="form-control"
                                                                {{ $lv->status != 'Draft' ? 'disabled' : '' }}>
                                                                @foreach($leaveTypes as $type)
                                                                    <option value="{{ $type->id }}" {{ $lv->leave_type_id == $type->id ? 'selected' : '' }}>
                                                                        {{ $type->name }}
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            @if($lv->status != 'Draft')
                                                                <input type="hidden" name="leave[{{ $index }}][type_id]" value="{{ $lv->leave_type_id }}">
                                                            @endif
                                                        </td>
                                                        <td><input type="number" name="leave[{{ $index }}][no_of_days]" value="{{ $lv->no_of_days }}" class="form-control no-of-days" readonly></td>
                                                        <td><input type="date" name="leave[{{ $index }}][from_date]" value="{{ $lv->from_date }}" class="form-control from-date" required
                                                            {{ $lv->status != 'Draft' ? 'readonly' : '' }}></td>
                                                        <td><input type="date" name="leave[{{ $index }}][to_date]" value="{{ $lv->to_date }}" class="form-control to-date" required
                                                            {{ $lv->status != 'Draft' ? 'readonly' : '' }}></td>
                                                        <td>
                                                            <input type="hidden" name="leave[{{ $index }}][status]" value="{{ $lv->status}}" class="form-control to-date">
                                                            {{$lv->status}}
                                                        </td>
                                                        <td>
                                                            @if($lv->status == 'Draft')
                                                                <button type="button" class="btn btn-danger btn-sm remove-leave" data-id="{{ $lv->id }}">Remove</button>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                            <button type="button" id="addRow" class="btn btn-primary btn-sm">Add Row</button>
                                        </div>
                                    </div>

                                    <!-- Documents -->
                                   <!-- Documents -->
<div class="tab-pane fade" id="documents" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-bordered" id="documentsTable">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Reference No</th>
                    <th>Issue Date</th>
                    <th>Expired Date</th>
                    <th>Status</th>
                    <th>Attachments</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($documents as $index => $doc)
                <tr>
                    <td>
                        <input type="hidden" name="documents[{{ $index }}][id]" value="{{ $doc->id }}">
                        <select name="documents[{{ $index }}][type_id]" class="form-control" required>
                            <option value="">Select Type</option>
                            @foreach($dmsTypes as $type)
                                <option value="{{ $type->id }}" {{ $doc->type_id == $type->id ? 'selected' : '' }}>
                                    {{ $type->name }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <input type="text" name="documents[{{ $index }}][reference_no]" value="{{ $doc->reference_no }}" class="form-control">
                    </td>
                    <td>
                        <input type="date" name="documents[{{ $index }}][issue_date]" value="{{ $doc->issue_date }}" class="form-control">
                    </td>
                    <td>
                        <input type="date" name="documents[{{ $index }}][expired_date]" value="{{ $doc->expired_date }}" class="form-control">
                    </td>
                    <td>
                        <select name="documents[{{ $index }}][status]" class="form-control">
                            <option value="Active" {{ $doc->status == 'Active' ? 'selected' : '' }}>Active</option>
                            <option value="Inactive" {{ $doc->status == 'Inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </td>
                    <td>
                        @foreach($doc->attachments as $file)
                            <a href="{{ asset('storage/documentsattachment/' . $file->file_path) }}" target="_blank">{{ basename($file->file_path) }}</a><br>
                        @endforeach
                        <input type="file" name="documents[{{ $index }}][attachments][]" multiple class="form-control mt-2">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger btn-sm remove-doc-row">Remove</button>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <button type="button" id="addDocumentRow" class="btn btn-primary btn-sm mt-2">Add Row</button>
    </div>
</div>

                                    <!-- Pay Slip -->
                                    @if($payroll->confidential == 'No' || $isManagement)
                                    <div class="tab-pane fade" id="payslip" role="tabpanel">
                                        @include('payroll._payslips')
                                    </div>
                                    @endif

                                <!-- One Time Allowance -->
<div class="tab-pane fade" id="one_time_allowance" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-bordered mt-3" id="one_time_allowanceTable" style="table-layout: fixed; width: 100%;">
            <thead>
                <tr>
                    <th style="width: 190px;">Code</th>
                    <th style="width: 190px;">Effective Date</th>
                    <th style="width: 150px;">Amount</th>
                    <th>Narration</th>
                    <th style="width: 90px;">Status</th>
                    <th style="width: 90px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payrollOneTimeAllowance as $index => $onetime)
                <tr class="{{ $onetime->status != 'Draft' ? 'readonly-row' : '' }}">
                    <input type="hidden" name="onetime[{{ $index }}][id]" value="{{ $onetime->id }}">
                    <td>
                        <select name="onetime[{{ $index }}][allowance_id]" class="form-control"
                            title="{{ optional($allowance_allowance->firstWhere('id', $onetime->allowance_id))->name }}"
                            {{ $onetime->status != 'Draft' ? 'disabled' : '' }}>
                            @foreach($allowance_allowance as $lt)
                                <option value="{{ $lt->id }}" {{ $onetime->allowance_id == $lt->id ? 'selected' : '' }}>
                                    {{ $lt->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($onetime->status != 'Draft')
                            <input type="hidden" name="onetime[{{ $index }}][allowance_id]" value="{{ $onetime->allowance_id }}">
                        @endif
                    </td>
                    <td>
                        {{-- (2026-11-27) a locked row shows its date in the company format; a draft one keeps the date box --}}
                        @if($onetime->status != 'Draft')
                            <input type="hidden" name="onetime[{{ $index }}][date]" value="{{ $__d = ($v = $onetime->date) ? \Carbon\Carbon::parse($v)->format('Y-m-d') : '' }}">
                            <input type="text" class="form-control" value="{{ $__d ? sys_date($__d) : '' }}" readonly>
                        @else
                            <input type="date" name="onetime[{{ $index }}][date]" value="{{ ($v = $onetime->date) ? \Carbon\Carbon::parse($v)->format('Y-m-d') : '' }}" class="form-control">
                        @endif
                    </td>
                    <td>
                        <input type="number" name="onetime[{{ $index }}][amount]" value="{{ $amt($onetime->amount) }}" class="form-control amount-input" step="any"
                            {{ $onetime->status != 'Draft' ? 'readonly' : '' }}>
                    </td>
                    <td>
                        <input type="text" name="onetime[{{ $index }}][narration]" value="{{ $nd($onetime->narration) }}" class="form-control narration-input"
                            title="{{ $nd($onetime->narration) }}"
                            {{ $onetime->status != 'Draft' ? 'readonly' : '' }}>
                    </td>
                    <td>
                        <input type="hidden" name="onetime[{{ $index }}][status]" value="{{ $onetime->status}}" class="form-control">
                        <span class="badge {{ $onetime->status == 'Draft' ? 'badge-warning' : ($onetime->status == 'Posted' ? 'badge-success' : 'badge-info') }}">
                            {{ $onetime->status }}
                        </span>
                    </td>
                    <td>
                        @if($onetime->status == 'Draft')
                            <button type="button" class="btn btn-danger btn-sm remove-row" data-id="{{ $onetime->id }}">Remove</button>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm" disabled>Locked</button>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <button type="button" id="onetime_addRow" class="btn btn-primary btn-sm">Add Row</button>
    </div>
</div>
                                 <!-- Deduction -->
<div class="tab-pane fade" id="deduction" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-bordered mt-3" id="deductionTable" style="table-layout: fixed; width: 100%;">
            <thead>
                <tr>
                    <th style="width: 190px;">Code</th>
                    <th style="width: 190px;">Effective Date</th>
                    <th style="width: 150px;">Amount</th>
                    <th>Narration</th>
                    <th style="width: 90px;">Status</th>
                    <th style="width: 90px;">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payrollDeduction as $index => $dedu)
                <tr class="{{ $dedu->status != 'Draft' ? 'readonly-row' : '' }}">
                    <input type="hidden" name="deduction[{{ $index }}][id]" value="{{ $dedu->id }}">
                    <td>
                        <select name="deduction[{{ $index }}][allowance_id]" class="form-control"
                            title="{{ optional($allowance_deduction->firstWhere('id', $dedu->allowance_id))->name }}" 
                            {{ $dedu->status != 'Draft' ? 'disabled' : '' }}>
                            @foreach($allowance_deduction as $lt)
                                <option value="{{ $lt->id }}" {{ $dedu->allowance_id == $lt->id ? 'selected' : '' }}>
                                    {{ $lt->name }}
                                </option>
                            @endforeach
                        </select>
                        @if($dedu->status != 'Draft')
                            <input type="hidden" name="deduction[{{ $index }}][allowance_id]" value="{{ $dedu->allowance_id }}">
                        @endif
                    </td>
                    <td>
                        {{-- (2026-11-27) a locked row shows its date in the company format; a draft one keeps the date box --}}
                        @if($dedu->status != 'Draft')
                            <input type="hidden" name="deduction[{{ $index }}][date]" value="{{ $__d = ($v = optional($dedu->date)->format('Y-m-d')) ? \Carbon\Carbon::parse($v)->format('Y-m-d') : '' }}">
                            <input type="text" class="form-control" value="{{ $__d ? sys_date($__d) : '' }}" readonly>
                        @else
                            <input type="date" name="deduction[{{ $index }}][date]" value="{{ ($v = optional($dedu->date)->format('Y-m-d')) ? \Carbon\Carbon::parse($v)->format('Y-m-d') : '' }}" class="form-control">
                        @endif
                    </td>
                    <td>
                        <input type="number" name="deduction[{{ $index }}][amount]" value="{{ $amt($dedu->amount) }}" class="form-control amount-input" step="any"
                            {{ $dedu->status != 'Draft' ? 'readonly' : '' }}>
                    </td>
                    <td>
                        <input type="text" name="deduction[{{ $index }}][narration]" value="{{ $nd($dedu->narration) }}" class="form-control narration-input"
                            title="{{ $nd($dedu->narration) }}"
                            {{ $dedu->status != 'Draft' ? 'readonly' : '' }}>
                    </td>
                    <td>
                        <input type="hidden" name="deduction[{{ $index }}][status]" value="{{ $dedu->status}}" class="form-control">
                        <span class="badge {{ $dedu->status == 'Draft' ? 'badge-warning' : ($dedu->status == 'Posted' ? 'badge-success' : 'badge-info') }}">
                            {{ $dedu->status }}
                        </span>
                    </td>
                    <td>
                        @if($dedu->status == 'Draft')
                            <button type="button" class="btn btn-danger btn-sm remove-row" data-id="{{ $dedu->id }}">Remove</button>
                        @else
                            <button type="button" class="btn btn-secondary btn-sm" disabled>Locked</button>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <button type="button" id="deduction_addRow" class="btn btn-primary btn-sm">Add Row</button>
    </div>
</div>

                                    <!-- Shift -->
                                    <div class="tab-pane fade" id="shiftLink" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-bordered mt-3" id="shiftTable">
                                                <thead>
                                                    <tr>
                                                        <th>Shift</th>
                                                        <th>Action</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($embShiftLink as $index => $shiftRow)
                                                    <tr>
                                                        <td>
                                                            <select name="shift[{{ $index }}][shift_master_id]" class="form-control">
                                                                <option value="">Select Option</option>
                                                                @foreach($shiftMaster as $shift)
                                                                    <option value="{{ $shift->id }}" {{ $shiftRow->shift_master_id == $shift->id ? 'selected' : '' }}>
                                                                        {{ $shift->name }} (Time: {{ $shift->start_time }} to {{ $shift->end_time }})
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                                                        </td>
                                                    </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                            <button type="button" id="shift_addRow" class="btn btn-primary btn-sm">Add Row</button>
                                        </div>
                                    </div>

                                    <!-- status history -->
                                     <!-- Status History Tab -->
<div class="tab-pane fade" id="statushistory" role="tabpanel">
    <div class="table-responsive">
        <table class="table table-bordered table-striped mt-3">
            <thead class="bg-light">
                <tr>
                    <th>#</th>
                    <th>Effective Date</th>
                    <th>Status</th>
                    <!-- <th>Updated By</th>
                    <th>Updated At</th> -->
                </tr>
            </thead>
            <tbody>
                @forelse($statusHistory as $index => $history)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ \Carbon\Carbon::parse($history->effective_date)->format('d-m-Y') }}</td>
                    <td>
                        @if($history->status == 'Active')
                            <span class="badge badge-success">Active</span>
                        @else
                            <span class="badge badge-danger">InActive</span>
                        @endif
                    </td>
                    <!-- <td>
                        @if($history->user)
                            {{ $history->user->name }}
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </td>
                    <td>{{ $history->created_at ? $history->created_at->format('d-m-Y H:i:s') : 'N/A' }}</td> -->
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center text-muted">No status history found</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<!--  -->
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="submitbutton mt-4">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                Submit <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        $('#suplier_id').select2({
            placeholder: "Select a Supplier",
            allowClear: true
        });
    });
</script>

<script>
    let shiftrowIndex = 1;

    $('#shift_addRow').on('click', function() {
        let row = `
            <tr>
              
                <td>
                 <select name="shift[${shiftrowIndex}][shift_master_id]" class="form-control" style="width: 500px;">
                                                            <option value="">Select Option</option>
                                                            @foreach($shiftMaster as $shift)
                                                                <option value="{{ $shift->id }}">{{ $shift->name }} (Time:{{ $shift->start_time }} to {{ $shift->end_time }})</option>
                                                            @endforeach
                                                        </select>
                </td>
              
                <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
            </tr>
        `;
        $('#shiftTable tbody').append(row);
        shiftrowIndex++;
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
</script>
<script>
$(document).ready(function () {
    let allowanceIndex = {{ count($allowances) }};

    // Initial setup: Show/hide fields based on preselected values
    toggleCalculationType();
    toggleOTField();
    calculateTotalSalary();

    $('#calculation_type').change(function () {
        toggleCalculationType();
        calculateTotalSalary();
    });

    $('select[name="ot_applicable"]').change(function () {
        toggleOTField();
        calculateTotalSalary();
    });

    // Add new allowance row
    $('#add_allowance_row').click(function () {
        let newRow = `
            <tr>
                <td>
                    <select name="allowances[${allowanceIndex}][name]" class="form-control">
                        <option value="">Select Allowance</option>
                        @foreach ($allowance_masters as $allowance)
                            <option value="{{ $allowance->id }}">{{ $allowance->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" name="allowances[${allowanceIndex}][amount]" class="form-control allowance-amount" placeholder="Enter Amount" step="any">
                </td>
                <td>
                    <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                </td>
            </tr>`;
        $('#allowance_body').append(newRow);
        allowanceIndex++;
    });

    // Remove row
    $(document).on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotalSalary();
    });

    // Recalculate on change
    $(document).on('input', 'input[name="basic_amount"], input[name="hourly_rate"], .allowance-amount', function () {
        calculateTotalSalary();
    });

    function toggleCalculationType() {
        let type = $('#calculation_type').val();
        $('#basic_monthly_div, #hourly_rate_div').addClass('d-none');
        if (type === 'Monthly') {
            $('#basic_monthly_div').removeClass('d-none');
        } else if (type === 'Hourly') {
            $('#hourly_rate_div').removeClass('d-none');
        }
    }

    function toggleOTField() {
        if ($('select[name="ot_applicable"]').val() === 'Yes') {
            $('#ot_rate_div').removeClass('d-none');
            // OT applicable: the rate is mandatory and must be greater than 0
            $('input[name="ot_rate"]').prop('required', true).attr('min', '0.001');
        } else {
            $('#ot_rate_div').addClass('d-none');
            $('input[name="ot_rate"]').prop('required', false).removeAttr('min');
        }
    }

    function calculateTotalSalary() {
        let calculationType = $('#calculation_type').val();
        let base = 0;

        if (calculationType === 'Monthly') {
            base = parseFloat($('input[name="basic_amount"]').val()) || 0;
        } else if (calculationType === 'Hourly') {
            base = parseFloat($('input[name="hourly_rate"]').val()) || 0;
        }

        let allowanceTotal = 0;
        $('.allowance-amount').each(function () {
            allowanceTotal += parseFloat($(this).val()) || 0;
        });

        let otRate = 0;
        if ($('select[name="ot_applicable"]').val() === 'Yes') {
            otRate = parseFloat($('input[name="ot_rate"]').val()) || 0;
        }

        let total = base + allowanceTotal ;
        $('#total_salary').val(total.toFixed({{ $dec }}));
    }
});
</script>


<script>
$(document).ready(function () {
    // Function to calculate days between two dates (inclusive)
    function calculateDays(fromDate, toDate) {
        if (!fromDate || !toDate) return 0;
        
        const start = new Date(fromDate);
        const end = new Date(toDate);
        
        // Calculate difference in milliseconds
        const diffTime = end - start;
        
        // Convert to days and add 1 to include both start and end dates
        return Math.floor(diffTime / (1000 * 60 * 60 * 24)) + 1;
    }

    // Calculate days for all existing rows on page load
    $('#leaveTable tbody tr').each(function() {
        const row = $(this);
        const fromDate = row.find('.from-date').val();
        const toDate = row.find('.to-date').val();
        
        if (fromDate && toDate) {
            const days = calculateDays(fromDate, toDate);
            row.find('.no-of-days').val(days);
        }
    });

    // Handle date changes for both existing and new rows
    $('#leaveTable').on('change', '.from-date, .to-date', function() {
        const row = $(this).closest('tr');
        const fromDate = row.find('.from-date').val();
        const toDate = row.find('.to-date').val();
        
        if (fromDate && toDate) {
            const days = calculateDays(fromDate, toDate);
            row.find('.no-of-days').val(days);
        } else {
            row.find('.no-of-days').val('');
        }
    });

    // Add new row - make sure to use proper class names
    let rowCount = {{ count($leaves) }};
    $('#addRow').click(function() {
        const newRow = `
        <tr>
            <td><input type="text" name="leave[${rowCount}][invoice_no]" class="form-control" readonly ></td>
            <td><input type="date" name="leave[${rowCount}][date]" class="form-control"></td>
            <td>
                <select name="leave[${rowCount}][type_id]" class="form-control" style="width: 150px;">
                    <option value="">Select Type</option>
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" name="leave[${rowCount}][no_of_days]" class="form-control no-of-days" style="width: 85px;" readonly step="any"></td>
            <td><input type="date" name="leave[${rowCount}][from_date]" class="form-control from-date" required></td>
            <td><input type="date" name="leave[${rowCount}][to_date]" class="form-control to-date" required></td>
            <td>
            <input type="text" name="leave[${rowCount}][status]" class="form-control status" required readonly value="Draft">
        
            </td>
            <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
        </tr>`;
        
        $('#leaveTable tbody').append(newRow);
        rowCount++;
    });

    // Remove row
    $('#leaveTable').on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
});
</script>

<script>
  let docIndex = $('#documentsTable tbody tr').length;

$('#addDocumentRow').on('click', function () {
    let row = `
        <tr>
            <td>
                <select name="documents[${docIndex}][type_id]" class="form-control" required>
                    <option value="">Select Type</option>
                    @foreach($dmsTypes->where('type', 'Employee') as $doc)
                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="text" name="documents[${docIndex}][reference_no]" class="form-control"></td>
            <td><input type="date" name="documents[${docIndex}][issue_date]" class="form-control"></td>
            <td><input type="date" name="documents[${docIndex}][expired_date]" class="form-control"></td>
            <td>
                <select name="documents[${docIndex}][status]" class="form-control">
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </td>
            <td>
                <input type="file" name="documents[${docIndex}][attachments][]" data-index="${docIndex}" multiple class="d-none file-input">
                <button type="button" class="btn btn-sm btn-primary attach-btn">Attach</button>
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-danger remove-doc-row">Remove</button>
            </td>
        </tr>
    `;
    $('#documentsTable tbody').append(row);
    docIndex++;
});

    $(document).on('click', '.remove-doc-row', function () {
        $(this).closest('tr').remove();
        updateDocumentSerialNumbers();
    });

    function updateDocumentSerialNumbers() {
        $('#documentsTable tbody tr').each(function (index) {
            $(this).find('.doc-sn').text(index + 1);
        });
    }

    // Optional: File attach button
    $(document).on('click', '.attach-btn', function () {
        $(this).siblings('.file-input').click();
    });
</script>

<script>
    let oneTimerowIndex =  $('#one_time_allowanceTable tbody tr').length;

    $('#onetime_addRow').on('click', function() {
        
        let row = `
            <tr>
              
                <td>
                 <select name="onetime[${oneTimerowIndex}][allowance_id]" class="form-control" style="width: 130px;">
                                                            <option value="">Select Option</option>
                                                            @foreach($allowance_allowance as $lt)
                                                                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                                            @endforeach
                                                        </select>
                </td>
                <td><input type="date" name="onetime[${oneTimerowIndex}][date]" class="form-control" ></td>
                <td> <input type="number" name="onetime[${oneTimerowIndex}][amount]" class="form-control amount-input" placeholder="Enter Amount" step="any"></td>
                <td><input type="text" name="onetime[${oneTimerowIndex}][narration]" class="form-control narration-input" ></td>
                <td>
                <select name="onetime[${oneTimerowIndex}][status]" class="form-control" style="width: 100px;">
                                                            <option value="Draft">Draft</option>
                             
                                                        </select>
                </td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
            </tr>
        `;
        $('#one_time_allowanceTable tbody').append(row);
        oneTimerowIndex++;
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
</script>
<script>
     let deductionrowIndex = $('#deductionTable tbody tr').length;

    $('#deduction_addRow').on('click', function() {
      
        let row = `
            <tr>
              
                <td>
                 <select name="deduction[${deductionrowIndex}][allowance_id]" class="form-control" style="width: 130px;">
                                                            <option value="">Select Option</option>
                                                            @foreach($allowance_deduction as $lt)
                                                                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                                            @endforeach
                                                        </select>
                </td>
                <td><input type="date" name="deduction[${deductionrowIndex}][date]" class="form-control" ></td>
                 <td><input type="text" name="deduction[${deductionrowIndex}][amount]" class="form-control amount-input" ></td>
               <td><input type="text" name="deduction[${deductionrowIndex}][narration]" class="form-control narration-input"></td>
                <td>
                <select name="deduction[${deductionrowIndex}][status]" class="form-control" style="width: 100px;">
                                                            <option value="Draft">Draft</option>
                                                            <option value="Posted">Posted</option>
                                                        </select>
                </td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
            </tr>
        `;
        $('#deductionTable tbody').append(row);
        deductionrowIndex++;
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
    });
</script>
<script>
    document.getElementById('typeSelector').addEventListener('change', function () {
        const suplierDiv = document.getElementById('suplierDiv');
        if (this.value === 'Leased') {
            suplierDiv.style.display = 'block';
        } else {
            suplierDiv.style.display = 'none';
        }
    });

    // Optional: trigger on page load in case of edit form
    document.addEventListener('DOMContentLoaded', function () {
        const event = new Event('change');
        document.getElementById('typeSelector').dispatchEvent(event);
    });
</script>

<script>
// (2026-11-07) only saved leave rows are deleted on the server; every other "Remove" just drops its row
$(document).on('click', '.remove-leave', function () {
    let btn = $(this);
    let leaveId = btn.data('id');
    if (!leaveId) { btn.closest('tr').remove(); return; }

    if (!confirm("Are you sure you want to remove this leave?")) {
        return;
    }

    $.ajax({
        url: "{{ url('/payroll/leave') }}/" + leaveId + "/remove",
        type: "DELETE",
        data: {
            _token: "{{ csrf_token() }}"
        },
        success: function (response) {
            if (response.success) {
                btn.closest('tr').remove(); // remove row from UI
                alert(response.message);
            } else {
                alert(response.message);
            }
        },
        error: function (xhr) {
            alert("Error removing leave.");
        }
    });
});
</script>
<script>
    $(document).ready(function () {
        $('form').on('submit', function () {
            let submitBtn = $('#submitBtn');
            if (submitBtn.prop('disabled')) {
                return false; // prevent double submission
            }
            submitBtn.prop('disabled', true);
            submitBtn.html('Submitting... <i class="fas fa-spinner fa-spin"></i>');
        });
    });
</script>
<script>
    $(document).ready(function () {
        // Show/Hide WPS Entity based on selection
        $('#wps').on('change', function () {
            if ($(this).val() === 'Yes') {
                $('#wpsEntityDiv').show();
            } else {
                $('#wpsEntityDiv').hide();
                $('#wps_entity_id').val('');
            }
        });
    });
</script>
<script>
    const payrollPeriods = @json($payrollPeriods);

    function isDateBlocked(date) {
        return payrollPeriods.some(p =>
            date >= p.start && date <= p.end
        );
    }

    // Only validate dates that affect salary calculation
    $(document).on('change', 'input[type="date"]', function () {
        const selectedDate = $(this).val();
        if (!selectedDate) return;
        
        // Check if this field is in the documents tab
        const isDocumentDate = $(this).closest('#documents').length > 0;
        
        // Check if this is a leave or one-time allowance or deduction date
        const isLeaveDate = $(this).closest('#leavedetail').length > 0;
        const isOneTimeDate = $(this).closest('#one_time_allowance').length > 0;
        const isDeductionDate = $(this).closest('#deduction').length > 0;
        
        // Skip validation for document dates
        if (isDocumentDate) {
            return; // Documents can have any date, no salary calculation block
        }
        
        // Only block dates that affect salary (leave, allowance, deduction)
        if ((isLeaveDate || isOneTimeDate || isDeductionDate) && isDateBlocked(selectedDate)) {
            alert('Salary already calculated for this period. Cannot add or modify leave/allowance/deduction for this date range.');
            $(this).val('');
        }
    });
</script>
<!-- Add these CDNs -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />

<script>
$(document).ready(function() {
    // Store instances
    let officialPhoneInstance = null;
    let personalPhoneInstance = null;
    let emergencyPhoneInstance = null;
    
    // ========== OFFICIAL CONTACT ==========
    const officialInput = document.querySelector("#official_contact");
    if (officialInput) {
        officialPhoneInstance = window.intlTelInput(officialInput, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true,
            preferredCountries: ['ae', 'sa', 'us', 'gb', 'in'],
            initialCountry: 'ae',
        });
        
        // Set initial value for edit mode
        let existingOfficial = $('#full_official_contact').val();
        if (existingOfficial && officialPhoneInstance) {
            officialPhoneInstance.setNumber(existingOfficial);
        }
        
        // Update hidden field on change
        $('#official_contact').on('blur keyup change', function() {
            if (officialPhoneInstance && officialPhoneInstance.getNumber) {
                $('#full_official_contact').val(officialPhoneInstance.getNumber());
            }
        });
        
        officialInput.addEventListener("countrychange", function() {
            $('#full_official_contact').val(officialPhoneInstance.getNumber());
        });
    }
    
    // ========== PERSONAL CONTACT ==========
    const personalInput = document.querySelector("#personal_contact");
    if (personalInput) {
        personalPhoneInstance = window.intlTelInput(personalInput, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true,
            preferredCountries: ['ae', 'sa', 'us', 'gb', 'in'],
            initialCountry: 'ae',
        });
        
        // Set initial value for edit mode
        let existingPersonal = $('#full_personal_contact').val();
        if (existingPersonal && personalPhoneInstance) {
            personalPhoneInstance.setNumber(existingPersonal);
        }
        
        $('#personal_contact').on('blur keyup change', function() {
            if (personalPhoneInstance && personalPhoneInstance.getNumber) {
                $('#full_personal_contact').val(personalPhoneInstance.getNumber());
            }
        });
        
        personalInput.addEventListener("countrychange", function() {
            $('#full_personal_contact').val(personalPhoneInstance.getNumber());
        });
    }
    
    // ========== EMERGENCY CONTACT ==========
    const emergencyInput = document.querySelector("#emergency_contact");
    if (emergencyInput) {
        emergencyPhoneInstance = window.intlTelInput(emergencyInput, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true,
            preferredCountries: ['ae', 'sa', 'us', 'gb', 'in'],
            initialCountry: 'ae',
        });
        
        // Set initial value for edit mode
        let existingEmergency = $('#full_emergency_contact').val();
        if (existingEmergency && emergencyPhoneInstance) {
            emergencyPhoneInstance.setNumber(existingEmergency);
        }
        
        $('#emergency_contact').on('blur keyup change', function() {
            if (emergencyPhoneInstance && emergencyPhoneInstance.getNumber) {
                $('#full_emergency_contact').val(emergencyPhoneInstance.getNumber());
            }
        });
        
        emergencyInput.addEventListener("countrychange", function() {
            $('#full_emergency_contact').val(emergencyPhoneInstance.getNumber());
        });
    }
    
    // Update hidden fields before form submission
    $('form').on('submit', function(e) {
        if (officialPhoneInstance && officialPhoneInstance.getNumber) {
            $('#full_official_contact').val(officialPhoneInstance.getNumber());
        }
        if (personalPhoneInstance && personalPhoneInstance.getNumber) {
            $('#full_personal_contact').val(personalPhoneInstance.getNumber());
        }
        if (emergencyPhoneInstance && emergencyPhoneInstance.getNumber) {
            $('#full_emergency_contact').val(emergencyPhoneInstance.getNumber());
        }
    });
});
</script>
<style>
    .select2-container {
        width: 100% !important;
    }

    .select2-container .select2-selection--single {
        height: 38px;
        line-height: 38px;
    }

    /* Fix label alignment */
    .col-md-4 {
        margin-bottom: 16px;
    }

    label {
        font-weight: 500;
        margin-bottom: 4px;
        display: block;
    }

    .form-control {
        height: 38px;
    }
</style>
<style>
    /* Existing styles ... */
    
    .readonly-row {
        background-color: #f8f9fa;
        opacity: 0.9;
    }
    
    .readonly-row input:read-only,
    .readonly-row input[readonly],
    .readonly-row select:disabled {
        background-color: #e9ecef;
        cursor: not-allowed;
    }
    
    .readonly-row .badge-success {
        background-color: #28a745;
    }
    
    .readonly-row .badge-warning {
        background-color: #ffc107;
    }
    
    .readonly-row .badge-info {
        background-color: #17a2b8;
    }

    /* Narration: truncate with ellipsis, full text available via native
       title-attribute tooltip on hover - works whether the field is
       editable or readonly. */
    .narration-input {
        text-align: left !important;   /* (2026-11-27) read left to right like the other text fields */
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
    }

    /* Code <select>: same truncate-with-tooltip treatment - allowance names
       can be longer than the column, and title= gives the full name on hover. */
    #deductionTable select.form-control,
    #one_time_allowanceTable select.form-control {
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
    }

    /* Date/amount inputs just need to fit their fixed column cleanly. */
    #deductionTable input[type="date"],
    #one_time_allowanceTable input[type="date"] {
        width: 100%;
        min-width: 0;
        padding-left: .5rem;
        padding-right: .5rem;
    }
</style>
@endsection

