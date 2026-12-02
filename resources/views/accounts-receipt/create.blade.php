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
    text-align: center;
    vertical-align: middle;
    white-space: nowrap;
}

.table input {
    width: 100px !important; 
    font-size: 14px;
    padding: 3px;
}
 
.table-responsive {
    overflow-x: auto;
}

button.remove-row {
    padding: 3px 6px;
    font-size: 12px;
}

    .table input.form-control {
        padding: 2px 5px;
        font-size: 0.85rem;
    }

.select-wide {
    width: 250px !important;
}
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Receipt</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('accounts-receipt')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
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

                    <form action="{{ route('accounts-receipt.store') }}" method="POST" id="accountspayment">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="row">
    <div class="col-md-3 mb-3">
        <label for="payment_date" class="form-label">Date</label>
        <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ date('Y-m-d') }}" required>
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Bank</label>
        <select class="form-control" name="bank_id" id="bank_id">
            <option value="">Select Bank</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}" data-type="{{ $bank->type }}">{{ $bank->bank_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Receipt Type</label>
        <select class="form-control" name="payment_type" id="payment_type" required>
            <!-- Options will be populated based on bank selection -->
        </select>
    </div>

    <div class="col-md-3 mb-3">
        <label class="form-label">Currency</label>
        <select class="form-control" name="currency_id" id="currency_id">
            @foreach ($currency as $cur)
                <option value="{{ $cur->id }}" 
                    data-default="{{ $cur->is_default == 'Yes' ? 'true' : 'false' }}"
                    {{ $cur->is_default == 'Yes' ? 'selected' : '' }}>
                    {{ $cur->code }}
                </option>
            @endforeach
        </select>
    </div>

  <div class="col-md-2 mb-3">
    <label class="form-label">Exchange Rate</label>
    <input type="number" class="form-control" name="main_exchange_rate" id="main_exchange_rate" step="any" min="0.0001" required>
</div>

    <div class="col-md-2 mb-3">
        <label class="form-label">Doc Amount</label>
        <input type="number" class="form-control" name="main_doc_amount" id="main_doc_amount" step="any" required>
    </div>

    <div class="col-md-2 mb-3">
        <label class="form-label">Local Amount</label>
        <input type="number" class="form-control"  name="main_local_amount" id="main_local_amount" step="any" readonly>
    </div>

     <div class="col-md-2 mb-3">
        <label class="form-label">Allocated Amount</label>
        <input type="number" class="form-control"  name="main_allocate_amount" id="main_allocate_amount" readonly step="any">
    </div>
     <div class="col-md-2 mb-3">
        <label class="form-label">Balance Amount</label>
        <input type="number" class="form-control"  name="main_balance_amount" id="main_balance_amount" readonly step="any">
    </div>
    <div class="col-md-8 mb-3">
        <label class="form-label">Narration</label>
        <input type="text" class="form-control" name="narration">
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
</div>

<!-- Transfer Fields -->
<div class="row" id="transfer_fields" style="display: none;">
    <div class="col-md-4 mb-3">
        <label class="form-label">Transfer ID</label>
        <input type="text" class="form-control" name="transfer_id">
    </div>
</div>




                        <div class="container">
    <table class="table table-hover" id="value-table1" width="50%">
        <thead>
          
        </thead>
        <tbody id="table-body">
            <tr>
                <td>Received From</td>
                <td>
                    <select class="form-control account_type" name="account_type" id="account_type">
                    <option value="0">Select</option>
         
                    <option value="Employee">Employee</option>
                  
                    </select>
                </td>
                <td>
                    <select class="form-control gl_id" id="gl_id" name="gl_id" style="width: 250px;"></select>
                </td>
                <td>
                    <select class="form-control allocationType" name="allocationType" id="allocationType" style="display:none;">
                 @foreach($allocationType as $allocation)
                    <option value="{{$allocation->id}}">{{$allocation->allocation_name}}</option>
                  @endforeach
                    </select>
                </td>
                <td class="allocation-btn"></td>
            </tr>
        </tbody>
    </table>
