@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
/* Remove the borders from input fields */
/* input.form-control {
    border: none !important;
    box-shadow: none !important;
} */

/* Adjust spacing between table rows */
#componentTable tbody tr {
    line-height: 1.2em;
    margin-bottom: 0.3em;
}

</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>New Production Order</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('list-production-order')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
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
                    <form  class="form-sample" action="{{url('production-order-store')}}" method="post" id="formId">
                        {{csrf_field()}}
                        <input type="hidden" name="idempotency_token" value="{{ $idempotency_token }}">
                        <div class="row">
                         <div class="col-md-5">
                                <div class="form-group row">
                                 
                                    <div class="col-sm-12">
                                    <label class=" required">Product:</label>
                                        <select class="form-control select2" name="product_id" id="product_id" style="border: none;">
                                            <option value="0">Select Product</option>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                             <div class="col-md-3">
                                <div class="form-group row">
                                  
                                    <div class="col-sm-12">
                                    <label class="required">Location:</label>
                                    <select class="form-control" id="production_store" name="production_store" required>
                                <option value="">Select Store</option>
                                 @foreach($warehouse as $warehous)
                                    <option value="{{ $warehous->id }}">{{ $warehous->name }}</option>
                                 @endforeach
                                    </select>
                                    </div>
                                </div>
                            </div>
                             <div class="col-md-4">
                                <div class="form-group row">
                                  
                                    <div class="col-sm-12">
                                    <label class="required">Unit:</label>
                                        <select class="form-control" name="unit" id="unit" style="border: none;">

                                        </select>
                                    </div>
                                </div>
                            </div>
                         
                           

                        
                        </div>

                    <div class="row">
                     <div class="col-md-3">
                                <div class="form-group row">
                                   
                                    <div class="col-sm-12">
                                    <label class="required">Qty:</label>
                                        <input type="text" class="form-control" placeholder="Quantity" name="quantity" required value="{{old('quantity')}}"  id="mainQuantity"/>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group row">
                                  
                                    <div class="col-sm-12">
                                    <label class="required">Bom No:</label>
                                        <select class="form-control" name="bom_no" id="bom_no">
                                          
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group row">
                                  
                                    <div class="col-sm-12">
                                    <label class="required">Order No:</label>
                                        <input type="text" class="form-control" name="pro_no" value="{{ $invoice_no }}" readonly style="background:#f4f4f4; color:#999; font-style:italic;" />
                                    </div>
                                </div>
                            </div>
                    </div>

                        <div class="row">
                        
                     
                        </div>

                        <!-- Tabs for Components and By-products -->
                        <div class="row">
                            <div class="col-md-12">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" id="components-tab" data-toggle="tab" href="#components" role="tab" aria-controls="components" aria-selected="true">Components</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" id="by-products-tab" data-toggle="tab" href="#by-products" role="tab" aria-controls="by-products" aria-selected="false">By-products</a>
                                    </li>

                                    <!-- <li class="nav-item">
                                        <a class="nav-link" id="by-products-tab" data-toggle="tab" href="#labour-cost" role="tab" aria-controls="labour-cost" aria-selected="false">Labour Cost</a>
                                    </li> -->
                                </ul>
                                <div class="tab-content">
                                    <!-- Components Tab -->
                                    <div class="tab-pane fade show active" id="components" role="tabpanel" aria-labelledby="components-tab">
                                        <table class="table table-striped mt-3" id="componentTable" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>Component</th>
                                                    <th>Unit</th>
                                                    <th>Qty</th>
                                                
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td width="50%">
                                                        <select class="form-control select2" name="bom_product_id[]" >
                                                           
                                                        </select>
                                                    </td>
                                                    <td width="20%">
                                                        <select class="form-control" name="bom_unit[]" >
                                                            <option value="">Select Unit</option>
                                                        </select>
                                                    </td>
                                                    
                                                    <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="1" style="border:none;">
                                                        <input type="hidden" class="form-control bom_quantity" name="bom_quantity[]" value="1" readonly >
                                                   
                                                    <td width="15%">
                                                        <input type="text" class="form-control" name="bom_actual_quantity[]" value="1" style="border:none;" readonly>
                                                    </td>
                                                  
                                                </tr>
                                            </tbody>
                                        </table>
                                        <!-- <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button> -->
                                    </div>

                                    <!-- By-products Tab -->
                                    <div class="tab-pane fade" id="by-products" role="tabpanel" aria-labelledby="by-products-tab">
                                        <table class="table table-striped mt-3" id="byProductsTable" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>By-products</th>
                                                    <th>Unit</th>
                                                    <!-- <th>To Consume</th> -->
                                                    <th>Qty</th>
                                                  
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td width="50%">
                                                        <select class="form-control select2" name="by_product_id[]">
                                                          
                                                        </select>
                                                    </td>
                                                    <td width="20%">
                                                        <select class="form-control" name="by_unit[]">
                                                            <option value="">Select Unit</option>
                                                        </select>
                                                    </td>
                                               
                                                    <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="1" style="border:none;">
                                                        <input type="hidden" class="form-control by_quantity" name="by_quantity[]" value="1" readonly>
                                                 
                                                    <td width="15%">
                                                        <input type="text" class="form-control" name="by_actual_quantity[]" value="1" style="border:none;" readonly>
                                                    </td>
                                                   
                                                </tr>
                                            </tbody>
                                        </table>
                                        <!-- <button type="button" class="btn btn-primary" id="addByProductRowBtn">Add New Row</button> -->
                                    </div>

