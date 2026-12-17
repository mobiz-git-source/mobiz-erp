@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    #componentTable td, #componentTable th {
    width: auto; /* Ensures it doesn't expand unexpectedly */
    white-space: nowrap; /* Prevents text from wrapping */
}

#componentTable td:nth-child(1) {
    width: 40%; /* Ensures the first column stays at 40% */
}
#componentTable td:nth-child(2) {
    width: 15%;
}
#componentTable td:nth-child(3) {
    width: 10%;
}
#componentTable td:nth-child(4) {
    width: 5%;
}
#componentTable td:nth-child(5) {
    width: 10%;
}
#componentTable td:nth-child(6) {
    width: 10%;
}
#componentTable td:nth-child(7) {
    width: 10%;
}
#componentTable {
    table-layout: fixed;
    width: 100%;
}

/* ===== Main product table (value-table1) ===== */
#value-table1 {
    table-layout: fixed;
    width: 100%;
}
#value-table1 th,
#value-table1 td {
    white-space: normal;
    word-wrap: break-word;
    vertical-align: middle;
    padding: 8px 6px;
}
#value-table1 .form-control {
    width: 100%;
    box-sizing: border-box;
}
#value-table1 th:nth-child(1), #value-table1 td:nth-child(1) { width: 36%; }
#value-table1 th:nth-child(2), #value-table1 td:nth-child(2) { width: 9%; }
#value-table1 th:nth-child(3), #value-table1 td:nth-child(3) { width: 7%; }
#value-table1 th:nth-child(4), #value-table1 td:nth-child(4) { width: 8%; }
#value-table1 th:nth-child(5), #value-table1 td:nth-child(5) { width: 8%; }
#value-table1 th:nth-child(6), #value-table1 td:nth-child(6) { width: 8%; }
#value-table1 th:nth-child(7), #value-table1 td:nth-child(7) { width: 8%; }
#value-table1 th:nth-child(8), #value-table1 td:nth-child(8) { width: 8%; }
#value-table1 th:nth-child(9), #value-table1 td:nth-child(9) { width: 8%; }

/* Actual Qty header: keep label on one line */
#value-table1 th:nth-child(6) {
    white-space: nowrap;
}

/* Actual Quantity cell: input and warning stacked tightly */
#value-table1 .actual-qty-cell {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 3px;
}
#value-table1 .actual-qty-cell .quantity {
    text-align: right;
}
#value-table1 .stock-warning {
    font-size: 11px;
    line-height: 1.2;
    text-align: right;
    margin: 0;
}
#value-table1 .stock-display {
    display: inline-block;
    white-space: nowrap;
}
#value-table1 .stock-qty-link { cursor: pointer; display: inline-block; }
#value-table1 .stock-qty-link .stock-display { text-decoration: underline dotted; text-underline-offset: 2px; }
#value-table1 .stock-qty-link:hover .stock-display,
#value-table1 .stock-qty-link:focus-visible .stock-display { box-shadow: 0 0 0 2px rgba(75,73,172,.35); }
#value-table1 .stock-qty-link:focus-visible { outline: none; }

/* Right-align numeric columns */
#value-table1 td:nth-child(5),
#value-table1 td:nth-child(7),
#value-table1 td:nth-child(8),
#value-table1 td:nth-child(9) {
    text-align: right !important;
}
#value-table1 td:nth-child(5) { padding-right: 16px; }
#value-table1 td:nth-child(9) { padding-right: 16px; }
#value-table1 td:nth-child(6) input,
#value-table1 td:nth-child(7) input,
#value-table1 td:nth-child(8) input,
#value-table1 td:nth-child(9) input {
    text-align: right !important;
}
#value-table1 th:nth-child(5),
#value-table1 th:nth-child(6),
#value-table1 th:nth-child(7),
#value-table1 th:nth-child(8),
#value-table1 th:nth-child(9) {
    text-align: right !important;
}
/* Order info bar (invoice/customer/picklist/salesperson) - plain bold text, pipe-separated, no background */
.order-info-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    margin: 10px 0 6px 0;
}
.order-info-bar .info-item {
    color: #2d2d44;
    font-weight: 700;
    font-size: 13px;
    white-space: nowrap;
}
.order-info-bar .info-item:not(:last-child)::after {
    content: "|";
    font-weight: 400;
    color: #aeb0c0;
    margin: 0 8px;
}
/* Compact summary bar: Total/Discount/SubTotal/Tax/RoundOff/GrandTotal in one row */
.invoice-summary-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    align-items: flex-end;
    padding: 14px 16px;
    background: #f8f9fc;
    border: 1px solid #e3e6f0;
    border-radius: 6px;
    margin-top: 10px;
    margin-bottom: 16px;
}
.invoice-summary-bar .summary-item {
    display: flex;
    flex-direction: column;
    flex: 1 1 120px;
    min-width: 110px;
}
.invoice-summary-bar .summary-item label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    color: #6c757d;
    font-weight: 600;
    margin-bottom: 4px;
}
.invoice-summary-bar .summary-item input {
    text-align: right;
}
.invoice-summary-bar .grand-total-item {
    flex: 1 1 140px;
}
.invoice-summary-bar .grand-total-item label {
    color: #3b3bcf;
}
.invoice-summary-bar .grand-total-item input {
    font-weight: 700;
    font-size: 15px;
    color: #3b3bcf;
    background-color: #eef0ff !important;
    border-color: #c3c8f5 !important;
}
@media (max-width: 768px) {
    .invoice-summary-bar .summary-item {
        flex: 1 1 45%;
    }
}

/* Top header fields: Date / Invoice Type / Store Location / PO Reference / VAT — equal widths */
.header-fields-row {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
}
.header-fields-row .header-field-col {
    flex: 1 1 0;
    max-width: none;
    min-width: 0;
    padding-left: 0; padding-right: 0;   /* (2026-11-18) one row: date, type, location, PO, VAT, currency, rate */
}
.header-fields-row { flex-wrap: nowrap; align-items: flex-end; }
@media (max-width: 1100px) { .header-fields-row { flex-wrap: wrap; } .header-fields-row .header-field-col { flex: 1 1 30%; } }
@media (max-width: 768px) {
    .header-fields-row .header-field-col {
        flex: 1 1 45%;
    }
}
@media (max-width: 480px) {
    .header-fields-row .header-field-col {
        flex: 1 1 100%;
    }
}
    </style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Invoice Confirmation</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                     
         
@if($message = Session::get('success'))
<div class="alert alert-success">
  <p>{{$message}}</p>
