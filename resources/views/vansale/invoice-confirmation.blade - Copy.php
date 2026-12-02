@extends('layouts.layout')
@section('content')
<style>
    #componentTable td, #componentTable th {
    width: auto; /* Ensures it doesn't expand unexpectedly */
    white-space: nowrap; /* Prevents text from wrapping */
}

#componentTable td:nth-child(1) {
    width: 40%; /* Ensures the first column stays at 40% */
}
#componentTable td:nth-child(2) {
    width: 15%;
}
#componentTable td:nth-child(3) {
    width: 10%;
}
#componentTable td:nth-child(4) {
    width: 5%;
}
#componentTable td:nth-child(5) {
    width: 10%;
}
#componentTable td:nth-child(6) {
    width: 10%;
}
#componentTable td:nth-child(7) {
    width: 10%;
}
#componentTable {
    table-layout: fixed;
    width: 100%;
}
    </style>
<div class="main-panel">
    <div class="content-wrapper">
  <div class="col-lg-12 grid-margin stretch-card">
              <div class="card">
                <div class="card-body">
                    
                     <div class="row">
                    <div class="col-6 col-md-6 col-sm-6 col-xs-12" >
                             <h4 class="card-title">Invoice Confirmation  </h4>
                    </div>
       
                       
                   
                </div>
         
@if($message = Session::get('success'))
<div class="alert alert-sucess">
  <p>{{$message}}</p>
</div>
@endif
 
                 
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                <form class="form-sample"  action="{{url('sale-to-confirm.store')}}" method="post" id="invoiceConfirmation">
                    
                  {{csrf_field()}}
                  <div class="row">
                  <div class="col-lg-12 grid-margin stretch-card">
                  
                  <div class="col-4 col-md-3 col-sm-6 col-xs-12" >
    <label>Invoice Type</label>
    <select class="form-control " name="integration_type" id="integration_type" >
   
        @foreach($integrationType as $integrationtype)
        @if($integrationtype->is_default=='Yes')
        <option selected value="{{$integrationtype->id}}">{{$integrationtype->code}} </option>
        @else
        <option  value="{{$integrationtype->id}}">{{$integrationtype->code}} </option>
        @endif
        @endforeach
    </select>
</div>
                  <div class="col-4 col-md-3 col-sm-6 col-xs-12" >
    <label for="vat_toggle">Store Location</label>
    <select class="form-control " name="warehouse_id" id="warehouse_id" >
        @foreach($warehouse as $warehous)
        @if($warehous->is_default=='Yes')
        <option selected value="{{$warehous->id}}">{{$warehous->name}} </option>
        @else
        <option  value="{{$warehous->id}}">{{$warehous->name}} </option>
        @endif
        @endforeach
    </select>
</div>

<div class="col-4 col-md-3 col-sm-6 col-xs-12" >
    <label for="vat_toggle">PO Reference</label>
   <input type="text" name="po_reference" class="form-control">
</div>

                    <div class="col-4 col-md-3 col-sm-6 col-xs-12" >
    <label for="vat_toggle">VAT:</label>
    <select class="form-control " name="vat_toggle" id="vat_toggle" >
        <option selected value="1">Vat </option>
        <option value="0">No Vat </option>
    </select>
</div>
</div>
</div>

                  @if(count($results))
                  @foreach($results as $key=>$result)
                  <table class="table table-hover">
                  <thead>
                  <tr>
                  <input type="hidden" class="form-control"  name="goods_out_order_id[]" value="{{$result->id}}" />
                  <th>{{$result->invoice_no}}</th>
                  <th>@foreach($result->customer as $cust){{$cust->code}} @endforeach | @foreach($result->customer as $cust){{$cust->name}} @endforeach</th>
                  <th>@if($result->details->isNotEmpty())
    {{ $result->details->first()->picklistNo }}
