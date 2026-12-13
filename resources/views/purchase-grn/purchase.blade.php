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
    .get-price-btn {
    cursor: pointer;
    display: inline-block;
    vertical-align: middle;
    margin-left: 4px;
    padding: 2px;
    border-radius: 4px;
    transition: background-color 0.2s;
}

.get-price-btn:hover {
    background-color: rgba(25, 135, 84, 0.1);
}

.get-price-btn svg {
    width: 16px;
    height: 16px;
}
/* Container for product select and icon */
.product-select-wrapper {
    display: flex;
    align-items: center;
    gap: 4px;
    width: 100%;
    position: relative;
}

/* Ensure select has padding for the icon */
.product-select {
    padding-right: 30px !important;
}

/* Price button positioning */
.get-price-btn {
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
    padding: 2px;
    border-radius: 4px;
    transition: background-color 0.2s;
    position: absolute;
    right: 8px;
    background: white;
    z-index: 5;
}

.summary-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    background: #f4f5f9;
    border: 1px solid #e5e7f0;
    border-radius: 6px;
    padding: 1rem 1.25rem;
}
.summary-field {
    flex: 1 1 0;
    min-width: 130px;
    display: flex;
    flex-direction: column;
}
.summary-field label {
    font-size: 0.7rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: #6c7293;
    margin-bottom: 0.35rem;
}
.summary-field input.form-control[readonly],
.summary-field select.form-control[disabled] {
    background-color: #e9eaf1;
}
.summary-field-highlight label {
    color: #5b4fd6;
}
.summary-field-highlight input.form-control {
    background-color: #eceafb;
    border-color: #c9c3f5;
    color: #5b4fd6;
    font-weight: 600;
}

/* Force right alignment on numeric fields */
#componentTable input.quantity,
#componentTable input.rate,
#componentTable input.sa_price,
#componentTable input.tax_amt,
#componentTable input.amount,
.summary-strip input.form-control {
    text-align: right !important;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Add Purchase Invoice</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('purchase-grn/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    

                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('purchase-grn-to-purchase') }}" method="post" id="formId">
                        {{ csrf_field() }}
<input type="hidden" name="purchase_grn_id" value="{{$purchase->id}}">
                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-6">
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
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                   <input type="date" class="form-control" name="in_date" id="in_date" value="{{ now()->format('Y-m-d') }}" required>
                                </div>
                            </div>
</div>
 <div class="row mb-3">
                                 <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">GRN Ref No:</label>
                                    <input type="text" class="form-control" name="suplier_ref_no" id="ref_no" value="{{$purchase->invoice_no}}">
                                </div>
                            </div>
                               <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">GRN Ref Date:</label>
                                    <input type="date" class="form-control" name="suplier_ref_date" id="ref_date"  value="{{$purchase->in_date}}">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Suplier Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" value="{{$purchase->ref_no}}">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Suplier Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date"  value="{{$purchase->ref_date}}">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-striped mt-3" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th>Barcode</th>
                                            <th>Product</th>
                                            <th>Unit</th>
                                            <th>Quantity</th>
                                            <th>Rate</th>
                                             <th style="color: green;">Selling Rate</th>
                                            <th>Vat</th>
                                            <th>Total</th>
                                            <th>Description</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                                    @if($purchase)
                          @foreach($PurchaseGrnDetail as $key => $detil)
<tr>
       <input type="hidden" class="form-control grn_id" name="stocks[{{ $key }}][grn_id]" value="{{ $detil->purchase_id }}" required>
        <input type="hidden" class="form-control grn_detail_id" name="stocks[{{ $key }}][grn_detail_id]" value="{{ $detil->id }}" required>
<td width="10%">
    <input type="text" class="form-control barcode" name="stocks[{{ $key }}][barcode]" value="{{ old("stocks.$key.barcode", '') }}">