</div>
                   

                        <div class="table-responsive mt-4">
                            <table class="table table-bordered" id="paymentTableHeader">
                                <thead>
                                    <tr>
                           <th width="10%" style="text-align: left;">Date</th>
                          <th width="10%" style="text-align: left;">Invoice</th>
                           <th width="10%" style="text-align: left;">Currency</th>
                          <th width="10%" style="text-align: left;">Exchange Rate</th>
                          <th width="15%" style="text-align: left;">Doc Amount</th>
                          <th width="15%" style="text-align: left;">Local Amount</th>
                          <th width="15%" style="text-align: left;">Paid</th>
                          <th width="15%" style="text-align: left;">Balance</th>
                                    </tr>
                                </thead>
                                <tbody id="paymentTableBody">
                                </tbody>
                               
                            </table>
                        </div>

                        <div class="row mt-4">
                            <div class="col-sm-12 text-end">
                                <button type="submit"  class="btn btn-primary" id="submit_button" >Submit</button>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
function checkSubmitButtonStatus() {
    const balanceAmount = parseFloat($('#main_balance_amount').val()) || 0;
    const localAmount = parseFloat($('#main_local_amount').val()) || 0;
    const exchangeRate = parseFloat($('#main_exchange_rate').val()) || 0;
    const currencyId = $('#currency_id').val();
    const selectedOption = $('#currency_id option:selected');
    const isDefault = selectedOption.data('default') === 'true';

    // Check if exchange rate is required and valid
    if (!isDefault && exchangeRate <= 0) {
        $('#submit_button').prop('disabled', true);
        return;
    }

    // Check if local amount is greater than 0
    if (localAmount <= 0) {
        $('#submit_button').prop('disabled', true);
        return;
    }

    // Check if balance amount is 0
    if (balanceAmount === 0) {
        $('#submit_button').prop('disabled', false);
    } else {
        $('#submit_button').prop('disabled', true);
    }
}

$(document).ready(function () {
    // Check on page load
    checkSubmitButtonStatus();

    // Watch for changes
    $('#main_doc_amount').on('input', checkSubmitButtonStatus);
    $('#main_exchange_rate').on('input', checkSubmitButtonStatus);
    $('#currency_id').on('change', checkSubmitButtonStatus);
});

// Form submission validation
document.getElementById('accountspayment').addEventListener('submit', function (e) {
    const localAmount = parseFloat(document.getElementById('main_local_amount').value) || 0;
    const exchangeRate = parseFloat(document.getElementById('main_exchange_rate').value) || 0;
    const currencyId = document.getElementById('currency_id').value;
    const selectedOption = document.getElementById('currency_id').options[document.getElementById('currency_id').selectedIndex];
    const isDefault = selectedOption.getAttribute('data-default') === 'true';

    // Validate exchange rate for non-default currencies
    if (!isDefault && exchangeRate <= 0) {
        e.preventDefault();
        alert('Exchange rate is required and must be greater than 0 for non-default currencies');
        document.getElementById('main_exchange_rate').focus();
        return;
    }

    // Validate local amount
    if (localAmount <= 0) {
        e.preventDefault();
        alert('Local amount must be greater than 0');
        document.getElementById('main_doc_amount').focus();
        return;
    }

    // Disable button to prevent double submission
    let submitButton = document.getElementById('submit_button');
    submitButton.disabled = true;
    submitButton.innerHTML = 'Submitting...';
});
</script>

<script>
// Pass PHP array to JavaScript
const exchangeRates = @json($exchangeRates);

function updateExchangeRateAndLocalAmount() {
    const currencySelect = document.getElementById('currency_id');
    const selectedOption = currencySelect.options[currencySelect.selectedIndex];
    const currencyId = selectedOption.value;
    const isDefault = selectedOption.getAttribute('data-default') === 'true';

    const exchangeRateInput = document.getElementById('main_exchange_rate');

    if (isDefault) {
        exchangeRateInput.value = 1;
        exchangeRateInput.setAttribute('readonly', true);
        calculateLocalAmount();
    } else {
        // Remove readonly first
        exchangeRateInput.removeAttribute('readonly');
        
        // Get exchange rate from the pre-loaded array
        const rate = exchangeRates[currencyId] || 1;
        exchangeRateInput.value = rate;
        calculateLocalAmount();
        
        // Add required attribute for non-default currencies
        exchangeRateInput.setAttribute('required', 'required');
    }
}

