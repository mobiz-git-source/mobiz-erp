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
      <div class="mz-hero"><div><h1>Edit Proforma Invoice</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('proforma-invoice/list')])</div></div>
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

                    <!-- Edit Form -->
                    <form class="form-sample" action="{{ route('proforma-invoice.update', $proformaInvoice->id) }}" method="POST">
                        @csrf
                        @method('PUT')
    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                        <!-- Warehouse, Customer, Date, and VAT Section -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="customer_id" class="required">Select Customer:</label>
                                    <select name="customer_id" id="customer_id" class="form-control select2" required>
                                        <option value="">-- Select Customer --</option>
                                        @foreach($customer as $custom)
                                            <option value="{{ $custom->id }}" {{ $proformaInvoice->customer_id == $custom->id ? 'selected' : '' }}>{{ $custom->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" required value="{{ old('in_date', $proformaInvoice->in_date) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="vat_toggle" class="required">Vat:</label>
                                    <select class="form-control" name="vat_toggle" id="vat_toggle" >
                                        <option value="1" {{ $proformaInvoice->vat_toggle == 1 ? 'selected' : '' }}>Vat</option>
                                        <option value="0" {{ $proformaInvoice->vat_toggle == 0 ? 'selected' : '' }}>No Vat</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="warehouse_id" class="required">Warehouse:</label>
                                    <select class="form-control" name="warehouse_id" id="warehouse_id" >
                                        @foreach($warehouse as $warehous)
                                            <option value="{{ $warehous->id }}" {{ $proformaInvoice->warehouse_id == $warehous->id ? 'selected' : '' }}>
                                                {{ $warehous->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Products Table -->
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
                                        @foreach($proformaInvoice->detail as $index => $stock)
                                        <tr>
                                            <td width="40%">
                                                <input type="text" class="form-control" name="stocks[{{ $index }}][product_id]" value="{{ $stock->item_id }}" required>
                                            </td>
                                            <td width="10%">
                                                <select name="stocks[{{ $index }}][unit_id]" class="form-control unit-select" required>
                                                    @foreach($units as $unit)
                                                        <option value="{{ $unit->id }}" {{ $stock->unit_id == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td width="10%">
                                                <select class="form-control product_type" name="stocks[{{ $index }}][product_type]">
                                                    @foreach($productType as $type)
                                                        <option value="{{ $type->id }}" {{ $stock->product_type == $type->id ? 'selected' : '' }}>
                                                            {{ $type->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control quantity" name="stocks[{{ $index }}][quantity]" value="{{ $stock->quantity }}" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate" name="stocks[{{ $index }}][rate]" value="{{ $stock->mrp }}" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control tax_amt" name="stocks[{{ $index }}][tax]" value="{{ $stock->tax_amt }}" required>
                                            </td>
                                            <td width="8%">
                                                <input type="hidden" class="form-control taxable" name="stocks[{{ $index }}][taxable]" value="{{ $stock->taxable }}">
                                                <input type="text" class="form-control amount" name="stocks[{{ $index }}][total]" value="{{ $stock->amount }}" readonly>
                                            </td>
                                            <td width="4%">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td>
                                        </tr>
                                        @endforeach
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
                                        <input type="text" class="form-control" id="total" name="total" value="{{ old('total', $proformaInvoice->total) }}" readonly>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="discount_type">Discount:</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1" {{ $proformaInvoice->discount_type == 1 ? 'selected' : '' }}>Percentage</option>
                                            <option value="0" {{ $proformaInvoice->discount_type == 0 ? 'selected' : '' }}>Amount</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="discount_value">Value:</label>
                                        <input type="number" class="form-control" id="discount" name="discount" step="any" min="0" value="{{ old('discount', $proformaInvoice->discount) }}">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="sub_total">Sub Total:</label>
                                        <input type="text" class="form-control" id="sub_total" name="sub_total" value="{{ old('sub_total', $proformaInvoice->sub_total) }}" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="total_tax">Total Vat:</label>
                                        <input type="text" class="form-control" id="total_tax" name="total_tax" value="{{ old('total_tax', $proformaInvoice->total_tax) }}" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="round_off">Round Off:</label>
                                        <input type="text" class="form-control" id="round_off" name="round_off" value="{{ old('round_off', $proformaInvoice->round_off) }}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="grand_total">Grand Total:</label>
                                        <input type="text" class="form-control" id="grand_total" name="grand_total" value="{{ old('grand_total', $proformaInvoice->grand_total) }}" readonly>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" value="{{ old('narration', $proformaInvoice->narration) }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary">
                                Update <i class="fas fa-save"></i>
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
     const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
$(document).ready(function () {
    // Initialize Select2 for customer dropdown
    $('#customer_id').select2({
        placeholder: "-- Select Customer --",
        allowClear: true,
        width: '100%'
    });

    // Use the correct relation name here: detail
    let rowIdx = {{ $proformaInvoice->detail ? $proformaInvoice->detail->count() : 0 }};

    // Add new row function (similar to create page)
    function addNewRow() {
        const newRow = `
            <tr>
                <td width="40%">
                    <input type="text" class="form-control" name="stocks[${rowIdx}][product_id]" required>
                </td>
                <td width="10%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td width="10%">
                    <select class="form-control product_type" name="stocks[${rowIdx}][product_type]">
                        @foreach($productType as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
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
                <td width="8%">
                    <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0">
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
                </td>
                <td width="4%">
                    <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                </td>
            </tr>`;
        $('#stocks-container').append(newRow);
        rowIdx++;
    }

    // Add new row event
    $('#add-row').on('click', addNewRow);

    // Remove row event
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal();
    });

    // Recalculate totals on quantity, rate, tax, or product type change
    function recalcRow($row) {
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const productType = parseInt($row.find('.product_type').val()) || 0;
        let rate = 0;
        if(productType === 1) {
            rate = parseFloat($row.find('.rate').val()) || 0;
        }
        const vat = $('#vat_toggle').val();
        const taxRate = vat == 1 ? 0.05 : 0;

        const rowAmount = quantity * rate;
        const taxAmount = rowAmount * taxRate;

        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
        $row.find('.taxable').val(rowAmount.toFixed(currencyDecimals));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));
    }

    $(document).on('keyup change', '.quantity, .rate, .product_type', function () {
        const $row = $(this).closest('tr');
        recalcRow($row);
        calculateTotal();
    });

    $(document).on('keyup change', '.tax_amt', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        var productType = parseFloat($row.find('.product_type').val()) || 0;
        var rate = (productType == 1) ? (parseFloat($row.find('.rate').val()) || 0) : 0;
        const taxAmt = parseFloat($row.find('.tax_amt').val()) || 0;

        const rowAmount = quantity * rate;
        const taxable = quantity * rate;
        const taxAmount = taxAmt;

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

        var vat = parseInt($('#vat_toggle').val()) || 0;

        $('.tax_amt').each(function () {
            taxAmount += parseFloat($(this).val()) || 0;
        });

        var taxRate = (vat === 1) ? 0.05 : 0;
        if(discountAmt > 0) {
            taxAmount = subTotal * taxRate;
        }

        $('#total_tax').val(taxAmount.toFixed(currencyDecimals));

        const grandTotal = subTotal + taxAmount;

        $('#grand_total').val(grandTotal.toFixed(currencyDecimals));
        applyRoundOff();
    }

    // Round off adjustment
    $('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
        $('#amount_paid').val(adjustedGrandTotal.toFixed(currencyDecimals));
    });

    $('#discount_type').on('change', function() {
        calculateTotal();
    });

    $('#discount').on('keyup change', function () {
        calculateTotal();
    });

    $('#vat_toggle').on('change', function() {
        calculateTotal();
        $('.mrp, .quantity').trigger('change');
    });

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

    // Initial total calculation on page load
    calculateTotal();
});
</script>
@endsection
