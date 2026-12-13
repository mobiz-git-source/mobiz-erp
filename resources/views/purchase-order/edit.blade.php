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
      <div class="mz-hero"><div><h1>Edit purchase order</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('purchase-order/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    

                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('purchase-order.update') }}" method="post">
                        {{ csrf_field() }}
                            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

<input type="hidden" name="purchase_id" value="{{$purchase->id}}">
                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-4">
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
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date"  value="{{$purchase->ref_date}}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Delivery Date:</label>
                                    <input type="date" class="form-control" name="dalivery_date" id="dalivery_date" value="{{$purchase->dalivery_date}}">
                                
                                </div>
                        </div>

                          
                                               <div class="col-md-12">
    <div class="form-group">
        <label for="delivery_terms" class="required">Delivery Terms:</label>
        <textarea class="form-control" name="delivery_terms" id="delivery_terms" rows="3">{{$purchase->delivery_terms}}</textarea>
    </div>
</div>
                        <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Payment Terms:</label>
                                    <input type="text" class="form-control" name="peyment_terms" id="peyment_terms" value="{{$purchase->peyment_terms}}">
                                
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
                                            <th>Quantity</th>
                                            <th>Rate</th>
                                            <th>Vat</th>
                                            <th>Total</th>
                                            <th>Description</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                                    @if($purchase)
                                    @foreach($purchase->detail as $key => $detil)
                                        <tr>
                                            <td width="40%">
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
                                            <td width="15%">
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
                                            <td width="10%">
                                                <input type="text" class="form-control quantity" name="stocks[{{ $key }}][quantity]" value="{{$detil->quantity}}" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate" name="stocks[{{ $key }}][rate]" value="{{$detil->rate}}" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control tax_amt" name="stocks[{{ $key }}][tax]" value="{{$detil->tax_amt}}" required>
                                            </td>
                                            <td width="10%">
                                            <input type="hidden" class="form-control taxable" name="stocks[{{ $key }}][taxable]" value="{{$detil->taxable}}" >
                                                <input type="text" class="form-control amount" name="stocks[{{ $key }}][total]" value="{{$detil->amount}}" required readonly>
                                            </td>
                                             <td width="10%">
                                                <input type="text" class="form-control description" name="stocks[{{ $key }}][description]" value="{{$detil->product_description}}" >
                                            </td>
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

                        <!-- Summary Section (one row, as on purchase invoice) -->
                        <div class="summary-strip mt-4">
                            <div class="summary-field">
                                <label for="total">Total</label>
                                <input type="text" class="form-control text-end" id="total" name="total" value="{{$purchase->total}}" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="discount_type">Discount Type</label>
                                <select class="form-control" name="discount_type" id="discount_type">
                                    <option value="1" {{ (string) ($purchase->discount_type ?? 1) === '1' ? 'selected' : '' }}>Percentage</option>
                                    <option value="0" {{ (string) ($purchase->discount_type ?? 1) === '0' ? 'selected' : '' }}>Amount</option>
                                </select>
                            </div>
                            <div class="summary-field">
                                <label for="discount">Discount Value</label>
                                <input type="text" class="form-control text-end" id="discount" name="discount" value="{{$purchase->discount}}">
                            </div>
                            <div class="summary-field">
                                <label for="sub_total">Sub Total</label>
                                <input type="text" class="form-control text-end" id="sub_total" name="sub_total" value="{{ $purchase->total - ($purchase->discounted_amount ?? $purchase->discount) }}" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="total_tax">Total VAT</label>
                                <input type="text" class="form-control text-end" id="total_tax" name="total_tax" value="{{$purchase->total_tax}}" readonly>
                            </div>
                            <div class="summary-field">
                                <label for="round_off">Round Off</label>
                                <input type="text" class="form-control text-end" id="round_off" name="round_off" value="{{$purchase->round_off}}">
                            </div>
                            <div class="summary-field summary-field-highlight">
                                <label for="grand_total">Grand Total</label>
                                <input type="text" class="form-control text-end" id="grand_total" name="grand_total" value="{{$purchase->grand_total}}" readonly>
                            </div>
                        </div>
                        <div class="mt-3">
                            <label for="narration">Narration</label>
                            <input type="text" class="form-control" id="narration" name="narration" value="{{$purchase->narration}}">
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                        <a class="btn btn-minier btn-danger btn-edit" href="{{ route('purchase-order/cancel', ['id' => $purchase->id]) }}" onclick="return confirmDelete()">Cancel</a>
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


@endsection
@section('script')
<script>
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
                <td width="40%">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td width="15%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td width="10%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
              
                    <td width="10%">
                        <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                    </td>
              
                <td width="10%">
                 <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0" >
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                
 <td width="10%">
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
                            row.find('.unit-select').append(`<option value="${unit.id}">${unit.name}</option>`);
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
        const taxRate = 0.05; // Example tax rate (5%)

        const rowAmount = quantity * rate;
        const taxable = quantity * rate;
        const taxAmount = rowAmount * taxRate;

        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.taxable').val(taxable.toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));

        calculateTotal();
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

        // const taxAmount = subTotal * 0.05;
        $('#total_tax').val(taxAmount.toFixed(2));

        const grandTotal = subTotal + taxAmount;
        $('#grand_total').val(grandTotal.toFixed(2));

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
function confirmDelete() {
    return confirm('Are you sure you want to Cancel this Purchase Order? This action cannot be undone.');
}
</script>
@endsection