</div>
@endif
               {{-- Server-side validation errors --}}
          @if ($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
          @endif

          @if (session('error') && !session('cogs_approval_available'))
            <div class="alert alert-danger">
              <strong>Error:</strong> {{ session('error') }}
            </div>
          @endif

          {{-- ✅ (2026-10-22) credit customer over limit / days: needs approval --}}
          @foreach (($creditNotes ?? []) as $creditNote)
            <div class="alert alert-warning" role="alert">
              <strong>Needs approval:</strong> {{ $creditNote }} Confirming will ask you to send this invoice for management approval.
            </div>
          @endforeach

          {{-- (2026-11-06) customer ageing for each credit customer, as on the approval page --}}
          @foreach (($agings ?? []) as $aging)
            @include('partials.customer-aging', ['aging' => $aging, 'dec' => $currencyDecimals ?? 2])
          @endforeach

          {{-- ✅ (2026-10-22) cash / bill-to-bill customer with an outstanding --}}
          @foreach (($outstandingBlocks ?? []) as $blockMsg)
            <div class="alert alert-warning" role="alert">
              <strong>Cannot invoice:</strong> {{ $blockMsg }}
            </div>
          @endforeach

          @if (session('success'))
            <div class="alert alert-success">
              {{ session('success') }}
            </div>
          @endif
 
                  
                  <p class="card-description">
                
                  </p>
                  <div class="table-responsive">
                <form class="form-sample"  action="{{url('sale-to-confirm.store')}}" method="post" id="invoiceConfirmation">
                    
                  {{csrf_field()}}
                  {{-- Populated by JS only when the person chooses "Send
                       for Approval" on the COGS-exceeds-revenue prompt
                       below - see sale_to_confirm_store()'s catch block
                       for how this is read server-side. --}}
                  <input type="hidden" name="send_for_approval" id="send_for_approval" value="0">
                  <input type="hidden" name="approver_id" id="approver_id" value="">
                  
                   
                  <div class="row">
                  <div class="col-lg-12 grid-margin stretch-card header-fields-row">
                  <div class="col-3 col-md-3 col-sm-6 col-xs-12 header-field-col" >
    <label for="vat_toggle">Date</label>
    {{-- ✅ FIX: allow_back_date is the master switch (see JS below):
         'Yes' -> field is fully open, no min/max, no locking at all.
         'No'  -> locked to today for every Invoice Type EXCEPT
                  "Export", which is allowed up to 7 days back-dated
                  (never post-dated) - based on the selected Invoice
                  Type option's data-code.

         readonly (an earlier approach) turned out NOT to reliably
         block manual typing on a date input across browsers - it stops
         the calendar picker, but some browsers still let the keyboard
         edit the day/month/year segments directly even though the
         field is "readonly", so a locked invoice could still get a
         hand-typed back/post-date past the min/max. disabled DOES
         block all keyboard and pointer interaction everywhere, but a
         disabled input's value is excluded from the form POST
         entirely - so the actual submitted value now lives in a
         separate hidden field (kept in sync by JS below), and THIS
         visible field is only ever disabled or enabled, never
         readonly. Matched by a hard server-side check in
         sale_to_confirm_store() that re-derives allow_back_date/the
         submitted integration_type itself (not trusted from the
         client) and rejects anything outside whatever IS allowed. --}}
    <input type="date" id="in_date_visible" class="form-control"
           value="{{ date('Y-m-d') }}"
           data-today="{{ date('Y-m-d') }}"
           min="{{ date('Y-m-d') }}"
           max="{{ date('Y-m-d') }}"
           disabled>
    <input type="hidden" name="in_date" id="in_date" value="{{ date('Y-m-d') }}">
</div>

                  <div class="col-3 col-md-3 col-sm-6 col-xs-12 header-field-col" >
    <label>Invoice Type</label>
    <select class="form-control " name="integration_type" id="integration_type" >

        @foreach($integrationType as $integrationtype)
        @if(old('integration_type') ? old('integration_type') == $integrationtype->id : $integrationtype->is_default=='Yes')
        <option selected value="{{$integrationtype->id}}" data-code="{{ $integrationtype->code }}">{{$integrationtype->code}} </option>
        @else
        <option  value="{{$integrationtype->id}}" data-code="{{ $integrationtype->code }}">{{$integrationtype->code}} </option>
        @endif
        @endforeach
    </select>
</div>
                <div class="col-3 col-md-3 col-sm-6 col-xs-12 header-field-col">
    <label for="warehouse_id">Store Location</label>
    @php
        // ✅ (2026-10-21): lines picked in the app with a location stock out
        // from that location; the Store Location is needed only for the
        // stock lines that were not (fully) picked with one.
        $pickLoc = [];
        $needsWh = false;
        foreach ($details as $d) {
            if ((int) ($d->inventory_required ?? 0) !== 1) {
                continue;
            }
            $rowsP = $pickedBatches[$d->detail_id] ?? [];
            $allLoc = !empty($rowsP) && collect($rowsP)->every(fn ($r) => !empty($r['warehouse_id']));
            if ($allLoc) {
                $pickLoc[$d->detail_id] = collect($rowsP)->pluck('warehouse')->filter()->unique()->implode(', ');
            } else {
                $needsWh = true;
            }
        }
    @endphp

    <select class="form-control" name="warehouse_id" id="warehouse_id" @if($needsWh) required @endif>
        @if($needsWh)
        <option value="" disabled>
            Select Store Location
        </option>
        @else
        <option value="" selected>From picking locations</option>
        @endif

        @foreach($warehouse as $warehous)
            <option value="{{ $warehous->id }}"
                {{ old('warehouse_id', request('dd_warehouse')) == $warehous->id ? 'selected' : '' }}>
                {{ $warehous->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="col-2 col-md-2 col-sm-6 col-xs-12 header-field-col" >
    <label for="vat_toggle">PO Reference</label>
   <input type="text" name="po_reference" class="form-control" value="{{ old('po_reference') }}">
</div>

                    <div class="col-1 col-md-1 col-sm-6 col-xs-12 header-field-col" >
    <label for="vat_toggle">VAT:</label>
    <select class="form-control " name="vat_toggle" id="vat_toggle" >
        <option value="1" {{ old('vat_toggle', '1') == '1' ? 'selected' : '' }}>Vat </option>
        <option value="0" {{ old('vat_toggle', '1') == '0' ? 'selected' : '' }}>No Vat </option>
    </select>
</div>
{{-- (2026-11-18) currency + rate in the same header row (from the sales order) --}}
@include('partials.currency-pick', ['curId' => optional($results->first())->currency_id, 'curRate' => optional($results->first())->exchange_rate, 'cpInline' => true])
</div>
</div>

{{-- (2026-11-18) currency of the invoice (from the sales order) and, for an export, the details the UAE export
     tax invoice shows: date of supply, transport, ports, incoterms. Shown for a customer outside the company's
     country, a foreign currency, or Invoice Type "Export". --}}
@php
    $xSo = $results->first();
    $xDefCountry = \App\Models\Country::where('store_id', \Illuminate\Support\Facades\Auth::user()->store_id)->where('is_default', 1)->value('id');
    $xCust = $xSo ? \App\Models\Customer::find($xSo->customer_id) : null;
    $xForeign = $xCust && $xDefCountry && $xCust->country_id && (int) $xCust->country_id !== (int) $xDefCountry;
@endphp
<div class="row" id="xExport" style="margin:0 0 10px;{{ $xForeign ? '' : 'display:none' }}" data-foreign="{{ $xForeign ? 1 : 0 }}">
  <div class="col-lg-12" style="border:1px solid #e0e7ff;background:#f8f9ff;border-radius:10px;padding:10px 14px">
    <div style="font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#4f46e5;margin-bottom:6px">Export &amp; shipping details (printed on the export tax invoice)</div>
    <div id="xVatHint" style="font-size:.8rem;color:#92400e;margin:-2px 0 8px">Export of goods outside the UAE is zero-rated: choose <b>No Vat</b>. The invoice prints VAT 0%, and for a foreign currency also the AED amounts at this rate.</div>
    <div style="display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px">
      <div><label for="supply_date">Date of supply</label><input type="date" class="form-control" name="supply_date" id="supply_date" value="{{ old('supply_date') }}" max="{{ date('Y-m-d') }}" title="When the goods left / were delivered, if not the invoice date"></div>
      <div><label for="transport_mode">Mode of transport</label>
        <input type="text" class="form-control" name="transport_mode" id="transport_mode" list="xModes" maxlength="50" value="{{ old('transport_mode') }}">
        <datalist id="xModes"><option value="Sea Freight"><option value="Air Freight"><option value="Road Freight"><option value="Courier"></datalist></div>
      <div><label for="port_of_loading">Port of loading / exit</label><input type="text" class="form-control" name="port_of_loading" id="port_of_loading" maxlength="120" data-std-loc data-std-mode="#transport_mode" value="{{ old('port_of_loading') }}" placeholder="e.g. Jebel Ali Port, UAE"></div>
      <div><label for="port_of_discharge">Destination port</label><input type="text" class="form-control" name="port_of_discharge" id="port_of_discharge" maxlength="120" data-std-loc data-std-mode="#transport_mode" value="{{ old('port_of_discharge') }}"></div>
      <div><label for="incoterms">Incoterms</label>
        <input type="text" class="form-control" name="incoterms" id="incoterms" list="xInco" maxlength="60" value="{{ old('incoterms') }}" placeholder="e.g. FOB Jebel Ali">
        <datalist id="xInco"><option value="EXW"><option value="FCA"><option value="FOB"><option value="CFR"><option value="CIF"><option value="CPT"><option value="CIP"><option value="DAP"><option value="DPU"><option value="DDP"></datalist></div>
    </div>
  </div>
</div>
<script>
(function () {
  var box = document.getElementById('xExport'), hint = document.getElementById('xVatHint'), it = document.getElementById('integration_type');
  var foreign = box && box.getAttribute('data-foreign') === '1', curForeign = false;
  function isExportType() { var o = it && it.options[it.selectedIndex]; return !!(o && /export/i.test(o.getAttribute('data-code') || o.text)); }
  function show() {
    var on = foreign || curForeign || isExportType();
    if (box) box.style.display = on ? '' : 'none';
    if (hint) hint.style.display = on ? '' : 'none';
  }
  document.addEventListener('mz-currency', function (e) { curForeign = !e.detail.isDefault; show(); });
  if (it) it.addEventListener('change', show);
  var cs = document.getElementById('cp_currency');
  if (cs && cs.options[cs.selectedIndex]) curForeign = cs.options[cs.selectedIndex].getAttribute('data-default') !== '1';
  show();
})();
</script>

                  @if(count($results))
                  
                  @php $lineIndex = 0; $shownPickLines = []; @endphp
                  @foreach($results as $key=>$result)
                
                   <input type="hidden" name="supplier_id" id="supplier_id" class="form-control" value="{{$result->customer_id}}">
                   <input type="hidden" class="form-control"  name="goods_out_order_id[]" value="{{$result->id}}" />
                   <input type="hidden" name="delivery_note_id[]" value="{{ $result->delivery_note_id }}">
                  <div class="order-info-bar">
                  <span class="info-item">{{$result->invoice_no}}</span>
                  <span class="info-item">{{ $result->delivery_note_invoice }}</span>
                  <span class="info-item">@foreach($result->customer as $cust){{$cust->name}} @endforeach</span>
                  <span class="info-item">@if($result->details->isNotEmpty())
    {{ $result->details->first()->picklistNo }}
@endif</span>
                  <span class="info-item">@foreach($result->user as $use){{$use->name}} @endforeach</span>
                  </div>
                <table class="table table-hover" id="value-table1" width="100%">
                      <thead>
                        <tr>

                          <th width="36%">Product</th>
                           <th width="9%">Unit</th>
                           <th width="7%">Stock</th>
                           <th width="8%">Type</th>
                          <th width="8%">Qty</th>
                          <th width="8%">Actual Qty</th>
                          <th width="8%">Rate<span class="cur-tag"></span></th>
                            <th width="8%">Tax<span class="cur-tag"></span></th>
                          <th width="8%">Amount<span class="cur-tag"></span></th>
                        </tr>
                      </thead>
                      <tbody>
                  
                     @foreach($details as $item)
                   {{-- (2026-12-17) a delivery note shows only its own pick list's lines, each pick line once: with two delivery
                        notes of one order ticked, every note listed the lines of both and the invoice came out double --}}
                   @if($item->goods_out_id == $result->id
                       && (empty($result->delivery_note_picklist) || (int) $item->picklistID === (int) $result->delivery_note_picklist)
                       && !isset($shownPickLines[$item->pick_line_id]))
                   @php $shownPickLines[$item->pick_line_id] = true; @endphp

                        <tr data-inventory-required="{{ $item->inventory_required ?? 0 }}"
                            data-cogs-required="{{ (($item->cogs_required ?? 1) && ($item->inventory_required ?? 1)) ? 1 : 0 }}"
                            @if(isset($pickLoc[$item->detail_id])) data-picked-loc="1" @endif>
                        <input type="hidden" class="form-control"  name="goods_out_order_detail_id[]" value="{{$item->detail_id}}" />
               
                            <td><button type="button" class="btn btn-success btn-sm add-product-btn">+</button> {{$item->name}}
                            <span class="get-price-btn" title="Check price history" role="button" style="cursor:pointer;display:inline-block;vertical-align:middle;margin-left:4px;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#198754" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.24L4 3a1 1 0 0 0-1 1l.24 5.59a2 2 0 0 0 .59 1.41l9.58 9.58a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.82Z"></path><circle cx="7.5" cy="7.5" r="1.2" fill="#198754" stroke="none"></circle></svg>
                            </span>
                            <input type="hidden" class="form-control item-select" name="product_id" value="{{$item->product_id}}" >
                            @if(old("product-description.$lineIndex", $item->itemDescription) != null)
                            
                            <input type="text" class="form-control product-description" name="product-description[]" value="{{ old("product-description.$lineIndex", $item->itemDescription) }}"  />
                            @else
                            <input type="text" class="form-control product-description" name="product-description[]"  style="display: none;"  />
                            @endif
                        </td>
                            
                            <!-- <td>{{$item->unit}}</td> -->
                            <td>
        <select class="form-control unit-dropdown" name="unit[]" data-product-id="{{ $item->item_id }}">
            <option value="{{$item->unit_id}}" selected>{{$item->unit}}</option>
        </select>
    </td>
<td>
    @php
        // Check if inventory_required is 1 for this product
        $inventoryRequired = $item->inventory_required ?? 0;
    @endphp
    
    @if($inventoryRequired == 1)
        {{-- ✅ (2026-10-19) click the stock qty: stock by batch & expiry in the
             selected Store Location; a line picked with the app shows its
             picked batches against it (the invoice stocks out exactly those) --}}
        @if(isset($pickLoc[$item->detail_id]))
        {{-- ✅ (2026-10-21) picked with a location: stocks out from there;
             the server checks the picked batches in those locations --}}
        <span class="js-batch-stock stock-qty-link" role="button" tabindex="0"
              data-item="{{ $item->product_id }}"
              data-product="{{ $item->name }}"
              data-picked="{{ json_encode($pickedBatches[$item->detail_id] ?? []) }}"
              title="Picked from {{ $pickLoc[$item->detail_id] }} - click to see stock by location, batch &amp; expiry">
        <span class="stock-display badge bg-info" style="font-size:12px;padding:5px 10px;">Picked</span>
        </span>
        <small class="d-block text-muted" style="font-size:11px;line-height:1.2;margin-top:2px;">{{ $pickLoc[$item->detail_id] }}</small>
        <input type="hidden"
               class="stock-value"
               value="999999">
        @else
        <span class="js-batch-stock stock-qty-link" role="button" tabindex="0"
              data-item="{{ $item->product_id }}"
              data-product="{{ $item->name }}"
              data-warehouse-from="#warehouse_id"
              data-picked="{{ json_encode($pickedBatches[$item->detail_id] ?? []) }}"
              title="Click to see stock by batch &amp; expiry">
        <span class="stock-display badge bg-secondary"
              style="font-size:12px;padding:5px 10px;">
            0
        </span>
        </span>
        <input type="hidden"
               class="stock-value"
               value="0">
        @endif
    @else
        <span class="stock-display badge bg-secondary"
              style="font-size:12px;padding:5px 10px;">
            -
        </span>
        <input type="hidden"
               class="stock-value"
               value="999999">
    @endif
</td>
                            <td><select class="form-control product_type" name="product_type[]" >
                         @foreach($productType as $type)
                         <option value="{{ $type->id }}" data-cogs-applicable="{{ $type->cogs_applicable ?? 1 }}" @selected($type->id == old("product_type.$lineIndex", $item->product_type_id))>
                        {{ $type->name }}
                        </option>
                        @endforeach
                        </select></td>
                            <td style="text-align: right !important; padding-right: 16px;">{{ $item->quantity}}</td>
                            <td><div class="actual-qty-cell">
                                <input type="text" class="form-control quantity" name="approved_qty[]" value="{{ old("approved_qty.$lineIndex", $item->approved_quantity) }}"  readonly/>
                                </div></td>  
                            <td><input type="text" class="form-control mrp" name="mrp[]" value="{{ old("mrp.$lineIndex", $item->mrp) }}" /></td>
                            <td> <input type="hidden" class="form-control taxable" name="taxable[]" value="{{ old("taxable.$lineIndex", round(($item->approved_quantity) * $item->mrp, $currencyDecimals ?? 2)) }}"  readonly />
                            <input type="text" class="form-control tax_amt" name="tax_amt[]" 
                            value="{{ old("tax_amt.$lineIndex", round(($item->approved_quantity * $item->mrp) * 0.05,$currencyDecimals ?? 2)) }}" 
                            readonly /></td>
                            <td style="text-align: right !important; padding-right: 16px;">
                           
                                <input type="text" class="form-control amount" name="amount[]" value="{{ old("amount.$lineIndex", round(round(($item->approved_quantity) * $item->mrp, $currencyDecimals ?? 2) + round(($item->approved_quantity) * $item->mrp * 0.05, $currencyDecimals ?? 2), $currencyDecimals ?? 2)) }}"  readonly style="text-align: right !important;" /></td>
                           
                        </tr>
                        @php $lineIndex++; @endphp
                        @endif 
                        @endforeach
                    
                      
                      </tbody>
                    </table>
                  @endforeach
                  {{-- (2026-12-17) one summary for the invoice: it sat inside the loop, so two delivery notes gave two
                       Total / Grand total bars with the same field names (the second posted over the first) --}}
                  @php $result = $results->first(); @endphp
                
                <!-- <button type="button" class="btn btn-primary" id="addComponentRowBtn">Add New Row</button> -->
                  <hr>
                    <table class="table table-striped mt-3" id="componentTable" width="100%">
                                           
                                            <tbody>
                                               
                                            </tbody>
                                           
                                        </table>
                                        @php
                                            // Values going INTO <input>s must be plain numbers: no thousands
                                            // separator. number_format(1155, 2) gives "1,155.00", which the
                                            // page script reads as 1 (parseFloat stops at the comma) and MySQL
                                            // rejects on save. Also accepts old() values that already contain
                                            // commas, so the redisplay after a failed save can't crash.
                                            $dec = $currencyDecimals ?? 2;
                                            $inputNum = fn($v) => number_format((float) str_replace(',', '', (string) ($v ?? 0)), $dec, '.', '');
                                        @endphp
                                        <div class="invoice-summary-bar">
                                        <div class="summary-item">
                            <label for="total">Total<span class="cur-tag"></span></label>
                            <input type="text" class="form-control" id="total" name="total" value="{{ $inputNum($result->total) }}" step="any" readonly>
                        </div>
                        <div class="summary-item">
                            <label for="discount_type">Discount Type</label>
                            <select class="form-control " name="discount_type" id="discount_type" >
                                               @if(old('discount_type', $result->discount_type)=='percentage')
                                                <option selected value="percentage">Percentage </option>
                                                <option value="amount">Amount </option>
                                                @else
                                                <option  value="percentage">Percentage </option>
                                                <option selected value="amount"> Amount</option>
                                                @endif
                                                  
                                            </select>
                        </div>
                        <div class="summary-item">
                            <label for="discount_percentage" id="discount_percentage_label">@if(old('discount_type', $result->discount_type)=='amount')Discount Amount@else Discount %@endif</label>
                            <input type="text" class="form-control" id="discount_percentage" name="discount_percentage" value="{{ $inputNum(old('discount_percentage', $result->discount_percentage)) }}" step="any" min="0" >
                        </div>
                        <div class="summary-item">
                        <label for="discount">Discount<span class="cur-tag"></span></label>
                        <input type="text" class="form-control" id="discount" name="discount" value="{{ $inputNum(old('discount', ($result->discount < 0 ? 0 : $result->discount))) }}" step="any" readonly >
                        </div>
                        @php
                     // Flat discount
                         $subTotal = $result->total - $result->discount;
                         @endphp

                         <div class="summary-item">
                         <label for="sub_total">Sub Total<span class="cur-tag"></span></label>
                      <input type="text" 
                    class="form-control" 
                     id="sub_total" 
                    name="sub_total" 
                    value="{{ $inputNum($subTotal) }}" 
                    step="any" 
                    readonly>
                        </div>
                        <div class="summary-item">
                            <label for="total_tax">Total Tax<span class="cur-tag"></span></label>
                            <input type="text" class="form-control" id="total_tax" name="total_tax" value="" step="any" readonly>
                        </div>
                        <div class="summary-item">
                            <label for="round_off">Round Off<span class="cur-tag"></span></label>
                            <input type="text" class="form-control" id="round_off" name="round_off" value="{{ $inputNum(old('round_off', 0)) }}">
                        </div>
                        <div class="summary-item grand-total-item">
                            <label for="grand_total">Grand Total<span class="cur-tag"></span></label>
                            <input type="text" class="form-control" id="grand_total" name="grand_total" value="" readonly>
                        <div id="cur-base-total" style="font-size:.75rem;color:#4338ca;margin-top:3px;display:none"></div>
</div>
                        </div>
                        <div class="form-row">
                        <div class="form-group col-md-12">
    <label for="delivery_location">Delivery Location:</label>
    <textarea name="delivery_location" id="delivery_location" class="form-control">{{$result->delivery_location}}</textarea>
</div>

         <div class="form-group col-md-12">
                            <label for="grand_total">Narration:</label>
                            <input type="text" class="form-control" id="narration" name="narration" value="{{ old('narration') }}">
                        </div>
                @endif
                                        </div>
                                       
                  </div>
              
                  <div class="row">
                     
                     
                    
                 
                     <div class="col-md-2 col-sm-6 col-xs-12 mt-2">
                     <div class="submitbutton">
                   
 </div>
                    <button type="submit" class="btn btn-primary mb-2 submit" id="submitBtn" @if(!empty($outstandingBlocks)) disabled title="Outstanding to be settled first" @endif>Confirm Invoice</button>
</form>
                </div>
              </div>
            </div>
            </div>
            </div>
            
@include('partials.discount-hint')   {{-- (2026-11-20) live "10% of 253.75 = 25.38" under the discount box --}}
@endsection
@section('script')
@include('partials.batch-stock-modal')
<script>
    // Store-wise currency decimal precision, sourced from the same
    // $currencyDecimals the controller uses for rounding (resolveCurrencyDecimals()).
    // Falls back to 2 only if the server didn't pass a value, matching the
    // Blade-side `?? 2` fallback used elsewhere on this page.
    var currencyDecimals = {{ $currencyDecimals ?? 2 }};
    // Master switch for the Date field's restriction (see
    // applyInvoiceDateRestriction() below): 'Yes' -> no checks at all;
    // 'No' -> the existing locked-to-today/Export-7-day logic applies.
    var allowBackDate = @json($storeSettings->allow_back_date ?? 'No');
</script>

<script>
    // Read an amount from an input, ignoring thousands separators ("1,155.00" -> 1155)
    function toNum(v) {
        return parseFloat(String(v == null ? '' : v).replace(/,/g, '')) || 0;
    }
    document.getElementById('discount_percentage').addEventListener('input', function (e) {
    if (parseFloat(this.value) < 0) {
        this.value = 0;
    }
});
    // ✅ NEW: allow_back_date is the master switch.
    //   'Yes' -> no checks at all: field fully enabled, no min/max, any
    //            date (back or post-dated) can be picked/typed freely.
    //   'No'  -> the previous behaviour: locked to today for every
    //            Invoice Type except "Export", which may be back-dated
    //            up to 7 days (still never post-dated).
    // Re-applied on load (for whatever Invoice Type is selected/
    // defaulted) and again on every change of the dropdown.
    //
    // #in_date_visible is what the user actually sees/edits; #in_date is
    // a hidden field that's the one actually named "in_date" and posted
    // with the form - kept in sync from the visible field whenever it
    // changes. This split exists because `readonly` on a date input
    // does NOT reliably block hand-typing the day/month/year segments
    // in every browser (it only reliably blocks the calendar picker),
    // so a "locked" field could still be typed past its min/max.
    // `disabled` blocks all keyboard/pointer interaction everywhere,
    // but a disabled field's value never posts - hence the hidden
    // mirror. All of this is a UX convenience regardless - the real
    // enforcement is server-side in sale_to_confirm_store(), which
    // re-derives allow_back_date/the submitted integration_type itself
    // rather than trusting anything sent from the browser.
    function applyInvoiceDateRestriction() {
        var $visible = $('#in_date_visible');
        var $actual = $('#in_date');
        var todayStr = $visible.attr('data-today');

        if (allowBackDate === 'Yes') {
            $visible.prop('disabled', false).removeAttr('min').removeAttr('max');
            return;
        }

        var selectedOption = $('#integration_type option:selected');
        var isExport = (selectedOption.data('code') || '').toString().trim().toLowerCase() === 'export';

        $visible.attr('max', todayStr);

        if (isExport) {
            var sevenDaysAgo = new Date();
            sevenDaysAgo.setDate(sevenDaysAgo.getDate() - 7);
            var minStr = sevenDaysAgo.toISOString().slice(0, 10);

            $visible.prop('disabled', false).attr('min', minStr);
        } else {
            $visible.prop('disabled', true).attr('min', todayStr).val(todayStr);
            $actual.val(todayStr);
        }
    }

    $(document).on('change', '#integration_type', applyInvoiceDateRestriction);

    // Keep the hidden, actually-submitted field in sync with whatever
    // the (enabled, Export-only) visible field is set to.
    $(document).on('change input', '#in_date_visible', function () {
        $('#in_date').val($(this).val());
    });

    $(document).ready(function () {
        applyInvoiceDateRestriction();

        // Initialize DataTable
        calculateTotal();
        $('#value-table').DataTable({
            order: [[0, 'desc']]
        });
        $('#componentTable').on('change', 'select[name="product_id[]"]', function() {
        let productId = $(this).val();
        let row = $(this).closest('tr');

        // Clear the Unit dropdown
        row.find('select[name="ad-unit[]"]').html('<option value="">Select Unit</option>');

        if (productId) {
            // AJAX request to fetch units based on the selected product
            $.ajax({
                url: '{{ route("get-units", ":productId") }}'.replace(':productId', productId),  // Route to the controller function
                type: 'GET',
                success: function(response) {
                    if (response.units.length > 0) {
                        response.units.forEach(function(unit) {
                            row.find('select[name="ad-unit[]"]').append(`<option value="${unit.id}">${unit.name}</option>`);
                        });
                    }
                },
                error: function() {
                    alert('Failed to load units.');
                }
            });
        }
    });
        // Add new row functionality
        $('#addComponentRowBtn').on('click', function () {
            let newRow = `
                <tr>
                    <td width="40%"><button type="button" class="btn btn-success btn-sm ad-add-product-btn">+</button>
                        <select class="form-control item-select select2" name="product_id[]">
                            <option value="0">Select Product</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>  <input type="text" class="form-control ad-product-description" name="ad-product-description[]" style="display: none;"  />
                    </td>
                    <td width="15%">
                        <select class="form-control unit-dropdown" name="ad-unit[]">
                            <option value="">Select Unit</option>
                        </select>
                    </td>
                    <td width="10%">
                        <span class="stock-display badge bg-secondary" style="font-size:12px;padding:5px 10px;">0</span>
                        <input type="hidden" class="stock-value" value="0">
                    </td>
                      <td width="10%"><select class="form-control product_type" name="ad-product_type[]" >
    @foreach($productType as $type)
        <option value="{{ $type->id }}" data-cogs-applicable="{{ $type->cogs_applicable ?? 1 }}">
            {{ $type->name }}
        </option>
    @endforeach
</select></td>
                        <td width="5%">0</td>                            
                    <td width="10%">
                        <input type="text" name="ad-quantity[]" class="form-control quantity" value="1">
                    </td>
                     <td width="10%"><input type="text" class="form-control mrp" name="ad-mrp[]"  /></td>
                   <td width="10%"><input type="hidden" class="form-control taxable" name="ad-taxable[]"  readonly />
                   <input type="text" class="form-control amount" name="ad-amount[]"   readonly /></td>
                                                 
                </tr>
            `;
            $('#componentTable tbody').append(newRow);

            // Reinitialize select2 for the newly added row
            $('#componentTable tbody tr:last-child').find('.select2').select2({
                placeholder: '-- Select Product --',
                allowClear: true
            });
        });
        $(document).on('keyup change', '.mrp', function () {
       
        var $row = $(this).closest('tr'); // Get the current row
        var productType = parseFloat($row.find('.product_type').val()) || 0; 
        var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
        if(productType==1){
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
       }else{
       
        var mrp =  0; // Get MRP
       }
        var taxRate = 0; // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount

        var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
        
        $row.find('.taxable').val((rowAmount).toFixed(currencyDecimals));
        $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));
        calculateTotal();
    });
    $(document).on('keyup change', '.quantity', function () {
       
       var $row = $(this).closest('tr'); // Get the current row
       var productType = parseFloat($row.find('.product_type').val()) || 0; 

       var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
       if(productType==1){
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
       }else{
        var mrp =  0; // Get MRP
       }
       var taxRate = 0; // Example tax rate (5%)

       // Calculate row amount and tax
       var rowAmount = quantity * mrp; // Calculate row amount
         var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
       
       $row.find('.taxable').val((rowAmount).toFixed(currencyDecimals));
       $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));
       calculateTotal();
   });
   $(document).on('change', '.product_type', function () {
       
       var $row = $(this).closest('tr'); // Get the current row
       var productType = parseFloat($row.find('.product_type').val()) || 0; 
       var quantity = parseFloat($row.find('.quantity').val()) || 0; // Get quantity
       if(productType==1){
        var mrp = parseFloat($row.find('.mrp').val()) || 0; // Get MRP
       }else{
        $row.find('.mrp').val(0);
        var mrp =  0; // Get MRP
       }
      
       var taxRate = 0; // Example tax rate (5%)

       // Calculate row amount and tax
       var rowAmount = quantity * mrp; // Calculate row amount
       var vat= $('#vat_toggle').val();
       var taxRate = 0.05;
        if(vat==1){ var taxRate = 0.05;} else{ var taxRate = 0;}
        // Example tax rate (5%)

        // Calculate row amount and tax
        var rowAmount = quantity * mrp; // Calculate row amount
        var taxAmount = rowAmount * taxRate; // Calculate tax

        // Update tax amount and total amount for the row
        $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));
       
       $row.find('.taxable').val((rowAmount).toFixed(currencyDecimals));
       $row.find('.amount').val((rowAmount + taxAmount).toFixed(currencyDecimals));
       calculateTotal();
   });
   
  $(document).on('change', '.unit-dropdown', function() {
    var $row = $(this).closest('tr');
    var selectedUnitId = $(this).val();
    var $mrp = $row.find('.mrp');
    var item_id = $row.find('.item-select').val();
    var customer_id = 0;
    
    // Check inventory_required
    var inventoryRequired = $row.data('inventory-required') || 0;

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
                    
                    // Only update stock if inventory_required is 1
                    if (inventoryRequired == 1) {
                        $row.find('.stock-display').text(response.stock || 0);
                    }
                    
                    var qty = $row.find('.quantity').val();
                    var mrp = $mrp.val();
                    var rowAmount = qty * mrp;
                    $row.find('.taxable').val((rowAmount).toFixed(currencyDecimals));
                    var vat = $('#vat_toggle').val();
                    var taxRate = 0.05;
                    if(vat == 1) { var taxRate = 0.05; } else { var taxRate = 0; }
                    var taxAmount = rowAmount * taxRate;
                    var totalAmount = rowAmount + taxAmount;

                    // Was missing before: .tax_amt was left at its stale
                    // page-load value (computed from the OLD mrp) whenever
                    // the unit was changed here, which caused the invoice's
                    // total_tax (summed from all .tax_amt fields in
                    // calculateTotal()) to be wrong even though .taxable
                    // and .amount were correctly refreshed. This is the
                    // root cause of invoices like SI15085 saving a VAT
                    // figure that doesn't match 5% of the subtotal.
                    $row.find('.tax_amt').val(taxAmount.toFixed(currencyDecimals));

                    $row.find('.amount').val(totalAmount.toFixed(currencyDecimals));
                    calculateTotal();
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
   
       var vat=1;
    var subTotal = parseFloat($('#sub_total').val()) || 0;

    // Set tax rate based on VAT toggle
    var taxRate = (vat == 1) ? 0.05 : 0;
    // Calculate total tax
    var totalTax = subTotal * taxRate;

    // Set total tax value with 2 decimal places
    $('#total_tax').val(totalTax.toFixed(currencyDecimals));
}

    function calculateDiscount() {
        let total = parseFloat($('#total').val().replace(/,/g, '')) || 0; // Parse total value
        let discountValue = toNum($('#discount_percentage').val()); // Parse discount percentage / amount
        let discountType = $('#discount_type').val(); // Get selected discount type

        if (discountType === 'percentage') {
            // Calculate discount as percentage
            let calculatedDiscount = mzRound((total * discountValue) / 100);
            $('#discount').val(calculatedDiscount.toFixed(currencyDecimals)); // Update discount field
        } else if (discountType === 'amount') {
            // Use discount percentage field value directly as amount
            $('#discount').val(discountValue.toFixed(currencyDecimals));
        }
    
    }

    // Keep the "Discount %" / "Discount Amount" label in sync with the selected discount type
    function updateDiscountLabel() {
        let discountType = $('#discount_type').val();
        $('#discount_percentage_label').text(discountType === 'amount' ? 'Discount Amount' : 'Discount %');
    }
    // Function to calculate totals and update summary fields
    // (2026-11-28) half-up rounding to the currency decimals, like the server's round(): toFixed() works on the binary
    // value, so 22.575 (15% of 150.50) became 22.57 on screen but 22.58 on the server -> "VAT mismatch ... diff 0.01"
    function mzRound(v) { v = Number(v) || 0; var d = currencyDecimals; return Number(Math.round(Number(Math.abs(v) + 'e' + d)) + 'e-' + d) * (v < 0 ? -1 : 1); }

    function calculateTotal() {
     
    var total = 0.00; // Initialize total
    var totalTax = 0.00; // Initialize total tax

    // Calculate total from all rows
    // (2026-11-10) each line rounded to the currency decimals before adding,
    // the same way the server saves the lines - an unrounded line (e.g.
    // 24 x 7.619 = 182.856) made the total differ by a fils or two and the
    // save was rejected with "VAT mismatch"
    $('.taxable').each(function () {
        total += Number((parseFloat($(this).val()) || 0).toFixed(currencyDecimals));
    });
    total = Number(total.toFixed(currencyDecimals));

    $('#total').val(total.toFixed(currencyDecimals)); // Update total

    // Get discount details
    var discountType = $('[name="discount_type"]').val(); // 'percentage' or 'amount'
    var discount = toNum($('#discount').val()); // Discount value
    var discountAmt = 0.00; // Initialize discount amount
    var discount_percentage = toNum($('#discount_percentage').val()); // Discount value

    // Calculate discount amount
    if (discountType === 'percentage') {
        discountAmt = mzRound((total * discount_percentage) / 100); // Percentage discount, rounded once (sent as `discount`)
    } else if (discountType === 'amount') {
        discountAmt = mzRound(discount); // Fixed amount discount
    }

    $('#discount').val(discountAmt.toFixed(currencyDecimals)); // ← sync discount field to match sub_total calculation

    // Calculate tax based on VAT toggle
    var vat = parseInt($('#vat_toggle').val()) || 0;
    var taxRateConst = (vat === 1) ? 0.05 : 0;

    // Discount model: the discount comes off the pre-VAT (taxable) total,
    // and VAT is then computed fresh on what's left - NOT taken off the
    // tax-inclusive total with VAT backed out afterward. This matches
    // App\Services\LineDiscountAllocator (run server-side in
    // sale_to_confirm_store) and standard "net of discount, then tax"
    // invoicing: Discount + VAT + Total should reconcile the way a
    // customer reading the printed tax invoice expects. subTotal and
    // totalTax are each rounded once, right here, rather than chaining
    // multiple independent .toFixed() roundings through intermediate
    // values - that chaining is what previously let subTotal+totalTax
    // drift a cent from grand_total and trip the server's exact-balance
    // check ("Accounting Validation Failed [L0057]").
    // the server: taxable = total - discount (both already rounded), VAT = round(taxable x rate)
    var subTotal = mzRound(total - discountAmt);
    totalTax = mzRound(subTotal * taxRateConst);

    $('#sub_total').val(subTotal.toFixed(currencyDecimals)); // Update subtotal

    // Calculate grand total
    var grandTotal = mzRound(subTotal + totalTax);
    $('#total_tax').val(totalTax.toFixed(currencyDecimals)); // Update total tax
    $('#grand_total').val(grandTotal.toFixed(currencyDecimals)); // Update grand total

    // Apply round-off adjustment
    applyRoundOff();
}

    // Function to handle round-off adjustment
    function applyRoundOff() {
        var grandTotal = toNum($('#grand_total').val());
        var roundOff = toNum($('#round_off').val());
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals)); // Update adjusted grand total
    }

    // Trigger recalculation when the round-off value changes
    $('#round_off').on('keyup change', function () {
        var subTotal = toNum($('#sub_total').val());
        var taxAmount = toNum($('#total_tax').val());
        var roundOff = toNum($('#round_off').val());

        var grandTotal = subTotal + taxAmount;
        var adjustedGrandTotal = grandTotal + roundOff;

        $('#grand_total').val(adjustedGrandTotal.toFixed(currencyDecimals));
    });
    $('#discount_type').on('change', function() {
    calculateTotal();
});
$('#vat_toggle').on('change', function() {
    calculateDiscount();
    calculateTotal();
    $('.mrp, .quantity').trigger('change');
});
document.querySelector('.form-sample').addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
        }
    });
    $('#discount_type').on('change', function () {
        updateDiscountLabel(); // Switch the label between "Discount %" and "Discount Amount"
        calculateDiscount(); // Recalculate on discount type change
        calculateTotal();
    });

    $('#discount_percentage').on('keyup', function () {
        calculateDiscount(); // Recalculate on percentage value change
        calculateTotal();
    });

    updateDiscountLabel(); // Set the correct label on initial page load

    });
