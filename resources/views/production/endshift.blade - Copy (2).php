@extends('layouts.layout')
@section('content')
<style>
    table tbody tr td {
        padding: 2px 4px !important; /* Reduce padding and add !important to override */
        line-height: 1.5 !important;   /* Adjust line-height to reduce spacing */
    }

    table tbody tr {
        margin: 0 !important; /* Ensure no margin is applied */
    }
    table thead tr th {
        padding: 2px 4px !important; /* Reduce padding and add !important to override */
        line-height: 1.5 !important;   /* Adjust line-height to reduce spacing */
    }

    table thead tr th {
        margin: 0 !important; /* Ensure no margin is applied */
    }
    table th {
        text-align: left !important;
    }
</style>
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
         <form class="form-sample" action="{{ url('get-filter') }}" method="post">
    {{ csrf_field() }}

    <div class="row">
        <!-- Left Side: Product Data -->
        <div class="col-md-9">
            <div class="table-responsive">
                <table class="table table-hover" id="value-table">
                    <thead class="table-light">
                        <tr>
                            <th>Consumed</th>
                            <th>Opening Balance</th>
                            <th>Qty Received</th>
                            <th>Qty Balance</th>
                            <th>Consumed</th>
                            <th>Total Qty Produced</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(count($consumedProducts))
                            @foreach($consumedProducts as $index => $consumed)
                                <tr>
                                    <td>
                                        <input type="hidden" name="product_id[]" value="{{ $consumed->id }}">
                                        {{ $consumed->name }}
                                    </td>
                                    <td>
                                        <input type="text" class="form-control openingBalance" name="openingBalance[]" value="{{ old('openingBalance.' . $index, $consumed->openingBalance ?? 0) }}" readonly>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control QtyReceived" name="QtyReceived[]" oninput="calculateConsumedQuantity(this)" value="{{ old('QtyReceived.' . $index, $consumed->QtyReceived ?? '') }}">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control QtyBalance" name="QtyBalance[]" oninput="calculateConsumedQuantity(this)" value="{{ old('QtyBalance.' . $index, $consumed->QtyBalance ?? '') }}">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control consumed_quantity" name="consumed_quantity[]" value="{{ old('consumed_quantity.' . $index, $consumed->consumed_quantity ?? '') }}" required readonly>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" value="{{ $sumQtyProduced }}" id="totalproducedqty" name="totalproducedqty" readonly>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- By Product Section -->
            <div class="table-responsive mt-3">
                <table class="table table-hover" id="value-table">
                    <thead class="table-light">
                        <tr>
                            <th>By Product</th>
                            <th>Produced Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(count($producedProducts))
                            @foreach($producedProducts as $index => $produced)
                                <tr>
                                    <td>
                                        <input type="hidden" name="produced_product_id[]" value="{{ $produced->id }}">
                                        {{ $produced->name }}
                                    </td>
                                    <td>
                                        <input type="text" class="form-control produced" name="produced[]" placeholder="Consumed Quantity" value="{{ $produced->produced }}">
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Side: Work Center Data -->
        <div class="col-md-3">
            <div class="table-responsive">
                <table class="table table-hover" id="value-table">
                    <thead class="table-light">
                        <tr>
                            <th>Work Center</th>
                            <th>No. of Labors</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($workCenter)
                            @foreach ($workCenter as $index => $workCente)
                                <tr>
                                    <td>
                                        {{ $workCente->name }}
                                        <input type="hidden" class="form-control workCenter_id" name="workCenter_id[]" value="{{ $workCente->id }}">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control no_of_labors" name="no_of_labors[]" value="{{ old('no_of_labors.' . $index) }}" required>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Working Hours Section -->
            <div class="table-responsive mt-3">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Regular</th>
                            <th>OT</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <input type="text" class="form-control regular_hours" name="regular_hours" id="regular_hours" value="{{ old('regular_hours') }}" required>
                            </td>
                            <td>
                                <input type="text" class="form-control ot_hours" name="ot_hours" id="ot_hours" value="{{ old('ot_hours') }}" required>
                            </td>
                            <td>
                                <input type="text" class="form-control total_hours" name="total_hours" id="total_hours" value="{{ old('total_hours') }}" required readonly>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary mt-3">Calculate</button>
