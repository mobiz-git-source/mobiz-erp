@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #componentTable td {
        padding: 0;
    }
    .btn-small {
        font-size: 20px;
        padding: 2px 5px;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New proforma invoice</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('proforma-invoice/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    
                    @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('proforma-invoice/store') }}" method="post">
                        {{ csrf_field() }}
    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Customer:</label>
                                  <select name="customer_id" id="customer_id" class="form-control select2" required>
                                        <option value="">-- Select Customer --</option>
                                        @foreach($customer as $custom)
       
       <option  value="{{$custom->id}}">{{$custom->name}} </option>
       @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" required value="{{ date('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Vat:</label>
                                    <select class="form-control " name="vat_toggle" id="vat_toggle" >
        <option selected value="1">Vat </option>
        <option value="0">No Vat </option>
    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Warehouse:</label>
                                    <select class="form-control " name="warehouse_id" id="warehouse_id" >
        @foreach($warehouse as $warehous)
        @if($warehous->is_default=='Yes')
        <option selected value="{{$warehous->id}}">{{$warehous->name}} </option>
        @else
        <option  value="{{$warehous->id}}">{{$warehous->name}} </option>
        @endif
        @endforeach
    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-striped mt-3" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Unit</th>
                                            <th>Type</th>
                                            <th>Quantity</th>
                                            <th>Rate</th>
                                            <th>Vat</th>
                                            <th>Total</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                                        <tr>
                                            <td width="40%"> 
                                             
                                                  <input type="text" class="form-control " name="stocks[0][product_id]"  required>
                                            </td>
                                            <td width="10%">
                                                <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                 @foreach($units as $unit)
                                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                     <td width="10%"><select class="form-control product_type" name="stocks[0][product_type]" >
                                            @foreach($productType as $type)
                                         <option value="{{ $type->id }}">
                                         {{ $type->name }}
                                         </option>
                                     @endforeach
                                    </select></td>
                                            <td width="10%">
                                                <input type="text" class="form-control quantity" name="stocks[0][quantity]" value="0" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate" name="stocks[0][rate]" value="0" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control tax_amt" name="stocks[0][tax]" value="0" required>
                                            </td>
                                            <td width="8%">
                                            <input type="hidden" class="form-control taxable" name="stocks[0][taxable]" value="0" >
                                                <input type="text" class="form-control amount" name="stocks[0][total]" value="0" required readonly>
                                            </td>
                                            <td width="4%">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button>
                            </div>
                        </div>

                        <!-- Summary Section -->
                        <div class="card mt-4">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="total">Total:</label>
                                        <input type="text" class="form-control" id="total" name="total" readonly>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="discount">Discount:</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1" selected>Percentage</option>
                                            <option value="0">Amount</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="discount">Value:</label>
                                        <input type="number" class="form-control" id="discount" name="discount" step="any" min="0">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="sub_total">Sub Total:</label>
                                        <input type="text" class="form-control" id="sub_total" name="sub_total" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="total_tax">Total Vat:</label>
                                        <input type="text" class="form-control" id="total_tax" name="total_tax" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="round_off">Round Off:</label>
                                        <input type="text" class="form-control" id="round_off" name="round_off">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="grand_total">Grand Total:</label>
                                        <input type="text" class="form-control" id="grand_total" name="grand_total" readonly>
                                    </div>
                                        <div class="col-md-12 mb-3">
                                        <label for="grand_total">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration"  >
                                    </div>
                                </div>


                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary">
                                Submit <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection
@section('script')
<script>
        document.getElementById('discount').addEventListener('input', function (e) {
    if (parseFloat(this.value) < 0) {
        this.value = 0;
    }
});

</script>

<script>
        const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
   $(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    let rowIdx = 1;

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
                <td width="40%">
                <input type="text" class="form-control " name="stocks[${rowIdx}][product_id]"  required>
                   
                </td>
                <td width="10%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                         @foreach($units as $unit)
                          <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                          @endforeach
                    </select>
                </td>
                 <td width="10%"><select class="form-control product_type" name="stocks[${rowIdx}][product_type]" >
                                            @foreach($productType as $type)
                                         <option value="{{ $type->id }}">
                                         {{ $type->name }}
                                         </option>
                                     @endforeach
                                    </select></td>
                <td width="10%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
              
                    <td width="8%">
                        <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                    </td>
              
                <td width="10%">
                <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0" >
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                <td width="4%">
                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                </td>
            </tr>`;

        $('#stocks-container').append(newRow);

        // Reinitialize Select2 for the new dropdown


        rowIdx++;
    }

    // Event binding for adding a new row
    $('#add-row').on('click', addNewRow);

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
    });

    
// check ref no exist

    // Event for recalculating total amounts and tax
    $(document).on('keyup change', '.rate, .quantity', function () {
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    // const rate = parseFloat($row.find('.rate').val()) || 0;
    var productType = parseFloat($row.find('.product_type').val()) || 0; 
    if(productType==1){
        var rate = parseFloat($row.find('.rate').val()) || 0;
       }else{
       
        var rate =  0; // Get MRP
       }
    let taxRate = 0.05; // Can be changed later
    var vat = $('#vat_toggle').val();
    if (vat == 1) {
        taxRate = 0.05;
    } else {
        taxRate = 0;
    }

    const rowAmount = quantity * rate;
    const taxable = rowAmount;
    const taxAmount = rowAmount * taxRate;

    $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
    $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
    $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));
    calculateTotal();
});
$(document).on('change', '.product_type', function () {
       
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    // const rate = parseFloat($row.find('.rate').val()) || 0;
    var productType = parseFloat($row.find('.product_type').val()) || 0; 

    if(productType==1){
        var rate = parseFloat($row.find('.rate').val()) || 0;
       }else{
       
        var rate =  0; // Get MRP
       }

    let taxRate = 0.05; // Can be changed later
    var vat = $('#vat_toggle').val();
    if (vat == 1) {
        taxRate = 0.05;
    } else {
        taxRate = 0;
    }

    const rowAmount = quantity * rate;
    const taxable = rowAmount;
    const taxAmount = rowAmount * taxRate;

    $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
    $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
    $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));

    calculateTotal();
   });
    $(document).on('keyup change', '.tax_amt', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        var productType = parseFloat($row.find('.product_type').val()) || 0; 
    if(productType==1){
        var rate = parseFloat($row.find('.rate').val()) || 0;
       }else{
       
        var rate =  0; // Get MRP
       }
        const taxAmt =  parseFloat($row.find('.tax_amt').val()) || 0;

        const rowAmount = quantity * rate;
        
        const taxable = quantity * rate;
        const taxAmount =  taxAmt;

        $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));

        calculateTotal();
    });
    // Calculate overall totals
    function calculateTotal() {
        let total = 0.00;
        let taxAmount = 0.00;
        $('.taxable').each(function () {
            total += parseFloat($(this).val()) || 0;
        });

        $('#total').val(total.toFixed(2));

        const discountType = parseInt($('[name="discount_type"]').val()) || 0;
        const discount = parseFloat($('#discount').val()) || 0;
        let discountAmt = 0;

        if (discountType === 1) {
            discountAmt = (total * discount) / 100;
        } else {
            discountAmt = discount;
        }

        const subTotal = total - discountAmt;
        $('#sub_total').val(subTotal.toFixed(currencyDecimals));


       var vat = parseInt($('#vat_toggle').val()) || 0;

        $('.tax_amt').each(function () {
            taxAmount += parseFloat($(this).val()) || 0;
        });
 var taxRate = (vat === 1) ? 0.05 : 0; // Tax rate: 5% if VAT enabled, else 0%
    if(discountAmt > 0)
    {
     taxAmount = subTotal * taxRate; // Calculate total tax
    }
        // const taxAmount = subTotal * 0.05;
        $('#total_tax').val(taxAmount.toFixed(currencyDecimals));

        const grandTotal = subTotal + taxAmount;

        $('#grand_total').val(grandTotal.toFixed(currencyDecimals));
        applyRoundOff();
    }

        // Trigger recalculation when the round-off value changes
        $('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
        $('#amount_paid').val(adjustedGrandTotal.toFixed(currencyDecimals));
    });

    // $('#round_off').on('keyup', function () {
    //     applyRoundOff();
    // });
    $('#discount_type').on('change', function() {
        calculateDiscount();
    calculateTotal();
});
$('#discount').on('keyup', function () {

    calculateDiscount();
    calculateTotal();
    });

$('#vat_toggle').on('change', function() {
    calculateDiscount();
    calculateTotal();
    $('.mrp, .quantity').trigger('change');
});
function calculateDiscount() {
        let total = parseFloat($('#total').val().replace(/,/g, '')) || 0; // Parse total value
        let discountValue = parseFloat($('#discount_percentage').val()) || 0; // Parse discount percentage
        let discountType = $('#discount_type').val(); // Get selected discount type

        if (discountType === 'percentage') {
            // Calculate discount as percentage
            let calculatedDiscount = (total * discountValue) / 100;
            $('#discount').val(calculatedDiscount.toFixed(currencyDecimals)); // Update discount field
        } else if (discountType === 'amount') {
            // Use discount percentage field value directly as amount
            $('#discount').val(discountValue.toFixed(currencyDecimals));
        }
    }
    function applyRoundOff() {
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
    }

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });
});

</script>
</script>
<script>
$(document).ready(function() {
    $('#customer_id').select2({
        placeholder: "-- Select Customer --",
        allowClear: true,
        width: '100%'
    });
});
</script>
@endsection