<!-- Labour Cost -->
                                    <div class="tab-pane fade " id="labour-cost" role="tabpanel" aria-labelledby="labour-cost-tab">
                                        <table class="table table-striped mt-3" id="labour-costTable" >
                                            <thead>
                                                <tr>
                                                <th>Shift</th>
                                                    <th>No of Labours</th>
                                                    <th>Shift Hours</th>
                                                    <th>Labour Hour Cost</th>
                                                    <th>Labour Cost</th>
                                                   
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                <td>
                                                        <select class="form-control" name="shift_id" id="shift_id">
                                                            <option value="0">Select shift</option>
                                                            @foreach($shift as $shft)
                                                                <option value="{{ $shft->id }}">{{ $shft->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                <td>
                                                        <input type="text" class="form-control" name="no_of_labourse" id="no_of_labourse">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="shift_hours" id="shift_hours" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="labor_hour_cost" id="labor_hour_cost" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="labor_cost" id="labor_cost" readonly>
                                                    </td>
                                                  
                                                </tr>
                                            </tbody>
                                        </table>
                                       
                                    </div>


                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="submitbutton">
                            <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Submit <i class="fas fa-save"></i></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>

<script>
document.getElementById('formId').addEventListener('submit', function () {
    let submitButton = document.getElementById('submitBtn');
    submitButton.disabled = true;
    submitButton.innerHTML = 'Submitting...';
});

$(document).ready(function() {
    function initializeSelect2() {
        $('.select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%' 
        });
    }
    initializeSelect2();

    // Load units when product is selected
    $('#product_id').change(function() {
        var productId = $(this).val();
        
        if(productId != 0) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId) + '?packing=1',   // (2026-12-14) packing units only
                type: 'GET',
                success: function(data) {
                    $('#unit').empty();
                    $('#unit').append('<option value="">Select Unit</option>');
                    
                    if (data.units && data.units.length > 0) {
                        $.each(data.units, function(index, unit) {
                            $('#unit').append('<option value="' + unit.id + '">' + unit.name + '</option>');
                        });
                        if (data.units.length === 1) $('#unit').val(String(data.units[0].id)).trigger('change');
                    } else {
                        $('#unit').empty().append('<option value="">No packing unit - tick "Packing unit" on one of its units</option>');
                    }
                },
                error: function(xhr) {
                    console.error('Error loading units:', xhr);
                    $('#unit').empty().append('<option value="">Error loading units</option>');
                }
            });
        } else {
            $('#unit').empty().append('<option value="">Select Unit</option>');
        }
    });

    // Load BOMs when product, unit, and store are all selected
    $('#product_id, #unit, #production_store').change(function() {
        var productId = $('#product_id').val();
        var unitId = $('#unit').val();
        var storeId = $('#production_store').val();
        
        if(productId != 0 && unitId != '' && storeId != '') {
            $.ajax({
                url: '{{ route("get-bom") }}',
                type: 'GET',
                data: {
                    product_id: productId,
                    unit_id: unitId,
                    store_id: storeId
                },
                success: function(data) {
                    $('#bom_no').empty();
                    $('#bom_no').append('<option value="">Select BOM</option>');
                    
                    if (data.boms && data.boms.length > 0) {
                        $.each(data.boms, function(index, bom) {
                            $('#bom_no').append('<option value="' + bom.id + '">' + bom.invoice_no + '</option>');
                        });
                        // Auto select first BOM
                        $('#bom_no').val(data.boms[0].id).trigger('change');
                    } else {
                        $('#bom_no').empty().append('<option value="">No BOM Found</option>');
                        $('#componentTable tbody').empty();
                        $('#byProductsTable tbody').empty();
                    }
                },
                error: function(xhr) {
                    console.error('Error loading BOMs:', xhr);
                    $('#bom_no').empty().append('<option value="">Error loading BOMs</option>');
                }
            });
        } else {
            $('#bom_no').empty().append('<option value="">Select BOM</option>');
        }
    });

    // Load product details when BOM is selected
    $('#bom_no').change(function() {
        var bomId = $(this).val();
        var productId = $('#product_id').val();
        var mainQuantity = parseFloat($('#mainQuantity').val()) || 1;
        
        if (bomId && productId != 0) {
            $.ajax({
                url: '{{ route("get-product-details", ":productId") }}'.replace(':productId', productId),
                method: 'GET',
                data: { bom_id: bomId },
                success: function(response) {
                    $('#componentTable tbody').empty();
                    $('#byProductsTable tbody').empty();

                    // Populate components with base quantity
                    if (response.components && response.components.length > 0) {
                        response.components.forEach(function(component) {
                            // Calculate actual quantity based on main quantity
                            let baseQuantity = parseFloat(component.base_quandity) || 0;   // per 1 unit made (BOM line ÷ BOM header quantity)
                            let actualQuantity = mainQuantity * baseQuantity;
                            
                            $('#componentTable tbody').append(`
                                <tr>
                                    <td width="50%">
                                        <select class="form-control select2" name="bom_product_id[]">
                                            <option value="${component.bom_product_id}">${component.product_name}</option>
                                        </select>
                                    </td>
                                    <td width="20%">
                                        <select class="form-control" name="bom_unit[]">
                                            <option value="${component.bom_unit}">${component.unit_name}</option>
                                        </select>
                                    </td>
                                    <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="${baseQuantity}">
                                    <input type="hidden" class="form-control bom_quantity" name="bom_quantity[]" value="${component.bom_quantity}">
                                    <td width="15%">
                                        <input type="text" class="form-control bom_actual_quantity" name="bom_actual_quantity[]" value="${actualQuantity.toFixed(3)}" readonly>
                                    </td>
                                </tr>
                            `);
                        });
                    }

                    // Populate by-products with base quantity
                    if (response.byProducts && response.byProducts.length > 0) {
                        response.byProducts.forEach(function(byProduct) {
                            // Calculate actual quantity based on main quantity
                            let baseQuantity = parseFloat(byProduct.base_quandity) || 0;
                            let actualQuantity = mainQuantity * baseQuantity;
                            
                            $('#byProductsTable tbody').append(`
                                <tr>
                                    <td width="50%">
                                        <select class="form-control select2" name="by_product_id[]">
                                            <option value="${byProduct.by_product_id}">${byProduct.product_name}</option>
                                        </select>
                                    </td>
                                    <td width="20%">
                                        <select class="form-control" name="by_unit[]">
                                            <option value="${byProduct.by_unit}">${byProduct.unit_name}</option>
                                        </select>
                                    </td>
                                    <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="${baseQuantity}">
                                    <input type="hidden" class="form-control by_quantity" name="by_quantity[]" value="${byProduct.by_quantity}">
                                    <td width="15%">
                                        <input type="text" class="form-control by_actual_quantity" name="by_actual_quantity[]" value="${actualQuantity.toFixed(3)}" readonly>
                                    </td>
                                </tr>
                            `);
                        });
                    }
                    
                    initializeSelect2();
                },
                error: function(xhr) {
                    console.error('Error loading product details:', xhr);
                }
            });
        }
    });

    // Main Quantity change handler - updates all component and by-product quantities
    $('#mainQuantity').on('input', function() {
        let mainQuantity = parseFloat($(this).val()) || 1;
        
        // Update component quantities
        $('#componentTable tbody tr').each(function() {
            let baseQuantity = parseFloat($(this).find('.bom_base_quantity').val()) || 0;
            let actualQuantity = mainQuantity * baseQuantity;
            $(this).find('.bom_actual_quantity').val(actualQuantity.toFixed(3));
        });
        
        // Update by-product quantities
        $('#byProductsTable tbody tr').each(function() {
            let baseQuantity = parseFloat($(this).find('.by_base_quantity').val()) || 0;
            let actualQuantity = mainQuantity * baseQuantity;
            $(this).find('.by_actual_quantity').val(actualQuantity.toFixed(3));
        });
    });

    // Shift details
    $('#shift_id').change(function() {
        var shiftId = $(this).val();
        if (shiftId != 0) {
            $.ajax({
                url: '{{ route("get-shift-details") }}',
                type: 'GET',
                data: { shift_id: shiftId },
                success: function(response) {
                    $('#shift_hours').val(response.shift_hours);
                    $('#labor_hour_cost').val(response.labor_hour_cost);
                    calculateLaborCost();
                }
            });
        } else {
            $('#shift_hours').val('');
            $('#labor_hour_cost').val('');
            $('#labor_cost').val('');
        }
    });

    $('#no_of_labourse').on('input', function() {
        calculateLaborCost();
    });

    function calculateLaborCost() {
        var shiftHours = parseFloat($('#shift_hours').val()) || 0;
        var laborHourCost = parseFloat($('#labor_hour_cost').val()) || 0;
        var noOfLabors = parseFloat($('#no_of_labourse').val()) || 0;
        var laborCost = shiftHours * laborHourCost * noOfLabors;
        $('#labor_cost').val(laborCost.toFixed(2));
    }
});

