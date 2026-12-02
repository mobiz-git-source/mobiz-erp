@extends('layouts.layout')
@section('content')
@include('partials.mz-style')

<style>
    .form-control {
        font-size: 14px;
    }
    .tab-content {
        border: 1px solid #dee2e6;
        border-top: none;
        padding: 15px;
    }
    .nav-tabs .nav-link.active {
        background-color: #fff;
        border-bottom-color: #fff;
    }
    .table-total-row {
        font-weight: bold;
        background-color: #f8f9fa;
    }
    .status-badge {
        padding: 5px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: bold;
    }
    .status-pending { background-color: #fff3cd; color: #856404; }
    /* No spinner arrows on any number field */
    #loanForm input[type=number]::-webkit-outer-spin-button,
    #loanForm input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    #loanForm input[type=number] {
        -moz-appearance: textfield;
        appearance: textfield;
    }
    .status-adjusted { background-color: #d1edff; color: #0c5460; }
    /* (2026-11-07) modern form look, shared by create / edit */
    .lf-body { padding:16px 18px; }
    .lf-body label { font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin-bottom:4px; }
    .lf-body .form-control { border-radius:9px; border:1px solid #e3e7ef; font-size:.86rem; min-height:36px; }
    .lf-body .form-control:focus { border-color:#4f46e5; box-shadow:var(--mz-focus-ring); }
    .lf-body .form-control[readonly], .lf-body .form-control:disabled { background:#f6f7fb; }
    .lf-body .input-group-text { border-radius:0 9px 9px 0; border-color:#e3e7ef; background:#f6f7fb; font-size:.8rem; }
    .lf-body .nav-tabs { border-bottom:1px solid #e8eaf0; }
    .lf-body .nav-tabs .nav-link { font-weight:600; font-size:.84rem; color:#6b7280; border:0; border-bottom:2px solid transparent; }
    .lf-body .nav-tabs .nav-link.active { color:#4f46e5; border-bottom-color:#4f46e5; background:transparent; }
    .lf-body .tab-content { border:1px solid #e8eaf0; border-top:none; border-radius:0 0 12px 12px; }
    .lf-body .table { font-size:.82rem; }
    .lf-body .table th { font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; background:#f6f7fb; font-weight:700; }
    .lf-body .table td { vertical-align:middle; }
    .lf-body .btn { border-radius:9px; font-weight:600; }
    .lf-body button[type=submit] { background:#4f46e5; border-color:#4f46e5; padding:8px 22px; }
    /* (2026-11-10) select2 boxes the same height and alignment as the other inputs (the layout's select2 theme pushed the text down) */
    .lf-body .select2-container { width:100% !important; }
    .lf-body .select2-container .select2-selection--single { height:46px !important; border:1px solid #e3e7ef !important; border-radius:9px !important;
        padding:0 !important; display:flex !important; align-items:center; background:#fff; }
    .lf-body .select2-container .select2-selection--single .select2-selection__rendered { line-height:44px !important; padding:0 30px 0 22px !important;
        margin:0 !important; font-size:.86rem; color:#111827; width:100%; }
    .lf-body .select2-container .select2-selection--single .select2-selection__placeholder { color:#9aa3b2 !important; line-height:44px !important; }
    .lf-body .select2-container .select2-selection--single .select2-selection__arrow { height:44px !important; top:0 !important; right:8px !important; }
    .lf-body .select2-container--focus .select2-selection--single, .lf-body .select2-container--open .select2-selection--single { border-color:#4f46e5 !important; }
</style>

<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz">
            <div class="mz-hero">
                <div><h1>Edit loan · {{ $loan->invoice_no }}</h1><p>Draft loan · the schedule must add up to the principal before saving</p></div>
                <div class="mz-right">@include('partials.back-link', ['url' => route('loan.index')])</div>
            </div>
            @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
            @if($errors->any())
                <div class="mz-alert err"><b>Please check:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            <div class="mz-card">
                <div class="lf-body">

                    <form id="loanForm" action="{{ route('loan.update', $loan->id) }}" method="POST">
                        @csrf
                        @method('PUT')
    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label>Loan ID</label>
                                <input type="text" name="invoice_no" class="form-control" required value="{{ $loan->invoice_no }}" readonly>
                            </div>
                            
                            <!-- NEW DATE FIELD -->
                            <div class="col-md-3 mb-3">
                                <label>Date</label>
                                <input type="date" name="date" id="date" class="form-control" value="{{ $loan->date }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Loan Type</label>
                                <select name="loan_type" id="loan_type" class="form-control" required>
                                    <option value="">Select Type</option>
                                    <option value="Personal" {{ $loan->loan_type == 'Personal' ? 'selected' : '' }}>Personal</option>
                                    <option value="Business" {{ $loan->loan_type == 'Business' ? 'selected' : '' }}>Business</option>
                                </select>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Borrower / Lender</label>
                                <select name="borrower_lender" id="borrower_lender" class="form-control select2" required>
                                    <option value="">Select</option>
                                    @if($loan->loan_type == 'Personal')
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->id }}" {{ $loan->borrower_lender == $emp->id ? 'selected' : '' }}>
                                                {{ $emp->name }}
                                            </option>
                                        @endforeach
                                    @elseif($loan->loan_type == 'Business')
                                        @foreach($banks as $bank)
                                            <option value="{{ $bank->id }}" {{ $loan->borrower_lender == $bank->id ? 'selected' : '' }}>
                                                {{ $bank->bank_name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            
                            <div class="col-md-3 mb-3" id="interest_expense_gl_wrap">
                                <label>Interest Expense GL</label>
                                <select name="interest_expense_gl_id" id="interest_expense_gl_id" class="form-control">
                                    <option value="">Select Interest Expense Account</option>
                                    @foreach($interestExpenseAccounts as $account)
                                        <option value="{{ $account->id }}" {{ $loan->interest_expense_gl_id == $account->id ? 'selected' : '' }}>
                                            {{ $account->Code }}-{{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                             <div class="col-md-3 mb-3" id="insurance_expense_gl_wrap">
                                <label>Insurance Expense GL</label>
                                <select name="insurance_expense_gl_id" id="insurance_expense_gl_id" class="form-control">
                                    <option value="">Select Insurance Expense Account</option>
                                    @foreach($insuranceaccounts as $account)
                                        <option value="{{ $account->id }}" {{ $loan->insurance_expense_gl_id == $account->id ? 'selected' : '' }}>
                                            {{ $account->Code }}-{{ $account->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                           <div class="col-md-3 mb-3">
    <label>Loan Account GL</label>
    <select name="loan_liability_gl" id="loan_liability_gl" class="form-control" required>
        <option value="">Select Account</option>
        <!-- Options will be dynamically populated based on loan type -->
    </select>
</div>

                            <div class="col-md-3 mb-3">
                                <label>Principal</label>
                                <input type="number" step="0.01" name="principal" class="form-control" id="principal" value="{{ $loan->principal }}" required>
                            </div>

                            <div class="col-md-3 mb-3" id="interest_field_wrap">
                                <label>Interest</label>
                                <input type="number" step="0.01" name="interest" class="form-control" id="interest" value="{{ $loan->interest }}">
                            </div>
                            
                            <!-- NEW POSITION: Installment Amount after Interest -->
                            <div class="col-md-3 mb-3">
                                <label>Installment Amount</label>
                                <input type="number" step="0.01" name="installment_amount" id="installment_amount" class="form-control" readonly value="{{ $loan->principal + $loan->interest }}">
                            </div>

                            <!-- Insurance Premium field (only for display, not included in calculations) -->
                            <input type="hidden" step="0.01" name="insurance_premium" class="form-control" id="insurance_premium" value="{{ $loan->emiDetails->sum('insurance') }}" readonly>

                            <div class="col-md-3 mb-3" id="charges_fee_field_wrap">
                                <label>Charges and Fee</label>
                                <input type="number" step="0.01" name="charges_fee" class="form-control" id="charges_fee" readonly value="{{ $loan->charges_fee }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Total</label>
                                <input type="number" step="0.01" name="total" id="total" class="form-control" readonly value="{{ $loan->total }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Paid</label>
                                <input type="number" step="0.01" name="paid" id="paid" class="form-control" value="{{ $loan->paid }}" readonly>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Outstanding</label>
                                <input type="number" step="0.01" name="outstanding" id="outstanding" class="form-control" readonly value="{{ $loan->outstanding }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Status</label>
                                <input type="text" class="form-control" value="{{ $loan->status }}" disabled>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Loan Nature</label>
                                <select name="loan_nature" id="loan_nature" class="form-control" required>
                                    <option value="new" {{ $loan->loan_nature == 'new' ? 'selected' : '' }}>New</option>
                                    <option value="existing" {{ $loan->loan_nature == 'existing' ? 'selected' : '' }}>Existing</option>
                                </select>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Repayment Term</label>
                                <div class="input-group">
                                    <input type="number" name="repayment_term" id="repayment_term" class="form-control" required value="{{ $loan->repayment_term }}">
                                    <span class="input-group-text">Months</span>
                                </div>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Repayment Method</label>
                                <select name="repayment_method" id="repayment_method" class="form-control" required>
                                    <!-- options will be controlled by loan type -->
                                    @if($loan->loan_type == 'Personal')
                                        <option value="Payroll" {{ $loan->repayment_method == 'Payroll' ? 'selected' : '' }}>Payroll</option>
                                    @elseif($loan->loan_type == 'Business')
                                        <option value="Bank" {{ $loan->repayment_method == 'Bank' ? 'selected' : '' }}>Bank</option>
                                    @endif
                                </select>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Start Date</label>
                                <input type="date" name="start_date" id="start_date" class="form-control" required value="{{ $loan->start_date }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>End Date</label>
                                <input type="date" name="end_date" id="end_date" class="form-control" readonly value="{{ $loan->end_date }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label>Next EMI</label>
                                <input type="date" name="next_emi" id="next_emi" class="form-control" required value="{{ $loan->next_emi }}">
                            </div>
                              <div class="col-md-12 mb-3">
                                <label>Narration</label>
                                <input type="text" name="narration" id="narration" class="form-control" value="{{ $loan->narration }}" >
                            </div>
                        </div>

                        <!-- Tabs -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <!-- Nav Tabs -->
                                <ul class="nav nav-tabs" id="loanTab" role="tablist">
                                    <li class="nav-item" role="presentation" id="charges-fee-tab-li">
                                        <button class="nav-link active" id="charges-fee-tab" data-bs-toggle="tab" data-bs-target="#charges-fee" type="button" role="tab">Charges and Fee</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="emi-details-tab" data-bs-toggle="tab" data-bs-target="#emi-details" type="button" role="tab">Schedule</button>
                                    </li>
                                </ul>

                                <!-- Tab Contents -->
                                <div class="tab-content" id="loanTabContent">
                                    <!-- Charges and Fee -->
                                    <div class="tab-pane fade show active p-3" id="charges-fee" role="tabpanel">
                                        <table class="table table-bordered" id="chargesTable">
                                            <thead>
                                                <tr>
                                                    <th>Charges and Fee</th>
                                                    <th>Amount</th>
                                                    <th>Payment Mode</th>
                                                    <th><button type="button" class="btn btn-sm btn-success" onclick="addChargeRow()">Add Row</button></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($loan->chargefees as $index => $chargefee)
                                                <tr>
                                                    <td>
                                                        <select name="charges[{{ $index }}][charge_id]" class="form-control">
                                                            <option value="">Select</option>
                                                            @foreach($charges as $charge)
                                                                <option value="{{ $charge->id }}" 
                                                                    {{ $chargefee->charge_id == $charge->id ? 'selected' : '' }}>
                                                                    {{ $charge->charges_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td><input type="number" step="0.01" name="charges[{{ $index }}][amount]" class="form-control" value="{{ $chargefee->amount }}" oninput="calculateChargesTotal()"></td>
                                                    <td>
                                                        <select name="charges[{{ $index }}][payment_mode]" class="form-control">
                                                            <option value="">Select</option>
                                                            <option value="Deduct from Disbursement" 
                                                                {{ $chargefee->payment_mode == 'Deduct from Disbursement' ? 'selected' : '' }}>
                                                                Deduct from Disbursement
                                                            </option>
                                                            <option value="Paid Separately" 
                                                                {{ $chargefee->payment_mode == 'Paid Separately' ? 'selected' : '' }}>
                                                                Paid Separately
                                                            </option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        @if($index > 0)
                                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">Remove</button>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="1"><strong>Total</strong></td>
                                                    <td colspan="3"><input type="number" id="charges_total" class="form-control" readonly value="{{ $loan->chargefees->sum('amount') }}"></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>

                                    <!-- EMI Details -->
                                    <div class="tab-pane fade p-3" id="emi-details" role="tabpanel">
                                         <div class="excel-upload-section" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 15px;">
        <h5>Upload Schedule from Excel</h5>
        <div class="row">
            <div class="col-md-6">
                <input type="file" id="excelFile" class="form-control" accept=".xlsx, .xls">
                <small class="form-text text-muted" id="excel-col-hint">
                    Upload Excel file with columns: Principal, Interest, Insurance Premium
                </small>
            </div>
            <div class="col-md-6">
                <button type="button" class="btn btn-info" id="uploadExcelBtn">Upload Excel</button>
                <a href="#" id="downloadTemplate" class="btn btn-outline-secondary">Download Template</a>
            </div>
        </div>
        <div id="excelUploadMessage" class="mt-2"></div>
    </div>

                                        <div class="mb-2">
                                            <button type="button" class="btn btn-primary" id="generateScheduleBtn">Regenerate Schedule</button>
                                        </div>

                                        <table class="table table-bordered" id="emiTable">
                                            <thead>
                                                <tr>
                                                    <th>EMI No</th>
                                                    <th>Date</th>
                                                    <th>Principal</th>
                                                    <th class="col-interest-insurance">Interest</th>
                                                    <th>Installment Amount</th>
                                                    <th class="col-interest-insurance">Insurance Premium</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody id="emiScheduleBody">
                                                @foreach($loan->emiDetails as $emi)
                                                <tr>
                                                    <td>{{ $emi->emi_no }}</td>
                                                    <td>{{ \Carbon\Carbon::parse($emi->due_date)->format('Y-m-d') }}</td>
                                                    <td><input type="number" step="0.01" name="emi_schedule[{{ $emi->emi_no }}][principal]" class="form-control emi-principal" value="{{ $emi->principal }}" oninput="updateEMITotal(this)"></td>
                                                    <td class="col-interest-insurance"><input type="number" step="0.01" name="emi_schedule[{{ $emi->emi_no }}][interest]" class="form-control emi-interest" value="{{ $emi->interest }}" oninput="updateEMITotal(this)"></td>
                                                    <td><input type="number" step="0.01" name="emi_schedule[{{ $emi->emi_no }}][total_emi]" class="form-control emi-total" value="{{ $emi->total_emi }}" readonly></td>
                                                    <td class="col-interest-insurance"><input type="number" step="0.01" name="emi_schedule[{{ $emi->emi_no }}][insurance]" class="form-control emi-insurance" value="{{ $emi->insurance }}" oninput="updateEMITotal(this)"></td>
                                                    <td>
                                                        <span class="status-badge {{ $emi->status == 'Adjusted' ? 'status-adjusted' : 'status-pending' }}">{{ $emi->status }}</span>
                                                        <input type="hidden" name="emi_schedule[{{ $emi->emi_no }}][status]" value="{{ $emi->status }}">
                                                    </td>
                                                    <!-- Hidden inputs for submission -->
                                                    <input type="hidden" name="emi_schedule[{{ $emi->emi_no }}][emi_no]" value="{{ $emi->emi_no }}">
                                                    <input type="hidden" name="emi_schedule[{{ $emi->emi_no }}][due_date]" value="{{ \Carbon\Carbon::parse($emi->due_date)->format('Y-m-d') }}">
                                                </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <!-- Column totals for the schedule -->
                                                <tr class="table-total-row">
                                                    <td colspan="2"><strong>Total</strong></td>
                                                    <td><input type="number" id="total_principal" class="form-control" readonly value="{{ $loan->emiDetails->sum('principal') }}"></td>
                                                    <td class="col-interest-insurance"><input type="number" id="total_interest" class="form-control" readonly value="{{ $loan->emiDetails->sum('interest') }}"></td>
                                                    <td><input type="number" id="emi_installment_total" class="form-control" readonly value="{{ $loan->emiDetails->sum('total_emi') }}"></td>
                                                    <td class="col-interest-insurance"><input type="number" id="total_insurance_premium" class="form-control" readonly value="{{ $loan->emiDetails->sum('insurance') }}"></td>
                                                    <td></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <br>
                        <button type="submit" class="btn btn-primary">
                            Update <i class="fas fa-save"></i>
                        </button>
                    </form>

                 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
    $('#borrower_lender').select2({
        placeholder: "Search Borrower / Lender",
        allowClear: true,
        width: '100%'
    });
});
</script>
<script>
    $(document).ready(function() {
    $('#interest_expense_gl_id').select2({
        placeholder: "Select",
        allowClear: true,
        width: '100%'
    });
});
</script>
<script>
    $(document).ready(function() {
    $('#insurance_expense_gl_id').select2({
        placeholder: "Select",
        allowClear: true,
        width: '100%'
    });
});
</script>
<script>
    $(document).ready(function() {
    $('#loan_liability_gl').select2({
        placeholder: "Select",
        allowClear: true,
        width: '100%'
    });
});
</script>
<script>
const employees = @json($employees);
const banks = @json($banks);

// Track if Excel data has been uploaded
let excelDataUploaded = false;
let uploadedExcelData = [];

// Show/hide Interest Expense GL, Insurance Expense GL, Interest, and
// Charges & Fee — none of these apply to Personal (payroll) loans.
function toggleLoanTypeFields(type) {
    const interestGlWrap = document.getElementById('interest_expense_gl_wrap');
    const insuranceGlWrap = document.getElementById('insurance_expense_gl_wrap');
    const interestGlSelect = document.getElementById('interest_expense_gl_id');
    const insuranceGlSelect = document.getElementById('insurance_expense_gl_id');
    const chargesFeeTabLi = document.getElementById('charges-fee-tab-li');
    const emiDetailsTab = document.getElementById('emi-details-tab');
    const interestFieldWrap = document.getElementById('interest_field_wrap');
    const chargesFeeFieldWrap = document.getElementById('charges_fee_field_wrap');

    if (type === 'Personal') {
        interestGlWrap.style.display = 'none';
        insuranceGlWrap.style.display = 'none';
        interestGlSelect.required = false;
        insuranceGlSelect.required = false;

        interestFieldWrap.style.display = 'none';
        chargesFeeFieldWrap.style.display = 'none';

        chargesFeeTabLi.style.display = 'none';
        if (typeof bootstrap !== 'undefined') {
            new bootstrap.Tab(emiDetailsTab).show();
        }
    } else {
        interestGlWrap.style.display = '';
        insuranceGlWrap.style.display = '';
        interestFieldWrap.style.display = '';
        chargesFeeFieldWrap.style.display = '';
        chargesFeeTabLi.style.display = '';
    }

    document.querySelectorAll('.col-interest-insurance').forEach(el => {
        el.style.display = type === 'Personal' ? 'none' : '';
    });

    const excelHint = document.getElementById('excel-col-hint');
    if (excelHint) {
        excelHint.textContent = type === 'Personal'
            ? 'Upload Excel file with one column: Principal (one row per installment)'
            : 'Upload Excel file with columns: Principal, Interest, Insurance Premium';
    }
}

// Populate borrower/lender when loan type changes, and control repayment method options
document.getElementById('loan_type').addEventListener('change', function () {
    const type = this.value;
    const select = document.getElementById('borrower_lender');
    select.innerHTML = '<option value="">Select</option>';

    const repaymentSelect = document.getElementById('repayment_method');

    repaymentSelect.innerHTML = ''; // will fill below

    toggleLoanTypeFields(type);
    updateLoanAccountOptions();

    if (type === 'Personal') {
        employees.sort((a, b) => a.name.localeCompare(b.name));
        employees.forEach(emp => select.add(new Option(emp.name, emp.id)));
        // Only allow Payroll
        repaymentSelect.innerHTML = `<option value="Payroll">Payroll</option>`;
        repaymentSelect.value = 'Payroll';
    } else if (type === 'Business') {
        banks.forEach(bank => select.add(new Option(bank.bank_name, bank.id)));
        // Only allow Bank
        repaymentSelect.innerHTML = `<option value="Bank">Bank</option>`;
        repaymentSelect.value = 'Bank';
    } else {
        // clearing if nothing selected
        repaymentSelect.innerHTML = `<option value="">Select</option>`;
    }
    $('#borrower_lender').trigger('change.select2');

});

// Loan nature (new / existing) handling
document.getElementById('loan_nature').addEventListener('change', function() {
    const nature = this.value;
    const nextEmi = document.getElementById('next_emi');
    const startDate = document.getElementById('start_date').value;

    if (nature === 'new') {
        // set next_emi to start_date if new
        if (startDate) {
            nextEmi.value = startDate;
        }
        nextEmi.readOnly = true;
    } else {
        // existing - allow choosing EMI start date manually
        nextEmi.readOnly = false;
        // Set next_emi to start_date if start_date is already set
        if (startDate) {
            nextEmi.value = startDate;
        }
    }
    
    // Regenerate schedule when nature changes only if no Excel data uploaded
    if (!excelDataUploaded) {
        generateEMIDetails();
    } else {
        updateEMIStatusesOnly();
    }
});

function toLocalDate(date) {
    return date.getFullYear() + '-'
        + String(date.getMonth() + 1).padStart(2, '0') + '-'
        + String(date.getDate()).padStart(2, '0');
}

// new Date('YYYY-MM-DD') parses as UTC midnight; build a local date instead.
function parseLocalDate(ymd) {
    const [y, m, d] = String(ymd).split('-').map(Number);
    return new Date(y, m - 1, d);
}

// Add months keeping the day-of-month, clamped to the month's last day.
// (setMonth() overflows: 31-Jan + 1 month = 03-Mar, skipping February.)
function addMonthsClamped(ymd, months) {
    const base = parseLocalDate(ymd);
    const day = base.getDate();
    const target = new Date(base.getFullYear(), base.getMonth() + months, 1);
    const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
    target.setDate(Math.min(day, lastDay));
    return toLocalDate(target);
}

// End date = due date of the LAST installment, i.e. start + (term - 1)
// months (same as the create form; "+ term" landed one month past it).
function calculateEndDate() {
    const term = parseInt(document.getElementById('repayment_term').value);
    const start = document.getElementById('start_date').value;

    if (!term || !start) {
        document.getElementById('end_date').value = '';
        return;
    }

    document.getElementById('end_date').value = addMonthsClamped(start, term - 1);
}

// When start date changes, update next_emi for new loans
document.getElementById('start_date').addEventListener('change', function () {
    const startDate = this.value;
    const loanNature = document.getElementById('loan_nature').value;
    
    calculateEndDate();
    
    if (loanNature === 'new') {
        // For new loans, set next_emi to start_date
        document.getElementById('next_emi').value = startDate;
    } else {
        // For existing loans, set next_emi to start_date by default
        document.getElementById('next_emi').value = startDate;
    }
    
    // Regenerate schedule only if no Excel data uploaded
    if (!excelDataUploaded) {
        generateEMIDetails();
    } else {
        updateEMIStatusesOnly();
    }
});

// Main loan fields calculation (total, outstanding, status)
function calculateLoanFields() {
    // Use numeric parsing safely
    const principal = parseFloat(document.getElementById('principal').value) || 0;
    const interest = parseFloat(document.getElementById('interest').value) || 0;
    const charges = parseFloat(document.getElementById('charges_fee').value) || 0;
    const paid = parseFloat(document.getElementById('paid').value) || 0;

    // Insurance premium is NOT added to total (only for display)
    const total = principal + interest + charges;
    const outstanding = total - paid;
    
    // Calculate installment amount (principal + interest only)
    const installmentAmount = principal + interest;

    // update fields
    document.getElementById('total').value = total.toFixed(2);
    document.getElementById('outstanding').value = outstanding.toFixed(2);
    document.getElementById('installment_amount').value = installmentAmount.toFixed(2);
}

// Calculate column totals for the EMI schedule
function calculateColumnTotals() {
    let totalPrincipal = 0;
    let totalInterest = 0;
    let totalInsurance = 0;
    let totalInstallment = 0;

    document.querySelectorAll('input[name^="emi_schedule["][name$="[principal]"]').forEach(input => {
        totalPrincipal += parseFloat(input.value) || 0;
    });
    
    document.querySelectorAll('input[name^="emi_schedule["][name$="[interest]"]').forEach(input => {
        totalInterest += parseFloat(input.value) || 0;
    });
    
    document.querySelectorAll('input[name^="emi_schedule["][name$="[insurance]"]').forEach(input => {
        totalInsurance += parseFloat(input.value) || 0;
    });
    
    document.querySelectorAll('input[name^="emi_schedule["][name$="[total_emi]"]').forEach(input => {
        totalInstallment += parseFloat(input.value) || 0;
    });

    document.getElementById('total_principal').value = totalPrincipal.toFixed(2);
    document.getElementById('total_interest').value = totalInterest.toFixed(2);
    document.getElementById('total_insurance_premium').value = totalInsurance.toFixed(2);
    document.getElementById('emi_installment_total').value = totalInstallment.toFixed(2);
    document.getElementById('insurance_premium').value = totalInsurance.toFixed(2);
}

// Attach listeners to relevant inputs
['principal', 'interest', 'charges_fee', 'paid'].forEach(field => {
    const el = document.getElementById(field);
    if (el) el.addEventListener('input', calculateLoanFields);
});

document.getElementById('repayment_term').addEventListener('input', calculateEndDate);

// Charges table functions
function calculateChargesTotal() {
    let total = 0;
    document.querySelectorAll('input[name^="charges["][name$="[amount]"]').forEach(input => {
        total += parseFloat(input.value) || 0;
    });
    document.getElementById('charges_total').value = total.toFixed(2);
    document.getElementById('charges_fee').value = total.toFixed(2);
    calculateLoanFields();
}

// Next index for charges[n][...]; starts after the saved rows and is never
// reused, so remove + add can't create two rows with the same name (which
// would silently drop one charge on submit).
let chargeRowIndex = {{ $loan->chargefees->count() }};

function addChargeRow() {
    let tableBody = document.querySelector('#chargesTable tbody');
    let rowCount = chargeRowIndex++;
    let row = document.createElement('tr');

    let options = `@foreach($charges as $charge)<option value="{{ $charge->id }}">{{ $charge->charges_name }}</option>@endforeach`;

    row.innerHTML = `
        <td><select name="charges[${rowCount}][charge_id]" class="form-control"><option value="">Select</option>${options}</select></td>
        <td><input type="number" step="0.01" name="charges[${rowCount}][amount]" class="form-control" oninput="calculateChargesTotal()"></td>
        <td><select name="charges[${rowCount}][payment_mode]" class="form-control">
         <option value="">Select</option>
            <option value="Deduct from Disbursement">Deduct from Disbursement</option>
            <option value="Paid Separately">Paid Separately</option></select></td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">Remove</button></td>
    `;
    tableBody.appendChild(row);
}

function removeRow(btn) {
    btn.closest('tr').remove();
    calculateChargesTotal();
}

// EMI schedule generation - MODIFIED to respect Excel data
function generateEMIDetails() {
    // If Excel data has been uploaded, don't regenerate with calculated values
    if (excelDataUploaded) {
        return;
    }

    const principal = parseFloat(document.getElementById('principal').value) || 0;
    const interest = parseFloat(document.getElementById('interest').value) || 0;
    const repaymentTerm = parseInt(document.getElementById('repayment_term').value) || 0;
    const startDateVal = document.getElementById('start_date').value;
    const loanNature = document.getElementById('loan_nature').value;
    const nextEmiVal = document.getElementById('next_emi').value;

    const tbody = document.getElementById('emiScheduleBody');
    tbody.innerHTML = '';

    if (isNaN(principal) || isNaN(interest) || isNaN(repaymentTerm) || repaymentTerm <= 0 || !startDateVal) {
        // nothing to generate
        return;
    }

    // monthly distribution, rounded to 2dp; the last EMI absorbs the
    // rounding difference so the schedule sums exactly to the header.
    const monthlyPrincipal = Number((principal / repaymentTerm).toFixed(2));
    const monthlyInterest = Number((interest / repaymentTerm).toFixed(2));

    for (let i = 1; i <= repaymentTerm; i++) {
        // For ALL loans, first EMI date is always start_date
        const formattedDate = addMonthsClamped(startDateVal, i - 1);

        const isLast = i === repaymentTerm;
        const principalVal = isLast
            ? Number((principal - monthlyPrincipal * (repaymentTerm - 1)).toFixed(2))
            : monthlyPrincipal;
        const interestVal = isLast
            ? Number((interest - monthlyInterest * (repaymentTerm - 1)).toFixed(2))
            : monthlyInterest;
        // Installment amount = Principal + Interest only (Insurance is separate)
        const totalEmiVal = Number((principalVal + interestVal).toFixed(2));

        // Determine status based on loan nature and date comparison
        let emiStatus = 'Pending';
        
        if (loanNature === 'existing') {
            // For existing loans: EMIs dated before next_emi are "Adjusted"
            // (YYYY-MM-DD strings compare correctly as text)
            if (nextEmiVal && formattedDate < nextEmiVal) {
                emiStatus = 'Adjusted';
            } else {
                emiStatus = 'Pending';
            }
        } else {
            // For new loans, all EMIs are Pending
            emiStatus = 'Pending';
        }

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${i}</td>
            <td>${formattedDate}</td>
            <td><input type="number" step="0.01" name="emi_schedule[${i}][principal]" class="form-control emi-principal" value="${principalVal.toFixed(2)}" oninput="updateEMITotal(this)"></td>
            <td class="col-interest-insurance"><input type="number" step="0.01" name="emi_schedule[${i}][interest]" class="form-control emi-interest" value="${interestVal.toFixed(2)}" oninput="updateEMITotal(this)"></td>
            <td><input type="number" step="0.01" name="emi_schedule[${i}][total_emi]" class="form-control emi-total" value="${totalEmiVal.toFixed(2)}" readonly></td>
            <td class="col-interest-insurance"><input type="number" step="0.01" name="emi_schedule[${i}][insurance]" class="form-control emi-insurance" value="0.00" oninput="updateEMITotal(this)"></td>
            <td>
                <span class="status-badge ${emiStatus === 'Adjusted' ? 'status-adjusted' : 'status-pending'}">${emiStatus}</span>
                <input type="hidden" name="emi_schedule[${i}][status]" value="${emiStatus}">
            </td>
            <!-- Hidden inputs for submission -->
            <input type="hidden" name="emi_schedule[${i}][emi_no]" value="${i}">
            <input type="hidden" name="emi_schedule[${i}][due_date]" value="${formattedDate}">
        `;
        tbody.appendChild(row);
    }

    calculateColumnTotals();
    calculateLoanFields();
}

// Update EMI total when principal, interest, or insurance changes
function updateEMITotal(input) {
    const row = input.closest('tr');
    const principal = parseFloat(row.querySelector('.emi-principal').value) || 0;
    const interest = parseFloat(row.querySelector('.emi-interest').value) || 0;
    const insurance = parseFloat(row.querySelector('.emi-insurance').value) || 0;
    
    // Installment amount = Principal + Interest only (Insurance is separate)
    const total = principal + interest;
    row.querySelector('.emi-total').value = total.toFixed(2);
    
    // Update column totals
    calculateColumnTotals();
    calculateLoanFields();
}

// Hook the Generate Schedule button - MODIFIED to reset Excel data flag
document.getElementById('generateScheduleBtn').addEventListener('click', function() {
    if(confirm('Are you sure you want to regenerate the EMI schedule? This will overwrite existing EMI data and any uploaded Excel data.')) {
        // Reset Excel data flag when manually generating schedule
        excelDataUploaded = false;
        uploadedExcelData = [];
        
        calculateEndDate();
        generateEMIDetails();
    }
});

// When next_emi changes for existing loans, update statuses only
document.getElementById('next_emi').addEventListener('change', function() {
    const loanNature = document.getElementById('loan_nature').value;
    if (loanNature === 'existing') {
        updateEMIStatusesOnly();
    }
});

// Update only EMI statuses without changing values
function updateEMIStatusesOnly() {
    const loanNature = document.getElementById('loan_nature').value;
    const nextEmiVal = document.getElementById('next_emi').value;
    
    if (loanNature !== 'existing') return;
    
    const tbody = document.getElementById('emiScheduleBody');
    const rows = tbody.querySelectorAll('tr');
    
    rows.forEach(row => {
        const dueInput = row.querySelector('input[name$="[due_date]"]');
        const statusHidden = row.querySelector('input[name$="[status]"]');
        const badge = row.querySelector('.status-badge');
        if (!dueInput || !statusHidden) return;

        const status = (nextEmiVal && dueInput.value < nextEmiVal) ? 'Adjusted' : 'Pending';
        statusHidden.value = status;
        if (badge) {
            badge.textContent = status;
            badge.className = 'status-badge ' + (status === 'Adjusted' ? 'status-adjusted' : 'status-pending');
        }
    });
}

// Remove automatic regeneration when principal/interest changes if Excel data is uploaded
['principal', 'interest', 'repayment_term', 'start_date'].forEach(id => {
    const el = document.getElementById(id);
    if (el) {
        el.addEventListener('input', function() {
            // Only regenerate if no Excel data uploaded
            if (!excelDataUploaded) {
                generateEMIDetails();
                calculateLoanFields();
            } else {
                // If Excel data is uploaded, only update the header calculations
                calculateLoanFields();
            }
        });
    }
});

// Excel Upload Functionality for Edit Page
document.getElementById('uploadExcelBtn')?.addEventListener('click', function() {
    const fileInput = document.getElementById('excelFile');
    const file = fileInput.files[0];
    
    if (!file) {
        showExcelMessage('Please select an Excel file.', 'danger');
        return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
        try {
            const data = new Uint8Array(e.target.result);
            const workbook = XLSX.read(data, {type: 'array'});
            
            // Get the first worksheet
            const worksheetName = workbook.SheetNames[0];
            const worksheet = workbook.Sheets[worksheetName];
            
            // Convert to JSON
            const jsonData = XLSX.utils.sheet_to_json(worksheet);
            
            if (jsonData.length === 0) {
                showExcelMessage('Excel file is empty.', 'danger');
                return;
            }
            
            // Get all column names from the first row
            const firstRow = jsonData[0];
            const columnNames = Object.keys(firstRow);
            
            // Find the correct columns (case insensitive and flexible matching)
            const isPersonal = document.getElementById('loan_type').value === 'Personal';
            let principalCol = findColumn(columnNames, ['principal', 'principle']);
            let interestCol = isPersonal ? null : findColumn(columnNames, ['interest']);
            let insuranceCol = isPersonal ? null : findColumn(columnNames, ['insurance premium', 'insurance', 'premium']);
            
            if (!principalCol) {
                showExcelMessage('Excel file must contain a Principal column. Found: ' + columnNames.join(', '), 'danger');
                return;
            }
            if (!isPersonal && !interestCol) {
                showExcelMessage('Business loan Excel must contain Principal and Interest columns. Found: ' + columnNames.join(', '), 'danger');
                return;
            }
            if (!document.getElementById('start_date').value) {
                showExcelMessage('Please set start date first.', 'danger');
                return;
            }
            
            // Check if number of rows matches repayment term
            const repaymentTerm = parseInt(document.getElementById('repayment_term').value) || 0;
            if (jsonData.length !== repaymentTerm) {
                showExcelMessage(`Excel file has ${jsonData.length} rows but repayment term is ${repaymentTerm}. They must match.`, 'danger');
                return;
            }
            
            // Store the uploaded data and set flag
            uploadedExcelData = jsonData;
            excelDataUploaded = true;
            
            // Update the EMI schedule with Excel data
            updateScheduleFromExcel(jsonData, principalCol, interestCol, insuranceCol);
            showExcelMessage('Schedule updated successfully from Excel file. Manual changes to principal/interest will not affect these values.', 'success');
            
        } catch (error) {
            showExcelMessage('Error processing Excel file: ' + error.message, 'danger');
        }
    };
    
    reader.onerror = function() {
        showExcelMessage('Error reading file.', 'danger');
    };
    
    reader.readAsArrayBuffer(file);
});

// Excel cell -> number; strips thousands separators, blanks -> 0
function toAmount(v) {
    if (v === null || v === undefined || v === '') return 0;
    const n = parseFloat(String(v).replace(/,/g, ''));
    return isNaN(n) ? 0 : n;
}

// Helper function to find columns with flexible matching
function findColumn(columnNames, possibleNames) {
    for (let name of possibleNames) {
        const found = columnNames.find(col => 
            col.toLowerCase().replace(/\s+/g, ' ').trim().includes(name.toLowerCase())
        );
        if (found) return found;
    }
    return null;
}

function updateScheduleFromExcel(excelData, principalCol, interestCol, insuranceCol) {
    const tbody = document.getElementById('emiScheduleBody');
    const repaymentTerm = parseInt(document.getElementById('repayment_term').value) || 0;
    const startDateVal = document.getElementById('start_date').value;
    const loanNature = document.getElementById('loan_nature').value;
    const nextEmiVal = document.getElementById('next_emi').value;

    tbody.innerHTML = '';

    if (!startDateVal) {
        showExcelMessage('Please set start date first.', 'danger');
        return;
    }

    for (let i = 1; i <= repaymentTerm; i++) {
        // For ALL loans, first EMI date is always start_date
        const formattedDate = addMonthsClamped(startDateVal, i - 1);

        const excelRow = excelData[i-1];
        
        // Use Excel values (tolerates "15,965.00" style text cells)
        const principalVal = toAmount(principalCol ? excelRow[principalCol] : 0);
        const interestVal = toAmount(interestCol ? excelRow[interestCol] : 0);
        const insuranceVal = toAmount(insuranceCol ? excelRow[insuranceCol] : 0);
        
        // Installment amount = Principal + Interest only (Insurance is separate)
        const totalEmiVal = Number((principalVal + interestVal).toFixed(2));

        // Determine status based on loan nature and date comparison
        let emiStatus = 'Pending';
        
        if (loanNature === 'existing') {
            // For existing loans: EMIs dated before next_emi are "Adjusted"
            // (YYYY-MM-DD strings compare correctly as text)
            if (nextEmiVal && formattedDate < nextEmiVal) {
                emiStatus = 'Adjusted';
            } else {
                emiStatus = 'Pending';
            }
        } else {
            // For new loans, all EMIs are Pending
            emiStatus = 'Pending';
        }

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${i}</td>
            <td>${formattedDate}</td>
            <td><input type="number" step="0.01" name="emi_schedule[${i}][principal]" class="form-control emi-principal" value="${principalVal.toFixed(2)}" oninput="updateEMITotal(this)"></td>
            <td class="col-interest-insurance"><input type="number" step="0.01" name="emi_schedule[${i}][interest]" class="form-control emi-interest" value="${interestVal.toFixed(2)}" oninput="updateEMITotal(this)"></td>
            <td><input type="number" step="0.01" name="emi_schedule[${i}][total_emi]" class="form-control emi-total" value="${totalEmiVal.toFixed(2)}" readonly></td>
            <td class="col-interest-insurance"><input type="number" step="0.01" name="emi_schedule[${i}][insurance]" class="form-control emi-insurance" value="${insuranceVal.toFixed(2)}" oninput="updateEMITotal(this)"></td>
            <td>
                <span class="status-badge ${emiStatus === 'Adjusted' ? 'status-adjusted' : 'status-pending'}">${emiStatus}</span>
                <input type="hidden" name="emi_schedule[${i}][status]" value="${emiStatus}">
            </td>
            <!-- Hidden inputs for submission -->
            <input type="hidden" name="emi_schedule[${i}][emi_no]" value="${i}">
            <input type="hidden" name="emi_schedule[${i}][due_date]" value="${formattedDate}">
        `;
        tbody.appendChild(row);
    }

    calculateColumnTotals();
    calculateLoanFields();
}

function showExcelMessage(message, type) {
    const messageDiv = document.getElementById('excelUploadMessage');
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    messageDiv.innerHTML = '';
    messageDiv.appendChild(alertDiv);
    
    // Auto-hide after 5 seconds
    setTimeout(() => {
        messageDiv.innerHTML = '';
    }, 5000);
}

// Download Excel Template for Edit Page
document.getElementById('downloadTemplate')?.addEventListener('click', function(e) {
    e.preventDefault();
    
    const repaymentTerm = parseInt(document.getElementById('repayment_term').value) || 0;
    if (repaymentTerm <= 0) {
        showExcelMessage('Please enter a valid repayment term first.', 'warning');
        return;
    }
    
    const isPersonal = document.getElementById('loan_type').value === 'Personal';

    // Template matches the loan type — Personal only needs Principal
    const templateData = [];
    for (let i = 1; i <= repaymentTerm; i++) {
        templateData.push(isPersonal
            ? { 'EMI No': i, 'Principal': '' }
            : { 'EMI No': i, 'Principal': '', 'Interest': '', 'Insurance Premium': '' });
    }
    
    const worksheet = XLSX.utils.json_to_sheet(templateData);
    worksheet['!cols'] = isPersonal
        ? [{ wch: 8 }, { wch: 12 }]
        : [{ wch: 8 }, { wch: 12 }, { wch: 12 }, { wch: 18 }];
    
    // Create workbook
    const workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, worksheet, 'Schedule Template');
    
    // Generate file and trigger download
    XLSX.writeFile(workbook, 'loan_schedule_template.xlsx');
});

// Validate on submit: schedule principal/interest must equal the loan's, to the cent
document.getElementById('loanForm').addEventListener('submit', function(evt) {
    // Recalculate fields to be sure
    calculateChargesTotal();
    calculateLoanFields();
    calculateColumnTotals();

    // The schedule must match the header EXACTLY - zero tolerance.
    // Compared in cents (integers) so floating-point noise can't matter.
    // EMIs repay principal + interest only; charges are deducted from the
    // disbursement or paid separately, and insurance is separate.
    const cents = v => Math.round((parseFloat(v) || 0) * 100);
    const fmt = c => (c / 100).toFixed(2);
    const rowCount = document.querySelectorAll('#emiScheduleBody tr').length;

    const checks = [
        ['Principal', cents(document.getElementById('principal').value), cents(document.getElementById('total_principal').value)],
        ['Interest',  cents(document.getElementById('interest').value),  cents(document.getElementById('total_interest').value)],
    ];

    let error = rowCount === 0 ? 'EMI schedule is empty. Click "Regenerate Schedule" first.' : null;
    for (const [label, header, schedule] of checks) {
        if (!error && header !== schedule) {
            error = `${label} in the schedule (${fmt(schedule)}) does not equal the loan ${label.toLowerCase()} (${fmt(header)}). Difference: ${fmt(header - schedule)}. Please regenerate the schedule or adjust the amounts.`;
        }
    }

    if (error) {
        evt.preventDefault();
        alert('Validation error: ' + error);
        new bootstrap.Tab(document.querySelector('#emi-details-tab')).show();
        return false;
    }

    // Disable the submit button so a double-click can't send two updates
    const submitBtn = document.querySelector('#loanForm button[type="submit"]');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Saving...';
    }
    return true;
});

// With spinners hidden, stop the mouse wheel from silently changing a
// focused amount field while the user scrolls the page.
document.getElementById('loanForm').addEventListener('wheel', function (e) {
    if (e.target.matches('input[type=number]') && document.activeElement === e.target) {
        e.target.blur();
    }
}, { passive: true });

// Initialize defaults when DOM loaded
document.addEventListener('DOMContentLoaded', function () {
    // Apply Interest/Insurance GL + Charges visibility for the loan's
    // current type immediately (edit page loads with a type already set,
    // unlike create which starts blank).
    toggleLoanTypeFields(document.getElementById('loan_type').value);

    // Set loan nature behavior
    const loanNature = document.getElementById('loan_nature').value;
    if (loanNature === 'new') {
        document.getElementById('next_emi').readOnly = true;
    }
    
    updateLoanAccountOptions();
    calculateChargesTotal();
    calculateLoanFields();
    calculateColumnTotals();
});

// Function to update loan account options based on loan type
function updateLoanAccountOptions() {
    const loanType = document.getElementById('loan_type').value;
    const accountSelect = document.getElementById('loan_liability_gl');
    const currentValue = accountSelect.value; // Store current selected value
    
    // Clear existing options except the first one
    accountSelect.innerHTML = '<option value="">Select Account</option>';
    
    if (loanType === 'Business') {
        // Show Liability accounts for Business loans
        @foreach($loanLiabilities as $liability)
            accountSelect.innerHTML += `<option value="{{ $liability->id }}" {{ old('loan_liability_gl', $loan->loan_liability_gl) == $liability->id ? 'selected' : '' }}>
                {{ $liability->Code }}-{{ $liability->name }}
            </option>`;
        @endforeach
    } else if (loanType === 'Personal') {
        // Show Asset accounts for Personal loans
        @foreach($loanAssets as $asset)
            accountSelect.innerHTML += `<option value="{{ $asset->id }}" {{ old('loan_liability_gl', $loan->loan_liability_gl) == $asset->id ? 'selected' : '' }}>
                {{ $asset->Code }}-{{ $asset->name }}
            </option>`;
        @endforeach
    }
    
    // Restore the previously selected value if it exists in the new options
    if (currentValue) {
        accountSelect.value = currentValue;
    }
}

</script>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection