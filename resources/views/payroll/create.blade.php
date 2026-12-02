@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--single {
        height: 38px;
        line-height: 38px;
    }
</style> 
<style>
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
      <div class="mz-hero"><div><h1>New Payroll</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                <div class="col-md-12 d-flex justify-content-end heading">
                    @include('partials.back-link', ['url' => route('payroll.index')])
                </div>
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

                    <h4 class="card-title">Payroll Create</h4>

                    <form action="{{ url('payroll-store') }}" method="post" enctype="multipart/form-data">
                        @csrf
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                             <div class="col-md-4"><label>Employee Code:</label><input type="text" name="code" class="form-control"></div>
                            <div class="col-md-4"><label>Name:</label><input type="text" name="name" class="form-control"></div>
                            <!-- <div class="col-md-4"><label>Status:</label>
                                <select name="status" class="form-control">
                                    <option>Active</option><option>Terminated</option><option>Probation</option>
                                    <option>Permanent</option><option>Resigned</option>
                                </select>
                            </div> -->
                            <div class="col-md-4"><label>Attach Photo:</label><input type="file" name="photo" class="form-control"></div>

                            <div class="col-md-4"><label>DOB:</label><input type="date" name="dob" class="form-control"></div>
                            <div class="col-md-4"><label>Date of Joining:</label><input type="date" name="contract_start_date" class="form-control"></div>
                            <div class="col-md-4"><label>Last Working Day:</label><input type="date" name="contract_end_date" class="form-control"></div>

                            <div class="col-md-4"><label>Type:</label>
                                <select name="type" class="form-control" id="typeSelector">
                                <option value="Employee">Employee</option>
                                 <option value="Leased">Leased</option>
                                </select>
                            </div>
                            <div class="col-md-4" id="suplierDiv" style="display: none;">
                            <label>Supplier:</label>
                            <select name="suplier_id" class="form-control select2" id="suplier_id">
                               <option value="0">Select</option>
                              @foreach ($suplier as $supli)
                             <option value="{{ $supli->id }}">{{ $supli->name }}</option>
                             @endforeach
                             </select>
                                </div>

                            <div class="col-md-4"><label>Blood Group:</label><input type="text" name="blood_group" class="form-control"></div>
                            <div class="col-md-4"><label>Marital Status:</label>
                                <select name="marital_status" class="form-control">
                                    <option>Single</option><option>Married</option><option>Widowed</option><option>Divorced</option>
                                </select>
                            </div>
                           <div class="col-md-4">
    <label>Official Contact No:</label>
    <input type="tel" class="form-control phone-input-with-country" name="contact_no" id="official_contact" placeholder="Official Contact No" />
    <input type="hidden" name="contact_no" id="full_official_contact" />
</div>

<div class="col-md-4">
    <label>Personal Contact No:</label>
    <input type="tel" class="form-control phone-input-with-country" name="personal_contact_no" id="personal_contact" placeholder="Personal Contact No" />
    <input type="hidden" name="personal_contact_no" id="full_personal_contact" />
</div>
                            <div class="col-md-4"><label>Official Email:</label><input type="email" name="email" class="form-control"></div>
                            <div class="col-md-4"><label>Personal Email:</label><input type="email" name="personal_email" class="form-control"></div>
                            <div class="col-md-4"><label>Address:</label><input type="text" name="address" class="form-control"></div>

                            <div class="col-md-4"><label>Nationality:</label><input type="text" name="nationality" class="form-control"></div>
                            <div class="col-md-4"><label>Department:</label>     
                            <select name="department_id" class="form-control" id="department">
                              
                              @foreach ($department as $depar)
                               <option value="{{ $depar->id }}">
                             {{ $depar->name }} </option>
                             @endforeach
                             </select></div>
                            <div class="col-md-4"><label>Designation:</label>
                         <select name="designation_id" class="form-control" id="designation">
                             
                              @foreach ($designation as $desig)
                               <option value="{{ $desig->id }}" >
                             {{ $desig->name }} </option>
                             @endforeach
                             </select> </div>

                              <div class="col-md-4"><label>Confidential:</label>
                              <select name="confidential" class="form-control">
                              <option value="No">No</option>
                              <option value="Yes">Yes</option>
                           </select>
                             </div>
                            <div class="col-md-4"><label>Bio Metric Applicable:</label>     
                             <select name="biometric_applicable" class="form-control" id="biometric_applicable">
                                                   <option value="No">No</option>
                                                    <option value="Yes">Yes</option>
                                                   
                                                </select></div>
                            <div class="col-md-4"><label>Bank Account No:</label><input type="text" name="bank_account_no" class="form-control"></div>
                                                 <div class="col-md-4"><label>WPS Applicable:</label>     
                             <select name="wps" class="form-control" id="wps">
                                                   <option value="No">No</option>
                                                    <option value="Yes">Yes</option>
                                                   
                                                </select></div>
                                                 <div class="col-md-4" id="wpsEntityDiv" style="display: none;">
    <label>WPS Entity:</label>
    <select name="wps_entity_id" id="wps_entity_id" class="form-control select2">
        <option value="">Select WPS Entity</option>
        @foreach ($wps_entities as $entity)
            <option value="{{ $entity->id }}">{{ $entity->name }}</option>
        @endforeach
    </select>
