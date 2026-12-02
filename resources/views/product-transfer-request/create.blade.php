@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  #componentTable {
    width: 100%;
    table-layout: fixed;
}

#componentTable th,
#componentTable td {
    vertical-align: middle;
}

#componentTable .select2-container {
    width: 100% !important;
}

#componentTable .product-select,
#componentTable .unit-select,
#componentTable .quantity {
    width: 100%;
}

#componentTable td {
    overflow: hidden;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Create Transfer Request</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('request-product-transfer/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form class="form-sample" action="{{ route('product-transfer-request.store') }}" method="POST" id="transferRequestForm">
                        @csrf
                      
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Request Date</label>
                                    <input type="date" class="form-control" name="request_date" value="{{ now()->toDateString() }}" required>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label required">From Location</label>
                                    <select class="form-control" name="from_warehouse_id" id="from_warehouse_id" required>
                                        <option value="">Select Warehouse</option>
                                        @foreach($fromWarehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="col-form-label required">To Location </label>
                                    <select class="form-control" name="to_warehouse_id" id="to_warehouse_id" required>
                                        <option value="">Select Warehouse</option>
                                        @foreach($toWarehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Workcenter</label>
                                    <select class="form-control" name="workcenter_id" id="workcenter_id" required>
                                        <option value="">Select Workcenter</option>
                                        @foreach($workcenters as $Workcenter)
                                            <option value="{{ $Workcenter->id }}">{{ $Workcenter->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Shift</label>
                                   
                                        <select class="form-control" name="shift_id" id="shift_id" required>
                                          <option value="">Select Shift</option>
                                       </select>
                                   
                                </div>
                            </div>

                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="col-form-label">Narration</label>
                                    <input type="text" class="form-control" name="narration">
                                </div>
                            </div>
                        </div>

   <div class="table-responsive" id="components">
    <table class="table table-bordered mt-3" id="componentTable" style="table-layout:fixed;width:100%;">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="40%">Product</th>
                <th width="15%">Unit</th>
                <th width="15%">Available Stock</th>
                <th width="15%">Requested Qty</th>
                <th width="10%">Action</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="serial">1</td>
                <td>
                    <select class="form-control select2 product-select" name="product_id[]">
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select class="form-control unit-select" name="unit[]">
                        <option value="">Select Unit</option>
                    </select>
                </td>
                <td>
                    <span class="stock-display">-</span>
                    <input type="hidden" class="available-stock" value="0">
                </td>
                <td>
                    <input type="text" class="form-control quantity" name="requested_quantity[]" style="border:none;">
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRowBtn btn-sm">Remove</button>
                </td>
            </tr>
        </tbody>
    </table>
    <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button>
</div>
                        <div class="row mt-3">
                            <div class="col-md-12 text-end">
                                <button type="submit" name="action" value="draft" class="btn btn-warning" id="draftBtn">Save as Draft</button>
                                <button type="submit" name="action" value="submit" class="btn btn-success" id="submitBtn">Submit Request</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stock Modal -->
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Batch</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="stockModalBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    function initializeSelect2() {
        $('.select2').select2({
            placeholder: 'Select a product',
            allowClear: true,
            width: '100%'
        });
    }
    initializeSelect2();

    // Validate different warehouse locations
    $('#to_warehouse_id').change(function() {
        if ($('#from_warehouse_id').val() === $(this).val()) {
            alert('From and To warehouses cannot be the same.');
            $(this).val('');
        }
    });
    
    var baseUrl = "{{ url('/') }}";

    // Load shifts based on To Warehouse
    $('#to_warehouse_id').on('change', function() {
        let warehouseId = $(this).val();

        $('#shift_id').html('<option value="">Loading...</option>');

        if (warehouseId) {
            $.ajax({
                url: baseUrl + '/get-shifts/' + warehouseId,
                type: 'GET',
                success: function(response) {
                    let options = '<option value="">Select Shift</option>';

                    if (response.shifts.length > 0) {
                        response.shifts.forEach(function(shift) {
                            options += `<option value="${shift.id}">${shift.name}</option>`;
                        });
                    } else {
                        options += '<option value="">No shifts found</option>';
                    }

                    $('#shift_id').html(options);
                },
                error: function() {
                    alert('Failed to load shifts');
                }
            });
        } else {
            $('#shift_id').html('<option value="">Select Shift</option>');
        }
    });
    
    // Fetch stock when product and unit are selected
    function fetchStock(productId, unitId, row, warehouseId) {
        if (!productId || !unitId || !warehouseId) {
            row.find('.stock-display').text('-');
            row.find('.available-stock').val('0');
            return;
        }
        
        row.find('.stock-display').text('Loading...');
        
        $.ajax({
            url: baseUrl + '/request-product-transfer/get-stock-batchwise',
            type: 'GET',
            data: {
                product_id: productId,
                unit: unitId,
                from_warehouse_id: warehouseId
            },
            success: function(response) {
                if (response.stock && response.stock.length > 0) {
                    // Calculate total available stock
                    let totalStock = 0;
                    response.stock.forEach(function(batch) {
                        totalStock += parseFloat(batch.qty);
                    });
                    row.find('.stock-display').html(`<span class="badge badge-info">${totalStock.toFixed(2)}</span>`);
                    row.find('.available-stock').val(totalStock);
                } else {
                    row.find('.stock-display').html('<span class="badge badge-warning">0</span>');
                    row.find('.available-stock').val('0');
                }
            },
            error: function() {
                row.find('.stock-display').html('<span class="badge badge-danger">Error</span>');
                row.find('.available-stock').val('0');
            }
        });
    }

    // Fetch units when product changes
    $('#componentTable').on('change', '.product-select', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        let fromWarehouseId = $('#from_warehouse_id').val();
        
        row.find('.unit-select').html('<option value="">Select Unit</option>');
        row.find('.stock-display').text('-');
        row.find('.available-stock').val('0');

        if (productId) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('.unit-select').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });
    
    // Fetch stock when unit changes
    $('#componentTable').on('change', '.unit-select', function() {
        let productId = $(this).closest('tr').find('.product-select').val();
        let unitId = $(this).val();
        let row = $(this).closest('tr');
        let fromWarehouseId = $('#from_warehouse_id').val();
        
        if (productId && unitId && fromWarehouseId) {
            fetchStock(productId, unitId, row, fromWarehouseId);
        }
    });
    
    // Re-fetch stock when from warehouse changes
    $('#from_warehouse_id').change(function() {
        let warehouseId = $(this).val();
        $('#componentTable tbody tr').each(function() {
            let row = $(this);
            let productId = row.find('.product-select').val();
            let unitId = row.find('.unit-select').val();
            if (productId && unitId && warehouseId) {
                fetchStock(productId, unitId, row, warehouseId);
            }
        });
    });

    // Update serial numbers
    function updateSerialNumbers() {
        $('#componentTable tbody tr').each(function(index) {
            $(this).find('.serial').text(index + 1);
        });
    }

    // Add new row
 $('#addComponentRowBtn').on('click', function() {

    let rowCount = $('#componentTable tbody tr').length + 1;

    let newRow = `
    <tr>
        <td class="serial">${rowCount}</td>

        <td>
            <select class="form-control product-select select2" name="product_id[]">
                <option value="">Select Product</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
        </td>

        <td>
            <select class="form-control unit-select" name="unit[]">
                <option value="">Select Unit</option>
            </select>
        </td>

        <td>
            <span class="stock-display">-</span>
            <input type="hidden" class="available-stock" value="0">
        </td>

        <td>
            <input type="number" class="form-control quantity" name="requested_quantity[]" min="0" step="0.01">
        </td>

        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm removeRowBtn">
                Remove
            </button>
        </td>
    </tr>
    `;

    $('#componentTable tbody').append(newRow);

    $('#componentTable tbody tr:last .select2').select2({
        placeholder: 'Select Product',
        allowClear: true,
        width: '100%'
    });

    updateSerialNumbers();
});

    // Remove row
    $('#componentTable').on('click', '.removeRowBtn', function() {
        $(this).closest('tr').remove();
        updateSerialNumbers();
    });
    
    // Validate quantity against available stock
    function validateForm() {
        let isValid = true;
        let errorMessage = '';

        // Check if at least one product row exists
        if ($('#componentTable tbody tr').length === 0) {
            errorMessage = 'Please add at least one product.';
            isValid = false;
        }

        // Validate each row
        $('#componentTable tbody tr').each(function(index) {
            const product = $(this).find('.product-select').val();
            const unit = $(this).find('.unit-select').val();
            const quantity = $(this).find('.quantity').val();
            const availableStock = parseFloat($(this).find('.available-stock').val());

            if (!product) {
                errorMessage = `Row ${index + 1}: Please select a product.`;
                isValid = false;
                return false;
            }
            if (!unit) {
                errorMessage = `Row ${index + 1}: Please select a unit.`;
                isValid = false;
                return false;
            }
            if (!quantity || quantity <= 0) {
                errorMessage = `Row ${index + 1}: Please enter a valid quantity greater than 0.`;
                isValid = false;
                return false;
            }
            
            // Check if requested quantity exceeds available stock
            // if (parseFloat(quantity) > availableStock) {
            //     errorMessage = `Row ${index + 1}: Requested quantity (${quantity}) exceeds available stock (${availableStock}).`;
            //     isValid = false;
            //     return false;
            // }
        });

        if (!isValid) {
            alert(errorMessage);
            return false;
        }
        return true;
    }

    // Handle Draft button click
    $('#draftBtn').on('click', function(e) {
        e.preventDefault();
        if (validateForm()) {
            $('<input>').attr({
                type: 'hidden',
                name: 'action',
                value: 'draft'
            }).appendTo('#transferRequestForm');
            $('#transferRequestForm').submit();
        }
    });

    // Handle Submit button click
    $('#submitBtn').on('click', function(e) {
        e.preventDefault();
        if (validateForm()) {
            if (confirm('Are you sure you want to submit this transfer request? Once submitted, you cannot edit it.')) {
                $('<input>').attr({
                    type: 'hidden',
                    name: 'action',
                    value: 'submit'
                }).appendTo('#transferRequestForm');
                $('#transferRequestForm').submit();
            }
        }
    });

    updateSerialNumbers();
});
</script>
@endsection