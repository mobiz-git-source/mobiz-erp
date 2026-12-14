@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
/* Adjust spacing between table rows */
#componentTable tbody tr {
    line-height: 1.2em;
    margin-bottom: 0.3em;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Update Production Order</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('list-production-order')])</div></div>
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
                    
                    <form class="form-sample" action="{{ route('production-order.update') }}" method="post" id="formId">
                        {{csrf_field()}}
                        <input type="hidden" name="id" value="{{$production->id}}"> 
                        
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group row">
                                    <div class="col-sm-12">
                                        <label class="required">Product:</label>
                                        <select class="form-control select2" name="product_id" id="product_id" style="border: none;">
                                            <option value="0">Select Product</option>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}" {{ $product->id == $production->product_id ? 'selected' : '' }}>
                                                    {{ $product->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group row">
                                    <div class="col-sm-12">
                                        <label class="required">Location:</label>
                                        <select class="form-control" id="production_store" name="production_store" required>
                                            <option value="">Select Store</option>
                                            @foreach($warehouse as $warehous)
                                                <option value="{{ $warehous->id }}" {{ $warehous->id == $production->production_store ? 'selected' : '' }}>
                                                    {{ $warehous->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="form-group row">
                                    <div class="col-sm-12">
                                        <label class="required">Unit:</label>
                                        <select class="form-control" name="unit" id="unit" style="border: none;">
                                            <option value="">Select Unit</option>
                                            <!-- Units will be loaded dynamically based on product selection -->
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
                                        <input type="text" class="form-control" placeholder="Quantity" name="quantity" required value="{{ $production->quantity }}" id="mainQuantity"/>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="form-group row">
                                    <div class="col-sm-12">
                                        <label class="required">Bom No:</label>
                                        <select class="form-control" name="bom_no" id="bom_no">
                                            <option value="">Select BOM</option>
                                            <!-- BOMs will be loaded dynamically based on product, unit, and store -->
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group row">
                                    <div class="col-sm-12">
                                        <label class="required">Order No:</label>
                                        <input type="text" class="form-control" name="pro_no" required value="{{ $production->invoice_no }}" readonly />
                                    </div>
                                </div>
                            </div>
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
                                    <li class="nav-item">
                                        <a class="nav-link" id="labour-cost-tab" data-toggle="tab" href="#labour-cost" role="tab" aria-controls="labour-cost" aria-selected="false">Labour Cost</a>
                                    </li>
                                </ul>
                                
                                <div class="tab-content">
                                    <!-- Components Tab -->
                                    <div class="tab-pane fade show active" id="components" role="tabpanel" aria-labelledby="components-tab">
                                        <table class="table table-striped mt-3" id="componentTable" width="100%">
                                            <thead>
                                                <tr>
                                                    <th width="50%">Component</th>
                                                    <th width="20%">Unit</th>
                                                    <th width="30%">Qty</th>
                                                </tr>
                                            </thead>
                                            <tbody id="componentTableBody">
                                                @forelse($production->detail as $detail)
                                                <tr>
                                                    <td width="50%">
                                                        <select class="form-control select2" name="bom_product_id[]">
                                                            <option value="{{ $detail->bom_product_id }}" selected>
                                                                {{ $detail->product_name ?? 'Product' }}
                                                            </option>
                                                        </select>
                                                    </td>
                                                    <td width="20%">
                                                        <select class="form-control" name="bom_unit[]">
                                                            <option value="{{ $detail->bom_unit }}" selected>
                                                                {{ $detail->unit_name ?? 'Unit' }}
                                                            </option>
                                                        </select>
                                                    </td>
                                                    <td width="30%">
                                                        <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="{{ (float) $production->quantity > 0 ? round((float) $detail->bom_actual_quantity / (float) $production->quantity, 8) : 0 }}">
                                                        <input type="hidden" class="form-control bom_quantity" name="bom_quantity[]" value="{{ $detail->bom_quantity }}">
                                                        <input type="text" class="form-control bom_actual_quantity" name="bom_actual_quantity[]" value="{{ $detail->bom_actual_quantity }}" readonly>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted">No components found</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- By-products Tab -->
                                    <div class="tab-pane fade" id="by-products" role="tabpanel" aria-labelledby="by-products-tab">
                                        <table class="table table-striped mt-3" id="byProductsTable" width="100%">
                                            <thead>
                                                <tr>
                                                    <th width="50%">By-products</th>
                                                    <th width="20%">Unit</th>
                                                    <th width="30%">Qty</th>
                                                </tr>
                                            </thead>
                                            <tbody id="byProductsTableBody">
                                                @forelse($production->bydetail as $byDetail)
                                                <tr>
                                                    <td width="50%">
                                                        <select class="form-control select2" name="by_product_id[]">
                                                            <option value="{{ $byDetail->by_product_id }}" selected>
                                                                {{ $byDetail->product_name ?? 'Product' }}
                                                            </option>
                                                        </select>
                                                    </td>
                                                    <td width="20%">
                                                        <select class="form-control" name="by_unit[]">
                                                            <option value="{{ $byDetail->by_unit }}" selected>
                                                                {{ $byDetail->unit_name ?? 'Unit' }}
                                                            </option>
                                                        </select>
                                                    </td>
                                                    <td width="30%">
                                                        <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="{{ (float) $production->quantity > 0 ? round((float) $byDetail->by_actual_quantity / (float) $production->quantity, 8) : 0 }}">
                                                        <input type="hidden" class="form-control by_quantity" name="by_quantity[]" value="{{ $byDetail->by_quantity }}">
                                                        <input type="text" class="form-control by_actual_quantity" name="by_actual_quantity[]" value="{{ $byDetail->by_actual_quantity }}" readonly>
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="3" class="text-center text-muted">No by-products found</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Labour Cost Tab -->
                                    <div class="tab-pane fade" id="labour-cost" role="tabpanel" aria-labelledby="labour-cost-tab">
                                        <table class="table table-striped mt-3" id="labour-costTable">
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
                                                            @foreach($shift as $sh)
                                                                <option value="{{ $sh->id }}" {{ $sh->id == $production->shift_id ? 'selected' : '' }}>
                                                                    {{ $sh->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="no_of_labourse" id="no_of_labourse" value="{{ $production->no_of_labourse }}">
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="shift_hours" id="shift_hours" value="{{ $production->shift_hours }}" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="labor_hour_cost" id="labor_hour_cost" value="{{ $production->labor_hour_cost }}" readonly>
                                                    </td>
                                                    <td>
                                                        <input type="text" class="form-control" name="labor_cost" id="labor_cost" value="{{ $production->labor_cost }}" readonly>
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
                            <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn">Update <i class="fas fa-save"></i></button>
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
    submitButton.disabled = true;
    submitButton.innerHTML = 'Updating...';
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

    // Store initial quantity for recalculation
    var initialQuantity = parseFloat($('#mainQuantity').val()) || 1;

    // Function to load units
    function loadUnits(productId, selectedUnitId) {
        if(productId != 0) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId) + '?packing=1',   // (2026-12-14) packing units only
                type: 'GET',
                success: function(data) {
                    $('#unit').empty();
                    $('#unit').append('<option value="">Select Unit</option>');
                    
                    var found = false;
                    if (data.units && data.units.length > 0) {
                        $.each(data.units, function(index, unit) {
                            var selected = (unit.id == selectedUnitId) ? 'selected' : '';
                            if (selected) found = true;
                            $('#unit').append('<option value="' + unit.id + '" ' + selected + '>' + unit.name + '</option>');
                        });
                    }
                    // (2026-12-14) the order's own unit stays choosable even when it is not a packing unit
                    if (!found && selectedUnitId && {{ (int) ($production->unit ?? 0) }} == selectedUnitId) {
                        $('#unit').append($('<option>', { value: selectedUnitId, selected: true, text: @json(optional(\App\Models\Unit::find($production->unit ?? 0))->name ?? 'Current unit') + ' (current)' }));
                    }
                    
                    // Load BOMs after units are loaded
                    loadBOMs();
                },
                error: function(xhr) {
                    console.error('Error loading units:', xhr);
                }
            });
        }
    }

    // Function to load BOMs
    function loadBOMs() {
        var productId = $('#product_id').val();
        var unitId = $('#unit').val();
        var storeId = $('#production_store').val();
        var selectedBomId = '{{ $production->bom_no }}';
        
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
                            var selected = (bom.id == selectedBomId) ? 'selected' : '';
                            $('#bom_no').append('<option value="' + bom.id + '" ' + selected + '>' + bom.invoice_no + '</option>');
                        });
                        
                        // If selected BOM exists, trigger change to load details
                        if (selectedBomId) {
                            $('#bom_no').val(selectedBomId).trigger('change');
                        } else if (data.boms.length === 1) {
                            // Auto select if only one BOM
                            $('#bom_no').val(data.boms[0].id).trigger('change');
                        }
                    } else {
                        $('#bom_no').empty().append('<option value="">No BOM Found</option>');
                    }
                },
                error: function(xhr) {
                    console.error('Error loading BOMs:', xhr);
                }
            });
        }
    }

    // Load initial data
    var initialProductId = $('#product_id').val();
    var initialUnitId = '{{ $production->unit }}';
    var initialStoreId = $('#production_store').val();
    
    if (initialProductId != 0) {
        loadUnits(initialProductId, initialUnitId);
    }

    // When product changes
    $('#product_id').change(function() {
        var productId = $(this).val();
        var storeId = $('#production_store').val();
        
        if (productId != 0) {
            loadUnits(productId, null);
        } else {
            $('#unit').empty().append('<option value="">Select Unit</option>');
            $('#bom_no').empty().append('<option value="">Select BOM</option>');
        }
    });

    // When unit or store changes
    $('#unit, #production_store').change(function() {
        loadBOMs();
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
                // Clear existing rows
                $('#componentTableBody').empty();
                $('#byProductsTableBody').empty();

                // Populate components with calculated quantities
                if (response.components && response.components.length > 0) {
                    response.components.forEach(function(component) {
                        // Use bom_quantity instead of bom_quandity
                        let baseQuantity = parseFloat(component.base_quandity) || 0;   // per 1 unit made (BOM line ÷ BOM header quantity)
                        let actualQuantity = mainQuantity * baseQuantity;
                        
                        $('#componentTableBody').append(`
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
                                <td width="30%">
                                    <input type="hidden" class="form-control bom_base_quantity" name="bom_base_quantity[]" value="${baseQuantity}">
                                    <input type="hidden" class="form-control bom_quantity" name="bom_quantity[]" value="${component.bom_quantity}">
                                    <input type="text" class="form-control bom_actual_quantity" name="bom_actual_quantity[]" value="${actualQuantity.toFixed(3)}" readonly>
                                </td>
                            </tr>
                        `);
                    });
                } else {
                    $('#componentTableBody').append(`
                        <tr>
                            <td colspan="3" class="text-center text-muted">No components found for this BOM</td>
                        </tr>
                    `);
                }

                // Populate by-products with calculated quantities
                if (response.byProducts && response.byProducts.length > 0) {
                    response.byProducts.forEach(function(byProduct) {
                        // Use by_quantity instead of by_quandity
                        let baseQuantity = parseFloat(byProduct.base_quandity) || 0;
                        let actualQuantity = mainQuantity * baseQuantity;
                        
                        $('#byProductsTableBody').append(`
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
                                <td width="30%">
                                    <input type="hidden" class="form-control by_base_quantity" name="by_base_quantity[]" value="${baseQuantity}">
                                    <input type="hidden" class="form-control by_quantity" name="by_quantity[]" value="${byProduct.by_quantity}">
                                    <input type="text" class="form-control by_actual_quantity" name="by_actual_quantity[]" value="${actualQuantity.toFixed(3)}" readonly>
                                </td>
                            </tr>
                        `);
                    });
                } else {
                    $('#byProductsTableBody').append(`
                        <tr>
                            <td colspan="3" class="text-center text-muted">No by-products found for this BOM</td>
                        </tr>
                    `);
                }
                
                // Reinitialize Select2 for new rows
                initializeSelect2();
            },
            error: function(xhr) {
                console.error('Error loading product details:', xhr);
            }
        });
    }
});
    // Main Quantity change handler - updates all quantities
    $('#mainQuantity').on('input', function() {
        let mainQuantity = parseFloat($(this).val()) || 1;
        
        // Update component quantities
        $('#componentTableBody tr').each(function() {
            let baseQuantity = parseFloat($(this).find('.bom_base_quantity').val()) || 0;
            let actualQuantity = mainQuantity * baseQuantity;
            $(this).find('.bom_actual_quantity').val(actualQuantity.toFixed(3));
        });
        
        // Update by-product quantities
        $('#byProductsTableBody tr').each(function() {
            let baseQuantity = parseFloat($(this).find('.by_base_quantity').val()) || 0;
            let actualQuantity = mainQuantity * baseQuantity;
            $(this).find('.by_actual_quantity').val(actualQuantity.toFixed(3));
        });
    });

    // Shift and labor cost calculations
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
</script>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
@endsection