</div>

<div class="col-md-4" id="PaymentSource" style="">
    <label class="required">Payment Source:</label>
    <select name="payment_source" id="payment_source" class="form-control select2" required>
        <option value="">Select </option>
        @foreach ($paymentSource as $payment)
            <option value="{{ $payment->id }}">{{ $payment->bank_name }}</option>
        @endforeach
    </select>
</div>
                           <div class="col-md-4"><label>ID Number:</label><input type="text" name="id_number" class="form-control"></div>
                       

                           <div class="col-md-4">
                             <label>User:</label>
                            <select name="salesman_id" class="form-control select2" id="salesman_id">
                               <option value="0">Select</option>
                              @foreach ($users as $user)
                             <option value="{{ $user->id }}">{{ $user->name }}</option>
                             @endforeach
                             </select>
                        </div>
<div class="col-md-4"><label>Personal Home Address:</label> <textarea name="personal_home_address" class="form-control" rows="1" style="resize: both; overflow:hidden;"></textarea></div>
<div class="col-md-4">
    <label>Emergency Contact No:</label>
    <input type="tel" class="form-control phone-input-with-country" name="emergency_contact_no" id="emergency_contact" placeholder="Emergency Contact No" />
    <input type="hidden" name="emergency_contact_no" id="full_emergency_contact" />
</div>
 <div class="col-md-12"><label>Medical Conditions If any:</label><input type="text" name="medical_conditions" class="form-control"></div>

                        </div>
                        
                        <!-- Tabs -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-bs-toggle="tab" href="#salarydetail" role="tab">Salary Details</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#leavedetail" role="tab">Leave Details</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#documents" role="tab">Documents</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#payslip" role="tab">Pay Slip</a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#one_time_allowance" role="tab">One Time Allowance</a>
                                    </li>

                                    <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#deduction" role="tab">Deduction</a>
                                    </li>

                                     <li class="nav-item">
                                        <a class="nav-link" data-bs-toggle="tab" href="#shiftLink" role="tab">Shift</a>
                                    </li>


                                </ul>

                                <div class="tab-content pt-3">
                                    <!-- Salary Details -->
                                    <div class="tab-pane fade show active" id="salarydetail" role="tabpanel">
                                       <div class="row">
    <div class="col-md-4">
        <label>Calculation Type</label>
        <select name="calculation_type" class="form-control" id="calculation_type">
            <option value="Monthly">Monthly</option>
        </select>

        {{-- 🔹 Basic Component (NEW – before Basic amount) --}}
        <div class="mt-2" id="basic_component_div">
            <label class="required">Basic Component</label>
            <select name="basic_component_id" class="form-control" required>
                <option value="">Select</option>
                @foreach($allowance_basic as $basic)
                    <option value="{{ $basic->id }}">{{ $basic->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- 🔹 Basic Amount --}}
        <div class="mt-2" id="basic_monthly_div">
            <label>Basic</label>
            <input type="number"
                   name="basic_amount"
                   class="form-control"
                   placeholder="Enter Basic Salary">
        </div>

        {{-- 🔹 Hourly Rate --}}
        <div class="mt-2 d-none" id="hourly_rate_div">
            <label>Hourly Rate</label>
            <input type="number"
                   name="hourly_rate"
                   class="form-control"
                   placeholder="Enter Hourly Rate">
        </div>
    </div>

    <div class="col-md-4">
        <label>Overtime Applicable</label>
        <select name="ot_applicable" class="form-control" id="ot_applicable">
            <option value="No">No</option>
            <option value="Yes">Yes</option>
        </select>

        <div class="mt-2 d-none" id="ot_rate_div">
            <label>OT Rate / Hour</label>
            <input type="number"
                   name="ot_rate"
                   class="form-control"
                   step="any"
                   placeholder="Enter OT Rate">
        </div>
    </div>

    <div class="col-md-4">
        <label>No of Hour</label>
        <input type="number"
               name="no_of_hours"
               class="form-control"
               placeholder="Enter No of Hour">
    </div>
