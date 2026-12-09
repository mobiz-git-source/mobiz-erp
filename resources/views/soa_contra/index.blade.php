@extends('layouts.layout')
@section('content')
{{-- (2026-12-09) Supplier / customer contra statement: pick a linked supplier and customer (the links Party Offset uses) --}}
@include('partials.mz-style')
@php $out = $type === 'outstanding'; @endphp
<style>
  .sc .fc { width:100%; height:42px; border:1px solid var(--line); border-radius:9px; padding:0 12px; font-size:.88rem; background:#fff; }
  .sc label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:5px; }
  .sc .grid { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px; padding:18px; }
  .sc .span2 { grid-column:span 2; }
  .sc .seg { display:inline-flex; border:1px solid var(--line); border-radius:10px; overflow:hidden; height:42px; }
  .sc .seg input { display:none; }
  .sc .seg label { display:flex; align-items:center; padding:0 16px; font-weight:700; font-size:.82rem; cursor:pointer; color:var(--muted); margin:0; border-right:1px solid var(--line); }
  .sc .seg label:last-of-type { border-right:0; }
  .sc .seg input:checked + label { background:var(--accent); color:#fff; }
  .sc .hint { font-size:.74rem; color:var(--muted); margin-top:5px; }
  .sc .quick { display:flex; gap:6px; flex-wrap:wrap; margin-top:6px; }
  .sc .quick button { height:26px; padding:0 10px; border:1px solid var(--line); border-radius:999px; background:#fff; font-size:.72rem; font-weight:700; color:#475569; cursor:pointer; }
  .sc .quick button:hover { border-color:var(--accent); color:var(--accent); }
  .sc .bar { display:flex; flex-wrap:wrap; align-items:center; gap:10px; padding:14px 18px; border-top:1px solid var(--line); }
  .sc .bar .go { margin-left:auto; display:flex; gap:8px; }
  .sc .bar .mz-btn { height:38px; padding:0 14px; font-size:.82rem; }
  .sc .mz-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .sc .select2-container { width:100% !important; }
  .sc .select2-container .select2-selection--single { height:42px !important; border:1px solid var(--line) !important; border-radius:9px !important; display:flex; align-items:center; }
  .sc .select2-container .select2-selection--single .select2-selection__rendered { line-height:40px !important; padding-left:12px !important; font-size:.88rem; }
  .sc .select2-container .select2-selection--single .select2-selection__arrow { height:40px !important; }
  .sc .none { padding:22px; color:var(--muted); font-size:.86rem; }
  @media (max-width: 1100px) { .sc .grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 600px) { .sc .grid { grid-template-columns:1fr; } .sc .span2 { grid-column:auto; } .sc .bar .go { margin-left:0; width:100%; } }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz sc">
      <div class="mz-hero">
        <div><h1>Contra statement — supplier &amp; customer</h1><p>One statement for a supplier and the customer linked to it: both ledgers and the offsets, with one net balance</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('party-offset.index') }}"><i class="mdi mdi-swap-horizontal"></i> Party offsets</a></div>
      </div>
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      @if($links->isEmpty())
        <div class="mz-card none">No supplier is linked to a customer yet. Link them on the <a href="{{ route('party-offset.create') }}">new party offset</a> page (or on the supplier), then come back here.</div>
      @else
      <form action="{{ route('soa-contra.show') }}" method="GET" target="_blank" id="scForm" class="mz-card" autocomplete="off">
        <div class="grid">
          <div class="span2"><label class="fl" for="scLink">Customer and supplier</label>
            <select name="link_id" id="scLink" class="fc" required>
              <option value="">Select</option>
              @foreach($links as $l)<option value="{{ $l->id }}" {{ (int) $linkId === (int) $l->id ? 'selected' : '' }}>{{ $l->customer }} ⇄ {{ $l->supplier }}</option>@endforeach
            </select>
            <div class="hint">Customer ⇄ supplier, as linked for party offsets.</div></div>
          <div class="span2"><label class="fl">Report</label>
            <div class="seg">
              <input type="radio" name="report_type" id="rtA" value="all" {{ !$out ? 'checked' : '' }}><label for="rtA">All transactions</label>
              <input type="radio" name="report_type" id="rtO" value="outstanding" {{ $out ? 'checked' : '' }}><label for="rtO">Outstanding</label>
            </div>
            <div class="hint" id="rtHint"></div></div>
          <div><label class="fl" for="scFrom">From</label><input type="date" name="from_date" id="scFrom" class="fc" value="{{ $from }}" required></div>
          <div><label class="fl" for="scTo">To</label><input type="date" name="to_date" id="scTo" class="fc" value="{{ $to }}" required></div>
          <div class="span2"><label class="fl">Quick period</label>
            <div class="quick">
              <button type="button" data-q="month">This month</button><button type="button" data-q="lastmonth">Last month</button>
              <button type="button" data-q="quarter">This quarter</button><button type="button" data-q="year">This year</button>
              <button type="button" data-q="12m">Last 12 months</button><button type="button" data-q="all">From the beginning</button>
            </div></div>
        </div>
        <div class="bar">
          <span style="font-size:.8rem;color:var(--muted)">Balance: positive = the party owes us, negative = we owe them.</span>
          <div class="go">
            <button type="submit" class="mz-btn" formaction="{{ route('soa-contra.excel') }}" formtarget="_self"><i class="mdi mdi-file-excel"></i> Excel</button>
            <button type="submit" class="mz-btn pri"><i class="mdi mdi-file-document-outline"></i> Show statement</button>
          </div>
        </div>
      </form>
      @endif
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var $ = function (i) { return document.getElementById(i); };
  if (!$('scForm')) return;
  if (window.jQuery && jQuery.fn.select2) jQuery('#scLink').select2({ width: '100%', placeholder: 'Select customer or supplier', allowClear: true });
  function rt() { $('rtHint').textContent = $('rtA').checked ? 'Every posting on both sides; an offset shows as one Contra line.' : 'Only items still open (not fully paid / settled) on either side.'; }
  document.querySelectorAll('input[name=report_type]').forEach(function (i) { i.addEventListener('change', rt); }); rt();
  var iso = function (d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
  document.querySelectorAll('.quick button').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = new Date(), f = new Date(t), e = new Date(t);
      switch (b.dataset.q) {
        case 'month': f = new Date(t.getFullYear(), t.getMonth(), 1); break;
        case 'lastmonth': f = new Date(t.getFullYear(), t.getMonth() - 1, 1); e = new Date(t.getFullYear(), t.getMonth(), 0); break;
        case 'quarter': f = new Date(t.getFullYear(), Math.floor(t.getMonth() / 3) * 3, 1); break;
        case 'year': f = new Date(t.getFullYear(), 0, 1); break;
        case '12m': f = new Date(t.getFullYear() - 1, t.getMonth(), t.getDate() + 1); break;
        case 'all': f = new Date(2020, 0, 1); break;
      }
      $('scFrom').value = iso(f); $('scTo').value = iso(e);
    });
  });
  $('scForm').addEventListener('submit', function (e) {
    if (!$('scLink').value) { e.preventDefault(); alert('Select the customer and supplier.'); return; }
    if ($('scFrom').value > $('scTo').value) { e.preventDefault(); alert('From date must be on or before the To date.'); }
  });
})();
</script>
@endsection
