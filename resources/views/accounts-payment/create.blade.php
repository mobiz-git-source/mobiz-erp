@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
<!-- BUILD MARKER: create-blade-2026-09-13-r2 (paid-field type=text fix + UI refresh + table not scroll-capped).
     If you view-source on the live page and don't see this exact string, the browser or server is
     still serving an older copy — that's the thing to fix before re-testing anything else. -->
<style>
/* Compact, modern data-entry look for this form. Bootstrap 5 utility
   classes handle spacing/layout everywhere possible; only the pieces BS5
   has no equivalent for live here. */

.payment-card {
    border: 1px solid #e5e9f0;
    border-radius: 0.75rem;
    box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
}

.payment-card .card-header {
    background: #fff;
    border-bottom: 1px solid #e5e9f0;
    border-radius: 0.75rem 0.75rem 0 0 !important;
}

.section-label {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    color: #6b7280;
    text-transform: uppercase;
}

/* Remove the native up/down spinner arrows from all numeric amount fields
   (Exchange Rate, Doc/Local/Allocated/Balance Amount, VAT, Total) -- the
   arrows step by 1 by default, which is meaningless for currency values
   and just adds visual clutter next to fields that are mostly readonly
   anyway. Chrome/Safari/Edge (WebKit/Blink) and Firefox use different
   mechanisms, so both are needed. */
input[type="number"]::-webkit-outer-spin-button,
input[type="number"]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="number"] {
    -moz-appearance: textfield;
    appearance: textfield;
}

.ap-old-back {
    color: #6b7280;
    font-size: 1.3rem;
    line-height: 1;
    transition: color 0.15s ease;
}
.ap-old-back:hover { color: #111827; }

/* Party/account selection row */
.party-row .form-control {
    min-height: 42px;
}

/* This theme styles <select> via .form-control, not Bootstrap 5's newer
   .form-select — give selects here their own consistent, modern look
   (custom arrow, focus ring) rather than depending on a component class
   that isn't actually styled in this environment. */
select.form-control {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%23555' d='M4.427 6.427l3.396 3.396a.25.25 0 00.354 0l3.396-3.396A.25.25 0 0011.396 6H4.604a.25.25 0 00-.177.427z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.7rem center;
    background-size: 14px 14px;
    padding-right: 2.2rem;
}
select.form-control:focus {
    border-color: #86b7fe;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
}

/* Select2 (used for .gl_id / .account_gl_id) */
.select2-container--default .select2-results__option {
    text-align: left !important;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    text-align: left !important;
}
.select2-container {
    width: 100% !important;
}
.select2-dropdown {
    text-align: left;
}
.select2-selection__rendered {
    text-align: left !important;
    padding-left: 10px !important;
}
.party-row .select2-container .select2-selection--single {
    min-height: 42px;
    display: flex;
    align-items: center;
}

/* Invoice allocation table */
#paymentTableHeader {
    font-size: 0.85rem;
}
#paymentTableHeader th,
#paymentTableHeader td {
    padding: 0.4rem 0.5rem;
    vertical-align: middle;
}
#paymentTableHeader thead th {
    background: #f8f9fb;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: #6b7280;
    border-bottom: 2px solid #e5e9f0;
}
#paymentTableBody tr:hover {
    background-color: #f8faff;
}
#paymentTableBody td {
    vertical-align: middle;
}
.table-scroll-area {
    /* No max-height/overflow-y here on purpose: the table grows with
       however many invoices are loaded and the page scrolls normally,
       instead of being squeezed into a small internal scrollbox.
       overflow-x is still needed since the table has many narrow
       columns and table-layout:fixed. */
    overflow-x: auto;
    border: 1px solid #e5e9f0;
    border-radius: 0.5rem;
}

/* Dr/Cr badges — an unsigned figure with a small Dr/Cr badge instead of a
   raw +/- sign. DR = debt row (needs cash, e.g. a purchase invoice).
   CR = credit-type row (DebitNote/purchase_return/CreditNote — offsets
   cash needed rather than adding to it; see recalcMainBalance()'s netting
   logic). */