</div>


                                        <!-- Allowance -->
                                        <div class="row mt-4">
                                            <div class="col-md-12">
                                                <label><strong>Allowances</strong></label>
                                                <table class="table table-bordered" id="allowance_table">
                                                    <thead>
                                                        <tr>
                                                            <th>Allowance</th>
                                                            <th>Amount</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="allowance_body">
                                                        <tr>
                                                            <td>
                                                                <select name="allowances[0][name]" class="form-control">
                                                                    <option value="">Select Allowance</option>
                                                                    @foreach ($allowance_masters as $allowance)
                                                                        <option value="{{ $allowance->id }}">{{ $allowance->name }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </td>
                                                            <td>
                                                            <input type="number" name="allowances[0][amount]" class="form-control allowance-amount" placeholder="Enter Amount">
                                                            </td>
                                                            <td>
                                                                <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                                                            </td>
                                                        </tr>
                                                        
                                                    </tbody>
                                                </table>
                                                <button type="button" class="btn btn-sm btn-primary" id="add_allowance_row">Add Row</button>
                                            </div>
                                        </div>
                                        <div class="row mt-4">
    <div class="col-md-4">
        <label><strong>Total </strong></label>
        <input type="text" id="total_salary" name="total"  class="form-control" readonly>
    </div>
</div>
                                    </div>

                                    <!-- Leave Details -->
                                    <div class="tab-pane fade" id="leavedetail" role="tabpanel">
                                        <table class="table table-bordered mt-3 table-responsive" id="leaveTable">
                                            <thead>
                                                <tr>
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
                                                <tr>
                                                    <td><input type="date" name="leave[0][date]" class="form-control"></td>
                                                    <td>
                                                        <select name="leave[0][type_id]" class="form-control" style="width: 130px;">
                                                            <option value="">Select Type</option>
                                                            @foreach($leaveTypes as $lt)
                                                                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                   <td><input type="number" name="leave[0][no_of_days]" class="form-control no-of-days" readonly  style="width: 100px;"></td>
 <td><input type="date" name="leave[0][from_date]" class="form-control from-date" ></td>
 <td><input type="date" name="leave[0][to_date]" class="form-control to-date" ></td>
                                                    <td>
                                                        <select name="leave[0][status]" class="form-control" style="width: 100px;">
                                                            <option value="Draft">Draft</option>
                                                            <option value="Approved">Approved</option>
                                                            <option value="Posted">Posted</option>
                                                        </select>
                                                    </td>
                                                    <td> <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button> </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <button type="button" id="addRow" class="btn btn-primary btn-sm">Add Row</button>
                                    </div>

                                    <!-- Documents -->
                                    <div class="tab-pane fade" id="documents" role="tabpanel">
                                    <div class="table-responsive">
                                        <table class="table table-bordered " id="documentsTable">
                                            <thead>
                                                <tr>
                                                   
                                                    <th>Type</th>
                                                    <th>Reference No</th>
                                                    <th>Issue Date</th>
                                                    <th>Expired Date</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                   
                                                    <td>
                                                        <select name="documents[0][type_id]" class="form-control" style="width: 220px;">
                                                            <option value="">Select Type</option>
                                                            @foreach($dmsTypes->where('type', 'Employee') as $doc)
                                                                <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="text" name="documents[0][reference_no]" class="form-control" style="width: 230px;"></td>
                                                    <td><input type="date" name="documents[0][issue_date]" class="form-control"></td>
                                                    <td><input type="date" name="documents[0][expired_date]" class="form-control"></td>
                                                    <td>
                                                        <select name="documents[0][status]" class="form-control" style="width: 100px;">
                                                            <option value="Active">Active</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                    <input type="file" name="documents[0][attachments][]" multiple class="d-none file-input" data-index="0">
                                                    <button type="button" class="btn btn-primary btn-sm attach-btn">Attach</button>
                                                        <button type="button" class="btn btn-danger btn-sm remove-doc-row">Remove</button>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <button type="button" id="addDocumentRow" class="btn btn-primary btn-sm mt-2">Add Row</button>
                                    </div>
                                    </div>

                                    <!-- Pay Slip -->
                                    <div class="tab-pane fade" id="payslip" role="tabpanel">
                                        <p>Pay slip section (optional content)</p>
                                    </div>

                                             <!-- One Time Allowance -->
                                   <div class="tab-pane fade" id="one_time_allowance" role="tabpanel">
                                        <table class="table table-bordered mt-3 table-responsive" id="one_time_allowanceTable" style="table-layout: fixed; width: 100%;">
                                            <thead>
                                                <tr>
                                                    <th style="width: 200px;">Code</th>
                                                    <th style="width: 160px;">Effective Date</th>
                                                   <th style="width: 110px;">Amount</th>
                                                    <th>Narration</th>
                                                    <th style="width: 90px;">Status</th>
                                                    <th style="width: 90px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                   
                                                    <td>
                                                        <select name="onetime[0][allowance_id]" class="form-control">
                                                            <option value="">Select Option</option>
                                                            @foreach($allowance_allowance as $lt)
                                                                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="date" name="onetime[0][date]" class="form-control" ></td>
                                              
                                                    <td><input type="number" name="onetime[0][amount]" class="form-control amount-input" placeholder="Enter Amount"></td>
                                                    <td><input type="text" name="onetime[0][narration]" class="form-control narration-input" ></td>
                                                   
                                                     <td><select name="onetime[0][status]" class="form-control" style="width: 100px;">
                                                            <option value="Draft">Draft</option>
                                                            <option value="Posted">Posted</option>
                                                        </select></td>
                                                         <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
                                               
                                                </tr>
                                            </tbody>
                                        </table>
                                        <button type="button" id="onetime_addRow" class="btn btn-primary btn-sm">Add Row</button>
                                    </div>

                                    
                                             <!-- Deduction -->
                                   <div class="tab-pane fade" id="deduction" role="tabpanel">
                                        <table class="table table-bordered mt-3 table-responsive" id="deductionTable" style="table-layout: fixed; width: 100%;">
                                            <thead>
                                                <tr>
                                                    <th style="width: 200px;">Code</th>
                                                    <th style="width: 160px;">Effective Date</th>
                                                    <th style="width: 110px;">Amount</th>
                                                    <th>Narration</th>
                                                    <th style="width: 90px;">Status</th>
                                                   
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                   
                                                    <td>
                                                        <select name="deduction[0][allowance_id]" class="form-control">
                                                            <option value="">Select Option</option>
                                                            @foreach($allowance_deduction as $lt)
                                                                <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="date" name="deduction[0][date]" class="form-control" ></td>
                                                     <td><input type="number" name="deduction[0][amount]" class="form-control amount-input" ></td>
                                                     <td><input type="text" name="deduction[0][narration]" class="form-control narration-input" ></td>
                                                    <td><select name="deduction[0][status]" class="form-control" style="width: 100px;">
                                                            <option value="Draft">Draft</option>
                                                            <option value="Posted">Posted</option>
                                                        </select></td>
                                                    <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <button type="button" id="deduction_addRow" class="btn btn-primary btn-sm">Add Row</button>
                                    </div>
             <!-- shift Link -->
                                   <div class="tab-pane fade" id="shiftLink" role="tabpanel">
                                        <table class="table table-bordered mt-3 table-responsive" id="shiftTable">
                                            <thead>
                                                <tr>
                                                    <th>Shift</th>
                                                  
                                                   <th></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                   
                                                    <td>
                                                        <select name="shift[0][shift_master_id]" class="form-control" style="width: 500px;">
                                                            <option value="">Select Option</option>
                                                            @foreach($shiftMaster as $shift)
                                                                <option value="{{ $shift->id }}">{{ $shift->name }}  (Time:{{ $shift->start_time }} to {{ $shift->end_time }}) </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                   
                                                    <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <button type="button" id="shift_addRow" class="btn btn-primary btn-sm">Add Row</button>
                                    </div>
                                    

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
$(document).ready(function () {
    // Show/hide salary fields based on calculation type
    $('#calculation_type').change(function () {
        let type = $(this).val();
        $('#basic_monthly_div, #hourly_rate_div').addClass('d-none');
        if (type === 'Monthly') {
            $('#basic_monthly_div').removeClass('d-none');
        } else if (type === 'Hourly') {
            $('#hourly_rate_div').removeClass('d-none');
        }
        calculateTotalSalary();
    });

    // Show/hide OT Rate
    $('#ot_applicable').change(function () {
        if ($(this).val() === 'Yes') {
            $('#ot_rate_div').removeClass('d-none');
            // OT applicable: the rate is mandatory and must be greater than 0
            $('input[name="ot_rate"]').prop('required', true).attr('min', '0.001');
        } else {
            $('#ot_rate_div').addClass('d-none');
            $('input[name="ot_rate"]').prop('required', false).removeAttr('min').val('');
        }
    });

    // Add allowance row
    let allowanceIndex = 1;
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
                    <input type="number" name="allowances[${allowanceIndex}][amount]" class="form-control allowance-amount" placeholder="Enter Amount">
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

    // Recalculate on input change
    $(document).on('input', 'input[name="basic_amount"], input[name="hourly_rate"], input[name="ot_rate"], .allowance-amount', function () {
    calculateTotalSalary();
});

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
            let val = parseFloat($(this).val()) || 0;
            allowanceTotal += val;
        });

        let otRate = parseFloat($('input[name="ot_rate"]').val()) || 0;

           let total = base + allowanceTotal;

    $('#total_salary').val(total.toFixed({{ (int) ($currencyDecimals ?? 2) }}));
    }
});
</script>