@endif</th>
                  <th>@foreach($result->user as $use){{$use->name}} @endforeach</th>
                 </tr>
                </table>
                <table class="table table-hover" id="value-table1" width="100%">
                      <thead>
                        <tr>

                          <th width="40%">Product</th>
                           <th width="15%">Unit</th>
                           <th width="10%">Type</th>
                          <th width="5%">Quantity</th>
                          <th width="10%">Actual <br>Quantity</th>
                          <th width="10%">Rate</th>
                          <th width="10%">Amount</th>
                        </tr>
                      </thead>
                      <tbody>
                    
                      @foreach($result->details as $item)
                    
                        <tr>
                        <input type="hidden" class="form-control"  name="goods_out_order_detail_id[]" value="{{$item->detail_id}}" />
               
                            <td><button type="button" class="btn btn-success btn-sm add-product-btn">+</button> {{$item->name}}  
                            <input type="hidden" class="form-control item-select" name="product_id" value="{{$item->product_id}}">
                            @if($item->itemDescription != null)
                            
                            <input type="text" class="form-control product-description" name="product-description[]" value="{{$item->itemDescription}}"  />
                            @else
                            <input type="text" class="form-control product-description" name="product-description[]"  style="display: none;"  />
                            @endif
                        </td>
                            
                            <!-- <td>{{$item->unit}}</td> -->
                            <td>
        <select class="form-control unit-dropdown" name="unit[]" data-product-id="{{ $item->item_id }}">
            <option value="{{$item->unit_id}}" selected>{{$item->unit}}</option>
        </select>
    </td>
                            <td><select class="form-control product_type" name="product_type[]" >
                         @foreach($productType as $type)
                         <option value="{{ $type->id }}" @selected($type->id == $item->product_type_id)>
                        {{ $type->name }}
                        </option>
                        @endforeach
                        </select></td>
                            <td>{{ $item->quantity}}</td>
                            <td><input type="text" class="form-control quantity" name="approved_qty[]" value="{{ $item->approved_quantity }}"  readonly/></td>  
                            <td><input type="text" class="form-control mrp" name="mrp[]" value="{{ $item->mrp }}" /></td>
                            <td><input type="hidden" class="form-control taxable" name="taxable[]" value="{{ ($item->approved_quantity)*  $item->mrp}}"  readonly />
                                <input type="text" class="form-control amount" name="amount[]" value="{{ ($item->approved_quantity) * $item->mrp * 1.05 }}"  readonly /></td>
                           
                        </tr>
                        @endforeach
                    
                      
                      </tbody>
                    </table>
                @endforeach
                @endif
                <!-- <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button> -->
                  <hr>
                    <table class="table table-striped mt-3" id="componentTable" width="100%">
                                           
                                            <tbody>
                                               
                                            </tbody>
                                           
                                        </table>
                                        <div class="form-row">
                                        <div class="form-group col-md-6">
                            <label for="total">Total:</label>
                            <input type="text" class="form-control" id="total" name="total" value="{{ number_format($result->total, 2) }}" step="any" readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="discount">Discount Type:</label>
                            <select class="form-control " name="discount_type" id="discount_type" >
                                               @if($result->discount_type=='percentage')
                                                <option selected value="percentage">Percentage </option>
                                                <option value="amount">Amount </option>
                                                @else
                                                <option  value="percentage">Percentage </option>
                                                <option selected value="amount"> Amount</option>
                                                @endif
                                                  
                                            </select>
                            <input type="text" class="form-control" id="discount_percentage" name="discount_percentage" value="{{ number_format($result->discount_percentage, 2) }}" step="any" >
                       
                        </div>
                        <div class="form-group col-md-3">
                        <label for="discount">Discount:</label>
                        <input type="text" class="form-control" id="discount" name="discount" value="{{ number_format($result->discount, 2) }}" step="any" readonly >
                        </div>
                        @php
                     // Flat discount
                         $subTotal = $result->total - $result->discount;
                         @endphp

                         <div class="form-group col-md-3">
                         <label for="total_tax">Sub Total:</label>
                      <input type="text" 
                    class="form-control" 
                     id="sub_total" 
                    name="sub_total" 
                    value="{{ number_format($subTotal, 2) }}" 
                    step="any" 
                    readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="total_tax">Total Tax:</label>
                            <input type="text" class="form-control" id="total_tax" name="total_tax" value="" step="any" readonly>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="round_off">Round Off:</label>
                            <input type="text" class="form-control" id="round_off" name="round_off" value="0">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="grand_total">Grand Total:</label>
                            <input type="text" class="form-control" id="grand_total" name="grand_total" value="" readonly>
                        </div>
                        <div class="form-group col-md-12">
    <label for="delivery_location">Delivery Location:</label>
    <textarea name="delivery_location" id="delivery_location" class="form-control"></textarea>
