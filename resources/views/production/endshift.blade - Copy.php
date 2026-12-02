@extends('layouts.layout')
@section('content')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="col-12 grid-margin createtable">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <h4 class="card-title">End Shift</h4>
                        </div>
                       
                    </div>
                    
                  <div class="col-xl-12 col-md-12 col-sm-12 col-12">
           
           @if ($errors->any())
           <div class="alert alert-danger">
             <ul>
               @foreach ($errors->all() as $error)
               <li>{{ $error }}</li>
               @endforeach
             </ul>
           </div><br />
           @endif
           
         </div>
                    <form class="form-sample" action="{{url('update-shift-end')}}" method="post">
                        {{csrf_field()}}
                        <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>Consumed</th>
                          <th></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($consumedProduct))
                      @foreach($consumedProduct as $key=>$consumed)
                        <tr>
                            <td>{{$consumed['name']}}</td>
                            <td><input type="text" class="form-control consumed_quantity" name="consumed_quantity[]" placeholder="Consumed Quantity"></td>
                            <td>Total Qty Produced <input type="text" class="form-control" value="{{$sumQtyProduced}}" id="totalproducedqty" name="totalproducedqty" readonly></td>
                        </tr>
                        @endforeach
                        @endif
                      </tbody>
                      </table>

                      <table class="table table-hover" id="value-table">
                      <thead>
                        <tr>
                   
                          <th>By Product</th>
                          <th></th>
                          <th></th>
                        </tr>
                      </thead>
                      <tbody>
                      @if(count($producedProduct))
                      @foreach($producedProduct as $key=>$produced)
                        <tr>
                            <td>{{$produced['name']}}</td>
                            <td><input type="text" class="form-control produed_quantity" name="produed_quantity[]" ></td>
                            <td><input type="text" class="form-control" name="quantityt[]" readonly></td>
                        </tr>
                        @endforeach
                        @endif
                      </tbody>
                      </table>
                      <hr>
                      <div class="container">
    <table class="table table-hover" id="value-table">
        <thead>
            <tr>
                <th>Production No</th>
                <th>Production Product</th>
                <th>Qty Produced</th>
                <th>Consumed</th>
                <th>Produced</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $production)
                <tr class="{{ $production['production_no'] }}" id="{{ $production['production_no'] }}">
                    <td>{{ $production['production_no'] }}</td>
                    <td><input type="hidden" value="{{ $production['id'] }}">{{ $production['product_name'] }}</td>
                    <td><input type="text" class="form-control production_qty" value="{{ $production['qty_produced'] }}" name="production_qty[]" placeholder="Production Quantity">{{ $production['qty_produced'] }}</td>
                    <td></td>
                    <td></td>
                </tr>
                @if($production['consumed'])
                    <tr class="{{ $production['production_no'] }}" id="{{ $production['production_no'] }}">
                    <td></td>
                    <td>
                       
                            @foreach ($production['consumed'] as $consumedProduct)
                            {{ $consumedProduct['name'] }} - Qty: {{ $consumedProduct['quantity'] }}
                            @endforeach
                        
                       </td>
                    <td></td>
                    <td><input type="text" class="form-control consumed_qty" name="consumed_qty[]" placeholder="Calculated Consumed Qty" readonly></td></td>
                    <td></td>
                    
                    </tr>
                    @endif
                    @if($production['produced'])
                    <tr class="{{ $production['production_no'] }}" id="{{ $production['production_no'] }}">
                    <td></td>
                    <td>
                        
                            @foreach ($production['produced'] as $producedProduct)
                           
                                {{ $producedProduct['name'] }} - Qty: {{ $producedProduct['quantity'] }}
                            @endforeach
                        
                    </td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
                @endif
            @endforeach
        </tbody>
    </table>
</div>
                        <!-- Submit Button -->
                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary mb-2 submit">Submit <i class="fas fa-save"></i></button>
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
    $(document).ready(function () {
    // Listen for changes in any input field with the class 'consumed_quantity'
    $(document).on('input', '.consumed_quantity', function () {
        let totalProducedQty = parseFloat($('#totalproducedqty').val()) || 1; // Avoid division by zero
        let consumedQuantity = parseFloat($(this).val()) || 0; // Get the value of the current consumed_quantity input
        
        // Loop through each production_qty input to calculate corresponding consumed_qty
        $('.production_qty').each(function (index) {
            let productionQty = parseFloat($(this).val()) || 0; // Get the production quantity value
            let productionRowId = $(this).closest('tr').attr('id'); // Get the production row ID
            
            // Calculate consumed_qty for the current row
            let calculatedConsumedQty = (consumedQuantity / totalProducedQty) * productionQty;
alert(calculatedConsumedQty);
            // Find the corresponding consumed_qty input in the same production row and set its value
            $(`tr#${productionRowId} .consumed_qty`).val(calculatedConsumedQty.toFixed(2)); // Set the calculated value
        });
    });
});
//     $(document).ready(function () {
//     // Listen for changes in any input field with the class 'consumed_quantity'
//     $(document).on('input', '.consumed_quantity', function () {
//         let totalProducedQty = parseFloat($('#totalproducedqty').val()) || 1; // Avoid division by zero
//         // 'this' refers to the input field that triggered the event
//         let consumedQuantity = parseFloat($(this).val()) || 0; // Get the value of the current input field
//         $('.production_qty').each(function (index) {
//         // Use $(this) to refer to the current element in the loop
//         let productionQty = parseFloat($(this).val()) || 0; // Get the value of the input field, default to 0 if invalid
//         // alert(productionQty);
//         // console.log(`Row ${index + 1}: ${productionQty}`); // Log the index and value
//     });
       
//     });
// });
$(document).ready(function () {
    // Listen for changes in any input field within a row
    $(document).on('input', '.consumed_quantity', function () {
        // Loop through each row
      
        let consumedQuantity = parseFloat($(this).find('.consumed_quantity').val()) || 0;
        alert(consumedQuantity);
        $('.consumed_qty').each(function (index) {
        });
        
        $('tr').each(function () {
            // Get the input fields within the current row
            let consumedQuantity = parseFloat($(this).find('.consumed_quantity').val()) || 0;
            let totalProducedQty = parseFloat($('#totalproducedqty').val()) || 1; // Avoid division by zero
            let productionQty = parseFloat($(this).find('.production_qty').val()) || 0;

            // Calculate the consumed quantity for the current row
            let consumedQty = (consumedQuantity / totalProducedQty) * productionQty;
          
            // Update the value in the consumed_qty input for the current row
            $(this).find('.consumed_qty').val(consumedQty.toFixed(2)); // Set value with 2 decimal places
        });
    });
});

</script>
@endsection