<script>
$(document).ready(function () {
    // Recalculate No. of Days
    function calculateDays(row) {
        let fromDate = row.find('.from-date').val();
        let toDate = row.find('.to-date').val();

        if (fromDate && toDate) {
            let start = new Date(fromDate);
            let end = new Date(toDate);

            if (end >= start) {
                let diffTime = end - start;
                let diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24)) + 1; // inclusive
                row.find('.no-of-days').val(diffDays);
            } else {
                row.find('.no-of-days').val('');
            }
        }
    }

    // Trigger on change
    $('#leaveTable').on('change', '.from-date, .to-date', function () {
        let row = $(this).closest('tr');
        calculateDays(row);
    });

    // Add Row Function
    let rowCount = 1;
    $('#addRow').click(function () {
        let newRow = `
        <tr>
            <td><input type="date" name="leave[${rowCount}][date]" class="form-control"></td>
            <td>
                <select name="leave[${rowCount}][type_id]" class="form-control" style="width: 130px;">
                    <option value="">Select Type</option>
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}">{{ $lt->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="number" name="leave[${rowCount}][no_of_days]" class="form-control no-of-days" readonly></td>
            <td><input type="date" name="leave[${rowCount}][from_date]" class="form-control from-date" ></td>
            <td><input type="date" name="leave[${rowCount}][to_date]" class="form-control to-date" ></td>
            <td>
                <select name="leave[${rowCount}][status]" class="form-control" style="width: 100px;">
                    <option value="Draft">Draft</option>
                    <option value="Approved">Approved</option>
                    <option value="Posted">Posted</option>
                </select>
            </td>
            <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
        </tr>`;
        $('#leaveTable tbody').append(newRow);
        rowCount++;
    });

    // Remove Row
    $('#leaveTable').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
    });
});
</script>

