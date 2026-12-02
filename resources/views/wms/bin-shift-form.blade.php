@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $edit = !empty($bom);
  $v = fn ($k, $d = '') => old($k, $edit ? ($bom->$k ?? $d) : $d);
  $binOpts = $bins->groupBy(fn ($b) => optional($b->parent)->name ?: 'Bins');
  $oldLines = old('product_id') ? collect(old('product_id'))->map(fn ($p, $i) => ['product_id' => $p, 'unit' => old('unit')[$i] ?? '', 'batch' => old('batch_code')[$i] ?? '',
      'expiry' => old('expiry')[$i] ?? '', 'qty' => old('quantity')[$i] ?? '', 'name' => ''])->all() : $lines;
@endphp
<style>
  .bs-tbl { width:100%; border-collapse:separate; border-spacing:0; }
  .bs-tbl th { background:#f8f9fc; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mz-th-color); padding:9px 8px; border-bottom:1px solid var(--line); text-align:left; }
  .bs-tbl td { padding:7px 8px; border-bottom:1px solid #f1f3f8; vertical-align:middle; font-size:.82rem; }
  .bs-tbl .n { text-align:right; }
  .bs-free { font-weight:800; color:#047857; }
  .bs-x { border:0; background:none; color:#dc2626; font-size:1.1rem; cursor:pointer; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $edit ? 'Edit bin shift ' . $bom->invoice_no : 'New bin shift' }}</h1><p>Move a customer's stock from one bin to another — only free stock in the from-bin can be moved</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => url('bin-shift/list')])</div>
      </div>
      @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])

      <form method="POST" action="{{ $edit ? route('bin-shift.update', $bom->id) : url('bin-shift-store') }}" id="bsForm" class="wf" autocomplete="off">
        @csrf
        @if($edit) @method('PUT') @endif
        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="mz-card" style="padding:18px;margin-bottom:14px">
          <div class="grid">
            <div><label class="req">Date</label><input class="fc" type="date" name="in_date" value="{{ $v('in_date', now()->toDateString()) }}" required></div>
            <div><label class="req">Customer (stock owner)</label>
              <select class="fc" name="customer_id" id="bsCust" required><option value="">Select customer</option>
                @foreach($customers as $c)<option value="{{ $c->id }}" {{ (string) $v('customer_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
              </select></div>
            <div><label class="req">From bin</label>
              <select class="fc" name="select_from_bin" id="bsFrom" required><option value="">Select bin</option>
                @foreach($binOpts as $wh => $list)<optgroup label="{{ $wh }}">@foreach($list as $b)<option value="{{ $b->id }}" {{ (string) $v('select_from_bin') === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</optgroup>@endforeach
              </select></div>
            <div><label class="req">To bin</label>
              <select class="fc" name="select_to_bin" id="bsTo" required><option value="">Select bin</option>
                @foreach($binOpts as $wh => $list)<optgroup label="{{ $wh }}">@foreach($list as $b)<option value="{{ $b->id }}" {{ (string) $v('select_to_bin') === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>@endforeach</optgroup>@endforeach
              </select></div>
            <div class="span-all"><label>Narration</label><input class="fc" name="narration" value="{{ $v('narration') }}" maxlength="255"></div>
          </div>
        </div>

        <div class="mz-card" style="overflow:hidden">
          <div class="wbar"><b style="font-size:.84rem">Items to move</b><span class="wl-sub" id="bsHint">Select the customer and the from-bin to see what can be moved.</span>
            <button type="button" class="mz-btn" id="bsAdd" style="margin-left:auto"><i class="mdi mdi-plus"></i> Add line</button></div>
          <div class="mz-scroll">
            <table class="bs-tbl" id="bsTbl">
              <thead><tr><th style="width:40%">Item · batch · expiry</th><th>Unit</th><th class="n">Free in bin</th><th class="n" style="width:140px">Qty to move</th><th></th></tr></thead>
              <tbody></tbody>
            </table>
          </div>
          <div style="display:flex;justify-content:flex-end;gap:8px;padding:12px 14px;border-top:1px solid var(--line)">
            <a href="{{ url('bin-shift/list') }}" class="mz-btn">Cancel</a>
            <button type="submit" class="mz-btn primary" id="bsSave"><i class="mdi mdi-content-save"></i> {{ $edit ? 'Save changes' : 'Move stock' }}</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL = @json(route('bin-shift.lots')), EXCEPT = @json($edit ? $bom->id : null), START = @json(array_values($oldLines));
  var lots = [], tb = document.querySelector('#bsTbl tbody'), cust = document.getElementById('bsCust'), from = document.getElementById('bsFrom'), to = document.getElementById('bsTo');
  var hint = document.getElementById('bsHint');
  function fq(v) { return (Math.round(v * 1000) / 1000).toString(); }
  function keyOf(l) { return l.product_id + '|' + (l.batch || '') + '|' + (l.expiry || ''); }
  function options(sel) {
    var h = '<option value="">' + (lots.length ? '— select item —' : 'no free stock for this customer in this bin') + '</option>';
    lots.forEach(function (l) { h += '<option value="' + l.key + '"' + (l.key === sel ? ' selected' : '') + '>' + l.name + (l.batch ? ' · batch ' + l.batch : '') + (l.expiry ? ' · exp ' + l.expiry : '') + '</option>'; });
    return h;
  }
  function addRow(pre) {
    var tr = document.createElement('tr');
    tr.innerHTML = '<td><select class="fc bs-lot" required></select>' +
      '<input type="hidden" name="product_id[]"><input type="hidden" name="unit[]"><input type="hidden" name="batch_code[]"><input type="hidden" name="expiry[]"></td>' +
      '<td class="bs-unit"></td><td class="n bs-free">—</td>' +
      '<td><input class="fc n" type="number" step="any" min="0" name="quantity[]" required></td><td><button type="button" class="bs-x" title="Remove">×</button></td>';
    tb.appendChild(tr);
    var sel = tr.querySelector('.bs-lot');
    sel.innerHTML = options(pre ? keyOf(pre) : '');
    if (pre) { pick(tr); tr.querySelector('[name="quantity[]"]').value = pre.qty || ''; }
  }
  function pick(tr) {
    var k = tr.querySelector('.bs-lot').value, l = lots.find(function (x) { return x.key === k; });
    var set = function (n, val) { tr.querySelector('[name="' + n + '"]').value = val == null ? '' : val; };
    set('product_id[]', l ? l.product_id : ''); set('unit[]', l ? l.unit : ''); set('batch_code[]', l ? l.batch : ''); set('expiry[]', l ? l.expiry : '');
    tr.querySelector('.bs-unit').textContent = l ? l.unit_name : '';
    tr.querySelector('.bs-free').textContent = l ? fq(l.free) : '—';
    var q = tr.querySelector('[name="quantity[]"]'); q.max = l ? l.free : '';
  }
  function load(keepRows) {
    if (!cust.value || !from.value) { lots = []; hint.textContent = 'Select the customer and the from-bin to see what can be moved.'; refresh(keepRows); return; }
    hint.textContent = 'Loading…';
    fetch(URL + '?customer_id=' + cust.value + '&bin_id=' + from.value + (EXCEPT ? '&except_id=' + EXCEPT : ''), { headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) { lots = d.lines || []; hint.textContent = lots.length ? lots.length + ' item line(s) with free stock' : 'This customer has no free stock in this bin.'; refresh(keepRows); })
      .catch(function () { lots = []; hint.textContent = 'Stock could not be loaded.'; refresh(keepRows); });
  }
  function refresh(keepRows) {
    if (keepRows) { tb.innerHTML = ''; (keepRows.length ? keepRows : [null]).forEach(function (p) { addRow(p); }); return; }
    tb.querySelectorAll('tr').forEach(function (tr) { var s = tr.querySelector('.bs-lot'), k = s.value; s.innerHTML = options(k); pick(tr); });
  }
  cust.addEventListener('change', function () { load(); });
  from.addEventListener('change', function () { if (from.value && from.value === to.value) { to.value = ''; } load(); });
  to.addEventListener('change', function () { if (to.value && to.value === from.value) { alert('From and to bin must be different.'); to.value = ''; } });
  document.getElementById('bsAdd').addEventListener('click', function () { addRow(null); });
  tb.addEventListener('change', function (e) { if (e.target.classList.contains('bs-lot')) pick(e.target.closest('tr')); });
  tb.addEventListener('click', function (e) { if (e.target.classList.contains('bs-x')) { e.target.closest('tr').remove(); if (!tb.rows.length) addRow(null); } });
  tb.addEventListener('input', function (e) {
    if (e.target.name !== 'quantity[]') return;
    var max = parseFloat(e.target.max); if (max && parseFloat(e.target.value) > max) { e.target.value = max; }
  });
  document.getElementById('bsForm').addEventListener('submit', function (e) {
    var keys = {}, bad = '';
    tb.querySelectorAll('tr').forEach(function (tr) {
      var k = tr.querySelector('.bs-lot').value, q = parseFloat(tr.querySelector('[name="quantity[]"]').value) || 0;
      if (!k) bad = bad || 'Select an item on every line (or remove the empty line).';
      else if (q <= 0) bad = bad || 'Enter a quantity on every line.';
      keys[k] = (keys[k] || 0) + q;
    });
    lots.forEach(function (l) { if ((keys[l.key] || 0) > l.free + 0.0005) bad = bad || l.name + ': only ' + fq(l.free) + ' free in this bin.'; });
    if (bad) { e.preventDefault(); alert(bad); return; }
    document.getElementById('bsSave').disabled = true;
  });
  load(START);
})();
</script>
@endsection
