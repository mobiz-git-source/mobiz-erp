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
      <div class="mz-hero"><div><h1>Edit Purchase Return</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('warehouse-purchase-return/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title mb-0">Add Purchase Return</h4>
                        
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
                    <!-- Form Start -->
<form class="form-sample" action="{{ route('warehouse-purchase-return.update', $purchase->id) }}" method="POST" id="formId">
    @csrf
    @method('PUT')
    <input type="hidden" name="idempotency_token" id="idempotency_token" value="">
    <!-- <input type="hidden" name="purchase_id" value="{{ $purchase->id }}"> -->
                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="warehouse_id" class="required">Select Warehouse:</label>
                                    <select name="warehouse_id" id="warehouse_id" class="form-control" required>
                                        <option value="">-- Select Warehouse --</option>
                                        @foreach($warehouse as $warehous)
                                            <option value="{{ $warehous->id }}"
                                                {{ isset($purchase) && $purchase->warehouse_id == $warehous->id ? 'selected' : '' }}>
                                                {{ $warehous->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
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
                                    <label for="ref_no" class="required">Purchase Return No:</label>
                                    <input type="text" class="form-control"  id="ref_no" value="{{$purchase->invoice_no}}" Readonly>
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
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-striped mt-3" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th width="25%">Product</th>
            <th width="12%">Unit</th>
            <th width="13%">Quantity</th>
            <th width="13%">Rate</th>
            <th width="12%">Vat</th>
            <th width="13%">Total</th>
            <th width="12%">Description</th>
            <th width="5%"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                            @if($purchase)
@foreach($purchase->detail as $key => $detil)
<tr>
    <input type="hidden" name="stocks[{{ $key }}][id]" value="{{ $detil->id }}">
    <td>
        <select name="stocks[{{ $key }}][product_id]" class="form-control product-select" required>
            @foreach($products as $product)
                <option value="{{ $product->id }}" {{ $detil->item_id == $product->id ? 'selected' : '' }}>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        @php
            $units = $productDetails[$detil->item_id] ?? [];
            $selectedUnit = ['id' => $detil->unit_id, 'name' => $detil->unit];
            if (!in_array($selectedUnit, $units)) {
                array_unshift($units, $selectedUnit);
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
    <td>
        <input type="text" class="form-control quantity text-end" style="text-align:right;" name="stocks[{{ $key }}][quantity]" value="{{$detil->quantity}}" required>
    </td>
    <td>
        <input type="text" class="form-control rate text-end" style="text-align:right;" name="stocks[{{ $key }}][rate]" value="{{ round($detil->rate, $currencyDecimals) }}" required>
    </td>
    <td>
        <input type="text" class="form-control tax_amt text-end" style="text-align:right;" name="stocks[{{ $key }}][tax]" value="{{$detil->tax_amt}}" required>
    </td>
    <td>
        <input type="hidden" class="form-control taxable" name="stocks[{{ $key }}][taxable]" value="{{$detil->taxable}}">
        <input type="text" class="form-control amount text-end" style="text-align:right;" name="stocks[{{ $key }}][total]" value="{{$detil->amount}}" required readonly>
    </td>
    <td>
        <input type="text" class="form-control description" name="stocks[{{ $key }}][description]" value="{{$detil->product_description}}">
    </td>
    <td>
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
                        <div class="card mt-4">
                            <div class="card-body">
                                <div class="row align-items-end">
                                    <div class="col mb-3">
                                        <label for="total">Total:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="total" name="total" value="{{$purchase->total}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="discount_type">Discount Type:</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1" {{ $purchase->discount_type == 1 ? 'selected' : '' }}>Percentage</option>
                                            <option value="0" {{ $purchase->discount_type == 0 ? 'selected' : '' }}>Amount</option>
                                        </select>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="discount">Discount Value:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="discount" name="discount" value="{{$purchase->discount}}">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="sub_total">Sub Total:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="sub_total" name="sub_total" value="{{$purchase->total-$purchase->discounted_amount}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="total_tax">Total Vat:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="total_tax" name="total_tax" value="{{$purchase->total_tax}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="round_off">Round Off:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="round_off" name="round_off" value="{{$purchase->round_off}}">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="grand_total" class="text-primary">Grand Total:</label>
                                        <input type="text" class="form-control text-end border-primary text-primary bg-light" style="text-align:right;" id="grand_total" name="grand_total" value="{{$purchase->grand_total}}" readonly>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" value="{{$purchase->narration}}" >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4" style="text-align:right;">
                        {{-- POST via the separate form below (a form cannot sit inside the edit form) --}}
                        <button type="submit" form="cancelReturnForm" class="btn btn-minier btn-danger btn-edit" onclick="return confirmDelete()">Cancel</button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                Submit <i class="fas fa-save"></i>
                            </button>
                        </div>
                        
                    </form>
                    <form id="cancelReturnForm" method="POST" action="{{ route('warhouse-purchase-return/cancel', $purchase->id) }}">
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
     const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
    // Idempotency: one UUID per page load — same guard used on the create
    // form and in PosSalesController@store's insertOrIgnore check.
    document.getElementById('idempotency_token').value =
        (window.crypto && crypto.randomUUID) ? crypto.randomUUID() :
        'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            let r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });

    document.getElementById('formId').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true;
        submitButton.innerHTML = 'Submitting...';
    });

    $(document).ready(function () {
        // Store VAT from controller (convert percentage to decimal)
        let storeVat = {{ $storeVat }} / 100;
        
        // Initialize Select2 for existing product dropdowns
        $('.product-select').select2({
            placeholder: '-- Select --',
            allowClear: true
        });

let rowIdx = $('#stocks-container tr').length;
 // Replace the entire calculateRowVAT function with:
function calculateRowVAT($row) {
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const taxable = quantity * rate;
    const taxInput = $row.find('.tax_amt');

    // If VAT was manually set, DON'T auto-calculate
    if (taxInput.data('manual') === true) {
        // Keep user's manual VAT value
        const manualVat = parseFloat(taxInput.val()) || 0;
        const amount = taxable + manualVat;
        $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
        $row.find('.amount').val(amount.toFixed(currencyDecimals));
    } else {
        // Auto-calculate VAT
        const taxAmount = taxable * storeVat;
        taxInput.val(taxAmount.toFixed(currencyDecimals));
        const amount = taxable + taxAmount;
        $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
        $row.find('.amount').val(amount.toFixed(currencyDecimals));
    }
}

// Modify the tax_amt change handler:
$(document).on('keyup change', '.tax_amt', function () {
    const $row = $(this).closest('tr');
    const manualVal = $(this).val();
    
    // Set manual flag if user enters any non-zero/non-empty value
    if (manualVal !== '' && manualVal !== '0') {
        $(this).data('manual', true);
        
        // Calculate with manual VAT
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxable = quantity * rate;
        const manualTax = parseFloat(manualVal) || 0;
        const amount = taxable + manualTax;
        
        $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
        $row.find('.amount').val(amount.toFixed(currencyDecimals));
    } else {
        // Clear manual flag and auto-calculate
        $(this).data('manual', false);
        calculateRowVAT($row);
    }
    
    calculateTotal();
});


function addNewRow() {
    const newRow = `
        <tr>
            <!-- IMPORTANT: Do NOT include an id hidden field for new rows -->
            <td>
                <select name="stocks[${Date.now()}][product_id]" class="form-control product-select" required>
                    <option value="">-- Select Product --</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <select name="stocks[${Date.now()}][unit_id]" class="form-control unit-select" required>
                    <option value="">Unit</option>
                </select>
            </td>
            <td>
                <input type="text" class="form-control quantity text-end" style="text-align:right;" name="stocks[${Date.now()}][quantity]" value="0" required>
            </td>
            <td>
                <input type="text" class="form-control rate text-end" style="text-align:right;" name="stocks[${Date.now()}][rate]" value="0" step="0.01" min="0" required>
            </td>
            <td>
                <input type="text" class="form-control tax_amt text-end" style="text-align:right;" name="stocks[${Date.now()}][tax]" value="0" required>
            </td>
            <td>
                <input type="hidden" class="form-control taxable" name="stocks[${Date.now()}][taxable]" value="0">
                <input type="text" class="form-control amount text-end" style="text-align:right;" name="stocks[${Date.now()}][total]" value="0" readonly>
            </td>
            <td>
                <input type="text" class="form-control description" name="stocks[${Date.now()}][description]">
            </td>
            <td>
                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
            </td>
        </tr>`;

    $('#stocks-container').append(newRow);
    
    // Reinitialize Select2 for the new dropdown
    $(`#stocks-container tr:last-child .product-select`).select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });
    
    const $newRow = $('#stocks-container tr:last-child');
    calculateRowVAT($newRow);
    
    rowIdx++;
}

        // Event binding for adding a new row
        $('#add-row').on('click', addNewRow);

        // Remove row
        $('#stocks-container').on('click', '.remove-row', function () {
            $(this).closest('tr').remove();
            calculateTotal();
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
                        // Calculate VAT after units are loaded
                        calculateRowVAT(row);
                        calculateTotal();
                    },
                    error: function () {
                        alert('Failed to load units.');
                        // Still calculate VAT even if units fail
                        calculateRowVAT(row);
                        calculateTotal();
                    }
                });
            } else {
                // Reset VAT calculation if product is cleared
                calculateRowVAT(row);
                calculateTotal();
            }
        });

        // Handle rate/quantity changes - auto-calculate VAT
        $(document).on('keyup change', '.rate, .quantity', function () {
            const $row = $(this).closest('tr');
            calculateRowVAT($row);
            calculateTotal();
        });
