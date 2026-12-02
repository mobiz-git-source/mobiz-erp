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
      <div class="mz-hero"><div><h1>Add GRN (Goods Receipt Note)</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('purchase-grn/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    
                    
                    @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    @endif
                    
                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('purchase-grn/store') }}" method="post" id="formId">
                        {{ csrf_field() }}

                        <!-- Warehouse, Supplier, Date, and Ref No Section - More compact row layout -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="warehouse_id" class="required">Select Warehouse:</label>
                                    <select name="warehouse_id" id="warehouse_id" class="form-control" required>
                                        <option value="" disabled selected>Select Warehouse</option>
                                        @foreach($warehouse as $warehous)
                                            <option value="{{ $warehous->id }}">{{ $warehous->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="supplier_id" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control select2" required>
                                        <option value="">-- Select Supplier --</option>
                                        @foreach($supplier as $supplierItem)
                                            <option value="{{ $supplierItem->id }}">{{ $supplierItem->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="in_date" class="required">GRN Date:</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" value="{{ date('Y-m-d') }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no">Supplier Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" placeholder="Enter reference number">
                                    <span id="ref_no_error" class="text-danger small"></span>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_date">Supplier Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table with improved spacing -->
                        <div class="row mt-3">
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
                                            <tr>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm barcode" name="stocks[0][barcode]" placeholder="Scan barcode">
                                                </td>
                                                <td>
                                                    <select name="stocks[0][product_id]" class="form-control form-control-sm product-select" required>
                                                        <option value="">-- Select Product --</option>
                                                        @foreach($products as $product)
                                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td>
                                                    <select name="stocks[0][unit_id]" class="form-control form-control-sm unit-select" required>
                                                        <option value="">Unit</option>
                                                    </select>
                                                </td>
                                                <td>
                                                    <input type="text" class="form-control form-control-sm batch_code" name="stocks[0][batch_code]" placeholder="Batch code">
                                                </td>
                                                <td>
                                                    <input type="date" class="form-control form-control-sm expiry" name="stocks[0][expiry]">
                                                </td>
                                                <td>
                                                    <input type="number" step="any" class="form-control form-control-sm quantity" name="stocks[0][quantity]" value="0" required>
                                                </td>
                                                <td>
                                                    <input type="number" step="any" class="form-control form-control-sm rate" name="stocks[0][rate]" value="0" required>
                                                </td>
                                                <td>
                                                    <input type="number" step="any" class="form-control form-control-sm sa_price" name="stocks[0][sa_price]" style="color: green; font-weight:500;">
                                                </td>
                                                <td>
                                                    <input type="number" step="any" class="form-control form-control-sm tax_amt" name="stocks[0][tax]" value="0" required>
                                                </td>
                                                <td>
                                                    <input type="hidden" class="taxable" name="stocks[0][taxable]" value="0">
                                                    <input type="text" class="form-control form-control-sm amount" name="stocks[0][total]" value="0" readonly style="background-color:#e9ecef;">
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-danger btn-sm remove-row" title="Remove item">&times;</button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" id="add-row" class="btn btn-primary btn-sm mt-2">
                                    <i class="mdi mdi-plus"></i> Add New Row
                                </button>
                            </div>
                        </div>

                        <!-- Summary Section with improved card layout -->
                        <div class="card mt-4 summary-card">

                            <div class="card-body">
                                <div class="row summary-row">
                                    <div class="col summary-col">
                                        <label for="total">Total</label>
                                        <input type="text" class="form-control" id="total" name="total" readonly>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="discount_type">Discount Type</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1">Percentage</option>
                                            <option value="0">Amount</option>
                                        </select>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="discount">Discount Value</label>
                                        <input type="number" step="any" class="form-control" id="discount" name="discount" placeholder="0.00">
                                    </div>
                                    <div class="col summary-col">
                                        <label for="sub_total">Sub Total</label>
                                        <input type="text" class="form-control" id="sub_total" name="sub_total" readonly>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="total_tax">Total VAT</label>
                                        <input type="text" class="form-control" id="total_tax" name="total_tax" readonly>
                                    </div>
                                    <div class="col summary-col">
                                        <label for="round_off">Round Off</label>
                                        <input type="number" step="any" class="form-control" id="round_off" name="round_off" placeholder="0.00">
                                    </div>
                                    <div class="col summary-col">
                                        <label for="grand_total" class="grand-total-label">Grand Total</label>
                                        <input type="text" class="form-control grand-total-input" id="grand_total" name="grand_total" readonly>
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" placeholder="Any additional notes...">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4">
                            <button type="reset" class="btn btn-secondary me-2">Reset</button>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                Submit GRN <i class="mdi mdi-check-circle"></i>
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
// Global variables
let qcAtGrnRequired = {{ $storeSettings->qc_at_grn === 'Required' ? 'true' : 'false' }};
let storeVat = {{ $storeVat }} / 100;
let currencyDecimals = {{ (int) $currencyDecimals }};

// Function to check QC approval for a product
function checkQCApproval(productId, batchCode, warehouseId, callback) {
    if (!qcAtGrnRequired) {
        callback(true, '');
        return;
    }

    if (!productId) {
        callback(false, 'Please select a product first');
        return;
    }

    if (!batchCode || batchCode.trim() === '') {
        callback(false, 'Please enter a batch code for QC validation');
        return;
    }

    $.ajax({
        url: "{{ route('check-qc-approval') }}",
        type: "GET",
        data: {
            product_id: productId,
            batch_code: batchCode,
            warehouse_id: warehouseId
        },
        success: function(response) {
            if (response.approved) {
                callback(true, '');
            } else {
                callback(false, `QC not approved for product "${response.product_name || 'this product'}" with batch "${batchCode}". Please verify the batch is QC approved.`);
            }
        },
        error: function(xhr) {
            let errorMsg = 'Error checking QC approval status';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            }
            callback(false, errorMsg);
        }
    });
}

// Validate all rows before form submission
function validateQCBeforeSubmit() {
    if (!qcAtGrnRequired) {
        return true;
    }

    let allValid = true;
    let errorMessages = [];

    $('tbody#stocks-container tr').each(function(index) {
        const $row = $(this);
        const productId = $row.find('.product-select').val();
        const batchCode = $row.find('.batch_code').val().trim();
        
        if (!productId || !batchCode) {
            return true;
        }

        $.ajax({
            url: "{{ route('check-qc-approval') }}",
            type: "GET",
            async: false,
            data: {
                product_id: productId,
                batch_code: batchCode,
            },
            success: function(response) {
                if (!response.approved) {
                    allValid = false;
                    const productName = $row.find('.product-select option:selected').text();
                    errorMessages.push(`Row ${index + 1} (${productName}): QC not approved for batch "${batchCode}"`);
                    $row.addClass('qc-invalid');
                } else {
                    $row.removeClass('qc-invalid').addClass('qc-valid');
                }
            },
            error: function() {
                allValid = false;
                errorMessages.push(`Row ${index + 1}: Error checking QC status`);
            }
        });
    });

    if (!allValid) {
        alert('QC Validation Failed:\n\n' + errorMessages.join('\n'));
        return false;
    }
    return true;
}

// Real-time validation when batch code changes
$(document).on('blur', '.batch_code', function() {
    if (!qcAtGrnRequired) return;

    const $row = $(this).closest('tr');
    const productId = $row.find('.product-select').val();
    const batchCode = $(this).val().trim();
    const warehouseId = $('#warehouse_id').val();

    if (productId && batchCode) {
        checkQCApproval(productId, batchCode, warehouseId, function(isApproved, message) {
            if (!isApproved) {
                alert(message);
                $row.find('.batch_code').addClass('border-danger');
            } else {
                $row.find('.batch_code').removeClass('border-danger');
            }
        });
    }
});

$(document).on('change', '.product-select', function() {
    if (!qcAtGrnRequired) return;

    const $row = $(this).closest('tr');
    const batchCode = $row.find('.batch_code').val().trim();
    const warehouseId = $('#warehouse_id').val();

    if (batchCode && warehouseId) {
        const productId = $(this).val();
        checkQCApproval(productId, batchCode, warehouseId, function(isApproved, message) {
            if (!isApproved) {
                alert(message);
                $row.find('.batch_code').addClass('border-danger');
            } else {
                $row.find('.batch_code').removeClass('border-danger');
            }
        });
    }
});

// Form submission
$(document).ready(function() {
    $('#formId').on('submit', function(e) {
        if (!validateQCBeforeSubmit()) {
            e.preventDefault();
            return false;
        }
    });
    
    $('<style>').text('.border-danger { border-color: #dc3545 !important; } .qc-invalid { background-color: #fff5f5 !important; } .qc-valid { background-color: #f0fff4 !important; }').appendTo('head');
    
    // Initialize Select2 for supplier
    $('#supplier_id').select2({
        placeholder: "-- Select Supplier --",
        allowClear: true
    });
    
    // Form submit button disable
    $('#formId').on('submit', function() {
        $('#submitBtn').prop('disabled', true).html('Submitting... <i class="fas fa-spinner fa-spin"></i>');
    });
});

// Main document ready for stock table and calculations
$(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true,
        width: '100%'
    });

    let rowIdx = 1;

    function addNewRow() {
        const newRow = `
            <tr>
                <td>
                    <input type="text" class="form-control form-control-sm barcode" name="stocks[${rowIdx}][barcode]" placeholder="Scan barcode">
                </td>
                <td>
                    <select name="stocks[${rowIdx}][product_id]" class="form-control form-control-sm product-select" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control form-control-sm unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm batch_code" name="stocks[${rowIdx}][batch_code]" placeholder="Batch code">
                </td>
                <td>
                    <input type="date" class="form-control form-control-sm expiry" name="stocks[${rowIdx}][expiry]">
                </td>
                <td>
                    <input type="number" step="any" class="form-control form-control-sm quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td>
                    <input type="number" step="any" class="form-control form-control-sm rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
                <td>
                    <input type="number" step="any" class="form-control form-control-sm sa_price" name="stocks[${rowIdx}][sa_price]" style="color: green; font-weight:500;">
                </td>
                <td>
                    <input type="number" step="any" class="form-control form-control-sm tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                </td>
                <td>
                    <input type="hidden" class="taxable" name="stocks[${rowIdx}][taxable]" value="0">
                    <input type="text" class="form-control form-control-sm amount" name="stocks[${rowIdx}][total]" value="0" readonly style="background-color:#e9ecef;">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-sm remove-row" title="Remove item">&times;</button>
                </td>
            </tr>`;

        $('#stocks-container').append(newRow);
        $(`#stocks-container tr:last-child .product-select`).select2({
            placeholder: '-- Select Product --',
            allowClear: true,
            width: '100%'
        });
        $('#stocks-container tr:last-child .barcode').focus();
        rowIdx++;
    }

    $('#add-row').on('click', addNewRow);

    $('#stocks-container').on('click', '.remove-row', function () {
        if ($('#stocks-container tr').length > 1) {
            $(this).closest('tr').remove();
        } else {
            alert("At least one product row is required.");
        }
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

    // Check ref no exist
    $('#ref_no').on('input', function () {
        let refNo = $(this).val();
        if (refNo.length > 0) {
            $.ajax({
                url: "{{ route('check.refno') }}",
                type: "GET",
                data: { ref_no: refNo },
                success: function (response) {
                    if (response.exists) {
                        $('#ref_no_error').text("This reference number already exists.");
                    } else {
                        $('#ref_no_error').text("");
                    }
                }
            });
        } else {
            $('#ref_no_error').text("");
        }
    });
    
    // Calculations
    $(document).on('keyup change', '.rate, .quantity', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;

        const rowAmount = quantity * rate;
        const taxAmount = rowAmount * storeVat;
        const totalAmount = rowAmount + taxAmount;

        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
        $row.find('.taxable').val(rowAmount.toFixed(currencyDecimals));
        $row.find('.amount').val(totalAmount.toFixed(currencyDecimals));
        calculateTotal();
    });

    $(document).on('keyup change', '.tax_amt', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxAmt = parseFloat($row.find('.tax_amt').val()) || 0;

        const rowAmount = quantity * rate;
        const totalAmount = rowAmount + taxAmt;

        $row.find('.taxable').val(rowAmount.toFixed(currencyDecimals));
        $row.find('.amount').val(totalAmount.toFixed(currencyDecimals));
        calculateTotal();
    });

    function calculateTotal() {
        let total = 0;
        let taxAmount = 0;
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

        const grandTotal = subTotal + taxAmount;
        $('#total_tax').val(taxAmount.toFixed(currencyDecimals));
        $('#grand_total').val(grandTotal.toFixed(currencyDecimals));

        applyRoundOff();
    }

    $('#discount_type, #discount').on('change keyup', function() {
        calculateTotal();
    });

    $('#round_off').on('keyup change', function () {
        applyRoundOff();
    });

    function applyRoundOff() {
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
    }

    // Barcode scanning
    $(document).on("keydown", ".barcode", function(e) {
        if (e.key === "Enter") {
            e.preventDefault();
            $(this).trigger("blur");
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
                        row.find(".product-select").val(response.product_id).trigger("change");
                        let unitSelect = row.find(".unit-select");
                        unitSelect.empty().append(`<option value="${response.unit_id}" selected>${response.unit_name}</option>`);
                        row.find(".quantity").val(1);
                        row.find(".sa_price").val(response.price);
                        row.find(".rate").val(response.cost_price || 0);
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

    $(document).on('change', '.unit-select', function() {
        let row = $(this).closest('tr');
        let price = $(this).find(':selected').data('price') || 0;
        row.find('.sa_price').val(price);
    });
});
</script>
@endsection