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
<style>
    .product-select {
    width: 100% !important;
    max-width: 100% !important;
    box-sizing: border-box !important;
}
</style>


<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New bank charge</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('warehouse-purchase/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    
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
                    <form class="form-sample" action="{{ route('bank-charges.store') }}" method="post" id="formId">
                        {{ csrf_field() }}
<input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <!-- Bank, Supply Date, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="bank_id" class="required">Select Bank:</label>
                                    <select name="bank_id" id="bank_id" class="form-control product-select" required>
                                        <option value="">-- Select Bank --</option>
                                        @foreach($banks as $bank)
                                            <option value="{{ $bank->id }}">{{ $bank->bank_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                          
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                  <input type="date"
       class="form-control"
       name="in_date"
       id="in_date"
       value="{{ now()->format('Y-m-d') }}"  
       required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no">
                                    <span id="ref_no_error" class="text-danger"></span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="date" class="form-control" name="ref_date" id="ref_date">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12 table-responsive">
                                <table class="table table-striped mt-3" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th>Supply Date</th>
                                            <th>Description</th>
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
                                        <tr>
                                             <td width="12%">
                                            <input type="date" class="form-control" name="stocks[0][supply_date]" id="supply_date" value="{{ now()->format('Y-m-d') }}" required>

                                            </td>
                                           <td width="28%">
    <select name="stocks[0][product_id]" class="form-control product-select" required style="width: 100%; max-width: 100%; box-sizing: border-box;">
        <option value="">-- Select Product --</option>
        @foreach($products as $product)
        <option 
            value="{{ $product->id }}" 
            data-type="{{ $product->product_type }}"
            data-asset-type="{{ $product->asset_type }}"
            data-expense-type="{{ $product->expense_type }}"
            data-deduction-code="{{ $product->deduction_code }}"
            data-deduction-name="{{ $product->allowanceMaster->name ?? '' }}" >
            {{ $product->name }}
        </option>
        @endforeach
    </select>
</td>
                                            <td width="12%">
                                                <select name="stocks[0][unit_id]" class="form-control unit-select" required>
                                                    <option value=""> Unit</option>
                                                </select>
                                            </td>
                                            <td width="5%">
                                                <input type="text" class="form-control quantity" name="stocks[0][quantity]" value="0" required>
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control rate" name="stocks[0][rate]" value="0" step="any" required>
                                            </td>
                                           
                                           <td width="8%">
                                           <input type="text" class="form-control tax_amt" name="stocks[0][tax]" value="0" required>
                                           </td>

                                            <td width="15%">
                                            <input type="hidden" class="form-control taxable" name="stocks[0][taxable]" value="0" >
                                                <input type="text" class="form-control amount" name="stocks[0][total]" value="0" required readonly>
                                            </td>
                                          
                                              <td width="10%">
                                                <input type="text" class="form-control description" name="stocks[0][description]" >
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

<!-- Payroll Deduction Section -->
<div class="card mt-4" id="deductionSection" style="display: none;">
    <div class="card-header">
        <h5>Purchase Payroll Deductions</h5>
    </div>
    <div class="card-body">
        <table class="table table-bordered" id="deductionTable">
            <thead>
                <tr>
                    <th>S No</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Product Type</th>
                    <th>Employee</th>
                    <th>Deduction Type</th>
                    <th>Amount</th>
                    <th>Narration</th>
                </tr>
            </thead>
            <tbody></tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-end">Grand Total</th>
                    <th id="deductionGrandTotal">0.00</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- Hidden field to store deduction data for separate table -->
<input type="hidden" name="purchase_payroll_deductions" id="purchase_payroll_deductions" value="">
        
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
                                        <input type="text" class="form-control" id="discount" name="discount">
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

<script>
    document.getElementById("formId").addEventListener("submit", function (e) {
        let bank = document.getElementById("bank_id").value;
        if (!bank) {
            e.preventDefault(); // stop form from submitting
            alert("Please select a bank.");
            return false;
        }
    }); 
</script>
<script>
    let storeVat = {{ $storeVat }} / 100;
     let useManualVat = false;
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
        placeholder: '-- Select  --',
        allowClear: true
    });

    let rowIdx = 1;

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
              <td width="12%">
            <input type="date" class="form-control" name="stocks[${rowIdx}][supply_date]" id="supply_date" value="{{ now()->format('Y-m-d') }}" required>

             </td>
                <td width="28%">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required style="width: 100%; max-width: 100%; box-sizing: border-box;">
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
<option 
    value="{{ $product->id }}" 
    data-type="{{ $product->product_type }}"
    data-asset-type="{{ $product->asset_type }}"
    data-expense-type="{{ $product->expense_type }}"
    data-deduction-code="{{ $product->deduction_code }}"
    data-deduction-name="{{ $product->allowanceMaster->name ?? '' }}" >
    {{ $product->name }}
</option>                        @endforeach
                    </select>
                </td>
                <td width="15%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                <td width="5%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" step="any" required>
                </td>
               
              
                <td width="5%">
    <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" reaonly required>
</td>

              
                <td width="15%">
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
        let row = $(this).closest('tr');
        removeDeductionEntriesForRow(row);
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
    });

    // Load units based on selected product
    $('#stocks-container').on('change', '.product-select', function () {
        const productId = $(this).val();
        const row = $(this).closest('tr');
        
        // Get the OLD product ID before it changes
        let oldProductId = row.data("current-product-id");
        
        // Remove only the OLD product's deduction entries (for payroll)
        if (oldProductId) {
            removeDeductionEntriesForProduct(oldProductId);
        }
        
        // Update the current product ID
        let newProductId = productId;
        row.data("current-product-id", newProductId);
        
        // Store deduction data
        let deductionCode = $(this).find("option:selected").data("deduction-code");
        let deductionName = $(this).find("option:selected").data("deduction-name");
        let expenseType = $(this).find("option:selected").data("expense-type");
        let productType = $(this).find("option:selected").data("type");
        
        row.data("deduction-code", deductionCode);
        row.data("deduction-name", deductionName);
        row.data("expense-type", expenseType);
        row.data("product-type", productType);

        // Clear units first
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

  

// check ref no exist
$('#ref_no').on('input', function () {
            let refNo = $(this).val();

            if (refNo.length > 0) {
                $.ajax({
                    url: "{{ route('check.refno') }}",
                    type: "GET",
                    data: { ref_no: refNo },
                    success: function (response) {
                        if (response.exists) {
                
                            $('#ref_no_error').text("This reference number is already added.");
                        } else {
                            $('#ref_no_error').text("");
                         }
                    }
                });
            } else {
                $('#ref_no_error').text("");
            }
        }); 
        
// Event for recalculating total amounts and tax
$(document).on('keyup change', '.rate, .quantity, .tax_amt', function () {
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const manualTax = parseFloat($row.find('.tax_amt').val()) || 0;

    // Calculate row amount with proper rounding
    const rowAmount = Math.round((quantity * rate + Number.EPSILON) * 100) / 100;
    
    // Always allow manual VAT entry, even zero
    if ($(this).hasClass('tax_amt')) {
        // Use manual VAT (can be 0 or any value)
        const totalAmount = Math.round((rowAmount + manualTax + Number.EPSILON) * 100) / 100;
        
        $row.find('.taxable').val(rowAmount.toFixed(2));
        $row.find('.amount').val(totalAmount.toFixed(2));
        useManualVat = true;
    } else {
        // Use calculated VAT from store rate only when not manually editing
        if (!useManualVat) {
            const taxAmount = Math.round((rowAmount * storeVat + Number.EPSILON) * 100) / 100;
            const totalAmount = Math.round((rowAmount + taxAmount + Number.EPSILON) * 100) / 100;

            $row.find('.tax_amt').val(taxAmount.toFixed(2));
            $row.find('.taxable').val(rowAmount.toFixed(2));
            $row.find('.amount').val(totalAmount.toFixed(2));
        }
    }

    calculateTotal();
});

// Reset to store VAT only when manual VAT field is completely empty
$(document).on('keyup', '.tax_amt', function() {
    const manualTax = $(this).val();
    const $row = $(this).closest('tr');
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const rowAmount = quantity * rate;

    if (manualTax === '' || manualTax === null) {
        // Reset to store VAT calculation when field is empty
        const taxAmount = rowAmount * storeVat;
        const totalAmount = rowAmount + taxAmount;

        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.taxable').val(rowAmount.toFixed(2));
        $row.find('.amount').val(totalAmount.toFixed(2));
        
        useManualVat = true;
        calculateTotal();
    }
});

 
function calculateTotal() {
    let total = 0.00;

    $('.taxable').each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    // Apply rounding to 2 decimal places using proper rounding
    $('#total').val(roundToTwo(total).toFixed(2));

    const discountType = parseInt($('#discount_type').val()) || 0;
    const discount = parseFloat($('#discount').val()) || 0;
    let discountAmt = 0;

    if (discountType === 1) {
        discountAmt = (total * discount) / 100;
    } else {
        discountAmt = discount;
    }

    let subTotal = total - discountAmt;
    $('#sub_total').val(roundToTwo(subTotal).toFixed(2));

    let totalTax = 0;

    $('#stocks-container tr').each(function () {
        let rowTaxable = parseFloat($(this).find('.taxable').val()) || 0;
        let taxInput = $(this).find('.tax_amt');

        // proportion of discount applied to this row
        let rowDiscountShare = total > 0 ? (rowTaxable / total) : 0;
        let rowDiscount = discountAmt * rowDiscountShare;
        let rowTaxableAfterDiscount = rowTaxable - rowDiscount;

        if (rowTaxableAfterDiscount < 0) rowTaxableAfterDiscount = 0;

        if (!taxInput.data('manual')) {
            let rowVat = rowTaxableAfterDiscount * storeVat;
            taxInput.val(rowVat.toFixed(2));
        }

        let rowVatFinal = parseFloat(taxInput.val()) || 0;
        totalTax += rowVatFinal;

        let rowTotal = rowTaxableAfterDiscount + rowVatFinal;
        $(this).find('.amount').val(roundToTwo(rowTotal).toFixed(2));
    });

    $('#total_tax').val(roundToTwo(totalTax).toFixed(2));

    let grandTotal = subTotal + totalTax;
    $('#grand_total').val(roundToTwo(grandTotal).toFixed(2));

    applyRoundOff();
}

// Add this helper function for proper rounding
function roundToTwo(num) {
    return Math.round((num + Number.EPSILON) * 100) / 100;
}


$(document).on('input', '.tax_amt', function () {
    $(this).data('manual', true);
    calculateTotal();
});
$(document).on('blur', '.tax_amt', function () {
    if ($(this).val() === '') {
        $(this).data('manual', false);
        calculateTotal();
    }
});

function distributeVatToRows(totalAmount, totalVat) {
    if (totalAmount <= 0) return;

    $('tr').each(function() {
        const $row = $(this);
        const taxable = parseFloat($row.find('.taxable').val()) || 0;
        const hasManualTax = parseFloat($row.find('.tax_amt').val()) > 0;
        
        // Only update rows that don't have manual tax
        if (taxable > 0 && !hasManualTax) {
            const rowVat = (taxable / totalAmount) * totalVat;
            const rowTotal = taxable + rowVat;
            
            $row.find('.tax_amt').val(rowVat.toFixed(2));
            $row.find('.amount').val(rowTotal.toFixed(2));
        }
    });
}


    $('#discount_type').on('change', function() {
    calculateTotal();
});
 $('#discount').on('keyup change', function() {
    const discountValue = parseFloat($(this).val()) || 0;
    const discountType = parseInt($('#discount_type').val()) || 0;
    
    // Remove any existing discount message
    $('.discount-message').remove();
    
    if (discountValue > 0) {
        let message = '';
        const totalAmount = parseFloat($('#total').val()) || 0;
        const currentVat = parseFloat($('#total_tax').val()) || 0;
        
        if (discountType === 1) {
            // Percentage discount
            if (discountValue > 100) {
                message = '<small class="text-danger discount-message">Discount percentage cannot exceed 100%</small>';
            } else {
                const discountAmt = (totalAmount * discountValue) / 100;
                const originalVat = totalAmount * storeVat;
                const newVat = (totalAmount - discountAmt) * storeVat;
                const vatReduction = originalVat - newVat;
                
                if (discountValue > 50) {
                    message = `<small class="text-warning discount-message">
                        High discount applied: ${discountValue}% (${discountAmt.toFixed(2)})<br>
                        VAT reduced by: ${vatReduction.toFixed(2)} (${(vatReduction/originalVat*100).toFixed(1)}%)
                    </small>`;
                } else {
                    message = `<small class="text-success discount-message">
                        Discount applied: ${discountValue}% (${discountAmt.toFixed(2)})<br>
                        VAT reduced by: ${vatReduction.toFixed(2)}
                    </small>`;
                }
            }
        } else {
            // Amount discount
            if (discountValue > totalAmount) {
                message = '<small class="text-danger discount-message">Discount amount cannot exceed total amount</small>';
            } else {
                const originalVat = totalAmount * storeVat;
                const newVat = (totalAmount - discountValue) * storeVat;
                const vatReduction = originalVat - newVat;
                const discountPercentage = (discountValue / totalAmount * 100).toFixed(1);
                
                if (discountValue > (totalAmount * 0.5)) {
                    message = `<small class="text-warning discount-message">
                        High discount applied: ${discountValue.toFixed(2)} (${discountPercentage}%)<br>
                        VAT reduced by: ${vatReduction.toFixed(2)} (${(vatReduction/originalVat*100).toFixed(1)}%)
                    </small>`;
                } else {
                    message = `<small class="text-success discount-message">
                        Discount applied: ${discountValue.toFixed(2)} (${discountPercentage}%)<br>
                        VAT reduced by: ${vatReduction.toFixed(2)}
                    </small>`;
                }
            }
        }
        
        // Add message after discount input
        $(this).after(message);
    } else {
        // Show message when discount is removed
        const totalAmount = parseFloat($('#total').val()) || 0;
        const originalVat = totalAmount * storeVat;
        message = `<small class="text-info discount-message">
            No discount applied<br>
            Standard VAT: ${originalVat.toFixed(2)}
        </small>`;
        $(this).after(message);
    }
    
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

<!-- PAYROLL DEDUCTION FUNCTIONS -->
<script>
$(document).ready(function() {
    // Initialize product IDs on existing rows when page loads
    $('.product-select').each(function() {
        let row = $(this).closest('tr');
        let productId = $(this).val();
        if (productId) {
            row.data("current-product-id", productId);
        }
    });

    // Handle button click for payroll deduction
    $(document).on("click", ".payroll-deduction-btn", function () {
        let row = $(this).closest('tr');
        let productType = row.data("product-type");
        let expenseType = row.data("expense-type");
        
        if (productType === "Service" && expenseType === "Employee") {
            // Call payroll deduction function
            showPayrollDeductionSetup(row);
        }
    });
});

function showPayrollDeductionSetup(row) {
    let quantity = parseFloat(row.find('.quantity').val()) || 0;
    let rate = parseFloat(row.find('.rate').val()) || 0;
    let total = quantity * rate;
    let productId = row.find(".product-select").val();
    let productName = row.find(".product-select option:selected").text();
    let deductionCode = row.data("deduction-code");
    let deductionName = row.data("deduction-name");

    if (total <= 0) {
        Swal.fire("Please enter valid quantity and rate (amount should be greater than 0).");
        return;
    }

    if (!deductionCode) {
        Swal.fire("This product does not have a deduction code configured.");
        return;
    }

    // Fetch active employees
    $.ajax({
        url: "{{ route('get-active-employees') }}",
        type: "GET",
        data: {
            store_id: "{{ auth()->user()->store_id }}"
        },
        success: function(response) {
            if (response.employees && response.employees.length > 0) {
                showEmployeeAndDateSelection(total, productId, productName, deductionCode, deductionName, response.employees, row);
            } else {
                Swal.fire("No active employees found");
            }
        },
        error: function(xhr, status, error) {
            console.error("Error loading employees:", error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Failed to load employees. Please try again.'
            });
        }
    });
}

function showEmployeeAndDateSelection(total, productId, productName, deductionCode, deductionName, employees, row) {
    let employeeOptions = employees.map(emp => 
        `<option value="${emp.id}">${emp.name}</option>`
    ).join('');

    Swal.fire({
        title: "Payroll Deduction Setup",
        html: `
            <div style="min-height: 350px;">
                <div class="mb-3">
                    <label class="form-label">Select Employee:</label>
                    <select id="employeeSelect" class="form-control" style="width: 100%;" required>
                        <option value="">-- Select Employee --</option>
                        ${employeeOptions}
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deduction Date:</label>
                    <input type="date" id="deductionDate" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Total Amount:</label>
                    <input type="text" id="totalAmount" class="form-control" value="${total.toFixed(2)}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Deduction Type:</label>
                    <input type="text" id="deductionNameDisplay" class="form-control" value="${deductionName || 'No deduction name'}" readonly>
                    <small class="text-muted">Deduction Code ID: ${deductionCode}</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Narration:</label>
                    <input type="text" id="deductionNarration" class="form-control" value="${productName} - Purchase invoice Payroll Deduction" placeholder="Enter narration">
                </div>
            </div>
        `,
        width: '600px',
        showCancelButton: true,
        confirmButtonText: "Add to Payroll Deduction",
        didOpen: () => {
            $('#employeeSelect').select2({
                placeholder: "Search employee...",
                allowClear: true,
                dropdownParent: $('.swal2-container'),
                width: '100%'
            });
        },
        willClose: () => {
            if ($('#employeeSelect').hasClass('select2-hidden-accessible')) {
                $('#employeeSelect').select2('destroy');
            }
        },
        preConfirm: () => {
            let employeeId = $('#employeeSelect').val();
            let deductionDate = $('#deductionDate').val();
            
            if (!employeeId) {
                Swal.showValidationMessage("Please select an employee");
                return false;
            }
            if (!deductionDate) {
                Swal.showValidationMessage("Please select a deduction date");
                return false;
            }
            
            return {
                employeeId: employeeId,
                deductionDate: deductionDate,
                narration: $('#deductionNarration').val() || `${productName} - Payroll Deduction`
            };
        }
    }).then(result => {
        if (result.isConfirmed && result.value) {
            let employeeId = result.value.employeeId;
            let deductionDate = result.value.deductionDate;
            let narration = result.value.narration;
            let employeeName = $("#employeeSelect option:selected").text();
            
            addToPayrollDeductionTable(total, productId, productName, deductionCode, deductionName, employeeId, employeeName, deductionDate, narration);
        }
    });
}

function addToPayrollDeductionTable(total, productId, productName, deductionCode, deductionName, employeeId, employeeName, deductionDate, narration) {
    // Show deduction section
    $("#deductionSection").show();
    
    // Remove any existing entries for this product
    $(`#deductionTable tbody tr[data-product="${productId}"]`).remove();

    // Add to table
    $("#deductionTable tbody").append(`
        <tr data-product="${productId}">
            <td>1</td>
            <td>${deductionDate}</td>
            <td>${productName}</td>
            <td>Service</td>
            <td>${employeeName}</td>
            <td>${deductionName || 'N/A'}</td>
            <td>${total.toFixed(2)}</td>
            <td>${narration}</td>
        </tr>
    `);

    // Store in hidden field for form submission
    let deductionData = {
        product_id: productId,
        product_name: productName,
        employee_id: employeeId,
        employee_name: employeeName,
        allowance_id: deductionCode,
        allowance_name: deductionName,
        date: deductionDate,
        amount: total,
        narration: narration,
        product_type: "Service",
        expense_type: "Employee"
    };

    updateDeductionHiddenField(productId, deductionData);
    updateDeductionGrandTotal();
}

function updateDeductionHiddenField(productId, newData) {
    let existing = [];
    try {
        existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
        if (!Array.isArray(existing)) existing = [];
    } catch (e) {
        existing = [];
    }
    
    // Remove existing entry for this product
    existing = existing.filter(item => String(item.product_id) !== String(productId));
    
    // Add new entry
    existing.push(newData);
    
    $("#purchase_payroll_deductions").val(JSON.stringify(existing));
}

function updateDeductionGrandTotal() {
    let sum = 0;
    $("#deductionTable tbody tr").each(function () {
        let amount = parseFloat($(this).find("td").eq(6).text()) || 0;
        sum += amount;
    });
    $("#deductionGrandTotal").text(sum.toFixed(2));
}

function removeDeductionEntriesForProduct(productId) {
    if (productId) {
        // Remove from table
        $(`#deductionTable tbody tr[data-product="${productId}"]`).remove();
        
        // Remove from JSON data
        let existing = [];
        try {
            existing = JSON.parse($("#purchase_payroll_deductions").val() || "[]");
            if (!Array.isArray(existing)) existing = [];
        } catch (e) {
            existing = [];
        }
        
        existing = existing.filter(item => String(item.product_id) !== String(productId));
        $("#purchase_payroll_deductions").val(JSON.stringify(existing));
        
        updateDeductionGrandTotal();
        
        // Hide deduction section if no entries left
        if ($("#deductionTable tbody tr").length === 0) {
            $("#deductionSection").hide();
        }
    }
}

function removeDeductionEntriesForRow(row) {
    let productId = row.find(".product-select").val();
    removeDeductionEntriesForProduct(productId);
}

// Debug function for form submission
$('#formId').on('submit', function(e) {
    let deductionData = $('#purchase_payroll_deductions').val();
    console.log('Purchase Payroll Deductions Data:', deductionData);
    
    if (deductionData) {
        let parsedData = JSON.parse(deductionData);
        console.log('Parsed Deduction Data:', parsedData);
    }
});
</script>


@endsection