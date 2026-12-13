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
      <div class="mz-hero"><div><h1>Add Purchase Return</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('warehouse-purchase-return/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        
                        
                    </div>
                    @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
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
                    @if (session('warning'))
          <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>Warning!</strong> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
          @endif
                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('warehouse-purchase-return.store') }}" method="post" id="formId">
                        {{ csrf_field() }}
                        <input type="hidden" name="idempotency_token" id="idempotency_token" value="">

                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="warehouse_id" class="required">Select Warehouse:</label>
                                <select name="warehouse_id" id="warehouse_id" class="form-control" required>
                                <option value="">-- Select Warehouse --</option>
                                 @foreach($warehouse as $warehous)
                                <option value="{{ $warehous->id }}" {{ old('warehouse_id') == $warehous->id ? 'selected' : '' }}>{{ $warehous->name }}</option>
                                @endforeach
                                </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control product-select" required>
                                        <option value="">-- Select Supplier --</option>
                                        @foreach($supplier as $supplier)
                                            <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    <input type="date" class="form-control" name="in_date" id="in_date" value="{{ old('in_date', now()->format('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" value="{{ old('ref_no') }}">
                                    <span id="ref_no_error" class="text-danger"></span>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date" value="{{ old('ref_date') }}">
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
                                        <tr>
                                            <td>
                                                <select name="stocks[0][product_id]" class="form-control product-select" required>
                                                    <option value="">-- Select Product --</option>
                                                    @foreach($products as $product)
                                                        <option value="{{ $product->id }}" {{ old('stocks.0.product_id') == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td >
                                                <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                    <option value=""> Unit</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control quantity text-end" name="stocks[0][quantity]" value="{{ old('stocks.0.quantity', 0) }}" required style="text-align:right;">
                                            </td>
                                            

                                            <td >
                                                <input type="text" class="form-control rate text-end" name="stocks[0][rate]" value="{{ old('stocks.0.rate', 0) }}" step="0.01" min="0" required style="text-align:right;">
                                            </td>
                                            <td >
                                                <input type="text" class="form-control tax_amt text-end" name="stocks[0][tax]" value="{{ old('stocks.0.tax', 0) }}" required style="text-align:right;">
                                            </td>
                                            <td >
                                            <input type="hidden" class="form-control taxable" name="stocks[0][taxable]" value="0" >
                                                <input type="text" class="form-control amount text-end" name="stocks[0][total]" value="{{ old('stocks.0.total', 0) }}" required readonly style="text-align:right;">
                                            </td>
                                          
                                              <td >
                                                <input type="text" class="form-control description" name="stocks[0][description]" value="{{ old('stocks.0.description') }}">
                                            </td>
                                              <td >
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
                                <div class="row align-items-end">
                                    <div class="col mb-3">
                                        <label for="total">Total:</label>
                                        <input type="text" class="form-control text-end" id="total" name="total" readonly style="text-align:right;">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="discount_type">Discount Type:</label>
                                        <select class="form-control" name="discount_type" id="discount_type">
                                            <option value="1" {{ old('discount_type', 1) == 1 ? 'selected' : '' }}>Percentage</option>
                                            <option value="0" {{ old('discount_type') == 0 ? 'selected' : '' }}>Amount</option>
                                        </select>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="discount">Discount Value:</label>
                                        <input type="text" class="form-control text-end" id="discount" name="discount" value="{{ old('discount') }}" style="text-align:right;">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="sub_total">Sub Total:</label>
                                        <input type="text" class="form-control text-end" id="sub_total" name="sub_total" readonly style="text-align:right;">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="total_tax">Total Vat:</label>
                                        <input type="text" class="form-control text-end" id="total_tax" name="total_tax" readonly style="text-align:right;">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="round_off">Round Off:</label>
                                        <input type="text" class="form-control text-end" id="round_off" name="round_off" value="{{ old('round_off') }}" style="text-align:right;">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="grand_total" class="text-primary">Grand Total:</label>
                                        <input type="text" class="form-control text-end border-primary text-primary bg-light" id="grand_total" name="grand_total" readonly style="text-align:right;">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12" id="discountMessageContainer"></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" value="{{ old('narration') }}">
                                    </div>
                                </div>
                            </div>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
      const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
    // Idempotency: one UUID per page load. Regenerated only on a fresh
    // load (or after a failed/duplicate submit reloads the page), so a
    // double-click or resubmit of the same in-flight request always
    // carries the same token — matching the insertOrIgnore guard used
    // in PosSalesController@store.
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

        let rowIdx = 1;

        function calculateRowVAT($row) {
            const quantity = parseFloat($row.find('.quantity').val()) || 0;
            const rate = parseFloat($row.find('.rate').val()) || 0;
            const taxable = quantity * rate;

            const taxInput = $row.find('.tax_amt');
            const isManual = taxInput.data('manual') || false;

            // Auto-calc VAT only if NOT manually edited
            if (!isManual) {
                const taxAmount = taxable * storeVat;
                taxInput.val(taxAmount.toFixed(currencyDecimals));
            }

            const taxAmount = parseFloat(taxInput.val()) || 0;
            const amount = taxable + taxAmount;

            $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
            $row.find('.amount').val(amount.toFixed(currencyDecimals));
        }

        // Function to add a new row
        function addNewRow() {
            const newRow = `
                <tr>
                    <td>
                        <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                            <option value="">-- Select Product --</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                            <option value="">Unit</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="form-control quantity text-end" name="stocks[${rowIdx}][quantity]" value="0" required style="text-align:right;">
                    </td>
                    <td>
                        <input type="text" class="form-control rate text-end" name="stocks[${rowIdx}][rate]" value="0" step="0.01" min="0" required style="text-align:right;">
                    </td>
                    <td>
                        <input type="text" class="form-control tax_amt text-end" name="stocks[${rowIdx}][tax]" value="0" required style="text-align:right;">
                    </td>
                    <td>
                        <input type="hidden" class="form-control taxable" name="stocks[${rowIdx}][taxable]" value="0">
                        <input type="text" class="form-control amount text-end" name="stocks[${rowIdx}][total]" value="0" readonly style="text-align:right;">
                    </td>
                    <td>
                        <input type="text" class="form-control description" name="stocks[${rowIdx}][description]">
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

            // Initialize VAT calculation for the new row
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

        // Load units for a given row/product. Extracted into its own
        // function (instead of living inline in the change handler below)
        // so the restore-after-error logic further down can reuse the same
        // AJAX call and run its own logic (setting the previously-selected
        // unit) only after the options actually exist - setting a <select>
        // value before its options are populated silently does nothing.
        function loadUnitsForRow(row, productId, onComplete) {
            row.find('.unit-select').html('<option value="">Unit</option>');

            if (!productId) {
                // Reset VAT calculation if product is cleared
                calculateRowVAT(row);
                calculateTotal();
                if (typeof onComplete === 'function') onComplete();
                return;
            }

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
                    if (typeof onComplete === 'function') onComplete();
                },
                error: function () {
                    alert('Failed to load units.');
                    // Still calculate VAT even if units fail
                    calculateRowVAT(row);
                    calculateTotal();
                    if (typeof onComplete === 'function') onComplete();
                }
            });
        }

        // Load units based on selected product
        $('#stocks-container').on('change', '.product-select', function () {
            const productId = $(this).val();
            const row = $(this).closest('tr');
            loadUnitsForRow(row, productId);
        });

        // Handle rate/quantity changes
        $(document).on('keyup change', '.rate, .quantity', function () {
            const $row = $(this).closest('tr');
            const taxInput = $row.find('.tax_amt');
            
            // Only auto-calculate if not manually edited
            if (!taxInput.data('manual')) {
                calculateRowVAT($row);
            }
            calculateTotal();
        });

        // Handle manual VAT entry
        $(document).on('keyup change', '.tax_amt', function () {
            // Mark as manually edited
            $(this).data('manual', true);
            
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
            if ($(this).val() === '' || parseFloat($(this).val()) === 0) {
                $(this).data('manual', false);
                calculateRowVAT($(this).closest('tr'));
                calculateTotal();
            }
        });

        // Calculate overall totals with proper discount distribution
        function roundToTwo(val) {
            return Math.round((val + Number.EPSILON) * 100) / 100;
        }

        function calculateTotal() {
            let total = 0;
            let totalTax = 0;
            let taxableAmounts = [];
            let vatAmounts = [];
            let manualRows = [];
            
            // First pass: collect all data
            $('#stocks-container tr').each(function (index) {
                const $row = $(this);
                const quantity = parseFloat($row.find('.quantity').val()) || 0;
                const rate = parseFloat($row.find('.rate').val()) || 0;
                const taxable = quantity * rate;
                
                $row.find('.taxable').val(taxable.toFixed(currencyDecimals));
                total += taxable;
                taxableAmounts[index] = taxable;
                
                // Get current VAT
                const taxInput = $row.find('.tax_amt');
                const currentVat = parseFloat(taxInput.val()) || 0;
                vatAmounts[index] = currentVat;
                
                // Check if manual entry
                if (taxInput.data('manual')) {
                    manualRows.push(index);
                }
            });
            
            const discountType = parseInt($('#discount_type').val()) || 0;
            const discount = parseFloat($('#discount').val()) || 0;
            
            let discountAmt = 0;
            if (discountType === 1) {
                discountAmt = (total * discount) / 100;
            } else {
                discountAmt = discount;
            }
            
            // Ensure discount doesn't exceed total
            if (discountAmt > total) {
                discountAmt = total;
                $('#discount').val(discountType === 1 ? 100 : total);
            }
            
            const subTotal = total - discountAmt;
            
            // Calculate discount ratio for proportional reduction
            const discountRatio = total > 0 ? (discountAmt / total) : 0;
            
            // Second pass: calculate final amounts
            $('#stocks-container tr').each(function (index) {
                const $row = $(this);
                const taxable = taxableAmounts[index] || 0;
                const originalVat = vatAmounts[index] || 0;
                const taxInput = $row.find('.tax_amt');
                
                if (taxable > 0) {
                    // Calculate this row's share of the discount
                    const rowShare = total > 0 ? (taxable / total) : 0;
                    const rowDiscount = discountAmt * rowShare;
                    const rowTaxableAfterDiscount = taxable - rowDiscount;
                    
                    let rowVat = 0;
                    
                    // Calculate VAT based on discounted taxable amount
                    if (taxInput.data('manual')) {
                        // For manual VAT: reduce proportionally with the taxable amount
                        rowVat = originalVat - (originalVat * discountRatio * rowShare);
                    } else {
                        // For auto VAT: calculate on discounted amount
                        rowVat = rowTaxableAfterDiscount * storeVat;
                        taxInput.val(rowVat.toFixed(currencyDecimals));
                    }
                    
                    // Ensure VAT doesn't go negative
                    if (rowVat < 0) rowVat = 0;
                    
                    // ✅ FIX: Round rowVat to 2dp before accumulating
                    // Prevents floating point drift: e.g. 137.975 * 0.05 = 6.89875
                    // accumulates as 6.89875 but displays as 6.90, causing 0.01 diff
                    rowVat = Math.round(rowVat * 100) / 100;
                    totalTax += rowVat;
                    
                    // Update row total
                    const rowTotal = rowTaxableAfterDiscount + rowVat;
                    $row.find('.amount').val(rowTotal.toFixed(currencyDecimals));
                }
            });
            
            const roundOff = parseFloat($('#round_off').val()) || 0;
            // ✅ FIX: Round totalTax to 2dp before grand_total calculation
            // ensures grand_total = subTotal + totalTax (both 2dp) + roundOff
            // so sum(taxable) + total_tax = grand_total exactly with no drift
            const totalTaxRounded = Math.round(totalTax * 100) / 100;
            const grandTotal = subTotal + totalTaxRounded + roundOff;
            
            // UI update
            $('#total').val(roundToTwo(total).toFixed(currencyDecimals));
            $('#sub_total').val(roundToTwo(subTotal).toFixed(currencyDecimals));
            $('#total_tax').val(totalTaxRounded.toFixed(currencyDecimals));
            $('#grand_total').val(roundToTwo(grandTotal).toFixed(currencyDecimals));
            
            // Update discount message
            updateDiscountMessage(discount, discountType, total, subTotal, totalTax, manualRows.length);
        }

        // Update discount message function
        function updateDiscountMessage(discountValue, discountType, totalAmount, subTotal, currentVat, manualVatCount) {
            // Remove any existing discount message
            $('#discountMessageContainer').empty();
            
            if (discountValue > 0) {
                let message = '';
                let discountAmt = 0;
                
                if (discountType === 1) {
                    discountAmt = (totalAmount * discountValue) / 100;
                } else {
                    discountAmt = discountValue;
                }
                
                const originalVat = totalAmount * storeVat;
                const vatReduction = originalVat - currentVat;
                
                let manualVatNote = '';
                if (manualVatCount > 0) {
                    manualVatNote = `<br><small class="text-info">Manual VAT entries adjusted with discount</small>`;
                }
                
                if (discountType === 1) {
                    // Percentage discount
                    if (discountValue > 100) {
                        message = '<small class="text-danger discount-message">Discount percentage cannot exceed 100%</small>';
                    } else {
                        message = `<small class="text-success discount-message">
                            Discount applied: ${discountValue}% (${discountAmt.toFixed(currencyDecimals)})<br>
                            VAT reduced by: ${vatReduction.toFixed(currencyDecimals)}
                            ${manualVatNote}
                        </small>`;
                    }
                } else {
                    // Amount discount
                    if (discountValue > totalAmount) {
                        message = '<small class="text-danger discount-message">Discount amount cannot exceed total amount</small>';
                    } else {
                        const discountPercentage = (discountValue / totalAmount * 100).toFixed(1);
                        message = `<small class="text-success discount-message">
                            Discount applied: ${discountValue.toFixed(currencyDecimals)} (${discountPercentage}%)<br>
                            VAT reduced by: ${vatReduction.toFixed(currencyDecimals)}
                            ${manualVatNote}
                        </small>`;
                    }
                }
                
                // Add message after discount input
                $('#discountMessageContainer').html(message);
            } else {
                const originalVat = totalAmount * storeVat;
                let manualVatNote = '';
                if (manualVatCount > 0) {
                    manualVatNote = `<br><small class="text-info">Manual VAT entries active</small>`;
                }
                
                message = `<small class="text-info discount-message">
                    No discount applied<br>
                    Standard VAT: ${originalVat.toFixed(currencyDecimals)}
                    ${manualVatNote}
                </small>`;
                $('#discountMessageContainer').html(message);
            }
        }

        // Event handlers for summary section
        $('#discount_type').on('change', function() {
            calculateTotal();
        });
        
        $('#discount').on('keyup change', function() {
            calculateTotal();
        });
        
        $('#round_off').on('keyup change', function() {
            calculateTotal();
        });

        // Initialize VAT for existing rows on page load
        $('#stocks-container tr').each(function() {
            calculateRowVAT($(this));
        });
        calculateTotal();

        @if(old('stocks'))
        // RESTORE CART AFTER A FAILED SUBMISSION
        // The server flashes old('stocks') back via withInput() on any
        // rejected submission - previously nothing here read it, so every
        // row (product, quantity, rate, tax, description, and especially
        // unit, since its dropdown starts genuinely empty until a product
        // is chosen) silently reset to blank/zero on any error.
        (function restoreStocksAfterError() {
            const oldStocks = @json(old('stocks'));
            const tbody = $('#stocks-container');
            tbody.empty();
            rowIdx = 0;

            const oldUnitByRowIdx = {};

            oldStocks.forEach(function (stock, i) {
                addNewRow();
                const row = $('#stocks-container tr:last-child');
                const productId = stock.product_id || '';

                // .trigger('change') both updates the select2 display to
                // match (the standard select2 pattern for a programmatic
                // value change) and fires the existing product-select
                // change handler, which kicks off that row's unit-loading
                // AJAX call - exactly what we want, we just also need to
                // apply the previously-selected unit once it finishes.
                row.find('.product-select').val(productId).trigger('change');
                row.find('.quantity').val(stock.quantity ?? 0);
                row.find('.rate').val(stock.rate ?? 0);
                row.find('.tax_amt').val(stock.tax ?? 0);
                row.find('.description').val(stock.description ?? '');

                oldUnitByRowIdx[i] = stock.unit_id || '';
            });

            // Units load asynchronously, one AJAX call per row (triggered
            // above). ajaxStop fires once every in-flight request has
            // finished, which is the earliest point it's safe to apply
            // the previously-selected unit - setting a <select>'s value
            // before its options exist silently does nothing, which was
            // the actual bug being fixed here.
            $(document).one('ajaxStop', function () {
                $('#stocks-container tr').each(function (i) {
                    const unitId = oldUnitByRowIdx[i];
                    if (unitId) {
                        $(this).find('.unit-select').val(unitId);
                    }
                    calculateRowVAT($(this));
                });
                calculateTotal();
            });
        })();
        @endif

        // Prevent form submission on Enter key press
        document.querySelector('.form-sample').addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
                event.preventDefault();
            }
        });
    });
</script>

@endsection

