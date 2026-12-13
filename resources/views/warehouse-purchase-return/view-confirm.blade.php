@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #componentTable td {
        padding: 0;
    }
    .btn-small {
        font-size: 20px;
        padding: 2px 5px;
    }
    table {
    table-layout: fixed;
    width: 100%;
}

td {
    overflow: hidden;
    white-space: nowrap;
}
.product-select {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
}
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Confirm Purchase Return</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('warehouse-purchase-return/pending')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title mb-0">Add Purchase Return</h4>
                        
                    </div>
    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif
                    
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                      {{-- Server-side validation errors --}}
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if (session('error'))
            <div class="alert alert-danger">
              <strong>Error:</strong> {{ session('error') }}
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success">
              {{ session('success') }}
            </div>
          @endif
                    <!-- Form Start -->
                    <form class="form-sample" action="{{ route('warehouse-purchase-return.confirmation') }}" method="post" id="formId">
                        {{ csrf_field() }}
<input type="hidden" name="purchase_id" value="{{$purchase->id}}">
                        <!-- Warehouse, Supplier, Date, and Ref No Section -->
                        <div class="row mb-3">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="warehouse_id" class="required">Select Warehouse:</label>
                                    <select name="warehouse_id" id="warehouse_id" class="form-control" required>
                                        <option value="" {{ !$purchase->warehouse_id ? 'selected' : '' }} disabled>-- Select Warehouse --</option>
                                        @foreach($warehouse as $warehous)
                                            <option value="{{ $warehous->id }}" {{ $purchase->warehouse_id == $warehous->id ? 'selected' : '' }}>
                                                {{ $warehous->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="supplier" class="required">Select Supplier:</label>
                                    <select name="supplier_id" id="supplier_id" class="form-control product-select" required>
                                        @foreach($supplier as $supplier)
                                        @if($supplier->id==$purchase->supplier_id)
                                        <option selected value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                        @else
                                            <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="in_date" class="required">Date:</label>
                                    <input type="text" class="form-control" id="in_date" value="{{ sys_date($purchase->in_date) }}" readonly>
                                    <input type="hidden" name="in_date" value="{{ $purchase->in_date }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_no" class="required">Ref No:</label>
                                    <input type="text" class="form-control" name="ref_no" id="ref_no" value="{{$purchase->ref_no}}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="ref_date" class="required">Ref Date:</label>
                                    <input type="text" class="form-control" id="ref_date_display" value="{{ $purchase->ref_date ? sys_date($purchase->ref_date) : '' }}" readonly>
                                    <input type="hidden" name="ref_date" value="{{ $purchase->ref_date }}">
                                </div>
                            </div>
                        </div>

                        <!-- Product Stock Table -->
                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-striped mt-3" id="componentTable" width="100%">
                                    <thead>
                                        <tr>
                                           <th width="20%">Product</th>
            <th width="9%">Unit</th>
            <th width="9%">Batch</th>
            <th width="9%">Expiry</th>
            <th width="9%">Quantity</th>
            <th width="9%">Rate</th>
            <th width="9%">Vat</th>
            <th width="9%">Total</th>
            <th width="9%">Description</th>
            <th width="8%">Action</th>
   
                                        </tr>
                                    </thead>
                                    <tbody id="stocks-container">
                                    @if($purchase)
                                    @foreach($purchase->detail as $key => $detil)
                                        <tr>
                                            <td >
                                                <select name="stocks[{{ $key }}][product_id]" class="form-control product-select" required>
                                                    @foreach($products as $product)
                                                    @if($detil->item_id==$product->id)
                                                        <option selected value="{{ $product->id }}">{{ $product->name }}</option>
                                                   
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td >
                                                <select name="stocks[{{ $key }}][unit_id]" class="form-control unit-select" required>
                                                    <option value="{{$detil->unit_id}}"> {{$detil->unit}}</option>
                                                </select>
                                            </td>
                                                                     <td >
                                                <div id="batch_display_{{ $key }}">
                                                    @if($detil->batch_code)
                                                        <span title="{{ $detil->batch_code }}">{{ $detil->batch_code }}</span>
                                                    @else
                                                        <small class="text-danger">No batch selected</small>
                                                    @endif
                                                </div>
                                                <input type="hidden" id="original_batch_code_{{ $key }}" name="stocks[{{ $key }}][original_batch_code]" value="{{ $detil->batch_code }}">
                                                <input type="hidden" id="batch_data_{{ $key }}" name="stocks[{{ $key }}][batch_data]" value="">
                                                 </td>
                                            <td >
                                                <div id="expiry_display_{{ $key }}">{{ $detil->expiry ? sys_date($detil->expiry) : '' }}</div>
                                                <input type="hidden" id="original_expiry_{{ $key }}" name="stocks[{{ $key }}][original_expiry]" value="{{ $detil->expiry }}">
                                            </td>
                                            <td >
                                                <input type="text" class="form-control quantity text-end" style="text-align:right;" id="quantity_{{ $key }}" name="stocks[{{ $key }}][quantity]" value="{{$detil->quantity}}" readonly required>
                                            </td>
                                            <td >
                                                <input type="text" class="form-control rate text-end" style="text-align:right;" name="stocks[{{ $key }}][rate]" value="{{$detil->rate}}" readonly required>
                                            </td>
                                            <td >
                                                <input type="text" class="form-control tax_amt text-end" style="text-align:right;" name="stocks[{{ $key }}][tax]" value="{{$detil->tax_amt}}" readonly required>
                                            </td>
                                            <td >
                                                <input type="text" class="form-control amount text-end" style="text-align:right;" name="stocks[{{ $key }}][total]" value="{{$detil->amount}}" required readonly>
                                            </td>
                                               <td >
                                                <input type="text" class="form-control amount" name="stocks[{{ $key }}][description]" value="{{$detil->product_description}}"  readonly>
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    // base units per entered unit — the stock check works in base units
                                                    $unitQty = (float) (\App\Models\ProductDetail::where('product_id', $detil->item_id)
                                                        ->where('unit', $detil->unit_id)->value('qty') ?: 1);
                                                @endphp
                                                <button type="button" class="btn btn-sm btn-outline-primary select-batch-btn"
                                                    data-row-key="{{ $key }}"
                                                    data-unit-qty="{{ $unitQty }}"
                                                    data-product-id="{{ $detil->item_id }}"
                                                    data-unit-id="{{ $detil->unit_id }}"
                                                    data-quantity="{{ $detil->quantity }}"
                                                    onclick="openBatchModal(this)">
                                                    Select Batch
                                                </button>
                                            </td>
                                           
                                        </tr>
                                        @endforeach
                                        @endif
                                    </tbody>
                                </table>
                                <!-- <button type="button" id="add-row" class="btn btn-primary mt-3">Add Row</button> -->
                            </div>
                        </div>

                        <!-- Summary Section -->
                        <div class="card mt-4">
                            <div class="card-body">
                                <div class="row align-items-end">
                                    <div class="col mb-3">
                                        <label for="total">Total:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="total" name="total" value="{{$purchase->total}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="discount_type">Discount Type:</label>
                                        <select class="form-control" name="discount_type" id="discount_type" disabled>
                                            <option value="1" {{ $purchase->discount_type == 1 ? 'selected' : '' }}>Percentage</option>
                                            <option value="0" {{ $purchase->discount_type == 0 ? 'selected' : '' }}>Amount</option>
                                        </select>
                                        <input type="hidden" name="discount_type" value="{{ $purchase->discount_type }}">
                                    </div>
                                    <div class="col mb-3">
                                        <label for="discount">Discount Value:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="discount" name="discount" value="{{$purchase->discount}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="sub_total">Sub Total:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="sub_total" name="sub_total" value="{{$purchase->total-$purchase->discounted_amount}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="total_tax">Total Vat:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="total_tax" name="total_tax" value="{{$purchase->total_tax}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="round_off">Round Off:</label>
                                        <input type="text" class="form-control text-end" style="text-align:right;" id="round_off" name="round_off" value="{{$purchase->round_off}}" readonly>
                                    </div>
                                    <div class="col mb-3">
                                        <label for="grand_total" class="text-primary">Grand Total:</label>
                                        <input type="text" class="form-control text-end border-primary text-primary bg-light" style="text-align:right;" id="grand_total" name="grand_total" value="{{$purchase->grand_total}}" readonly>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label for="narration">Narration:</label>
                                        <input type="text" class="form-control" id="narration" name="narration" value="{{$purchase->narration}}" >
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-end mt-4" style="text-align:right;">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                Submit <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Batch Selection Modal -->
<div class="modal fade" id="batchSelectModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background-color:#3f3a82;color:#fff;">
                <h5 class="modal-title">Select Batches</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <strong>Required Quantity:</strong> <span id="batch_modal_required_qty"></span><br>
                    <strong>Selected So Far:</strong> <span id="batch_modal_selected_qty">0.000</span><br>
                    <strong>Remaining:</strong> <span id="batch_modal_remaining_qty"></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background-color:#f5f5f5;">
                            <tr>
                                <th width="8%">Select</th>
                                <th width="27%">Batch Code</th>
                                <th width="20%">Expiry Date</th>
                                <th width="20%" class="text-right">Available Stock</th>
                                <th width="25%" class="text-center">Quantity to Use</th>
                            </tr>
                        </thead>
                        <tbody id="batchSelectTableBody">
                            <tr><td colspan="5" class="text-center">Loading stock data...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmBatchSelectionBtn" onclick="confirmBatchSelection()">
                    Confirm Selection
                </button>
            </div>
        </div>
    </div>
</div>

@endsection
@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
        document.getElementById('formId').addEventListener('submit', function (event) {
        event.preventDefault();

        let submitButton = document.getElementById('submitBtn');

        let warehouseId = $('#warehouse_id').val();
        if (!warehouseId) {
            Swal.fire({
                icon: 'warning',
                title: 'Warehouse Required',
                text: 'Please select a warehouse before submitting.'
            });
            return false;
        }

        // Every line must have SOME batch assignment — either freshly picked
        // this session (batch_data) or an existing one from before (the
        // pristine original_batch_code). Nothing is saved anywhere yet at
        // this point, so this is purely a client-side gate.
        let missingBatchRows = [];
        let items = [];

        $('#stocks-container tr').each(function () {
            let row = $(this);
            let rowKey = row.find('.select-batch-btn').data('row-key');
            if (rowKey === undefined) return;
            // BUGFIX 2026-10-15: convert to BASE units for the stock check
            let unitQty = parseFloat(row.find('.select-batch-btn').data('unit-qty')) || 1;

            let productId = row.find('select[name^="stocks"][name$="[product_id]"]').val();
            let quantity  = parseFloat(row.find('#quantity_' + rowKey).val()) || 0;
            if (!productId || quantity <= 0) return;

            let batchDataJson = $('#batch_data_' + rowKey).val();
            let originalBatchCode = $('#original_batch_code_' + rowKey).val();
            let originalExpiry = $('#original_expiry_' + rowKey).val();

            if (batchDataJson) {
                let batches = JSON.parse(batchDataJson);
                batches.forEach(function (b) {
                    items.push({
                        product_id: productId,
                        quantity: b.qty * unitQty,
                        batch_code: b.batch_code || null,
                        expiry: b.expiry || null
                    });
                });
            } else if (originalBatchCode) {
                items.push({
                    product_id: productId,
                    quantity: quantity * unitQty,
                    batch_code: originalBatchCode,
                    expiry: originalExpiry || null
                });
            } else {
                missingBatchRows.push(row);
            }
        });

        if (missingBatchRows.length) {
            missingBatchRows.forEach(r => r.addClass('row-flash'));
            Swal.fire({
                icon: 'warning',
                title: 'Batch Required',
                text: 'Please click "Select Batch" and choose a batch for every line before submitting.'
            });
            return false;
        }

        $.ajax({
            url: "{{ route('stock.check-availability') }}",
            method: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                warehouse_id: warehouseId,
                items: items
            },
            success: function (res) {
                if (res.success) {
                    // ✅ Stock is sufficient — submit for real. The batch_data
                    // hidden fields (populated client-side by the modal, if
                    // any row was changed) travel with the form; the server
                    // does the real split + a final authoritative stock
                    // check inside one transaction, so nothing here has
                    // actually written anything yet.
                    submitButton.disabled = true;
                    submitButton.innerHTML = 'Submitting...';
                    document.getElementById('formId').submit();
                } else {
                    // ❌ Show exactly which items are short instead of hitting the DB trigger
                    let rows = (res.shortages || []).map(function (s) {
                        return `<tr>
                            <td style="text-align:left;">${s.product_name}</td>
                            <td>${s.batch_code || '-'}</td>
                            <td>${s.available}</td>
                            <td>${s.required}</td>
                        </tr>`;
                    }).join('');

                    Swal.fire({
                        icon: 'error',
                        title: 'Insufficient Stock',
                        html: `<div style="text-align:left;">
                            <p>The selected warehouse does not have enough stock for the following item(s):</p>
                            <table class="table table-sm" style="width:100%;">
                                <thead>
                                    <tr><th>Product</th><th>Batch</th><th>Available</th><th>Required</th></tr>
                                </thead>
                                <tbody>${rows}</tbody>
                            </table>
                            <p>Please change the warehouse or adjust the quantities.</p>
                        </div>`,
                        confirmButtonColor: '#d33'
                    });
                }
            },
            error: function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Stock Check Failed',
                    text: 'Could not verify stock availability. Please try again.'
                });
            }
        });
    });

    // ============================================
    // Batch Selection Modal (multi-batch, like Product Transfer)
    // ============================================
    let batchModalContext = null; // { rowKey, productId, unitId, quantity, purchaseId }

    function openBatchModal(btn) {
        let warehouseId = $('#warehouse_id').val();
        if (!warehouseId) {
            Swal.fire({
                icon: 'warning',
                title: 'Warehouse Required',
                text: 'Please select a warehouse before choosing a batch.'
            });
            return;
        }

        let $btn = $(btn);
        let rowKey = $btn.data('row-key');
        batchModalContext = {
            rowKey: rowKey,
            productId: $btn.data('product-id'),
            unitId: $btn.data('unit-id'),
            quantity: parseFloat($btn.data('quantity')) || 0,
            warehouseId: warehouseId
        };

        // Pre-fill selectedBatches from whatever's already pending for this
        // row: a prior in-session selection (batch_data) takes priority; if
        // this row hasn't been touched this session, fall back to its
        // original single batch so reopening shows what's already assigned.
        selectedBatches = {};
        let existingJson = $('#batch_data_' + rowKey).val();
        if (existingJson) {
            JSON.parse(existingJson).forEach(function (b) {
                selectedBatches[b.batch_code] = b;
            });
        } else {
            let originalBatchCode = $('#original_batch_code_' + rowKey).val();
            let originalExpiry = $('#original_expiry_' + rowKey).val();
            if (originalBatchCode) {
                selectedBatches[originalBatchCode] = {
                    batch_code: originalBatchCode,
                    expiry: originalExpiry || null,
                    qty: batchModalContext.quantity
                };
            }
        }
        window.preSelectedBatches = JSON.parse(JSON.stringify(selectedBatches));

        $('#batch_modal_required_qty').text(batchModalContext.quantity.toFixed(3));
        $('#batchSelectTableBody').html('<tr><td colspan="5" class="text-center">Loading stock data...</td></tr>');
        $('#batchSelectModal').modal('show');

        $.ajax({
            url: "{{ route('check.stock.batchwise') }}",
            method: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                product_id: batchModalContext.productId,
                unit: batchModalContext.unitId,
                fromSelect: batchModalContext.warehouseId
            },
            success: function (res) {
                renderBatchOptions(res.stock || [], computeCrossRowAllocations());
            },
            error: function () {
                $('#batchSelectTableBody').html('<tr><td colspan="5" class="text-center text-danger">Error loading stock data</td></tr>');
            }
        });
    }

    // Sums, per batch_code, how much of this product's stock is already
    // committed to OTHER lines on this same purchase — from whatever's
    // pending client-side this session (batch_data), or that row's original
    // single batch if untouched this session. Nothing is saved to the DB
    // yet, so this can't read from warehouse state the way a reload-based
    // flow could — it has to track unsaved state, same as the transfer
    // screen does.
    function computeCrossRowAllocations() {
        let allocated = {};

        $('.select-batch-btn').each(function () {
            let $otherBtn = $(this);
            let otherRowKey = $otherBtn.data('row-key');
            let otherProductId = $otherBtn.data('product-id');

            if (otherRowKey == batchModalContext.rowKey || otherProductId != batchModalContext.productId) {
                return;
            }

            let otherJson = $('#batch_data_' + otherRowKey).val();
            if (otherJson) {
                JSON.parse(otherJson).forEach(function (b) {
                    if (b.batch_code) {
                        allocated[b.batch_code] = (allocated[b.batch_code] || 0) + parseFloat(b.qty || 0);
                    }
                });
            } else {
                let otherOriginalBatch = $('#original_batch_code_' + otherRowKey).val();
                let otherQty = parseFloat($('#quantity_' + otherRowKey).val()) || 0;
                if (otherOriginalBatch && otherQty > 0) {
                    allocated[otherOriginalBatch] = (allocated[otherOriginalBatch] || 0) + otherQty;
                }
            }
        });

        return allocated;
    }

    function renderBatchOptions(stockList, crossRowAllocations) {
        crossRowAllocations = crossRowAllocations || {};

        if (!stockList.length) {
            $('#batchSelectTableBody').html('<tr><td colspan="5" class="text-center text-danger">No batch stock available for this product in the selected warehouse</td></tr>');
            recalcBatchTotals();
            return;
        }

        let rows = stockList.map(function (s, idx) {
            let rawQty = typeof s.qty === 'string' ? parseFloat(s.qty.replace(/,/g, '')) : parseFloat(s.qty);
            let alreadyReserved = crossRowAllocations[s.batch_code] || 0;
            let qty = Math.max(0, rawQty - alreadyReserved);

            let reservedNote = alreadyReserved > 0
                ? `<br><small style="color:#e67e22;">(${alreadyReserved.toFixed(3)} already used by another line on this return)</small>`
                : '';

            let preSelected = selectedBatches[s.batch_code];
            let checked = preSelected ? 'checked' : '';
            let prefillQty = preSelected ? parseFloat(preSelected.qty).toFixed(3) : '0.000';

            return `<tr class="batch-option-row" data-idx="${idx}">
                <td class="text-center">
                    <input type="checkbox" class="batch-checkbox"
                        data-batch-code="${(s.batch_code || '').replace(/"/g, '&quot;')}"
                        data-expiry="${s.expiry || ''}"
                        data-available="${qty}"
                        onchange="onBatchCheckChange(this)"
                        ${checked}
                        ${qty <= 0 && !checked ? 'disabled' : ''}>
                </td>
                <td>${s.batch_code || '-'}</td>
                <td>${s.expiry_display || 'N/A'}</td>
                <td class="text-right">${qty.toFixed(3)}${reservedNote}</td>
                <td class="text-center">
                    <input type="text" class="form-control batch-qty-input" value="${prefillQty}" ${checked ? '' : 'disabled'}
                        oninput="onBatchQtyInput(this)">
                </td>
            </tr>`;
        }).join('');

        $('#batchSelectTableBody').html(rows);
        recalcBatchTotals();
    }

    function onBatchCheckChange(checkbox) {
        let $row = $(checkbox).closest('tr');
        let $qtyInput = $row.find('.batch-qty-input');
        $qtyInput.prop('disabled', !checkbox.checked);

        if (checkbox.checked) {
            // Default to whatever's actually left to allocate, not the
            // full required quantity — otherwise checking a second batch
            // after the first already covers 10 units would still offer
            // the full 105 again instead of the 95 still needed.
            let available = parseFloat($(checkbox).data('available')) || 0;
            let alreadySelected = sumOtherCheckedRows(null);
            let remaining = Math.max(0, batchModalContext.quantity - alreadySelected);
            let defaultQty = Math.min(available, remaining);
            $qtyInput.val(defaultQty.toFixed(3));
        }

        recalcBatchTotals();
    }

    function sumOtherCheckedRows(excludeRow) {
        let total = 0;
        $('#batchSelectTableBody .batch-option-row').each(function () {
            if (excludeRow && this === excludeRow[0]) return;
            let $row = $(this);
            if ($row.find('.batch-checkbox').is(':checked')) {
                total += parseFloat($row.find('.batch-qty-input').val()) || 0;
            }
        });
        return total;
    }

    function recalcBatchTotals() {
        let total = 0;
        $('#batchSelectTableBody .batch-option-row').each(function () {
            let $row = $(this);
            if ($row.find('.batch-checkbox').is(':checked')) {
                total += parseFloat($row.find('.batch-qty-input').val()) || 0;
            }
        });
        total = Math.round(total * 1000) / 1000;
        let remaining = Math.round((batchModalContext.quantity - total) * 1000) / 1000;
        $('#batch_modal_selected_qty').text(total.toFixed(3));
        $('#batch_modal_remaining_qty').text(remaining.toFixed(3));
    }

    function onBatchQtyInput(input) {
        let $row = $(input).closest('tr');
        let $checkbox = $row.find('.batch-checkbox');
        if (!$checkbox.is(':checked')) return;

        let available = parseFloat($checkbox.data('available')) || 0;
        let otherTotal = sumOtherCheckedRows($row);
        let remainingForThisRow = Math.max(0, batchModalContext.quantity - otherTotal);
        let maxAllowed = Math.min(available, remainingForThisRow);

        let entered = parseFloat($(input).val()) || 0;
        if (entered > maxAllowed + 0.0001) {
            $(input).val(maxAllowed.toFixed(3));
        }

        recalcBatchTotals();
    }

    function confirmBatchSelection() {
        let batches = [];
        let hasError = false;

        $('#batchSelectTableBody .batch-option-row').each(function () {
            let $row = $(this);
            let $checkbox = $row.find('.batch-checkbox');
            if (!$checkbox.is(':checked')) return;

            let qty = parseFloat($row.find('.batch-qty-input').val()) || 0;
            let available = parseFloat($checkbox.data('available')) || 0;

            if (qty <= 0) {
                hasError = true;
                return;
            }
            if (qty > available + 0.0001) {
                Swal.fire({
                    icon: 'error',
                    title: 'Quantity Too High',
                    text: `Batch ${$checkbox.data('batch-code')} only has ${available.toFixed(3)} available.`
                });
                hasError = true;
                return;
            }

            batches.push({
                batch_code: $checkbox.data('batch-code') || null,
                expiry: $checkbox.data('expiry') || null,
                qty: qty
            });
        });

        if (hasError) return;

        if (!batches.length) {
            Swal.fire({ icon: 'warning', title: 'No Batches Selected', text: 'Please select at least one batch.' });
            return;
        }

        let totalSelected = batches.reduce((sum, b) => sum + b.qty, 0);
        totalSelected = Math.round(totalSelected * 1000) / 1000;
        let required = Math.round(batchModalContext.quantity * 1000) / 1000;

        if (Math.abs(totalSelected - required) > 0.001) {
            Swal.fire({
                icon: 'warning',
                title: 'Quantities Don\'t Match',
                text: `Selected quantities total ${totalSelected.toFixed(3)}, but this line requires ${required.toFixed(3)}. Adjust the quantities so they add up exactly.`
            });
            return;
        }

        // Nothing is sent to the server here — the selection just lives in
        // this row's hidden batch_data field until the whole form is
        // actually submitted. The real save (including the row split, if
        // more than one batch was chosen) happens once, atomically, inside
        // confirmation() alongside everything else on Submit.
        $('#batch_data_' + batchModalContext.rowKey).val(JSON.stringify(batches));

        let displayHtml = batches.length === 1
            ? `<span title="${batches[0].batch_code}">${batches[0].batch_code}</span>`
            : `<span class="text-success" title="${batches.map(b => b.batch_code + ': ' + parseFloat(b.qty).toFixed(3)).join(', ')}">${batches.length} batches selected</span>`;
        $('#batch_display_' + batchModalContext.rowKey).html(displayHtml);

        $('#batchSelectModal').modal('hide');
    }

   $(document).ready(function () {
    // Initialize Select2 for existing product dropdowns
    $('.product-select').select2({
        placeholder: '-- Select Product --',
        allowClear: true
    });

    let rowIdx = 1;

    // Function to add a new row
    function addNewRow() {
        const newRow = `
            <tr>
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
                    <input type="text" class="form-control quantity" name="stocks[${rowIdx}][quantity]" value="0" required>
                </td>
                <td width="10%">
                    <input type="text" class="form-control rate" name="stocks[${rowIdx}][rate]" value="0" required>
                </td>
              
                    <td width="10%">
                        <input type="text" class="form-control tax_amt" name="stocks[${rowIdx}][tax]" value="0" required>
                    </td>
              
                <td width="10%">
                    <input type="text" class="form-control amount" name="stocks[${rowIdx}][total]" value="0" readonly>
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

    // Remove row
    $('#stocks-container').on('click', '.remove-row', function () {
        $(this).closest('tr').remove();
        calculateTotal(); // Recalculate totals after a row removal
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

    // Event for recalculating total amounts and tax
    $(document).on('keyup change', '.rate, .quantity', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxRate = 0.05; // Example tax rate (5%)

        const rowAmount = quantity * rate;
        const taxAmount = rowAmount * taxRate;

        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));

        calculateTotal();
    });
    $(document).on('keyup change', '.tax_amt', function () {
        const $row = $(this).closest('tr');
        const quantity = parseFloat($row.find('.quantity').val()) || 0;
        const rate = parseFloat($row.find('.rate').val()) || 0;
        const taxAmt =  parseFloat($row.find('.tax_amt').val()) || 0;

        const rowAmount = quantity * rate;
        const taxAmount =  taxAmt;

        $row.find('.tax_amt').val(taxAmount.toFixed(2));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(2));

        calculateTotal();
    });
    // Calculate overall totals
    function calculateTotal() {
        let total = 0.00;
        let taxAmount = 0.00;
        $('.amount').each(function () {
            total += parseFloat($(this).val()) || 0;
        });

        $('#total').val(total.toFixed(2));

        const discountType = parseInt($('[name="discount_type"]').val()) || 0;
        const discount = parseFloat($('#discount').val()) || 0;
        let discountAmt = 0;

        if (discountType === 1) {
            discountAmt = (total * discount) / 100;
        } else {
            discountAmt = discount;
        }

        const subTotal = total - discountAmt;
        $('#sub_total').val(subTotal.toFixed(2));

        $('.tax_amt').each(function () {
            taxAmount += parseFloat($(this).val()) || 0;
        });

        // ✅ FIX: Round taxAmount to 2dp before grand_total calculation
        const taxAmountRounded = Math.round(taxAmount * 100) / 100;
        $('#total_tax').val(taxAmountRounded.toFixed(2));

        const grandTotal = subTotal + taxAmountRounded;
        $('#grand_total').val(grandTotal.toFixed(2));

        applyRoundOff();
    }

    $('#round_off').on('keyup', function () {
        applyRoundOff();
    });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
    function applyRoundOff() {
        const grandTotal = parseFloat($('#grand_total').val()) || 0;
        const roundOff = parseFloat($('#round_off').val()) || 0;
        const adjustedGrandTotal = grandTotal + roundOff;
        $('#grand_total').val(adjustedGrandTotal.toFixed(2));
    }

    // Prevent form submission on Enter key press
    document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
});

</script>
@endsection