</td>

        {{-- Product Dropdown --}}
 <td width="30%">
    <div class="product-select-wrapper">
        <select name="stocks[{{ $key }}][product_id]" class="form-control product-select" required style="flex:1; min-width:0; width:100%; max-width:100%; box-sizing:border-box; padding-right:30px;">
            @foreach($products as $product)
                <option value="{{ $product->id }}" {{ $detil->item_id == $product->id ? 'selected' : '' }}>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>
        <span class="get-price-btn" title="Check price history" role="button">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path>
                <circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle>
            </svg>
        </span>
    </div>
</td>

    {{-- Unit Dropdown --}}
    <td width="12%">
        @php
            $units = $productDetails[$detil->item_id] ?? [];
            $selectedUnit = [
                'id' => $detil->unit_id,
                'name' => $detil->unitDetail->name ?? $detil->unit // fallback if relation not loaded
            ];
            $unitExists = collect($units)->pluck('id')->contains($selectedUnit['id']);
            if (!$unitExists) {
                array_unshift($units, $selectedUnit); // add selected unit to top if not in the list
            }
        @endphp

  <select name="stocks[{{ $key }}][unit_id]" class="form-control unit-select" required>
        @foreach ($units as $unit)
            <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detil->unit ? 'selected' : '' }}>
                {{ $unit['name'] }}
            </option>
        @endforeach
    </select>
    </td>

    {{-- Quantity --}}
    <td width="1%">
        <input type="text" class="form-control quantity" name="stocks[{{ $key }}][quantity]" value="{{ $detil->quantity }}" required>
    </td>

    {{-- Rate --}}
    <td width="10%">
        <input type="text" class="form-control rate" name="stocks[{{ $key }}][rate]" value="{{ $detil->rate }}" required>
    </td>
      <td width="8%">
     <input type="text" class="form-control sa_price" name="stocks[{{ $key }}][sa_price]"  step="any"  style="color: green;">
    </td>

    {{-- Tax --}}
    <td width="10%">
        <input type="text" class="form-control tax_amt" name="stocks[{{ $key }}][tax]" value="{{ $detil->tax_amt }}" required>
    </td>

    {{-- Total --}}
    <td width="15%">
        <input type="hidden" class="form-control taxable" name="stocks[{{ $key }}][taxable]" value="{{ $detil->taxable }}">
        <input type="text" class="form-control amount" name="stocks[{{ $key }}][total]" value="{{ $detil->amount }}" required readonly>
    </td>
  <td width="8%">
     <input type="text" class="form-control description" name="stocks[{{ $key }}][description]" >
    </td>
    {{-- Remove Button --}}
    <td width="4%">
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

                        <!-- Summary Section -->
                    <!-- Summary Section -->
<div class="summary-strip mt-4">
    <div class="summary-field">
        <label for="total">Total</label>
        <input type="text" class="form-control text-end" id="total" name="total" readonly>
    </div>
    <div class="summary-field">
        <label for="discount_type">Discount Type</label>
        <select class="form-control" name="discount_type" id="discount_type">
            <option value="1" selected>Percentage</option>
            <option value="0">Amount</option>
        </select>
    </div>
    <div class="summary-field">
        <label for="discount">Discount Value</label>
        <input type="text" class="form-control text-end" id="discount" name="discount">
    </div>
    <div class="summary-field">
        <label for="sub_total">Sub Total</label>
        <input type="text" class="form-control text-end" id="sub_total" name="sub_total" readonly>
    </div>
    <div class="summary-field">
        <label for="total_tax">Total VAT</label>
        <input type="text" class="form-control text-end" id="total_tax" name="total_tax" readonly>
    </div>
    <div class="summary-field">
        <label for="round_off">Round Off</label>
        <input type="text" class="form-control text-end" id="round_off" name="round_off">
    </div>
    <div class="summary-field summary-field-highlight">
        <label for="grand_total">Grand Total</label>
        <input type="text" class="form-control text-end" id="grand_total" name="grand_total" readonly>
    </div>
</div>

<div class="mt-3">
    <label for="narration">Narration:</label>
    <input type="text" class="form-control" id="narration" name="narration">