function calculateLocalAmount() {
    const rate = parseFloat(document.getElementById('main_exchange_rate').value) || 0;
    const docAmount = parseFloat(document.getElementById('main_doc_amount').value) || 0;
    
    if (rate <= 0) {
        alert('Exchange rate must be greater than 0');
        document.getElementById('main_exchange_rate').focus();
        document.getElementById('main_local_amount').value = 0;
        return;
    }
    
    const localAmount = (rate * docAmount).toFixed(2);
    document.getElementById('main_local_amount').value = localAmount;
    document.getElementById('main_allocate_amount').value = 0;
    document.getElementById('main_balance_amount').value = localAmount;
    
    // Validate local amount is greater than 0
    validateLocalAmount();
}

function validateLocalAmount() {
    const localAmount = parseFloat(document.getElementById('main_local_amount').value) || 0;
    const submitButton = document.getElementById('submit_button');
    
    if (localAmount <= 0) {
        submitButton.disabled = true;
        return false;
    }
    return true;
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
    $('.account_id').select2({
      
         allowClear: true,
           placeholder: "Select a Account",
    });
$(function () {
    $('.gl_id')
        .select2({
            allowClear: true,
            placeholder: 'Select Party',
            width: '250px'          // keep the same width as your inline style
        })
        .on('select2:open', () => {
            // the search input is added to the DOM only when the dropdown opens,
            // so wait for that event, then focus it:
            setTimeout(() => {
                document.querySelector('.select2-container--open .select2-search__field')?.focus();
            }, 0);
        });
});
    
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
            } else {
                $paymentType.append('<option value="">Select Payment Type</option>');
            }
        });
        // Change event for account_id select
        $(document).on('change', '.account_type', function () {
   const accountType = $(this).val();

    if (accountType === "Employee") {
        // Set main_allocate_amount = main_local_amount and main_balance_amount = 0
     
          $('#allocationType').css('display', 'block');
    } else {
        // Set main_allocate_amount = 0 and main_balance_amount = main_local_amount
        $('#allocationType').css('display', 'none');
  
    }

    if (accountType !== 0) {
     
        $.ajax({
            url: "{{ url('get-gl-options') }}",
            method: "GET",
            data: { type: accountType },
            success: function (response) {
                let options = `<option value="">Select </option>`;
                response.forEach(item => {
                    options += `<option value="${item.id}">${item.name}</option>`;
                });
                $('.gl_id').html(options);
            }
        });
    } else {
        $('.gl_id').html('<option value="">Select Party</option>');
       
    }
   
          checkSubmitButtonStatus();  
});
// Update allocation button when GL ID changes
$(document).on('change', '.gl_id', function() {
    const selectedOption = $(this).find(':selected'); // Get the selected option
    const selectedId = $(this).val();  // Get the selected GL ID
    const allocationBtn = $(this).closest('tr').find('.allocation-btn');  // Find the allocation button
    const selectedType = selectedOption.data('type');
    let type = $('#account_type').val();
    // Update the allocation button with the new ID
 allocationBtn.html(`
         <button type="button" class="btn btn-primary allocation-btn" data-id="${selectedId}" data-type="${selectedType}">Allocation</button>
     `);
});
     // Handle allocation button click