</form>
<hr>
<form class="form-sample" action="{{ url('update-shift-end') }}" method="post">
                      {{csrf_field()}}
                      <div class="container">
                <table class="table table-hover" id="value-table">
        <thead>
            <tr>
                <th style="text-align: left !important;">Production No</th>
                <th style="text-align: left;">Product</th>
                <th style="text-align: left;">Qty Produced</th>
                <th style="text-align: left;">Consumed</th>
                <th style="text-align: left;">By Product</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($production as $productio)
                <tr >
                    <td>{{ $productio->invoice_no}}</td>
                    <td><input type="hidden" name="production_id[]" value="{{ $productio->id}}"> {{$productio->productName}} </td>
                    <td><input type="text" class="form-control production_qty" data-production="{{ $productio->quantity }}"  name="production_qty[]" value="{{ $productio->quantity}}" placeholder="Production Quantity" readonly></td>
                    <td></td>
                    <td></td>
                </tr>
                @foreach ($productio->combonetDetail as $combonet)
                    <tr >
                    <td></td>
                    <td><input type="hidden" name="combonet_id[]" value="{{ $combonet->id}}">
                    <input type="hidden" value="{{$combonet->productId}}">
                           {{$combonet->producName}}
                       </td>
                    <td></td>
                    <td> <input type="text" 
                               class="form-control consumed_qty" 
                               name="combonet_qty[]" value="{{$combonet->calculated_value}}"
                               placeholder="Calculated Consumed Qty" 
                               readonly></td></td>
                    <td></td>
                    
                    </tr>
                    @endforeach
                    @foreach ($productio->byproductdetail as $byproduct)
                    <tr >
                    <td></td>
                    <td>
                    <input type="hidden" name="byproduct_id[]" value="{{ $byproduct->id}}">
                    <input type="hidden" value="{{$combonet->productId}}">
                           {{$byproduct->producName}}
                       </td>
                    <td></td>
                    <td></td>
                    <td><input type="text" class="form-control consumed_qty" name="byproduct_qty[]" value="{{$byproduct->calculatedpro_value}}" placeholder="Calculated Produced Qty" readonly></td></td>
                    
                    </tr>
                    @endforeach
              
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
function calculateConsumedQuantity(element) {
    let row = element.closest('tr'); // Get the closest row
    let openingBalance = parseFloat(row.querySelector('.openingBalance').value) || 0;
    let QtyReceived = parseFloat(row.querySelector('.QtyReceived').value) || 0;
    let QtyBalance = parseFloat(row.querySelector('.QtyBalance').value) || 0;

    let consumedQuantity = (openingBalance + QtyReceived) - QtyBalance;

    row.querySelector('.consumed_quantity').value = consumedQuantity.toFixed(2);
}
document.addEventListener("DOMContentLoaded", function () {
    // Select the forms using action URLs directly
    const filterForm = document.querySelector('form[action="/get-filter"][method="Post"]');
    const shiftEndForm = document.querySelector('form[action="/update-shift-end"][method="Post"]');

    if (!filterForm || !shiftEndForm) {
        console.error("Forms not found!"); 
        return;
    }

    // Get the submit button of the second form
    const submitButton = shiftEndForm.querySelector(".submit");

    submitButton.addEventListener("click", function (event) {
        event.preventDefault(); // Prevent default form submission

        // Collect data from the first form
        const formData = new FormData(filterForm);

        // Append data to the second form
        for (let [key, value] of formData.entries()) {
            let inputField = shiftEndForm.querySelector(`input[name="${key}"]`);
            if (!inputField) {
                inputField = document.createElement("input");
                inputField.type = "hidden";
                inputField.name = key;
                shiftEndForm.appendChild(inputField);
            }
            inputField.value = value;
        }

        // Ensure the second form is submitted as POST
        shiftEndForm.submit();
    });
});


</script>
<script>
    $(document).ready(function () {
        function calculateTotalHours() {
            let regularHours = parseFloat($('.regular_hours').val()) || 0;
            let otHours = parseFloat($('.ot_hours').val()) || 0;
            let totalHours = regularHours + otHours;
            $('.total_hours').val(totalHours);
        }

        // Trigger calculation on input change
        $('.regular_hours, .ot_hours').on('input', function () {
            calculateTotalHours();
        });
    });
</script>
@endsection