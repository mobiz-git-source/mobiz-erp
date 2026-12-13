@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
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
    #componentTable th, #componentTable td {
        vertical-align: middle;
    }

    .sl-no {
        font-weight: bold;
    }

    .remove-row {
        font-size: 18px;
        padding: 2px 6px;
    }
</style>
<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error']])
        <div class="col-12 grid-margin createtable">
            <div class="card">
                <div class="card-body">
                    <!-- Header Section -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="wk-head"><h4 class="card-title">Add Stock Take</h4><div class="wk-back">@include('partials.back-link', ['url' => url('wms-stock-take')])</div></div>
                        </div>
                        <div class="col-md-6 text-end">
                            
                        </div>
                    </div>
                   @if ($errors->any())
    <div class="alert alert-danger">
        <strong>Validation Error:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

                    <!-- Form Start -->
                <form class="form-sample" action="{{ route('wms.stocktake.detail.store') }}" method="post" id="formId">
                        {{ csrf_field() }}
                            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

  <!-- Export to Excel Button -->
    <a href="{{ route('stocktake.detail.export', ['id' => $id]) }}" class="btn btn-success ms-2">
        Export to Excel <i class="fas fa-file-excel"></i>
    </a>
                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
    <input type="hidden" name="stock_take_id" value="{{ $id }}">
    <input type="hidden" name="action_type" id="action_type" value="">

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                              <table class="table table-striped mt-3" id="componentTable" width="100%">
    <thead>
        <tr>
            <th style="width: 5%">SL No</th> <!-- Short -->
            <th style="width: 20%">Bin Code</th>
            <th style="width: 40%">Product</th> <!-- Large -->
            <th style="width: 20%">Unit</th> <!-- Medium -->
              <th style="width: 20%">Batch</th> <!-- Medium -->
               <th style="width: 20%">Expiry</th> <!-- Medium -->
            <th style="width: 20%">Quantity</th> <!-- Medium -->
            <th style="width: 10%"></th> <!-- Actions -->
        </tr>
    </thead>
                                    <tbody id="stocks-container">
                                        @foreach($WMSStockTake->detail as $key => $detail)
                                        <tr>
                                               <td class="sl-no">{{ $key + 1 }}</td> <!-- Serial Number -->
                                               <td width="20%">
    <select name="stocks[{{ $key }}][bin_id]" class="form-control bin-select" required>
        <option value="">-- Select Bin --</option>
        @foreach($bins as $b)
            <option value="{{ $b->id }}" 
                {{ $detail->bin_id == $b->id ? 'selected' : '' }}>
                {{ $b->name }}
            </option>
        @endforeach
    </select>
</td>

                                            <td width="40%">
                                                <select name="stocks[{{ $key }}][product_id]" class="form-control product-select" required>
                                                   
                                                    @foreach($products as $product)
                                                        @if($detail->item_id==$product->id)
                                                        <option selected value="{{ $product->id }}">{{ $product->name }}</option>
                                                        @else
                                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </td>
        <td>                               
 @php
        $units = $productDetails[$detail->item_id] ?? [];

        // Ensure the selected unit is in the list
        $selectedUnit = ['id' => $detail->unit_id, 'name' => $detail->unit];
        if (!in_array($selectedUnit, $units)) {
            array_unshift($units, $selectedUnit); // Add selected unit at the beginning
        }
    @endphp

<select name="stocks[{{ $key }}][unit_id]" class="form-control unit-select" required>
    @foreach ($units as $unit)
        <option value="{{ $unit['id'] }}" {{ $unit['id'] == $detail->unit ? 'selected' : '' }}>
            {{ $unit['name'] }}
        </option>
    @endforeach
