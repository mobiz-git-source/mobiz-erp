@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<style>
    .activity-check:checked + .form-control {
        background-color: #e8f4ff;
    }
    #activitiesTable td {
        padding: 5px;
    }
    .rate-field {
        background-color: #f8f9fa;
        font-weight: bold;
    }
    .editable-rate {
        background-color: #fff !important;
        border: 1px solid #ddd;
    }
</style>
<style>
#activitiesTable th,
#activitiesTable td {
    vertical-align: middle !important;
    padding: 6px 8px;
    font-size: 12px;
}

#activitiesTable input,
#activitiesTable select {
    height: 28px;
    padding: 2px 6px;
    font-size: 12px;
}

#activitiesTable th {
    background: #f5f5f5;
    text-align: center;
}

#activitiesTable td {
    text-align: center;
}

#activitiesTable td.text-right,
#activitiesTable input.text-right {
    text-align: right;
}
</style>


<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Purchase from job {{ $job->job_no }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          
          <div class="float-right">
            <a href="{{ route('jobs.index') }}" class="btn btn-secondary">
              <i class="fas fa-arrow-left"></i> Back to Jobs
            </a>
          </div>
        </div>
        <div class="card-body">
          <form id="purchaseForm" action="{{ route('jobs.store-purchase') }}" method="POST">
            @csrf
            <input type="hidden" name="job_id" value="{{ $job->id }}">
            <input type="hidden" id="store_vat" value="{{ $storeVat }}">
            
            <!-- Job Information -->
            <div class="row mb-3">
              <div class="col-md-4">
                <label>Job No:</label>
                <input type="text" class="form-control" value="{{ $job->job_number }}" readonly>
              </div>
              <div class="col-md-4">
                <label>Customer:</label>
                <input type="text" class="form-control" value="{{ $job->customer->name ?? 'N/A' }}" readonly>
              </div>
              <div class="col-md-4">
                <label>Job Status:</label>
                <input type="text" class="form-control" value="{{ $job->status }}" readonly>
              </div>
            </div>
            
            <!-- Purchase Details -->
            <div class="row mb-3">
              <div class="col-md-4">
                <label for="supplier_id">Supplier *</label>
                <select name="supplier_id" id="supplier_id" class="form-control select2" required>
                  <option value="">Select Supplier</option>
                  @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label for="in_date">Date *</label>
                <input type="date" name="in_date" id="in_date" class="form-control" value="{{ date('Y-m-d') }}" required>
              </div>
              <div class="col-md-3">
                <label for="ref_no">Reference No</label>
                <input type="text" name="ref_no" id="ref_no" class="form-control">
              </div>
            </div>
            
            <!-- Activities Table -->
            <div class="row mb-3">
              <div class="col-md-12">
                <h5>Job Activities</h5>
                <table class="table table-bordered" id="activitiesTable">
                  <thead>
                    <tr>
                      <th width="2%"><input type="checkbox" id="selectAll" checked></th>
                      <th width="15%">Product</th>
                      <th width="10%">Description</th>
                      <th width="5%">Original Cost</th>
                      <th width="8%">Qty</th>
                      <th width="10%">Purchase Rate</th>
                      <th width="10%">Currency</th>
                      <th width="5%">Ex. Rate</th>
                      <th width="8%">Tax Amount</th>
                      <th width="10%">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($job->activities as $activity)
                  @php
    $originalCost = $activity->invoice_amount ?? 0;

    if (($activity->product->tax_id ?? 0) != 0) {
        $taxAmount = ($originalCost * $storeVat) / 100;
    } else {
        $taxAmount = 0;
    }

    $totalWithTax = $originalCost + $taxAmount;
@endphp

                    <tr data-activity-id="{{ $activity->id }}" 
                        data-original-cost="{{ $originalCost }}"
                        data-product-id="{{ $activity->product_id ?? 0 }}"
                         data-tax-id="{{ $activity->product->tax_id ?? 0 }}"
    data-tax-percentage="{{ $activity->product->tax_percentage ?? 0 }}">
                      <td>
                        <input type="checkbox" name="selected_activities[]" value="{{ $activity->id }}" 
                               class="activity-check" checked>
                      </td>
                       <td>
            <input type="text" class="form-control form-control-sm" 
                   value="{{ $activity->product->name ?? 'N/A' }}" readonly>
            <!-- Hidden input for product_id -->
            <input type="hidden" name="product_id[{{ $activity->id }}]" 
                   value="{{ $activity->product->id }}">
           <input type="hidden" name="unit[{{ $activity->id }}]" 
                   value="{{ $activity->product->base_unit_id }}">
        </td>

<td>
  <input type="text" class="form-control form-control-sm" 
         value="{{ $activity->description }}" name="description[{{ $activity->id }}]">
</td>

                      <td class="original-cost text-right">{{ number_format($originalCost, 2) }}</td>
                      <td>
                        <input type="number" name="quantity[{{ $activity->id }}]" 
                               class="form-control form-control-sm quantity" value="1" min="1" step="0.01">
                      </td>
                     <td>
    <input type="number" name="rate[{{ $activity->id }}]" 
           class="form-control form-control-sm editable-rate rate" 
           value="{{ $originalCost }}"  
           step="0.01">
</td>
            <td>
    <select name="currency_id[{{ $activity->id }}]" 
            class="form-control form-control-sm activity-currency" 
            data-activity="{{ $activity->id }}">
        <option value="">Select Currency</option>
        @foreach($currencies as $currency)
            @php
                // Always use store's default currency or first USD
                $isDefault = false;
                $storeDefaultCurrency = App\Models\Currancy::where('is_default', '1')->store()->first();
                
                // First check if this is store default
                if($storeDefaultCurrency && $currency->id == $storeDefaultCurrency->id) {
                    $isDefault = true;
                }
                // If no default set, use first USD
                elseif(!$storeDefaultCurrency && $currency->code == 'USD' && !isset($defaultSet)) {
                    $isDefault = true;
                    $defaultSet = true;
                }
            @endphp
            
            <option value="{{ $currency->id }}" 
                    data-default="{{ $isDefault ? 'true' : 'false' }}"
                    data-rate="{{ $exchangeRates[$currency->id] ?? 1 }}"
                    data-code="{{ $currency->code }}"
                    @if($isDefault) selected @endif>
                {{ $currency->code }} 
            </option>
        @endforeach
    </select>
</td>
                      <td>
                        <input type="number" name="exchange_rate[{{ $activity->id }}]" 
                               class="form-control form-control-sm activity-exchange-rate" 
                               data-activity="{{ $activity->id }}"
                               value="1.00" step="0.01">
                      </td>
                      <td>
                       <input type="number" name="tax_amount[{{ $activity->id }}]" 
       class="form-control form-control-sm editable-tax text-right" 
       value="{{ number_format($taxAmount, 2) }}" step="0.01" >

                      </td>
                      <td>
                        <input type="text" name="total[{{ $activity->id }}]" 
                               class="form-control form-control-sm activity-total text-right" 
                               value="{{ number_format($totalWithTax, 2) }}" 
                               readonly>
                      </td>
                    </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
            
            <!-- Summary Section -->
            <div class="card mt-4">
              <div class="card-body">
                <div class="row">
                  <div class="col-md-4 mb-3">
                    <label>Total Taxable Amount:</label>
                    <input type="text" class="form-control" id="total_taxable" value="0.00" readonly>
                  </div>
                  <div class="col-md-4 mb-3">
                    <label>Total Tax Amount:</label>
                    <input type="text" class="form-control" id="total_tax" value="0.00" readonly>
                  </div>
                  <div class="col-md-4 mb-3">
                    <label>Total Amount:</label>
                    <input type="text" class="form-control" id="grand_total" name="grand_total" value="0.00" readonly>
                  </div>
                </div>
                
                <div class="row mt-3">
                  <div class="col-md-3 mb-3">
                    <label for="discount_type">Discount Type:</label>
                    <select class="form-control" name="discount_type" id="discount_type">
                      <option value="1" selected>Percentage</option>
                      <option value="0">Amount</option>
                    </select>
                  </div>
                  <div class="col-md-3 mb-3">
                    <label for="discount">Discount Value:</label>
                    <input type="number" class="form-control" id="discount" name="discount" value="0" min="0" step="0.01">
                  </div>
                  <div class="col-md-3 mb-3">
                    <label for="discount_amount">Discount Amount:</label>
                    <input type="text" class="form-control" id="discount_amount" value="0.00" readonly>
                  </div>
                  <div class="col-md-3 mb-3">
                    <label for="final_total">Final Total:</label>
                    <input type="text" class="form-control" id="final_total" name="final_total" value="0.00" readonly>
                  </div>
                </div>
                
                <div class="row mt-2">
                  <div class="col-md-4 mb-3">
                    <label for="round_off">Round Off:</label>
                    <input type="number" class="form-control" id="round_off" name="round_off" value="0" step="0.01">
                  </div>
                  <div class="col-md-4 mb-3">
                    <label for="net_total">Net Total:</label>
                    <input type="text" class="form-control" id="net_total" name="net_total" value="0.00" readonly>
                  </div>
                  <div class="col-md-4 mb-3">
                    <label for="total_payable">Total Payable:</label>
                    <input type="text" class="form-control" id="total_payable" name="total_payable" value="0.00" readonly>
                  </div>
                </div>
                
                <div class="row">
                  <div class="col-md-12 mb-3">
                    <label for="narration">Narration:</label>
                    <textarea name="narration" id="narration" class="form-control" rows="2"></textarea>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Hidden fields for form submission -->
            <input type="hidden" name="total" id="hidden_total">
            <input type="hidden" name="total_tax" id="hidden_total_tax">
            <input type="hidden" name="sub_total" id="hidden_sub_total">
            
            <div class="row mt-4">
              <div class="col-md-12 ">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Create Purchase
                </button>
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

<script>
$(document).ready(function() {
    // Store VAT rate from controller
    const storeVatRate = parseFloat($('#store_vat').val()) || 0;
    
    // Function to format numbers
   function formatNumber(num) {
    return parseFloat(num).toFixed(2);
}

// Function to calculate row totals
function calculateRowTotal($row) {
    const quantity = parseFloat($row.find('.quantity').val()) || 0;
    const rate = parseFloat($row.find('.rate').val()) || 0;
    const taxable = quantity * rate;

    const taxId = parseInt($row.data('tax-id')) || 0;
    const productTaxPercentage = parseFloat($row.data('tax-percentage')) || 0;

    let taxAmount = 0;

    // ✅ If manual tax entered, respect it
    if ($row.data('tax-manual')) {
        taxAmount = parseFloat($row.find('.editable-tax').val()) || 0;
    }
    // ✅ Apply tax ONLY if product has tax_id
    else if (taxId !== 0) {
        const taxRate = productTaxPercentage > 0 
            ? productTaxPercentage 
            : storeVatRate;

        taxAmount = (taxable * taxRate) / 100;
        $row.find('.editable-tax').val(formatNumber(taxAmount));
    }
    // ❌ tax_id = 0 → NO TAX
    else {
        taxAmount = 0;
        $row.find('.editable-tax').val('0.00');
    }

    const total = taxable + taxAmount;
    $row.find('.activity-total').val(formatNumber(total));

    return {
        taxable: taxable,
        tax: taxAmount,
        total: total
    };
}


// Currency change for individual activity
// $(document).on('change', '.activity-currency', function() {
//     const $row = $(this).closest('tr');
//     const selectedOption = $(this).find('option:selected');
//     const exchangeRate = parseFloat(selectedOption.data('rate')) || 1;
//     $row.removeData('tax-manual');
    
//     // Update exchange rate field
//     $row.find('.activity-exchange-rate').val(exchangeRate.toFixed(4));
    
//     // Update rate based on original cost and exchange rate
//     const originalCost = parseFloat($row.data('original-cost')) || 0;
//     const convertedRate = originalCost * exchangeRate;
    
//     $row.find('.rate').val(convertedRate); // No formatting here
    
//     // Recalculate row
//     calculateRowTotal($row);
//     calculateTotals();
// });


    
    // Function to calculate all totals
    function calculateTotals() {
        let totalTaxable = 0;
        let totalTax = 0;
        let grandTotal = 0;
        
        // Calculate from all checked rows
        $('.activity-check:checked').each(function() {
            const $row = $(this).closest('tr');
            const rowData = calculateRowTotal($row);
            
            totalTaxable += rowData.taxable;
            totalTax += rowData.tax;
            grandTotal += rowData.total;
        });
        
        // Update totals display
        $('#total_taxable').val(formatNumber(totalTaxable));
        $('#total_tax').val(formatNumber(totalTax));
        $('#grand_total').val(formatNumber(grandTotal));
        
        // Calculate discount
        calculateDiscount();
        updateHiddenFields();
    }
    
    // Currency change for individual activity
    $(document).on('change', '.activity-currency', function() {
        const $row = $(this).closest('tr');
        const selectedOption = $(this).find('option:selected');
        const exchangeRate = parseFloat(selectedOption.data('rate')) || 1;
         $row.removeData('tax-manual');
        
        // Update exchange rate field
        $row.find('.activity-exchange-rate').val(exchangeRate.toFixed(4));
        
        // Update rate based on original cost and exchange rate
        const originalCost = parseFloat($row.data('original-cost')) || 0;
        const convertedRate = originalCost * exchangeRate;
        
        $row.find('.rate').val(formatNumber(convertedRate));
        
        // Recalculate row
        calculateRowTotal($row);
        calculateTotals();
    });
    
    // Manual exchange rate change for activity
    $(document).on('input', '.activity-exchange-rate', function() {
        const $row = $(this).closest('tr');
        const exchangeRate = parseFloat($(this).val()) || 1;
        const originalCost = parseFloat($row.data('original-cost')) || 0;
        const convertedRate = originalCost * exchangeRate;
        
        $row.find('.rate').val(formatNumber(convertedRate));
        
        // Recalculate row
        calculateRowTotal($row);
        calculateTotals();
    });
    
    // Rate change (editable)
    $(document).on('input', '.rate', function() {
        const $row = $(this).closest('tr');
        calculateRowTotal($row);
        calculateTotals();
    });
    
    // Quantity change
    $(document).on('input', '.quantity', function() {
        const $row = $(this).closest('tr');
        calculateRowTotal($row);
        calculateTotals();
    });
    
    // Tax amount change (editable)
 
$(document).on('input', '.editable-tax', function () {
    const $row = $(this).closest('tr');
    $row.data('tax-manual', true); // mark manual override
    calculateTotals();
});


    
    // Select all checkbox
    $('#selectAll').change(function() {
        $('.activity-check').prop('checked', this.checked);
        toggleActivityFields();
        calculateTotals();
    });
    
    // Individual activity checkbox
    $('.activity-check').change(function() {
        toggleActivityFields();
        calculateTotals();
    });
    
    // Toggle activity fields
    function toggleActivityFields() {
        $('.activity-check').each(function() {
            const isChecked = $(this).is(':checked');
            const $row = $(this).closest('tr');
            
            // Enable/disable all editable fields in the row
            $row.find('.quantity, .rate, .activity-currency, .activity-exchange-rate, .editable-tax')
                .prop('disabled', !isChecked);
            
            if (!isChecked) {
                // Reset calculations for unchecked rows
                $row.find('.activity-total').val('0.00');
            } else {
                // Recalculate checked rows
                calculateRowTotal($row);
            }
        });
    }
    
    // Calculate discount
    function calculateDiscount() {
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const discountType = $('#discount_type').val();
        const discountValue = parseFloat($('#discount').val()) || 0;
        let discountAmount = 0;
        
        if (discountType === '1') { // Percentage
            if (discountValue > 100) discountValue = 100;
            discountAmount = (grandTotal * discountValue) / 100;
        } else { // Amount
            if (discountValue > grandTotal) discountValue = grandTotal;
            discountAmount = discountValue;
        }
        
        $('#discount_amount').val(formatNumber(discountAmount));
        
        const finalTotal = grandTotal - discountAmount;
        $('#final_total').val(formatNumber(finalTotal));
        
        // Apply round off
        applyRoundOff();
    }
    
    // Apply round off
    function applyRoundOff() {
        const finalTotal = parseFloat($('#final_total').val()) || 0;
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const netTotal = finalTotal + roundOff;
        
        $('#net_total').val(formatNumber(netTotal));
        $('#total_payable').val(formatNumber(netTotal));
        
        updateHiddenFields();
    }
    
    // Update hidden fields
    function updateHiddenFields() {
        const totalTaxable = parseFloat($('#total_taxable').val()) || 0;
        const totalTax = parseFloat($('#total_tax').val()) || 0;
        const totalPayable = parseFloat($('#total_payable').val()) || 0;
        
        $('#hidden_total').val(formatNumber(totalTaxable));
        $('#hidden_total_tax').val(formatNumber(totalTax));
        $('#hidden_sub_total').val(formatNumber(totalPayable));
    }
    
    // Discount change events
    $('#discount_type, #discount').on('change keyup', function() {
        calculateDiscount();
    });
    
    // Round off change event
    $('#round_off').on('input', function() {
        applyRoundOff();
    });
    
    // Initialize currency and exchange rates on page load
   function initializeCurrencies() {
    $('.activity-currency').each(function() {
        const $row = $(this).closest('tr');
        const selectedOption = $(this).find('option:selected');
        
        if (selectedOption.val()) {
            const exchangeRate = parseFloat(selectedOption.data('rate')) || 1;
            const originalCost = parseFloat($row.data('original-cost')) || 0;
            const convertedRate = originalCost * exchangeRate;
            
            // Set exchange rate
            $row.find('.activity-exchange-rate').val(exchangeRate.toFixed(4));
            
            // Update rate with the converted value
            
            // Recalculate row
            calculateRowTotal($row);
        }
    });
    
    calculateTotals();
}
    
    // Form submission
    $('#purchaseForm').submit(function(e) {
        e.preventDefault();
        
        // Validate supplier
        if (!$('#supplier_id').val()) {
            alert('Please select a supplier.');
            return false;
        }
        
        // Validate at least one activity selected
        if ($('.activity-check:checked').length === 0) {
            alert('Please select at least one activity for purchase.');
            return false;
        }
        
        // Validate currency for each selected activity
        let currencyError = false;
        $('.activity-check:checked').each(function() {
            const $row = $(this).closest('tr');
            const currencyId = $row.find('.activity-currency').val();
            
            if (!currencyId) {
                currencyError = true;
                return false;
            }
        });
        
        if (currencyError) {
            alert('Please select currency for all selected activities.');
            return false;
        }
        
        // Prepare JSON data for selected activities
        const stocks = [];
        
        $('.activity-check:checked').each(function() {
            const $row = $(this).closest('tr');
            const activityId = $(this).val();
             const productId = $row.find('input[name="product_id[' + activityId + ']"]').val() || 0;
            const unitId = $row.find('input[name="unit[' + activityId + ']"]').val() || 0;
            const quantity = parseFloat($row.find('.quantity').val()) || 1;
            const rate = parseFloat($row.find('.rate').val()) || 0;
            const currencyId = $row.find('.activity-currency').val();
            const exchangeRate = parseFloat($row.find('.activity-exchange-rate').val()) || 1;
            const taxAmount = parseFloat($row.find('.editable-tax').val()) || 0;
            const taxable = quantity * rate;
            const total = taxable + taxAmount;
            
            stocks.push({
                activity_id: activityId,
                product_id: productId, 
                unit_id: unitId,
                quantity: quantity,
                rate: rate,
                currency_id: currencyId,
                exchange_rate: exchangeRate,
                tax_amount: taxAmount,
                taxable_amount: taxable,
                total_amount: total,
                description: $row.find('input[name^="description"]').val() || ''

            });
        });
        
        // Add hidden field with stocks data
        if ($('#stocks_json').length) {
            $('#stocks_json').remove();
        }
        
        $('<input>').attr({
            type: 'hidden',
            name: 'stocks_json',
            id: 'stocks_json',
            value: JSON.stringify(stocks)
        }).appendTo('#purchaseForm');
         
        // Submit the form
        this.submit();
    });
    
    // Initialize on page load
    toggleActivityFields();
    initializeCurrencies();
});
</script>
@endsection