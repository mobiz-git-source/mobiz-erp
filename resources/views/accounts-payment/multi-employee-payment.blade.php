@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }
    
    .table th, .table td {
        padding: 5px;
        vertical-align: middle;
        white-space: nowrap;
    }
    
    .table th {
        text-align: center;
    }
    
    /* Specific styling for checkbox header */
    .table th:first-child {
        text-align: center !important;
    }
    
    /* Center checkbox in header */
    #selectAll {
        margin: 0 auto;
        display: block;
    }
    
    /* Center checkbox in data cells */
    .table td:first-child {
        text-align: center !important;
    }
    
    .amount-column {
        text-align: right !important;
    }
    
    .employee-name {
        text-align: left !important;
        font-weight: bold;
        background-color: #f8f9fa;
    }
    
    .table input {
        font-size: 14px;
        padding: 3px;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .select-wide {
        width: 250px !important;
    }

    /* Pin the back arrow to the top-right corner of the card, independent of the title/row layout */
    .createtable .card {
        position: relative;
    }
    .createtable .backicon {
        position: absolute;
        top: 16px;
        right: 20px;
        font-size: 20px;
        color: inherit;
        z-index: 2;
    }

    /* Round Off and Paid should feel like plain text fields, not steppers */
    #round_off::-webkit-outer-spin-button,
    #round_off::-webkit-inner-spin-button,
    .paid-display::-webkit-outer-spin-button,
    .paid-display::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    #round_off[type=number],
    .paid-display[type=number] {
        -moz-appearance: textfield;
        appearance: textfield;
    }

    /* Dr/Cr badges — same pattern used on the other payment/receipt screens:
       an unsigned figure with a small Dr/Cr badge instead of a raw +/- sign. */
    .badge-dr, .badge-cr {
        display: inline-block;
        font-size: 0.64rem;
        font-weight: 700;
        padding: 0.12rem 0.4rem;
        border-radius: 4px;
        margin-left: 0.4rem;
        letter-spacing: 0.03em;
        vertical-align: middle;
    }
    .badge-dr { background: #eef2ff; color: #4338ca; }
    .badge-cr { background: #fef2f2; color: #b91c1c; }
    .amount-figure {
        font-variant-numeric: tabular-nums;
        font-weight: 500;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Multi Employee Payment</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <a href="{{ url('accounts-payment') }}" class="backicon" title="Back">
                        <i class="mdi mdi-backburger"></i>
                    </a>

                    <div id="formAlerts">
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
                    </div>

                    <form action="{{ route('multi-employee-payment.store') }}" method="POST" id="multiEmployeePayment">
                        @csrf
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">



                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <label for="payment_date" class="form-label">Date</label>
                                <input type="date" class="form-control" name="payment_date" value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">Bank</label>
                                <select class="form-control" name="bank_id" id="bank_id" required>
                                    <option value="">Select Bank</option>
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank->id }}" data-type="{{ $bank->type }}">
                                            {{ $bank->bank_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">Payment Type</label>
                                <select class="form-control" name="payment_type" id="payment_type" required>
                                    <option value="">Select Payment Type</option>
                                </select>
                            </div>

                            <div class="col-md-3 mb-3">
                                <label class="form-label">Currency</label>
                                <select class="form-control" name="currency_id" id="currency_id">
                                    @foreach ($currency as $cur)
                                        <option value="{{ $cur->id }}" 
                                            data-default="{{ $cur->is_default == 'Yes' ? 'true' : 'false' }}"
                                            {{ $cur->is_default == 'Yes' ? 'selected' : '' }}>
                                            {{ $cur->currency }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 mb-3">
                                <label class="form-label">Exchange Rate</label>
                                <input type="number" class="form-control" name="main_exchange_rate" id="main_exchange_rate" step="any" value="1" readonly>
                            </div>

                            <div class="col-md-2 mb-3">
                                <label class="form-label">Doc Amount</label>
                                <input type="number" class="form-control" name="main_doc_amount" id="main_doc_amount" step="any" required>
                            </div>

                            <div class="col-md-2 mb-3">
                                <label class="form-label">Local Amount</label>
                                <input type="number" class="form-control" name="main_local_amount" id="main_local_amount" step="any" readonly>
                            </div>

                            <div class="col-md-2 mb-3">
                                <label class="form-label">Allocated Amount</label>
                                <input type="number" class="form-control" name="main_allocate_amount" id="main_allocate_amount" readonly step="any" value="0">
                            </div>

                            <div class="col-md-2 mb-3">
                                <label class="form-label">Balance Amount</label>
                                <input type="number" class="form-control" name="main_balance_amount" id="main_balance_amount" readonly step="any" value="0">
                            </div>

                            <div class="col-md-2 mb-3">
                                <label class="form-label">Round Off</label>
                                <input type="number" class="form-control" name="round_off" id="round_off" step="any" value="0">
                                <small class="text-muted">Enter a round-off amount if needed</small>
                            </div>

                            <div class="col-md-8 mb-3">
                                <label class="form-label">Narration</label>
                                <input type="text" class="form-control" name="narration" placeholder="Payment description">
                            </div>
                            <div class="col-md-4 mt-3">
                                <button type="button" class="btn btn-primary mt-2" id="allocation-btn">
                                    <i class="mdi mdi-account-multiple"></i> Allocate Employees
                                </button>
                            </div>
                        </div>

                        <!-- Cheque Fields -->
                        <div class="row" id="cheque_fields" style="display: none;">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Cheque Date</label>
                                <input type="date" class="form-control" name="cheque_date">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Cheque No</label>
                                <input type="text" class="form-control" name="cheque_no">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Payee Name</label>
                                <input type="text" class="form-control" name="payee_name">
                            </div>
                        </div>

                        <!-- Transfer Fields -->
                        <div class="row" id="transfer_fields" style="display: none;">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Transfer ID</label>
                                <input type="text" class="form-control" name="transfer_id">
                            </div>
                        </div>

                        <!-- Employee Allocation Table -->
                        <div class="table-responsive mt-4" id="allocation-table" style="display: none;">
                            <table class="table table-bordered" id="paymentTable">
                                <thead>
                                    <tr>
                                        <th width="20%" class="text-left">Employee Name</th>
                                        <th width="10%">Date</th>
                                        <th width="10%">Invoice</th>
                                        <th width="8%" class="text-right">Debit</th>
                                        <th width="8%" class="text-right">Credit</th>
                                        <th width="10%" class="text-right">Paid</th>
                                        <th width="10%" class="text-right">Balance</th>
                                        <th width="14%">Reference</th>
                                        <th width="10%">Narration</th>
                                    </tr>
                                </thead>
                                <tbody id="paymentTableBody">
                                    <!-- Will be populated by JavaScript -->
                                </tbody>
                            </table>
                        </div>

                        <div class="row mt-4">
                            <div class="col-sm-12 text-end">
                                <button type="submit" class="btn btn-primary" id="submit_button" disabled>
                                    <i class="mdi mdi-content-save"></i> Submit Payment
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for employee selection -->
<!-- Modal for employee selection -->
<div class="modal fade" id="employeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Employee Outstanding</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
    <div class="col-md-6">
        <input type="text"
               id="employeeSearch"
               class="form-control"
               placeholder="Search employee">
    </div>
</div>

                <div class="table-responsive">
                    <table class="table table-hover" id="employeeTable">
                        <thead>
                            <tr>
                                <th class="text-center" width="5%"><input type="checkbox" id="selectAll"></th>
                                <th class="text-left" width="25%">Employee</th>
                                <th class="text-center" width="15%">Date</th>
                                <th class="text-center" width="15%">Invoice</th>
                                <th class="text-right" width="15%">Amount</th>
                                <th class="text-right" width="10%">Paid</th>
                                <th class="text-right" width="15%">Balance</th>
                            </tr>
                        </thead>
                        <tbody id="employeeTableBody">
                            <!-- Will be populated by AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="addSelectedEmployees">
                    Add Selected
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}

$(document).ready(function() {
    const hasFormError = {{ ($errors->any() || session('error')) ? 'true' : 'false' }};
    const DRAFT_KEY = 'multiEmployeePaymentDraft';

    // A failed submit does a real full-page POST (see the submit handler
    // below), and the server re-renders this same blade with the error
    // flashed. Nothing here previously repopulated the page after that
    // round trip - worse, the allocation rows aren't real form state at
    // all, they're hidden inputs built live in the DOM from the "Allocate
    // Employees" modal, so a fresh page load has no way to know they ever
    // existed. Every field, and the whole allocation table, came back
    // blank even though the user had already filled everything in.
    //
    // Fix: snapshot the form into sessionStorage right before the real
    // submit fires, and if we come back on the same page with an error,
    // rebuild the form from that snapshot instead of leaving it empty.
    function saveFormDraft() {
        const rows = [];
        $('#paymentTableBody tr').each(function() {
            const $row = $(this);
            rows.push({
                employeeId: $row.find('input[name="employee_id[]"]').val(),
                employeeName: $row.find('.employee-name').text().trim(),
                invoiceDate: $row.find('input[name="invoice_date[]"]').val(),
                invoiceNo: $row.find('td').eq(2).text().trim(),
                transactionId: $row.find('input[name="transaction_id[]"]').val(),
                docAmount: $row.find('.doc_amount').val(),
                paidDisplay: $row.find('.paid-display').val(),
                isNegative: $row.find('.paid-display').data('negative'),
                reference: $row.find('.reference').val(),
                invnarration: $row.find('.invnarration').val()
            });
        });

        const draft = {
            payment_date: $('input[name="payment_date"]').val(),
            bank_id: $('#bank_id').val(),
            payment_type: $('#payment_type').val(),
            currency_id: $('#currency_id').val(),
            main_doc_amount: $('#main_doc_amount').val(),
            round_off: $('#round_off').val(),
            narration: $('input[name="narration"]').val(),
            rows: rows
        };

        try {
            sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
        } catch (e) {
            // sessionStorage unavailable/full - not fatal, the form still
            // submits, it just won't be able to restore itself on error.
        }
    }

    function restoreFormDraft() {
        let draft;
        try {
            const raw = sessionStorage.getItem(DRAFT_KEY);
            if (!raw) return;
            draft = JSON.parse(raw);
        } catch (e) {
            return;
        }

        $('input[name="payment_date"]').val(draft.payment_date);
        $('#bank_id').val(draft.bank_id).trigger('change');
        // #payment_type's own options are rebuilt by the bank_id change
        // handler above, so its value has to be set after that runs.
        $('#payment_type').val(draft.payment_type).trigger('change');
        $('#currency_id').val(draft.currency_id);
        $('#main_doc_amount').val(draft.main_doc_amount);
        $('#round_off').val(draft.round_off);
        $('input[name="narration"]').val(draft.narration);

        const tbody = $('#paymentTableBody');
        tbody.empty();

        (draft.rows || []).forEach(function(r) {
            const docAmount = parseFloat(r.docAmount) || 0;
            const paidMagnitude = parseFloat(r.paidDisplay) || 0;
            const isNegative = r.isNegative == 1;
            const signedPaid = isNegative ? -paidMagnitude : paidMagnitude;
            const debitCell = isNegative ? '' : docAmount.toFixed(currencyDecimals);
            const creditCell = isNegative ? docAmount.toFixed(currencyDecimals) : '';
            const balance = docAmount - paidMagnitude;

            tbody.append(`
                <tr>
                    <td class="text-left employee-name">
                        <input type="hidden" name="employee_id[]" value="${r.employeeId}">
                        ${r.employeeName}
                    </td>
                    <td>
                        <input type="hidden" name="invoice_date[]" value="${r.invoiceDate}">
                        ${r.invoiceDate}
                    </td>
                    <td>
                        <input type="hidden" name="transaction_id[]" value="${r.transactionId}">
                        ${r.invoiceNo}
                    </td>
                    <td class="text-right amount-column">
                        <input type="hidden" class="doc_amount" name="doc_amount[]" value="${docAmount.toFixed(currencyDecimals)}">
                        ${debitCell}
                    </td>
                    <td class="text-right amount-column">
                        ${creditCell}
                    </td>
                    <td>
                        <input type="number"
                               class="form-control paid-display amount-column"
                               value="${paidMagnitude.toFixed(currencyDecimals)}"
                               step="0.01"
                               min="0"
                               data-negative="${isNegative ? 1 : 0}"
                               style="text-align:right;">
                        <input type="hidden" class="paid" name="paid[]" value="${signedPaid.toFixed(currencyDecimals)}">
                    </td>
                    <td>
                        <input type="number" class="form-control balance amount-column"
                               name="balance[]"
                               value="${balance.toFixed(currencyDecimals)}"
                               step="0.01"
                               readonly
                               style="text-align: right;">
                    </td>
                    <td>
                        <input type="text" class="form-control reference"
                               name="reference[]"
                               value="${r.reference}">
                    </td>
                    <td>
                        <input type="text" class="form-control invnarration"
                               name="invnarration[]"
                               value="${r.invnarration}">
                    </td>
                </tr>
            `);
        });

        if ((draft.rows || []).length > 0) {
            $('#allocation-table').show();
        }

        calculateLocalAmount(); // recomputes main_local_amount and calls updateBalance()

        // The draft has done its job - clear it so a later, unrelated
        // visit to this form never restores stale data.
        sessionStorage.removeItem(DRAFT_KEY);
    }

    if (hasFormError) {
        restoreFormDraft();
    } else {
        // Fresh, error-free load of the page - any leftover draft from a
        // previous session is stale and should not surface later.
        try { sessionStorage.removeItem(DRAFT_KEY); } catch (e) {}
    }

    // Renders a signed amount as an unsigned figure + Dr/Cr badge instead of
    // a raw +/- sign, or bare unlabeled magnitude — same pattern used on the
    // other payment/receipt screens. Negative = CR (reduces what's owed),
    // positive = DR (increases what's owed) — Accounts Payable convention.
    function drCrHtml(value) {
        var v = parseFloat(value) || 0;
        var isCredit = v < 0;
        var badgeClass = isCredit ? 'badge-cr' : 'badge-dr';
        var badgeText = isCredit ? 'CR' : 'DR';
        return '<span class="amount-figure">' + Math.abs(v).toFixed(currencyDecimals) + '</span>'
             + '<span class="' + badgeClass + '">' + badgeText + '</span>';
    }

    // Employee search filter
$('#employeeSearch').on('keyup', function () {
    const value = $(this).val().toLowerCase();

    $('#employeeTableBody tr').filter(function () {
        const employeeName = $(this).find('td:nth-child(2)').text().toLowerCase();
        const invoiceNo    = $(this).find('td:nth-child(4)').text().toLowerCase();

        $(this).toggle(
            employeeName.includes(value) || invoiceNo.includes(value)
        );
    });
});

  $('#bank_id').on('change', function() {
            let selectedType = $('#bank_id option:selected').data('type');
            let $paymentType = $('#payment_type');
            
            $paymentType.empty(); // Clear existing options

            if (selectedType === 'BANK') {
                $paymentType.append('<option value="">Select Option</option>');
                $paymentType.append('<option value="Cheque">Cheque</option>');
                $paymentType.append('<option value="Transfer">Transfer</option>');
            } else if (selectedType === 'CASH') {
                $paymentType.append('<option value="Cash">Cash</option>');

           
             } else if (selectedType === 'CARD') {
                $paymentType.append('<option value="Card">Card</option>');
 
            } else {
                $paymentType.append('<option value="">Select Payment Type</option>');
            }
        });

    // Payment type change handler
    $('#payment_type').on('change', function() {
        const selectedValue = $(this).val();
        $('#cheque_fields').toggle(selectedValue === "Cheque");
        $('#transfer_fields').toggle(selectedValue === "Transfer");
    });

    // Calculate local amount
    function calculateLocalAmount() {
        const rate = parseFloat($('#main_exchange_rate').val()) || 1;
        const docAmount = parseFloat($('#main_doc_amount').val()) || 0;
        const localAmount = (rate * docAmount).toFixed(currencyDecimals);
        
        $('#main_local_amount').val(localAmount);
        updateBalance();
    }

// The Allocated/Balance fields shown to the user are always unsigned - the true, signed values
// (which are what the maths actually needs) are tracked here instead.
let trueAllocatedSigned = 0;
let trueBalanceSigned = 0;

function updateBalance() {
    const localAmount = parseFloat($('#main_local_amount').val()) || 0;

    // Sum the signed hidden paid values directly rather than trusting the display field.
    let allocated = 0;
    $('.paid').each(function () {
        allocated += parseFloat($(this).val()) || 0;
    });
    trueAllocatedSigned = allocated;

    trueBalanceSigned = localAmount + allocated;

    // Display everything unsigned - the sign never adds information the user needs here.
    $('#main_allocate_amount').val(Math.abs(allocated).toFixed(currencyDecimals));

    checkSubmitButton();
}

    // Recomputes the round-off-adjusted balance, refreshes the Balance Amount field with it,
    // and enables the submit button only once that adjusted balance is (essentially) zero.
    function checkSubmitButton() {
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const balanceAfterRoundOff = trueBalanceSigned - roundOff;
        const hasAllocations = $('#paymentTableBody tr').length > 0;

        $('#main_balance_amount').val(Math.abs(balanceAfterRoundOff).toFixed(currencyDecimals));

        // Round off exists to make this exact, so the tolerance here is tight -
        // just enough to absorb floating point noise, not real cents.
        if (Math.abs(balanceAfterRoundOff) <= 0.005 && hasAllocations) {
            $('#submit_button').prop('disabled', false);
        } else {
            $('#submit_button').prop('disabled', true);
        }
    }

    // Sort employees by name
    function sortEmployeesByName() {
        const $tbody = $('#employeeTableBody');
        const $rows = $tbody.find('tr').get();
        
        $rows.sort(function(a, b) {
            const nameA = $(a).find('td:nth-child(2)').text().toUpperCase();
            const nameB = $(b).find('td:nth-child(2)').text().toUpperCase();
            return nameA.localeCompare(nameB);
        });
        
        $.each($rows, function(index, row) {
            $tbody.append(row);
        });
    }

    // Allocation button click
    $('#allocation-btn').on('click', function() {
        // Load employee outstanding
        $.ajax({
            url: '{{ url("get-all-employee-invoices") }}',
            method: 'GET',
            success: function(response) {
                const tbody = $('#employeeTableBody');
                tbody.empty();
                
                if (response.length === 0) {
                    tbody.append('<tr><td colspan="7" class="text-center">No outstanding found</td></tr>');
                } else {
                    response.forEach(function(item) {
                        const balance = item.amount - item.paid;
                       if (balance !== 0) {

                           tbody.append(`
    <tr>
        <td class="text-center">
            <input type="checkbox" class="emp-checkbox" 
                data-id="${item.id}"
                data-employee-id="${item.employee_id}"
                data-employee-name="${item.employee_name}"
                data-invoice-no="${item.invoice_no}"
                data-invoice-date="${item.invoice_date}"
                data-doc-amount="${balance}"
                data-local-amount="${balance}"
                data-reference="${item.reference || ''}"
                data-narration="${item.narration || ''}">
        </td>
        <td class="text-left">${item.employee_name}</td>
        <td class="text-center">${item.invoice_date}</td>
        <td class="text-center">${item.invoice_no}</td>
        <td class="text-right">${drCrHtml(item.amount)}</td>
        <td class="text-right">${drCrHtml(item.paid)}</td>
        <td class="text-right">${drCrHtml(balance)}</td>
    </tr>
`);
                        }
                    });
                    
                    // Sort employees by name
                    sortEmployeesByName();
                }
                
                $('#employeeModal').modal('show');
            },
            error: function() {
                alert('Error loading employee outstanding');
            }
        });
    });

    // Select all checkbox
  $('#selectAll').on('change', function () {
    const isChecked = this.checked;

    $('#employeeTableBody tr:visible')
        .find('.emp-checkbox')
        .prop('checked', isChecked);
});


    // Add selected employees
  // Add selected employees (MODIFIED VERSION)
$('#addSelectedEmployees').on('click', function() {
    const selectedRows = $('.emp-checkbox:checked');
    const tbody = $('#paymentTableBody');
    
    // Clear existing rows
    tbody.empty();
    
    if (selectedRows.length === 0) {
        alert('Please select at least one employee');
        return;
    }
    
    let totalAllocated = 0;
    let employees = [];
    
    // Collect selected employees
    selectedRows.each(function() {
        const employeeId = $(this).data('employee-id');
        const employeeName = $(this).data('employee-name');
        employees.push({
            element: $(this),
            employeeId: employeeId,
            employeeName: employeeName
        });
    });
    
    // Sort employees by name
    employees.sort(function(a, b) {
        return a.employeeName.localeCompare(b.employeeName);
    });
    
    // Add sorted employees to table
    employees.forEach(function(emp) {
        const element = emp.element;
        const employeeId = emp.employeeId;
        const employeeName = emp.employeeName;
        const transactionId = element.data('id');
        const invoiceDate = element.data('invoice-date');
        const rawAmount = parseFloat(element.data('doc-amount'));
        const isNegative = rawAmount < 0;
        // Magnitude only - the Debit/Credit column the value sits in already conveys direction,
        // so we never need a +/- sign anywhere in the UI.
        const docAmount = Math.abs(rawAmount);
        const reference = element.data('reference') || '';
        const narration = element.data('narration') || '';

        // Fully allocate by default; magnitude only, direction is implied by the row.
        const paidAmount = docAmount;
        const signedPaid = isNegative ? -paidAmount : paidAmount;

        totalAllocated += signedPaid; // signed, used only for the batch-level balance check

        const debitCell = isNegative ? '' : docAmount.toFixed(currencyDecimals);
        const creditCell = isNegative ? docAmount.toFixed(currencyDecimals) : '';

        tbody.append(`
            <tr>
                <td class="text-left employee-name">
                    <input type="hidden" name="employee_id[]" value="${employeeId}">
                    ${employeeName}
                </td>
                <td>
                    <input type="hidden" name="invoice_date[]" value="${invoiceDate}">
                    ${invoiceDate}
                </td>
                <td>
                    <input type="hidden" name="transaction_id[]" value="${transactionId}">
                    ${element.data('invoice-no')}
                </td>
                <td class="text-right amount-column">
                    <input type="hidden" class="doc_amount" name="doc_amount[]" value="${docAmount.toFixed(currencyDecimals)}">
                    ${debitCell}
                </td>
                <td class="text-right amount-column">
                    ${creditCell}
                </td>
                <td>
                    <input type="number"
                           class="form-control paid-display amount-column"
                           value="${paidAmount.toFixed(currencyDecimals)}"
                           step="0.01"
                           min="0"
                           data-negative="${isNegative ? 1 : 0}"
                           style="text-align:right;">
                    <input type="hidden" class="paid" name="paid[]" value="${signedPaid.toFixed(currencyDecimals)}">
                </td>
                <td>
                    <input type="number" class="form-control balance amount-column" 
                           name="balance[]" 
                           value="0.00" 
                           step="0.01" 
                           readonly
                           style="text-align: right;">
                </td>
                <td>
                    <input type="text" class="form-control reference" 
                           name="reference[]" 
                           value="${reference}">
                </td>
                <td>
                    <input type="text" class="form-control invnarration" 
                           name="invnarration[]" 
                           value="${narration}">
                </td>
            </tr>
        `);
    });
    
    // Allocated/Balance amounts (and the submit-button gate) are recalculated from the row data.
    $('#allocation-table').show();
    updateBalance();
    
    $('#employeeModal').modal('hide');
});

    // Paid amount change handler.
    // The visible input (.paid-display) only ever holds a positive magnitude - the Debit/Credit
    // column the row's amount is shown under already tells the user (and the system) the direction.
    // The hidden .paid field carries the signed value that the backend and the batch totals need.
$(document).on('input', '.paid-display', function () {
    const $row = $(this).closest('tr');
    const $hiddenPaid = $row.find('.paid');

    const docAmount   = parseFloat($row.find('.doc_amount').val()) || 0;
    const isNegative  = $(this).data('negative') == 1;

    // Never let the user type a negative number or exceed the row's outstanding amount.
    let paidMagnitude = parseFloat($(this).val()) || 0;
    let wasClamped = false;
    if (paidMagnitude < 0) { paidMagnitude = 0; wasClamped = true; }
    if (paidMagnitude > docAmount + 0.01) { paidMagnitude = docAmount; wasClamped = true; }
    // FIXED: this used to call $(this).val(...) unconditionally on every
    // keystroke — typing "1000" landed as "1.00" because each digit typed
    // after the first got reformatted into the wrong position (the cursor
    // ends up after the reformatted ".00", so subsequent digits never
    // accumulate into the whole number). Only rewrite the visible value
    // when clamping actually kicked in; blur (below) handles final
    // formatting for a value the user finished typing normally.
    if (wasClamped) {
        $(this).val(paidMagnitude.toFixed(currencyDecimals));
    }

    const signedPaid = isNegative ? -paidMagnitude : paidMagnitude;
    $hiddenPaid.val(signedPaid.toFixed(currencyDecimals));

    // Balance is a magnitude too - "how much of this invoice is left".
    const balance = docAmount - paidMagnitude;
    $row.find('.balance').val(balance.toFixed(currencyDecimals));

    // updateBalance() re-sums all rows' hidden .paid values and refreshes the gate.
    updateBalance();
});

// Final formatting once the user is done typing — this is where a
// normally-typed value (never touched by the fix above) gets its
// trailing .toFixed(2) applied.
$(document).on('blur', '.paid-display', function () {
    const paidMagnitude = parseFloat($(this).val()) || 0;
    $(this).val(paidMagnitude.toFixed(currencyDecimals));
});


   // Event listeners for calculations - MODIFIED VERSION
$('#main_exchange_rate').on('input', calculateLocalAmount);
$('#round_off').on('input', function() {
    checkSubmitButton();
});

$('#main_doc_amount').on('input', function() {
    calculateLocalAmount(); // this already calls updateBalance()
});

    // Form submission
    $('#multiEmployeePayment').on('submit', function(e) {
        e.preventDefault();

        const roundOff = parseFloat($('#round_off').val()) || 0;
        const balanceAfterRoundOff = trueBalanceSigned - roundOff;
        const employeeIds = $('input[name="employee_id[]"]').map(function() {
            return $(this).val();
        }).get();

        if (employeeIds.length === 0) {
            alert('No employees selected. Please allocate employees first.');
            return false;
        }

        if (Math.abs(balanceAfterRoundOff) > 0.005) {
            alert(`Payment is not balanced. Remaining balance: ${Math.abs(balanceAfterRoundOff).toFixed(currencyDecimals)}`);
            return false;
        }

        // Validate paid amounts against each row's own outstanding (doc) amount.
        let allValid = true;
        $('.paid-display').each(function() {
            const $row = $(this).closest('tr');
            const paidMagnitude = parseFloat($(this).val()) || 0;
            const docAmount = parseFloat($row.find('.doc_amount').val()) || 0;

            if (paidMagnitude > docAmount + 0.01) {
                alert(`Paid amount (${paidMagnitude.toFixed(currencyDecimals)}) cannot exceed the outstanding amount (${docAmount.toFixed(currencyDecimals)}) for this invoice`);
                allValid = false;
                return false;
            }
        });

        if (!allValid) return false;

        // Snapshot before the real submit fires, so a server-side rejection
        // (see restoreFormDraft above) can bring the user back to exactly
        // where they left off instead of a blank form.
        saveFormDraft();

        // Prevent double submission (double-click / slow network) - disable immediately,
        // the backend also rejects a repeat of the same idempotency_token as a second line of defense.
        $('#submit_button').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Processing...');

        this.submit();
    });
});
</script>
@endsection