</select>
 </td>
                                               <td width="10%">
                                                <input type="text" class="form-control batch" name="stocks[{{ $key }}][batch]" value="{{$detail->batch}}" >
                                            </td>
                                             </td>
                                               <td width="10%">
                                                <input type="date" class="form-control expiry" name="stocks[{{ $key }}][expiry]" value="{{$detail->expiry}}" >
                                            </td>
                                            <td width="10%">
                                                <input type="text" class="form-control quantity" name="stocks[{{ $key }}][quantity]" value="{{$detail->quantity}}" required>
                                            </td>
                                           
                                          
                                           
                                              <td width="4%">
                                                <button type="button" class="btn btn-danger btn-small remove-row">&times;</button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button>
                            </div>
                        </div>

                        <!-- Summary Section -->
                      

                        <!-- Submit Button -->
                       <div class="text-end mt-4">
        <button type="submit" class="btn btn-primary" id="submitBtnPending" onclick="setActionType('pending')">
            Submit <i class="fas fa-save"></i>
        </button>
        <!-- <button type="submit" class="btn btn-success" id="submitBtnComplete" onclick="setActionType('complete')">
            Complete <i class="fas fa-check"></i>
        </button> -->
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
function updateSerialNumbersAndNames() {
    $('#stocks-container tr').each(function(index) {
        // Update SL No
        $(this).find('.sl-no').text(index + 1);

        // Update input/select name attributes with new index
        $(this).find('select[name^="stocks"], input[name^="stocks"]').each(function() {
            let name = $(this).attr('name');
            let newName = name.replace(/stocks\[\d+\]/, `stocks[${index}]`);
            $(this).attr('name', newName);
        });
    });
}


// Call this after adding a new row
    // Function to add a new row
    function addNewRow() {
         let rowCount = $('#stocks-container tr').length;

        const newRow = `
            <tr>
             <td class="sl-no">${rowCount + 1}</td>
              <td width="20%">
        <select name="stocks[${rowIdx}][bin_id]" class="form-control bin-select" required>
            <option value="">-- Select Bin --</option>
            @foreach($bins as $b)
                <option value="{{ $b->id }}">{{ $b->name }}</option>
            @endforeach
        </select>
    </td>
                <td width="40%">
                    <select name="stocks[${rowIdx}][product_id]" class="form-control product-select" required>
                        <option value="">-- Select Product --</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td width="15%">
                    <select name="stocks[${rowIdx}][unit_id]" class="form-control unit-select" required>
                        <option value="">Unit</option>
                    </select>
                </td>
                 <td width="10%"> 
                    <input type="text" class="form-control batch" name="stocks[${rowIdx}][batch]"  >
                </td>

                  <td width="10%"> 
                    <input type="date" class="form-control expiry" name="stocks[${rowIdx}][expiry]"  >
                </td>
                <td width="10%"> 
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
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
// Restrict duplicate products
$('#stocks-container').on('change', '.product-select, .batch', function () {
    const currentRow = $(this).closest('tr');
    const selectedProduct = currentRow.find('.product-select').val();
    const selectedBatch = currentRow.find('.batch').val()?.trim();

    let isDuplicate = false;

    $('#stocks-container tr').not(currentRow).each(function () {
        const rowProduct = $(this).find('.product-select').val();
        const rowBatch = $(this).find('.batch').val()?.trim();

        if (rowProduct === selectedProduct && rowBatch === selectedBatch && selectedProduct !== '' && selectedBatch !== '') {
            isDuplicate = true;
            return false; // break loop
        }
    });

    if (isDuplicate) {
        alert('This product with the same batch already exists.');
        currentRow.find('.product-select').val('').trigger('change');
        currentRow.find('.batch').val('');
    }
});

    // Remove row
// Remove row and update SL No and names
$(document).on('click', '.remove-row', function () {
    $(this).closest('tr').remove();
    updateSerialNumbersAndNames();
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
                            row.find('.unit-select').append(`<option value="${unit.id}">${unit.name}</option>`);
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

    // Event for recalculating total amounts and tax



    // Calculate overall totals
  





    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
});

</script>

<script>
function setActionType(type) {
    document.getElementById('action_type').value = type;
}
</script>

@endsection