<script>
       let docIndex = 1;

// Add new document row
$('#addDocumentRow').on('click', function () {
    let newRow = `
        <tr>
            <td>
                <select name="documents[${docIndex}][type_id]" class="form-control">
                    <option value="">Select Type</option>
                    @foreach($dmsTypes->where('type', 'Employee') as $doc)
                        <option value="{{ $doc->id }}">{{ $doc->name }}</option>
                    @endforeach
                </select>
            </td>
            <td><input type="text" name="documents[${docIndex}][reference_no]" class="form-control" style="width: 230px;"></td>
            <td><input type="date" name="documents[${docIndex}][issue_date]" class="form-control"></td>
            <td><input type="date" name="documents[${docIndex}][expired_date]" class="form-control"></td>
            <td>
                <select name="documents[${docIndex}][status]" class="form-control" style="width: 100px;">
                    <option value="Active">Active</option>
                </select>
            </td>
            <td>
              <input type="file" name="documents[${docIndex}][attachments][]" data-index="${docIndex}" multiple class="d-none file-input">
                <button type="button" class="btn btn-primary btn-sm attach-btn">Attach</button>
                <button type="button" class="btn btn-danger btn-sm remove-doc-row">Remove</button>
            </td>
        </tr>`;
    $('#documentsTable').append(newRow);
    docIndex++;
});

