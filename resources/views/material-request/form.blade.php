@extends('layouts.layout')
@section('content')
{{-- (2026-11-29) Material Request for one or more production orders. The raw materials of every production step of the
     selected orders (their BOMs and the BOMs of their semi-finished items) are listed once per material: the same item
     for several orders is requested in one line, and the server splits it over the orders (oldest first, each up to its
     pending quantity) - material_request_allocations. System setup "material_request_pending_check" = yes: a line can
     never be more than pending; no: it can, and other raw materials can be added (BOMs still being corrected).
     MobizErpController::materialRequest_plan(). --}}
@include('partials.mz-style')
@php
  $isEdit = !empty($mr);
  $val = fn ($k, $d = '') => old($k, $isEdit ? ($mr->{$k} ?? $d) : $d);
  $oldLines = [];
  foreach ((array) old('product_id', []) as $i => $pid) {
      if ($pid) $oldLines[] = ['product_id' => (int) $pid, 'unit_id' => (int) (old('unit')[$i] ?? 0), 'qty' => (float) str_replace(',', '', (string) (old('requested_quantity')[$i] ?? 0))];
  }
  $startLines = $oldLines ?: ($lines ?? []);
  $selOrders = array_map('intval', (array) old('production_order_ids', $preOrders ?? []));
  $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
