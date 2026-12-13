@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* Improved table and layout styles for better spacing */
    #componentTable td {
        padding: 8px 6px;
        vertical-align: middle;
    }
    .btn-small {
        font-size: 20px;
        padding: 2px 8px;
        line-height: 1;
    }
    /* Ensure select2 dropdowns fit well in table cells */
    #componentTable .select2-container {
        width: 100% !important;
        min-width: 120px;
    }
    /* Compact form group margins */
    .form-group {
        margin-bottom: 1rem;
    }
    /* Adjust card body padding for more space */
    .card-body {
        padding: 1.5rem;
    }
    /* Make the table container scroll only when necessary */
    .table-responsive-wrapper {
        overflow-x: auto;
        width: 100%;
        margin-bottom: 1rem;
    }
    /* Better spacing for summary section */
    .summary-card .row > div {
        margin-bottom: 1rem;
    }
    /* Required field indicator */
    .required:after {
        content: " *";
        color: red;
    }
    /* Highlight invalid QC rows */
    tr.qc-invalid {
        background-color: rgba(220, 53, 69, 0.05) !important;
        border-left: 3px solid #dc3545;
    }
    tr.qc-valid {
        border-left: 3px solid #28a745;
    }
    /* Adjust button sizes */
    .btn-sm-custom {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    /* Better table header styling */
    #componentTable thead th {
        background-color: #f8f9fa;
        border-bottom: 2px solid #dee2e6;
        font-weight: 600;
        padding: 12px 6px;
    }
    /* Summary row (Total / Discount / Sub Total / VAT / Round Off / Grand Total) */
    .summary-row {
        flex-wrap: nowrap;
    }
    .summary-col label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #6c757d;
        margin-bottom: 6px;
    }
    .summary-col .form-control[readonly] {
        background-color: #e9ecef;
    }
    .grand-total-label {
        color: #4b3fd6 !important;
    }
    .grand-total-input {
        background-color: #eeecfc !important;
        border-color: #b9b1f0 !important;
        color: #4b3fd6;
        font-weight: 600;
    }
    @media (max-width: 991px) {
        .summary-row {
            flex-wrap: wrap;
        }
        .summary-col {
            flex: 0 0 50%;
            max-width: 50%;
            margin-bottom: 1rem;
        }
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Update GRN</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('purchase-grn/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    

                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif

                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('purchase-grn.update') }}" method="post" id="formId">
                        {{ csrf_field() }}
