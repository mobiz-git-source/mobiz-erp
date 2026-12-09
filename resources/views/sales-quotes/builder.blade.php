@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Quotation / proforma builder: new, copy, change, or a proforma from a quotation or (2026-12-09) a sales order. Posts the same fields
     (stocks[i][...]) to the same saves as the old pages. Line VAT is the product's own rate when VAT is on
     (the old pages put 5% on every line). --}}
@include('partials.mz-style')
@php
  $isEdit = (bool) $d;
  $isQ = $kind === 'quotation';
  $vatOptions = $vatOptions ?? [];
  $vatOn = $isEdit ? (int) ($d->if_vat ?? 0) === 1 : ($src ? (int) ($src->if_vat ?? 1) === 1 : collect($vatOptions)->contains(fn ($t) => $t['default'] && $t['rate'] > 0) || !count($vatOptions));
  $title = $isEdit ? 'Change ' . strtolower($k['label']) . ' ' . $d->invoice_no
         : ($fromQuote ? 'New proforma from quotation ' . $fromQuote->invoice_no
         : (($fromOrder ?? null) ? 'New ' . strtolower($k['label']) . ' from sales order ' . $fromOrder->invoice_no : ($src ? 'New ' . strtolower($k['label']) . ' (copy of ' . $src->invoice_no . ')' : 'New ' . strtolower($k['label']))));
  $action = $isEdit ? ($isQ ? route('sales-quotation.update', $d->id) : route('proforma-invoice.update', $d->id)) : url($k['store']);
  $curSel = $isEdit ? ($d->currency_id ?? null) : ($src->currency_id ?? null);