</div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                       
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


@endsection
@section('script')
<script>
    let storeVat = {{ $storeVat }} / 100;
</script>
<script>
        document.getElementById('formId').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
   $(document).ready(function () {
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
              <input type="hidden" class="form-control grn_id" name="stocks[${rowIdx}][grn_id]" value="0" required>
                <input type="hidden" class="form-control grn_detail_id" name="stocks[${rowIdx}][grn_detail_id]" value="0" required>
                 <td width="10%"> 
                    <input type="text" class="form-control barcode" name="stocks[${rowIdx}][barcode]">
                </td>
                 <td width="30%">
            <div class="product-select-wrapper">
                <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required style="flex:1; min-width:0; width:100%; max-width:100%; box-sizing:border-box; padding-right:30px;">
                    <option value="">-- Select Product --</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
                <span class="get-price-btn" title="Check price history" role="button">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path>
                        <circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle>
                    </svg>
                </span>
            </div>
        </td>
                <td width="12%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td width="1%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
              <td width="8%">
                    <input type="text" class="form-control sa_price" name="stocks[${rowIdx}][sa_price]" value="0" step="any" style="color: green;" >
                </td>
                    <td width="10%">
                        <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                    </td>
              
                <td width="15%">
                 <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0" >
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                 <td width="8%">
                <input type="text" class="form-control description" name="stocks[${rowIdx}][description]" >
                 </td>
                <td width="4%">
                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                </td>
            </tr>`;

        $('#stocks-container').append(newRow);

        // Reinitialize Select2 for the new dropdown
        $(`#stocks-container tr:last-child .product-select`).select2({
            placeholder: '-- Select Product --',
            allowClear: true
        });

        rowIdx++;
    }

    // Event binding for adding a new row
    $('#add-row').on('click', addNewRow);

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
    });

         $(document).on('keyup change', '.rate', function () {
         let val = $(this).val();
    if (val.includes('.')) {
        let parts = val.split('.');
        if (parts[1].length > 3) {
            $(this).val(parseFloat(val).toFixed(2));
        }
    }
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

    $row.find('.tax_amt').val(taxAmount.toFixed(2));
    $row.find('.taxable').val(rowAmount.toFixed(2));
    $row.find('.amount').val(totalAmount.toFixed(2));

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

        $row.find('.taxable').val(taxable.toFixed(2));
        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));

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
        $('#sub_total').val(subTotal.toFixed(2));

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
         totalTax = Number(totalTax.toFixed(2));
        taxAmount=totalTax;
    } else {
        grandTotal = subTotal + taxAmount;
         taxAmount=taxAmount;
    }

   
        // const taxAmount = subTotal * 0.05;
        $('#total_tax').val(taxAmount.toFixed(2));

         grandTotal = subTotal + taxAmount;
        $('#grand_total').val(grandTotal.toFixed(2));

        applyRoundOff();
    }

    // $('#round_off').on('keyup', function () {
    //     applyRoundOff();
    // });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
  $(document).ready(function () {
        calculateTotal(); // Now it will work
    });
    // $('#round_off').on('keyup', function () {
    //     applyRoundOff();
    // });
    $('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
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
        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    }

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
});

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

    <script>