@endphp
<style>
  .mz-alert.warn { background:var(--amber-soft, #fff7e6); border-color:#f3dfb5; color:#92400e; }
  .mr-grid { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:12px; padding:14px 16px; }
  @media (max-width: 1100px) { .mr-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .mr-grid label, .mr-ol label.h { display:block; font-size:.66rem; font-weight:800; color:var(--muted, #6b7280); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
  .mr-grid label.req::after, .mr-ol label.h.req::after { content:' *'; color:#dc2626; }
  .mr-grid .form-control { height:38px; border-radius:8px; font-size:.86rem; }
  .mr-ol { padding:14px 16px 4px; }
  .mr-chips { display:flex; flex-wrap:wrap; gap:6px; align-items:center; min-height:38px; padding:5px 8px; border:1px solid var(--line, #e5e7eb); border-radius:8px; background:#fff; cursor:pointer; }
  .mr-chips .ph { color:#9ca3af; font-size:.86rem; }
  .mr-chip-o { display:inline-flex; align-items:center; gap:6px; padding:3px 8px 3px 10px; border-radius:999px; background:#eef2ff; color:#3730a3; font-size:.78rem; font-weight:700; }
  .mr-chip-o button { border:0; background:none; color:#6366f1; font-size:1rem; line-height:1; cursor:pointer; padding:0; }
  .mr-pick { display:none; margin-top:6px; border:1px solid var(--line, #e5e7eb); border-radius:10px; background:#fff; box-shadow:0 10px 30px rgba(15,23,42,.12); }
  .mr-pick.on { display:block; }
  .mr-pick input[type=search] { width:100%; height:38px; border:0; border-bottom:1px solid var(--line, #e5e7eb); padding:0 12px; font-size:.86rem; border-radius:10px 10px 0 0; outline:none; }
  .mr-pick .ls { max-height:300px; overflow:auto; }
  .mr-pick label.o { display:flex; gap:10px; align-items:center; padding:8px 12px; border-bottom:1px solid #f3f4f6; cursor:pointer; font-size:.84rem; margin:0; }
  .mr-pick label.o:hover { background:#fafbff; }
  .mr-pick label.o.off { opacity:.45; cursor:not-allowed; }
  .mr-pick label.o small { color:#6b7280; }
  .mr-pick .ft { display:flex; justify-content:space-between; align-items:center; padding:8px 12px; font-size:.78rem; color:#6b7280; }
  .mr-pick .ft button { height:30px; padding:0 14px; border:0; border-radius:8px; background:var(--accent, #4f46e5); color:#fff; font-weight:800; font-size:.78rem; }
  .mr-note { margin:8px 16px 0; padding:9px 12px; border-radius:9px; font-size:.8rem; }
  .mr-note.off { background:#fffbeb; border:1px solid #fde68a; color:#92400e; }
  .mr-bar { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; padding:12px 16px 10px; }
  .mr-bar b { font-size:.9rem; } .mr-bar small { color:var(--muted, #6b7280); }
  .mr-chip { display:inline-flex; align-items:center; gap:6px; height:32px; padding:0 12px; border:1px solid var(--line, #e5e7eb); border-radius:999px; background:#fff; font-size:.78rem; font-weight:700; color:#374151; cursor:pointer; }
  .mr-chip i { color:var(--accent, #4f46e5); font-size:1rem; } .mr-chip:hover { background:#f5f6ff; border-color:#c7d2fe; }
  .mr-t { width:100%; border-collapse:collapse; font-size:.84rem; }
  .mr-t th { background:#f8f9fc; color:var(--mz-th-color, #6b7280); font-size:var(--mz-th-size, .66rem); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line, #e5e7eb); text-align:left; white-space:nowrap; }
  .mr-t td { padding:7px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .mr-t .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .mr-t .code { color:var(--muted, #6b7280); font-size:.72rem; margin-left:6px; }
  .mr-t select, .mr-t input { height:34px; border:1px solid var(--line, #e5e7eb); border-radius:7px; padding:0 8px; font-size:.84rem; background:#fff; }
  .mr-t input.q { width:120px; text-align:right; }
  .mr-t input.q.bad { border-color:#dc2626; background:#fef2f2; }
  .mr-t input.q.over { border-color:#f59e0b; background:#fffbeb; }
  .mr-t tr.done td { color:#9ca3af; }
  .mr-t .pend { font-weight:800; color:#3730a3; }
  .mr-t .low { color:#b45309; font-weight:700; }
  .mr-t .parts { display:block; font-size:.72rem; color:#6b7280; margin-top:2px; }
  .mr-t .parts a { color:var(--accent, #4f46e5); cursor:pointer; font-weight:700; }
  .mr-t tr.pt td { background:#fbfbfe; font-size:.76rem; color:#4b5563; padding:4px 10px 4px 30px; border-bottom:1px dashed #eef0f5; }
  .mr-t tr.extra td:first-child select { width:100%; max-width:340px; }
  .mr-t .rm { border:0; background:none; color:#b91c1c; font-size:1.1rem; cursor:pointer; }
  .mr-empty { padding:26px 16px; text-align:center; color:var(--muted, #6b7280); font-size:.86rem; }
  .mr-foot { display:flex; justify-content:flex-end; gap:10px; padding:14px 16px; border-top:1px solid var(--line, #e5e7eb); }
  .mr-foot .btn { height:38px; border-radius:8px; font-weight:700; padding:0 18px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $isEdit ? 'Edit material request ' . $mr->request_no : 'New material request' }}</h1>
          <p>Raw materials for one or more production orders, from the store to their production location</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('material-request/orders') }}"><i class="mdi mdi-view-dashboard-outline"></i> By production order</a>
          @include('partials.back-link', ['url' => url('material-request/list')])
        </div>
      </div>

      <div class="mz-card">
        @if ($errors->any())
          <div class="mz-alert err" style="margin:14px 16px 0">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
        @endif
        @if (session('error'))
          <div class="mz-alert err" style="margin:14px 16px 0">{{ session('error') }}</div>
        @endif
        @if (!empty($goneOrders))
          {{-- (2026-12-03) why an edited draft shows no materials --}}
          <div class="mz-alert warn" style="margin:14px 16px 0">
            <b><i class="mdi mdi-alert-outline"></i>
              @if (count($goneOrders) === 1)
                Production order {{ $goneOrders[0]['no'] }} is {{ $goneOrders[0]['why'] }},
              @else
                Production orders @foreach ($goneOrders as $g){{ $g['no'] }} ({{ $g['why'] }}){{ $loop->last ? '' : ', ' }}@endforeach are no longer open,
              @endif
              so {{ count($goneOrders) === 1 ? 'its' : 'their' }} raw materials are not shown and this draft cannot be saved for {{ count($goneOrders) === 1 ? 'it' : 'them' }}.</b>
            <div style="margin-top:3px">Choose an open production order below, or delete this draft from the material request list. To use it again, reopen the production order first.</div>
          </div>
        @endif
        {{-- (2026-11-29) the quantity check (System setup) is a Mobiz admin setting: not explained to users here --}}

        <form action="{{ $isEdit ? route('material-request.update', $mr->id) : route('material-request.store') }}" method="POST" id="mrForm">
          @csrf
          <input type="hidden" name="action" id="mrAction" value="submit">
          <div id="mrOrderInputs"></div>

          <div class="mr-ol">
            <label class="h req">Production orders</label>
            <div class="mr-chips" id="mrChips" tabindex="0"><span class="ph">Choose one or more open production orders…</span></div>
            <div class="mr-pick" id="mrPick">
              <input type="search" id="mrPickQ" placeholder="Search order no, product or location" autocomplete="off">
              <div class="ls" id="mrPickL">
                @forelse($orders as $o)
                  <label class="o" data-id="{{ $o->id }}" data-store="{{ $o->production_store }}" data-shift="{{ $o->shift_id }}" data-no="{{ $o->invoice_no }}"
                         data-s="{{ strtolower($o->invoice_no . ' ' . $o->product_name . ' ' . $o->location) }}">
                    <input type="checkbox" value="{{ $o->id }}" {{ in_array((int) $o->id, $selOrders, true) ? 'checked' : '' }}>
                    <span><b>{{ $o->invoice_no }}</b> · {{ $o->product_name }} · {{ $n($o->quantity) }} {{ $o->unit_name }}
                      @if((float) $o->produced_qty > 0)<small>(produced {{ $n($o->produced_qty) }})</small>@endif
                      <br><small>{{ $o->location ?? 'no location' }} · {{ $o->in_date ? sys_date($o->in_date) : '' }}</small></span>
                  </label>
                @empty
                  <div class="mr-empty">No open production orders.</div>
                @endforelse
              </div>
              <div class="ft"><span id="mrPickInfo">One request goes to one production location.</span><button type="button" id="mrPickDone">Done</button></div>
            </div>
          </div>

          <div class="mr-grid">
            <div>
              <label class="req" for="request_date">Request date</label>
              <input type="date" class="form-control" name="request_date" id="request_date" value="{{ $val('request_date') ? \Carbon\Carbon::parse($val('request_date'))->toDateString() : now()->toDateString() }}" required>
            </div>
            <div>
              <label class="req" for="from_warehouse_id">From (store)</label>
              <select class="form-control" name="from_warehouse_id" id="from_warehouse_id" required>
                <option value="">Choose</option>
                @foreach($fromWarehouses as $w)<option value="{{ $w->id }}" {{ (string) $val('from_warehouse_id') === (string) $w->id || ($fromWarehouses->count() === 1 && !$val('from_warehouse_id')) ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach
              </select>
            </div>
            <div>
              <label class="req" for="to_warehouse_id">To (production)</label>
              <select class="form-control" name="to_warehouse_id" id="to_warehouse_id" required>
                <option value="">Choose</option>
                @foreach($toWarehouses as $w)<option value="{{ $w->id }}" {{ (string) $val('to_warehouse_id') === (string) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach
              </select>
            </div>
            <div>
              <label class="req" for="workcenter_id">Work center</label>
              <select class="form-control" name="workcenter_id" id="workcenter_id" required>
                <option value="">Choose</option>
                @foreach($workcenters as $w)<option value="{{ $w->id }}" {{ (string) $val('workcenter_id') === (string) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach
              </select>
            </div>
            <div>
              <label class="req" for="shift_id">Shift</label>
              <select class="form-control" name="shift_id" id="shift_id" required data-sel="{{ $val('shift_id') }}">
                <option value="">Choose the To location first</option>
              </select>
            </div>
            <div>
              <label for="narration">Narration</label>
              <input type="text" class="form-control" name="narration" id="narration" value="{{ $val('narration') }}" maxlength="500">
            </div>
          </div>

          <div class="mr-bar">
            <div><b>Raw materials</b> <small id="mrSub">of every production step of the selected orders</small><br>
              <small>The same material for several orders is one line: it is split over the orders when saved (oldest order first). Leave a quantity empty to skip it.</small></div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              @if(!$checkOn)<button type="button" class="mr-chip" id="mrAdd"><i class="mdi mdi-plus"></i> Add material</button>@endif
              <button type="button" class="mr-chip" id="mrFill"><i class="mdi mdi-playlist-check"></i> Request all pending</button>
            </div>
          </div>
          <div class="table-responsive" style="padding:0 16px">
            <table class="mr-t" id="mrT">
              <thead><tr><th>Material</th><th>Unit</th><th class="n">Needed</th><th class="n">Already requested</th><th class="n">Pending</th><th class="n">In store</th><th class="n">Request</th><th></th></tr></thead>
              <tbody><tr><td colspan="8" class="mr-empty">Choose the production order(s) to see their raw materials.</td></tr></tbody>
            </table>
          </div>

          <div class="mr-foot">
            <button type="button" class="btn btn-light" id="mrDraft">Save as draft</button>
            <button type="button" class="btn btn-primary" id="mrSubmit">Submit request</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var MAT_URL = @json(url('material-request/order-materials')), SHIFT_URL = @json(url('get-shifts')), UNIT_URL = @json(url('get-units'));
  var EXCLUDE = @json($isEdit ? $mr->id : null), CHECK = @json((bool) $checkOn);
  var RAW = @json($checkOn ? [] : $rawProducts->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'code' => $p->code])->values());
  var START = @json($startLines);
  var D = 3, EPS = 0.0005;
  var $from = $('#from_warehouse_id'), $to = $('#to_warehouse_id'), $shift = $('#shift_id');
  var lines = [], extras = [], orders = [], orderStore = null;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var fmt = function (v) { if (v === null || v === undefined) return '–'; v = Math.round(v * 1000) / 1000; return v.toLocaleString(undefined, { maximumFractionDigits: D }); };
  var num = function (s) { return parseFloat(String(s || '').replace(/,/g, '')) || 0; };

  /* ── order picker ── */
  function picked() { return $('#mrPickL input:checked').map(function () { return +this.value; }).get(); }
  function paintChips() {
    var ids = picked(), h = '';
    ids.forEach(function (id) { var $l = $('#mrPickL label.o[data-id="' + id + '"]'); h += '<span class="mr-chip-o">' + esc($l.data('no')) + '<button type="button" data-id="' + id + '" title="Remove">×</button></span>'; });
    $('#mrChips').html(h || '<span class="ph">Choose one or more open production orders…</span>');
    $('#mrOrderInputs').html(ids.map(function (id) { return '<input type="hidden" name="production_order_ids[]" value="' + id + '">'; }).join(''));
    // one request = one production location
    var st = null; ids.forEach(function (id) { var s = $('#mrPickL label.o[data-id="' + id + '"]').data('store'); if (s) st = s; });
    $('#mrPickL label.o').each(function () { var s = $(this).data('store'), off = st && s && String(s) !== String(st) && !$(this).find('input').prop('checked'); $(this).toggleClass('off', !!off).find('input').prop('disabled', !!off); });
    $('#mrPickInfo').text(ids.length ? ids.length + ' order' + (ids.length === 1 ? '' : 's') + ' selected' + (st ? ' · orders of other locations are greyed out' : '') : 'One request goes to one production location.');
  }
  $('#mrChips').on('click', function (e) {
    var b = $(e.target).closest('button[data-id]');
    if (b.length) { e.stopPropagation(); $('#mrPickL input[value="' + b.data('id') + '"]').prop('checked', false); paintChips(); syncQty(); loadOrders(true); return; }
    $('#mrPick').toggleClass('on'); if ($('#mrPick').hasClass('on')) $('#mrPickQ').focus();
  });
  $('#mrPickQ').on('input', function () { var q = this.value.toLowerCase(); $('#mrPickL label.o').each(function () { $(this).toggle(!q || String($(this).data('s')).indexOf(q) >= 0); }); });
  $('#mrPickL').on('change', 'input', function () { paintChips(); });
  $('#mrPickDone').on('click', function () { $('#mrPick').removeClass('on'); syncQty(); loadOrders(true); });
  $(document).on('click', function (e) { if ($('#mrPick').hasClass('on') && !$(e.target).closest('.mr-ol').length) { $('#mrPick').removeClass('on'); syncQty(); loadOrders(true); } });

  function loadShifts(sel) {
    var wh = $to.val();
    if (!wh) { $shift.html('<option value="">Choose the To location first</option>'); return; }
    $shift.html('<option value="">Loading…</option>');
    $.get(SHIFT_URL + '/' + wh).done(function (r) {
      var list = r.shifts || [];
      if (!list.length) { $shift.html('<option value="">No shift set up for this location</option>'); return; }
      var h = list.length > 1 ? '<option value="">Choose</option>' : '';
      // the order's shift is chosen for you; with one shift for the location, that one
      list.forEach(function (s) { h += '<option value="' + s.id + '"' + (String(s.id) === String(sel) || list.length === 1 ? ' selected' : '') + '>' + esc(s.name) + '</option>'; });
      $shift.html(h);
    }).fail(function (x) {
      $shift.html('<option value="">Shifts could not be loaded (' + x.status + ')</option>');
    });
  }

  function unitF(l, uid) { var u = (l.units || []).filter(function (x) { return String(x.id) === String(uid); })[0]; return u ? u.f : (l.unit_f || 1); }

  function render() {
    var $b = $('#mrT tbody');
    if (!lines.length && !extras.length) { $b.html('<tr><td colspan="8" class="mr-empty">' + (orders.length ? 'These orders have no raw materials.' : 'Choose the production order(s) to see their raw materials.') + '</td></tr>'); return; }
    var h = '';
    lines.forEach(function (l, i) {
      var f = unitF(l, l.sel), pend = l.pending_base / f, done = l.pending_base <= EPS, lock = done && !l.qty && CHECK;
      var opts = (l.units || []).map(function (u) { return '<option value="' + u.id + '"' + (String(u.id) === String(l.sel) ? ' selected' : '') + '>' + esc(u.name) + '</option>'; }).join('');
      var stock = l.stock_base == null ? null : l.stock_base / f;
      var nOrd = {}; (l.parts || []).forEach(function (p) { nOrd[p.order] = 1; });
      var by = Object.keys(nOrd).length > 1 || (l.parts || []).length > 1 ? '<span class="parts"><a data-i="' + i + '">for ' + Object.keys(nOrd).length + ' order' + (Object.keys(nOrd).length === 1 ? '' : 's') + ' / ' + l.parts.length + ' step' + (l.parts.length === 1 ? '' : 's') + '</a></span>'
        : (l.parts && l.parts[0] ? '<span class="parts">' + esc(l.parts[0].order) + ' · ' + esc(l.parts[0].step) + '</span>' : '');
      h += '<tr data-i="' + i + '"' + (done && !l.qty ? ' class="done"' : '') + '>'
        + '<td>' + esc(l.product) + (l.code ? '<span class="code">' + esc(l.code) + '</span>' : '') + by + '<input type="hidden" name="product_id[]" value="' + l.product_id + '"></td>'
        + '<td><select name="unit[]" class="u">' + opts + '</select></td>'
        + '<td class="n">' + fmt(l.required_base / f) + '</td>'
        + '<td class="n">' + fmt(l.requested_base / f) + '</td>'
        + '<td class="n pend">' + (done ? 'Fully requested' : fmt(pend)) + '</td>'
        + '<td class="n' + (stock !== null && stock + EPS < pend ? ' low' : '') + '">' + fmt(stock) + '</td>'
        + '<td class="n"><input type="text" inputmode="decimal" class="q" name="requested_quantity[]" value="' + (l.qty ? +(+l.qty).toFixed(D) : '') + '"' + (lock ? ' disabled placeholder="—"' : ' placeholder="0"') + '></td><td></td>'
        + '</tr>';
      if (l.open) (l.parts || []).forEach(function (p) {
        h += '<tr class="pt"><td colspan="2">' + esc(p.order) + ' · ' + esc(p.step) + (p.level > 1 ? ' (semi-finished)' : '') + '</td><td class="n">' + fmt(p.required_base / f) + '</td><td></td><td class="n">' + fmt(p.pending_base / f) + '</td><td colspan="3"></td></tr>';
      });
    });
    extras.forEach(function (x, j) {
      var o = '<option value="">Choose a raw material</option>' + RAW.map(function (p) { return '<option value="' + p.id + '"' + (String(p.id) === String(x.product_id) ? ' selected' : '') + '>' + esc(p.name) + (p.code ? ' (' + esc(p.code) + ')' : '') + '</option>'; }).join('');
      var u = (x.units || []).map(function (u) { return '<option value="' + u.id + '"' + (String(u.id) === String(x.unit_id) ? ' selected' : '') + '>' + esc(u.name) + '</option>'; }).join('');
      h += '<tr class="extra" data-x="' + j + '"><td><select class="xp" name="product_id[]">' + o + '</select><span class="parts">added (not in the orders\' BOMs)</span></td>'
        + '<td><select name="unit[]" class="xu">' + (u || '<option value="">—</option>') + '</select></td><td class="n">–</td><td class="n">–</td><td class="n">–</td><td class="n">–</td>'
        + '<td class="n"><input type="text" inputmode="decimal" class="q xq" name="requested_quantity[]" value="' + (x.qty || '') + '" placeholder="0"></td>'
        + '<td><button type="button" class="rm" data-x="' + j + '" title="Remove">×</button></td></tr>';
    });
    $b.html(h);
    check();
  }

  function check() {
    var ok = true;
    $('#mrT tbody tr[data-i]').each(function () {
      var l = lines[+this.dataset.i], $q = $(this).find('input.q'), q = num($q.val());
      var over = q * unitF(l, l.sel) > l.pending_base + EPS;
      $q.toggleClass('bad', over && CHECK).toggleClass('over', over && !CHECK)
        .attr('title', over ? 'More than pending (' + fmt(l.pending_base / unitF(l, l.sel)) + ')' : '');
      if (over && CHECK) ok = false;
    });
    return ok;
  }

  function syncQty() {
    $('#mrT tbody tr[data-i]').each(function () { var l = lines[+this.dataset.i]; l.qty = $(this).find('input.q').val(); l.sel = $(this).find('select.u').val(); });
    $('#mrT tbody tr[data-x]').each(function () { var x = extras[+this.dataset.x]; x.product_id = $(this).find('select.xp').val(); x.unit_id = $(this).find('select.xu').val(); x.qty = $(this).find('input.xq').val(); });
  }

  var loadedKey = null;
  function loadOrders(keep) {
    var ids = picked(), key = ids.join(',') + '|' + ($from.val() || '');
    if (keep && key === loadedKey) return;
    loadedKey = key;
    if (!ids.length) { orders = []; lines = []; render(); return; }
    $('#mrT tbody').html('<tr><td colspan="8" class="mr-empty">Loading…</td></tr>');
    $.get(MAT_URL, { orders: ids.join(','), from_warehouse_id: $from.val() || '', exclude: EXCLUDE || '' }).done(function (r) {
      if (!r.success) { $('#mrT tbody').html('<tr><td colspan="8" class="mr-empty" style="color:#b91c1c">' + esc(r.error) + '</td></tr>'); return; }
      orders = r.orders || [];
      var st = null, sh = null; orders.forEach(function (o) { if (o.production_store) st = o.production_store; if (!sh && o.shift_id) sh = o.shift_id; });
      orderStore = st;
      if (st && String($to.val()) !== String(st)) { $to.val(String(st)); loadShifts($shift.data('sel') || sh); }
      else if (!$shift.val()) loadShifts($shift.data('sel') || sh);
      $('#mrSub').text('of every production step of ' + orders.map(function (o) { return o.no; }).join(', '));
      var prev = {};
      (keep ? lines : START).forEach(function (l) { prev[l.product_id] = { sel: l.sel || l.unit_id, qty: l.qty }; });
      var known = {};
      lines = (r.lines || []).map(function (l) { var p = prev[l.product_id] || {}; known[l.product_id] = 1; l.sel = p.sel || l.unit_id; l.qty = p.qty || ''; return l; });
      if (!keep) {   // lines of an edited draft (or a failed save) that are not in the orders' BOMs: back as added materials
        START.forEach(function (s) { if (!known[s.product_id] && !CHECK) extras.push({ product_id: s.product_id, unit_id: s.unit_id, qty: s.qty, units: null }); });
        START = [];
        extras.forEach(function (x, j) { if (x.product_id && !x.units) loadUnits(j); });
      }
      render();
    }).fail(function (x) { $('#mrT tbody').html('<tr><td colspan="8" class="mr-empty" style="color:#b91c1c">' + esc((x.responseJSON && x.responseJSON.error) || 'Could not load the production orders.') + '</td></tr>'); });
  }

  function loadUnits(j) {
    var x = extras[j]; if (!x || !x.product_id) return;
    $.get(UNIT_URL + '/' + x.product_id).done(function (r) { x.units = r.units || []; if (!x.unit_id && x.units[0]) x.unit_id = x.units[0].id; syncQty(); render(); });
  }

  $from.on('change', function () { syncQty(); loadOrders(true); });
  $to.on('change', function () {
    if (orderStore && String($to.val()) !== String(orderStore)) { alert('The material for these production orders goes to their production location.'); $to.val(String(orderStore)); }
    loadShifts($shift.val());
  });
  $('#mrT').on('change', 'select.u', function () {
    var l = lines[+$(this).closest('tr').data('i')], oldF = unitF(l, l.sel), q = num($(this).closest('tr').find('input.q').val());
    syncQty(); l.qty = q ? +(q * oldF / unitF(l, l.sel)).toFixed(D) : ''; render();
  });
  $('#mrT').on('input', 'input.q', check);
  $('#mrT').on('click', '.parts a', function () { syncQty(); var l = lines[+this.dataset.i]; l.open = !l.open; render(); });
  $('#mrT').on('change', 'select.xp', function () { syncQty(); var j = +$(this).closest('tr').data('x'); extras[j].units = null; extras[j].unit_id = null; loadUnits(j); });
  $('#mrT').on('click', '.rm', function () { syncQty(); extras.splice(+this.dataset.x, 1); render(); });
  $('#mrAdd').on('click', function () { syncQty(); extras.push({ product_id: '', unit_id: '', qty: '', units: [] }); render(); });
  $('#mrFill').on('click', function () {
    syncQty();
    lines.forEach(function (l) { var p = l.pending_base / unitF(l, l.sel); l.qty = p > EPS ? +p.toFixed(D) : ''; });
    render();
  });

  function send(action) {
    if (!picked().length) { alert('Choose the production order(s).'); return; }
    if (!check()) { alert('A quantity is more than what is still pending on the production orders (shown in red).'); return; }
    var any = false;
    $('#mrT tbody tr[data-i], #mrT tbody tr[data-x]').each(function () {
      var q = num($(this).find('input.q').val()), noProd = $(this).is('[data-x]') && !$(this).find('select.xp').val();
      $(this).find('input,select').prop('disabled', q <= 0 || noProd);   // a material left empty is not sent
      if (q > 0 && !noProd) any = true;
    });
    if (!any) { syncQty(); render(); alert('Enter a quantity for at least one material.'); return; }
    if (action === 'submit' && !confirm('Submit this material request? It can no longer be edited after that.')) { $('#mrT tbody input, #mrT tbody select').prop('disabled', false); syncQty(); render(); return; }
    $('#mrAction').val(action);
    document.getElementById('mrForm').submit();
  }
  $('#mrDraft').on('click', function () { send('draft'); });
  $('#mrSubmit').on('click', function () { send('submit'); });

  paintChips();
  if ($to.val()) loadShifts($shift.data('sel'));
  if (picked().length) loadOrders(false);
})();
</script>
@endsection