</script>
<script>
    document.getElementById('invoiceConfirmation').addEventListener('submit', function () {
        let submitButton = document.getElementById('submitBtn');
        submitButton.disabled = true; // Disable the button
        submitButton.innerHTML = 'Submitting...'; // Optional: Change button text
    });
    $(document).ready(function() {
    // On click of the button, toggle the visibility of the input field
    $('.add-product-btn').on('click', function() {
        // Find the input field in the same row and toggle its visibility
  
        // $(this).next('.product-description').toggle();
        $(this).closest('td').find('.product-description').toggle();
    });
    $('#componentTable').on('click', '.ad-add-product-btn', function() {
    // Find the input field in the same table cell and toggle its visibility
    $(this).closest('td').find('.ad-product-description').toggle();
});

    
});
$(document).ready(function() {
    $('.unit-dropdown').each(function() {
        let dropdown = $(this);
        let productId = dropdown.data('product-id');

        if (productId) {
            fetchUnits(productId, dropdown);
        }
    });

    $(document).on('change', '.product-type-dropdown', function() {
        let productId = $(this).val();
        let unitDropdown = $(this).closest('tr').find('.unit-dropdown');

        if (productId) {
            fetchUnits(productId, unitDropdown);
        }
    });

    function fetchUnits(productId, dropdown) {
        $.ajax({
            url: "{{ route('get-units', ':productId') }}".replace(':productId', productId),
            type: "GET",
            success: function(response) {
                // dropdown.empty();
                $.each(response.units, function(index, unit) {
                    dropdown.append(`<option value="${unit.id}">${unit.name}</option>`);
                });
            }
        });
    }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).on('click', '.get-price-btn', function(e) {

    // if (e.key === 'Tab') {

        let row = $(this).closest('tr');
        let product_id = row.find('.item-select').val();
        let supplier_id = $('#supplier_id').val(); // from the supplier select outside the row
        let report_type = 'All';


        if (product_id) {
            $.ajax({
                url: "{{ route('price_check_popup') }}", // use correct route name
                type: "GET",
                data: {
                    supplier_id: supplier_id,
                    product_id: product_id,
                    report_type: report_type
                },
                success: function(response) {
                    if (response.results && response.results.length > 0) {
                        let table = '<table class="table table-bordered"><thead><tr>' +
                            '<th>Date</th><th>Type</th><th>Invoice No</th><th>Unit</th><th>Rate</th><th>Qty</th><th>Amount</th><th>User</th>' +
                            '</tr></thead><tbody>';

                        response.results.forEach(function(item) {
                            table += `<tr>
                              <td>${item.master?.[0]?.in_date || ''}</td>
                                <td>${item.type}</td>
                              <td>${item.master?.[0]?.invoice_no || ''}</td>
                              <td>${item.units?.[0]?.name || ''}</td>
                                <td>${item.type === 'Sales' ? item.mrp : item.rate}</td>
                                <td>${item.quantity}</td>
                                <td>${item.amount}</td>
                      <td>${item.user?.[0]?.name || ''}</td>
                            </tr>`;
                        });

                        table += '</tbody></table>';

                        // Show popup
                        Swal.fire({
                            title: 'Price Check',
                            html: table,
                            width: '80%',
                            confirmButtonText: 'Close'
                        });
                    } else {
                        Swal.fire('No data found', '', 'info');
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error fetching data', '', 'error');
                }
            });
        }
    // }
});
</script>
<script>

function getProductStock(productId, warehouseId, unitId, row)
{
    // picked with a location: stock is checked per picking location on save
    if (row.data('picked-loc') == 1) {
        validateRowStock(row);
        return;
    }
    // Check if inventory_required is 1
    var inventoryRequired = row.data('inventory-required') || 0;
    
    // If inventory is not required, skip stock check
    if (inventoryRequired != 1) {
        row.find('.stock-display')
            .text('-')
            .removeClass()
            .addClass('stock-display badge bg-secondary');
        row.find('.stock-value').val(999999);
        validateRowStock(row);
        return;
    }
    
    if (!productId || !warehouseId || !unitId) {
        return;
    }

    row.find('.stock-display')
        .text('Loading...')
        .removeClass()
        .addClass('stock-display badge bg-info');

    $.ajax({
        url: "{{ route('pos.get-product-stock') }}",
        type: "GET",
        data: {
            product_id: productId,
            warehouse_id: warehouseId,
            unit_id: unitId
        },
        success: function(response)
        {
            if(response.success)
            {
                let stock = parseFloat(response.stock) || 0;
                row.find('.stock-value').val(stock);
                let stockDisplay = row.find('.stock-display');
                
                stockDisplay.removeClass(
                    'bg-secondary bg-success bg-danger bg-warning bg-info'
                );
                
                if(stock <= 0)
                {
                    stockDisplay
                        .addClass('bg-danger')
                        .text('Out');
                }
                else if(stock < 5)
                {
                    stockDisplay
                        .addClass('bg-warning')
                        .text(stock);
                }
                else
                {
                    stockDisplay
                        .addClass('bg-success')
                        .text(stock);
                }
                validateRowStock(row);
            }
        }
    });
}

function validateRowStock(row)
{
    // Check if inventory_required is 1
    var inventoryRequired = row.data('inventory-required') || 0;
    
    // If inventory is not required, always return valid
    if (inventoryRequired != 1) {
        row.find('.quantity').removeClass('is-invalid');
        row.find('.stock-warning').remove();
        return true;
    }
    
    let qty = parseFloat(row.find('.quantity').val()) || 0;
    let stock = parseFloat(row.find('.stock-value').val()) || 0;

    row.find('.stock-warning').remove();

    if(qty > stock)
    {
        row.find('.quantity').addClass('is-invalid');
        row.find('.quantity').after(
            `<small class="stock-warning text-danger d-block">
                Stock only ${stock}
            </small>`
        );
        $('#submitBtn')
            .prop('disabled', true)
            .removeClass('btn-primary')
            .addClass('btn-danger')
            .text('Stock Out');
        return false;
    }
    else
    {
        row.find('.quantity').removeClass('is-invalid');
        let hasInvalid = false;
        $('.quantity').each(function(){
            let r = $(this).closest('tr');
            // Skip validation for products with inventory_required != 1
            let invReq = r.data('inventory-required') || 0;
            if (invReq != 1) return;
            
            let q = parseFloat(r.find('.quantity').val()) || 0;
            let s = parseFloat(r.find('.stock-value').val()) || 0;
            if(q > s){
                hasInvalid = true;
            }
        });
        if(!hasInvalid)
        {
            $('#submitBtn')
                .prop('disabled', false)
                .removeClass('btn-danger')
                .addClass('btn-primary')
                .text('Confirm Invoice');
        }
        return true;
    }
}

$(document).ready(function(){

    loadAllStocks();
function loadAllStocks()
{
    let warehouseId = $('#warehouse_id').val();

    $('table tbody tr').each(function(){
        let row = $(this);
        if (row.data('picked-loc') == 1) return;   // picked with a location
        let productId = row.find('.item-select').val();
        let unitId = row.find('.unit-dropdown').val();
        
        // Only fetch stock if inventory_required is 1
        let inventoryRequired = row.data('inventory-required') || 0;
        
        if(inventoryRequired == 1 && productId && unitId && warehouseId)
        {
            getProductStock(productId, warehouseId, unitId, row);
        }
        else
        {
            // Set N/A for products without inventory tracking
            row.find('.stock-display')
                .text('-')
                .removeClass()
                .addClass('stock-display badge bg-secondary');
            row.find('.stock-value').val(999999);
            validateRowStock(row);
        }
    });
}

    $('#warehouse_id').on('change', function(){

        loadAllStocks();

    });

    $(document).on(
        'change',
        '.unit-dropdown',
        function(){

            let row = $(this).closest('tr');

            let productId =
                row.find('.item-select').val();

            let unitId =
                $(this).val();

            let warehouseId =
                $('#warehouse_id').val();

            getProductStock(
                productId,
                warehouseId,
                unitId,
                row
            );
        }
    );

    $(document).on(
        'keyup change',
        '.quantity',
        function(){

            let row = $(this).closest('tr');

            validateRowStock(row);
        }
    );

    // ✅ (2026-10-22): cash / bill-to-bill customer with an outstanding -
    // the server refuses it too
    var outstandingBlocks = @json($outstandingBlocks ?? []);
    if (outstandingBlocks.length) {
        $('#invoiceConfirmation').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            $('#submitBtn').prop('disabled', true);
            const msg = outstandingBlocks.join('\n');
            if (window.Swal) { Swal.fire({ icon: 'warning', title: 'Outstanding', text: msg }); } else { alert(msg); }
        });
    }

    // ✅ (2026-10-21): Store Location is needed only for stock lines that were
    // not picked with a location
    $('#invoiceConfirmation').on('submit', function (e) {
        if ($('#warehouse_id').val()) return;
        let missing = [];
        $('#invoiceConfirmation tbody tr').each(function () {
            const row = $(this);
            if (String(row.data('inventory-required') ?? 0) !== '1') return;
            if (row.data('picked-loc') == 1) return;
            missing.push(row.find('td:first').clone().children().remove().end().text().trim());
        });
        if (missing.length) {
            e.preventDefault();
            e.stopImmediatePropagation();
            $('#submitBtn').prop('disabled', false).text('Confirm Invoice');
            $('#warehouse_id').addClass('is-invalid').focus();
            const msg = 'Select the Store Location - not picked with a location: ' + missing.join(', ');
            if (window.Swal) { Swal.fire({ icon: 'warning', title: 'Store Location', text: msg }); } else { alert(msg); }
        }
    });

    $('#invoiceConfirmation').on('submit', function(e){

        // ✅ NEW (2026-10-09): zero rate on a revenue Type (e.g. Normal) -
        // ask the user to pick FOC / Sample (or enter a rate) BEFORE the
        // invoice is saved or sent for approval. Same rule the server
        // enforces in findZeroRevenueLine(); this just catches it sooner.
        let zeroRow = null;
        $('#invoiceConfirmation tbody tr').each(function () {
            const row = $(this);
            const opt = row.find('.product_type option:selected');
            if (!opt.length) return;
            row.find('.mrp').removeClass('is-invalid');
            if (String(opt.data('cogs-applicable') ?? 1) !== '1') return;  // FOC / Sample etc.
            if (String(row.data('cogs-required') ?? 1) !== '1') return;   // product doesn't need COGS
            const qty = toNum(row.find('.quantity').val());
            const rate = toNum(row.find('.mrp').val());
            if (qty > 0 && qty * rate <= 0) { zeroRow = row; return false; }
        });

        if (zeroRow) {
            e.preventDefault();
            zeroRow.find('.mrp').addClass('is-invalid').focus();
            // The other submit listener has already disabled the button.
            $('#submitBtn').prop('disabled', false).text('Confirm Invoice');
            const typeName = zeroRow.find('.product_type option:selected').text().trim();
            const productName = zeroRow.find('td:first').clone().children().remove().end().text().trim();
            Swal.fire({
                icon: 'error',
                title: 'Rate is 0',
                html: '<b>' + $('<div>').text(productName).html() + '</b> has rate 0 but Type is <b>' +
                      $('<div>').text(typeName).html() + '</b>.<br><br>' +
                      'If this item is free, change Type to <b>FOC / Sample</b>. Otherwise enter the rate.'
            });
            return false;
        }

        let hasError = false;

        $('.quantity').each(function(){

            let row = $(this).closest('tr');

            let valid = validateRowStock(row);

            if(!valid){
                hasError = true;
            }
        });

        if(hasError)
        {
            e.preventDefault();

            Swal.fire({
                icon: 'error',
                title: 'Insufficient Stock',
                text: 'Some products exceed available stock.'
            });

            return false;
        }
    });

});