$(document).on('keyup change', '.tax_amt', function () {
    $(this).data('manual', true);
});
        // Handle manual VAT entry
        $(document).on('keyup change', '.tax_amt', function () {
            const $row = $(this).closest('tr');
            const quantity = parseFloat($row.find('.quantity').val()) || 0;
            const rate = parseFloat($row.find('.rate').val()) || 0;
            const manualTax = parseFloat($(this).val()) || 0;
            
            const taxable = quantity * rate;
            const amount = taxable + manualTax;
            
            $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
            $row.find('.amount').val(amount.toFixed(currencyDecimals));
            
            calculateTotal();
        });

        // Reset to store VAT when manual VAT field is cleared
     $(document).on('blur', '.tax_amt', function () {
    if ($(this).val() === '' || $(this).val() === '0') {
        $(this).data('manual', false);
        calculateRowVAT($(this).closest('tr'));
        calculateTotal();
    }
});



        // Rate decimal formatting
        $(document).on('keyup change', '.rate', function () {
            let val = $(this).val();
            if (val.includes('.')) {
                let parts = val.split('.');
                if (parts[1].length > 2) {
                    $(this).val(parseFloat(val).toFixed(currencyDecimals));
                }
            }
        });

// Calculate overall totals
// ✅ FIX: Renamed from roundToTwo and made dynamic
function roundToCurrency(val) {
    const scale = Math.pow(10, currencyDecimals);
    return Math.round((val + Number.EPSILON) * scale) / scale;
}