// ========== PRICE CHECK POPUP ==========
// Click handler for price check icon
$(document).on('click', '.get-price-btn', function(e) {
    e.stopPropagation();
    e.preventDefault();
    
    let row = $(this).closest('tr');
    let product_id = row.find('.product-select').val();
    let supplier_id = $('#supplier_id').val();
    let report_type = 'All';

    if (product_id) {
        // Show loading indicator
        // Swal.fire({
        //     // title: 'Loading...',
        //     // text: 'Fetching price history...',
        //     allowOutsideClick: false,
        //     showConfirmButton: false,
        //     didOpen: () => {
        //         Swal.showLoading();
        //     }
        // });
        
        $.ajax({
            url: "{{ route('price_check_popup') }}",
            type: "GET",
            data: {
                supplier_id: supplier_id,
                product_id: product_id,
                report_type: report_type
            },
            success: function(response) {
                Swal.close();
                
                if (response.results && response.results.length > 0) {
                    let table = '<div><table class="table table-bordered table-striped" style="font-size:13px;"><thead><tr>' +
                        '<th>Date</th><th>Supplier</th><th>Type</th><th>Invoice No</th><th>Unit</th><th>Rate</th><th>Qty</th><th>Amount</th><th>User</th>' +
                        '</tr></thead><tbody>';

                    response.results.forEach(function(item) {
                        table += `<tr>
                            <td>${item.master?.[0]?.in_date || ''}</td>
                            <td>${item.customer?.[0]?.name || ""}</td>
                            <td>${item.type}</td>
                            <td>${item.master?.[0]?.invoice_no || ''}</td>
                            <td>${item.units?.[0]?.name || ''}</td>
                            <td class="text-end">${item.display_rate ?? ''}</td>
                            <td class="text-end">${item.quantity}</td>
                            <td class="text-end">${item.amount}</td>
                            <td>${item.user?.[0]?.name || ''}</td>
                        </tr>`;
                    });

                    table += '</tbody></table></div>';

                    Swal.fire({
                        title: 'Price Check',
                        html: table,
                        width: '85%',
                        confirmButtonText: 'Close',
                       
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'No Data Found',
                        text: 'No price history found for this product.',
                        confirmButtonText: 'OK'
                    });
                }
            },
            error: function(xhr) {
                Swal.close();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to fetch price history. Please try again.',
                    confirmButtonText: 'OK'
                });
                console.error('Price check error:', xhr.responseText);
            }
        });
    } else {
        Swal.fire({
            icon: 'warning',
            title: 'No Product Selected',
            text: 'Please select a product first.',
            confirmButtonText: 'OK'
        });
    }
});

// Tab key on quantity field - trigger price check
$(document).on('keydown', '.quantity', function(e) {
    if (e.key === 'Tab') {
        e.preventDefault();
        let row = $(this).closest('tr');
        let product_id = row.find('.product-select').val();
        let supplier_id = $('#supplier_id').val();
        let report_type = 'All';

        if (product_id) {
            $.ajax({
                url: "{{ route('price_check_popup') }}",
                type: "GET",
                data: {
                    supplier_id: supplier_id,
                    product_id: product_id,
                    report_type: report_type
                },
                success: function(response) {
                    if (response.results && response.results.length > 0) {
                        let table = '<div><table class="table table-bordered table-striped" style="font-size:13px;"><thead><tr>' +
                            '<th>Date</th><th>Supplier</th><th>Type</th><th>Invoice No</th><th>Unit</th><th>Rate</th><th>Qty</th><th>Amount</th><th>User</th>' +
                            '</tr></thead><tbody>';

                        response.results.forEach(function(item) {
                            table += `<tr>
                                <td>${item.master?.[0]?.in_date || ''}</td>
                                <td>${item.customer?.[0]?.name || ""}</td>
                                <td>${item.type}</td>
                                <td>${item.master?.[0]?.invoice_no || ''}</td>
                                <td>${item.units?.[0]?.name || ''}</td>
                                <td class="text-end">${item.display_rate ?? ''}</td>
                                <td class="text-end">${item.quantity}</td>
                                <td class="text-end">${item.amount}</td>
                                <td>${item.user?.[0]?.name || ''}</td>
                            </tr>`;
                        });

                        table += '</tbody></table></div>';

                        Swal.fire({
                            title: 'Price Check',
                            html: table,
                            width: '85%',
                            confirmButtonText: 'Close',
                        });
                    } else {
                        Swal.fire({
                            icon: 'info',
                            title: 'No Data Found',
                            text: 'No price history found for this product.',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to fetch price history.',
                        confirmButtonText: 'OK'
                    });
                }
            });
        }
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@endsection