</script>

@if (session('cogs_approval_available'))
<script>
$(document).ready(function () {
    // ✅ Approval-required prompt - covers TWO possible triggers now:
    // COGS exceeding revenue, and discount exceeding the VAT amount (see
    // isCogsExceedsRevenueError() and the discountExceedsVat check in
    // sale_to_confirm_store() server-side). Both reuse this same session
    // flag and this same prompt rather than duplicating it, since the
    // specific reason is already carried in session('error') and shown
    // in the body below - only the title needs to stay generic.
    //
    // Approver selection is REQUIRED - approver_id is stored on the
    // invoice, and only that specific person can later approve or reject
    // it (see approveInvoice()/rejectInvoice() - restricted to
    // is_management=1 users in user_rol).
    var approvers = @json(session('approvers'));
    var errorMsg = @json(session('error'));

    var optionsHtml = '<option value="">Select approver...</option>';
    (approvers || []).forEach(function (a) {
        optionsHtml += '<option value="' + a.id + '">' + $('<div>').text(a.name).html() + '</option>';
    });

    var escapedMsg = $('<div>').text(errorMsg || '').html().replace(/\n/g, '<br>');

    if (!approvers || !approvers.length) {
        Swal.fire({
            icon: 'error',
            title: 'This invoice requires approval',
            html:
                '<div style="text-align:left; font-size:0.9em; white-space:pre-line;">' + escapedMsg + '</div>' +
                '<p>No one currently has the Management role at this store, so this invoice cannot be sent ' +
                'for approval. Contact your admin, or correct the invoice before proceeding.</p>'
        });
        return;
    }

    Swal.fire({
        icon: 'warning',
        title: 'This invoice requires approval',
        html:
            '<div style="text-align:left; font-size:0.9em; margin-bottom:12px; white-space:pre-line;">' + escapedMsg + '</div>' +
            '<p style="margin-bottom:6px;">Do you want to send this invoice for approval instead of fixing it now?</p>' +
            '<select id="swal-approver-select" class="form-control">' + optionsHtml + '</select>',
        showCancelButton: true,
        confirmButtonText: 'Send for Approval',
        cancelButtonText: "No, I'll fix it",
        focusConfirm: false,
        preConfirm: function () {
            var approverId = document.getElementById('swal-approver-select').value;
            if (!approverId) {
                Swal.showValidationMessage('Please select an approver');
                return false;
            }
            return approverId;
        }
    }).then(function (result) {
        if (result.isConfirmed) {
            document.getElementById('send_for_approval').value = '1';
            document.getElementById('approver_id').value = result.value;
            document.getElementById('invoiceConfirmation').submit();
        }
    });
});
</script>
@endif


