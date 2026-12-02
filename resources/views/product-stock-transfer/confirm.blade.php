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
    .row-skipped {
        background-color: #f1f1f1 !important;
        opacity: 0.7;
    }
    .row-flash {
        animation: rowFlash 0.5s ease-in-out 2;
    }
    @keyframes rowFlash {
        0%, 100% { background-color: #f8d7da; }
        50% { background-color: #f5c2c7; }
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
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Confirm Stock Transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('stock-transfer/list')])</div></div>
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

                    <!-- Transfer Information -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">Transfer No</h6>
                                    <p class="card-text font-weight-bold">{{ $bom->invoice_no ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">From Location</h6>
                                    <p class="card-text font-weight-bold">{{ $bom->fromLocation->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">To Location</h6>
                                    <p class="card-text font-weight-bold">{{ $bom->toLocation->name ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">Transfer Date</h6>
                                    <p class="card-text font-weight-bold">{{ date('d-m-Y', strtotime($bom->in_date)) }}</p>
                                </div>
                            </div>
                        </div>
                        @if($bom->narration)
                        <div class="col-md-12 mt-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6 class="card-subtitle mb-2 text-muted">Narration</h6>
                                    <p class="card-text">{{ $bom->narration }}</p>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <form action="{{ route('product-stock-transfer.confirm', $bom->id) }}" method="POST" id="confirmForm">
                        @csrf
                        <input type="hidden" name="action" id="actionInput" value="">
                        <div class="table-responsive">
                            <table class="table table-hover" id="transfer-table">
                                <thead>
                                    <tr style="background-color: #f5f5f5;">
                                        <th width="3%" class="text-center">#</th>
                                        <th width="22%">Product</th>
                                        <th width="4%">Unit</th>
                                        <th width="22%">Selected Batch Code & Expiry</th>
                                        <th width="8%" class="text-right">Req Qty</th>
                                        <th width="9%" class="text-right">Avail Stock</th>
                                        <th width="9%" class="text-center">Transfer Qty</th>
                                        <th width="12%" class="text-center">Action</th>
                                        <th width="7%" class="text-center">Don't Transfer</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php
                                        $totalTransfer = 0;
                                    @endphp
                                    @foreach($bom->detail as $key => $detail)
                                    @php
                                        $availableStock = 0;
                                        $stockDetails = [];
                                        $unitDetail = App\Models\ProductDetail::where('product_id', $detail->product_id)
                                            ->where('unit', $detail->unit_id)
                                            ->first();
                                        
                                        // Calculate available stock — read from warehouse_stock_balance,
                                        // the SAME table the DB trigger validates against, so what's
                                        // shown here can never disagree with what gets enforced.
                                        if($unitDetail && $unitDetail->qty > 0) {
                                            $balanceRows = DB::table('warehouse_stock_balance')
                                                ->where('store_id', auth()->user()->store_id)
                                                ->where('item_id', $detail->product_id)
                                                ->where('warehouse_id', $bom->select_from_location)
                                                ->where('branch_id', 0)
                                                ->select('batch_code', 'expiry', 'balance_qty')
                                                ->get();

                                            $availableBaseQty = $balanceRows->sum('balance_qty');
                                            $availableStock = round($availableBaseQty / $unitDetail->qty, 3);

                                            // Get batch-wise stock details
                                            foreach($balanceRows as $bs) {
                                                $batchAvailableQty = $bs->balance_qty;
                                                $stockInUnit = round($batchAvailableQty / $unitDetail->qty, 3);
                                                if($stockInUnit > 0) {
                                                    $stockDetails[] = [
                                                        'batch_code' => $bs->batch_code ?? '',
                                                        'expiry' => $bs->expiry && $bs->expiry != '1900-01-01' ? \Carbon\Carbon::parse($bs->expiry)->format('Y-m-d') : '',
                                                        'expiry_display' => $bs->expiry && $bs->expiry != '1900-01-01' ? sys_date($bs->expiry) : 'N/A',
                                                        'qty' => $stockInUnit
                                                    ];
                                                }
                                            }
                                        }
                                        
                                        // Only pre-populate from the last submission (flashed via withInput()
                                        // in the confirm() catch block). On a clean page load old() returns null
                                        // → fresh state. After a failed Approve the user sees exactly what they
                                        // just selected, not stale data from an earlier session.
                                        $flashedJson      = old('batch_data.' . $detail->id);
                                        $existingBatchData = $flashedJson
                                            ? (json_decode($flashedJson, true) ?: [])
                                            : [];
                                        $currentTransferTotal = 0;
                                        if(!empty($existingBatchData) && is_array($existingBatchData)) {
                                            foreach($existingBatchData as $batch) {
                                                $currentTransferTotal += $batch['qty'];
                                            }
                                        }
                                        $totalTransfer += $currentTransferTotal;
                                    @endphp
                                    <tr class="transfer-row"
                                        data-detail-id="{{ $detail->id }}"
                                        data-product-id="{{ $detail->product_id }}"
                                        data-unit-id="{{ $detail->unit_id }}"
                                        data-unit-qty="{{ $unitDetail ? $unitDetail->qty : 1 }}"
                                        data-warehouse-id="{{ $bom->select_from_location }}"
                                        data-transfer-qty="{{ $detail->quantity }}">
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td>
                                            {{ $detail->producName ?? $detail->item->name ?? 'N/A' }}
                                            @if(count($stockDetails) > 0)
                                                <i class="mdi mdi-information-outline stock-info-icon" 
                                                   onclick="showStockDetails({{ json_encode($stockDetails) }})" 
                                                   title="Click to view batch-wise stock"></i>
                                            @endif
                                        </td>
                                        <td>{{ $detail->unit ?? $detail->unit->name ?? 'N/A' }}</td>
                                        <td>
                                            <div id="selected-batches-container-{{ $detail->id }}" class="multi-batch-container">
                                                @if(!empty($existingBatchData) && is_array($existingBatchData))
                                                    @foreach($existingBatchData as $batch)
                                                        <div class="batch-detail-item">
                                                            <span class="batch-label">Batch:</span> {{ $batch['batch_code'] }} &nbsp;|&nbsp;
                                                            <span class="batch-label">Expiry:</span> {{ isset($batch['expiry']) && $batch['expiry'] != 'N/A' ? sys_date($batch['expiry']) : 'N/A' }} &nbsp;|&nbsp;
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
                                            <span id="available_stock_{{ $detail->id }}"
                                                  class="available-stock-value {{ $availableStock < $detail->quantity ? 'stock-insufficient' : 'stock-available' }}"
                                                  data-original-available="{{ $availableStock }}"
                                                  data-unit-qty-display="{{ $unitDetail ? $unitDetail->qty : 1 }}">
                                                {{ number_format($availableStock, 3) }}
                                            </span>
                                            <div id="cross_row_note_{{ $detail->id }}" style="font-size:11px;color:#e67e22;display:none;"></div>
                                        </td>
                                        <td class="text-center">
                                            <span id="total_transfer_display_{{ $detail->id }}" class="transfer-qty-display">{{ number_format($currentTransferTotal, 3) }}</span>
                                            <input type="hidden" name="transfer_quantity[{{ $detail->id }}]" id="total_transfer_qty_{{ $detail->id }}" value="{{ $currentTransferTotal }}">
                                        </td>
                                        <td class="text-center">
                                            @if(count($stockDetails) == 0)
                                                <span class="badge badge-danger">No Stock</span>
                                                <input type="hidden" name="skip_item[{{ $detail->id }}]" value="1">
                                            @else
                                                <button type="button" class="btn btn-sm btn-success check-stock-action-btn"
                                                    onclick="openMultiStockModal({{ $detail->id }}, {{ $detail->product_id }}, {{ $detail->unit_id }}, {{ $bom->select_from_location }}, {{ $detail->quantity }})">
                                                    <i class="mdi mdi-package-variant"></i> Select Batches
                                                </button>
                                            @endif
                                        </td>
                                        <td class="text-center" style="vertical-align:middle;">
                                            @if(count($stockDetails) == 0)
                                                <input type="checkbox" class="skip-item-checkbox"
                                                       id="skip_item_{{ $detail->id }}"
                                                       data-detail-id="{{ $detail->id }}"
                                                       checked disabled
                                                       style="width:16px; height:16px; cursor:not-allowed; accent-color:#dc3545;"
                                                       title="No stock — will be skipped automatically">
                                            @else
                                                <input type="checkbox" class="skip-item-checkbox"
                                                       id="skip_item_{{ $detail->id }}"
                                                       data-detail-id="{{ $detail->id }}"
                                                       onchange="toggleSkipItem({{ $detail->id }})"
                                                       style="width:16px; height:16px; cursor:pointer; accent-color:#3f3a82;">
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
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <hr>

                        @if($bom->status == 'Draft')
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <div id="unresolvedRowsWarning" class="alert alert-warning" style="display:none;">
                                        <strong>Action needed:</strong> for every item highlighted in red below, either select a batch to transfer
                                        <strong>or</strong> tick "Don't transfer this item" — one of the two is required before you can approve.
                                    </div>
                                    <button type="button" id="approveBtn" class="btn btn-success btn-lg"
                                        onclick="runApproveFlow()">
                                        <i class="mdi mdi-check"></i> Approve Transfer
                                    </button>
                                    <button type="button" class="btn btn-danger btn-lg"
                                        onclick="runRejectFlow()">
                                        <i class="mdi mdi-close"></i> Reject Transfer
                                    </button>
                                    <a href="{{ url('stock-transfer/list') }}" class="btn btn-secondary btn-lg">
                                        <i class="mdi mdi-cancel"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info">
                                <strong>Status:</strong> This transfer has already been {{ strtolower($bom->status) }}.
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
                            <strong>Required Quantity:</strong> <span id="modal_required_qty"></span><br>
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
    updateRowResolutionIndicator();
    if ($.fn.DataTable) {
        $('#transfer-table').DataTable({
            "order": [[0, 'asc']],
            "paging": false,
            "searching": false,
            "info": false,
            "lengthChange": false,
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

function toggleSkipItem(detailId) {
    let checkbox = $(`#skip_item_${detailId}`);
    let row = $(`tr[data-detail-id="${detailId}"]`);

    if (checkbox.is(':checked')) {
        // Clear any partial batch selection and zero the transfer qty
        $('#batch_data_' + detailId).val('{}');
        updateSelectedBatchesDisplay(detailId, {});
        updateTransferDisplay(detailId, 0);

        row.removeClass('row-has-transfer row-completed row-insufficient');
        row.addClass('row-skipped');

        row.find('.check-stock-action-btn').prop('disabled', true);
        if ($(`#skip_item_hidden_${detailId}`).length === 0) {
            $(`<input type="hidden" name="skip_item[${detailId}]" id="skip_item_hidden_${detailId}" value="1">`).appendTo(row.find('td').last());
        }
    } else {
        row.removeClass('row-skipped');
        row.find('.check-stock-action-btn').prop('disabled', false);
        $(`#skip_item_hidden_${detailId}`).remove();
    }

    updateTotalTransferQty();
    updateRowResolutionIndicator();
}

// Tracks whether every row is either resolved (batch selected) or explicitly skipped.
// Disables Approve and shows a warning banner until every row is one or the other —
// a row left at 0 with nothing checked is treated as unresolved, not "transfer nothing".
function updateRowResolutionIndicator() {
    let allResolved = true;

    $('.transfer-row').each(function() {
        let row = $(this);
        let detailId = row.data('detail-id');
        let transferQty = parseFloat($(`#total_transfer_qty_${detailId}`).val()) || 0;
        let isSkipped = $(`#skip_item_${detailId}`).is(':checked') || $(`#skip_item_${detailId}`).is(':disabled');
        let hasNoStockBadge = row.find('.badge-danger').length > 0;

        if (transferQty <= 0 && !isSkipped && !hasNoStockBadge) {
            allResolved = false;
            row.addClass('row-insufficient');
        }
    });

    $('#approveBtn').prop('disabled', !allResolved);
    $('#unresolvedRowsWarning').toggle(!allResolved);
}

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
    
    // Compute base qty already allocated by OTHER rows of this transfer
    // for the same product, so we can subtract it from the available stock.
    let crossRowAllocations = {};
    $('.transfer-row').each(function() {
        let rowDetailId  = $(this).data('detail-id');
        let rowProductId = $(this).data('product-id');
        let rowUnitQty   = parseFloat($(this).data('unit-qty')) || 1;
        if (rowDetailId == currentDetailId || rowProductId != currentProductId) return;
        let rowBatchJson = $('#batch_data_' + rowDetailId).val();
        if (!rowBatchJson || rowBatchJson === '{}' || rowBatchJson === '[]') return;
        try {
            let batches = JSON.parse(rowBatchJson);
            for (let k in batches) {
                let b = batches[k];
                let bKey = (b.batch_code || '') + '|' + (b.expiry || '');
                let baseQty = parseFloat(b.qty || 0) * rowUnitQty;
                crossRowAllocations[bKey] = (crossRowAllocations[bKey] || 0) + baseQty;
            }
        } catch(e) {}
    });

    $.ajax({
        url: "{{ route('check.stock.batchwise') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            product_id: currentProductId,
            unit: currentUnitId,
            fromSelect: currentWarehouseId,
            cross_row_allocations: JSON.stringify(crossRowAllocations)
        },
        success: function(response) {
            if(response.stock && response.stock.length > 0) {
                displayMultiBatchStock(response.stock);
            } else {
                // Check if any cross-row allocations explain the shortage
                let reservedByRows = [];
                $('.transfer-row').each(function() {
                    let rowProductId = $(this).data('product-id');
                    let rowDetailId  = $(this).data('detail-id');
                    if (rowProductId != currentProductId || rowDetailId == currentDetailId) return;
                    let rowBatchJson = $('#batch_data_' + rowDetailId).val();
                    if (!rowBatchJson || rowBatchJson === '{}') return;
                    try {
                        let b = JSON.parse(rowBatchJson);
                        let rowQty = 0;
                        let rowNum = $(`tr[data-detail-id="${rowDetailId}"]`).find('td:first').text().trim();
                        for (let k in b) rowQty += parseFloat(b[k].qty || 0);
                        if (rowQty > 0) reservedByRows.push('Row ' + rowNum + ' (' + rowQty.toFixed(3) + ' units)');
                    } catch(e) {}
                });
                let msg = 'No stock available for this product';
                if (reservedByRows.length) {
                    msg += '<br><small style="color:#e67e22">Stock fully reserved within this transfer by: '
                        + reservedByRows.join(', ') + '</small>';
                }
                $('#multiStockTableBody').html('<tr><td colspan="5" class="text-center text-danger">' + msg + '</td></tr>');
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

        // Auto-fill so user doesn't need to type the qty manually
        transferInput.val(maxQty.toFixed(3));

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

// Recalculate and display effective available stock for all rows of a product,
// subtracting what other rows in this transfer have already allocated.
function updateEffectiveAvailableStock(productId) {
    // Step 1: sum base qty allocated per batch across ALL rows for this product
    let totalAllocatedBase = {}; // { "batchCode|expiry": totalBaseQty }
    $('.transfer-row').each(function() {
        if ($(this).data('product-id') != productId) return;
        let rowUnitQty  = parseFloat($(this).data('unit-qty')) || 1;
        let rowDetailId = $(this).data('detail-id');
        let batchJson   = $('#batch_data_' + rowDetailId).val();
        if (!batchJson || batchJson === '{}' || batchJson === '[]') return;
        try {
            let batches = JSON.parse(batchJson);
            for (let k in batches) {
                let b    = batches[k];
                let bKey = (b.batch_code || '') + '|' + (b.expiry || '');
                totalAllocatedBase[bKey] = (totalAllocatedBase[bKey] || 0)
                    + parseFloat(b.qty || 0) * rowUnitQty;
            }
        } catch(e) {}
    });

    // Step 2: for each row of this product, update the available stock display
    $('.transfer-row').each(function() {
        if ($(this).data('product-id') != productId) return;
        let rowDetailId   = $(this).data('detail-id');
        let rowUnitQty    = parseFloat($(this).data('unit-qty')) || 1;
        let $span         = $('#available_stock_' + rowDetailId);
        let originalAvail = parseFloat($span.data('original-available')) || 0;
        let $note         = $('#cross_row_note_' + rowDetailId);

        // Compute cross-row committed base qty for this row's OWN selection
        let ownBatchJson = $('#batch_data_' + rowDetailId).val();
        let ownAllocBase = 0;
        if (ownBatchJson && ownBatchJson !== '{}' && ownBatchJson !== '[]') {
            try {
                let own = JSON.parse(ownBatchJson);
                for (let k in own) {
                    ownAllocBase += parseFloat(own[k].qty || 0) * rowUnitQty;
                }
            } catch(e) {}
        }

        // Cross-row reserved = total committed - this row's own commitment
        let crossRowBaseQty = 0;
        for (let bKey in totalAllocatedBase) {
            crossRowBaseQty += totalAllocatedBase[bKey];
        }
        crossRowBaseQty -= ownAllocBase;

        let effectiveAvail = Math.max(0, originalAvail - crossRowBaseQty / rowUnitQty);
        $span.text(effectiveAvail.toFixed(3));

        if (crossRowBaseQty > 0) {
            let crossRowUnits = (crossRowBaseQty / rowUnitQty).toFixed(3);
            $note.text('(' + crossRowUnits + ' reserved by other rows in this transfer)').show();
        } else {
            $note.hide();
        }
    });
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
    alert(`Total transfer quantity (${totalSelectedFixed.toFixed(3)}) cannot exceed required quantity (${requiredQtyFixed.toFixed(3)})`);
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
    updateRowResolutionIndicator();
    // Refresh effective available stock display for all rows of same product
    updateEffectiveAvailableStock(currentProductId);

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
            let requiredQty = parseFloat(row.data('transfer-qty'));
            if(currentTotal >= requiredQty) {
                row.addClass('row-completed');
                row.removeClass('row-has-transfer');
            } else if(currentTotal > 0) {
                row.addClass('row-has-transfer');
                row.removeClass('row-completed');
            } else {
                row.removeClass('row-completed row-has-transfer');
            }
            
            updateTotalTransferQty();
            updateRowResolutionIndicator();
            updateEffectiveAvailableStock($(`tr[data-detail-id="${detailId}"]`).data('product-id'));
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

function validateRows() {
    let hasTransfer = false;
    let totalTransfer = 0;
    let errors = [];
    let items = [];
    let firstUnresolvedRow = null;

    $('.transfer-row').each(function() {
        let row = $(this);
        let detailId = row.data('detail-id');
        let productId = row.data('product-id');
        let requiredQty = parseFloat(row.data('transfer-qty'));
        let transferQty = parseFloat($(`#total_transfer_qty_${detailId}`).val()) || 0;
        let batchData = $('#batch_data_' + detailId).val();
        let productName = row.find('td:eq(1)').text().trim();
        let isSkipped = $(`#skip_item_${detailId}`).is(':checked') || $(`#skip_item_${detailId}`).is(':disabled');
        // BUGFIX 2026-10-15: the stock check compares with warehouse_stock_balance,
        // which is in BASE units, so convert this row's unit qty (e.g. CTN x 12).
        let unitQty = parseFloat(row.data('unit-qty')) || 1;

        if(transferQty > 0) {
            hasTransfer = true;
            totalTransfer += transferQty;

            if(!batchData || batchData === '[]' || batchData === '{}' || batchData === '') {
                errors.push(`${productName}: Please select batches for transfer`);
                if (!firstUnresolvedRow) firstUnresolvedRow = row;
            } else {
                let batches = JSON.parse(batchData);
                let batchTotal = 0;
                let batchCount = 0;
                for(let batchCode in batches) {
                    batchTotal += batches[batchCode].qty;
                    batchCount++;
                    items.push({
                        product_id: productId,
                        quantity: batches[batchCode].qty * unitQty,
                        batch_code: batches[batchCode].batch_code || null,
                        expiry: (batches[batchCode].expiry && batches[batchCode].expiry !== 'N/A') ? batches[batchCode].expiry : null
                    });
                }
                if(Math.abs(batchTotal - transferQty) > 0.001) {
                    errors.push(`${productName}: Batch total (${batchTotal.toFixed(3)}) does not match transfer quantity (${transferQty.toFixed(3)})`);
                    if (!firstUnresolvedRow) firstUnresolvedRow = row;
                }
                if(batchCount === 0) {
                    errors.push(`${productName}: Please select at least one batch for transfer`);
                    if (!firstUnresolvedRow) firstUnresolvedRow = row;
                }
            }

            const transferQtyFixed = parseFloat(transferQty.toFixed(3));
            const requiredQtyFixed = parseFloat(requiredQty.toFixed(3));
            if (transferQtyFixed > requiredQtyFixed) {
                errors.push(`${productName}: Transfer quantity (${transferQtyFixed.toFixed(3)}) cannot exceed required quantity (${requiredQtyFixed.toFixed(3)})`);
                if (!firstUnresolvedRow) firstUnresolvedRow = row;
            }
        } else if (!isSkipped) {
            // Nothing selected for this row AND it wasn't explicitly skipped — every
            // row must have either a batch selection or "Don't transfer this item"
            // checked. Required so a row can never sit ambiguously between the two.
            errors.push(`${productName}: select a batch to transfer, OR check "Don't transfer this item" — one of these is required.`);
            row.addClass('row-insufficient');
            if (!firstUnresolvedRow) firstUnresolvedRow = row;
        }
    });

    return { hasTransfer, totalTransfer, errors, items, firstUnresolvedRow };
}

function runApproveFlow() {
    let result = validateRows();

    if(result.errors.length > 0) {
        alert('Please fix the following errors:\n\n' + result.errors.join('\n'));
        if (result.firstUnresolvedRow) {
            $('html, body').animate({ scrollTop: result.firstUnresolvedRow.offset().top - 120 }, 300);
            result.firstUnresolvedRow.addClass('row-flash');
            setTimeout(() => result.firstUnresolvedRow.removeClass('row-flash'), 1500);
        }
        return false;
    }

    if(!result.hasTransfer || result.totalTransfer === 0) {
        alert('Please select batches and enter transfer quantities for at least one item.');
        return false;
    }

    let approveBtn = $('#approveBtn');
    approveBtn.prop('disabled', true).text('Checking stock...');

    // 🚦 Same shared stock-availability check used across the app —
    // confirms the trigger will accept this BEFORE we submit the form.
    $.ajax({
        url: "{{ route('stock.check-availability') }}",
        method: 'POST',
        data: {
            _token: "{{ csrf_token() }}",
            warehouse_id: {{ $bom->select_from_location }},
            items: result.items
        },
        success: function(res) {
            if (res.success) {
                if (!confirm('Are you sure you want to APPROVE this transfer?\n\nTotal Quantity: ' + result.totalTransfer.toFixed(3) + ' units\n\nThis action cannot be undone.')) {
                    approveBtn.prop('disabled', false).html('<i class="mdi mdi-check"></i> Approve Transfer');
                    return;
                }
                $('#actionInput').val('approve');
                document.getElementById('confirmForm').submit();
            } else {
                let lines = (res.shortages || []).map(function(s) {
                    return `${s.product_name}${s.batch_code ? ' (Batch: ' + s.batch_code + ')' : ''}: available ${s.available}, required ${s.required}`;
                }).join('\n');
                alert('Insufficient stock for the following item(s):\n\n' + lines + '\n\nPlease select a different batch/warehouse or reduce the quantity.');
                approveBtn.prop('disabled', false).html('<i class="mdi mdi-check"></i> Approve Transfer');
            }
        },
        error: function() {
            alert('Could not verify stock availability. Please try again.');
            approveBtn.prop('disabled', false).html('<i class="mdi mdi-check"></i> Approve Transfer');
        }
    });

    return false;
}

function runRejectFlow() {
    if (confirm('Are you sure you want to REJECT this stock transfer?')) {
        $('#actionInput').val('reject');
        document.getElementById('confirmForm').submit();
    }
}

$(document).on('wheel', 'input[type=number]', function (e) {
    $(this).blur();
});
</script>
@endsection