</div>


                                        </div>
                                       
                  </div>
              
                  <div class="row">
                     
                     
                    
                 
                     <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                     <div class="submitbutton">
                   
 </div>
                    <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Confirm Invoice</button>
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
        // Initialize DataTable
        calculateTotal();
        $('#value-table').DataTable({
            order: [[0, 'desc']]
        });
        $('#componentTable').on('change', 'select[name="product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');

        // Clear the Unit dropdown
        row.find('select[name="ad-unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="ad-unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });
        // Add new row functionality
        $('#addComponentRowBtn').on('click', function () {
            let newRow = `
                <tr>
                    <td width="40%"><button type="button" class="btn btn-success btn-sm ad-add-product-btn">+</button>
                        <select class="form-control item-select select2" name="product_id[]">
                            <option value="0">Select Product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>  <input type="text" class="form-control ad-product-description" name="ad-product-description[]" style="display: none;"  />
                    </td>
                    <td width="15%">
                        <select class="form-control unit-dropdown" name="ad-unit[]">
                            <option value="">Select Unit</option>
                        </select>
                    </td>
                      <td width="10%"><select class="form-control product_type" name="ad-product_type[]" >
    @foreach($productType as $type)
        <option value="{{ $type->id }}">
            {{ $type->name }}
        </option>
    @endforeach
</select></td>
                        <td width="5%">0</td>                            
                    <td width="10%">
                        <input type="text" name="ad-quantity[]" class="form-control quantity" value="1">
                    </td>
                     <td width="10%"><input type="text" class="form-control mrp" name="ad-mrp[]"  /></td>
                   <td width="10%"><input type="hidden" class="form-control taxable" name="ad-taxable[]"  readonly />
                   <input type="text" class="form-control amount" name="ad-amount[]"   readonly /></td>
                                                 
                </tr>
            `;
            $('#componentTable tbody').append(newRow);

            // Reinitialize select2 for the newly added row
            $('#componentTable tbody tr:last-child').find('.select2').select2({
                placeholder: '-- Select Product --',
                allowClear: true
            });
        });
        $(document).on('keyup change', '.mrp', function () {
       
        var $row = $(this).closest('tr'); // Get the current row
        var productType = parseFloat($row.find('.product_type').val()) || 0; 
        var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
        if(productType==1){
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
       }else{
       
        var mrp =  0; // Get MRP
       }
        var taxRate = 0; // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount

        var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        
        $row.find('.taxable').val((rowAmount).toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));
        calculateTotal();
    });
    $(document).on('keyup change', '.quantity', function () {
       
       var $row = $(this).closest('tr'); // Get the current row
       var productType = parseFloat($row.find('.product_type').val()) || 0; 

       var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
       if(productType==1){
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
       }else{
        var mrp =  0; // Get MRP
       }
       var taxRate = 0; // Example tax rate (5%)

       // Calculate row amount and tax
       var rowAmount = quantity * mrp; // Calculate row amount
         var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(2));
       
       $row.find('.taxable').val((rowAmount).toFixed(2));
       $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));
       calculateTotal();
   });
   $(document).on('change', '.product_type', function () {
       
       var $row = $(this).closest('tr'); // Get the current row
       var productType = parseFloat($row.find('.product_type').val()) || 0; 
       var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
       if(productType==1){
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
       }else{
        $row.find('.mrp').val(0);
        var mrp =  0; // Get MRP
       }
      
       var taxRate = 0; // Example tax rate (5%)

       // Calculate row amount and tax
       var rowAmount = quantity * mrp; // Calculate row amount
       var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(2));
       
       $row.find('.taxable').val((rowAmount).toFixed(2));
       $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));
       calculateTotal();
   });
   
   $(document).on('change', '.unit-dropdown', function() {
    var $row = $(this).closest('tr');  // Store the row element reference
    var selectedUnitId = $(this).val();
    var $mrp = $row.find('.mrp');
    var item_id = $row.find('.item-select').val();
    var customer_id = 0;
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
                    $row.find('.taxable').val((rowAmount).toFixed(2));
                    var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)
        var taxAmount = rowAmount * taxRate; // Calculate tax
                    var totalAmount = rowAmount + taxAmount;
                    
                    $row.find('.amount').val(totalAmount.toFixed(2));
                    calculateTotal();
                  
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
   
       var vat=1;
    var subTotal = parseFloat($('#sub_total').val()) || 0;

    // Set tax rate based on VAT toggle
    var taxRate = (vat == 1) ? 0.05 : 0;

    // Calculate total tax
    var totalTax = subTotal * taxRate;

    // Set total tax value with 2 decimal places
    $('#total_tax').val(totalTax.toFixed(2));
}

    function calculateDiscount() {
        let total = parseFloat($('#total').val().replace(/,/g, '')) || 0; // Parse total value
        let discountValue = parseFloat($('#discount_percentage').val()) || 0; // Parse discount percentage
        let discountType = $('#discount_type').val(); // Get selected discount type

        if (discountType === 'percentage') {
            // Calculate discount as percentage
            let calculatedDiscount = (total * discountValue) / 100;
            $('#discount').val(calculatedDiscount.toFixed(2)); // Update discount field
        } else if (discountType === 'amount') {
            // Use discount percentage field value directly as amount
            $('#discount').val(discountValue.toFixed(2));
        }
    }
    // Function to calculate totals and update summary fields
    function calculateTotal() {
     
    var total = 0.00; // Initialize total
    var totalTax = 0.00; // Initialize total tax

    // Calculate total from all rows
    $('.taxable').each(function () {
        total += parseFloat($(this).val()) || 0;
    });

    $('#total').val(total.toFixed(2)); // Update total

    // Get discount details
    var discountType = $('[name="discount_type"]').val(); // 'percentage' or 'amount'
    var discount = parseFloat($('#discount').val()) || 0; // Discount value
    var discountAmt = 0.00; // Initialize discount amount
    var discount_percentage=parseFloat($('#discount_percentage').val()) || 0; // Discount value

    // Calculate discount amount
    if (discountType === 'percentage') {
        discountAmt = (total * discount_percentage) / 100; // Percentage discount
    } else if (discountType === 'amount') {
        discountAmt = discount; // Fixed amount discount
    }

    // Calculate subtotal after discount
    var subTotal = total - discountAmt;
    $('#sub_total').val(subTotal.toFixed(2)); // Update subtotal

    // Calculate tax based on VAT toggle
   
    var vat = parseInt($('#vat_toggle').val()) || 0;

    var taxRate = (vat === 1) ? 0.05 : 0; // Tax rate: 5% if VAT enabled, else 0%
    totalTax = subTotal * taxRate; // Calculate total tax

    $('#total_tax').val(totalTax.toFixed(2)); // Update total tax


    // Calculate grand total
    var grandTotal = subTotal + totalTax;

    $('#grand_total').val(grandTotal.toFixed(2)); // Update grand total

    // Apply round-off adjustment
    applyRoundOff();
}

    // Function to handle round-off adjustment
    function applyRoundOff() {
        var grandTotal = parseFloat($('#grand_total').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(2)); // Update adjusted grand total
    }

    // Trigger recalculation when the round-off value changes
    $('#round_off').on('keyup change', function () {
        var subTotal = parseFloat($('#sub_total').val()) || 0;
        var taxAmount = parseFloat($('#total_tax').val()) || 0;
        var roundOff = parseFloat($('#round_off').val()) || 0;

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
$('#vat_toggle').on('change', function() {
    calculateDiscount();
    calculateTotal();
    $('.mrp, .quantity').trigger('change');
});
document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
        }
    });
    $('#discount_type').on('change', function () {
        calculateDiscount(); // Recalculate on discount type change
        calculateTotal();
    });

    $('#discount_percentage').on('keyup', function () {
        calculateDiscount(); // Recalculate on percentage value change
        calculateTotal();
    });


    });