// Component product change - load units
$(document).ready(function() {
    $('#componentTable').on('change', 'select[name="bom_product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        row.find('select[name="bom_unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="bom_unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Add new row functionality for components
    $('#addComponentRowBtn').on('click', function() {
        let newRow = `
            <tr>
                <td>
                    <select class="form-control select2" name="bom_product_id[]">
                        <option value="0">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control" name="bom_unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="1">
                <input type="hidden" class="form-control bom_quantity" name="bom_quantity[]" value="1">
                <td>
                    <input type="text" class="form-control bom_actual_quantity" name="bom_actual_quantity[]" value="1" readonly>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        $(`#componentTable tbody tr:last-child .select2`).select2({
            placeholder: '-- Select Product --',
            allowClear: true
        });
    });
});

// By-product product change - load units
$(document).ready(function() {
    $('#byProductsTable').on('change', 'select[name="by_product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        row.find('select[name="by_unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="by_unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });

    // Add new row functionality for by-products
    $('#addByProductRowBtn').on('click', function() {
        let newRow = `
            <tr>
                <td>
                    <select class="form-control select2" name="by_product_id[]">
                        <option value="0">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control" name="by_unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="1">
                <input type="hidden" class="form-control by_quantity" name="by_quantity[]" value="1">
                <td>
                    <input type="text" class="form-control by_actual_quantity" name="by_actual_quantity[]" value="1" readonly>
                </td>
            </tr>
        `;
        $('#byProductsTable tbody').append(newRow);
        $(`#byProductsTable tbody tr:last-child .select2`).select2({
            placeholder: '-- Select Product --',
            allowClear: true
        });
    });
});
</script>
@endsection