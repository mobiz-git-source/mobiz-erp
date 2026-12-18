@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Sales order builder: a new order, a copy of one, or a change to one. It posts the same fields to the same
     saves as before (new: sales-order.store, change: sales-order.update). Products, units, list prices and stock come with
     the page; the customer's own last rate comes from get-unit-price as before. The customer panel shows terms, balance,
     overdue and last orders (with "copy lines"). The order import panel works on the same table. --}}
@include('partials.mz-style')
@php
  $isEdit = (bool) $o;
  $unitName = $isEdit ? 'unit_id[]' : 'unit[]';
  $vatOptions = $vatOptions ?? [];
  $hasZero = count(array_filter($vatOptions, fn ($t) => (float) $t['rate'] == 0.0)) > 0;
  $hasDefault = count(array_filter($vatOptions, fn ($t) => !empty($t['default']))) > 0;
  $g = fn ($k) => $o->{$k} ?? null;
  $sched = $isEdit ? ($g('scheduled_date') ?: $g('schedule_date')) : null;
  $vatOn = $isEdit ? (int) $g('if_vat') === 1 : null;
  $source = $source ?? null;
  $title = $isEdit ? 'Change order ' . $o->invoice_no : ($copy ? 'New order (copy of ' . $copy->invoice_no . ')' : ($source ? 'New order from ' . strtolower($source->label) . ' ' . $source->no : 'New sales order'));
  $editUser = $isEdit ? optional($users->firstWhere('id', $o->user_id))->name : null;
  $editCust = $isEdit ? optional($customers->firstWhere('id', $o->customer_id)) : null;
  $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
