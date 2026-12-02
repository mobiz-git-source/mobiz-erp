@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@section('content')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-12">
                            <h4 class="card-title">View Detail</h4>
                        </div>
                    </div>
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                    <form class="form-sample"  action="{{ route('delivery-note.update') }}" method="post" enctype="multipart/form-data" id="salesorderConfirmation" >
                    {{csrf_field()}}
                    <div class="form-group col-md-3">
                
    <label for="vat_toggle">VAT:</label>
    <!-- <input type="checkbox" id="vat_toggle" name="vat_toggle" checked > -->
    <select class="form-control " name="vat_toggle" id="vat_toggle" >
   
    <option value="0" {{ $vansale->if_vat == 0 ? 'selected' : '' }}>No Vat</option>
    <option value="1" {{ $vansale->if_vat == 1 ? 'selected' : '' }}>Vat</option>
                                               
                                                  
                                            </select>
</div>
<input type="hidden" name="validate_qty_in_so" id="validate_qty_in_so" value="{{$storeSettings->validate_qty_in_so}}">
                    <input type="hidden" class="form-control" id="salesOrderid" name="salesOrderid" value="{{$vansale->id}}" readonly>
                    <input type="hidden" class="form-control" id="customer_id" name="customer_id" value="{{$vansale->customer_id}}" readonly>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">SO No:</label>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext">{{ $vansale->invoice_no }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">Van:</label>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext">
                                        @foreach($vansale->van as $van_detail) 
                                            {{ $van_detail->name }}  
                                        @endforeach
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label font-weight-bold">User:</label>
                                <div class="col-sm-8">
                                    <p class="form-control-plaintext">
                                        @foreach($vansale->user as $user) 
                                            {{ $user->name }}  
                                        @endforeach
                                    </p>
                                </div>
                            </div>
                        </div>
                     </div>

                     <div class="table-responsive">
                        <table class="table table-bordered" id="editable-table">
                            <thead class="thead-light">
                            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th class="text-center" style="width: 27%;">Product</th>
                <th class="text-center" style="width: 8%;">Unit</th>
                <!-- <th class="text-center" style="width: 4%;">Stock</th> -->
                <th class="text-center" style="width: 10%;">Qty</th>
                <th class="text-center" style="width: 10%;">Picked Qty</th>
                <th class="text-center" style="width: 8%;">Type</th>
                <th class="text-center" style="width: 10%;">Rate</th>
                <th class="text-center" style="width: 13%;">Total</th>
                <!-- <th class="text-center" style="width: 4%;">Action</th> -->
                <th class="text-center" style="width: 20%;">Description</th>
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
    <!-- <td><p class="stock"> @foreach($products->find($van->item_id)->productDetail as $detail)
                        @if($van->unit_id == $detail->unit)
                            {{ $detail->op_stock }}
                        @endif
                    @endforeach</p></td> -->
                                        <td><input type="text" class="form-control quantity" name="quantity[]" value="{{ $van->quantity }}" step="any" /></td>
                                        <td><input type="text" class="form-control picked_quantity" name="picked_quantity[]" value="{{ $van->quantity }}" step="any" /></td>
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
                                       
                                        <!-- <td><button class="btn btn-danger btn-sm delete-row"><i class="fa fa-trash" aria-hidden="true"></i></button></td> -->
                                        <td> <input type="text" class="form-control description" name="description[]" value="{{ $van->itemDescription }}"/></td>
                                    </tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="8">Sorry, No Records found!</td></tr>
                                @endif
                            </tbody>
                        </table>
                     </div>

                      <!-- <button class="btn btn-primary mt-3" id="add-row">Add Row</button> -->
                      <div class="card mt-4">
                     <div class="card-body">
                     <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="total">Total:</label>
                            <input type="text" class="form-control" id="total" name="total" value="{{ number_format($vansale->total, 2) }}" step="any" readonly>
                        </div>
                      
                        <div class="form-group col-md-6">
                            <label for="discount">Discount:</label>
                            <input type="text" class="form-control" id="discount" name="discount" value="{{ number_format($vansale->discount, 2) }}" step="any" >
                        </div>
                         <div class="form-group col-md-6">
                            <label for="total_tax">Sub Total:</label>
                            <input type="text" class="form-control" id="sub_total" name="sub_total" value="{{ number_format($vansale->total-$vansale->discount, 2) }}" step="any" readonly>
                        </div>
                          <div class="form-group col-md-6">
                            <label for="total_tax">Total Tax:</label>
                            <input type="text" class="form-control" id="total_tax" name="total_tax" value="{{ number_format($vansale->total_tax, 2) }}" step="any" readonly>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="round_off">Round Off:</label>
                            <input type="text" class="form-control" id="round_off" name="round_off" value="{{ number_format($vansale->round_off, 2) }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="grand_total">Grand Total:</label>
                            <input type="text" class="form-control" id="grand_total" name="grand_total" value="{{ number_format($vansale->grand_total, 2) }}" readonly>
                        </div>
                     </div>
                      </div>
                     </div>
                      </div>
                      <div class="text-center">
    <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Create Delivery Note <i class="fas fa-save"></i></button>
   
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
    event.preventDefault(); // Prevent form submission
    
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
                <!-- This will be dynamically populated -->
            </select>
        </td>
        <td><p class="stock"></p></td>
        <td><input type="text" class="form-control quantity" name="quantity[]" step="any" /></td>
          <td><input type="text" class="form-control picked_quantity" name="picked_quantity[]" step="any" /></td>
        <td>
            <select class="form-control product_type" name="product_type[]">
                @foreach($productType as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" class="form-control mrp" name="mrp[]" step="any" /></td>
        <td><input type="hidden" class="form-control taxable" name="taxable[]"   step="any" />
        <input type="text" class="form-control amount" name="amount[]" step="any" readonly /></td>
        <td><button class="btn btn-danger btn-sm delete-row">Delete</button></td>
        <td> <input type="text" class="form-control description" name="description[]" /></td>
    </tr>`;
    
    $('#editable-table tbody').append(newRow);
    updateRowNumbers();
    
    // Reinitialize select2 for the new row
    $('.item-select').select2({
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
    $(document).on('keyup', '.quantity, .mrp', function(){
        var qty = $(this).closest('tr').find('.quantity').val();
        var mrp = $(this).closest('tr').find('.mrp').val();
        var rowAmount = qty * mrp;
        var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)
        var taxAmount = rowAmount * taxRate; // Calculate tax
        var totalAmount = rowAmount + taxAmount;
        
        $(this).closest('tr').find('.taxable').val(rowAmount.toFixed(2));
        $(this).closest('tr').find('.amount').val(totalAmount.toFixed(2));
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
        var total = 0.00;
        var totaltaxable = 0.00;
        $('.taxable').each(function(){
            totaltaxable += parseFloat($(this).val());
        });
        $('.amount').each(function(){
            total += parseFloat($(this).val());
        });

        $('#total').val(totaltaxable.toFixed(2));
        var discount = parseFloat($('#discount').val());
        var subTotal = totaltaxable - discount;
        $('#sub_total').val(subTotal.toFixed(2));

        var vat = parseInt($('#vat_toggle').val()) || 0;

var taxRate = (vat === 1) ? 0.05 : 0; // Tax rate: 5% if VAT enabled, else 0%
totalTax = subTotal * taxRate; // Calculate total tax

$('#total_tax').val(totalTax.toFixed(2)); // Update total tax


        var grandTotal = subTotal + totalTax;
        $('#grand_total').val(grandTotal.toFixed(2));

        applyRoundOff();
    }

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
                    $unitSelect.append('<option value="">Select Unit</option>');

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
    var $row = $(this).closest('tr');  // Store the row element reference
    var selectedUnitId = $(this).val();
    var $mrp = $row.find('.mrp');
    var item_id = $row.find('.item-select').val();
    var customer_id = $('#customer_id').val();
    var $stock = $row.find('.stock');  // Correct stock selector

    if (selectedUnitId) {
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
                    $mrp.val(response.price);
                    $stock.text(response.stock);  // Update stock display here
                    
                    // Get quantity and calculate total amount and tax
                    var qty = $row.find('.quantity').val();
                    var mrp = $mrp.val();
                    var rowAmount = qty * mrp;
                    var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)
        var taxAmount = rowAmount * taxRate; // Calculate tax
                    var totalAmount = rowAmount + taxAmount;
                    
                    $row.find('.amount').val(totalAmount.toFixed(2));
                } else {
                    console.error("Price data not found in response");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching units:", error);
            }
        });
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