<script>
/* (2026-11-18) the invoice currency on the price columns and totals, so the rate is entered in the right currency;
   for a foreign currency the grand total in AED at the rate is shown under it */
(function () {
  var cur = { code: '', isDefault: true, rate: 1 }, base = @json(\App\Models\Currancy::Store()->where('is_default', 1)->value('code') ?? 'AED');
  function paint() {
    document.querySelectorAll('.cur-tag').forEach(function (t) {
      t.textContent = cur.code ? ' (' + cur.code + ')' : '';
      t.style.cssText = cur.isDefault ? '' : 'color:#4338ca;font-weight:800';
    });
    var b = document.getElementById('cur-base-total'), g = document.getElementById('grand_total');
    if (!b) return;
    if (cur.isDefault || !g) { b.style.display = 'none'; return; }
    var v = (parseFloat(g.value) || 0) * (cur.rate || 0);
    b.textContent = '≈ ' + v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + base + ' @ ' + cur.rate;
    b.style.display = '';
  }
  document.addEventListener('mz-currency', function (e) { cur = e.detail; paint(); });
  var sel = document.getElementById('cp_currency'), rate = document.getElementById('cp_rate');
  if (sel && sel.options[sel.selectedIndex]) {
    var o = sel.options[sel.selectedIndex];
    cur = { code: o.getAttribute('data-code'), isDefault: o.getAttribute('data-default') === '1', rate: parseFloat(rate && rate.value) || 0 };
  }
  document.addEventListener('input', function (e) { if (e.target && /grand_total|qty|rate|discount|round_off/.test(e.target.name || e.target.id || '')) paint(); });
  setInterval(paint, 1500);   // totals are recalculated by other scripts; keep the AED line in step
  paint();
})();
</script>
@include('partials.std-locations')   {{-- (2026-11-21) export ports: standard codes as you type, following Mode of transport --}}
@endsection