$(document).off('click', '.allocation-btn').on('click', '.allocation-btn', function () {
    $('#paymentTableHeader').show();
    $('#paymentTableBody').empty();

    let type = $('#account_type').val();
    let id = $('#gl_id').val();
    let selectid = $('#gl_id').val();
    console.log(`Type: ${type}, ID: ${selectid}`);
    let url = type === 'Employee' ? '{{ url("/get-employee-invoices") }}/' : '{{ url("/get-customer-invoices") }}/';

    $.ajax({
        url: url + id,
        type: 'GET',
        success: function (data) {
            $('#paymentTableBody').empty(); // Ensure clearing again just in case

           // In your allocation button click handler, update the row generation:
data.forEach(function (item) {
    // Get currency from the item or use default
    const itemCurrencyId = item.currency_id || {{ $currency->where('is_default', 'Yes')->first()->id ?? 1 }};
    
    $('#paymentTableBody').append(`
        <tr>
            <td>
                <input type="text" class="form-control form-control-sm invoice_date" name="invoice_date[]" value="${item.invoice_date}" step="any" style="text-align: right;" readonly />
            </td>         
            <td>
                <input type="hidden" class="form-control form-control-sm transaction_id" name="transaction_id[]" value="${item.id}" />
                ${item.invoice_no}
            </td>
            <td>
                <select class="form-control currency-select" name="currancy[]">
                    @foreach ($currency as $cur)
                        <option value="{{ $cur->id }}" 
                            data-default="{{ $cur->is_default == 'Yes' ? 'true' : 'false' }}"
                            {{ $cur->id == $cur->id ? 'selected' : '' }}>
                            {{ $cur->code }}
                        </option>
                    @endforeach
                </select>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm exchange_rate" name="exchange_rate[]" value="1" step="any" style="text-align: right;" />
            </td>
            <td>
                <input type="text" class="form-control form-control-sm doc_amount" name="doc_amount[]" step="any" value="${item.amount - item.paid}" style="text-align: right;" readonly/>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm local_amount" name="local_amount[]" step="any" value="${item.amount - item.paid}" style="text-align: right;" readonly />
            </td>
            <td>
                <input type="text" class="form-control form-control-sm paid" name="paid[]" step="any" style="text-align: right;" />
            </td>
            <td>
                <input type="text" class="form-control form-control-sm balance" name="balance[]" step="any" style="text-align: right;" readonly/>
            </td>
        </tr>
    `);
});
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

     $(document).on('click', '.paid', function(){


     var localAmount = $(this).closest('tr').find('.local_amount').val();
       var select_localAmount = $(this).closest('tr').find('.local_amount').val();
        var paid = $(this).closest('tr').find('.paid').val();
        var balance = localAmount - localAmount;
         $(this).val(localAmount);
         
       // $(this).val(Math.abs(select_localAmount));
        $(this).closest('tr').find('.balance').val(balance.toFixed(2));

          let mainLocalAmount = 0.00;
         mainLocalAmount= $('#main_local_amount').val()
        const collectedAmounts = document.querySelectorAll('.paid');
          let total = 0.00;
            let balanceAmount = 0.00;
        collectedAmounts.forEach(function (input) {
             const value = parseFloat(input.value) || 0;
        total += value; 
        });
        total = parseFloat(total) || 0;
        mainLocalAmount = parseFloat(mainLocalAmount) || 0;
        balanceAmount = total - mainLocalAmount;
         $('#main_allocate_amount').val(total.toFixed(2));
          $('#main_balance_amount').val(balanceAmount.toFixed(2));
           checkSubmitButtonStatus();
    });
        $(document).on('keyup', '.paid', function(){
    
        var localAmount = $(this).closest('tr').find('.local_amount').val();
        var paid = $(this).closest('tr').find('.paid').val();
        var balance = localAmount - paid;
      
        $(this).closest('tr').find('.balance').val(balance.toFixed(2));

          let mainLocalAmount = 0.00;
         mainLocalAmount= $('#main_local_amount').val()
        const collectedAmounts = document.querySelectorAll('.paid');
          let total = 0.00;
            let balanceAmount = 0.00;
        collectedAmounts.forEach(function (input) {
             const value = parseFloat(input.value) || 0;
        total += value; 
        });
        total = parseFloat(total) || 0;
        mainLocalAmount = parseFloat(mainLocalAmount) || 0;
        balanceAmount = total - mainLocalAmount;
         $('#main_allocate_amount').val(total.toFixed(2));
          $('#main_balance_amount').val(balanceAmount.toFixed(2));
           checkSubmitButtonStatus();
    });

    $('#main_doc_amount').on('input', function () {
    let total = 0.00;
    const collectedAmounts = document.querySelectorAll('.paid');
    
    collectedAmounts.forEach(function (input) {
        const value = parseFloat(input.value) || 0;
        total += value;
    });

    const mainLocalAmount = parseFloat($('#main_doc_amount').val()) || 0;
    const balanceAmount = total - mainLocalAmount;

    $('#main_allocate_amount').val(total.toFixed(2));
    $('#main_balance_amount').val(balanceAmount.toFixed(2));
         });
    });

   
$('.gl_id').select2({
    width: 'resolve' // or '250px'
});

    document.getElementById('accountspayment').addEventListener('submit', function () {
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
            allowClear: true
        });
    });
</script>
<script>
$(function () {
    $('#paymentTableHeader').hide();   // hide header on page load
      $('#submit_button').prop('disabled', true);
});
</script>
@endsection