@endphp
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<style>
  .qb-wrap { display:grid; grid-template-columns:minmax(0, 1fr) 300px; gap:12px; align-items:start; }
  @media (max-width: 1150px) { .qb-wrap { grid-template-columns:minmax(0, 1fr); } }
  .qb-card { background:#fff; border:1px solid var(--line); border-radius:14px; margin-bottom:12px; }
  .qb-card > h3 { margin:0; padding:11px 14px; border-bottom:1px solid var(--line); font-size:.86rem; font-weight:700; color:#0f172a; display:flex; justify-content:space-between; align-items:center; gap:8px; }
  .qb-card > h3 small { font-weight:500; color:var(--muted); font-size:.74rem; }
  .qb-grid { display:grid; grid-template-columns:2fr 1fr 1fr 1.2fr; gap:10px 12px; padding:12px 14px; }
  .qb-grid .qb-wide { grid-column:1 / -1; }
  @media (max-width: 900px) { .qb-grid { grid-template-columns:1fr 1fr; } .qb-grid .qb-cust { grid-column:1 / -1; } }
  .qb-f label { display:block; font-size:.7rem; font-weight:700; color:var(--muted); margin:0 0 4px; }
  .qb-f .req { color:#dc2626; }
  .qb-page .form-control { height:34px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; font-size:.82rem !important; padding:0 10px !important; box-shadow:none !important; color:#0f172a !important; background-color:#fff; }
  .qb-page .form-control:focus { border-color:var(--accent) !important; box-shadow:0 0 0 3px #e0e7ff !important; }
  .qb-page .form-control[readonly] { background:#f8fafc !important; }
  .qb-page .select2-container { width:100% !important; }
  .qb-page .select2-container .select2-selection--single { height:34px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex; align-items:center; }
  .qb-page .select2-container .select2-selection__rendered { padding-left:10px !important; font-size:.82rem; color:#0f172a !important; }
  .qb-page .select2-container .select2-selection__arrow { height:32px !important; }
  .select2-dropdown { border-color:#e3e7ef !important; border-radius:10px !important; box-shadow:0 14px 34px rgba(15,23,42,.16); }
  .select2-results__option { font-size:.8rem; padding:6px 10px; }
  .qb-opt small { display:block; font-size:.7rem; opacity:.75; }
  #qbTable { width:100%; min-width:960px; border-collapse:separate; border-spacing:0; }
  #qbTable th { position:sticky; top:0; z-index:2; background:#f8fafc; color:var(--muted); font-size:.66rem; letter-spacing:.06em; text-transform:uppercase; font-weight:700; padding:7px 5px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  #qbTable th.n { text-align:right; }
  #qbTable td { padding:4px; border-bottom:1px solid #f1f2f6; vertical-align:middle; }
  #qbTable td.no { width:30px; text-align:center; color:#94a3b8; font-weight:700; font-size:.76rem; }
  #qbTable .form-control { height:32px !important; font-size:.8rem !important; }
  #qbTable .qty, #qbTable .rate, #qbTable .tax, #qbTable .tot { text-align:right; font-variant-numeric:tabular-nums; }
  #qbTable .tot { font-weight:700; }
  #qbTable .qb-del { width:30px; height:30px; border:0; background:transparent; border-radius:8px; color:#94a3b8; cursor:pointer; }
  #qbTable .qb-del:hover { background:#fee2e2; color:#b91c1c; }
  .qb-foot { position:sticky; bottom:10px; z-index:20; background:#fff; border:1px solid var(--line); border-radius:14px; box-shadow:0 -4px 22px rgba(15,23,42,.08); padding:10px 14px 12px; }
  .qb-sum { display:grid; grid-template-columns:1.1fr 1fr 1.35fr 1fr 1fr 1fr 1.4fr auto; gap:10px; align-items:end; }
  @media (max-width: 1100px) { .qb-sum { grid-template-columns:repeat(3, minmax(0, 1fr)); } .qb-sum .qb-gt, .qb-sum .qb-save { grid-column:span 3; } }
  .qb-sum .form-control { text-align:right; } .qb-sum select.form-control { text-align:left; }
  .qb-disc { display:flex; } .qb-disc select.form-control { flex:0 0 64px; border-radius:9px 0 0 9px !important; border-right:0 !important; background:#f8fafc !important; } .qb-disc input.form-control { border-radius:0 9px 9px 0 !important; }
  .qb-gt .qb-gtb { height:34px; border-radius:9px; background:#eef2ff; border:1px solid #e0e7ff; display:flex; align-items:center; padding:0 12px; }
  .qb-gt input { border:0 !important; background:transparent !important; text-align:right; width:100%; font-size:1.05rem !important; font-weight:800; color:#3730a3 !important; padding:0 !important; height:auto !important; box-shadow:none !important; }
  .qb-save .mz-btn { height:34px; }
  .qb-cp { padding:12px 14px; font-size:.8rem; }
  .qb-cp .qb-cn { font-size:.95rem; font-weight:700; color:#0f172a; } .qb-cp .qb-cm { color:var(--muted); font-size:.74rem; margin-bottom:10px; }
  .qb-cp dl { display:grid; grid-template-columns:auto 1fr; gap:5px 10px; margin:0; }
  .qb-cp dt { color:var(--muted); font-weight:500; } .qb-cp dd { margin:0; text-align:right; font-weight:700; } .qb-cp .qb-red { color:#b91c1c; }
  .qb-hint { color:var(--muted); font-size:.78rem; padding:14px; }
</style>

<div class="main-panel mz-panel qb-page">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $title }}</h1>
          <p>{{ $isQ ? 'An offer to the customer. When they accept, make it a proforma or a sales order from the list.' : 'A proforma invoice for the customer to pay or approve before the order. It posts nothing.' }}</p>
        </div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('sales-quotes', ['kind' => $kind]) }}"><i class="mdi mdi-arrow-left"></i> {{ $k['plural'] }}</a></div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      <form action="{{ $action }}" method="post" id="qbForm" autocomplete="off">
        @csrf
        @if($isEdit) @method('PUT') @endif
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        @if($fromQuote)<input type="hidden" name="quotation_id" value="{{ $fromQuote->id }}">@endif
        <div class="qb-wrap">
          <div>
            <div class="qb-card">
              <h3>{{ $k['label'] }} <small>{{ $isEdit ? $d->invoice_no : 'the number is given on saving' }}</small></h3>
              <div class="qb-grid">
                <div class="qb-f qb-cust">
                  <label for="customer_id">Customer <span class="req">*</span></label>
                  <select class="form-control" name="customer_id" id="customer_id" required>
                    <option value="">Select customer</option>
                    @foreach($customers as $c)<option value="{{ $c->id }}" {{ (int) old('customer_id', $prefillCustomer) === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}{{ $c->code ? ' · ' . $c->code : '' }}</option>@endforeach
                  </select>
                </div>
                <div class="qb-f">
                  <label for="in_date">Date <span class="req">*</span></label>
                  <input type="date" class="form-control" name="in_date" id="in_date" required value="{{ old('in_date', $isEdit ? substr($d->in_date, 0, 10) : now()->toDateString()) }}">
                </div>
                @if($isQ)
                  <div class="qb-f">
                    <label for="currency_id">Currency</label>
                    <select class="form-control" name="currency_id" id="currency_id">
                      @foreach($currencies as $c)<option value="{{ $c->id }}" {{ $curSel ? ((int) $curSel === (int) $c->id ? 'selected' : '') : ($c->is_default ? 'selected' : '') }}>{{ $c->code }}</option>@endforeach
                    </select>
                  </div>
                @else
                  <div class="qb-f">
                    <label for="warehouse_id">Warehouse</label>
                    <select class="form-control" name="warehouse_id" id="warehouse_id">
                      @foreach($warehouses as $w)<option value="{{ $w->id }}" {{ $isEdit && (int) ($d->warehouse_id ?? 0) === (int) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach
                    </select>
                  </div>
                @endif
                <div class="qb-f">
                  <label for="vat_toggle">VAT</label>
                  <select class="form-control" name="vat_toggle" id="vat_toggle">
                    <option value="1" {{ $vatOn ? 'selected' : '' }}>With VAT (each product's rate)</option>
                    <option value="0" {{ $vatOn ? '' : 'selected' }}>No VAT</option>
                  </select>
                </div>
                <div class="qb-f qb-wide">
                  <label for="narration">Notes / terms</label>
                  <input type="text" class="form-control" name="narration" id="narration" maxlength="5000" placeholder="Validity, delivery time, payment terms…"
                         value="{{ old('narration', $isEdit ? ($d->narration ?? '') : ($src->narration ?? '')) }}">
                </div>
              </div>
            </div>

            <div class="qb-card">
              <h3><span>Items <small id="qbCount">0 items</small></span><button type="button" class="mz-btn" id="qbAdd"><i class="mdi mdi-plus"></i> Add item</button></h3>
              <div class="mz-scroll">
                <table id="qbTable">
                  <thead><tr>
                    <th>#</th><th style="width:28%">Product</th><th style="width:9%">Unit</th><th class="n" style="width:8%">Qty</th><th style="width:9%">Type</th>
                    <th class="n" style="width:9%">Rate</th><th class="n" style="width:8%">VAT</th><th class="n" style="width:10%">Total</th>
                    @if($isQ)<th style="width:15%">Description</th>@endif<th></th>
                  </tr></thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>

            <div class="qb-foot">
              <div class="qb-sum">
                <div class="qb-f"><label for="total">Total</label><input type="text" class="form-control" id="total" name="total" value="0.00" readonly></div>
                <div class="qb-f">
                  <label for="discount">Discount</label>
                  <div class="qb-disc">
                    <select class="form-control" name="discount_type" id="discount_type"><option value="1" {{ $isEdit && (int) ($d->discount_type ?? 0) === 1 ? 'selected' : '' }}>%</option><option value="0" {{ $isEdit && (int) ($d->discount_type ?? 0) === 1 ? '' : 'selected' }}>Amt</option></select>
                    <input type="text" class="form-control" id="discount" name="discount" inputmode="decimal" value="{{ $isEdit ? (float) $d->discount : 0 }}">
                  </div>
                </div>
                <div class="qb-f"><label for="sub_total">Sub total</label><input type="text" class="form-control" id="sub_total" name="sub_total" value="0.00" readonly></div>
                <div class="qb-f"><label for="total_tax">VAT</label><input type="text" class="form-control" id="total_tax" name="total_tax" value="0.00" readonly></div>
                <div class="qb-f"><label for="round_off">Round off</label><input type="text" class="form-control" id="round_off" name="round_off" inputmode="decimal" value="{{ $isEdit ? (float) $d->round_off : 0 }}"></div>
                <div class="qb-f qb-gt"><label for="grand_total">Grand total</label><div class="qb-gtb"><input type="text" id="grand_total" name="grand_total" value="0.00" readonly></div></div>
                <div class="qb-f qb-save"><label>&nbsp;</label><button type="submit" class="mz-btn pri" id="qbSave"><i class="mdi mdi-content-save-outline"></i> {{ $isEdit ? 'Save changes' : 'Save ' . strtolower($k['label']) }}</button></div>
              </div>
            </div>
          </div>
          <aside>
            <div class="qb-card"><h3>Customer</h3><div id="qbCust"><div class="qb-hint">Pick the customer to see their terms and balance.</div></div></div>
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
  var CATALOG = @json($catalog), BYID = {};
  CATALOG.forEach(function (p) { BYID[p.id] = p; });
  var TYPES = @json($productType->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values());
  var START = @json($lines);
  var IS_Q = {{ $isQ ? 'true' : 'false' }};
  var URL_PRICE = @json(route('get-unit-price'));
  var URL_CUST = @json(url('sales-orders/customer')) + '/';
  var DEC = {{ (int) $dec }}, idx = 0;
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var num = function (v) { var n = parseFloat(String(v == null ? '' : v).replace(/,/g, '')); return isNaN(n) ? 0 : n; };
  var money = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var vatOn = function () { return $('#vat_toggle').val() === '1'; };

  function productSelect($s) {
    $s.select2({ placeholder: 'Search product or code', allowClear: true, width: '100%',
      ajax: { delay: 120, transport: function (params, ok) {
          var t = String((params.data && params.data.term) || '').toLowerCase().trim().split(/\s+/).filter(Boolean), out = [];
          for (var i = 0; i < CATALOG.length && out.length < 60; i++) { var p = CATALOG[i], h = (p.n + ' ' + (p.c || '')).toLowerCase(); if (t.every(function (w) { return h.indexOf(w) >= 0; })) out.push({ id: p.id, text: p.n, p: p }); }
          ok({ results: out }); }, processResults: function (d) { return d; } },
      templateResult: function (r) { if (!r.p) return r.text; var u = r.p.u[0] || []; return $('<div class="qb-opt">' + esc(r.p.n) + '<small>' + esc([r.p.c, u[2] != null ? 'price ' + u[2] : null, 'VAT ' + r.p.v + '%'].filter(Boolean).join(' · ')) + '</small></div>'); } });
  }
  function row(l) {
    l = l || {}; var i = idx++;
    var types = TYPES.map(function (t) { return '<option value="' + t.id + '"' + (+t.id === +(l.type || 1) ? ' selected' : '') + '>' + esc(t.name) + '</option>'; }).join('');
    var $r = $('<tr data-i="' + i + '"><td class="no"></td>'
      + '<td><select class="form-control prod" name="stocks[' + i + '][product_id]"><option value=""></option></select></td>'
      + '<td><select class="form-control unit" name="stocks[' + i + '][unit_id]"><option value="">Unit</option></select></td>'
      + '<td><input type="text" class="form-control qty" name="stocks[' + i + '][quantity]" inputmode="decimal" value="' + (l.qty != null ? l.qty : '') + '"></td>'
      + '<td><select class="form-control ptype" name="stocks[' + i + '][product_type]">' + types + '</select></td>'
      + '<td><input type="text" class="form-control rate" name="stocks[' + i + '][rate]" inputmode="decimal" value="' + (l.rate != null ? l.rate : '') + '"></td>'
      + '<td><input type="hidden" class="taxable" name="stocks[' + i + '][taxable]" value="0"><input type="text" class="form-control tax" name="stocks[' + i + '][tax]" value="0" readonly tabindex="-1"></td>'
      + '<td><input type="text" class="form-control tot" name="stocks[' + i + '][total]" value="0" readonly tabindex="-1"></td>'
      + (IS_Q ? '<td><input type="text" class="form-control" name="stocks[' + i + '][product_description]" value="' + esc(l.desc || '') + '"></td>' : '')
      + '<td><button type="button" class="qb-del" title="Remove line"><i class="mdi mdi-trash-can-outline"></i></button></td></tr>');
    $('#qbTable tbody').append($r);
    productSelect($r.find('.prod'));
    if (l.item && BYID[l.item]) { var p = BYID[l.item]; $r.find('.prod').append(new Option(p.n, p.id, true, true)).trigger('change.select2'); units($r, l.item, l.unit); }
    calcRow($r); renumber();
    return $r;
  }
  function units($r, id, unitId) {
    var p = BYID[id], $u = $r.find('.unit').empty();
    if (!p) { $u.append('<option value="">Unit</option>'); return; }
    p.u.forEach(function (u) { $u.append(new Option(u[1], u[0])); });
    $u.val(String(unitId && p.u.some(function (u) { return +u[0] === +unitId; }) ? unitId : (p.u[0] ? p.u[0][0] : '')));
  }
  function calcRow($r) {
    var p = BYID[$r.find('.prod').val()], free = +$r.find('.ptype').val() !== 1;
    if (free) $r.find('.rate').val(0);
    var amt = num($r.find('.qty').val()) * num($r.find('.rate').val()), tax = vatOn() && p ? amt * (p.v || 0) / 100 : 0;
    $r.find('.taxable').val(amt.toFixed(2)); $r.find('.tax').val(tax.toFixed(2)); $r.find('.tot').val((amt + tax).toFixed(2));
  }
  // as on the old pages: total = lines before VAT; VAT = the lines' VAT; grand total = total - discount + VAT + round off
  function calc() {
    var t = 0, tax = 0;
    $('#qbTable tbody tr').each(function () { calcRow($(this)); t += num($(this).find('.taxable').val()); tax += num($(this).find('.tax').val()); });
    $('#total').val(t.toFixed(2));
    var d = num($('#discount').val()), da = +$('#discount_type').val() === 1 ? t * d / 100 : d, sub = t - da;
    $('#sub_total').val(sub.toFixed(2)); $('#total_tax').val(tax.toFixed(2));
    $('#grand_total').val((sub + tax + num($('#round_off').val())).toFixed(2));
    renumber();
  }
  function renumber() {
    $('#qbTable tbody tr').each(function (i) { $(this).find('td.no').text(i + 1); });
    var n = $('#qbTable .prod').filter(function () { return $(this).val(); }).length; $('#qbCount').text(n + (n === 1 ? ' item' : ' items'));
  }
  function price($r) {
    var item = $r.find('.prod').val(), unit = $r.find('.unit').val();
    if (!item || !unit) { calc(); return $.when(); }
    return $.get(URL_PRICE, { unit_id: unit, item_id: item, customer_id: $('#customer_id').val() }).then(function (r) { if (+$r.find('.ptype').val() === 1) $r.find('.rate').val(r && r.price != null ? r.price : 0); calc(); });
  }
  function loadCustomer() {
    var id = $('#customer_id').val();
    if (!id) { $('#qbCust').html('<div class="qb-hint">Pick the customer to see their terms and balance.</div>'); return; }
    $.getJSON(URL_CUST + id).then(function (c) {
      $('#qbCust').html('<div class="qb-cp"><div class="qb-cn">' + esc(c.name) + '</div><div class="qb-cm">' + esc([c.code, c.trn ? 'TRN ' + c.trn : null, c.phone].filter(Boolean).join(' · ')) + '</div><dl>'
        + '<dt>Terms</dt><dd>' + (c.credit_days ? c.credit_days + ' days credit' : 'Cash') + '</dd><dt>Balance due</dt><dd>' + money(c.balance) + '</dd>'
        + '<dt>Overdue</dt><dd class="' + (c.overdue > 0 ? 'qb-red' : '') + '">' + money(c.overdue) + '</dd><dt>Open orders</dt><dd>' + money(c.open_orders) + '</dd>'
        + (c.credit_limit > 0 ? '<dt>Credit limit</dt><dd>' + money(c.credit_limit) + '</dd>' : '') + '</dl></div>');
    }, function () { $('#qbCust').html('<div class="qb-hint">Could not load the customer.</div>'); });
  }

  $(document).on('change', '#qbTable .prod', function () { var $r = $(this).closest('tr'); units($r, $(this).val(), null); price($r).then(function () { $r.find('.qty').trigger('focus'); }); });
  $(document).on('change', '#qbTable .unit', function () { price($(this).closest('tr')); });
  $(document).on('input change', '#qbTable .qty, #qbTable .rate, #qbTable .ptype, #vat_toggle, #discount, #discount_type, #round_off', calc);
  $(document).on('click', '#qbTable .qb-del', function () { $(this).closest('tr').remove(); if (!$('#qbTable tbody tr').length) row(); calc(); });
  $(document).on('keydown', '#qbTable .rate', function (e) { if (e.key === 'Enter') { e.preventDefault(); var $n = $(this).closest('tr').next('tr'); ($n.length ? $n : row()).find('.prod').select2('open'); } });
  $(document).on('keydown', '#qbTable .qty', function (e) { if (e.key === 'Enter') { e.preventDefault(); $(this).closest('tr').find('.rate').trigger('focus').select(); } });
  $('#qbForm').on('keydown', function (e) { if (e.key === 'Enter' && !$(e.target).is('.qty, .rate')) e.preventDefault(); });
  $(document).on('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); $('#qbSave').trigger('click'); } });
  $('#qbAdd').on('click', function () { row().find('.prod').select2('open'); });
  $('#qbForm').on('submit', function (e) {
    if (!$('#customer_id').val()) { e.preventDefault(); alert('Please pick the customer.'); return; }
    $('#qbTable tbody tr').each(function () { var $r = $(this); if (!$r.find('.prod').val() || !$r.find('.unit').val() || !(num($r.find('.qty').val()) > 0)) $r.remove(); });
    if (!$('#qbTable tbody tr').length) { e.preventDefault(); row(); alert('Please add at least one product with a quantity.'); return; }
    calc(); $('#qbSave').prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin"></i> Saving…');
  });
  $(function () {
    $('#customer_id').select2({ placeholder: 'Select customer', allowClear: true, width: '100%' }).on('change', function () { loadCustomer(); $('#qbTable tbody tr').each(function () { price($(this)); }); });
    START.forEach(function (l) { if (BYID[l.item]) row(l); });
    if (!$('#qbTable tbody tr').length) row();
    calc(); loadCustomer();
  });
})(jQuery);
</script>
@endsection