.badge-dr, .badge-cr, .paid-direction-badge {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 700;
    padding: 0.12rem 0.4rem;
    border-radius: 4px;
    letter-spacing: 0.03em;
    vertical-align: middle;
    flex-shrink: 0;
}
.badge-dr, .paid-direction-badge.badge-dr { background: #eef2ff; color: #4338ca; }
.badge-cr, .paid-direction-badge.badge-cr { background: #fef2f2; color: #b91c1c; }
.amount-figure {
    font-variant-numeric: tabular-nums;
    font-weight: 500;
}

/* Paid input: magnitude-only (min=0) with a fixed Dr/Cr direction badge —
   the user never types a sign. The actual signed value goes into a
   separate hidden .paid field. */
.paid-amount-wrap {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    justify-content: flex-end;
    width: 100%;
}
.paid-amount-input {
    text-align: right;
    font-variant-numeric: tabular-nums;
}

.summary-banner {
    border-radius: 0.5rem;
    padding: 0.65rem 1rem;
    font-size: 0.9rem;
}
</style>
<div class="main-panel mz-panel">
    <div class="content-wrapper">
        <div class="mz ap-form">
            <div class="mz-hero">
                <div><h1>New payment</h1><p>Pay a supplier's bills, refund a customer, or pay an expense</p></div>
                <div class="mz-right">
                    <a href="{{ route('accounts-payment.advance-allocation') }}" class="mz-hb"><i class="mdi mdi-swap-horizontal"></i> Allocate an advance</a>
                    @include('partials.back-link', ['url' => url('accounts-payment')])
                </div>
            </div>
            <div class="mz-card">
                <div class="ap-body">

               {{-- Server-side validation errors --}}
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

                    <form action="{{ route('accounts-payment.store') }}" method="POST" id="accountspayment" autocomplete="off">
                        @csrf 
                        <input type="hidden" name="idempotency_key" value="{{ \Str::uuid() }}">

<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
<input type="hidden" name="allocations_json" id="allocations_json" value="">


<script>
// Restores the invoice allocation table after a server-side rejection.
// Previously built from old('transaction_id')/old('paid') parallel flat
// arrays -- those fields no longer exist (see allocations_json above,
// which replaced them to avoid the max_input_vars ceiling), so this now
// decodes the single old('allocations_json') string instead. Same
// resulting lookup map, keyed by transaction_id, that the restoration
// logic further down already expects.
window.oldAllocations = {};
@if(!old('allocations_json') && !empty($prefill['allocations']))
    {{-- (2026-11-11) opened from a bill's Pay button: same restore path as after a rejected submit --}}
    window.oldAllocations = {!! json_encode((object) $prefill['allocations'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
@endif
@if(old('allocations_json'))
    (function () {
        try {
            var oldAllocRows = JSON.parse(@json(old('allocations_json')));
            oldAllocRows.forEach(function (row) {
                var tid = parseInt(row.transaction_id, 10);
                if (!isNaN(tid)) {
                    window.oldAllocations[tid] = parseFloat(row.paid) || 0;
                }
            });
        } catch (e) {
            console.warn('Could not parse old allocations_json:', e);
        }
    })();
@endif
</script>

<div class="ap-sec">Pay to</div>
<div class="row g-3 align-items-end party-row mb-1">
    <div class="col-md-3">
        <label class="form-label section-label">Type</label>
        <select class="form-control account_type" name="account_type" id="account_type">
        <option>Select</option>
        <option value="Customer" {{ old('account_type') == 'Customer' ? 'selected' : '' }}>Customer Refund</option>
        <option value="Supplier" {{ old('account_type', $prefill['account_type'] ?? null) == 'Supplier' ? 'selected' : '' }}>Supplier</option>
        <!-- <option value="Employee">Employee</option> -->
          <option value="Expense" {{ old('account_type') == 'Expense' ? 'selected' : '' }}>Expense</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label section-label">Party</label>
        <select class="form-control gl_id" id="gl_id" name="gl_id" style="width: 100%;" data-old-value="{{ old('gl_id', $prefill['gl_id'] ?? null) }}"></select>
    </div>
    <div class="col-md-3">
        <select class="form-control account_gl_id" name="account_head_id" style="width:100%; display:none;">
            <option value="">Select Account</option>
            @foreach($accountHead as $head)
                <option value="{{ $head->id }}">
                    {{ $head->Code }} - {{ $head->name }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 text-md-end allocation-btn"></div>
</div>


                        <div class="ap-sec">Payment details</div>
                        <div class="row g-3">
    <div class="col-6 col-md-3">
        <label for="payment_date" class="form-label">Date</label>
        <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ old('payment_date', date('Y-m-d')) }}" required>
    </div>

    <div class="col-6 col-md-3">
        <label class="form-label">Bank</label>
        <select class="form-control" name="bank_id" id="bank_id">
            <option value="">Select Bank</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}" data-type="{{ $bank->type }}" {{ old('bank_id') == $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-6 col-md-3">
        <label class="form-label">Payment Type</label>
        <select class="form-control" name="payment_type" id="payment_type" data-old-value="{{ old('payment_type') }}" required>
            <!-- Options will be populated based on bank selection -->
        </select>
    </div>

    <div class="col-6 col-md-3">
        <label class="form-label">Currency</label>
        <select class="form-control" name="currency_id" id="currency_id">
            @foreach ($currency as $cur)
                <option value="{{ $cur->id }}" 
                    data-default="{{ $cur->is_default == 'Yes' ? 'true' : 'false' }}"
                    {{ old('currency_id') ? (old('currency_id') == $cur->id ? 'selected' : '') : ($cur->is_default == 'Yes' ? 'selected' : '') }}>
                    {{ $cur->currency }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<div class="ap-sec">Amounts</div>
<div class="row g-3 align-items-end">
    <div class="col-6 col-md-2">
        <label class="form-label">Exchange Rate</label>
        <input type="number" class="form-control" name="main_exchange_rate" id="main_exchange_rate" step="any" value="{{ old('main_exchange_rate') }}">
    </div>

    <div class="col-6 col-md-2">
        <label class="form-label">Doc Amount</label>
        <input type="number" class="form-control" name="main_doc_amount" id="main_doc_amount" step="any" value="{{ old('main_doc_amount', $prefill['amount'] ?? null) }}" required>
    </div>

    <div class="col-6 col-md-2">
        <label class="form-label">Local Amount</label>
        <input type="number" class="form-control bg-light"  name="main_local_amount" id="main_local_amount" step="any" value="{{ old('main_local_amount') }}" readonly>
    </div>

     <div class="col-6 col-md-2 allocate-balance-columns">
        <label class="form-label">Allocated Amount</label>
        <input type="number" class="form-control bg-light"  name="main_allocate_amount" id="main_allocate_amount" readonly step="any" value="{{ old('main_allocate_amount') }}">
    </div>
      <div class="col-6 col-md-2 allocate-balance-columns">
        <label class="form-label">Balance Amount</label>
        <input type="number" class="form-control bg-light"  name="main_balance_amount" id="main_balance_amount" readonly step="any" value="{{ old('main_balance_amount') }}">
    </div>

    <!-- VAT and Total Amount (only show when "Expense" selected) -->
<div class="col-6 col-md-2 expense-only" style="display: none;">
    <label class="form-label" for="vat_amount">VAT Amount</label>
    <input type="number" class="form-control" name="vat_amount" id="vat_amount"  value="{{ old('vat_amount', 0) }}" step="any">
</div>

<div class="col-6 col-md-2 expense-only" style="display: none;">
    <label class="form-label" for="total_amount">Total Amount</label>
    <input type="number" class="form-control bg-light" name="total_amount" id="total_amount" readonly step="any" value="{{ old('total_amount') }}">
</div>
    <div class="col-6 col-md-2">
        <label for="round_off" class="form-label">Round Off</label>
        <input type="text" class="form-control" name="round_off" id="round_off" value="{{ old('round_off') }}" autocomplete="off" />
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label">Narration</label>
        {{-- (2026-11-14) narration keeps the browser's saved suggestions; the rest of the form has autocomplete off,
             so picking a saved narration no longer fills round off / amounts from that old entry --}}
        <input type="text" class="form-control" name="narration" value="{{ old('narration', $prefill['narration'] ?? null) }}" autocomplete="on">
    </div>
</div>

<!-- Cheque Fields -->
<div class="row g-3 mt-1" id="cheque_fields" style="display: none;">
    <div class="col-md-4">
        <label class="form-label">Cheque Date</label>
        <input type="date" class="form-control" name="cheque_date">
    </div>

    <div class="col-md-4">
        <label class="form-label">Cheque No</label>
        <input type="text" class="form-control" name="cheque_no">
    </div>

        <div class="col-md-4">
        <label class="form-label">Payee Name</label>
        <input type="text" class="form-control" name="payee_name">
    </div>
</div>

<!-- Transfer Fields -->
<div class="row g-3 mt-1" id="transfer_fields" style="display: none;">
    <div class="col-md-4">
        <label class="form-label">Transfer ID</label>
        <input type="text" class="form-control" name="transfer_id">
    </div>
</div>

<div class="mt-3" id="advance_amount_section" style="display: none;">
    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" value="1" id="advance_amount" name="is_advance">
        <label class="form-check-label" for="advance_amount">Advance Amount</label>
    </div>
</div>


  
                   

                        <div class="alert alert-warning summary-banner mt-4 mb-2" id="outstanding-total-banner" style="display:none;">
                            <strong>Total Outstanding (before selection):</strong>
                            <span id="outstanding-total-display" class="fw-bold fs-6">0.00</span>
                        </div>

                        <div class="alert alert-info summary-banner mb-2" id="allocation-total-banner" style="display:none;">
                            <strong id="allocation-total-label">Total Allocated:</strong>
                            <span id="allocation-total-display" class="fw-bold fs-6">0.00</span>
                        </div>

                        <div class="mb-3" id="invoiceSearchWrap" style="display:none; max-width:320px;">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="mdi mdi-magnify"></i></span>
                                <input type="text" id="invoiceSearchInput" class="form-control" placeholder="Search invoice no...">
                            </div>
                        </div>

                        <div class="table-scroll-area">
                            <table class="table table-hover align-middle mb-0" id="paymentTableHeader" width="100%" style="table-layout: fixed;">
                                <thead>
                                    <tr>
                         <th width="10%" style="text-align: left;">Date</th>
                        <th width="10%" style="text-align: left;">Invoice</th>
                           <th width="10%" style="text-align: left;">Currency</th>
                          <th width="5%" style="text-align: right;">Ex Rate</th>
                          <th width="8%" style="text-align: right;">Doc Amt</th>
                          <th width="8%" style="text-align: right;">Local Amt</th>
                          <th width="10%" style="text-align: right;">Paid</th>
                          <th width="10%" style="text-align: right;">Balance</th>
                          <th width="10%" style="text-align: left;">Reference</th>
                          <th width="19%" style="text-align: left;">Narration</th>
                                    </tr>
                                </thead>
                                <tbody id="paymentTableBody">
                                </tbody>
                               
                            </table>
                        </div>

                        <div class="ap-foot">
                            <a href="{{ url('accounts-payment') }}" class="btn btn-light border">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4" id="submit_button" disabled><i class="mdi mdi-content-save"></i> Save payment</button>
                        </div>
                    </form> 
                </div> 
            </div> 
        </div> 
    </div> 
</div> 

@endsection

@section('script')

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
// (2026-12-17) Round Off is a few fils: 1.00 or more is refused here (and by the server). PM8564 was saved with the
// amount (180) in Round Off and posted twice the payment.
(function () {
    const ro = document.getElementById('round_off');
    if (!ro) return;
    const tip = document.createElement('div');
    tip.className = 'invalid-feedback';
    tip.textContent = 'Round Off must be less than 1.00. The amount goes in Amount.';
    ro.after(tip);
    const bad = () => Math.abs(parseFloat(ro.value) || 0) >= 1;
    const show = () => ro.classList.toggle('is-invalid', bad());
    ro.addEventListener('input', show);
    ro.addEventListener('change', show);
    document.getElementById('accountspayment').addEventListener('submit', function (e) {
        if (!bad()) return;
        e.preventDefault(); e.stopImmediatePropagation();
        show(); ro.focus();
    }, true);
})();
window.apSubmitLabel = (document.getElementById('submit_button') || {}).innerHTML;
document.getElementById('accountspayment').addEventListener('submit', function (e) {
    // FIX: this line was literally the text "..." (a placeholder that was
    // never filled in) instead of real code -- submitButton was
    // referenced below without ever being declared, throwing
    // "ReferenceError: submitButton is not defined" on EVERY form
    // submission. Confirmed present in the original file, not introduced
    // by any recent change.
    let submitButton = document.getElementById('submit_button');
    submitButton.disabled = true;
    submitButton.innerHTML = 'Submitting...';
});
</script>
<script>
    function initEmployeeAccountSelect() {
    if (!$('.account_gl_id').hasClass('select2-hidden-accessible')) {
        $('.account_gl_id').select2({
            placeholder: 'Select Account',
            allowClear: true,
            width: '250px'
        });
    }
}

</script>
<script>
    $(document).ready(function () {
        // Handle account type change
        $('#account_type').on('change', function () {
            let selected = $(this).val();

            if (selected === 'Expense') {
                // Show VAT & Total Amount
                $('.expense-only').show();

                // Hide Allocated & Balance Amount
                $('.allocate-balance-columns').hide();
                 $('#submit_button').prop('disabled', false);
                 $('#allocation-total-banner').hide();
            } else {
                // Hide VAT & Total Amount
                $('.expense-only').hide();

                // Show Allocated & Balance Amount
                $('.allocate-balance-columns').show();

                // NEW: prominent running total right above the allocation
                // table -- label reflects what the amount actually means
                // for this account type, so it's obvious at a glance
                // rather than requiring the user to scroll up to the small
                // "Allocated Amount" field in the header row.
                $('#allocation-total-label').text(
                    selected === 'Customer' ? 'Amount to be Refunded:' : 'Total Allocated:'
                );
                $('#allocation-total-banner').show();
            }
        });

        // Auto-calculate total amount when main_local_amount or vat_amount changes
        function calculateTotal() {
            let mainAmount = parseFloat($('#main_local_amount').val()) || 0;
            let vatAmount = parseFloat($('#vat_amount').val()) || 0;
            $('#total_amount').val((mainAmount + vatAmount).toFixed(2));
        }

        $('#vat_amount, #main_local_amount,#main_doc_amount').on('input', calculateTotal);
    });
</script>

<script>
    function checkSubmitButtonStatus() {
        const balanceAmount = parseFloat($('#main_balance_amount').val()) || 0;
        const isAdvanceChecked = $('#advance_amount').is(':checked');
      
        
        if (balanceAmount === 0 || isAdvanceChecked ) {
            if(isAdvanceChecked)
        {
              $('#paymentTableBody').empty();
               $('#paymentTableHeader').hide();
                $('.allocation-btn').empty();
        }
       
            $('#submit_button').prop('disabled', false);
        } else {
             let types = $('#account_type').val();
             if (types === 'Expense') {
             $('#submit_button').prop('disabled', false);
                }
                else{
                   
            $('#submit_button').prop('disabled', true);
                }
        }
         let type = $('#account_type').val();

          if (type === 'Expense') {
             $('#submit_button').prop('disabled', false);
                }

    }

    $(document).ready(function () {
        // Check on page load
        checkSubmitButtonStatus();

        // Watch for changes
        $('#main_doc_amount').on('input', checkSubmitButtonStatus);
        $('#advance_amount').on('change', checkSubmitButtonStatus);
    
        
    });
</script>


<script>
  function updateExchangeRateAndLocalAmount() {
    const currencySelect = document.getElementById('currency_id');
    const selectedOption = currencySelect.options[currencySelect.selectedIndex];
    const currencyId = currencySelect.value;
    const isDefault = selectedOption.getAttribute('data-default') === 'true';
    const exchangeRateInput = document.getElementById('main_exchange_rate');

    if (isDefault) {
        exchangeRateInput.value = 1;
        exchangeRateInput.setAttribute('readonly', true);
        calculateLocalAmount();
    } else if (currencyId) {
        // Fetch exchange rate via AJAX
      $.ajax({
    url: `{{ url('get-currency-rate') }}/${currencyId}`,
    method: 'GET',
    success: function(response) {
        if (response.success) {
            exchangeRateInput.value = response.buying_rate;
        } else {
            exchangeRateInput.value = '';
            alert(response.message || 'Exchange rate not found.');
        }
        exchangeRateInput.removeAttribute('readonly');
        calculateLocalAmount();
    },
    error: function() {
        alert('Error fetching currency rate.');
        exchangeRateInput.value = '';
        calculateLocalAmount();
    }
});

    }
}


    function calculateLocalAmount() {
        const rate = parseFloat(document.getElementById('main_exchange_rate').value) || 0;
        const docAmount = parseFloat(document.getElementById('main_doc_amount').value) || 0;
        const localAmount = (rate * docAmount).toFixed(2);

        document.getElementById('main_local_amount').value = localAmount;
          document.getElementById('main_allocate_amount').value = 0;
         document.getElementById('main_balance_amount').value = localAmount;
    }

    // Attach listeners
    document.addEventListener('DOMContentLoaded', function() {
        updateExchangeRateAndLocalAmount(); // call once on page load

        document.getElementById('currency_id').addEventListener('change', updateExchangeRateAndLocalAmount);
        document.getElementById('main_exchange_rate').addEventListener('input', calculateLocalAmount);
        document.getElementById('main_doc_amount').addEventListener('input', calculateLocalAmount);
    });
</script>
<script>
 $(document).ready(function() {
    // Renders a signed amount as an unsigned figure + Dr/Cr badge instead of
    // a raw +/- sign — JS equivalent of the $drCr PHP closure on the
    // receipt-collection screen (new_blade.php), needed here because these
    // rows are built client-side from the get-*-invoices AJAX response, not
    // rendered server-side via a Blade loop directive. Convention matches
    // everywhere else in this app: negative = debt (DR, needs cash),
    // positive = credit-type (CR — DebitNote/purchase_return/CreditNote for
    // Supplier, or a Sales invoice for Customer/Employee where amount is
    // always positive so this always shows DR there, which is correct).
    function drCrHtml(value) {
        var v = parseFloat(value) || 0;
        var isCredit = v < 0;
        var badgeClass = isCredit ? 'badge-cr' : 'badge-dr';
        var badgeText = isCredit ? 'CR' : 'DR';
        return '<span class="amount-figure">' + Math.abs(v).toFixed(2) + '</span>'
             + '<span class="' + badgeClass + '">' + badgeText + '</span>';
    }

    $('.account_id').select2({
      
         allowClear: true,
           placeholder: "Select a Account",
    });
// FIX: consolidated -- this used to be a THIRD separate Select2
// initialization on .gl_id (allowClear, placeholder, width:'800px', plus
// a select2:open auto-focus handler). Combined with the two others found
// nearby (one already removed above, one further down), THREE competing
// .select2() calls were targeting the same single element. Since script
// blocks run in document order, THIS one likely won in practice (Select2
// no-ops if called again on an already-initialized element) -- meaning
// the auto-focus-on-open behavior below was probably the only piece of
// configuration actually reaching users, while the other two calls did
// nothing. All three are now merged into the single surviving
// initialization further down in this file, including this auto-focus
// handler, so the real, working behavior isn't lost -- just no longer
// split across three disconnected script blocks.
    
        // Add new row dynamically
    //     $('#add-row').click(function () {
    //     let newRow = `
    //         <tr>
    //             <td>
    //                 <select class="form-control account_id" name="account_id[]">
    //                     @foreach($accountHead as $head)
    //                         <option value="{{ $head->id }}">{{ $head->Code }} - {{ $head->name }}</option>
    //                     @endforeach
    //                 </select>
    //             </td>
    //             <td>
    //                 <select class="form-control gl_id" name="gl_id[]"></select>
    //             </td>
    //             <td></td>
    //             <td class="allocation-btn"></td>
    //             <td><button type="button" class="btn btn-danger remove-row">-</button></td>
    //         </tr>
    //     `;
    //     $('#table-body').append(newRow);
    // });
 
    // Remove a row
    $(document).on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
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

            // Restore the previously-selected payment type after a
            // server-side rejection -- see data-old-value on #payment_type.
            var oldPaymentType = $paymentType.data('old-value');
            if (oldPaymentType) {
                $paymentType.val(oldPaymentType);
            }
        });
        // Change event for account_id select
        $(document).on('change', '.account_type', function () {
    const accountType = $(this).val();

    if (accountType !== '') {
        $.ajax({
            url: "{{ url('get-gl-options') }}",
            method: "GET",
            data: { type: accountType },
            success: function (response) {
                let options = `<option value="">Select </option>`;
                response.forEach(item => {
                    options += `<option value="${item.id}">${item.name}</option>`;
                });
                $('.gl_id').html(options).trigger('change');
                // Restore the previously-selected party after a server-
                // side rejection -- see data-old-value on the #gl_id
                // element itself, set from old('gl_id') server-side.
                var oldGlId = $('#gl_id').data('old-value');
                if (oldGlId) {
                    $('.gl_id').val(oldGlId).trigger('change');

                    // NEW: if there's an allocation table to restore
                    // (window.oldAllocations non-empty), auto-click the
                    // Allocation button to reload the invoice list for
                    // this restored party -- the button's data-id/
                    // data-type were just updated synchronously by the
                    // .gl_id 'change' handler above (triggered on the
                    // same line), so a short delay lets that settle
                    // before the click fires, avoiding the exact
                    // "clicked before the button's own data was ready"
                    // pattern that caused the id=undefined bug fixed
                    // earlier.
                    // (2026-12-04) no extra click: choosing the party (the change just above) now loads its
                    // documents itself, and that load restores window.oldAllocations
                }
                // FIX: removed a redundant, nested second $.ajax call here
                // that only fired when type === 'Employee' -- it hit the
                // exact same endpoint and wrote the exact same .gl_id
                // element a second time, racing against THIS response.
                // Whichever of the two completed last would win, with no
                // guaranteed order -- a plausible source of "the party
                // list sometimes doesn't load" for ANY account type,
                // since even when the inner call didn't fire (every type
                // except Employee), its mere presence signals this
                // handler was never designed with a single, reliable
                // source of truth for populating this dropdown. The
                // outer call alone already handles every account type
                // identically (the data:{type:accountType} parameter is
                // generic), so nothing is lost by removing it -- added
                // .trigger('change') here (previously only on the now-
                // removed inner call) so dependent handlers still fire
                // correctly for every type, not just Employee.
            }
        });
    } else {
        $('.gl_id').html('<option value="">Select Party</option>');
    }
     let type = $('#account_type').val();

          if (type === 'Expense') {
             $('#submit_button').prop('disabled', false);
           $('#paymentTableHeader').hide();   // or .addClass('d-none')
                }
                else{
            //  $('#paymentTableHeader').show();
               $('#submit_button').prop('disabled', true);
                }

        //          if (type === 'Employee' || type === 'Supplier') {
        //     $('#advance_amount_section').show();
        // } else {
        //     $('#advance_amount_section').hide();
        //     $('#advance_amount').prop('checked', false); // Optionally uncheck
        // }
         if ( type === 'Supplier') {
            $('#advance_amount_section').show();
        } else {
            $('#advance_amount_section').hide();
            $('#advance_amount').prop('checked', false); // Optionally uncheck
        }
        
});
// Update allocation button when GL ID changes
$(document).on('change', '.gl_id', function() {
    const selectedOption = $(this).find(':selected'); // Get the selected option
    const selectedId = $(this).val();  // Get the selected GL ID
    // FIXED: this used to walk up to the nearest <tr>, from when this row
    // was a <table>/<tr>/<td> structure. The markup was rebuilt as a plain
    // Bootstrap row/col div layout, so .closest('tr') found nothing and
    // this silently no-opped — the button was being computed correctly but
    // never actually inserted anywhere. .party-row is the class on the
    // row div that now plays the same role.
    const allocationBtn = $(this).closest('.party-row').find('.allocation-btn');  // Find the allocation button
    const selectedType = selectedOption.data('type');
    let type = $('#account_type').val();
    // Update the allocation button with the new ID
    if (type === 'Employee' && $(this).val()) {
        // Show account GL only AFTER employee is selected
        $('.account_gl_id').show();
    } else {
        $('.account_gl_id').hide().val(null).trigger('change');
    }
  if (type !== 'Expense') {
    allocationBtn.html(`
        <button type="button" class="btn btn-primary allocation-btn" data-id="${selectedId}" data-type="${selectedType}">Allocation</button>
    `);
    // (2026-12-04) choosing the supplier / customer / employee loads its open documents straight away (it waited
    // for a click on Allocation; the button stays, to load them again)
    if (selectedId) allocationBtn.find('button.allocation-btn').trigger('click');
    }
    else{
          $('.allocation-btn').empty();
    }
});
     // Handle allocation button click
     $(document).on('click', '.allocation-btn', function () {
  const $btn = $(this);
    if ($btn.prop('disabled')) return;

    let type = $('#account_type').val();
    let id = $(this).data('id');

    // FIX (confirmed via console log): this handler was observed firing
    // TWICE for what should be a single click -- once with a valid id,
    // once with id=undefined. The $btn.prop('disabled') guard above only
    // protects against a second click on the SAME button element; it
    // does nothing if the button gets re-rendered (a fresh element) in
    // between, which loses that disabled flag. Whatever the exact cause,
    // an invocation with no real id should NEVER be allowed to proceed --
    // it can only ever return empty data, and if that empty response
    // happens to land after a valid one already populated the table
    // correctly, it silently wipes out real data (including
    // window.currentOutstandingTotal, resetting the very check meant to
    // prevent over-refunding).
    if (id === undefined || id === null || id === '' || id === 'undefined') {
        console.warn('Allocation button clicked with invalid id, ignoring:', id);
        return;
    }

    $btn.prop('disabled', true); // Disable button
          let amount = $('#main_doc_amount').val();

    //     if (!amount || parseFloat(amount) === 0) {
    // $('#paymentTableHeader').hide();
    // $('#paymentTableBody').empty();
    //     alert('First enter Amount');
    //       $btn.prop('disabled', false); // Re-enable button
    //     return; // Stop further execution
    //         }   

           $('#paymentTableHeader').show();
        $('#paymentTableBody').empty();
        $('#outstanding-total-banner').hide();
        $('#invoiceSearchInput').val('');
        $('#invoiceSearchWrap').hide();
      
        let selectid = $('#gl_id').val();
        console.log(`Type: ${type}, ID: ${id}`);
if (type === 'Supplier') {
    url = '{{ url("/get-supplier-invoices") }}/';
} else if (type === 'Customer') {
    url = '{{ url("/get-customer-invoices") }}/';
} else if (type === 'Employee') {
    url = '{{ url("/get-employee-invoices") }}/';
}
        // (2026-12-04) only the latest load may fill the table (choosing another party quickly, or a restore, must
        // not leave the rows of two loads one after the other)
        const allocSeq = (window._allocSeq = (window._allocSeq || 0) + 1);
        $.ajax({
            url: url + id,
            type: 'GET',
            success: function (data) {
              if (allocSeq !== window._allocSeq) return;
              console.log(data); 

                // NEW: total outstanding across EVERY invoice just loaded,
                // shown BEFORE the user selects/checks anything -- lets
                // them see the full pool they're choosing from, distinct
                // from the "Amount to be Refunded"/"Total Allocated"
                // banner below it, which only reflects what's currently
                // checked.
                //
                // BUG FIX (confirmed live): was Math.abs() INSIDE the
                // reduce, on each row individually -- summing every row's
                // magnitude regardless of sign (DR rows adding, CR rows
                // ALSO adding instead of subtracting). That's wrong: DR and
                // CR rows must net against each other first, exactly like
                // window.recalcMainBalance() already does correctly for
                // the "Amount to be Refunded" banner below. Confirmed:
                // summing magnitudes gave 47,090.00; netting first gives
                // the correct 8,390.00 (DR total 19,350 minus CR total
                // 27,740). abs() now only wraps the FINAL net total, for
                // display magnitude -- not each term.
                let outstandingTotal = data.reduce(function (sum, item) {
                    return sum + ((item.amount || 0) - (item.paid || 0));
                }, 0);
                outstandingTotal = Math.abs(outstandingTotal);
                // Stored globally (window-scoped, same pattern as
                // window.recalcMainBalance itself) so the allocation-total
                // guard below -- and the final submit-time guard -- can
                // check against it regardless of which script block they
                // run in.
                window.currentOutstandingTotal = outstandingTotal;
                if (data.length > 0) {
                    $('#outstanding-total-display').text(outstandingTotal.toFixed(2));
                    $('#outstanding-total-banner').show();
                    $('#invoiceSearchWrap').show();
                } else {
                    $('#outstanding-total-banner').hide();
                    $('#invoiceSearchWrap').hide();
                    window.currentOutstandingTotal = 0;
                }

                data.forEach(function (item) {
                  
                    $('#paymentTableBody').append(`
                       <tr>
                  <td  width="10%" style="text-align: left;">
        <input type="hidden" class="form-control form-control-sm invoice_date" value="${item.invoice_date}" step="any" style="text-align: right;" readonly  />
        ${item.invoice_date_display ? item.invoice_date_display : item.invoice_date}
    </td>         
    <td width="10%" style="text-align: left;">
        <input type="hidden" class="form-control form-control-sm transaction_id" value="${item.id}" />
        ${item.invoice_no}
    </td>
    <td  width="10%">
    
     <select class="form-control" id="currency" disabled>

            @foreach ($currency as $cur)
                <option value="{{ $cur->id }}" 
                    data-default="{{ $cur->is_default == 'Yes' ? 'true' : 'false' }}"
                    {{ $cur->is_default == 'Yes' ? 'selected' : '' }}>
                    {{ $cur->currency }}
                </option>
            @endforeach
        </select>
    </td>
    <td  width="5%" style="text-align: right;">
        <input type="hidden" class="form-control form-control-sm exchange_rate" value="1" step="any" style="text-align: right;" readonly  />1
    </td>
  <td width="8%" style="text-align: right;">
    <input type="hidden" class="form-control form-control-sm doc_amount" step="any" value="${Math.round((item.amount - item.paid + Number.EPSILON) * 100) / 100}" style="text-align: right;" readonly/>
    ${drCrHtml(item.amount - item.paid)}
</td>
<td width="8%" style="text-align: right;">
    <input type="hidden" class="form-control form-control-sm local_amount" step="any" value="${Math.round((item.amount - item.paid + Number.EPSILON) * 100) / 100}" style="text-align: right;" readonly />
    ${drCrHtml(item.amount - item.paid)}
</td>
    <td width="12%" style="text-align: right;">
        <!-- Magnitude-only input (min=0) with a fixed Dr/Cr direction badge —
             same UX as Collected Amount on the receipt screen: the user never
             types a sign. Badge direction matches new_blade.php's convention
             exactly: Accounts Payable is a credit-normal liability account,
             so a row that INCREASES what's owed (a purchase invoice, negative
             amount) shows CR, and a row that DECREASES it (DebitNote/
             purchase_return/CreditNote, positive amount) shows DR — the
             double-entry direction that actually clears/reduces the payable.
             The badge never changes regardless of what's typed. The real
             SIGNED value that gets submitted lives in the hidden .paid field
             below, written by syncPaidAmount() on every keystroke, and its
             sign always matches this row's own original amount sign (see
             data-direction), same "paid sign follows invoice sign" rule used
             throughout AccountsPaymentsController.php. -->
        <input class="invoice-amount-sign" type="hidden" value="${item.amount}" />
        <div class="paid-amount-wrap">
            <span class="${item.amount < 0 ? 'badge-cr' : 'badge-dr'} paid-direction-badge">${item.amount < 0 ? 'CR' : 'DR'}</span>
            <input type="text" inputmode="decimal" class="form-control form-control-sm paid-amount-input" min="0" step="any" value="0" data-direction="${item.amount < 0 ? '-1' : '1'}" style="text-align: right;" />
            <input type="hidden" class="paid" step="any" value="0" />
        </div>
        <div class="paid-limit-warning" style="display:none; color:#b3261e; font-size:11px; text-align:right;"></div>
    </td>
    <td  width="10%">
        <input type="text" class="form-control form-control-sm balance" step="any" style="text-align: right;" readonly/>
    </td>
     <td  width="10%" style="text-align: left;">
        <input type="hidden" class="form-control form-control-sm reference" step="any" style="text-align: left;" value="${item.reference}" readonly/>
        ${item.reference ? item.reference : ''}
    </td>
     <td  width="19%" style="text-align: left;">
        <input type="hidden"  class="form-control form-control-sm invnarration" step="any" style="text-align: left;" value="${item.narration}" readonly/>
        ${item.narration ? item.narration : ''}
    </td>
</tr>
                    `);
                });

                // FIX: .balance (and .paid) previously stayed blank until
                // the user actually clicked/typed into a row's paid input
                // -- syncPaidAmount() (defined below, hoisted since it's a
                // function declaration in this same scope) was ONLY ever
                // called from that input's own keyup/change/blur handlers,
                // never at row-creation time. Running it once here for
                // every row immediately after the table is built
                // initializes Balance to the row's full remaining amount
                // (magnitude=0 -> balance = rowRemaining - 0) right away,
                // matching what the user sees for every OTHER read-only
                // column (Doc Amt, Local Amt) which populate immediately.
                document.querySelectorAll('#paymentTableBody .paid-amount-input').forEach(function (el) {
                    syncPaidAmount(el, false);
                });

                // NEW: restore any previously-entered allocation amounts
                // (from window.oldAllocations, built server-side via
                // old('transaction_id')/old('paid')) now that every row
                // exists and has its baseline Balance/Paid already
                // initialized above. Matches by each row's own
                // .transaction_id hidden input (value="${item.id}"),
                // NOT by position/index -- the invoice list order isn't
                // guaranteed to match the order the user originally
                // checked things in.
                if (window.oldAllocations && Object.keys(window.oldAllocations).length > 0) {
                    document.querySelectorAll('#paymentTableBody tr').forEach(function (row) {
                        var $row = $(row);
                        var tid = parseInt($row.find('.transaction_id').val(), 10);
                        if (window.oldAllocations.hasOwnProperty(tid)) {
                            var oldPaid = window.oldAllocations[tid];
                            if (oldPaid && oldPaid !== 0) {
                                var $paidInput = $row.find('.paid-amount-input');
                                // .paid-amount-input is magnitude-only (see
                                // the comment on data-direction where this
                                // field is defined) -- the sign lives in
                                // the hidden .paid field, restored via
                                // syncPaidAmount() below matching this
                                // row's own direction, same as normal typing.
                                $paidInput.val(Math.abs(oldPaid));
                                syncPaidAmount($paidInput[0], false);
                            }
                        }
                    });
                    // Refresh the header-level totals (Allocated Amount,
                    // Balance Amount, the "Amount to be Refunded" banner)
                    // now that rows have real restored values instead of
                    // the all-zero baseline.
                    if (typeof window.recalcMainBalance === 'function') {
                        window.recalcMainBalance();
                    }
                    // FIX: recalcMainBalance() alone never re-enables the
                    // submit button -- it only ever disables it (for the
                    // outstanding-total guard above). The real
                    // .paid-amount-input keyup/change handler always calls
                    // THREE functions together (syncPaidAmount,
                    // recalcMainBalance, checkSubmitButtonStatus) -- this
                    // restoration path was missing the third one, which is
                    // the one that actually evaluates whether the
                    // restored state is valid and flips the button back
                    // on. Without it, the button stays stuck disabled
                    // (its default HTML state) even after everything else
                    // is correctly restored.
                    if (typeof window.checkSubmitButtonStatus === 'function') {
                        window.checkSubmitButtonStatus();
                    }
                }
            }
        });
    });
    $(document).on('keyup', '.exchange_rate, .doc_amount', function(){
    
        var exchangeRate = $(this).closest('tr').find('.exchange_rate').val();
        var docAmount = $(this).closest('tr').find('.doc_amount').val();
        var localAmount = exchangeRate * docAmount;
        ;
        $(this).closest('tr').find('.local_amount').val(localAmount.toFixed(2));
     
       
    });

    // Same pattern as syncCollectedAmount() on the receipt-collection screen:
    // reads the typed MAGNITUDE from the visible input, clamps it to this
    // row's own remaining balance, and writes the correctly-SIGNED value
    // into the hidden .paid field (what actually gets submitted/summed).
    // The direction badge next to the input is fixed per row and never
    // changes — the user only ever types "how much", never a sign.
    function syncPaidAmount(input, isBlur) {
        var $input = $(input);
        var $row = $input.closest('tr');
        var direction = parseFloat($input.data('direction')) || 1;
        var localAmount = parseFloat($row.find('.local_amount').val()) || 0;
        var rowRemaining = Math.abs(localAmount);

        // ROOT CAUSE FIX: this field used to be <input type="number">.
        // Confirmed on a real submission (NETWORK INTERNATIONAL LLC /
        // PI4348, 2026-09-12): the user visibly typed 51.45 into this box,
        // but EVERY row's hidden .paid field posted to the server as
        // 0.00 -- not just this one. type="number"'s value parsing is
        // locale-dependent in some browsers/OS regional settings (e.g. a
        // system expecting a comma decimal separator): the box can keep
        // showing exactly what was typed while element.value silently
        // returns "" because it doesn't parse as a number under that
        // locale's rules. parseFloat("") is NaN, and this function already
        // treated NaN as 0 -- reproducing precisely that symptom with zero
        // visible error. Now a plain text input (see data-direction
        // element above), so parsing is fully in our control: normalize a
        // comma decimal separator to a period and strip anything that
        // isn't a digit, period, or leading minus before parsing, rather
        // than trusting the browser's native (and here, locale-dependent)
        // number parsing at all.
        var rawVal = String($input.val() || '').trim();
        rawVal = rawVal.replace(',', '.').replace(/[^0-9.\-]/g, '');
        var magnitude = parseFloat(rawVal);
        if (isNaN(magnitude) || magnitude < 0) magnitude = 0;

        // GUARD: no client-side check stopped a user typing a paid amount
        // bigger than this row's own remaining balance.
        // FIXED (2026-09-12): this used to run — and alert() — on every
        // single keystroke (bound to keyup/change, not just blur), so
        // typing a number past the limit digit-by-digit (e.g. "600" over a
        // 51.45 remaining) fired a BLOCKING alert() repeatedly while still
        // mid-type. alert() halts JS execution and steals focus; reported
        // symptom was that OTHER rows' already-entered Paid values were
        // wiped out entirely when this fired. Now: (a) the over-limit
        // check and any visible feedback only happen on blur, once the
        // user has actually finished editing this field, not on every
        // keystroke; (b) the blocking alert() is replaced with a small
        // inline warning next to the field (see $warning below) that never
        // steals focus or halts execution, removing the likely mechanism
        // for the corruption entirely, not just reducing how often it can
        // happen.
        var $warning = $row.find('.paid-limit-warning');
        var magnitudeCents = Math.round(magnitude * 100);
        var rowRemainingCents = Math.round(rowRemaining * 100);
        var overLimit = magnitudeCents > rowRemainingCents;

        if (isBlur && overLimit) {
            magnitude = rowRemaining;
            $warning.text('Reduced to remaining balance ' + rowRemaining.toFixed(2) + '.').show();
        } else if (!overLimit) {
            $warning.hide().text('');
        }
        // While actively typing (not blur) and over the limit: leave the
        // warning as-is (don't spam it on every keystroke) and don't
        // rewrite the box the user is still editing — just let the running
        // totals below reflect the clamped magnitude so they stay accurate.
        var effectiveMagnitude = overLimit ? Math.min(magnitude, rowRemaining) : magnitude;

        if (isBlur) {
            $input.val(magnitude === 0 ? '0' : magnitude.toFixed(2));
        }

        $row.find('.paid').val((effectiveMagnitude * direction).toFixed(2));
        $row.find('.balance').val((rowRemaining - effectiveMagnitude).toFixed(2));
    }

    // Invoice search/filter -- purely visual: hides rows whose Invoice
    // column doesn't match, doesn't touch any .paid/.transaction_id values,
    // so a hidden row's already-entered Paid amount still submits normally
    // and still counts toward Total Allocated/Balance.
    $(document).on('input', '#invoiceSearchInput', function () {
        var term = $(this).val().trim().toLowerCase();
        $('#paymentTableBody tr').each(function () {
            if (!term) {
                $(this).show();
                return;
            }
            var invoiceText = $(this).find('td').eq(1).text().trim().toLowerCase();
            $(this).toggle(invoiceText.indexOf(term) !== -1);
        });
    });

    $(document).on('keyup change', '.paid-amount-input', function () {
        syncPaidAmount(this, false);
        recalcMainBalance();
        checkSubmitButtonStatus();
    });
    $(document).on('blur', '.paid-amount-input', function () {
        syncPaidAmount(this, true);
        recalcMainBalance();
        checkSubmitButtonStatus();
    });

    // Click a Paid input to auto-fill the full remaining balance (magnitude
    // only — the fixed direction badge already shows Dr/Cr).
    $(document).on('click', '.paid-amount-input', function () {
        var $row = $(this).closest('tr');
        var localAmount = parseFloat($row.find('.local_amount').val()) || 0;
        $(this).val(Math.abs(localAmount).toFixed(2));
        syncPaidAmount(this, true);
        recalcMainBalance();
        checkSubmitButtonStatus();
    });

    // Prevent arrow keys / scroll wheel from silently changing values —
    // same protections as the receipt screen's Collected Amount input.
    $(document).on('keydown', '.paid-amount-input', function (e) {
        if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
            e.preventDefault();
        }
    });
    $(document).on('wheel', '.paid-amount-input', function () {
        $(this).blur();
    });

    // Sums the hidden SIGNED .paid fields directly — much simpler than
    // deriving sign from local_amount, now that the sign is baked in at
    // write-time by syncPaidAmount() above (same as the receipt screen's
    // calculateAmounts(), which sums .collected-amount the same way).
    // Consolidated here so the .paid-amount-input handlers, the
    // #main_doc_amount handler, and the #round_off handler all use the
    // exact same formula — previously each had its own slightly different
    // (and, for round_off, WRONG-SIGN) copy of this calculation.
    // Attached to window — called from a DIFFERENT <script> block below
    // (the #round_off handler), which can't see a plain locally-scoped
    // function declared inside this $(document).ready closure.
    window.recalcMainBalance = function() {
        let mainLocalAmount = parseFloat($('#main_local_amount').val()) || 0;
        let roundOff = parseFloat($('#round_off').val()) || 0;
        let total = 0.00;
        document.querySelectorAll('.paid').forEach(function (input) {
            // Credit-type rows (DebitNote/purchase_return/CreditNote) carry
            // a positive signed value here, which SUBTRACTS from total —
            // confirmed concretely: PI0065 needs 210, DXBDN0009 offers 105
            // credit, real cash needed is 210-105=105, not 315.
            total += parseFloat(input.value) || 0;
        });
        total = -total; // debt rows are negative in the hidden field; cash needed is the positive magnitude of what's been applied

        // FIXED: was `total + mainLocalAmount - roundOff` everywhere in this
        // file — round_off was being SUBTRACTED from the amount side instead
        // of ADDED, and total was being ADDED instead of SUBTRACTED. Per the
        // stated invariant (amount + round_off == allocations), the correct
        // check is (amount + roundOff) - total == 0.

        let balanceAmount = (mainLocalAmount + roundOff) - total;

        $('#main_allocate_amount').val(total.toFixed(2));
        $('#main_balance_amount').val(balanceAmount.toFixed(2));

        // Mirrors the exact same `total` this function already computes --
        // no separate calculation, so this can never drift from
        // #main_allocate_amount's own value.
        $('#allocation-total-display').text(total.toFixed(2));

        // NEW: the selected total must never exceed the TRUE net
        // outstanding (window.currentOutstandingTotal, computed once when
        // the invoices load -- see the AJAX success handler above). This
        // is a DIFFERENT check from the balanceAmount one below (which
        // only compares against what the user typed into Doc/Local
        // Amount) -- it's needed because per-row caps alone don't prevent
        // over-allocation: a user could select only debit-type rows,
        // ignoring credit-type ones that would offset them, and reach a
        // selected total far above the true net balance even though every
        // individual row's own cap was respected.
        let outstandingLimit = window.currentOutstandingTotal || 0;
        let totalCents = Math.round(Math.abs(total) * 100);
        let outstandingLimitCents = Math.round(outstandingLimit * 100);
        if (totalCents > outstandingLimitCents) {
            $('#allocation-total-banner').addClass('is-invalid').css('background', '#fdecea').css('border-color', '#f5b5ae');
            $('#allocation-total-warning').remove();
            $('#allocation-total-banner').append(
                '<div id="allocation-total-warning" style="color:#b3261e; font-size:13px; margin-top:4px;">' +
                'Exceeds the total outstanding balance (' + outstandingLimit.toFixed(2) + ') by ' + ((totalCents - outstandingLimitCents) / 100).toFixed(2) +
                '. You will be asked to confirm before it is saved (e.g. an amount partly allocated now and deducted over the coming months).' +
                '</div>'
            );
            // (2026-11-14) warn + confirm on submit instead of blocking
            window.outstandingExceeded = true;
        } else {
            $('#allocation-total-banner').removeClass('is-invalid').css('background', '#f0f4f8').css('border-color', '#d0dbe5');
            $('#allocation-total-warning').remove();
            window.outstandingExceeded = false;
        }

        // Over-allocation is now impossible to reach via normal typing
        // (the per-row guard above caps each row), but the aggregate could
        // still exceed amount+roundOff if a row's own "remaining" figure is
        // stale (e.g. two tabs open). Surface it rather than just silently
        // leaving Submit disabled with no explanation.
        // ZERO TOLERANCE: was `< -0.01`, which missed a genuine 1-cent
        // over-allocation. Cents-rounding here guards only against JS
        // binary float noise, not against any real over-allocation.
        let balanceAmountCents = Math.round(balanceAmount * 100);
        if (balanceAmountCents < 0) {
            $('#main_balance_amount').addClass('is-invalid');
        } else {
            $('#main_balance_amount').removeClass('is-invalid');
        }

        return balanceAmount;
    }

    // FINAL GUARD: runs regardless of the submit button's current enabled/
    // disabled state, since that gets toggled from many places in this
    // file (7+ locations) and any one of them could re-enable it after
    // recalcMainBalance()'s own check above ran. This is the actual hard
    // block -- "it should not allow" a refund/payment exceeding the true
    // net outstanding, enforced at the one point that can't be bypassed
    // by some other handler's timing.
    $('#accountspayment').on('submit', function (e) {
        // Always mint a brand-new idempotency token at the moment of actual
        // submission, rather than trusting the one Blade baked into the
        // page at render time. That server-rendered UUID only changes on a
        // genuine fresh page load -- if this page was restored from the
        // browser's back/forward cache (bfcache), reloaded from a stale
        // tab, or the user is retrying after an earlier failed attempt
        // without a hard refresh, the hidden field can still hold a token
        // a PAST request already consumed. Once that happens, every retry
        // silently short-circuits server-side with a "duplicate request
        // ignored" message and creates nothing -- with no visible error,
        // it looks exactly like a successful, empty submit. Generating a
        // fresh token right here removes the dependency on page-load
        // timing entirely.
        var freshToken = (window.crypto && window.crypto.randomUUID)
            ? window.crypto.randomUUID()
            : (Date.now().toString(36) + Math.random().toString(36).slice(2));
        var $tokenField = $(this).find('input[name="idempotency_token"]');
        if ($tokenField.length) {
            $tokenField.val(freshToken);
        }

        // ROBUST FIX: serialize the whole allocation table into ONE JSON
        // field instead of relying on the ~10 separate name="x[]" fields
        // per row that used to get submitted. Those flat arrays made the
        // total POST field count scale directly with the number of
        // invoice rows (10 x N) -- with enough rows that silently exceeds
        // PHP's max_input_vars ceiling, and PHP truncates everything past
        // that limit before Laravel ever sees it, with zero indication
        // anything was dropped. A single JSON string is exactly ONE field
        // no matter how many rows exist, so this can't recur as the
        // invoice list grows. The per-row inputs keep their classes (used
        // by all the existing calculation/sync logic) but no longer have
        // name= attributes, so they no longer count toward that limit at
        // all -- this field is now the only thing carrying the data.
        var allocations = [];
        document.querySelectorAll('#paymentTableBody tr').forEach(function (row) {
            var $row = $(row);
            allocations.push({
                transaction_id: $row.find('.transaction_id').val() || null,
                currancy: $row.find('#currency, .currancy').val() || null,
                exchange_rate: $row.find('.exchange_rate').val() || null,
                doc_amount: $row.find('.doc_amount').val() || null,
                local_amount: $row.find('.local_amount').val() || null,
                paid: $row.find('.paid').val() || '0',
                balance: $row.find('.balance').val() || null
            });
        });
        $('#allocations_json').val(JSON.stringify(allocations));

        // TEMP DIAGNOSTIC: dump the exact transaction_id[]/paid[] pairs the
        // DOM currently holds, PLUS what the browser's own FormData API
        // would actually serialize for this submission -- captured at the
        // earliest possible point in the submit sequence (this handler is
        // registered before the other two 'submit' listeners in this file),
        // so nothing later in the chain has had a chance to touch the
        // fields yet. Comparing the two tells us whether the bug is
        // client-side (DOM already wrong here) or something altering the
        // request after this point (DOM right here, but wrong on arrival
        // at the server).
        (function () {
            var domPairs = [];
            document.querySelectorAll('#paymentTableBody tr').forEach(function (row) {
                var tid = row.querySelector('.transaction_id') ? row.querySelector('.transaction_id').value : null;
                var paidEl = row.querySelector('.paid');
                var visibleEl = row.querySelector('.paid-amount-input');
                domPairs.push({
                    transaction_id: tid,
                    hidden_paid_value: paidEl ? paidEl.value : null,
                    visible_input_value: visibleEl ? visibleEl.value : null
                });
            });
            console.log('[PAID DEBUG] DOM state at submit time:');
            console.table(domPairs);

            try {
                var fd = new FormData(this);
                var totalFieldCount = Array.from(fd.keys()).length;
                var allocJson = fd.get('allocations_json');
                var parsedAlloc = [];
                try { parsedAlloc = JSON.parse(allocJson || '[]'); } catch (parseErr) { /* leave empty */ }
                var nonZero = parsedAlloc.filter(function (r) { return parseFloat(r.paid) !== 0; });
                console.log('[PAID DEBUG] Total raw POST field count (should stay ~constant regardless of row count now):', totalFieldCount);
                console.log('[PAID DEBUG] allocations_json row count:', parsedAlloc.length);
                console.log('[PAID DEBUG] allocations_json non-zero paid rows:', nonZero);
            } catch (err) {
                console.warn('[PAID DEBUG] Could not build FormData for comparison:', err);
            }
        }).call(this);

        if (window.outstandingExceeded) {
            // (2026-11-14) allowed after confirmation: e.g. only part of an advance / reimbursement
            // is allocated now and the rest is deducted over the coming months
            var lim = window.currentOutstandingTotal || 0;
            var sel = parseFloat(($('#allocation-total-display').text() || '0').replace(/,/g, '')) || 0;
            var ok = window.confirm('The selected allocation (' + sel.toFixed(2) + ') is more than the total outstanding balance (' + lim.toFixed(2) + ').\n\nDo you want to proceed?');
            if (!ok) {
                e.preventDefault();
                e.stopImmediatePropagation();
                // other submit handlers already switched the button to "Submitting..." - put it back
                setTimeout(function () { var b = document.getElementById('submit_button'); if (b) { b.disabled = false; b.innerHTML = window.apSubmitLabel || 'Submit'; } }, 0);
                return false;
            }
            // confirmed: tell the server the user accepted the over-allocation
            if (!document.getElementById('allow_over_allocation')) {
                $('<input>', { type: 'hidden', name: 'allow_over_allocation', id: 'allow_over_allocation', value: '1' }).appendTo('#accountspayment');
            }
        } else {
            $('#allow_over_allocation').remove();
        }
    });

    $('#main_doc_amount').on('input', function () {
    // FIXED: was reading #main_doc_amount into a variable treated as the
    // LOCAL amount, and subtracting round_off instead of adding it — see
    // recalcMainBalance() above for the corrected, single source-of-truth
    // formula now used everywhere. This handler just needs to trigger a
    // recalc after calculateLocalAmount() (bound to the same event,
    // registered earlier) has refreshed #main_local_amount.
    recalcMainBalance();

        let balance = parseFloat($('#main_balance_amount').val() || 0);


if (!isNaN(balance) && balance === 0) {
    $('#submit_button').prop('disabled', false);
} else {
     let types = $('#account_type').val();
             if (types === 'Expense') {
             $('#submit_button').prop('disabled', false);
                }
                else{
    $('#submit_button').prop('disabled', true);
                }
}

         });
    });

   
// FIX: removed a duplicate, incomplete Select2 initialization that used
// to sit here ($('.gl_id').select2({width:'resolve'})) -- it wasn't even
// wrapped in $(document).ready(), had no placeholder/allowClear options,
// and initialized the SAME element a second time alongside the properly-
// configured call further down (inside $(document).ready(), with
// placeholder/allowClear). Calling .select2() twice on the same element
// without destroying the first instance leaves it in an inconsistent
// state -- a very plausible reason updating .gl_id's underlying options
// (via the AJAX success handler above) didn't reliably refresh what
// Select2 actually displayed to the user.


   document.getElementById('accountspayment').addEventListener('submit', function (e) {
    let mainDocAmount = parseFloat(document.getElementById('main_doc_amount').value) || 0;
    
    if (mainDocAmount === 0) {
        e.preventDefault(); // stop form from submitting
        alert('Please enter Document Amount before submitting.');
        return false;
    }
        let submitButton = document.getElementById('submit_button');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const paymentType = document.getElementById("payment_type");
    const chequeFields = document.getElementById("cheque_fields");
    const transferFields = document.getElementById("transfer_fields");
    // const bankField = document.getElementById("bank_field");

    function toggleFields() {
        const selectedValue = paymentType.value;

        chequeFields.style.display = selectedValue === "Cheque" ? "block" : "none";
        transferFields.style.display = selectedValue === "Transfer" ? "block" : "none";
        // bankField.style.display = (selectedValue === "Cheque" || selectedValue === "Transfer") ? "block" : "none";
    }

    paymentType.addEventListener("change", toggleFields);

    // Initial call in case the form is loaded with a preselected value
    toggleFields();
});
</script>
<script>
    $(document).ready(function() {
        $('.gl_id').select2({
            placeholder: 'Select Party',
            allowClear: true,
            width: 'resolve' // merged from removed duplicates -- was inconsistently '800px' in one, 'resolve' in another; 'resolve' adapts to the container rather than a fixed pixel width, so this may look slightly different than whichever duplicate happened to be winning before. Flag if a fixed width is actually wanted instead.
        }).on('select2:open', () => {
            // Merged from a removed duplicate initialization -- the search
            // input is only added to the DOM once the dropdown opens, so
            // wait for that event, then focus it.
            setTimeout(() => {
                document.querySelector('.select2-container--open .select2-search__field')?.focus();
            }, 0);
        });
        
    });
</script>

<script>
$(function () {
    $('#paymentTableHeader').hide();   // hide header on page load
      $('#submit_button').prop('disabled', true);
});
</script>
<script>
    $(document).ready(function () {


$('#round_off').on('keyup change', function () {
    // FIXED: was `(amount + allocated_amount) - roundOff` — same wrong-side
    // round_off bug as the .paid handlers, now using the single corrected
    // recalcMainBalance() (amount + roundOff - total) instead of its own
    // separate, inconsistent copy of this formula.
    recalcMainBalance();

    let balance = parseFloat($('#main_balance_amount').val() || 0);


if (!isNaN(balance) && balance === 0) {
    $('#submit_button').prop('disabled', false);
} else {
     let types = $('#account_type').val();
             if (types === 'Expense') {
             $('#submit_button').prop('disabled', false);
                }
                else{
    $('#submit_button').prop('disabled', true);
                }
}
});
});

// NEW: restores the account_type -> gl_id and bank_id -> payment_type
// cascading selections after a server-side rejection (e.g. "Missing Gl
// Link: Advance from Customer"). Placed last so every handler it
// triggers (the .account_type change handler, the #bank_id change
// handler) is already registered by the time this runs. Does NOT
// restore the invoice allocation table itself (which invoices were
// checked, what was typed into each Paid field) -- that table is built
// entirely client-side from an AJAX response keyed on a specific gl_id,
// not from server-rendered Blade loops, so restoring it fully would
// need the user's old transaction_id[]/paid[] arrays to drive a fresh
// AJAX call and re-populate each row afterward. Not attempted here --
// flagged as a separate, larger piece of work if wanted.
$(document).ready(function () {
    if ($('#account_type').val()) {
        $('#account_type').trigger('change');
    }
    if ($('#bank_id').val()) {
        $('#bank_id').trigger('change');
    }
});
</script>
@endsection

