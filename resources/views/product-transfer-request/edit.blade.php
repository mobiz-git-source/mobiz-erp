@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #componentTable th, #componentTable td {
        vertical-align: middle;
        padding: 6px 8px;
    }
    .stock-cell {
        font-weight: bold;
        color: #28a745;
    }
    .low-stock {
        color: #dc3545;
    }
    .stock-available {
        background-color: #d4edda !important;
    }
    .stock-insufficient {
        background-color: #f8d7da !important;
    }
    .transfer-qty {
        background-color: #fff3cd !important;
    }
    .quantity-matched {
        background-color: #d4edda !important;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Edit Transfer Request</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('request-product-transfer/list')])</div></div>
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

                    <form class="form-sample" action="{{ route('product-transfer-request.update', $transferRequest->id) }}" method="POST">
                        @csrf
                        @method('POST')
                        
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Request No</label>
                                    <input type="text" class="form-control" value="{{ $transferRequest->request_no }}" readonly>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">Request Date</label>
                                    <input type="date" class="form-control" name="request_date" value="{{ $transferRequest->request_date }}" required>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">From Location</label>
                                    <select class="form-control" name="from_warehouse_id" id="from_warehouse_id" required>
                                        <option value="">Select Warehouse</option>
                                        @foreach($fromWarehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" {{ $transferRequest->from_warehouse_id == $warehouse->id ? 'selected' : '' }}>
                                                {{ $warehouse->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="col-form-label required">To Location</label>
                                    <select class="form-control" name="to_warehouse_id" id="to_warehouse_id" required>
                                        <option value="">Select Warehouse</option>
                                        @foreach($toWarehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" {{ $transferRequest->to_warehouse_id == $warehouse->id ? 'selected' : '' }}>
                                                {{ $warehouse->name }}
                                            </option>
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
                                            <option value="{{ $Workcenter->id }}" {{ $transferRequest->workcenter_id == $Workcenter->id ? 'selected' : '' }}>
                                                {{ $Workcenter->name }}
                                            </option>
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
                                    <input type="text" class="form-control" name="narration" value="{{ $transferRequest->narration }}">
                                </div>
                            </div>
                        </div>

                        <div id="components">
                            <table class="table table-striped mt-3" id="componentTable" width="100%">
                                <thead>
                                    <tr>
                                  
    <th width="5%">No</th>
    <th width="45%">Product</th>
    <th width="15%">Unit</th>
    <th width="15%">Available Stock</th>
    <th width="15%">Requested Qty</th>
    <th width="5%">Action</th>
</tr>
                                 
                                </thead>
                                <tbody>
                                    @foreach($transferRequest->details as $key => $detail)
                                    @php
                                        // Calculate available stock for this detail
                                        $availableStock = 0;
                                        $stockQuery = App\Models\WarehouseStockTransaction::where('item_id', $detail->product_id)
                                            ->where('warehouse_id', $transferRequest->from_warehouse_id);
                                        
                                        if($detail->batch_code) {
                                            $stockQuery->where('batch_code', $detail->batch_code);
                                        }
                                        
                                        if($detail->expiry) {
                                            $stockQuery->whereDate('expiry', $detail->expiry);
                                        }
                                        
                                        $stockResult = $stockQuery->selectRaw('SUM(converted_in_qty) as total_in, SUM(converted_out_qty) as total_out')->first();
                                        $availableQty = ($stockResult->total_in ?? 0) - ($stockResult->total_out ?? 0);
                                        
                                        // Get unit conversion factor
                                        $unitDetail = App\Models\ProductDetail::where('product_id', $detail->product_id)
                                            ->where('unit', $detail->unit_id)
                                            ->first();
                                        
                                        if($unitDetail && $unitDetail->qty > 0) {
                                            $availableStock = $availableQty / $unitDetail->qty;
                                            $availableStock = round($availableStock, 2);
                                        } else {
                                            $availableStock = $availableQty;
                                        }
                                        
                                        $transferQty = $detail->transferred_quantity ?? 0;
                                        $requestedQty = $detail->requested_quantity;
                                        
                                        // Determine row class
                                        $rowClass = '';
                                        if($transferQty > 0 && $transferQty >= $requestedQty) {
                                            $rowClass = 'quantity-matched';
                                        } elseif($transferQty > 0) {
                                            $rowClass = 'transfer-qty';
                                        } elseif($availableStock < $requestedQty) {
                                            $rowClass = 'stock-insufficient';
                                        } else {
                                            $rowClass = 'stock-available';
                                        }
                                    @endphp
                                    <tr class="{{ $rowClass }}" data-detail-id="{{ $detail->id }}">
                                        <td class="serial">{{ $loop->iteration }}</td>
                                        <td>
                                            <select class="form-control select2 product-select" name="product_id[]" required>
                                                <option value="">Select Product</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" {{ $detail->product_id == $product->id ? 'selected' : '' }}>
                                                        {{ $product->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="detail_id[]" value="{{ $detail->id }}">
                                        </td>
                                        <td>
<select class="form-control unit-select" name="unit[]" data-selected="{{ $detail->unit_id }}" required>                                                <option value="">Select Unit</option>
                                                @foreach($units as $unit)
                                                    <option value="{{ $unit->id }}" {{ $detail->unit_id == $unit->id ? 'selected' : '' }}>
                                                        {{ $unit->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                       <td>
    <span class="stock-display">
        {{ number_format($availableStock,2) }}
    </span>

    <input type="hidden"
           class="available-stock"
           value="{{ $availableStock }}">
</td>
                                        <td>
                                            <input type="text" class="form-control " name="requested_quantity[]" 
                                                   value="{{ $requestedQty }}" required
                                                   {{ $transferQty > 0 ? 'readonly style="background-color: #e9ecef;"' : '' }}>
                                           
                                        </td>
                                        <td>
                                            @if($transferQty == 0 && $transferRequest->status == 'Draft')
                                                <button type="button" class="btn btn-danger removeRowBtn btn-sm">Remove</button>
                                            @elseif($transferQty > 0)
                                                <span class="text-muted" style="font-size: 12px;">Transferred: {{ $transferQty }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if($transferRequest->status == 'Draft')
                                <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button>
                            @endif
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12 text-end">
                                @if($transferRequest->status == 'Draft')
                                    <button type="submit" name="action" value="draft" class="btn btn-warning">Save as Draft</button>
                                    <button type="submit" name="action" value="submit" class="btn btn-success">Submit Request</button>
                                @endif
                                <a href="{{ url('request-product-transfer/list') }}" class="btn btn-secondary">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Batch-wise Stock Modal -->
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Batch-wise Available Stock</h5>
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
    loadUnitsForExistingRows();
    function loadUnitsForExistingRows() {
    $('#componentTable tbody tr').each(function() {
        let row = $(this);
        let productId = row.find('.product-select').val();
        let selectedUnit = row.find('.unit-select').data('selected');

        if (productId) {
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),
                type: 'GET',
                success: function(response) {
                    let unitDropdown = row.find('.unit-select');
                    unitDropdown.empty().append('<option value="">Select Unit</option>');

                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            let selected = (unit.id == selectedUnit) ? 'selected' : '';
                            unitDropdown.append(`<option value="${unit.id}" ${selected}>${unit.name}</option>`);
                        });
                    }
                }
            });
        }
    });
}
var baseUrl = "{{ url('/') }}";
    // Validate different warehouse locations
    $('#to_warehouse_id, #from_warehouse_id').change(function() {
        if ($('#from_warehouse_id').val() && $('#to_warehouse_id').val()) {
            if ($('#from_warehouse_id').val() === $('#to_warehouse_id').val()) {
                alert('From and To warehouses cannot be the same.');
                $(this).val('');
                return;
            }
        }
        // Refresh stock for all rows when warehouse changes
        if ($('#from_warehouse_id').val()) {
            $('#componentTable tbody tr').each(function() {
                fetchStock($(this));
            });
        }
    });

    // Function to fetch stock for a row
    function fetchStock(row) {
        let productId = row.find('.product-select').val();
        let unitId = row.find('.unit-select').val();
        let batchCode = row.find('.batch_code').val();
        let expiry = row.find('.expiry').val();
        let fromWarehouseId = $('#from_warehouse_id').val();

        if (!productId || !unitId || !fromWarehouseId) {
            row.find('.available-stock').val('0');
            return;
        }

        let url = "{{ url('request-product-transfer/get-stock') }}";
        let data = {
            product_id: productId,
            unit: unitId,
            batch_code: batchCode,
            expiry: expiry,
            from_warehouse_id: fromWarehouseId,
            _token: '{{ csrf_token() }}'
        };

        $.ajax({
            url: url,
            method: 'POST',
            data: data,
            success: function(response) {
                let stock = response.stock || 0;
              stock = parseFloat(stock) || 0;

row.find('.available-stock').val(stock.toFixed(2));

row.find('.stock-display').html(
    `<span class="badge badge-info">${stock.toFixed(2)}</span>`
);
                
                // Update row styling
                let requestedQty = parseFloat(row.find('.requested-qty').val()) || 0;
                
                row.removeClass('stock-available stock-insufficient transfer-qty quantity-matched');
                
                if (requestedQty > stock) {
                    row.addClass('stock-insufficient');
                } else if (requestedQty > 0) {
                    row.addClass('stock-available');
                }
            },
            error: function() {
                row.find('.available-stock').val('Error');
            }
        });
    }
function loadShifts(warehouseId, selectedShift = null) {
    $('#shift_id').html('<option value="">Loading...</option>');

    if (warehouseId) {
        $.ajax({
            url: baseUrl + '/get-shifts/' + warehouseId,
            type: 'GET',
            success: function(response) {
                let options = '<option value="">Select Shift</option>';

                if (response.shifts.length > 0) {
                    response.shifts.forEach(function(shift) {
                        let selected = (selectedShift == shift.id) ? 'selected' : '';
                        options += `<option value="${shift.id}" ${selected}>${shift.name}</option>`;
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
}
$('#to_warehouse_id').on('change', function() {
    let warehouseId = $(this).val();
    loadShifts(warehouseId);
});

let selectedWarehouse = $('#to_warehouse_id').val();
let selectedShift = "{{ $transferRequest->shift_id }}";

if (selectedWarehouse) {
    loadShifts(selectedWarehouse, selectedShift);
}
    // Fetch units when product changes
    $('#componentTable').on('change', '.product-select', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');
        
        row.find('.unit-select').html('<option value="">Select Unit</option>');
        row.find('.batch_code').val('');
        row.find('.expiry').val('');
        row.find('.requested-qty').val('');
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
                    // Trigger stock fetch after units are loaded
                    if ($('#from_warehouse_id').val()) {
                        fetchStock(row);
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
        let row = $(this).closest('tr');
        if ($('#from_warehouse_id').val()) {
            fetchStock(row);
        }
    });

    // Validate requested quantity against stock
    $('#componentTable').on('blur', '.requested-qty', function() {
        let row = $(this).closest('tr');
        let stock = parseFloat(row.find('.available-stock').val()) || 0;
        let qty = parseFloat($(this).val()) || 0;
        
        if (qty > stock) {
            alert('Requested quantity exceeds available stock! Available stock: ' + stock.toFixed(2));
            $(this).val(stock.toFixed(2));
            row.removeClass('stock-available').addClass('stock-insufficient');
        } else if (qty > 0) {
            row.removeClass('stock-insufficient').addClass('stock-available');
        } else if (qty <= 0) {
            alert('Quantity must be greater than 0');
            $(this).val('');
        }
    });

    // Update serial numbers
    function updateSerialNumbers() {
        $('#componentTable tbody tr').each(function(index) {
            $(this).find('.serial').text(index + 1);
        });
    }

    // Add new row
    $('#addComponentRowBtn').on('click', function() {
        let newRow = `
            <tr>
                <td class="serial"></td>
                <td>
                    <select class="form-control select2 product-select" name="product_id[]">
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="detail_id[]" value="">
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
                    <input type="text" class="form-control" name="requested_quantity[]" required>
                </td>
                <td>
                    <button type="button" class="btn btn-danger removeRowBtn btn-sm">Remove</button>
                </td>
            </tr>
        `;
        $('#componentTable tbody').append(newRow);
        $('#componentTable tbody tr:last-child .select2').select2({ 
            placeholder: 'Select Product', 
            allowClear: true 
        });
        updateSerialNumbers();
    });

    // Remove row
    $('#componentTable').on('click', '.removeRowBtn', function() {
        $(this).closest('tr').remove();
        updateSerialNumbers();
    });

    // Batch-wise stock modal trigger on batch code double click
    $('#componentTable').on('dblclick', '.batch_code', function() {
        const row = $(this).closest('tr');
        const productId = row.find('.product-select').val();
        const unitId = row.find('.unit-select').val();
        const fromWarehouseId = $('#from_warehouse_id').val();

        if (!productId || !unitId || !fromWarehouseId) {
            alert('Please select product, unit and from warehouse first');
            return;
        }

        $.ajax({
            url: "{{ url('request-product-transfer/get-stock-batchwise') }}",
            method: 'POST',
            data: {
                product_id: productId,
                unit: unitId,
                from_warehouse_id: fromWarehouseId,
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                let html = '<table class="table table-bordered table-hover">' +
                          '<thead><tr><th>Batch Code</th><th>Expiry Date</th><th>Available Qty</th><th>Action</th></tr></thead>' +
                          '<tbody>';
                if (response.stock && response.stock.length) {
                    response.stock.forEach(item => {
                        html += `<tr>
                                    <td>${item.batch_code}</td>
                                    <td>${item.expiry}</td>
                                    <td>${item.qty}</td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-success select-batch" 
                                                data-batch="${item.batch_code}" 
                                                data-expiry="${item.expiry}" 
                                                data-qty="${item.qty}">
                                            Select
                                        </button>
                                    </td>
                                </tr>`;
                    });
                } else {
                    html += '<tr><td colspan="4">No stock available</td></tr>';
                }
                html += '</tbody></table>';
                $('#stockModalBody').html(html);
                window.currentStockRow = row;
                $('#stockModal').modal('show');
            },
            error: function() {
                alert("Failed to load stock data.");
            }
        });
    });

    // Select batch from modal
    $(document).on('click', '.select-batch', function() {
        const batch = $(this).data('batch');
        const expiry = $(this).data('expiry');
        const qty = $(this).data('qty');

        if (window.currentStockRow) {
            window.currentStockRow.find('.batch_code').val(batch);
            window.currentStockRow.find('.expiry').val(expiry);
            window.currentStockRow.find('.available-stock').val(qty);
            window.currentStockRow.find('.requested-qty').focus();
        }
        $('#stockModal').modal('hide');
    });

    // Initial stock fetch for existing rows
    if ($('#from_warehouse_id').val()) {
        $('#componentTable tbody tr').each(function() {
            fetchStock($(this));
        });
    }

    updateSerialNumbers();
});
</script>
@endsection