@endphp
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
  .sb-wrap { display:grid; grid-template-columns:minmax(0, 1fr) 310px; gap:12px; align-items:start; }
  @media (max-width: 1150px) { .sb-wrap { grid-template-columns:minmax(0, 1fr); } }
  .sb-card { background:#fff; border:1px solid var(--line); border-radius:14px; margin-bottom:12px; }
  .sb-card > h3 { margin:0; padding:11px 14px; border-bottom:1px solid var(--line); font-size:.86rem; font-weight:700; color:#0f172a; display:flex; align-items:center; justify-content:space-between; gap:8px; }
  .sb-card > h3 small { font-weight:500; color:var(--muted); font-size:.74rem; }
  .sb-grid { display:grid; grid-template-columns:2fr 1.4fr 1fr 1fr 1fr; gap:10px 12px; padding:12px 14px; }
  .sb-grid .sb-wide { grid-column:1 / -1; }
  .sb-grid .sb-half { grid-column:span 3; }
  .sb-grid .sb-rest { grid-column:span 2; }
  @media (max-width: 900px) { .sb-grid { grid-template-columns:1fr 1fr; } .sb-grid .sb-half, .sb-grid .sb-rest { grid-column:1 / -1; } .sb-grid .sb-cust { grid-column:1 / -1; } }
  .sb-f label { display:flex; justify-content:space-between; align-items:center; font-size:.7rem; font-weight:700; color:var(--muted); margin:0 0 4px; letter-spacing:.02em; }
  .sb-f label a { font-weight:600; color:var(--accent); cursor:pointer; text-transform:none; }
  .sb-f .req { color:#dc2626; }
  .sb-page .form-control { height:34px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; font-size:.82rem !important; padding:0 10px !important; box-shadow:none !important; color:#0f172a !important; background-color:#fff; }
  .sb-page .form-control:focus { border-color:var(--accent) !important; box-shadow:0 0 0 3px #e0e7ff !important; }
  .sb-page .form-control[readonly] { background:#f8fafc !important; }
  .sb-fixed { height:34px; display:flex; align-items:center; padding:0 10px; border-radius:9px; background:#f8fafc; border:1px solid #eef0f5; font-size:.84rem; font-weight:600; color:#0f172a; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
  .sb-page .select2-container { width:100% !important; }
  .sb-page .select2-container .select2-selection--single { height:34px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex; align-items:center; }
  .sb-page .select2-container .select2-selection__rendered { line-height:1.3 !important; padding-left:10px !important; font-size:.82rem; color:#0f172a !important; }
  .sb-page .select2-container .select2-selection__arrow { height:32px !important; }
  .select2-dropdown { border-color:#e3e7ef !important; border-radius:10px !important; box-shadow:0 14px 34px rgba(15,23,42,.16); overflow:hidden; }
  .select2-results__option { font-size:.8rem; padding:6px 10px; }
  .select2-container--default .select2-results__option--highlighted[aria-selected], .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background:var(--accent, #4f46e5) !important; }
  .sb-opt small { display:block; font-size:.7rem; opacity:.75; }
  /* items */
  .sb-tools { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
  .sb-sort { display:inline-flex; background:#f4f5fa; border-radius:9px; padding:2px; gap:2px; }
  .sb-sort button { border:0; background:none; height:28px; padding:0 10px; border-radius:7px; font-size:.76rem; font-weight:700; color:#475569; }
  .sb-sort button.on { background:#4f46e5; color:#fff; }
  #editable-table tbody tr.sb-moved > td { animation:sbMoved 1.2s ease-out; } @keyframes sbMoved { 0% { background:#eef2ff; } 100% { background:transparent; } }
  .sb-code { width:210px; height:32px; border:1px dashed #c7cbf6; border-radius:9px; padding:0 10px; font-size:.78rem; background:#fafaff; }
  .sb-code:focus { outline:0; border-style:solid; border-color:var(--accent); box-shadow:0 0 0 3px #e0e7ff; }
  #editable-table { width:100%; min-width:900px; border-collapse:separate; border-spacing:0; }
  #editable-table th { position:sticky; top:0; z-index:2; background:#f8fafc; color:var(--muted); font-size:.66rem; letter-spacing:.06em; text-transform:uppercase; font-weight:700; padding:7px 5px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  #editable-table th.n { text-align:right; }
  #editable-table td { padding:4px 4px; border-bottom:1px solid #f1f2f6; vertical-align:middle; }
  #editable-table td.no { width:32px; text-align:center; color:#94a3b8; font-weight:700; font-size:.76rem; }
  #editable-table .form-control { height:32px !important; font-size:.8rem !important; }
  #editable-table .quantity, #editable-table .mrp, #editable-table .amount { text-align:right; font-variant-numeric:tabular-nums; }
  #editable-table .amount { font-weight:700; }
  #editable-table .stock { display:block; text-align:right; font-size:.76rem; color:var(--muted); font-variant-numeric:tabular-nums; }
  #editable-table .stock.low, #editable-table .stock.oi-stock-low { color:#b45309; font-weight:700; }
  #editable-table .sb-del { width:30px; height:30px; border:0; background:transparent; border-radius:8px; color:#94a3b8; cursor:pointer; }
  #editable-table .sb-del:hover { background:#fee2e2; color:#b91c1c; }
  #editable-table tr.sb-done td { background:#f8fafc; }
  #editable-table tr.sb-done .sb-lock { font-size:.68rem; color:#3730a3; font-weight:700; }
  #editable-table .oi-unit-check, #editable-table .oi-price-diff { border-color:#f59e0b !important; background:#fffbeb !important; }
  .sb-empty { padding:22px; text-align:center; color:var(--muted); font-size:.82rem; }
  /* totals */
  .sb-foot { position:sticky; bottom:10px; z-index:20; background:#fff; border:1px solid var(--line); border-radius:14px; box-shadow:0 -4px 22px rgba(15,23,42,.08); padding:10px 14px 12px; }
  .sb-sum { display:grid; grid-template-columns:1.1fr 1fr 1.35fr 1fr 1fr 1fr 1.4fr auto; gap:10px; align-items:end; }
  @media (max-width: 1100px) { .sb-sum { grid-template-columns:repeat(3, minmax(0, 1fr)); } .sb-sum .sb-gt, .sb-sum .sb-save { grid-column:span 3; } }
  .sb-sum .form-control { text-align:right; font-variant-numeric:tabular-nums; }
  .sb-sum select.form-control { text-align:left; }
  .sb-disc { display:flex; }
  .sb-disc select.form-control { flex:0 0 64px; border-radius:9px 0 0 9px !important; border-right:0 !important; background:#f8fafc !important; }
  .sb-disc input.form-control { border-radius:0 9px 9px 0 !important; }
  .sb-gt .sb-gtb { height:34px; border-radius:9px; background:#eef2ff; border:1px solid #e0e7ff; display:flex; align-items:center; padding:0 12px; }
  .sb-gt input { border:0 !important; background:transparent !important; text-align:right; width:100%; font-size:1.05rem !important; font-weight:800; color:#3730a3 !important; padding:0 !important; height:auto !important; box-shadow:none !important; }
  .sb-save { display:flex; gap:6px; }
  .sb-save .mz-btn { height:34px; }
  .sb-warn { margin-top:8px; font-size:.76rem; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:9px; padding:6px 10px; display:none; }
  /* customer panel */
  .sb-cp { padding:12px 14px; font-size:.8rem; }
  .sb-cp .sb-cn { font-size:.95rem; font-weight:700; color:#0f172a; }
  .sb-cp .sb-cm { color:var(--muted); font-size:.74rem; margin-bottom:10px; }
  .sb-cp dl { display:grid; grid-template-columns:auto 1fr; gap:5px 10px; margin:0 0 10px; }
  .sb-cp dt { color:var(--muted); font-weight:500; } .sb-cp dd { margin:0; text-align:right; font-weight:700; font-variant-numeric:tabular-nums; }
  .sb-cp .sb-red { color:#b91c1c; } .sb-cp .sb-amb { color:#b45309; }
  .sb-meter { height:7px; background:#eef0f6; border-radius:4px; overflow:hidden; margin:2px 0 4px; }
  .sb-meter span { display:block; height:100%; background:var(--accent); }
  .sb-meter span.over { background:#dc2626; }
  .sb-cp h4 { margin:12px 0 6px; font-size:.68rem; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
  .sb-last { list-style:none; margin:0; padding:0; }
  .sb-last li { display:flex; justify-content:space-between; align-items:center; gap:6px; padding:6px 0; border-bottom:1px solid #f1f2f6; }
  .sb-last li:last-child { border-bottom:0; }
  .sb-last a { font-weight:700; color:#3730a3 !important; } .sb-last small { display:block; color:var(--muted); font-size:.7rem; }
  .sb-last button { border:1px solid #e3e7ef; background:#fff; border-radius:7px; height:26px; padding:0 8px; font-size:.7rem; font-weight:700; color:#334155; cursor:pointer; white-space:nowrap; }
  .sb-last button:hover { border-color:#c7cbf6; color:var(--accent); }
  .sb-hint { color:var(--muted); font-size:.78rem; padding:14px; }
  .sb-keys { color:var(--muted); font-size:.72rem; padding:0 14px 12px; line-height:1.6; }
  .sb-keys kbd { background:#f1f5f9; border:1px solid #e2e8f0; border-radius:4px; padding:0 4px; font-size:.68rem; color:#334155; }
</style>

<div class="main-panel mz-panel sb-page">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $title }}</h1>
          <p>{{ $isEdit ? 'Changes keep the order number. Lines already on a pick list move with the order.' : 'Pick the customer, add the items, save. The order number is given on saving.' }}</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ $isEdit ? route('sales-orders.show', $o->id) : route('sales-orders') }}"><i class="mdi mdi-arrow-left"></i> {{ $isEdit ? 'Back to the order' : 'All orders' }}</a>
          @unless($isEdit)<button type="button" class="mz-hb" id="oi-open"><i class="mdi mdi-auto-fix"></i> Import order</button>@endunless
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      @unless($isEdit)@include('van-salesorder.partials.order-import-panel')@endunless

      <form action="{{ $isEdit ? route('sales-order.update') : route('sales-order.store') }}" method="post" id="salesorderConfirmation" autocomplete="off">
        @csrf
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="store_id" value="{{ Auth::user()->store_id }}">
        <input type="hidden" id="validate_qty_in_so" value="{{ $storeSettings->validate_qty_in_so ?? '' }}">
        <input type="hidden" name="after" id="sbAfter" value="">
        @if($isEdit)
          <input type="hidden" name="salesOrderid" value="{{ $o->id }}">
        @endif
        @if($source)
          <input type="hidden" name="source_type" value="{{ $source->type }}"><input type="hidden" name="source_id" value="{{ $source->id }}">
        @endif

        <div class="sb-wrap">
          <div>
            <div class="sb-card">
              <h3>Order <small>{{ $isEdit ? $o->invoice_no . ' · ' . \Carbon\Carbon::parse($o->in_date)->format('d-M-Y') : 'today, ' . now()->format('d-M-Y') }}</small></h3>
              <div class="sb-grid">
                <div class="sb-f sb-cust">
                  <label for="customer_id">Customer <span class="req">*</span></label>
                  @if($isEdit)
                    <input type="hidden" name="customer_id" id="customer_id" value="{{ $o->customer_id }}">
                    <div class="sb-fixed" title="The customer of an order does not change">{{ $editCust->name ?? '—' }}</div>
                  @else
                    <select class="form-control" name="customer_id" id="customer_id" required>
                      <option value="">Select customer</option>
                      @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ (int) old('customer_id', $prefillCustomer) === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}{{ $c->code ? ' · ' . $c->code : '' }}</option>
                      @endforeach
                    </select>
                  @endif
                </div>
                <div class="sb-f">
                  <label for="user_id">Sales executive <span class="req">*</span></label>
                  @if($isEdit)
                    <div class="sb-fixed">{{ $editUser ?: '—' }}</div>
                  @else
                    <select class="form-control" name="user_id" id="user_id" required>
                      <option value="">Select</option>
                      @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ (int) old('user_id', $copy->user_id ?? Auth::id()) === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                      @endforeach
                    </select>
                  @endif
                </div>
                <div class="sb-f">
                  <label for="customer_order_no">Customer PO no</label>
                  <input type="text" class="form-control" name="customer_order_no" id="customer_order_no" maxlength="50" placeholder="PO / LPO no"
                         value="{{ old('customer_order_no', $isEdit ? $g('customer_order_no') : '') }}">
                </div>
                <div class="sb-f">
                  <label for="customer_order_date">PO date</label>
                  <input type="date" class="form-control" name="customer_order_date" id="customer_order_date"
                         value="{{ old('customer_order_date', $isEdit && $g('customer_order_date') ? substr($g('customer_order_date'), 0, 10) : '') }}">
                </div>
                <div class="sb-f">
                  <label for="scheduled_date">Delivery date</label>
                  <input type="date" class="form-control" name="scheduled_date" id="scheduled_date" min="{{ $isEdit ? '' : now()->toDateString() }}"
                         value="{{ old('scheduled_date', $sched ? substr($sched, 0, 10) : '') }}">
                </div>
                <div class="sb-f sb-half">
                  <label for="delivery_location">Delivery location <a id="sbUseAddr" style="display:none">use the customer's address</a></label>
                  <input type="text" class="form-control" name="delivery_location" id="delivery_location" maxlength="200" placeholder="Address, branch, contact"
                         value="{{ old('delivery_location', $isEdit ? $g('delivery_location') : ($copy->delivery_location ?? '')) }}">
                </div>
                <div class="sb-f sb-rest">
                  <label for="narration">Notes</label>
                  <input type="text" class="form-control" name="narration" id="narration" maxlength="5000" placeholder="Notes for this order (optional)"
                         value="{{ old('narration', $isEdit ? $g('narration') : '') }}">
                </div>
                <div class="sb-f sb-wide">
                  @include('partials.currency-pick', ['curId' => $isEdit ? $g('currency_id') : ($copy->currency_id ?? ($source->currency_id ?? null)), 'curRate' => $isEdit ? $g('exchange_rate') : ($copy->exchange_rate ?? null)])
                </div>
              </div>
            </div>

            <div class="sb-card">
              <h3>
                <span>Items <small id="so-item-count">0 items</small></span>
                <span class="sb-tools">
                  <span class="sb-sort" role="group" aria-label="Order of the items">
                    <button type="button" data-sort="added" class="on" title="In the order the items were added (the order saved)">As added</button>
                    <button type="button" data-sort="az" title="Product names A to Z (view only: the order is saved as added)">A–Z</button>
                  </span>
                  <input type="text" class="sb-code" id="sbCode" placeholder="Scan / type a product code + Enter" title="Adds the product with that code (or barcode-like code) as a new line">
                  <button type="button" class="mz-btn" id="add-row"><i class="mdi mdi-plus"></i> Add item</button>
                </span>
              </h3>
              <div class="mz-scroll">
                <table id="editable-table">
                  <thead>
                    <tr>
                      <th>#</th><th style="width:30%">Product</th><th style="width:10%">Unit</th><th class="n" style="width:6%">Stock</th>
                      <th class="n" style="width:8%">Qty</th><th style="width:9%">Type</th><th class="n" style="width:9%">Rate</th><th class="n" style="width:10%">Total</th>
                      <th style="width:16%">Description</th><th></th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>

            <div class="sb-foot">
              <div class="sb-sum">
                <div class="sb-f">
                  <label for="vat_toggle">VAT</label>
                  <input type="hidden" name="if_vat" id="if_vat" value="{{ $isEdit ? (int) $vatOn : 0 }}">
                  <select class="form-control" id="vat_toggle">
                    @if(!$hasZero)<option value="" data-rate="0" {{ ($isEdit ? !$vatOn : !$hasDefault) ? 'selected' : '' }}>No VAT</option>@endif
                    @forelse($vatOptions as $t)
                      <option value="{{ $t['id'] }}" data-rate="{{ $t['rate'] }}" {{ ($isEdit ? ($vatOn ? ($t['rate'] > 0 && ($t['default'] || !$hasDefault)) : (float) $t['rate'] == 0.0) : $t['default']) ? 'selected' : '' }}>{{ $t['name'] }}</option>
                    @empty
                      <option value="vat5" data-rate="5" {{ $isEdit && $vatOn ? 'selected' : '' }}>VAT 5%</option>
                    @endforelse
                  </select>
                </div>
                <div class="sb-f"><label for="total">Total</label><input type="text" class="form-control" id="total" name="total" value="0.00" readonly></div>
                <div class="sb-f">
                  <label for="discount">Discount</label>
                  @if($isEdit)
                    <input type="hidden" id="discount_type" value="0">
                    <input type="text" class="form-control" id="discount" name="discount" value="{{ number_format((float) $o->discount, $dec, '.', '') }}" inputmode="decimal">
                  @else
                    <div class="sb-disc">
                      <select class="form-control" name="discount_type" id="discount_type" aria-label="Discount type"><option value="1">%</option><option value="0" selected>Amt</option></select>
                      <input type="text" class="form-control" id="discount" name="discount" value="0" inputmode="decimal">
                    </div>
                  @endif
                </div>
                <div class="sb-f"><label for="sub_total">Sub total</label><input type="text" class="form-control" id="sub_total" name="sub_total" value="0.00" readonly></div>
                <div class="sb-f"><label for="total_tax">VAT</label><input type="text" class="form-control" id="total_tax" name="total_tax" value="0.00" readonly></div>
                <div class="sb-f"><label for="round_off">Round off</label><input type="text" class="form-control" id="round_off" name="round_off" value="{{ $isEdit ? number_format((float) $o->round_off, $dec, '.', '') : '0' }}" inputmode="decimal"></div>
                <div class="sb-f sb-gt"><label for="grand_total">Grand total</label><div class="sb-gtb"><input type="text" id="grand_total" name="grand_total" value="0.00" readonly></div></div>
                <div class="sb-save">
                  <button type="submit" class="mz-btn pri" id="submitBtn"><i class="mdi mdi-content-save-outline"></i> {{ $isEdit ? 'Save changes' : 'Save order' }}</button>
                  @unless($isEdit)<button type="submit" class="mz-btn" id="submitNew" title="Save and start the next order">Save &amp; new</button>@endunless
                </div>
              </div>
              <div class="sb-warn" id="sbWarn"></div>
            </div>
          </div>

          <aside>
            <div class="sb-card">
              <h3>Customer</h3>
              <div id="sbCust"><div class="sb-hint">Pick the customer to see their terms, balance and last orders.</div></div>
            </div>
            <div class="sb-card">
              <h3>Shortcuts</h3>
              <div class="sb-keys" style="padding-top:10px">
                <kbd>Enter</kbd> in Qty goes to Rate, in Rate adds the next line<br>
                <kbd>Ctrl</kbd>+<kbd>S</kbd> saves the order<br>
                Type a product code in the box above the items and press <kbd>Enter</kbd> to add it
              </div>
            </div>
          </aside>
        </div>
      </form>
    </div>
  </div>
</div>
@include('partials.discount-hint')
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
(function ($) {
  var CATALOG = @json($catalog);
  var BYID = {}; CATALOG.forEach(function (p) { BYID[p.id] = p; });
  var BYCODE = {}; CATALOG.forEach(function (p) { if (p.c) BYCODE[String(p.c).toLowerCase()] = p; });
  var TYPES = @json($productType->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values());
  var START = @json($lines);
  var IS_EDIT = {{ $isEdit ? 'true' : 'false' }};
  var UNIT_NAME = @json($unitName);
  var URL_PRICE = @json(route('get-unit-price'));
  var URL_CUST = @json(url('sales-orders/customer')) + '/';
  var URL_LINES = @json(url('sales-orders')) + '/';
  var URL_SO = @json(url('sales-orders')) + '/';
  var DEC = {{ (int) $dec }};
  var COPY_NO = @json($copy->invoice_no ?? ($source->no ?? null));
  var cust = null;
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var num = function (v) { var n = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isNaN(n) ? 0 : n; };
  var money = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var qty = function (v) { return String(Math.round(num(v) * 1000) / 1000); };

  // ---------- product search over the page's list (no thousands of <option>s per line)
  function productSelect($sel) {
    $sel.select2({
      placeholder: 'Search product or code', allowClear: true, width: '100%', minimumInputLength: 0,
      ajax: {
        delay: 120,
        transport: function (params, ok) {
          var t = String((params.data && params.data.term) || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
          var out = [];
          for (var i = 0; i < CATALOG.length && out.length < 60; i++) {
            var p = CATALOG[i], hay = (p.n + ' ' + (p.c || '')).toLowerCase();
            if (t.every(function (w) { return hay.indexOf(w) >= 0; })) out.push({ id: p.id, text: p.n, p: p });
          }
          ok({ results: out });
        },
        processResults: function (d) { return d; }
      },
      templateResult: function (r) {
        if (!r.p) return r.text;
        var u = r.p.u[0] || [];
        return $('<div class="sb-opt">' + esc(r.p.n) + '<small>' + esc([r.p.c, u[1] ? 'stock ' + qty(u[3]) + ' ' + u[1] : null, r.p.s ? 'service' : null].filter(Boolean).join(' · ')) + '</small></div>');
      }
    });
  }
  function setProduct($row, id) {
    var p = BYID[id], $s = $row.find('.item-select');
    if (!p) return false;
    if (!$s.find('option[value="' + id + '"]').length) $s.append(new Option(p.n, p.id, true, true));
    $s.val(String(id)).trigger('change.select2');
    return true;
  }
  function fillUnits($row, id, unitId) {
    var p = BYID[id], $u = $row.find('.unit-select').empty();
    if (!p) { $u.append('<option value="">Unit</option>'); return null; }
    // (2026-12-08) a product with more than one unit: the user picks the unit (was: the first unit, silently)
    if (p.u.length !== 1) $u.append('<option value="">Unit</option>');
    p.u.forEach(function (u) { $u.append(new Option(u[1], u[0])); });
    var chosen = unitId && p.u.some(function (u) { return +u[0] === +unitId; }) ? unitId : (p.u.length === 1 ? p.u[0][0] : '');
    $u.val(String(chosen));
    showStock($row);
    return chosen;
  }
  function showStock($row) {
    var p = BYID[$row.find('.item-select').val()], uid = +$row.find('.unit-select').val();
    var u = p ? p.u.find(function (x) { return +x[0] === uid; }) : null;
    var $st = $row.find('.stock'); $st.text(u ? qty(u[3]) : '0');
    checkStock($row);
  }
  function checkStock($row) {
    var p = BYID[$row.find('.item-select').val()];
    var low = p && !p.s && num($row.find('.quantity').val()) > num($row.find('.stock').text());
    $row.find('.stock').toggleClass('low', !!low).attr('title', low ? 'More than the stock shown' : '');
  }

  // ---------- rows
  function buildRow(l) {
    l = l || {};
    var done = IS_EDIT && (num(l.approved) > 0 || num(l.invoiced) > 0);
    var types = TYPES.map(function (t) { return '<option value="' + t.id + '"' + (+t.id === +(l.type || TYPES[0] && TYPES[0].id) ? ' selected' : '') + '>' + esc(t.name) + '</option>'; }).join('');
    return $('<tr' + (done ? ' class="sb-done"' : '') + '>'
      + '<td class="no"></td>'
      + '<td><select class="form-control item-select" name="item_id[]"><option value=""></option></select></td>'
      + '<td><select class="form-control unit-select" name="' + UNIT_NAME + '"><option value="">Unit</option></select></td>'
      + '<td><span class="stock">0</span></td>'
      + '<td><input type="text" class="form-control quantity" name="quantity[]" inputmode="decimal" value="' + (l.qty != null ? qty(l.qty) : '') + '">'
      +   '<input type="hidden" class="approved_quantity" name="approved_quantity[]" value="' + num(l.approved) + '">'
      +   '<input type="hidden" class="invoiced_quantity" name="invoiced_quantity[]" value="' + num(l.invoiced) + '"></td>'
      + '<td><select class="form-control product_type" name="product_type[]">' + types + '</select></td>'
      + '<td><input type="text" class="form-control mrp" name="mrp[]" inputmode="decimal" value="' + (l.rate != null ? l.rate : '') + '"></td>'
      + '<td><input type="hidden" class="taxable" name="taxable[]" value="0"><input type="text" class="form-control amount" name="amount[]" value="0" readonly tabindex="-1"></td>'
      + '<td><input type="text" class="form-control description" name="description[]" value="' + esc(l.desc || '') + '"></td>'
      + '<td>' + (done ? '<span class="sb-lock" title="Already picked or invoiced">picked</span>' : '<button type="button" class="sb-del delete-row" title="Remove line"><i class="mdi mdi-trash-can-outline"></i></button>') + '</td>'
      + '</tr>');
  }
  function addRow(l) {
    var $row = buildRow(l).attr('data-seq', ++SEQ);
    $('#editable-table tbody').append($row);
    productSelect($row.find('.item-select'));
    if (l && l.item) {
      setProduct($row, l.item);
      fillUnits($row, l.item, l.unit);
      calculateRowTotal($row);
    }
    updateRowNumbers();
    return $row;
  }
  // (2026-12-18) items as added or A–Z. A–Z only changes the view: before saving the lines go back to the order
  // they were added in, so the saved order (and the lines already picked / invoiced) stay as they are.
  var SEQ = 0, SORT = 'added';
  try { if (localStorage.getItem('so_line_sort') === 'az') SORT = 'az'; } catch (e) {}
  function lineName($r) { return $.trim($r.find('.item-select option:selected').text()).toLowerCase(); }
  function sortLines() {
    var $tb = $('#editable-table tbody'), rows = $tb.children('tr').get();
    rows.sort(function (a, b) {
      var $a = $(a), $b = $(b);
      if (SORT === 'az') {
        var na = $a.find('.item-select').val() ? lineName($a) : '', nb = $b.find('.item-select').val() ? lineName($b) : '';
        if (!na !== !nb) return na ? -1 : 1;          // empty lines stay at the bottom
        if (na !== nb) return na < nb ? -1 : 1;
      }
      return (+$a.attr('data-seq') || 0) - (+$b.attr('data-seq') || 0);
    });
    $.each(rows, function (i, r) { $tb.append(r); });
    $('.sb-sort button').each(function () { $(this).toggleClass('on', $(this).data('sort') === SORT); });
    updateRowNumbers();
  }
  $(document).on('click', '.sb-sort button', function () {
    SORT = $(this).data('sort');
    try { localStorage.setItem('so_line_sort', SORT); } catch (e) {}
    sortLines();
  });
  // A–Z: a line whose product is chosen moves to its place (and lights up)
  $(document).on('change', '#editable-table .item-select', function () {
    if (SORT !== 'az') return;
    var $r = $(this).closest('tr');
    setTimeout(function () { sortLines(); $r.removeClass('sb-moved'); void $r[0].offsetWidth; $r.addClass('sb-moved'); }, 0);
  });
  function updateRowNumbers() {
    $('#editable-table tbody tr').each(function (i) { $(this).find('td.no').text(i + 1); });
    var n = $('#editable-table tbody .item-select').filter(function () { return $(this).val(); }).length;
    $('#so-item-count').text(n + (n === 1 ? ' item' : ' items'));
  }
  function calculateRowTotal($row) {
    var free = +$row.find('.product_type').val() === 2;
    if (free) $row.find('.mrp').val(0);
    var a = num($row.find('.quantity').val()) * num($row.find('.mrp').val());
    $row.find('.taxable').val(a.toFixed(2));
    $row.find('.amount').val(a.toFixed(2));
    checkStock($row);
  }
  // same sums as before: VAT on (total - discount), at the rate of the VAT chosen
  function calculateTotal() {
    var t = 0; $('#editable-table .taxable').each(function () { t += num($(this).val()); });
    $('#total').val(t.toFixed(2));
    var d = num($('#discount').val()), dAmt = +$('#discount_type').val() === 1 ? t * d / 100 : d;
    var sub = t - dAmt; $('#sub_total').val(sub.toFixed(2));
    var rate = num($('#vat_toggle option:selected').data('rate'));
    $('#if_vat').val(rate > 0 ? 1 : 0);
    var tax = sub * rate / 100; $('#total_tax').val(tax.toFixed(2));
    var gt = sub + tax + num($('#round_off').val()); $('#grand_total').val(gt.toFixed(2));
    updateRowNumbers(); creditWarn();
  }
  function priceFor($row, done) {
    var item = $row.find('.item-select').val(), unit = $row.find('.unit-select').val();
    if (!item || !unit) { $row.find('.mrp').val(''); calculateRowTotal($row); calculateTotal(); return $.when(); }
    return $.get(URL_PRICE, { unit_id: unit, item_id: item, customer_id: $('#customer_id').val() }).then(function (r) {
      if (+$row.find('.product_type').val() !== 2) $row.find('.mrp').val(r && r.price != null ? r.price : 0);
      calculateRowTotal($row); calculateTotal();
    });
  }

  // ---------- customer panel
  function loadCustomer() {
    var id = $('#customer_id').val();
    if (!id) { cust = null; $('#sbCust').html('<div class="sb-hint">Pick the customer to see their terms, balance and last orders.</div>'); $('#sbUseAddr').hide(); creditWarn(); return; }
    $('#sbCust').html('<div class="sb-hint">Loading…</div>');
    $.getJSON(URL_CUST + id).then(function (c) {
      cust = c;
      var used = c.balance + c.open_orders, lim = c.credit_limit;
      var pct = lim > 0 ? Math.min(100, Math.round(used / lim * 100)) : 0;
      var h = '<div class="sb-cp"><div class="sb-cn">' + esc(c.name) + '</div><div class="sb-cm">' + esc([c.code, c.trn ? 'TRN ' + c.trn : null, c.phone].filter(Boolean).join(' · ')) + '</div>'
        + '<dl><dt>Terms</dt><dd>' + (c.credit_days ? c.credit_days + ' days credit' : 'Cash') + '</dd>'
        + '<dt>Balance due</dt><dd>' + money(c.balance) + '</dd>'
        + '<dt>Overdue</dt><dd class="' + (c.overdue > 0 ? 'sb-red' : '') + '">' + money(c.overdue) + '</dd>'
        + '<dt>Open orders</dt><dd>' + money(c.open_orders) + '</dd>'
        + (lim > 0 ? '<dt>Credit limit</dt><dd>' + money(lim) + '</dd>' : '') + '</dl>'
        + (lim > 0 ? '<div class="sb-meter"><span class="' + (used > lim ? 'over' : '') + '" style="width:' + pct + '%"></span></div><div style="font-size:.72rem;color:var(--muted)">' + pct + '% of the limit used (balance + open orders)</div>' : '');
      if (c.last && c.last.length) {
        h += '<h4>Last orders</h4><ul class="sb-last">' + c.last.map(function (o) {
          return '<li><div><a href="' + URL_SO + o.id + '" target="_blank">' + esc(o.no) + '</a><small>' + esc(o.date) + ' · ' + money(o.v) + '</small></div>'
            + '<button type="button" data-copy="' + o.id + '" title="Add this order\'s lines here">Copy lines</button></li>';
        }).join('') + '</ul>';
      }
      $('#sbCust').html(h + '</div>');
      $('#sbUseAddr').toggle(!!c.address).attr('title', c.address || '');
      if (!IS_EDIT && c.address && !$('#delivery_location').val()) $('#delivery_location').val(c.address.substr(0, 200));
      creditWarn();
    }, function () { $('#sbCust').html('<div class="sb-hint">Could not load the customer.</div>'); });
  }
  function creditWarn() {
    var w = [];
    if (cust && cust.credit_limit > 0) {
      var after = cust.balance + cust.open_orders + num($('#grand_total').val());
      if (after > cust.credit_limit) w.push('Over the credit limit by ' + money(after - cust.credit_limit) + ' with this order (balance + open orders + this order).');
    }
    if (cust && cust.overdue > 0) w.push(esc(cust.name) + ' has ' + money(cust.overdue) + ' overdue.');
    var low = $('#editable-table .stock.low').length;
    if (low) w.push(low + ' line(s) ask for more than the stock shown.');
    $('#sbWarn').html(w.join(' ')).toggle(w.length > 0);
  }

  // ---------- events
  $(document).on('change', '#editable-table .item-select', function () {
    var $row = $(this).closest('tr'), id = $(this).val();
    if (!id) { $row.find('.unit-select').html('<option value="">Unit</option>'); $row.find('.mrp').val(''); calculateRowTotal($row); calculateTotal(); return; }
    nextAfterProduct($row, fillUnits($row, id, null), false);
  });
  // one unit: price and on to the quantity; more than one: the unit list is next
  function nextAfterProduct($row, unit, scanned) {
    if (unit) { priceFor($row).then(function () { var $q = $row.find('.quantity').trigger('focus'); if (scanned) $q.select(); }); return; }
    $row.find('.mrp').val(''); calculateRowTotal($row); calculateTotal();
    var u = $row.find('.unit-select').trigger('focus')[0];
    try { if (u && u.showPicker) u.showPicker(); } catch (e) { /* not allowed without a click in some browsers: focus is enough */ }
  }
  $(document).on('change', '#editable-table .unit-select', function () {
    var $row = $(this).closest('tr'); showStock($row);
    priceFor($row).then(function () { if ($row.find('.unit-select').val()) $row.find('.quantity').trigger('focus').select(); });
  });
  $(document).on('keydown', '#editable-table .unit-select', function (e) {
    if (e.key === 'Enter' && this.value) { e.preventDefault(); $(this).closest('tr').find('.quantity').trigger('focus').select(); }
  });
  $(document).on('input change', '#editable-table .quantity, #editable-table .mrp', function () {
    var $row = $(this).closest('tr');
    if ($(this).hasClass('quantity') && $('#validate_qty_in_so').val() === 'validate_qty_in_so') {
      var stock = num($row.find('.stock').text());
      if (num(this.value) > stock) { alert('Quantity is more than the stock (' + stock + ').'); this.value = stock; }
    }
    calculateRowTotal($row); calculateTotal();
  });
  $(document).on('change', '#editable-table .product_type', function () { var $row = $(this).closest('tr'); calculateRowTotal($row); calculateTotal(); });
  $(document).on('click', '#editable-table .delete-row', function () { $(this).closest('tr').remove(); if (!$('#editable-table tbody tr').length) addRow(); calculateTotal(); });
  $(document).on('change input', '#vat_toggle, #discount_type, #discount, #round_off', calculateTotal);
  $(document).on('keydown', '#editable-table .quantity', function (e) { if (e.key === 'Enter') { e.preventDefault(); $(this).closest('tr').find('.mrp').trigger('focus').select(); } });
  $(document).on('keydown', '#editable-table .mrp', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var $next = $(this).closest('tr').next('tr');
    if ($next.length) { $next.find('.item-select').select2('open'); return; }
    addRow().find('.item-select').select2('open');
  });
  $('#add-row').on('click', function () { addRow().find('.item-select').select2('open'); });
  $('#sbCode').on('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    var code = this.value.trim().toLowerCase(), p = BYCODE[code];
    if (!p) { var hit = CATALOG.filter(function (x) { return (x.c || '').toLowerCase().indexOf(code) === 0; }); if (hit.length === 1) p = hit[0]; }
    if (!p) { this.style.borderColor = '#dc2626'; this.title = 'No product with code "' + this.value + '"'; return; }
    this.style.borderColor = ''; this.value = '';
    var $empty = $('#editable-table tbody tr').filter(function () { return !$(this).find('.item-select').val(); }).first();
    var $row = $empty.length ? $empty : addRow();
    setProduct($row, p.id); $row.find('.quantity').val(1);
    nextAfterProduct($row, fillUnits($row, p.id, null), true);
  });
  $('#sbUseAddr').on('click', function () { if (cust && cust.address) $('#delivery_location').val(cust.address.substr(0, 200)); });
  $(document).on('click', '#sbCust [data-copy]', function () {
    var b = this; b.disabled = true; b.textContent = 'Adding…';
    $.getJSON(URL_LINES + $(b).data('copy') + '/lines').then(function (r) {
      $('#editable-table tbody tr').filter(function () { return !$(this).find('.item-select').val(); }).remove();
      (r.lines || []).forEach(function (l) { if (BYID[l.item]) { var $row = addRow(l); $row.find('.mrp').attr('title', 'Rate from ' + r.no); } });
      if (!$('#editable-table tbody tr').length) addRow();
      calculateTotal(); b.textContent = 'Added';
    }, function () { b.disabled = false; b.textContent = 'Copy lines'; });
  });
  $(document).on('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); $('#submitBtn').trigger('click'); } });
  $('#salesorderConfirmation').on('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA' && !$(e.target).is('.quantity, .mrp, #sbCode')) e.preventDefault(); });
  $('#submitNew').on('click', function () { $('#sbAfter').val('new'); });
  $('#submitBtn').on('click', function () { $('#sbAfter').val(''); });

  // ---------- save: drop empty lines (they would fail the save), then lock the buttons
  $('#salesorderConfirmation').on('submit', function (e) {
    if (!$('#customer_id').val()) { e.preventDefault(); alert('Please pick the customer.'); return; }
    var kept = 0;
    $('#editable-table tbody tr').each(function () {
      var $r = $(this), ok = $r.find('.item-select').val() && num($r.find('.quantity').val()) > 0 && $r.find('.unit-select').val();
      if (!ok && !$r.hasClass('sb-done')) $r.remove(); else kept++;
    });
    if (!kept) { e.preventDefault(); addRow(); alert('Please add at least one product with a quantity.'); return; }
    // saved in the order the lines were added, whatever the view
    if (SORT !== 'added') { var keep = SORT; SORT = 'added'; sortLines(); SORT = keep; }
    calculateTotal();
    if (window.OrderImport) window.OrderImport.learn();
    $('#submitBtn, #submitNew').prop('disabled', true);
    $('#submitBtn').html('<i class="mdi mdi-loading mdi-spin"></i> Saving…');
  });

  // ---------- start
  $(function () {
    if (!IS_EDIT) {
      $('#customer_id').select2({ placeholder: 'Select customer', allowClear: true, width: '100%' }).on('change', loadCustomer);
      $('#user_id').select2({ width: '100%' });
    }
    if (START.length) START.forEach(function (l) { if (BYID[l.item]) addRow(l); });
    if (!$('#editable-table tbody tr').length) addRow();
    if (SORT === 'az') sortLines(); else $('.sb-sort button').each(function () { $(this).toggleClass('on', $(this).data('sort') === SORT); });
    if (COPY_NO) $('#editable-table .mrp').attr('title', 'Rate from ' + COPY_NO);
    calculateTotal();
    loadCustomer();
  });

  // helpers used by the order import panel
  window.SO = { addRow: function () { return addRow(); }, updateRowNumbers: updateRowNumbers, calculateRowTotal: calculateRowTotal,
    calculateTotal: calculateTotal, setProduct: setProduct, customerChanged: loadCustomer };
})(jQuery);
</script>
@unless($isEdit)
  @php $products = collect($catalog)->map(fn ($p) => (object) ['id' => $p['id'], 'name' => $p['n']]); @endphp
  @include('van-salesorder.partials.order-import-js')
@endunless
@endsection
