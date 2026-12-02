@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* Info strip (SO No / Van / User …) */
.stat-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.stat-chip {
    flex: 1 1 200px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.65rem 1rem;
    border-radius: 0.5rem;
    background: #f8f9fb;
    border-left: 3px solid #6c757d;
}
.stat-chip.negative {
    border-left-color: #dc3545;
    background: #fdf3f3;
}
.stat-chip .stat-label {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #8a90a2;
    white-space: nowrap;
}
.stat-chip .stat-value {
    font-size: 1.05rem;
    font-weight: 700;
    color: #2b2f3a;
}
.stat-chip.negative .stat-value {
    color: #dc3545;
}
/* Fix table alignment */
#editable-table {
    margin-bottom: 0 !important;
}

#editable-table th,
#editable-table td {
    padding: 8px 4px !important;
    vertical-align: middle !important;
}

#editable-table .form-control {
    min-height: 32px !important;
    padding: 4px 8px !important;
    font-size: 14px !important;
}

/* Remove extra space below table */
.table-responsive {
    margin-bottom: 0 !important;
}

/* ===== Compact summary bar (same as Add POS page) ===== */
.invoice-summary-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    align-items: flex-end;
    padding: 14px 16px;
    background: #f8f9fc;
    border: 1px solid #e3e6f0;
    border-radius: 6px;
    margin-top: 10px;
    margin-bottom: 16px;
}
.invoice-summary-bar .summary-item {
    display: flex;
    flex-direction: column;
    flex: 1 1 120px;
    min-width: 110px;
}
.invoice-summary-bar .summary-item label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    color: #6c757d;
    font-weight: 600;
    margin-bottom: 4px;
}
.invoice-summary-bar .summary-item input {
    text-align: right;
}
.invoice-summary-bar .grand-total-item {
    flex: 1 1 140px;
}
.invoice-summary-bar .grand-total-item label {
    color: #3b3bcf;
}
.invoice-summary-bar .grand-total-item input {
    font-weight: 700;
    font-size: 15px;
    color: #3b3bcf;
    background-color: #eef0ff !important;
    border-color: #c3c8f5 !important;
}
@media (max-width: 768px) {
    .invoice-summary-bar .summary-item {
        flex: 1 1 45%;
    }
}
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Order</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                    
                    <form class="form-sample" action="{{ route('sales-order.update') }}" method="post" enctype="multipart/form-data" id="salesorderConfirmation">
                        {{csrf_field()}}
                            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="form-group col-md-3 mb-4">
                            <label for="vat_toggle" class="form-label">VAT:</label>
                            <select class="form-control" name="vat_toggle" id="vat_toggle">
                                <option value="0" {{ $vansale->if_vat == 0 ? 'selected' : '' }}>No Vat</option>
                                <option value="1" {{ $vansale->if_vat == 1 ? 'selected' : '' }}>Vat</option>
                            </select>
                        </div>
                        {{-- (2026-11-18) the currency the order's prices are in (carried to the invoice) --}}
                        <div class="form-group col-md-6 mb-4">
                            @include('partials.currency-pick', ['curId' => $vansale->currency_id ?? null, 'curRate' => $vansale->exchange_rate ?? null])
                        </div>
                        
                        <input type="hidden" name="validate_qty_in_so" id="validate_qty_in_so" value="{{$storeSettings->validate_qty_in_so}}">
                        <input type="hidden" class="form-control" id="salesOrderid" name="salesOrderid" value="{{$vansale->id}}" readonly>
                        <input type="hidden" class="form-control" id="customer_id" name="customer_id" value="{{$vansale->customer_id}}" readonly>
                        
                        <!-- Information Row - Improved alignment -->
            <div class="stat-strip mb-4">
    <div class="stat-chip">
        <span class="stat-label">SO No</span>
        <span class="stat-value">{{ $vansale->invoice_no }}</span>
    </div>

    @if($vansale->van && count($vansale->van)){{-- (2026-11-18) only for orders taken in the app by a van salesman --}}
    <div class="stat-chip">
        <span class="stat-label">Van</span>
        <span class="stat-value">
            @foreach($vansale->van as $van_detail)
                {{ $van_detail->name }}@if(!$loop->last), @endif
            @endforeach
        </span>
    </div>
    @endif

    <div class="stat-chip">
        <span class="stat-label">User</span>
        <span class="stat-value">
            @foreach($vansale->user as $user)
                {{ $user->name }}@if(!$loop->last), @endif
            @endforeach
        </span>
    </div>
</div>
                        
                        <div class="table-responsive mt-0">
                            <table class="table table-bordered" id="editable-table">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width: 4%;">#</th>
                                        <th class="text-center" style="width: 27%;">Product</th>
                                        <th class="text-center" style="width: 9%;">Unit</th>
                                        <th class="text-center" style="width: 4%;">Stock</th>
                                        <th class="text-center" style="width: 7%;">Qty</th>
                                        <th class="text-center" style="width: 8%;">Type</th>
                                        <th class="text-center" style="width: 9%;">Rate</th>
                                        <th class="text-center" style="width: 9%;">Total</th>
                                        <th class="text-center" style="width: 4%;">Action</th>
                                        <th class="text-center" style="width: 25%;">Description</th>
                                    </tr>
                                </thead>
                            <tbody>
                                @if($vansale)
                                @foreach($vansale->detail as $key => $van)
<tr id="{{ $van->id }}">
    <td class="text-center">{{ $key + 1 }}</td>
    <td>
        <select class="form-control item-select" name="item_id[]">
            @foreach($products as $product)
                <option value="{{ $product->id }}" {{ $van->item_id == $product->id ? 'selected' : '' }}>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <select class="form-control unit-select" name="unit_id[]">
            @foreach($products->find($van->item_id)->productDetail as $detail)
                <option value="{{ $detail->unit }}" {{ $van->unit_id == $detail->unit ? 'selected' : '' }}>
                    {{ $detail->name }}
                </option>
            @endforeach
        </select>
    </td>
    <td><p class="stock"> @foreach($products->find($van->item_id)->productDetail as $detail)
          @php
            $in = \App\Models\WarehouseStockTransaction::where('item_id', $detail->product_id)->sum('converted_in_qty');
            $out = \App\Models\WarehouseStockTransaction::where('item_id', $detail->product_id)->sum('converted_out_qty');
            $newstock = $in - $out;
        @endphp
                        @if($van->unit_id == $detail->unit)
                            <!-- {{ $detail->op_stock }} -->
                               {{ $detail->qty > 0 ? number_format($newstock / $detail->qty, 3) : '0.00' }}
                        @endif
                    @endforeach</p></td>
                                        <td><input type="text" class="form-control quantity" name="quantity[]" value="{{ $van->quantity }}" step="any" />
                                        <input type="hidden" class="form-control approved_quantity" name="approved_quantity[]" value="{{ $van->approved_quantity }}" step="any" />
                                        <input type="hidden" class="form-control invoiced_quantity" name="invoiced_quantity[]" value="{{ $van->invoiced_quantity }}" step="any" /></td>
                                        <td>
                                            <select class="form-control product_type" name="product_type[]">
                                                @foreach($productType as $type)
                                                    <option value="{{ $type->id }}" {{ $van->product_type_id == $type->id ? 'selected' : '' }}>
                                                        {{ $type->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        
                                        <td><input type="text" class="form-control mrp" name="mrp[]" value="{{ $van->mrp }}" step="any"/></td>
                                        <td><input type="hidden" class="form-control taxable" name="taxable[]" value="{{ $van->taxable }}"  step="any" />
                                            <input type="text" class="form-control amount" name="amount[]" value="{{ $van->amount }}"  step="any" readonly/></td>
                                       
                                        <td><button class="btn btn-danger btn-sm delete-row"><i class="fa fa-trash" aria-hidden="true"></i></button></td>
                                        <td> <input type="text" class="form-control description" name="description[]" value="{{ $van->itemDescription }}"/></td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="8">Sorry, No Records found!</td></tr>
                                @endif
                            </tbody>
                        </table>
                     </div>

                      <button class="btn btn-primary mt-3" id="add-row">Add Row</button>
                      <div class="card mt-4">
    <div class="card-body">
        <div class="invoice-summary-bar">
            <div class="summary-item">
                <label for="total">Total</label>
                <input type="text" class="form-control" id="total" name="total"
                       value="{{ number_format($vansale->total,$currencyDecimals ?? 2) }}"
                       step="any" readonly>
            </div>

            <div class="summary-item">
                <label for="discount">Discount</label>
                <input type="text" class="form-control" id="discount" name="discount"
                       value="{{ number_format($vansale->discount,$currencyDecimals ?? 2) }}"
                       step="any">
            </div>

            <div class="summary-item">
                <label for="sub_total">Sub Total</label>
                <input type="text" class="form-control" id="sub_total" name="sub_total"
                       value="{{ number_format($vansale->total-$vansale->discount,$currencyDecimals ?? 2) }}"
                       step="any" readonly>
            </div>

            <div class="summary-item">
                <label for="total_tax">Total Tax</label>
                <input type="text" class="form-control" id="total_tax" name="total_tax"
                       value="{{ number_format($vansale->total_tax,$currencyDecimals ?? 2) }}"
                       step="any" readonly>
            </div>

            <div class="summary-item">
                <label for="round_off">Round Off</label>
                <input type="text" class="form-control" id="round_off" name="round_off"
                       value="{{ number_format($vansale->round_off,$currencyDecimals ?? 2) }}">
            </div>

            <div class="summary-item grand-total-item">
                <label for="grand_total">Grand Total</label>
                <input type="text" class="form-control" id="grand_total" name="grand_total"
                       value="{{ number_format($vansale->grand_total,$currencyDecimals ?? 2) }}"
                       readonly>
            </div>
        </div>
    </div>
</div>
                      </div>
                    <div class="d-flex mb-2" style="gap: .5rem;">

    <button type="submit" class="btn btn-primary submit" id="submitBtn">
        Submit <i class="fas fa-save"></i>
    </button>
    <a class="btn btn-warning" href="{{ url('sales-order/'.$vansale->id.'/cancel') }}">
        <i class="fa fa-times"></i> Cancel SO
    </a>
</div>

                     
                      </form>
                      
                   
            </div>
      
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });
    
    document.getElementById('salesorderConfirmation').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
$(document).ready(function () {
    $('.item-select').select2({
        placeholder: "Select a product",
        allowClear: true
    });
    // Function to add a new row
   $('#add-row').on('click', function (event) {
    event.preventDefault();
    
    var newRow = `
    <tr>
        <td>#</td>
        <td>
            <select class="form-control item-select" name="item_id[]">
                <option value="">Select Product</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select class="form-control unit-select" name="unit_id[]">
                <option value="">Select Unit</option>
            </select>
        </td>
        <td><p class="stock">0.00</p></td>
        <td>
            <input type="text" class="form-control quantity" name="quantity[]" step="any" />
            <input type="hidden" class="form-control available_qty" value="0" />
            <input type="hidden" class="form-control approved_quantity" name="approved_quantity[]" value="0" step="any" />
            <input type="hidden" class="form-control invoiced_quantity" name="invoiced_quantity[]" value="0" step="any" />
        </td>
        <td>
            <select class="form-control product_type" name="product_type[]">
                @foreach($productType as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" class="form-control mrp" name="mrp[]" step="any" /></td>
        <td>
            <input type="hidden" class="form-control taxable" name="taxable[]" step="any" />
            <input type="text" class="form-control amount" name="amount[]" step="any" readonly />
        </td>
        <td><button type="button" class="btn btn-danger btn-sm delete-row">Delete</button></td>
        <td><input type="text" class="form-control description" name="description[]" /></td>
    </tr>`;
    
    $('#editable-table tbody').append(newRow);
    updateRowNumbers();
    
    // Reinitialize select2 for the new row
    $('.item-select:last').select2({
        placeholder: "Select a product",
        allowClear: true
    });
});




    // Function to delete a row
$(document).on('click', '.delete-row', function () {
    $(this).closest('tr').remove();
    updateRowNumbers();
});

    // Update row numbers after adding or deleting rows
    function updateRowNumbers() {
        $('#editable-table tbody tr').each(function (index) {
            $(this).find('td:first').text(index + 1);
        });
    }

    // Calculate row total when quantity or MRP is changed
   $(document).on('keyup', '.quantity, .mrp', function () {
    var $row = $(this).closest('tr');
    var qty = parseFloat($row.find('.quantity').val()) || 0;
    var mrp = parseFloat($row.find('.mrp').val()) || 0;

    var rowAmount = qty * mrp;

    $row.find('.taxable').val(rowAmount.toFixed(2));
    $row.find('.amount').val(rowAmount.toFixed(2));

    calculateTotal();
});

    function validateQuantity($quantityInput) {
    // Get the entered quantity value
    var qty = parseFloat($quantityInput.val());
    
    // Get the stock value (text content) from the closest row
    var stck = parseFloat($quantityInput.closest('tr').find('.stock').text().trim());
    var validate_qty_in_so=$('#validate_qty_in_so').val()
    // Check if the entered quantity is greater than the available stock
    if(validate_qty_in_so=='validate_qty_in_so'){
    if (qty > stck) {
        alert('Error: Quantity exceeds available stock.');
        // Reset the quantity to the available stock value
        $quantityInput.val(stck);
    }
}
}
$(document).on('keyup', '.quantity', function() {
    validateQuantity($(this));
});

$(document).on('change', '.product_type', function () {
            var selectedType = $(this).val();
            var row = $(this).closest('tr');

            if (selectedType == 2) {
                row.find('.mrp').val(0);
                row.find('.taxable').val(0);
                row.find('.amount').val(0);
                calculateTotal();
            }
        });
    // Calculate totals and taxes
function calculateTotal() {
    var taxableTotal = 0;

    $('.taxable').each(function () {
        taxableTotal += parseFloat($(this).val()) || 0;
    });

    $('#total').val(taxableTotal.toFixed(2));

    var discount = parseFloat($('#discount').val()) || 0;
    var subTotal = taxableTotal - discount;
    $('#sub_total').val(subTotal.toFixed(2));

    var vat = parseInt($('#vat_toggle').val()) || 0;
    var taxRate = vat === 1 ? 0.05 : 0;
    var totalTax = subTotal * taxRate;

    $('#total_tax').val(totalTax.toFixed(2));

    var roundOff = parseFloat($('#round_off').val()) || 0;
    var grandTotal = subTotal + totalTax + roundOff;

    $('#grand_total').val(grandTotal.toFixed(2));
}

$('#vat_toggle, #discount, #round_off').on('change keyup', function () {
    calculateTotal();
});

    // Calculate round-off and adjust grand total
    function applyRoundOff() {
    var subTotal = parseFloat($('#sub_total').val()) || 0;
    var taxAmount = parseFloat($('#total_tax').val()) || 0;
    var roundOff = parseFloat($('#round_off').val()) || 0;

    // Recalculate the grand total
    var grandTotal = subTotal + taxAmount;
    var adjustedGrandTotal = grandTotal + roundOff;

    $('#grand_total').val(adjustedGrandTotal.toFixed(2));
}

    // Recalculate grand total when round off changes
    $('#round_off').on('keyup', function() {
        // applyRoundOff();
        var subTotal = parseFloat($('#sub_total').val()) || 0;
    var taxAmount = parseFloat($('#total_tax').val()) || 0;
    var roundOff = parseFloat($('#round_off').val()) || 0;

    // Recalculate the grand total
    var grandTotal = subTotal + taxAmount;
    var adjustedGrandTotal = grandTotal + roundOff;

    $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    });


    $(document).on('change', '.item-select', function() {
    var selectedProductId = $(this).val();
    var $unitSelect = $(this).closest('tr').find('.unit-select');
    var $row = $(this).closest('tr');  
    var customer_id = $('#customer_id').val();
    var $mrp = $row.find('.mrp');
    var $stock = $row.find('.stock');  

    $unitSelect.empty();

    if (selectedProductId) {
        $.ajax({
            url: '{{ route("get-product-units") }}',
            method: 'GET',
            data: { product_id: selectedProductId },
            success: function(response) {
                if (response.units && response.units.length > 0) {
                   // $unitSelect.append('<option value="">Select Unit</option>');

                    let firstUnitId = response.units[0].id; // Get first unit ID

                    $.each(response.units, function(index, unit) {
                        $unitSelect.append('<option value="'+ unit.id +'">'+ unit.name +'</option>');
                    });

                    // Call get-unit-price with the first unit ID
                    $.ajax({
                        url: '{{ route("get-unit-price") }}',
                        method: 'GET',
                        data: { unit_id: firstUnitId, customer_id: customer_id, item_id: selectedProductId },
                        success: function(response) {
                            if (response) {
                                $mrp.val(response.price);
                                $stock.text(response.stock);  

                                var qty = $row.find('.quantity').val();
                                var mrp = parseFloat($mrp.val()) || 0;
                                var rowAmount = qty * mrp;
                                var tax = rowAmount * 0.05;  // 5% tax
                                var totalAmount = rowAmount + tax;
                                
                                $row.find('.amount').val(totalAmount.toFixed(2));
                            } else {
                                console.error("Price data not found in response");
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error("Error fetching unit price:", error);
                        }
                    });
                } else {
                    console.error("Units data not found in response");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching units:", error);
            }
        });
    }
});

  


   $(document).on('change', '.unit-select', function() {
    var $row = $(this).closest('tr');
    var selectedUnitId = $(this).val();
    var $mrp = $row.find('.mrp');
    var item_id = $row.find('.item-select').val();
    var customer_id = $('#customer_id').val();
    var $stock = $row.find('.stock');

    if (selectedUnitId && item_id) {
        $.ajax({
            url: '{{ route("get-unit-price") }}',
            method: 'GET',
            data: {
                unit_id: selectedUnitId,
                customer_id: customer_id,
                item_id: item_id
            },
            success: function(response) {
                if (response) {
                    $mrp.val(response.price || '0.00');
                    $stock.text(response.stock || '0.00');
                    calculateRowTotal($row);
                    calculateTotal();
                } else {
                    $mrp.val('0.00');
                    $stock.text('0.00');
                    calculateRowTotal($row);
                    calculateTotal();
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching price/stock:", error);
                $mrp.val('0.00');
                $stock.text('0.00');
                calculateRowTotal($row);
                calculateTotal();
            }
        });
    } else {
        $mrp.val('0.00');
        $stock.text('0.00');
        calculateRowTotal($row);
        calculateTotal();
    }
});

function calculateTax() {
    // Get VAT toggle value and subtotal
   
       var vat= $('#vat_toggle').val();
    var subTotal = parseFloat($('#sub_total').val()) || 0;

    // Set tax rate based on VAT toggle
    var taxRate = (vat == 1) ? 0.05 : 0;

    // Calculate total tax
    var totalTax = subTotal * taxRate;

    // Set total tax value with 2 decimal places
    $('#total_tax').val(totalTax.toFixed(2));
}

});


</script>
@endsection