// Attach file trigger
$(document).on('click', '.attach-btn', function () {
    $(this).siblings('.file-input').click();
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
  
</script>

<script>
    let oneTimerowIndex = 1;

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
                
                <td><input type="number" name="onetime[${oneTimerowIndex}][amount]" class="form-control amount-input" placeholder="Enter Amount"></td>
                <td><input type="text" name="onetime[${oneTimerowIndex}][narration]" class="form-control narration-input" ></td>
                
                <td>
                <select name="onetime[${oneTimerowIndex}][status]" class="form-control" style="width: 100px;">
                                                            <option value="Draft">Draft</option>
                                                            <option value="Posted">Posted</option>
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
    let deductionrowIndex = 1;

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
                  <td><input type="number" name="deduction[${deductionrowIndex}][amount]" class="form-control amount-input" ></td>

                <td><input type="text" name="deduction[${deductionrowIndex}][narration]" class="form-control narration-input" ></td>
                <td><select name="deduction[${deductionrowIndex}][status]" class="form-control" style="width: 100px;">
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
        // Show/hide Supplier based on Type
        $('#typeSelector').on('change', function () {
            if ($(this).val() === 'Leased') {
                $('#suplierDiv').show();
            } else {
                $('#suplierDiv').hide();
            }
        });

        // Show/hide WPS Entity when applicable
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
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />

<script>
$(document).ready(function() {
    // Initialize Official Contact
    const officialInput = document.querySelector("#official_contact");
    let officialPhoneInstance = null;
    if (officialInput) {
        officialPhoneInstance = window.intlTelInput(officialInput, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true,
            preferredCountries: ['ae', 'sa', 'us', 'gb', 'in'],
            initialCountry: 'ae',
        });
        
        $('#official_contact').on('blur keyup change', function() {
            if (officialPhoneInstance && officialPhoneInstance.getNumber) {
                $('#full_official_contact').val(officialPhoneInstance.getNumber());
            }
        });
        
        officialInput.addEventListener("countrychange", function() {
            $('#full_official_contact').val(officialPhoneInstance.getNumber());
        });
    }
    
    // Initialize Personal Contact
    const personalInput = document.querySelector("#personal_contact");
    let personalPhoneInstance = null;
    if (personalInput) {
        personalPhoneInstance = window.intlTelInput(personalInput, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true,
            preferredCountries: ['ae', 'sa', 'us', 'gb', 'in'],
            initialCountry: 'ae',
        });
        
        $('#personal_contact').on('blur keyup change', function() {
            if (personalPhoneInstance && personalPhoneInstance.getNumber) {
                $('#full_personal_contact').val(personalPhoneInstance.getNumber());
            }
        });
        
        personalInput.addEventListener("countrychange", function() {
            $('#full_personal_contact').val(personalPhoneInstance.getNumber());
        });
    }
    
    // Initialize Emergency Contact
    const emergencyInput = document.querySelector("#emergency_contact");
    let emergencyPhoneInstance = null;
    if (emergencyInput) {
        emergencyPhoneInstance = window.intlTelInput(emergencyInput, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            separateDialCode: true,
            preferredCountries: ['ae', 'sa', 'us', 'gb', 'in'],
            initialCountry: 'ae',
        });
        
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

    /* Narration: truncate with ellipsis, full text available via native
       title-attribute tooltip on hover. */
    .narration-input {
        text-align: left !important;   /* (2026-11-27) read left to right like the other text fields */
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
    }

    /* Code <select>: same truncate-with-tooltip treatment. */
    #deductionTable select.form-control,
    #one_time_allowanceTable select.form-control {
        text-overflow: ellipsis;
        overflow: hidden;
        white-space: nowrap;
    }
</style>
@endsection