function calculateTotal() {
    let total = 0;
    let taxTotal = 0;
    const scale = Math.pow(10, currencyDecimals);
    
    $('.taxable').each(function () {
        total += parseFloat($(this).val()) || 0;
    });
    
    // Sum all VAT values (manual or auto-calculated)
    $('.tax_amt').each(function () {
        taxTotal += parseFloat($(this).val()) || 0;
    });
    
    const discountType = parseInt($('#discount_type').val()) || 0;
    const discount = parseFloat($('#discount').val()) || 0;
    
    let discountAmt = 0;
    if (discountType === 1) {
        discountAmt = (total * discount) / 100;
    } else {
        discountAmt = discount;
    }
    
    const subTotal = total - discountAmt;
    const roundOff = parseFloat($('#round_off').val()) || 0;
    
    // ✅ FIX: Use dynamic scale (100 → 1000 for 3dp) instead of hardcoded 100
    const taxTotalRounded = Math.round(taxTotal * scale) / scale;
    const grandTotal = subTotal + taxTotalRounded + roundOff;
    
    $('#total').val(roundToCurrency(total).toFixed(currencyDecimals));
    $('#sub_total').val(roundToCurrency(subTotal).toFixed(currencyDecimals));
    $('#total_tax').val(taxTotalRounded.toFixed(currencyDecimals));
    $('#grand_total').val(roundToCurrency(grandTotal).toFixed(currencyDecimals));
}

        // Event handlers
        $('#discount_type').on('change', function() {
            calculateTotal();
        });
        
        $('#discount').on('keyup change', function() {
            calculateTotal();
        });
        
        $('#round_off').on('keyup change', function() {
            calculateTotal();
        });

        // Calculate VAT for existing rows on page load
       // In existing rows initialization:
$('#stocks-container tr').each(function() {
    const taxInput = $(this).find('.tax_amt');
    // If existing VAT doesn't match auto-calculated value, it's manual
    const quantity = parseFloat($(this).find('.quantity').val()) || 0;
    const rate = parseFloat($(this).find('.rate').val()) || 0;
    const taxable = quantity * rate;
    const autoVat = taxable * storeVat;
    const currentVat = parseFloat(taxInput.val()) || 0;
    
   if (Math.abs(currentVat - autoVat) > Math.pow(10, -currencyDecimals)) {
    taxInput.data('manual', true);
}
    calculateRowVAT($(this));
});
        calculateTotal();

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
    return confirm('Are you sure you want to Cancel this Purchase? This action cannot be undone.');
}
</script>

@endsection