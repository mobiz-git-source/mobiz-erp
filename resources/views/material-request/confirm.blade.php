@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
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
    .stock-warning {
        color: #ffc107;
        font-weight: bold;
    }
    .stock-cell {
        background-color: #e9ecef;
    }
    .batch-code-input, .expiry-input {
        background-color: #fff3cd;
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
    .check-stock-btn {
        cursor: pointer;
        color: #28a745;
        margin-left: 5px;
        font-size: 16px;
    }
    .check-stock-btn:hover {
        color: #218838;
    }
    .batch-stock-details {
        font-size: 11px;
        color: #6c757d;
        margin-top: 2px;
    }
    .stock-select-row {
        cursor: pointer;
        transition: background-color 0.2s;
    }
    .stock-select-row:hover {
        background-color: #f0f0f0;
    }
    .stock-select-row.selected {
        background-color: #d4edda;
    }
    .selected-batch-info {
        font-size: 11px;
        margin-top: 5px;
        padding: 5px;
        background-color: #e8f0fe;
        border-radius: 3px;
    }
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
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
    .selected-batch-tag .remove-batch {
        cursor: pointer;
        margin-left: 5px;
        font-weight: bold;
    }
    .multi-batch-container {
        max-height: 100px;
        overflow-y: auto;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 5px;
        background-color: #f8f9fa;
    }
    .transfer-qty-display {
        font-weight: bold;
        font-size: 14px;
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
      <div class="mz-hero"><div><h1>Confirm Material Request</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('material-request/draft-list')])</div></div>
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

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <table width="100%">
                                <tr>
                                    <td width="30%"><strong>Request No:</strong></td>
                                    <td>{{ $request->request_no }}</td>
                                </tr>
                                <tr>
                                    <td width="30%"><strong>Production Order:</strong></td>
                                    <td>{{ ($orderNos ?? '') ?: (optional($request->productionOrder)->invoice_no ?? '-') }}</td>
                                </tr>
                                <tr>
                                    <td width="30%"><strong>Request Date:</strong></td>
                                    <td>{{ sys_date($request->request_date) }}</td>
                                </tr>
                                <tr>
                                    <td width="30%"><strong>Workcenter:</strong></td>
                                    <td>{{ $request->workcenter->name ?? '-' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table width="100%">
                                <tr>
                                    <td width="30%"><strong>From Warehouse:</strong></td>
                                    <td>
                                        {{-- (2026-12-14) chosen here, at transfer: the requester does not choose it --}}
                                        @if($request->status === 'Request')
                                            <select id="mrFrom" class="form-control form-control-sm" style="max-width:260px;display:inline-block;{{ $fromId ? '' : 'border-color:#dc2626;' }}">
                                                <option value="">Choose the From location</option>
                                                @foreach($fromWarehouses as $w)<option value="{{ $w->id }}" {{ (int) $fromId === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach
                                            </select>
                                        @else
                                            {{ $request->fromWarehouse->name ?? '-' }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td width="30%"><strong>To Warehouse:</strong></td>
                                    <td>{{ $request->toWarehouse->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td width="30%"><strong>Shift:</strong></td>
                                    <td>{{ $request->shift->name ?? '-' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($request->narration)
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <strong>Narration:</strong> {{ $request->narration }}
                            </div>
                        </div>
                    @endif

                    @if($request->status === 'Request' && !$fromId)
                        <div class="alert alert-warning" style="margin-bottom:12px;">Choose the <b>From location</b> above: the stock and batches below are of that location, and it is needed to transfer.</div>
                    @endif
                    <form action="{{ route('material-request.confirm', $request->id) }}" method="POST" id="confirmForm">
                        @csrf
                        <input type="hidden" name="from_warehouse_id" value="{{ $fromId ?: '' }}">
                        <div class="table-responsive">
                            <table class="table table-hover" id="transfer-table">
                                <thead>
                                    <tr style="background-color: #f5f5f5;">
                                        <th width="3%" class="text-center">S.No</th>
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
                                        $totalRequested = 0;
                                        $totalAvailable = 0;
                                    @endphp
                                    @foreach($request->details as $key => $detail)
                                    @php
                                        $alreadyTransferred = $detail->transferred_quantity ?? 0;
                                        $remainingToTransfer = $detail->requested_quantity - $alreadyTransferred;
                                        $availableStock = 0;
                                        $stockDetails = [];
                                        $unitDetail = App\Models\ProductDetail::where('product_id', $detail->product_id)
                                            ->where('unit', $detail->unit_id)
                                            ->first();
                                        
                                        // Read from warehouse_stock_balance — same table the trigger enforces against.
                                        // Filtered by store_id so cross-store phantom stock is impossible.
if($unitDetail && $unitDetail->qty > 0) {
    $balanceRows = DB::table('warehouse_stock_balance')
        ->where('store_id', auth()->user()->store_id)
        ->where('item_id', $detail->product_id)
        ->where('warehouse_id', $fromId)
        ->where('branch_id', 0)
        ->select('batch_code', 'expiry', 'balance_qty')
        ->get();

    $availableBaseQty = $balanceRows->sum('balance_qty');
    $availableStock   = round($availableBaseQty / $unitDetail->qty, 3);

    foreach($balanceRows as $bs) {
        $stockInUnit = round($bs->balance_qty / $unitDetail->qty, 3);
        if($stockInUnit > 0) {
            $stockDetails[] = [
                'batch_code'    => $bs->batch_code ?? '',
                'expiry'        => $bs->expiry && $bs->expiry != '1900-01-01' ? \Carbon\Carbon::parse($bs->expiry)->format('Y-m-d') : '',
                'expiry_display'=> $bs->expiry && $bs->expiry != '1900-01-01' ? sys_date($bs->expiry) : 'N/A',
                'qty'           => $stockInUnit
            ];
        }
    }
}

$stockStatus = 'danger';
$statusText = 'Insufficient';
if($remainingToTransfer <= 0) {
    $stockStatus = 'success';
    $statusText = 'Completed';
} elseif($availableStock >= $remainingToTransfer) {
    $stockStatus = 'success';
    $statusText = 'Sufficient';
} elseif($availableStock > 0 && $availableStock < $remainingToTransfer) {
    $stockStatus = 'warning';
    $statusText = 'Partial Stock';
} elseif($availableStock < 0) {
    $stockStatus = 'danger';
    $statusText = 'Negative Stock'; // Add this status
}
                                        
                                        // Use flashed input (withInput() on error) so batch selections only
                                        // show after a failed submit — not from a previous session in the DB.
                                        $flashedJson       = old('batch_data.' . $detail->id);
                                        $existingBatchData = $flashedJson
                                            ? (json_decode($flashedJson, true) ?: [])
                                            : [];
                                    @endphp
                                    <tr class="transfer-row"
                                        data-detail-id="{{ $detail->id }}"
                                        data-remaining="{{ $remainingToTransfer }}"
                                        data-available="{{ $availableStock }}"
                                        data-product-id="{{ $detail->product_id }}"
                                        data-unit-id="{{ $detail->unit_id }}"
                                        data-unit-qty="{{ $unitDetail ? $unitDetail->qty : 1 }}"
                                        data-requested="{{ $detail->requested_quantity }}">
                                        <td class="text-center">{{ $key + 1 }}</td>
                                        <td>
                                            {{ $detail->product->name ?? '-' }}
                                            <input type="hidden" name="detail_ids[]" value="{{ $detail->id }}">
                                            @if(count($stockDetails) > 0)
                                                <i class="mdi mdi-information-outline stock-info-icon" 
                                                   onclick="showStockDetails({{ json_encode($stockDetails) }})" 
                                                   title="Click to view batch-wise stock"></i>
                                            @endif
                                        </td>
                                        <td>{{ $detail->unit->name ?? '-' }}</td>
                                        <td>
                                            @if($remainingToTransfer > 0)
                                                <div id="selected-batches-container-{{ $detail->id }}" class="multi-batch-container">
                                                    @if(!empty($existingBatchData) && is_array($existingBatchData))
                                                        @foreach($existingBatchData as $batchKey => $batch)
                                                            <div class="batch-detail-item">
                                                                <span class="batch-label">Batch:</span> {{ $batch['batch_code'] }} &nbsp;|&nbsp;
                                                                <span class="batch-label">Expiry:</span> {{ isset($batch['expiry']) && $batch['expiry'] != 'N/A' ? sys_date($batch['expiry']) : 'N/A' }} &nbsp;|&nbsp;
                                                                <span class="batch-label">Qty:</span> {{ number_format($batch['qty'], 3) }}
                                                                <span class="remove-batch" onclick="removeBatch('{{ $detail->id }}', '{{ $batchKey }}')" style="float: right; cursor: pointer; color: #dc3545;">&times;</span>
                                                            </div>
                                                        @endforeach
                                                    @else
                                                        <small class="text-muted">No batches selected</small>
                                                    @endif
                                                </div>
                                                <input type="hidden" name="batch_data[{{ $detail->id }}]" id="batch_data_{{ $detail->id }}" value="{{ json_encode($existingBatchData) }}">
                                                <!-- <button type="button" class="btn btn-sm btn-success mt-2" 
                                                    onclick="openMultiStockModal({{ $detail->id }}, {{ $detail->product_id }}, {{ $detail->unit_id }}, {{ (int) $fromId }})">
                                                    <i class="mdi mdi-package-variant"></i> Check Stock
                                                </button> -->
                                            @else
                                                @if(!empty($existingBatchData) && is_array($existingBatchData))
                                                    <div class="multi-batch-container">
                                                        @foreach($existingBatchData as $batch)
                                                            <div class="batch-detail-item">
                                                                <span class="batch-label">Batch:</span> {{ $batch['batch_code'] }} &nbsp;|&nbsp;
                                                                <span class="batch-label">Expiry:</span> {{ isset($batch['expiry']) && $batch['expiry'] != 'N/A' ? sys_date($batch['expiry']) : 'N/A' }} &nbsp;|&nbsp;
                                                                <span class="batch-label">Qty:</span> {{ number_format($batch['qty'], 3) }}
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-muted">Completed</span>
                                                @endif
                                            @endif
                                        </td>
                                        <td class="text-right">{{ number_format($detail->requested_quantity, 3) }}</td>
                                        <td class="text-right">
                                            <span id="available_stock_{{ $detail->id }}"
                                                  class="available-stock-value {{ $availableStock < $remainingToTransfer ? 'stock-insufficient' : 'stock-available' }}"
                                                  data-original-available="{{ $availableStock }}">
                                                {{ number_format($availableStock, 3) }}
                                            </span>
                                            <div id="cross_row_note_{{ $detail->id }}" style="font-size:11px;color:#e67e22;display:none;"></div>
                                            <input type="hidden" id="available_stock_value_{{ $detail->id }}" value="{{ $availableStock }}">
                                            <input type="hidden" id="requested_qty_{{ $detail->id }}" value="{{ $detail->requested_quantity }}">
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $currentTransferTotal = 0;
                                                if(!empty($existingBatchData) && is_array($existingBatchData)) {
                                                    foreach($existingBatchData as $batch) {
                                                        $currentTransferTotal += $batch['qty'];
                                                    }
                                                }
                                            @endphp
                                            <span id="total_transfer_display_{{ $detail->id }}" class="transfer-qty-display">{{ number_format($currentTransferTotal, 3) }}</span>
                                            <input type="hidden" name="transfer_quantity[{{ $detail->id }}]" id="total_transfer_qty_{{ $detail->id }}" value="{{ $currentTransferTotal }}">
                                        </td>
                                        <td class="text-center">
                                            @if(count($stockDetails) == 0)
                                                <span class="badge badge-danger">No Stock</span>
                                                <input type="hidden" name="skip_item[{{ $detail->id }}]" value="1">
                                            @else
                                                <button type="button" class="btn btn-sm btn-success mt-2 check-stock-action-btn"
                                                    onclick="openMultiStockModal({{ $detail->id }}, {{ $detail->product_id }}, {{ $detail->unit_id }}, {{ (int) $fromId }})">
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
                                        <td colspan="4" class="text-right"><strong>Totals:</strong></td>
                                        <td class="text-right"><strong id="total-requested">{{ number_format($totalRequested, 3) }}</strong></td>
                                        <td class="text-right"><strong id="total-available">{{ number_format($totalAvailable, 3) }}</strong></td>
                                        <td class="text-center"><strong id="total-transfer-qty">
                                            @php
                                                $grandTotal = 0;
                                                foreach($request->details as $detail) {
                                                    $batchData = $detail->batch_data ? json_decode($detail->batch_data, true) : [];
                                                    if(!empty($batchData)) {
                                                        foreach($batchData as $batch) {
                                                            $grandTotal += $batch['qty'];
                                                        }
                                                    }
                                                }
                                                echo number_format($grandTotal, 3);
                                            @endphp
                                        </strong></td>
                                        <td></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                             </table>
                        </div>

                        <hr>

                        @if($request->status == 'Request')
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <div id="unresolvedRowsWarning" class="alert alert-warning" style="display:none;">
                                        <strong>Action needed:</strong> for every item highlighted in red below, either select a batch to transfer
                                        <strong>or</strong> tick "Don't transfer this item" — one of the two is required before you can approve.
                                    </div>
                                    <button type="submit" name="action" value="approve" class="btn btn-success btn-lg" id="approveBtn" @if(!$fromId) disabled title="Choose the From location first" @endif
                                        onclick="return validateAndConfirm()">
                                        <i class="mdi mdi-check"></i> Approve & Transfer
                                    </button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger btn-lg"
                                        onclick="return confirm('Are you sure you want to REJECT this material request?')">
                                        <i class="mdi mdi-close"></i> Reject Request
                                    </button>
                                    <a href="{{ url('material-request/draft-list') }}" class="btn btn-secondary btn-lg">
                                        <i class="mdi mdi-cancel"></i> Cancel
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info">
                                <strong>Status:</strong> This request has already been {{ strtolower($request->status) }}.
                            </div>
                            <div class="row">
                                <div class="col-md-12 text-center">
                                    <a href="{{ url('material-request/list') }}" class="btn btn-primary">Back to List</a>
                                </div>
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
                    <i class="mdi mdi-package-variant"></i> Select Multiple Batches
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
                            <strong>Requested Quantity:</strong> <span id="modal_requested_qty"></span><br>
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
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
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
// (2026-12-14) From location: chosen at transfer; changing it reloads the page with that location's stock
var MR_FROM = {{ (int) $fromId }};
$(document).on('change', '#mrFrom', function () {
    var u = new URL(window.location.href);
    if (this.value) u.searchParams.set('from', this.value); else u.searchParams.delete('from');
    window.location.href = u.toString();
});
</script>
<script>
var currentDetailId = null;
var currentProductId = null;
var currentUnitId = null;
var currentWarehouseId = null;
var currentRemainingQty = null;
var currentRequestedQty = null;
var currentAlreadySelected = 0;
var selectedBatches = {};

// Turn a precise available-stock float into a 3-decimal qty WITHOUT
// rounding up past what's truly in stock. Standard .toFixed(3) rounds
// (e.g. 162.2354 -> "162.235"), which can auto-fill a transfer quantity
// that exceeds the real balance — passes every client-side check (which
// compares against the same rounded number) but gets rejected by the
// server's stricter unrounded comparison.
// Only ever use this for values that become the actual submitted qty;
// display-only text can keep normal rounding.
function floorTo3(num) {
    // Tiny epsilon guards against the opposite float error, e.g.
    // 1.69 * 1000 landing on 1689.9999999999998 and flooring to 1.689
    // instead of the intended 1.690.
    return Math.floor(num * 1000 + 1e-6) / 1000;
}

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

function openMultiStockModal(detailId, productId, unitId, warehouseId) {
    currentDetailId = detailId;
    currentProductId = productId;
    currentUnitId = unitId;
    currentWarehouseId = warehouseId;
    
    // Get product and unit names
    let productName = $(`tr[data-detail-id="${detailId}"] td:eq(1)`).text().trim();
    let unitName = $(`tr[data-detail-id="${detailId}"] td:eq(2)`).text().trim();
    let requestedQty = parseFloat($(`tr[data-detail-id="${detailId}"]`).data('requested'));
    
    // Get currently selected batches for this detail
    let existingBatchData = $('#batch_data_' + detailId).val();
    if(existingBatchData && existingBatchData !== '[]' && existingBatchData !== '') {
        selectedBatches = JSON.parse(existingBatchData);
        // Store the originally selected batches to identify which ones were pre-selected
        window.preSelectedBatches = JSON.parse(JSON.stringify(selectedBatches));
    } else {
        selectedBatches = {};
        window.preSelectedBatches = {};
    }
    
    currentAlreadySelected = getCurrentTotalForDetail(detailId);
    currentRemainingQty = requestedQty - currentAlreadySelected;
    currentRequestedQty = requestedQty;
    
    $('#modal_product_name').text(productName);
    $('#modal_unit_name').text(unitName);
    $('#modal_requested_qty').text(requestedQty.toFixed(3));
    $('#modal_already_selected').text(currentAlreadySelected.toFixed(3));
    $('#modal_remaining_qty').text(currentRemainingQty.toFixed(3));
    
    // Load batch stock data
    loadMultiBatchStock();
    
    $('#multiStockModal').modal('show');
}

function loadMultiBatchStock() {
    $('#multiStockTableBody').html('<tr><td colspan="5" class="text-center">Loading stock data...</td></tr>');
    
    // Compute base qty already allocated by OTHER rows for same product
    let crossRowAllocations = {};
    $('.transfer-row').each(function() {
        let rowDetailId  = $(this).data('detail-id');
        let rowProductId = $(this).data('product-id');
        let rowUnitQty   = parseFloat($(this).data('unit-qty')) || 1;
        if (rowDetailId == currentDetailId || rowProductId != currentProductId) return;
        let batchJson = $('#batch_data_' + rowDetailId).val();
        if (!batchJson || batchJson === '{}' || batchJson === '[]') return;
        try {
            let batches = JSON.parse(batchJson);
            for (let k in batches) {
                let b = batches[k];
                let bKey = (b.batch_code || '') + '|' + (b.expiry || '');
                crossRowAllocations[bKey] = (crossRowAllocations[bKey] || 0)
                    + parseFloat(b.qty || 0) * rowUnitQty;
            }
        } catch(e) {}
    });

    $.ajax({
        url: "{{ route('material-request.request-stock-batchwise') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            product_id: currentProductId,
            unit: currentUnitId,
            from_warehouse_id: currentWarehouseId,
            cross_row_allocations: JSON.stringify(crossRowAllocations)
        },
        success: function(response) {
            if(response.stock && response.stock.length > 0) {
                displayMultiBatchStock(response.stock);
            } else {
                let reservedByRows = [];
                $('.transfer-row').each(function() {
                    let rowProductId = $(this).data('product-id');
                    let rowDetailId  = $(this).data('detail-id');
                    if (rowProductId != currentProductId || rowDetailId == currentDetailId) return;
                    let bJson = $('#batch_data_' + rowDetailId).val();
                    if (!bJson || bJson === '{}') return;
                    try {
                        let b = JSON.parse(bJson); let rowQty = 0;
                        let rowNum = $(`tr[data-detail-id="${rowDetailId}"]`).find('td:first').text().trim();
                        for (let k in b) rowQty += parseFloat(b[k].qty || 0);
                        if (rowQty > 0) reservedByRows.push('Row ' + rowNum + ' (' + rowQty.toFixed(3) + ' units)');
                    } catch(e) {}
                });
                let msg = 'No stock available for this product';
                if (reservedByRows.length) {
                    msg += '<br><small style="color:#e67e22">Reserved within this transfer by: '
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
        let batchStockQty = parseFloat(stock.qty);
        // KEY FIX: two rows can share the same batch_code with different
        // expiry dates (real, valid case — e.g. two GRNs recorded under the
        // same lot code). Keying selectedBatches by batch_code alone made
        // the second such row silently overwrite the first, dropping its
        // quantity from the actual submission while both checkboxes still
        // appeared checked in the UI. Key by batch_code + expiry instead,
        // matching the bKey convention already used for cross-row allocation
        // elsewhere in this file.
        let batchKey = (stock.batch_code || '') + '|' + (stock.expiry || '');
        let alreadySelected = selectedBatches[batchKey] ? selectedBatches[batchKey].qty : 0;
        let remainingAvailable = batchStockQty - alreadySelected;
        
        // Handle negative stock - still show but limit transfer to 0
        let isNegativeStock = batchStockQty < 0;
        let isAlreadySelectedBatch = alreadySelected > 0;
        let maxTransferQty = isNegativeStock ? 0 : Math.max(0, remainingAvailable);
        
        // For new selections, limit by remaining needed
        if (!isAlreadySelectedBatch && !isNegativeStock) {
            let currentNewTotal = getCurrentModalNewTotal();
            let remainingNeeded = currentRemainingQty - currentNewTotal;
            maxTransferQty = Math.min(maxTransferQty, remainingNeeded);
        }
        
        let stockClass = batchStockQty < 0 ? 'stock-insufficient' : 'stock-available';
        
        html += `<tr class="stock-select-row" data-batch-code="${stock.batch_code}" data-batch-key="${batchKey}">
                    <td class="text-center">
                        <input type="checkbox" class="batch-checkbox" data-batch-code="${stock.batch_code}" data-batch-key="${batchKey}"
                               data-available="${batchStockQty}" data-max="${maxTransferQty}"
                               ${alreadySelected > 0 ? 'checked' : ''} 
                               ${(isAlreadySelectedBatch || isNegativeStock || maxTransferQty <= 0) ? 'disabled' : ''}
                               onchange="toggleBatchSelection(this, '${batchKey}', ${batchStockQty}, ${maxTransferQty})">
                      </td>
                      <td>
                        <strong>${stock.batch_code}</strong>
                        <input type="hidden" id="batch_code_${index}" value="${stock.batch_code}">
                        <input type="hidden" id="batch_expiry_${index}" value="${stock.expiry}">
                        ${isNegativeStock ? '<br><small class="text-danger">Negative Stock</small>' : ''}
                      </td>
                      <td>
                        ${stock.expiry_display}
                      </td>
                    <td class="text-right">
                        <span class="${stockClass}">${batchStockQty.toFixed(3)}</span>
                        <input type="hidden" id="available_qty_${index}" value="${batchStockQty}">
                      </td>
                    <td class="text-center">
                        <input type="number" 
                               id="transfer_qty_${index}"
                               class="form-control transfer-qty-select text-right" 
                               value="${alreadySelected.toFixed(3)}"
                               min="0" 
                               max="${maxTransferQty}"
                               step="0.001"
                               style="width: 120px; margin: 0 auto;"
                               data-batch-code="${stock.batch_code}"
                               data-batch-key="${batchKey}"
                               data-available="${batchStockQty}"
                               ${(isAlreadySelectedBatch || isNegativeStock || maxTransferQty <= 0) ? 'readonly disabled' : ''}
                               onchange="updateBatchTransferQty(this, '${batchKey}', ${batchStockQty})">
                        ${isNegativeStock ? '<br><small class="text-danger">Cannot transfer negative stock</small>' : ''}
                      </td>
                    </tr>`;
    });
    $('#multiStockTableBody').html(html);
    updateSelectedBatchesSummary();
}

function getCurrentModalNewTotal() {
    let total = 0;
    for(let batchKey in selectedBatches) {
        // Only count batches that are NOT from previous confirmation
        // We need to identify which batches were already selected before opening modal
        if (!window.preSelectedBatches || !window.preSelectedBatches[batchKey]) {
            total += selectedBatches[batchKey].qty;
        }
    }
    return total;
}
function toggleBatchSelection(checkbox, batchKey, availableQty, maxQty) {
    let transferInput = $(checkbox).closest('tr').find('.transfer-qty-select');
    let currentNewTotal = getCurrentModalNewTotal();
    let alreadySelected = selectedBatches[batchKey] ? selectedBatches[batchKey].qty : 0;
    
    // Check if this is a pre-selected batch (from previous confirmation)
    if (window.preSelectedBatches && window.preSelectedBatches[batchKey]) {
        // This batch is already confirmed, cannot be changed
        checkbox.checked = true;
        alert("This batch is already selected and cannot be modified. To change it, please remove it from the main table first.");
        return;
    }
    
    if(checkbox.checked) {
        // Calculate available space for new selection
        let availableSpace = currentRemainingQty - currentNewTotal;
        let finalMaxQty = Math.min(maxQty, availableSpace);
        
        if(finalMaxQty <= 0) {
            alert(`Cannot select more batches. Total selected already meets the requested quantity. Remaining needed: ${currentRemainingQty.toFixed(3)}, Already selected in this session: ${currentNewTotal.toFixed(3)}`);
            checkbox.checked = false;
            return;
        }
        
        transferInput.prop('disabled', false);
        transferInput.attr('max', finalMaxQty);
        
        let currentValue = parseFloat(transferInput.val()) || 0;
        if(currentValue > finalMaxQty || currentValue === 0) {
            transferInput.val(floorTo3(finalMaxQty).toFixed(3));
        } else if(currentValue > 0) {
            // Keep current value but ensure it doesn't exceed max
            transferInput.val(floorTo3(Math.min(currentValue, finalMaxQty)).toFixed(3));
        }
    } else {
        transferInput.prop('disabled', true);
        transferInput.val(0);
    }
    
    updateBatchSelectionData();
}

function updateBatchTransferQty(input, batchKey, availableQty) {
    let value = parseFloat($(input).val()) || 0;
    let maxQty = parseFloat($(input).attr('max'));
    let checkbox = $(input).closest('tr').find('.batch-checkbox');
    let currentNewTotal = getCurrentModalNewTotal();
    let alreadySelected = selectedBatches[batchKey] ? selectedBatches[batchKey].qty : 0;
    
    // Check if this is a pre-selected batch
    if (window.preSelectedBatches && window.preSelectedBatches[batchKey]) {
        alert("This batch is already selected and cannot be modified.");
        $(input).val(alreadySelected.toFixed(3));
        return;
    }
    
    // Calculate new total for new selections only
    let newNewTotal = currentNewTotal - alreadySelected + value;
    
    // Validate against remaining needed (epsilon-tolerant — see note above)
    if(newNewTotal - currentRemainingQty > 0.001) {
        let maxAllowed = currentRemainingQty - (currentNewTotal - alreadySelected);
        maxAllowed = Math.min(maxAllowed, maxQty);
        if(maxAllowed < 0) maxAllowed = 0;
        maxAllowed = floorTo3(maxAllowed);
        alert(`Transfer quantity cannot exceed remaining needed (${currentRemainingQty.toFixed(3)}). Maximum allowed for this batch: ${maxAllowed.toFixed(3)}`);
        $(input).val(maxAllowed.toFixed(3));
        value = maxAllowed;
    }
    
    // Validate against batch available stock
    if(value > maxQty) {
        let cappedMax = floorTo3(maxQty);
        alert(`Transfer quantity cannot exceed ${cappedMax.toFixed(3)}`);
        $(input).val(cappedMax.toFixed(3));
        value = cappedMax;
    }
    
    if(value < 0) {
        $(input).val(0);
        value = 0;
    }
    
    // Update checkbox state
    if(value === 0 && checkbox.prop('checked')) {
        checkbox.prop('checked', false);
        $(input).prop('disabled', true);
    } else if(value > 0 && !checkbox.prop('checked')) {
        checkbox.prop('checked', true);
        $(input).prop('disabled', false);
    }
    
    updateBatchSelectionData();
}

function updateBatchSelectionData() {
    let newSelectedBatches = {};
    let totalSelected = 0;
    let totalNewSelected = 0;
    
    // First, preserve the pre-selected batches
    if (window.preSelectedBatches) {
        for(let batchKey in window.preSelectedBatches) {
            newSelectedBatches[batchKey] = window.preSelectedBatches[batchKey];
            totalSelected += window.preSelectedBatches[batchKey].qty;
        }
    }
    
    // Then add/modify new selections from the modal
    $('#multiStockTableBody .stock-select-row').each(function() {
        let checkbox = $(this).find('.batch-checkbox');
        let batchCode = checkbox.data('batch-code');
        let batchKey = checkbox.data('batch-key');
        let transferInput = $(this).find('.transfer-qty-select');
        
        // Skip if this is a pre-selected batch
        if (window.preSelectedBatches && window.preSelectedBatches[batchKey]) {
            return;
        }
        
        if(checkbox.prop('checked')) {
            let qty = parseFloat(transferInput.val()) || 0;
            if(qty > 0) {
                let expiryInput = $(this).find('[id^="batch_expiry_"]');
                let expiry = expiryInput.val() || '';
                newSelectedBatches[batchKey] = {
                    batch_code: batchCode,
                    expiry: expiry,
                    qty: qty
                };
                totalSelected += qty;
                totalNewSelected += qty;
            }
        }
    });
    
    selectedBatches = newSelectedBatches;
    updateSelectedBatchesSummary();
}

function getCurrentModalTotal() {
    let total = 0;
    for(let batchKey in selectedBatches) {
        total += selectedBatches[batchKey].qty;
    }
    return total;
}

function updateSelectedBatchesSummary() {
    let summaryHtml = '';
    let totalQty = 0;
    
    for(let batchKey in selectedBatches) {
        let batch = selectedBatches[batchKey];
        let expiryDisplay = 'N/A';

if (
    batch.expiry &&
    batch.expiry !== 'N/A' &&
    !isNaN(Date.parse(batch.expiry))
) {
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
    let totalSelected = getCurrentModalTotal();
    
    if(totalSelected <= 0) {
        alert('Please select at least one batch with transfer quantity greater than 0');
        return;
    }
    
    // Use a small epsilon, not a strict >, when comparing summed floats.
    // Six decimal values summed in JS (e.g. 162.24+682+40+1.69+110+2.07)
    // can land a few units of last place above the true total — real math
    // says 998.00, IEEE-754 says 998.0000000000001 — and a strict >
    // rejects an exact, valid full allocation. Matches the 0.01 tolerance
    // already used for the batchTotal/transferQty check elsewhere in this
    // file.
    if(totalSelected - currentRequestedQty > 0.001) {
        alert(`Total transfer quantity (${totalSelected.toFixed(3)}) cannot exceed requested quantity (${currentRequestedQty.toFixed(3)})`);
        return;
    }
    
    // Save selected batches to hidden input
    $('#batch_data_' + currentDetailId).val(JSON.stringify(selectedBatches));
    
    // Update the display of selected batches in the main table
    updateSelectedBatchesDisplay(currentDetailId, selectedBatches);
    
    // Update total transfer quantity
    updateTransferDisplay(currentDetailId, totalSelected);
    
    // Update remaining quantity in row data
    let row = $(`tr[data-detail-id="${currentDetailId}"]`);
    let newRemaining = currentRequestedQty - totalSelected;
    row.data('remaining', newRemaining);
    
    // Update row styling
    if(totalSelected >= currentRequestedQty) {
        row.addClass('row-completed');
        row.removeClass('row-has-transfer row-insufficient');
    } else if(totalSelected > 0) {
        row.addClass('row-has-transfer');
        row.removeClass('row-completed row-insufficient');
    }
    
    updateTotalTransferQty();
    updateRowResolutionIndicator();
    
    // Refresh effective available stock for all rows of same product
    updateEffectiveAvailableStock(currentProductId);

    // Close modal
    $('#multiStockModal').modal('hide');
}

function updateEffectiveAvailableStock(productId) {
    let totalAllocatedBase = {};
    $('.transfer-row').each(function() {
        if ($(this).data('product-id') != productId) return;
        let rowUnitQty  = parseFloat($(this).data('unit-qty')) || 1;
        let rowDetailId = $(this).data('detail-id');
        let batchJson   = $('#batch_data_' + rowDetailId).val();
        if (!batchJson || batchJson === '{}' || batchJson === '[]') return;
        try {
            let b = JSON.parse(batchJson);
            for (let k in b) {
                let bKey = (b[k].batch_code || '') + '|' + (b[k].expiry || '');
                totalAllocatedBase[bKey] = (totalAllocatedBase[bKey] || 0)
                    + parseFloat(b[k].qty || 0) * rowUnitQty;
            }
        } catch(e) {}
    });
    $('.transfer-row').each(function() {
        if ($(this).data('product-id') != productId) return;
        let rowDetailId   = $(this).data('detail-id');
        let rowUnitQty    = parseFloat($(this).data('unit-qty')) || 1;
        let $span         = $('#available_stock_' + rowDetailId);
        let originalAvail = parseFloat($span.data('original-available')) || 0;
        let $note         = $('#cross_row_note_' + rowDetailId);
        let ownBatchJson  = $('#batch_data_' + rowDetailId).val();
        let ownAllocBase  = 0;
        if (ownBatchJson && ownBatchJson !== '{}') {
            try {
                let own = JSON.parse(ownBatchJson);
                for (let k in own) ownAllocBase += parseFloat(own[k].qty || 0) * rowUnitQty;
            } catch(e) {}
        }
        let crossBase = 0;
        for (let bKey in totalAllocatedBase) crossBase += totalAllocatedBase[bKey];
        crossBase -= ownAllocBase;
        let effectiveAvail = Math.max(0, originalAvail - crossBase / rowUnitQty);
        $span.text(effectiveAvail.toFixed(3));
        if (crossBase > 0) {
            $note.text('(' + (crossBase / rowUnitQty).toFixed(3) + ' reserved by other rows)').show();
        } else {
            $note.hide();
        }
    });
}

function updateSelectedBatchesDisplay(detailId, batches) {
    let container = $(`#selected-batches-container-${detailId}`);
    container.empty();
    
    for(let batchKey in batches) {
        let batch = batches[batchKey];
      let expiryDisplay = 'N/A';

if (
    batch.expiry &&
    batch.expiry !== 'N/A' &&
    !isNaN(Date.parse(batch.expiry))
) {
    expiryDisplay = new Date(batch.expiry).toLocaleDateString('en-GB');
}
        container.append(`
            <div class="batch-detail-item">
                <span class="batch-label">Batch:</span> ${batch.batch_code} &nbsp;|&nbsp;
                <span class="batch-label">Expiry:</span> ${expiryDisplay} &nbsp;|&nbsp;
                <span class="batch-label">Qty:</span> ${parseFloat(batch.qty).toFixed(3)}
                <span class="remove-batch" onclick="removeBatch('${detailId}', '${batchKey}')" style="float: right; cursor: pointer; color: #dc3545;">&times;</span>
            </div>
        `);
    }
    
    if(Object.keys(batches).length === 0) {
        container.html('<small class="text-muted">No batches selected</small>');
    }
}

function removeBatch(detailId, batchKey) {
    let batchData = $('#batch_data_' + detailId).val();
    if(batchData) {
        let batches = JSON.parse(batchData);
        if(batches[batchKey]) {
            let removedQty = batches[batchKey].qty;
            delete batches[batchKey];
            $('#batch_data_' + detailId).val(JSON.stringify(batches));
            
            // Update display
            updateSelectedBatchesDisplay(detailId, batches);
            
            // Update total transfer quantity
            let currentTotal = getCurrentTotalForDetail(detailId);
            updateTransferDisplay(detailId, currentTotal);
            
            // Update remaining quantity in row data
            let row = $(`tr[data-detail-id="${detailId}"]`);
            let requestedQty = parseFloat(row.data('requested'));
            let newRemaining = requestedQty - currentTotal;
            row.data('remaining', newRemaining);
            
            // Update row styling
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
            updateRowResolutionIndicator();
        }
    }
}

function getCurrentTotalForDetail(detailId) {
    let batchData = $('#batch_data_' + detailId).val();
    if(batchData && batchData !== '[]' && batchData !== '') {
        let batches = JSON.parse(batchData);
        let total = 0;
        for(let batchKey in batches) {
            total += batches[batchKey].qty;
        }
        return total;
    }
    return 0;
}
$(document).on('wheel', 'input[type=number]', function (e) {
    $(this).blur();
});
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

function toggleSkipItem(detailId) {
    let checkbox = $(`#skip_item_${detailId}`);
    let row = $(`tr[data-detail-id="${detailId}"]`);

    if (checkbox.is(':checked')) {
        // Clear any partial batch selection and zero the transfer qty
        $('#batch_data_' + detailId).val('{}');
        updateSelectedBatchesDisplay(detailId, {});
        updateTransferDisplay(detailId, 0);

        row.data('remaining', parseFloat(row.data('requested')));
        row.removeClass('row-has-transfer row-completed row-insufficient');
        row.addClass('row-skipped');

        // Disable the Check Stock button while skipped, and add a hidden flag the server can trust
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
// Used to enable/disable the Approve button and to give the user a clear visual cue
// instead of letting an untouched row silently break the submission later.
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

    $('#approveBtn').prop('disabled', !allResolved || !MR_FROM);   // (2026-12-14) and a From location chosen
    $('#unresolvedRowsWarning').toggle(!allResolved);
}

function validateAndConfirm() {
    // Guard: block a second submit (double-click, double-tap, or a second
    // browser tab on the same request) once approval is already in flight.
    // This is a cheap first line of defense — the real fix is the row lock
    // added server-side in ProductTransferRequestController@approve, which
    // closes the race even across two different tabs/users. This just stops
    // the common "impatient double-click" case before it ever hits the network.
    if ($('#approveBtn').prop('disabled')) {
        return false;
    }

    let hasTransfer = false;
    let totalTransfer = 0;
    let errors = [];
    let firstUnresolvedRow = null;
    
    $('.transfer-row').each(function() {
        let row = $(this);
        let detailId = row.data('detail-id');
        let remainingQty = parseFloat(row.data('remaining'));
        let transferQty = parseFloat($(`#total_transfer_qty_${detailId}`).val()) || 0;
        let batchData = $('#batch_data_' + detailId).val();
        let productName = row.find('td:eq(1)').text().trim();
        let isSkipped = $(`#skip_item_${detailId}`).is(':checked') || $(`#skip_item_${detailId}`).is(':disabled');

        if (transferQty > 0) {
            hasTransfer = true;
            totalTransfer += transferQty;
            
            // Check if batch data exists
            if(!batchData || batchData === '[]' || batchData === '{}' || batchData === '') {
                errors.push(`${productName}: Please select batches for transfer`);
                if (!firstUnresolvedRow) firstUnresolvedRow = row;
            } else {
                let batches = JSON.parse(batchData);
                let batchTotal = 0;
                let batchCount = 0;
                for(let batchKey in batches) {
                    batchTotal += batches[batchKey].qty;
                    batchCount++;
                }
                if(Math.abs(batchTotal - transferQty) > 0.001) {
                    errors.push(`${productName}: Batch total (${batchTotal.toFixed(3)}) does not match transfer quantity (${transferQty.toFixed(3)})`);
                    if (!firstUnresolvedRow) firstUnresolvedRow = row;
                }
                if(batchCount === 0 && transferQty > 0) {
                    errors.push(`${productName}: Please select at least one batch for transfer`);
                    if (!firstUnresolvedRow) firstUnresolvedRow = row;
                }
            }
        } else if (!isSkipped) {
            // Row has nothing selected AND wasn't explicitly skipped — every row MUST
            // have either a batch selection or the "Don't transfer this item" checkbox
            // ticked. This is the exact gap that used to slip through silently and
            // break the backend (server fell back to approved_quantity, causing a
            // mismatch + rollback).
            errors.push(`${productName}: select a batch to transfer, OR check "Don't transfer this item" — one of these is required.`);
            row.addClass('row-insufficient');
            if (!firstUnresolvedRow) firstUnresolvedRow = row;
        }
    });
    
    if(errors.length > 0) {
        alert('Please fix the following before approving:\n\n' + errors.join('\n'));
        if (firstUnresolvedRow) {
            $('html, body').animate({ scrollTop: firstUnresolvedRow.offset().top - 120 }, 300);
            firstUnresolvedRow.addClass('row-flash');
            setTimeout(() => firstUnresolvedRow.removeClass('row-flash'), 1500);
        }
        return false;
    }
    
    if(totalTransfer === 0) {
        alert('Please select batches and enter transfer quantities for at least one item, or mark all items as "Don\'t transfer this item" and reject the request instead.');
        return false;
    }
    
    let confirmed = confirm('Are you sure you want to APPROVE and transfer ' + totalTransfer.toFixed(3) + ' units?\n\nThis action cannot be undone.');

    if (confirmed) {
        // Defer the disable to the next tick. Disabling the submit button
        // SYNCHRONOUSLY inside its own click handler can cause the browser
        // to silently drop that same click's form submission (the button is
        // no longer an enabled submit control by the time the default
        // action runs). setTimeout(...,0) lets the submit fire first.
        setTimeout(function () {
            $('#approveBtn').prop('disabled', true)
                .html('<i class="mdi mdi-loading mdi-spin"></i> Approving...');
        }, 0);
    }

    return confirmed;
}
</script>
@endsection