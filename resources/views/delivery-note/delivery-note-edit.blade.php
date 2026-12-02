@extends('layouts.layout')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
 
    .stat-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
}
.stat-chip {
    flex: 1 1 200px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.65rem 1rem;
    border-radius: 0.5rem;
    background: #f8f9fb;
    border-left: 3px solid #6c757d;
}
.stat-chip .stat-label {
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #8a90a2;
    white-space: nowrap;
}
.stat-chip .stat-value {
    font-size: 1.05rem;
    font-weight: 700;
    color: #2b2f3a;
    margin: 0;
    text-align: right;
}
    /* Delivery-note table: keep columns aligned & numbers right-justified */
    #editable-table {
        table-layout: fixed;
        width: 100%;
        margin-bottom: 0 !important;
    }
    #editable-table th,
    #editable-table td {
        vertical-align: middle !important;
        padding: 8px 6px !important;
        word-wrap: break-word;
    }
    #editable-table .form-control {
        width: 100%;
        box-sizing: border-box;
        min-height: 32px !important;
        padding: 4px 8px !important;
        font-size: 14px !important;
    }

    /* Right-align numeric columns (Qty, Picked Qty, Rate, Amount) */
    #editable-table td:nth-child(4),
    #editable-table td:nth-child(5),
    #editable-table td:nth-child(7),
    #editable-table td:nth-child(8),
    #editable-table th:nth-child(4),
    #editable-table th:nth-child(5),
    #editable-table th:nth-child(7),
    #editable-table th:nth-child(8) {
        text-align: right !important;
    }
    #editable-table td:nth-child(4) input,
    #editable-table td:nth-child(5) input,
    #editable-table td:nth-child(7) input,
    #editable-table td:nth-child(8) input {
        text-align: right !important;
    }

    .table-responsive {
        margin-bottom: 0 !important;
    }

    /* Lock every field except Picked Qty and Narration */