</script>
<script>
    document.getElementById('invoiceConfirmation').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
    $(document).ready(function() {
    // On click of the button, toggle the visibility of the input field
    $('.add-product-btn').on('click', function() {
        // Find the input field in the same row and toggle its visibility
  
        // $(this).next('.product-description').toggle();
        $(this).closest('td').find('.product-description').toggle();
    });
    $('#componentTable').on('click', '.ad-add-product-btn', function() {
    // Find the input field in the same table cell and toggle its visibility
    $(this).closest('td').find('.ad-product-description').toggle();
});

    
});
$(document).ready(function() {
    $('.unit-dropdown').each(function() {
        let dropdown = $(this);
        let productId = dropdown.data('product-id');

        if (productId) {
            fetchUnits(productId, dropdown);
        }
    });

    $(document).on('change', '.product-type-dropdown', function() {
        let productId = $(this).val();
        let unitDropdown = $(this).closest('tr').find('.unit-dropdown');

        if (productId) {
            fetchUnits(productId, unitDropdown);
        }
    });

    function fetchUnits(productId, dropdown) {
        $.ajax({
            url: "{{ route('get-units', ':productId') }}".replace(':productId', productId),
            type: "GET",
            success: function(response) {
                // dropdown.empty();
                $.each(response.units, function(index, unit) {
                    dropdown.append(`<option value="${unit.id}">${unit.name}</option>`);
                });
            }
        });
    }
});
</script>
@endsection