@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Sales Change</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div><br />
          @endif
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                   
        
             

                     <div class="table-responsive">
                        <table class="table table-bordered" id="editable-table">
                            <thead class="thead-light">
                            <tr>
                            <th class="text-center" style="width: 5%;">#</th>

                <th class="text-center" style="width: 7%;">Sales No</th>
                <th class="text-center" style="width: 7%;">Date</th>
                <th class="text-center" style="width: 20%;">Product</th>
                <th class="text-center" style="width: 7%;">Unit</th>
                <th class="text-center" style="width: 7%;">Type</th>
               
                <th class="text-center" style="width: 15%;">Qty</th>
                <th class="text-center" style="width: 10%;">New Qty</th>
                <th class="text-center" style="width: 15%;">New Type</th>
                <th class="text-center" style="width: 7%;">Action</th>

              
            </tr>
                            </thead>
                            <tbody>
                                @if($results)
                                    @foreach($results as $key => $van)
                                    <form class="form-sample"  action="{{ route('sales-change.update') }}" method="post" enctype="multipart/form-data"  >
                    {{csrf_field()}}
                    <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" class="form-control item_id" name="salesChangeid" value="{{ $van->masterid }}" step="any"/>
                                    <tr id="{{ $van->id }}">
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td class="text-center">{{$van->invoice_no}}</td>
                                        <td class="text-center">{{$van->in_date}}</td>
                                        <td>
                                        {!! nl2br(e(wordwrap($van->name, 40, "\n", true))) !!}
                                        <input type="hidden" class="form-control item_id" name="item_id" value="{{ $van->item_id }}" step="any"/>
                                        </td>
                                        <td>
                                        {{ $van->unit}}
                                        <input type="hidden" class="form-control unit_id" name="unit_id" value="{{ $van->unit_id }}" step="any"/>    
                                        </td>
                                        <td>
                                        Change
                                        <input type="hidden" class="form-control product_type" name="product_type" value="{{ $van->product_type_id }}" step="any"/> 
                                        </td>
                                        <td>
                                       
                                            <input type="hidden" class="form-control quantity" name="quantity" value="{{ $van->quantity }}" readonly/>
                                            <input type="text" class="form-control ded_quantity" name="ded_quantity" value="{{ $van->quantity }}" />
                                        </td>
                                        <td><input type="text" class="form-control stock" name="stock" /></td>
                                            <td>  <select class="form-control new_type" name="new_type" disabled>
                                                @foreach($returnType as $type)
                                                <option value="{{ $type->id }}">
                                                    {{ $type->name }}
</option>
                                                @endforeach
                                            </select></td>
                                            <td> <button type="submit" class="btn btn-primary mb-2 submit">Submit<i class="fas fa-save"></i>
</button></td>
                                       
                                    </tr>
                                    </form>
                                    @endforeach
                                @else
                                    <tr><td colspan="8">Sorry, No Records found!</td></tr>
                                @endif
                            </tbody>

                        
                        </table>
                     </div>

                   
                    
                  
                      </div>
                    
      
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

    // Function to add a new row







    // Calculate row total when quantity or MRP is changed
    // $(document).on('keyup', '.ded_quantity, .mrp', function(){

    //     var qty = $(this).closest('tr').find('.ded_quantity').val();
    //     var mrp = $(this).closest('tr').find('.mrp').val();
    //     var rowAmount = qty * mrp;
    //     calculateTotal();
    // });
    $(document).on('keyup', '.stock', function(){
var stock = $(this).val();

var quantity = $(this).closest('tr').find('.quantity').val();
var ded_quantity = $(this).closest('tr').find('.ded_quantity');

var exqty = quantity - stock;
let stockValue = $(this).val();
let newTypeSelect = $(this).closest('td').next('td').find('.new_type');
if (stockValue > 0) {
            newTypeSelect.prop('disabled', false); // Enable if stock is greater than 0
        } else {
            newTypeSelect.prop('disabled', true);  // Disable if stock is 0 or less
        }
if(exqty<0){
    alert('New quantity cannot be greater than Qty');
    exqty=quantity;
    $(this).val(0);
    newTypeSelect.prop('disabled', true);  
}

ded_quantity.val(exqty);
var rowAmount = exqty * mrp;

});

    // Calculate totals and taxes
    function calculateTotal() {
        var total = 0.00;
        $('.amount').each(function(){
            total += parseFloat($(this).val());
        });

        $('#total').val(total.toFixed(2));
        var discount = parseFloat($('#discount').val());
        var subTotal = total - discount;
        $('#sub_total').val(subTotal.toFixed(2));

        var taxRate = 0.05;
        var taxAmount = subTotal * taxRate;
        $('#total_tax').val(taxAmount.toFixed(2));

        var grandTotal = subTotal + taxAmount;
        $('#grand_total').val(grandTotal.toFixed(2));

        applyRoundOff();
    }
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
    // Calculate round-off and adjust grand total
    function applyRoundOff() {
        var grandTotal = parseFloat($('#grand_total').val());
        var roundOff = parseFloat($('#round_off').val()) || 0;
        var adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    }

    // Recalculate grand total when round off changes
   

    // Populate unit options based on selected product
});

</script>
@endsection