<input type="hidden" name="purchase_id" value="{{$purchase->id}}">
                        <!-- GRN No, Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="grn_no">GRN No:</label>
                                    <input type="text" class="form-control" id="grn_no" value="{{ $purchase->invoice_no }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control product-select" required>
                                        @foreach($supplier as $supplier)
                                        @if($supplier->id==$purchase->supplier_id)
                                        <option selected value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                        @else
                                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" value="{{$purchase->in_date}}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" value="{{$purchase->ref_no}}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date"  value="{{$purchase->ref_date}}">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                               <div class="table-responsive-wrapper">
                                    <table class="table table-bordered table-striped mt-2" id="componentTable" style="min-width: 1300px; width: 100%;">
                               <thead>
                                            <tr>
                                                <th style="width: 10%;">Barcode</th>
                                                <th style="width: 20%;">Product</th>
                                                <th style="width: 8%;">Unit</th>
                                                <th style="width: 11%;">Batch No.</th>
                                                <th style="width: 10%;">Expiry Date</th>
                                                <th style="width: 8%;">Quantity</th>
                                                <th style="width: 8%;">Cost Rate</th>
                                                <th style="width: 8%; color: green;">Selling Rate</th>
                                                <th style="width: 6%;">VAT (%)</th>
                                                <th style="width: 8%;">Total Amount</th>
                                                <th style="width: 3%;">Action</th>
                                            </tr>
                                        </thead>
                                    <tbody id="stocks-container">
                                    @if($purchase)
                                    @foreach($purchase->detail as $key => $detil)
                                        <tr>
                                              <td width="">
                                                <input type="text" class="form-control barcode" name="stocks[0][barcode]" >
                                            </td>
                                            <td width="">
                                                <select name="stocks[{{ $key }}][product_id]" class="form-control product-select" required>
                                                    @foreach($products as $product)
                                                    @if($detil->item_id==$product->id)
                                                        <option selected value="{{ $product->id }}">{{ $product->name }}</option>
                                                        @else
                                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td width="">
                                            @php
        $units = $productDetails[$detil->item_id] ?? [];

        // Ensure the selected unit is in the list
        $selectedUnit = ['id' => $detil->unit_id, 'name' => $detil->unit];
        if (!in_array($selectedUnit, $units)) {
            array_unshift($units, $selectedUnit); // Add selected unit at the beginning
        }
    @endphp

    <select name="stocks[{{ $key }}][unit_id]" class="form-control unit-select" required>
        @foreach ($units as $unit)
            <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detil->unit_id ? 'selected' : '' }}>
                {{ $unit['name'] }}
            </option>
        @endforeach
    </select>
                                            </td>
                                                <td width="">
                                                <input type="text" class="form-control batch_code" name="stocks[{{ $key }}][batch_code]" value="{{$detil->batch_code}}">
                                                </td>
                                                  <td width="">
                                                <input type="date" class="form-control expiry" name="stocks[{{ $key }}][expiry]" value="{{$detil->expiry}}">
                                                </td>

                                            <td width="">
                                                <input type="text" class="form-control quantity" name="stocks[{{ $key }}][quantity]" value="{{$detil->quantity}}" required>
                                            </td>
                                            <td width="">
                                                <input type="text" class="form-control rate" name="stocks[{{ $key }}][rate]" value="{{ number_format($detil->rate, $currencyDecimals, '.', '') }}" required>
                                            </td>
                                             <td width="">
                                              <input type="text" class="form-control sa_price" name="stocks[{{ $key }}][sa_price]"  step="any"  style="color: green;">
                                            </td>
                                            <td width="">
                                                <input type="text" class="form-control tax_amt" name="stocks[{{ $key }}][tax]" value="{{ number_format($detil->tax_amt, $currencyDecimals, '.', '') }}" required>
                                            </td>
                                            <td width="">
                                            <input type="hidden" class="form-control taxable" name="stocks[{{ $key }}][taxable]" value="{{ number_format($detil->taxable, $currencyDecimals, '.', '') }}" >
                                                <input type="text" class="form-control amount" name="stocks[{{ $key }}][total]" value="{{ number_format($detil->amount, $currencyDecimals, '.', '') }}" required readonly>
                                            </td>
                                            <td width="">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td>
                                        </tr>
                                        @endforeach
                                        @endif
                                    </tbody>
                                </table>
                                <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button>
                                </div>
                            </div>
                        </div>

                        <!-- Summary Section -->
                        <div class="card mt-4">
                            <div class="card-body">
                                <div class="row summary-row">
                                    <div class="col summary-col">
                                        <label for="total">Total</label>
                                        <input type="text" class="form-control" id="total" name="total" value="{{$purchase->total}}" readonly>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="discount_type">Discount Type</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1" selected>Percentage</option>
                                            <option value="0">Amount</option>
                                        </select>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="discount">Discount Value</label>
                                        <input type="text" class="form-control" id="discount" name="discount" value="{{$purchase->discount}}">
                                    </div>
                                    <div class="col summary-col">
                                        <label for="sub_total">Sub Total</label>
                                        <input type="text" class="form-control" id="sub_total" name="sub_total" value="{{$purchase->total-$purchase->discounted_amount}}" readonly>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="total_tax">Total VAT</label>
                                        <input type="text" class="form-control" id="total_tax" name="total_tax" value="{{$purchase->total_tax}}" readonly>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="round_off">Round Off</label>
                                        <input type="text" class="form-control" id="round_off" name="round_off" value="{{$purchase->round_off}}">
                                    </div>
                                    <div class="col summary-col">
                                        <label for="grand_total" class="grand-total-label">Grand Total</label>
                                        <input type="text" class="form-control grand-total-input" id="grand_total" name="grand_total" value="{{$purchase->grand_total}}" readonly>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" value="{{$purchase->narration}}" >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                        {{-- POST via the separate form below (a form cannot sit inside the edit form) --}}
                        <button type="submit" form="cancelGrnForm" class="btn btn-minier btn-danger btn-edit" onclick="return confirmDelete()">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                Submit <i class="fas fa-save"></i>
                            </button>
                        </div>
                        
                    </form>
                    <form id="cancelGrnForm" method="POST" action="{{ route('purchase-grn/cancel', $purchase->id) }}">
                        @csrf
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>


@endsection
@section('script')
<script>
     let storeVat = {{ $storeVat }} / 100;
     let currencyDecimals = {{ (int) $currencyDecimals }};
