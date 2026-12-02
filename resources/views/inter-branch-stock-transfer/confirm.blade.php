@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    /* Keep all existing styles from the transfer request */
    .table td, .table th {
        vertical-align: middle !important;
    }
    .transfer-qty-input {
        width: 100px;
        text-align: right;
    }
    .transfer-qty-input:read-only {
        background-color: #e9ecef;
        cursor: not-allowed;
    }
    .transfer-qty-input:not(:read-only) {
        background-color: #ffffff;
        border-color: #28a745;
    }
    .text-right {
        text-align: right !important;
    }
    .text-center {
        text-align: center !important;
    }
    .badge {
        padding: 5px 10px;
        font-size: 11px;
    }
    .stock-available {
        color: #28a745;
        font-weight: bold;
    }
    .stock-insufficient {
        color: #dc3545;
        font-weight: bold;
    }
    .stock-cell {
        background-color: #e9ecef;
    }
    .row-has-transfer {
        background-color: #fff3cd !important;
    }
    .row-completed {
        background-color: #d4edda !important;
    }
    .row-insufficient {
        background-color: #f8d7da !important;
    }
    .error-message {
        font-size: 11px;
        color: #dc3545;
        margin-top: 3px;
    }
    .stock-info-icon {
        cursor: pointer;
        color: #007bff;
        margin-left: 5px;
    }
    .multi-batch-container {
        max-height: 100px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 5px;
        background-color: #f8f9fa;
    }
    .batch-detail-item {
        font-size: 12px;
        border-bottom: 1px solid #e0e0e0;
        padding: 4px 0;
    }
    .batch-detail-item:last-child {
        border-bottom: none;
    }
    .batch-label {
        font-weight: 600;
        color: #2c3e50;
    }
    .remove-batch {
        cursor: pointer;
        margin-left: 5px;
        font-weight: bold;
        color: #dc3545;
    }
    .selected-batch-tag {
        display: inline-block;
        background-color: #28a745;
        color: white;
        padding: 2px 6px;
        margin: 2px;
        border-radius: 3px;
        font-size: 11px;
    }
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type=number] {
        -moz-appearance: textfield;
    }
    .info-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
    }
    .info-card h6 {
        color: rgba(255,255,255,0.9);
        font-size: 12px;
        margin-bottom: 5px;
    }
    .info-card p {
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 0;
    }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Confirm inter-branch stock transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('inter-branch-stock-transfer.draft-index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger">
                            <strong>Error!</strong> {{ session('error') }}
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success">
                            <strong>Success!</strong> {{ session('success') }}
                        </div>
                    @endif

                    <!-- Transfer Information Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="info-card">
                                <h6>Transfer No</h6>
                                <p>{{ $transfer->invoice_no ?? 'N/A' }}</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                <h6>Transfer Date</h6>
                                <p>{{ date('d-m-Y', strtotime($transfer->transfer_date)) }}</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                <h6>From Branch</h6>
                                <p>{{ $transfer->fromBranch->branch_name ?? 'N/A' }}</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                                <h6>To Branch</h6>
                                <p>{{ $transfer->toBranch->branch_name ?? 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">From Location</h6>
                                    <p class="card-text font-weight-bold">{{ $transfer->fromLocation->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">To Location</h6>
                                    <p class="card-text font-weight-bold">{{ $transfer->toLocation->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">Narration</h6>
                                    <p class="card-text">{{ $transfer->narration ?? 'No narration provided' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('inter-branch-stock-transfer.confirm', $transfer->id) }}" method="POST" id="confirmForm">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="table-responsive">
                            <table class="table table-hover" id="transfer-table">
                                <thead>
                                    <tr style="background-color: #f5f5f5;">
                                        <th width="2%" class="text-center">#</th>
                                        <th width="15%">Product</th>
                                        <th width="5%">Unit</th>
                                        <th width="25%">Selected Batch Code & Expiry</th>
                                        <th width="10%" class="text-right">Requested Qty</th>
                                        <th width="10%" class="text-right">Available Stock</th>
                                        <th width="10%" class="text-center">Transfer Qty</th>
                                        <th width="5%" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $totalTransfer = 0;
                                    @endphp
                                    @foreach($transfer->detail as $key => $detail)
                                 @php
    $availableStock = 0;
    $stockDetails = [];
    $unitDetail = App\Models\ProductDetail::where('product_id', $detail->product_id)
        ->where('unit', $detail->unit_id)
        ->first();
    
    // Calculate available stock from specific branch and location
    if($unitDetail && $unitDetail->qty > 0) {
        $stockQuery = App\Models\WarehouseStockTransaction::where('item_id', $detail->product_id)
            ->where('branch_id', $transfer->from_branch_id)  // Add branch filter
            ->where('warehouse_id', $transfer->from_location_id);
        
        $totalIn = $stockQuery->clone()->sum('converted_in_qty');
        $totalOut = $stockQuery->clone()->sum('converted_out_qty');
        $availableBaseQty = $totalIn - $totalOut;
        $availableStock = round($availableBaseQty / $unitDetail->qty, 3);
        
        // Get batch-wise stock details
        $batchStocks = $stockQuery->select('batch_code', 'expiry', 
                DB::raw('SUM(converted_in_qty) as total_in'), 
                DB::raw('SUM(converted_out_qty) as total_out'))
            ->groupBy('batch_code', 'expiry')
            ->get();
        
        foreach($batchStocks as $bs) {
            $batchAvailableQty = ($bs->total_in - $bs->total_out);
            $stockInUnit = round($batchAvailableQty / $unitDetail->qty, 3);
            if($stockInUnit > 0) {
                $stockDetails[] = [
                    'batch_code' => $bs->batch_code ?? '',
                    'expiry' => $bs->expiry ? \Carbon\Carbon::parse($bs->expiry)->format('Y-m-d') : '',
                    'expiry_display' => $bs->expiry ? \Carbon\Carbon::parse($bs->expiry)->format('d-m-Y') : 'N/A',
                    'qty' => $stockInUnit
                ];
            }
        }
    }
    
    $existingBatchData = $detail->batch_data ? json_decode($detail->batch_data, true) : [];
    $currentTransferTotal = 0;
    if(!empty($existingBatchData) && is_array($existingBatchData)) {
        foreach($existingBatchData as $batch) {
            $currentTransferTotal += $batch['qty'];
        }
    }
    $totalTransfer += $currentTransferTotal;
@endphp
                                    <tr class="transfer-row" data-detail-id="{{ $detail->id }}" 
                                        data-product-id="{{ $detail->product_id }}"
                                        data-unit-id="{{ $detail->unit_id }}"
                                        data-warehouse-id="{{ $transfer->from_location_id }}"
                                        data-requested-qty="{{ $detail->quantity }}">
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td>
                                            {{ $detail->product->name ?? 'N/A' }}
                                            @if(count($stockDetails) > 0)
                                                <i class="mdi mdi-information-outline stock-info-icon" 
                                                   onclick="showStockDetails({{ json_encode($stockDetails) }})" 
                                                   title="Click to view batch-wise stock"></i>
                                            @endif
                                        </td>
                                        <td>{{ $detail->unit->name ?? 'N/A' }}</td>
                                        <td>
                                            <div id="selected-batches-container-{{ $detail->id }}" class="multi-batch-container">
                                                @if(!empty($existingBatchData) && is_array($existingBatchData))
                                                    @foreach($existingBatchData as $batch)
                                                        <div class="batch-detail-item">
                                                            <span class="batch-label">Batch:</span> {{ $batch['batch_code'] }} &nbsp;|&nbsp;
                                                            <span class="batch-label">Expiry:</span> {{ isset($batch['expiry']) && $batch['expiry'] != 'N/A' ? \Carbon\Carbon::parse($batch['expiry'])->format('d-m-Y') : 'N/A' }} &nbsp;|&nbsp;
                                                            <span class="batch-label">Qty:</span> {{ number_format($batch['qty'], 3) }}
                                                            <span class="remove-batch" onclick="removeBatch('{{ $detail->id }}', '{{ $batch['batch_code'] }}')" style="float: right;">&times;</span>
                                                        </div>
                                                    @endforeach
                                                @else
                                                    <small class="text-muted">No batches selected</small>
                                                @endif
                                            </div>
                                            <input type="hidden" name="batch_data[{{ $detail->id }}]" id="batch_data_{{ $detail->id }}" value="{{ json_encode($existingBatchData) }}">
                                        </td>
                                        <td class="text-right">{{ number_format($detail->quantity, 3) }}</td>
                                        <td class="text-right">
                                            <span id="available_stock_{{ $detail->id }}" class="available-stock-value {{ $availableStock < $detail->quantity ? 'stock-insufficient' : 'stock-available' }}">
                                                {{ number_format($availableStock, 3) }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span id="total_transfer_display_{{ $detail->id }}" class="transfer-qty-display">{{ number_format($currentTransferTotal, 3) }}</span>
                                            <input type="hidden" name="transfer_quantity[{{ $detail->id }}]" id="total_transfer_qty_{{ $detail->id }}" value="{{ $currentTransferTotal }}">
                                        </td>
                                        <td class="text-center">
                                            @if($currentTransferTotal < $detail->quantity && count($stockDetails) > 0)
                                                <button type="button" class="btn btn-sm btn-success" 
                                                    onclick="openMultiStockModal({{ $detail->id }}, {{ $detail->product_id }}, {{ $detail->unit_id }}, {{ $transfer->from_location_id }}, {{ $detail->quantity }})">
                                                    <i class="mdi mdi-package-variant"></i> Select Batches
                                                </button>
                                            @elseif($currentTransferTotal >= $detail->quantity)
                                                <span class="badge badge-success">Completed</span>
                                            @elseif(count($stockDetails) == 0)
                                                <span class="badge badge-danger">No Stock</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot style="background-color: #f8f9fa; font-weight: bold;">
                                    <tr>
                                        <td colspan="6" class="text-right"><strong>Total Transfer Quantity:</strong></td>
                                        <td class="text-center"><strong id="total-transfer-qty">{{ number_format($totalTransfer, 3) }}</strong></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <hr>

                        @if($transfer->status == 'Draft')
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <button type="submit" name="action" value="approve" class="btn btn-success btn-lg" 
                                        onclick="return validateAndConfirm()">
                                        <i class="mdi mdi-check"></i> Approve Transfer
                                    </button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger btn-lg"
                                        onclick="return confirm('Are you sure you want to REJECT this stock transfer?')">
                                        <i class="mdi mdi-close"></i> Reject Transfer
                                    </button>
                                    <a href="{{ route('inter-branch-stock-transfer.draft-index') }}" class="btn btn-secondary btn-lg">
                                        <i class="mdi mdi-cancel"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info">
                                <strong>Status:</strong> This transfer has already been {{ strtolower($transfer->status) }}.
                            </div>
                        @endif
                    </form>
                    <br>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Multi Stock Selection Modal -->
<div class="modal fade" id="multiStockModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #28a745; color: white;">
                <h5 class="modal-title">
                    <i class="mdi mdi-package-variant"></i> Select Batches for Transfer
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-md-12">
                        <div class="alert alert-info">
                            <strong>Product:</strong> <span id="modal_product_name"></span><br>
                            <strong>Unit:</strong> <span id="modal_unit_name"></span><br>
                            <strong>Requested Quantity:</strong> <span id="modal_required_qty"></span><br>
                            <strong>Already Selected:</strong> <span id="modal_already_selected">0.00</span><br>
                            <strong>Remaining to Transfer:</strong> <span id="modal_remaining_qty"></span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" id="multiStockTable">
                        <thead style="background-color: #f5f5f5;">
                            <tr>
                                <th width="5%">Select</th>
                                <th width="30%">Batch Code</th>
                                <th width="20%">Expiry Date</th>
                                <th width="20%" class="text-right">Available Stock</th>
                                <th width="25%" class="text-center">Transfer Quantity</th>
                            </tr>
                        </thead>
                        <tbody id="multiStockTableBody">
                            <tr>
                                <td colspan="5" class="text-center">Loading stock data...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="selectedBatchesSummary" class="mt-3" style="display: none;">
                    <div class="alert alert-success">
                        <strong>Selected Batches Summary:</strong>
                        <div id="selected_batches_list"></div>
                        <hr class="my-2">
                        <strong>Total Transfer Quantity: <span id="selected_total_qty">0.00</span></strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="confirmMultiBatchSelection()">
                    <i class="mdi mdi-check"></i> Confirm Selection
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Stock Details Modal -->
<div class="modal fade" id="stockModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Batch-wise Stock Details</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="stockModalBody">
                <table class="table table-bordered">
                    <thead>
                        <tr><th>Batch Code</th><th>Expiry Date</th><th>Available Qty</th></tr>
                    </thead>
                    <tbody id="stockModalTable"></tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
var currentDetailId = null;
var currentProductId = null;
var currentUnitId = null;
var currentWarehouseId = null;
var currentRequiredQty = null;
var currentAlreadySelected = 0;
var currentRemainingQty = null;
var selectedBatches = {};

$(document).ready(function() {
    if ($.fn.DataTable) {
        $('#transfer-table').DataTable({
            "order": [[0, 'asc']],
          
            "language": {
                "emptyTable": "No items found"
            },
            "columnDefs": [
                { "orderable": false, "targets": [7] }
            ]
        });
    }
    
    updateTotalTransferQty();
});

function showStockDetails(stockDetails) {
    let html = '';
    stockDetails.forEach(function(item) {
        html += `<tr>
                    <td>${item.batch_code}</td>
                    <td>${item.expiry_display}</td>
                    <td class="text-right">${item.qty}</td>
                 </tr>`;
    });
    $('#stockModalTable').html(html);
    $('#stockModal').modal('show');
}

function openMultiStockModal(detailId, productId, unitId, warehouseId, requiredQty) {
    currentDetailId = detailId;
    currentProductId = productId;
    currentUnitId = unitId;
    currentWarehouseId = warehouseId;
    currentRequiredQty = requiredQty;
    
    // Get product and unit names
    let productName = $(`tr[data-detail-id="${detailId}"] td:eq(1)`).text().trim();
    let unitName = $(`tr[data-detail-id="${detailId}"] td:eq(2)`).text().trim();
    
    // Get currently selected batches for this detail
    let existingBatchData = $('#batch_data_' + detailId).val();
    if(existingBatchData && existingBatchData !== '[]' && existingBatchData !== '') {
        selectedBatches = JSON.parse(existingBatchData);
        window.preSelectedBatches = JSON.parse(JSON.stringify(selectedBatches));
    } else {
        selectedBatches = {};
        window.preSelectedBatches = {};
    }
    
    currentAlreadySelected = getCurrentTotalForDetail(detailId);
    currentRemainingQty = currentRequiredQty - currentAlreadySelected;
    
    $('#modal_product_name').text(productName);
    $('#modal_unit_name').text(unitName);
    $('#modal_required_qty').text(currentRequiredQty.toFixed(3));
    $('#modal_already_selected').text(currentAlreadySelected.toFixed(3));
    $('#modal_remaining_qty').text(currentRemainingQty.toFixed(3));
    
    // Load batch stock data
    loadMultiBatchStock();
    
    $('#multiStockModal').modal('show');
}

function loadMultiBatchStock() {
    $('#multiStockTableBody').html('<tr><td colspan="5" class="text-center">Loading stock data...</td></tr>');
    
    $.ajax({
        url: "{{ route('inter-branch-stock-transfer.get-stock-batchwise') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            product_id: currentProductId,
            unit: currentUnitId,
            from_location_id: currentWarehouseId,
            from_branch_id: {{ $transfer->from_branch_id }}  // Add this line
        },
        success: function(response) {
            if(response.stock && response.stock.length > 0) {
                displayMultiBatchStock(response.stock);
            } else {
                $('#multiStockTableBody').html('<tr><td colspan="5" class="text-center text-danger">No stock available for this product</td></tr>');
            }
        },
        error: function() {
            $('#multiStockTableBody').html('<tr><td colspan="5" class="text-center text-danger">Error loading stock data</td></tr>');
        }
    });
}

function displayMultiBatchStock(stockData) {
    let html = '';
    stockData.forEach(function(stock, index) {
        // Parse quantity as float (handles both string and number formats)
        let batchStockQty = typeof stock.qty === 'string' 
            ? parseFloat(stock.qty.replace(/,/g, '')) 
            : parseFloat(stock.qty);
        
        let alreadySelected = selectedBatches[stock.batch_code] ? selectedBatches[stock.batch_code].qty : 0;
        let remainingAvailable = batchStockQty - alreadySelected;
        let maxTransferQty = Math.round(
            (Math.min(remainingAvailable, currentRemainingQty) + Number.EPSILON) * 1000
        ) / 1000;
        
        // Ensure maxTransferQty is not negative
        maxTransferQty = Math.max(0, maxTransferQty);
        
        html += `<tr class="stock-select-row" data-batch-code="${stock.batch_code}">
                    <td class="text-center">
                        <input type="checkbox" class="batch-checkbox" data-batch-code="${stock.batch_code}" 
                               data-available="${batchStockQty}" data-max="${maxTransferQty}"
                               ${alreadySelected > 0 ? 'checked' : ''} 
                               ${maxTransferQty <= 0 && alreadySelected === 0 ? 'disabled' : ''}
                               onchange="toggleBatchSelection(this, '${stock.batch_code}', ${batchStockQty}, ${maxTransferQty})">
                    </td>
                    <td>
                        <strong>${stock.batch_code || ''}</strong>
                        <input type="hidden" id="batch_expiry_${index}" value="${stock.expiry || ''}">
                    </td>
                    <td>${stock.expiry_display || ''}</td>
                    <td class="text-right">
                        <span class="stock-available">${batchStockQty.toFixed(3)}</span>
                    </td>
                    <td class="text-center">
                        <input type="number" 
                               id="transfer_qty_${index}"
                               class="form-control transfer-qty-select text-right" 
                               value="${alreadySelected.toFixed(3)}"
                               min="0" 
                               max="${maxTransferQty}"
                               step="0.01"
                               style="width: 120px; margin: 0 auto;"
                               data-batch-code="${stock.batch_code}"
                               data-available="${batchStockQty}"
                               ${alreadySelected > 0 ? '' : (maxTransferQty <= 0 ? 'disabled' : '')}
                               onchange="updateBatchTransferQty(this, '${stock.batch_code}', ${batchStockQty})">
                      </td>
                   </tr>`;
    });
    $('#multiStockTableBody').html(html);
    updateSelectedBatchesSummary();
}

function toggleBatchSelection(checkbox, batchCode, availableQty, maxQty) {
    let transferInput = $(checkbox).closest('tr').find('.transfer-qty-select');

    if(checkbox.checked) {
        transferInput.prop('disabled', false);
        transferInput.attr('max', maxQty);

        if(maxQty <= 0) {
            alert(`No available stock for this batch or remaining quantity is 0.`);
            checkbox.checked = false;
            return;
        }

    } else {
        transferInput.prop('disabled', true);
        transferInput.val(0);
    }

    updateBatchSelectionData();
}

function updateBatchTransferQty(input, batchCode, availableQty) {
    const round3 = (num) => {
        return Math.round((parseFloat(num) + Number.EPSILON) * 1000) / 1000;
    };

    let value = round3($(input).val() || 0);
    let maxQty = round3($(input).attr('max') || 0);

    let checkbox = $(input).closest('tr').find('.batch-checkbox');

    // Fix floating precision issue
    if (value > maxQty) {
        // allow tiny float difference
        if ((value - maxQty) > 0.001) {
            alert(`Transfer quantity cannot exceed ${maxQty.toFixed(3)}`);
            $(input).val(maxQty.toFixed(3));
            value = maxQty;
        }
    }

    if(value < 0) {
        value = 0;
        $(input).val(0);
    }

    if(value === 0 && checkbox.prop('checked')) {
        checkbox.prop('checked', false);
        $(input).prop('disabled', true);
    } else if(value > 0 && !checkbox.prop('checked')) {
        checkbox.prop('checked', true);
        $(input).prop('disabled', false);
    }

    $(input).val(value.toFixed(3));
    updateBatchSelectionData();
}

function updateBatchSelectionData() {
    let newSelectedBatches = {};
    let totalSelected = 0;
    
    // Preserve pre-selected batches
    if (window.preSelectedBatches) {
        for(let batchCode in window.preSelectedBatches) {
            newSelectedBatches[batchCode] = window.preSelectedBatches[batchCode];
            totalSelected += window.preSelectedBatches[batchCode].qty;
        }
    }
    
    // Add new selections
    $('#multiStockTableBody .stock-select-row').each(function() {
        let checkbox = $(this).find('.batch-checkbox');
        let batchCode = checkbox.data('batch-code');
        let transferInput = $(this).find('.transfer-qty-select');
        
        if (window.preSelectedBatches && window.preSelectedBatches[batchCode]) {
            return;
        }
        
        if(checkbox.prop('checked')) {
            let qty = parseFloat(transferInput.val()) || 0;
            if(qty > 0) {
                let expiryInput = $(this).find('[id^="batch_expiry_"]');
                let expiry = expiryInput.val();

                newSelectedBatches[batchCode] = {
                    batch_code: batchCode || null,
                    expiry: expiry ? expiry : null,
                    qty: qty
                };
                totalSelected += qty;
            }
        }
    });
    
    selectedBatches = newSelectedBatches;
    updateSelectedBatchesSummary();
}

function updateSelectedBatchesSummary() {
    let summaryHtml = '';
    let totalQty = 0;
    
    for(let batchCode in selectedBatches) {
        let batch = selectedBatches[batchCode];
        let expiryDisplay = 'N/A';
        if (batch.expiry && batch.expiry !== 'N/A' && !isNaN(Date.parse(batch.expiry))) {
            expiryDisplay = new Date(batch.expiry).toLocaleDateString('en-GB');
        }
        summaryHtml += `<div><strong>${batch.batch_code}</strong> (Expiry: ${expiryDisplay}): ${batch.qty.toFixed(3)} units</div>`;
        totalQty += batch.qty;
    }
    
    if(totalQty > 0) {
        $('#selectedBatchesSummary').show();
        $('#selected_batches_list').html(summaryHtml);
        $('#selected_total_qty').text(totalQty.toFixed(3));
    } else {
        $('#selectedBatchesSummary').hide();
    }
}

function confirmMultiBatchSelection() {
    let totalSelected = 0;
    for(let batchCode in selectedBatches) {
        totalSelected += selectedBatches[batchCode].qty;
    }
    
    if(totalSelected <= 0) {
        alert('Please select at least one batch with transfer quantity greater than 0');
        return;
    }
    
    const totalSelectedFixed = parseFloat(totalSelected.toFixed(3));
    const requiredQtyFixed = parseFloat(currentRequiredQty.toFixed(3));

    if (totalSelectedFixed > requiredQtyFixed) {
        alert(`Total transfer quantity (${totalSelectedFixed.toFixed(3)}) cannot exceed requested quantity (${requiredQtyFixed.toFixed(3)})`);
        return;
    }
    
    // Save selected batches to hidden input
    $('#batch_data_' + currentDetailId).val(JSON.stringify(selectedBatches));
    
    // Update the display of selected batches in the main table
    updateSelectedBatchesDisplay(currentDetailId, selectedBatches);
    
    // Update total transfer quantity
    updateTransferDisplay(currentDetailId, totalSelected);
    
    // Update row styling
    let row = $(`tr[data-detail-id="${currentDetailId}"]`);
    if(totalSelected >= currentRequiredQty) {
        row.addClass('row-completed');
        row.removeClass('row-has-transfer');
    } else if(totalSelected > 0) {
        row.addClass('row-has-transfer');
        row.removeClass('row-completed');
    }
    
    updateTotalTransferQty();
    
    // Close modal
    $('#multiStockModal').modal('hide');
}

function updateSelectedBatchesDisplay(detailId, batches) {
    let container = $(`#selected-batches-container-${detailId}`);
    container.empty();
    
    for(let batchCode in batches) {
        let batch = batches[batchCode];
        let expiryDisplay = 'N/A';
        if (batch.expiry && batch.expiry !== 'N/A' && !isNaN(Date.parse(batch.expiry))) {
            expiryDisplay = new Date(batch.expiry).toLocaleDateString('en-GB');
        }
        container.append(`
            <div class="batch-detail-item">
                <span class="batch-label">Batch:</span> ${batch.batch_code} &nbsp;|&nbsp;
                <span class="batch-label">Expiry:</span> ${expiryDisplay} &nbsp;|&nbsp;
                <span class="batch-label">Qty:</span> ${parseFloat(batch.qty).toFixed(3)}
                <span class="remove-batch" onclick="removeBatch('${detailId}', '${batchCode}')" style="float: right;">&times;</span>
            </div>
        `);
    }
    
    if(Object.keys(batches).length === 0) {
        container.html('<small class="text-muted">No batches selected</small>');
    }
}

function removeBatch(detailId, batchCode) {
    let batchData = $('#batch_data_' + detailId).val();
    if(batchData) {
        let batches = JSON.parse(batchData);
        if(batches[batchCode]) {
            let removedQty = batches[batchCode].qty;
            delete batches[batchCode];
            $('#batch_data_' + detailId).val(JSON.stringify(batches));
            
            // Update display
            updateSelectedBatchesDisplay(detailId, batches);
            
            // Update total transfer quantity
            let currentTotal = getCurrentTotalForDetail(detailId);
            updateTransferDisplay(detailId, currentTotal);
            
            // Update row styling
            let row = $(`tr[data-detail-id="${detailId}"]`);
            let requestedQty = parseFloat(row.data('requested-qty'));
            if(currentTotal >= requestedQty) {
                row.addClass('row-completed');
                row.removeClass('row-has-transfer');
            } else if(currentTotal > 0) {
                row.addClass('row-has-transfer');
                row.removeClass('row-completed');
            } else {
                row.removeClass('row-completed row-has-transfer');
            }
            
            updateTotalTransferQty();
        }
    }
}

function getCurrentTotalForDetail(detailId) {
    let batchData = $('#batch_data_' + detailId).val();
    if(batchData && batchData !== '[]' && batchData !== '') {
        let batches = JSON.parse(batchData);
        let total = 0;
        for(let batchCode in batches) {
            total += batches[batchCode].qty;
        }
        return total;
    }
    return 0;
}

function updateTransferDisplay(detailId, totalQty) {
    $(`#total_transfer_display_${detailId}`).text(totalQty.toFixed(3));
    $(`#total_transfer_qty_${detailId}`).val(totalQty.toFixed(3));
}

function updateTotalTransferQty() {
    let total = 0;
    $('.transfer-row').each(function() {
        let detailId = $(this).data('detail-id');
        let totalVal = parseFloat($(`#total_transfer_qty_${detailId}`).val()) || 0;
        total += totalVal;
    });
    $('#total-transfer-qty').text(total.toFixed(3));
}

function validateAndConfirm() {
    let hasTransfer = false;
    let totalTransfer = 0;
    let errors = [];
    
    $('.transfer-row').each(function() {
        let row = $(this);
        let detailId = row.data('detail-id');
        let requestedQty = parseFloat(row.data('requested-qty'));
        let transferQty = parseFloat($(`#total_transfer_qty_${detailId}`).val()) || 0;
        let batchData = $('#batch_data_' + detailId).val();
        let productName = row.find('td:eq(1)').text().trim();
        
        if(transferQty > 0) {
            hasTransfer = true;
            totalTransfer += transferQty;
            
            // Check if batch data exists
            if(!batchData || batchData === '[]' || batchData === '{}' || batchData === '') {
                errors.push(`${productName}: Please select batches for transfer`);
            } else {
                let batches = JSON.parse(batchData);
                let batchTotal = 0;
                let batchCount = 0;
                for(let batchCode in batches) {
                    batchTotal += batches[batchCode].qty;
                    batchCount++;
                }
                if(Math.abs(batchTotal - transferQty) > 0.001) {
                    errors.push(`${productName}: Batch total (${batchTotal.toFixed(3)}) does not match transfer quantity (${transferQty.toFixed(3)})`);
                }
                if(batchCount === 0 && transferQty > 0) {
                    errors.push(`${productName}: Please select at least one batch for transfer`);
                }
            }
            
            // Check if transfer quantity exceeds requested quantity
            const transferQtyFixed = parseFloat(transferQty.toFixed(3));
            const requestedQtyFixed = parseFloat(requestedQty.toFixed(3));

            if (transferQtyFixed > requestedQtyFixed) {
                errors.push(`${productName}: Transfer quantity (${transferQtyFixed.toFixed(3)}) cannot exceed requested quantity (${requestedQtyFixed.toFixed(3)})`);
            }
        }
    });
    
    if(errors.length > 0) {
        alert('Please fix the following errors:\n\n' + errors.join('\n'));
        return false;
    }
    
    if(totalTransfer === 0) {
        alert('Please select batches and enter transfer quantities for at least one item.');
        return false;
    }
    
    return confirm('Are you sure you want to APPROVE this transfer?\n\nTotal Quantity: ' + totalTransfer.toFixed(3) + ' units\n\nThis action cannot be undone.');
}

$(document).on('wheel', 'input[type=number]', function (e) {
    $(this).blur();
});
</script>
@endsection