#editable-table td.readonly-field,
#editable-table td.readonly-field * {
    pointer-events: none !important;
    cursor: not-allowed !important;
}
#editable-table td.readonly-field input,
#editable-table td.readonly-field select,
#editable-table td.readonly-field .select2-selection {
    background-color: #e9ecef !important;
    border-color: #ced4da !important;
    color: #495057 !important;
}
/* ✅ (2026-10-16) picking from the mobile app */
/* picked-qty cell */
.pick-cell {
    display: flex; align-items: center; justify-content: space-between; gap: 6px;
    min-height: 36px; padding: 4px 6px 4px 10px; border-radius: 8px;
    border: 1px solid #d6e9dc; background: #f1faf4;
}
.pick-cell .pick-num { font-size: 15px; font-weight: 700; color: #1f6f43; line-height: 1; }
.pick-cell .pick-of { font-size: 11px; color: #6b7a72; margin-left: 3px; white-space: nowrap; }
.pick-cell .pick-val { display: flex; align-items: baseline; min-width: 0; }
.pick-cell.is-short { border-color: #f3d7a6; background: #fff8ec; }
.pick-cell.is-short .pick-num { color: #a46200; }
.pick-cell.is-over, .pick-cell.is-wrong { border-color: #f1b8bd; background: #fdecea; }
.pick-cell.is-over .pick-num, .pick-cell.is-wrong .pick-num { color: #a12622; }
.pick-info {
    position: relative; flex: 0 0 auto; width: 28px; height: 28px; padding: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border: 1px solid #c9cdf2; border-radius: 6px; background: #fff; color: #4b49ac; cursor: pointer;
    transition: background-color .15s, color .15s;
}
.pick-info:hover, .pick-info:focus-visible { background: #4b49ac; color: #fff; outline: none; }
.pick-info svg { width: 15px; height: 15px; }
.pick-info .pick-dot {
    position: absolute; top: -5px; right: -5px; min-width: 16px; height: 16px; padding: 0 4px;
    border-radius: 999px; background: #dc3545; color: #fff; font-size: 10px; font-weight: 700; line-height: 16px; text-align: center;
}
/* picking details popup */
.pick-modal-backdrop {
    display: none; position: fixed; inset: 0; z-index: 1050; background: rgba(20, 22, 35, .5);
    align-items: center; justify-content: center; padding: 16px;
}
.pick-modal {
    background: #fff; border-radius: 12px; width: 100%; max-width: 760px; max-height: 88vh;
    display: flex; flex-direction: column; box-shadow: 0 18px 50px rgba(0,0,0,.25); overflow: hidden;
}
.pick-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 16px 20px 12px; border-bottom: 1px solid #eef0f3; }
.pick-modal-eyebrow { display: block; font-size: 11px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: #8a90a2; margin-bottom: 2px; }
.pick-modal-head h5 { margin: 0; font-size: 1.05rem; font-weight: 700; color: #2b2f3a; line-height: 1.35; }
.pick-modal-close { flex: 0 0 auto; width: 32px; height: 32px; border: 0; border-radius: 8px; background: transparent; font-size: 22px; line-height: 1; cursor: pointer; color: #6c757d; }
.pick-modal-close:hover { background: #f1f2f6; color: #2b2f3a; }
.pick-sum { display: flex; flex-wrap: wrap; gap: 10px; padding: 14px 20px; background: #fafbfd; border-bottom: 1px solid #eef0f3; }
.pick-sum-item { flex: 1 1 110px; padding: 8px 12px; border-radius: 8px; background: #fff; border: 1px solid #eceef4; }
.pick-sum-item .lbl { display: block; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #8a90a2; }
.pick-sum-item .val { font-size: 1.05rem; font-weight: 700; color: #2b2f3a; }
.pick-status { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
.pick-status.ok    { background: #e3f4ea; color: #1f6f43; }
.pick-status.short { background: #fff1d6; color: #a46200; }
.pick-status.bad   { background: #fbdcdf; color: #a12622; }
.pick-modal-body { padding: 6px 20px 18px; overflow: auto; }
.pick-modal-body table { width: 100%; font-size: 13px; border-collapse: collapse; }
.pick-modal-body thead th { position: sticky; top: 0; background: #fff; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: #8a90a2; padding: 10px 8px; border-bottom: 1px solid #e6e8ef; white-space: nowrap; }
.pick-modal-body td { padding: 10px 8px; border-bottom: 1px solid #f1f2f6; vertical-align: top; color: #2b2f3a; }
.pick-modal-body td.num, .pick-modal-body th.num { text-align: right; }
.pick-modal-body td.num { font-weight: 700; font-variant-numeric: tabular-nums; }
.pick-modal-body thead th { text-align: left; }
.pick-modal-body thead th.num { text-align: right; }
.pick-modal-body td.num, .pick-modal-body td:nth-child(4), .pick-modal-body td:nth-child(7) { white-space: nowrap; }
.pick-modal-body tfoot td { font-weight: 700; border-top: 2px solid #e6e8ef; border-bottom: 0; }
.pick-batch { display: inline-block; padding: 1px 8px; border-radius: 6px; background: #eef0ff; color: #3f3da0; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
.pick-exp-sub { display: block; font-size: 11px; color: #8a90a2; }
.pick-exp-sub.warn { color: #a46200; }
.pick-exp-sub.bad { color: #a12622; font-weight: 600; }
.pick-muted { color: #8a90a2; }
.pick-modal-body tr.pick-wrong td { background: #fdf1f2; }
.pick-wrong-tag { display: inline-block; margin-top: 2px; padding: 0 6px; border-radius: 999px; background: #fbdcdf; color: #a12622; font-size: 11px; font-weight: 700; }
@media (max-width: 640px) {
    .pick-modal-body thead { display: none; }
    .pick-modal-body tr { display: block; padding: 8px 0; border-bottom: 1px solid #eef0f3; }
    .pick-modal-body td { display: flex; justify-content: space-between; gap: 12px; border: 0; padding: 4px 0; }
    .pick-modal-body td::before { content: attr(data-label); color: #8a90a2; font-size: 12px; }
}
</style>
@php
    // what the mobile app picked (GoodsOutController::pickedByPickListLine)
    $picking         = $picking ?? [];
    $pickingStarted  = !empty($picking);
    $pickingComplete = (($vansale->picking_status ?? 'N') === 'Y');
    $wrongScans      = array_sum(array_map(fn ($l) => $l['wrong'] ?? 0, $picking));
    $overLines       = count(array_filter($picking, fn ($l) => !empty($l['over'])));
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Delivery Note</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif
                    @if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif
                    @if($wrongScans > 0)
                        <div class="alert alert-danger">
                            <strong>{{ $wrongScans }} scan(s) are for a different product</strong> than the pick-list line they were
                            saved against. They are not counted as picked and the delivery note cannot be created until the
                            picking is corrected in the app. Open the line's picking details to see them (marked in red).
                        </div>
                    @endif
                    @if($overLines > 0)
                        <div class="alert alert-danger">
                            <strong>{{ $overLines }} line(s) were picked more than ordered</strong> (marked in red). The delivery
                            note cannot be created until the extra picking is removed in the app.
                        </div>
                    @endif
                    @if($pickingStarted && !$pickingComplete)
                        <div class="alert alert-warning">
                            Picking for this pick list is still in progress in the mobile app. The delivery note can be
                            created once picking is marked complete - the picked quantities below are what has been scanned so far.
                        </div>
                    @elseif($pickingStarted)
                        <div class="alert alert-info">
                            Picked with the mobile app. The delivery note uses the <strong>picked quantities</strong>, and the
                            invoice will stock out exactly the picked batches.
                        </div>
                    @endif
                    <form class="form-sample"  action="{{ route('delivery-note.update') }}" method="post" enctype="multipart/form-data" id="salesorderConfirmation" >
                    {{csrf_field()}}
                      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

<input type="hidden" name="validate_qty_in_so" id="validate_qty_in_so" value="{{$storeSettings->validate_qty_in_so}}">
                    <input type="hidden" class="form-control" id="salesOrderid" name="salesOrderid" value="{{$vansale->id}}" readonly>
                    <input type="hidden" class="form-control" id="customer_id" name="customer_id" value="{{$vansale->customer_id}}" readonly>
                 <div class="stat-strip mb-4">
    <div class="stat-chip">
        <span class="stat-label">PickList No</span>
        <span class="stat-value">{{ $vansale->invoice_no }}</span>
    </div>

    <div class="stat-chip">
        <span class="stat-label">Customer</span>
        <span class="stat-value">{{ implode(', ', $customers) }}</span>
    </div>

    <div class="stat-chip">
        <span class="stat-label">User</span>
        <span class="stat-value">
            @foreach($vansale->user as $user)
                {{ $user->name }}@if(!$loop->last), @endif
            @endforeach
        </span>
    </div>
</div>
                     <div class="table-responsive">
                        <table class="table table-bordered" id="editable-table">
                            <thead class="thead-light">
                            <tr>
                <th class="text-center" style="width: 5%;">#</th>
                <th class="text-center" style="width: 26%;">Product</th>
                <th class="text-center" style="width: 8%;">Unit</th>
                <!-- <th class="text-center" style="width: 4%;">Stock</th> -->
                <th class="text-center" style="width: 7%;">Qty</th>
                <th class="text-center" style="width: 12%;">Picked Qty</th>
                <th class="text-center" style="width: 9%;">Type</th>
                 <th class="text-center" style="width: 8%;">Rate</th>
                  <th class="text-center" style="width: 9%;">Amount</th>

                <th class="text-center" style="width: 16%;">Description</th>
            </tr>
                            </thead>
                            <tbody>
                                @if($vansale)
                                @foreach($vansale->detail as $key => $van)
                                @php
    $goodsOutDetail = \App\Models\GoodsOutOrderDetail::find($van->so_detail_id);
    $mrp = $goodsOutDetail ? $goodsOutDetail->mrp : 0;
    // pick line id via the SO line (the detail relation's id may not be pick_list_detail.id)
    $pickLineId = ($pickLineBySo ?? [])[$van->so_detail_id] ?? $van->id;
    $linePick   = $picking[$pickLineId] ?? null;
    $pickedQty  = $pickingStarted ? (float) ($linePick['picked'] ?? 0) : (float) $van->quantity;
    $amount     = $mrp * $pickedQty;
@endphp

<tr id="{{ $van->id }}">
    <td class="text-center readonly-field">
        <input type="hidden" class="form-control picklistdetailId" name="picklistdetailId[]" value="{{ $van->id }}" step="any" />
        <input type="hidden" class="form-control salesOrderDetailId" name="salesOrderDetailId[]" value="{{ $van->so_detail_id }}" step="any" />
        {{ $key + 1 }}
    </td>
    <td class="readonly-field">
        <select class="form-control item-select" name="item_id[]">
            @foreach($products as $product)
            @if($van->item_id == $product->id)
                <option value="{{ $product->id }}" selected>
                    {{ $product->name }}
                </option>
            @endif
            @endforeach
        </select>
    </td>
    <td class="readonly-field">
        <select class="form-control unit-select" name="unit_id[]">
            <option value="{{ $van->unit }}" selected>
                {{ $van->unit }}
            </option>
        </select>
    </td>
    <td class="readonly-field">
        <input type="text" class="form-control quantity" name="quantity[]" value="{{ $van->quantity }}" step="any" readonly />
    </td>
    @php
        $ordQty    = (float) $van->quantity;
        $pickState = !empty($linePick['wrong']) ? 'is-wrong'
                   : (!empty($linePick['over']) ? 'is-over'
                   : ($pickedQty + 0.0005 < $ordQty ? 'is-short' : 'is-ok'));
        $pickTitle = ['is-wrong' => 'Wrong product scanned', 'is-over' => 'Picked more than ordered',
                      'is-short' => 'Picked less than ordered', 'is-ok' => 'Fully picked'][$pickState];
    @endphp
    <td>
        @if($pickingStarted)
            {{-- picked with the app: the scanned qty, not editable (the server uses it) --}}
            <input type="hidden" class="picked_quantity" name="picked_quantity[]" value="{{ $pickedQty }}" />
            <div class="pick-cell {{ $pickState }}" title="{{ $pickTitle }}">
                <span class="pick-val">
                    <span class="pick-num">{{ rtrim(rtrim(number_format($pickedQty, 3, '.', ''), '0'), '.') }}</span>
                    <span class="pick-of">/ {{ rtrim(rtrim(number_format($ordQty, 3, '.', ''), '0'), '.') }}</span>
                </span>
                @php
                    $pickedBatches = collect($linePick['rows'] ?? [])->where('wrong', false)
                        ->map(fn ($r) => ['batch' => $r['batch'], 'expiry' => $r['expiry'], 'base_qty' => $r['base_qty'] ?? 0,
                                           'warehouse_id' => $r['warehouse_id'] ?? null, 'warehouse' => $r['warehouse'] ?? null])
                        ->values();
                @endphp
                <span style="display:inline-flex;gap:4px;">
                <button type="button" class="bstk-btn js-batch-stock" data-item="{{ $van->item_id }}"
                        data-product="{{ optional($products->firstWhere('id', $van->item_id))->name }}"
                        data-picked="{{ $pickedBatches->toJson() }}"
                        aria-label="Stock by batch and expiry" title="Stock by batch &amp; expiry">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
                </button>
                @if(!empty($linePick['rows']))
                    <button type="button" class="pick-info btn-pick-details" data-line="{{ $pickLineId }}"
                            data-product="{{ optional($products->firstWhere('id', $van->item_id))->name }}"
                            data-ordered="{{ $ordQty }}" data-unit="{{ $van->unit }}"
                            aria-label="Picking details (batch and expiry)" title="Picking details (batch &amp; expiry)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                        @if(!empty($linePick['wrong']))<span class="pick-dot">{{ $linePick['wrong'] }}</span>@endif
                    </button>
                @endif
                </span>
            </div>
        @else
            {{-- only editable cell in the row --}}
            <input type="text" class="form-control picked_quantity" name="picked_quantity[]" value="{{ $van->quantity }}" step="any" />
        @endif
    </td>
    <td class="readonly-field">
        <select class="form-control product_type" name="product_type[]">
            @foreach($productType as $type)
                <option value="{{ $type->id }}"
                    {{ optional($goodsOutDetail)->product_type == $type->id ? 'selected' : '' }}>
                    {{ $type->name }}
                </option>
            @endforeach
        </select>
    </td>
    <td class="readonly-field">
        <input type="text" class="form-control rate" name="rate[]" value="{{ number_format($mrp, $currencyDecimals) }}" readonly />
    </td>
    <td class="readonly-field">
        <input type="text" class="form-control amount" name="amount[]" value="{{ number_format($amount, $currencyDecimals) }}" readonly />
    </td>
    <td class="readonly-field">
        <input type="text" class="form-control description" name="description[]" value="{{ $van->itemDescription }}" readonly />
    </td>
</tr>
                                    @endforeach
                                @else
                                    <tr><td colspan="8">Sorry, No Records found!</td></tr>
                                @endif
                            </tbody>
                        </table>
                     </div>
<div class="mt-3 w-100">
    <label for="narration" class="form-label font-weight-bold">Narration:</label>
    <textarea name="narration" id="narration" class="form-control" rows="3"></textarea>
</div>
<div class="mt-3">
    <button type="submit" class="btn btn-primary submit" id="submitBtn"
            @if($pickingStarted && (!$pickingComplete || $wrongScans > 0 || $overLines > 0)) disabled title="Picking is not complete, or has wrong-product / over-picked lines" @endif>
        Create Delivery Note <i class="fas fa-save"></i>
    </button>
</div>
                    

                     
                      </form>

                    {{-- picking details popup --}}
                    <div class="pick-modal-backdrop" id="pickModal" aria-hidden="true">
                        <div class="pick-modal" role="dialog" aria-modal="true" aria-labelledby="pickModalTitle">
                            <div class="pick-modal-head">
                                <div>
                                    <span class="pick-modal-eyebrow">Picking details</span>
                                    <h5 id="pickModalTitle"></h5>
                                </div>
                                <button type="button" class="pick-modal-close" aria-label="Close">&times;</button>
                            </div>
                            <div class="pick-sum">
                                <div class="pick-sum-item"><span class="lbl">Ordered</span><span class="val" id="pickSumOrdered"></span></div>
                                <div class="pick-sum-item"><span class="lbl">Picked</span><span class="val" id="pickSumPicked"></span></div>
                                <div class="pick-sum-item"><span class="lbl">Scans</span><span class="val" id="pickSumScans"></span></div>
                                <div class="pick-sum-item"><span class="lbl">Status</span><span class="val" id="pickSumStatus"></span></div>
                            </div>
                            <div class="pick-modal-body">
                                <table>
                                    <thead>
                                        <tr><th>#</th><th>Product scanned</th><th>Location</th><th>Batch</th><th>Expiry</th><th class="num">Qty</th><th>Picked by</th><th>Picked at</th></tr>
                                    </thead>
                                    <tbody id="pickModalRows"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                      
                   
            </div>
      
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@include('partials.batch-stock-modal')

<script>
      const currencyDecimals = {{ $currencyDecimals ?? 2 }};

// Helper function to format currency
function formatCurrency(value) {
    if (isNaN(value) || value === null) return '0.' + '0'.repeat(currencyDecimals);
    return value.toFixed(currencyDecimals);
}
   let isSubmitting = false;

document.getElementById('salesorderConfirmation').addEventListener('submit', function (e) {
    
    if (isSubmitting) {
        e.preventDefault(); // 🚫 Stop second submit
        return false;
    }

    isSubmitting = true;

    let submitButton = document.getElementById('submitBtn');
    submitButton.disabled = true;
    submitButton.innerHTML = 'Submitting...';

});
$(document).ready(function () {
    $('.item-select').select2({
        placeholder: "Select a product",
        allowClear: true
    });
    // Function to add a new row
    $('#add-row').on('click', function (event) {
    event.preventDefault(); // Prevent form submission
    
    var newRow = `
    <tr>
        <td>#</td>
        <td>
            <select class="form-control item-select" name="item_id[]">
             <option value="">Select Product</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select class="form-control unit-select" name="unit_id[]">
                <!-- This will be dynamically populated -->
            </select>
        </td>
        <td><p class="stock"></p></td>
        <td><input type="text" class="form-control quantity" name="quantity[]" step="any" /></td>
          <td><input type="text" class="form-control picked_quantity" name="picked_quantity[]" step="any" /></td>
        <td>
            <select class="form-control product_type" name="product_type[]">
                @foreach($productType as $type)
                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                @endforeach
            </select>
        </td>
        <td><input type="text" class="form-control mrp" name="mrp[]" step="any" /></td>
        <td><input type="hidden" class="form-control taxable" name="taxable[]"   step="any" />
        <input type="text" class="form-control amount" name="amount[]" step="any" readonly /></td>
        <td><button class="btn btn-danger btn-sm delete-row">Delete</button></td>
        <td> <input type="text" class="form-control description" name="description[]" /></td>
    </tr>`;
    
    $('#editable-table tbody').append(newRow);
    updateRowNumbers();
    
    // Reinitialize select2 for the new row
    $('.item-select').select2({
        placeholder: "Select a product",
        allowClear: true
    });
});



    // Function to delete a row
    $(document).on('click', '.delete-row', function () {
        $(this).closest('tr').remove();
        updateRowNumbers();
    });

    // Update row numbers after adding or deleting rows
    function updateRowNumbers() {
        $('#editable-table tbody tr').each(function (index) {
            $(this).find('td:first').text(index + 1);
        });
    }

    // Calculate row total when quantity or MRP is changed
    $(document).on('keyup', '.quantity, .mrp', function(){
        var qty = $(this).closest('tr').find('.quantity').val();
        var mrp = $(this).closest('tr').find('.mrp').val();
        var rowAmount = qty * mrp;
        var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)
        var taxAmount = rowAmount * taxRate; // Calculate tax
        var totalAmount = rowAmount + taxAmount;
        
        $(this).closest('tr').find('.taxable').val(rowAmount.toFixed(currencyDecimals));
        $(this).closest('tr').find('.amount').val(totalAmount.toFixed(currencyDecimals));
        calculateTotal();
    });
    function validateQuantity($quantityInput) {
    // Get the entered quantity value
    var qty = parseFloat($quantityInput.val());
    
    // Get the stock value (text content) from the closest row
    var stck = parseFloat($quantityInput.closest('tr').find('.stock').text().trim());
    var validate_qty_in_so=$('#validate_qty_in_so').val()
    // Check if the entered quantity is greater than the available stock
    if(validate_qty_in_so=='validate_qty_in_so'){
    if (qty > stck) {
        alert('Error: Quantity exceeds available stock.');
        // Reset the quantity to the available stock value
        $quantityInput.val(stck);
    }
}
}
$(document).on('keyup', '.quantity', function() {
    validateQuantity($(this));
});

$(document).on('change', '.product_type', function () {
            var selectedType = $(this).val();
            var row = $(this).closest('tr');

            if (selectedType == 2) {
                row.find('.mrp').val(0);
                row.find('.taxable').val(0);
                row.find('.amount').val(0);
                calculateTotal();
            }
        });
    // Calculate totals and taxes
    function calculateTotal() {
        var total = 0.00;
        var totaltaxable = 0.00;
        $('.taxable').each(function(){
            totaltaxable += parseFloat($(this).val());
        });
        $('.amount').each(function(){
            total += parseFloat($(this).val());
        });

        $('#total').val(totaltaxable.toFixed(currencyDecimals));
        var discount = parseFloat($('#discount').val());
        var subTotal = totaltaxable - discount;
        $('#sub_total').val(subTotal.toFixed(currencyDecimals));

        var vat = parseInt($('#vat_toggle').val()) || 0;

var taxRate = (vat === 1) ? 0.05 : 0; // Tax rate: 5% if VAT enabled, else 0%
totalTax = subTotal * taxRate; // Calculate total tax

$('#total_tax').val(totalTax.toFixed(currencyDecimals)); // Update total tax


        var grandTotal = subTotal + totalTax;
        $('#grand_total').val(grandTotal.toFixed(currencyDecimals));

        applyRoundOff();
    }

    // Calculate round-off and adjust grand total
    function applyRoundOff() {
    var subTotal = parseFloat($('#sub_total').val()) || 0;
    var taxAmount = parseFloat($('#total_tax').val()) || 0;
    var roundOff = parseFloat($('#round_off').val()) || 0;

    // Recalculate the grand total
    var grandTotal = subTotal + taxAmount;
    var adjustedGrandTotal = grandTotal + roundOff;

    $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
}

    // Recalculate grand total when round off changes
    $('#round_off').on('keyup', function() {
        // applyRoundOff();
        var subTotal = parseFloat($('#sub_total').val()) || 0;
    var taxAmount = parseFloat($('#total_tax').val()) || 0;
    var roundOff = parseFloat($('#round_off').val()) || 0;

    // Recalculate the grand total
    var grandTotal = subTotal + taxAmount;
    var adjustedGrandTotal = grandTotal + roundOff;

    $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
    });


    $(document).on('change', '.item-select', function() {
    var selectedProductId = $(this).val();
    var $unitSelect = $(this).closest('tr').find('.unit-select');
    var $row = $(this).closest('tr');  
    var customer_id = $('#customer_id').val();
    var $mrp = $row.find('.mrp');
    var $stock = $row.find('.stock');  

    $unitSelect.empty();

    if (selectedProductId) {
        $.ajax({
            url: '{{ route("get-product-units") }}',
            method: 'GET',
            data: { product_id: selectedProductId },
            success: function(response) {
                if (response.units && response.units.length > 0) {
                    $unitSelect.append('<option value="">Select Unit</option>');

                    let firstUnitId = response.units[0].id; // Get first unit ID

                    $.each(response.units, function(index, unit) {
                        $unitSelect.append('<option value="'+ unit.id +'">'+ unit.name +'</option>');
                    });

                    // Call get-unit-price with the first unit ID
                    $.ajax({
                        url: '{{ route("get-unit-price") }}',
                        method: 'GET',
                        data: { unit_id: firstUnitId, customer_id: customer_id, item_id: selectedProductId },
                        success: function(response) {
                            if (response) {
                                $mrp.val(response.price);
                                $stock.text(response.stock);  

                                var qty = $row.find('.quantity').val();
                                var mrp = parseFloat($mrp.val()) || 0;
                                var rowAmount = qty * mrp;
                                var tax = rowAmount * 0.05;  // 5% tax
                                var totalAmount = rowAmount + tax;
                                
                                $row.find('.amount').val(totalAmount.toFixed(currencyDecimals));
                            } else {
                                console.error("Price data not found in response");
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error("Error fetching unit price:", error);
                        }
                    });
                } else {
                    console.error("Units data not found in response");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching units:", error);
            }
        });
    }
});

  


    $(document).on('change', '.unit-select', function() {
    var $row = $(this).closest('tr');  // Store the row element reference
    var selectedUnitId = $(this).val();
    var $mrp = $row.find('.mrp');
    var item_id = $row.find('.item-select').val();
    var customer_id = $('#customer_id').val();
    var $stock = $row.find('.stock');  // Correct stock selector

    if (selectedUnitId) {
        $.ajax({
            url: '{{ route("get-unit-price") }}',
            method: 'GET',
            data: {
                unit_id: selectedUnitId,
                customer_id: customer_id,
                item_id: item_id
            },
            success: function(response) {
                if (response) {
                    $mrp.val(response.price);
                    $stock.text(response.stock);  // Update stock display here
                    
                    // Get quantity and calculate total amount and tax
                    var qty = $row.find('.quantity').val();
                    var mrp = $mrp.val();
                    var rowAmount = qty * mrp;
                    var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)
        var taxAmount = rowAmount * taxRate; // Calculate tax
                    var totalAmount = rowAmount + taxAmount;
                    
                    $row.find('.amount').val(totalAmount.toFixed(currencyDecimals));
                } else {
                    console.error("Price data not found in response");
                }
            },
            error: function(xhr, status, error) {
                console.error("Error fetching units:", error);
            }
        });
    }
});
function calculateTax() {
    // Get VAT toggle value and subtotal
   
       var vat= $('#vat_toggle').val();
    var subTotal = parseFloat($('#sub_total').val()) || 0;

    // Set tax rate based on VAT toggle
    var taxRate = (vat == 1) ? 0.05 : 0;

    // Calculate total tax
    var totalTax = subTotal * taxRate;

    // Set total tax value with 2 decimal places
    $('#total_tax').val(totalTax.toFixed(2));
}

});


</script>
<script>
// ✅ (2026-10-16) picking details popup (batch / expiry per scan)
(function () {
    var picking = @json($picking);
    function esc(v) { return $('<div>').text(v === null || v === undefined ? '' : String(v)).html(); }
    function num(v) { var n = parseFloat(v); return isNaN(n) ? 0 : n; }
    function fmtQty(v) { return String(Math.round(num(v) * 1000) / 1000); }
    function parseDate(v) { if (!v) return null; var d = new Date(String(v).replace(' ', 'T')); return isNaN(d) ? null : d; }
    function fmtDate(v) {
        var d = parseDate(v);
        return d ? d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';
    }
    function fmtDateTime(v) {
        var d = parseDate(v);
        return d ? d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }) + ', ' +
                   d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '-';
    }
    function expiryNote(v) {
        var d = parseDate(v);
        if (!d) return '';
        var days = Math.round((d - new Date()) / 86400000);
        if (days < 0)   return '<span class="pick-exp-sub bad">Expired</span>';
        if (days <= 90) return '<span class="pick-exp-sub warn">' + days + ' days left</span>';
        var months = Math.round(days / 30.4);
        return '<span class="pick-exp-sub">' + (months >= 12 ? (Math.round(months / 12 * 10) / 10) + ' yr' : months + ' mo') + ' left</span>';
    }
    $(document).on('click', '.btn-pick-details', function () {
        var $b = $(this);
        var line = picking[$b.data('line')] || { rows: [], picked: 0 };
        var unit = $b.data('unit') || '';
        var ordered = num($b.data('ordered'));
        var picked = num(line.picked);
        var rows = line.rows || [];
        var wrong = rows.filter(function (r) { return r.wrong; }).length;

        var html = '';
        rows.forEach(function (r, i) {
            html += '<tr' + (r.wrong ? ' class="pick-wrong"' : '') + '>' +
                '<td data-label="#">' + (i + 1) + '</td>' +
                '<td data-label="Product">' + esc(r.product || '-') + (r.wrong ? '<br><span class="pick-wrong-tag">Wrong product - not counted</span>' : '') + '</td>' +
                '<td data-label="Location">' + (r.warehouse ? esc(r.warehouse) : '<span class="pick-muted">-</span>') + '</td>' +
                '<td data-label="Batch">' + (r.batch ? '<span class="pick-batch">' + esc(r.batch) + '</span>' : '<span class="pick-muted">No batch</span>') + '</td>' +
                '<td data-label="Expiry">' + fmtDate(r.expiry) + expiryNote(r.expiry) + '</td>' +
                '<td data-label="Qty" class="num">' + fmtQty(r.qty) + ' <span class="pick-muted">' + esc(r.unit || '') + '</span></td>' +
                '<td data-label="Picked by">' + esc(r.picked_by || '-') + '</td>' +
                '<td data-label="Picked at">' + fmtDateTime(r.picked_at) + '</td>' +
                '</tr>';
        });

        var status = wrong ? ['bad', wrong + ' wrong scan' + (wrong > 1 ? 's' : '')]
                   : picked > ordered + 0.0005 ? ['bad', 'Over-picked']
                   : picked + 0.0005 < ordered ? ['short', 'Short ' + fmtQty(ordered - picked)]
                   : ['ok', 'Complete'];

        $('#pickModalTitle').text($b.data('product') || '');
        $('#pickSumOrdered').text(fmtQty(ordered) + ' ' + unit);
        $('#pickSumPicked').text(fmtQty(picked) + ' ' + unit);
        $('#pickSumScans').text(rows.length);
        $('#pickSumStatus').html('<span class="pick-status ' + status[0] + '">' + esc(status[1]) + '</span>');
        $('#pickModalRows').html(html || '<tr><td colspan="8" class="pick-muted">Nothing picked yet.</td></tr>');
        $('#pickModal').css('display', 'flex').attr('aria-hidden', 'false');
        $('#pickModal .pick-modal-close').trigger('focus');
    });
    $(document).on('click', '#pickModal .pick-modal-close, #pickModal', function (e) {
        if (e.target === this) { $('#pickModal').hide().attr('aria-hidden', 'true'); }
    });
    $(document).on('keydown', function (e) { if (e.key === 'Escape') $('#pickModal').hide().attr('aria-hidden', 'true'); });
})();
</script>
<script>
document.getElementById('submitBtn').addEventListener('click', function (e) {
    if (this.disabled) {
        e.preventDefault();
        return false;
    }
});
</script>
@endsection