</script>
<script>
        document.getElementById('formId').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });

   $(document).ready(function () {
     calculateTotal();
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    let rowIdx = $("#stocks-container tr").length; // Start from the last row index

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
              <td width=""> 
                    <input type="text" class="form-control barcode" name="stocks[${rowIdx}][barcode]">
                </td>
                <td width="">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td width="">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                 <td width="">
                  <input type="text" class="form-control batch_code" name="stocks[${rowIdx}][batch_code]" >
                  </td>
                      <td width="">
                  <input type="date" class="form-control expiry" name="stocks[${rowIdx}][expiry]" >
                  </td>
                  
                <td width=""> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
               <td width="">
                    <input type="text" class="form-control sa_price" name="stocks[${rowIdx}][sa_price]" value="0" step="any" style="color: green;" >
                </td>
                    <td width="">
                        <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                    </td>
              
                <td width="">
                 <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0" >
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                <td width="">
                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                </td>
            </tr>`;

        $('#stocks-container').append(newRow);

        // Reinitialize Select2 for the new dropdown
        $(`#stocks-container tr:last-child .product-select`).select2({
            placeholder: '-- Select Product --',
            allowClear: true
        });
          $('#stocks-container tr:last-child .barcode').focus();
        rowIdx++;
    }

    // Event binding for adding a new row
    $('#add-row').on('click', addNewRow);

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
    });

    // Load units based on selected product
    $('#stocks-container').on('change', '.product-select', function () {
        const productId = $(this).val();
        const row = $(this).closest('tr');

        row.find('.unit-select').html('<option value="">Unit</option>');

        if (productId) {
            $.ajax({
                url: `{{ route('get-units', ':productId') }}`.replace(':productId', productId),
                type: 'GET',
                success: function (response) {
                    if (response.units && response.units.length > 0) {
                        response.units.forEach(function (unit) {
                            row.find('.unit-select').append(`<option value="${unit.id}" data-price="${unit.price}">${unit.name}</option>`);
                        });
                    }
                },
                error: function () {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Event for recalculating total amounts and tax
 $(document).on('keyup change', '.rate, .quantity', function () {
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;

    const rowAmount = quantity * rate;        // 10 * 10 = 100
    const taxAmount = rowAmount * storeVat;   // 100 * 0.10 = 10
    const totalAmount = rowAmount + taxAmount; // 100 + 10 = 110

    $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
    $row.find('.taxable').val(rowAmount.toFixed(currencyDecimals));
    $row.find('.amount').val(totalAmount.toFixed(currencyDecimals));

    calculateTotal(); // recalc overall totals
});

    $(document).on('keyup change', '.tax_amt', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxAmt =  parseFloat($row.find('.tax_amt').val()) || 0;

        const rowAmount = quantity * rate;
        const taxAmount =  taxAmt;
        const taxable = quantity * rate;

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

        $('#total').val(total.toFixed(currencyDecimals));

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

        $('.tax_amt').each(function () {
            taxAmount += parseFloat($(this).val()) || 0;
        });

    const taxRate = 0.05;
    let totalTax = 0.00;
    let grandTotal = 0.00;

    if (discountAmt > 0) {
        totalTax = subTotal * taxRate;
        taxAmount = totalTax;
        grandTotal = subTotal + totalTax;
         totalTax = Number(totalTax.toFixed(currencyDecimals));
        taxAmount=totalTax;
    } else {
        grandTotal = subTotal + taxAmount;
         taxAmount=taxAmount;
    }

   
        // const taxAmount = subTotal * 0.05;
        $('#total_tax').val(taxAmount.toFixed(currencyDecimals));

         grandTotal = subTotal + taxAmount;
        $('#grand_total').val(grandTotal.toFixed(currencyDecimals));

        applyRoundOff();
    }

    $('#round_off').on('keyup', function () {
        applyRoundOff();
    });
    $('#discount').on('keyup', function () {
        calculateTotal();
    });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
    function applyRoundOff() {
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
    }

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
});
$(document).on("keydown", ".barcode", function(e) {
    if (e.key === "Enter") {
        e.preventDefault(); // prevent form submit
        $(this).trigger("blur"); // manually trigger blur handler
    }
});
$(document).on("blur", ".barcode", function() {
    let barcode = $(this).val();
    let row = $(this).closest("tr");

    if (barcode !== "") {
        $.ajax({
           url: "{{ url('/get-product-by-barcode') }}/" + barcode,
            type: "GET",
            success: function(response) {
                if (response.success) {
                    // Set product
                    row.find(".product-select").val(response.product_id).trigger("change");

                    // Load units dynamically (optional if already in dropdown)
                    let unitSelect = row.find(".unit-select");
                    unitSelect.empty().append(`<option value="${response.unit_id}" selected>${response.unit_name}</option>`);

                    // Set default quantity = 1
                    row.find(".quantity").val(1);

                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert("Error fetching product details.");
            }
        });
    }
});
</script>
<script>
function confirmDelete() {
    return confirm('Are you sure you want to Cancel this Purchase Grn? This action cannot be undone.');
}
</script>
<script>
 // When scanning/typing barcode
$(document).on("keydown", ".barcode", function(e) {
    if (e.key === "Enter") {
        e.preventDefault(); // prevent form submit
        $(this).trigger("blur"); // manually trigger blur handler
    }
});
$(document).on("blur", ".barcode", function() {
    let barcode = $(this).val();
    let row = $(this).closest("tr");

    if (barcode !== "") {
        $.ajax({
           url: "{{ url('/get-product-by-barcode') }}/" + barcode,
            type: "GET",
            success: function(response) {
                if (response.success) {
                    // Set product
                    row.find(".product-select").val(response.product_id).trigger("change");

                    // Load units dynamically (optional if already in dropdown)
                    let unitSelect = row.find(".unit-select");
                    unitSelect.empty().append(`<option value="${response.unit_id}" selected>${response.unit_name}</option>`);

                    // Set default quantity = 1
                    row.find(".quantity").val(1);
                    row.find(".sa_price").val(response.price);


                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert("Error fetching product details.");
            }
        });
    }
});

// When unit is selected → auto-fill sa_price
$(document).on('change', '.unit-select', function() {
    let row = $(this).closest('tr');
    let price = $(this).find(':selected').data('price') || 0;
    row.find('.sa_price').val(price);
});

</script>
@endsection