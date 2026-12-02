@extends('layouts.layout')
@section('content')
{{-- (2026-11-26) Sales orders waiting for a pick list: select, see the total, create the pick list (form unchanged) --}}
@include('partials.mz-style')
@php
  $dec = (int) ($decimals ?? 2);
  $today = \Carbon\Carbon::today();
  foreach ($results as $r) { $r->age = $r->in_date ? (int) round(\Carbon\Carbon::parse($r->in_date)->diffInDays($today)) : 0; }
  $tot = $results->sum('grand_total');
  $old = $results->where('age', '>', 7)->count();
@endphp
<style>
  .sp-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width:800px) { .sp-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .sp-kpi { background:#fff; border:1px solid var(--line, #e6e8f0); border-radius:12px; padding:10px 14px; }
  .sp-kpi span { display:block; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted, #6b7280); }
  .sp-kpi b { font-size:1.3rem; font-variant-numeric:tabular-nums; }
  .sp-bar { position:sticky; top:60px; z-index:4; display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:10px 14px; border-bottom:1px solid var(--line, #e6e8f0); background:#fff; }
  .sp-bar input[type=search], .sp-bar select { height:36px; border:1px solid var(--line, #e6e8f0); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .sp-bar input[type=search] { min-width:240px; }
  .sp-sel { font-size:.84rem; color:#374151; }
  #spT { width:100%; border-collapse:collapse; font-size:.84rem; }
  #spT th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted, #6b7280); padding:9px 12px; border-bottom:1px solid var(--line, #e6e8f0); white-space:nowrap; text-align:left; cursor:pointer; }
  #spT td { padding:9px 12px; border-bottom:1px solid #f2f3f7; vertical-align:middle; }
  #spT tr:hover td { background:#fafbff; } #spT tr.on td { background:#eef2ff; }
  #spT .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .sp-age { display:inline-block; border-radius:999px; padding:1px 8px; font-size:.7rem; font-weight:800; background:#eef0f6; color:#475569; }
  .sp-age.w { background:#fff4e0; color:#b45309; } .sp-age.b { background:#fdecec; color:#b91c1c; }
  .sp-sub { font-size:.72rem; color:var(--muted, #6b7280); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Sales orders to pick</h1><p>Confirmed orders not on a pick list yet · tick them and create the pick list</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('sales-order-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
          <a class="mz-hb" href="{{ url('picklist-report') }}"><i class="mdi mdi-clipboard-list-outline"></i> Pick lists</a>
        </div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if(session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="sp-kpis">
        <div class="sp-kpi"><span>Orders to pick</span><b>{{ number_format($results->count()) }}</b></div>
        <div class="sp-kpi"><span>Value</span><b>{{ number_format($tot, $dec) }}</b></div>
        <div class="sp-kpi"><span>Customers</span><b>{{ number_format($results->pluck('customer_id')->unique()->count()) }}</b></div>
        <div class="sp-kpi"><span>Older than 7 days</span><b style="{{ $old ? 'color:#b45309' : '' }}">{{ number_format($old) }}</b></div>
      </div>

      <form class="mz-card" style="overflow:visible" action="{{ url('sale-to-picklist.store') }}" method="post" id="createpicklist">
        @csrf
        <div class="sp-bar">
          <input type="search" id="spQ" placeholder="Search SO no, customer…">
          <select id="spU" onchange="location = '{{ url('sales-order-pending') }}' + (this.value ? '?user_id=' + this.value : '')">
            <option value="">All salesmen</option>
            @foreach($user as $u)<option value="{{ $u->id }}" {{ (int) request('user_id') === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
          </select>
          <span class="sp-sel" id="spSel">Nothing selected</span>
          <button type="submit" class="mz-btn primary" id="submitBtn" style="margin-left:auto;height:36px" disabled><i class="mdi mdi-clipboard-plus-outline"></i> Create pick list</button>
        </div>
        <div class="table-responsive">
          <table id="spT">
            <thead><tr>
              <th style="width:34px"><input type="checkbox" id="spAll" title="Select all shown"></th>
              <th data-k="so">SO no</th><th data-k="d">Date</th><th data-k="c">Customer</th><th data-k="u">Salesman</th>
              <th class="n" data-k="l">Lines</th><th class="n" data-k="v">Value</th>
            </tr></thead>
            <tbody>
            @forelse($results as $r)
              <tr data-v="{{ (float) $r->grand_total }}" data-so="{{ $r->invoice_no }}" data-d="{{ $r->in_date }}" data-c="{{ $r->customer_name }}" data-u="{{ $r->user_name }}" data-l="{{ $r->lines }}">
                <td><input type="checkbox" class="orderCheckbox" name="order_id[{{ $r->id }}]"></td>
                <td><a href="{{ route('van-salesorder.view', $r->id) }}" target="_blank"><b>{{ $r->invoice_no }}</b></a></td>
                <td>{{ $r->in_date ? \Carbon\Carbon::parse($r->in_date)->format('d-M-Y') : '—' }}
                  <span class="sp-age {{ $r->age > 14 ? 'b' : ($r->age > 7 ? 'w' : '') }}">{{ $r->age === 0 ? 'today' : $r->age . ' d' }}</span></td>
                <td>{{ html_entity_decode((string) $r->customer_name, ENT_QUOTES) }}<div class="sp-sub">{{ $r->customer_code }}</div></td>
                <td>{{ $r->user_name ?? '—' }}</td>
                <td class="n">{{ $r->lines }}<div class="sp-sub">{{ rtrim(rtrim(number_format($r->qty, 3), '0'), '.') }} qty</div></td>
                <td class="n"><b>{{ number_format((float) $r->grand_total, $dec) }}</b></td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted p-4">No orders waiting for a pick list.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var DEC = {{ $dec }};
  var tbody = document.querySelector('#spT tbody');
  var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-v]'));
  var btn = document.getElementById('submitBtn');
  function fmt(v) { return Number(v).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); }
  function sel() {
    var n = 0, v = 0;
    rows.forEach(function (r) { var c = r.querySelector('.orderCheckbox'); r.classList.toggle('on', c.checked); if (c.checked) { n++; v += +r.dataset.v; } });
    document.getElementById('spSel').innerHTML = n ? '<b>' + n + '</b> order' + (n === 1 ? '' : 's') + ' · <b>' + fmt(v) + '</b>' : 'Nothing selected';
    btn.disabled = !n;
  }
  tbody.addEventListener('change', sel);
  document.getElementById('spAll').addEventListener('change', function () {
    var on = this.checked;
    rows.forEach(function (r) { if (r.style.display !== 'none') r.querySelector('.orderCheckbox').checked = on; });
    sel();
  });
  document.getElementById('spQ').addEventListener('input', function () {
    var t = this.value.toLowerCase();
    rows.forEach(function (r) { r.style.display = !t || r.textContent.toLowerCase().indexOf(t) > -1 ? '' : 'none'; });
  });
  // sort by clicking a heading
  var dir = {};
  document.querySelectorAll('#spT th[data-k]').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.k; dir[k] = !dir[k];
      var num = k === 'v' || k === 'l';
      rows.sort(function (a, b) {
        var x = a.dataset[k] || '', y = b.dataset[k] || '';
        var c = num ? (+x - +y) : x.localeCompare(y);
        return dir[k] ? c : -c;
      });
      rows.forEach(function (r) { tbody.appendChild(r); });
    });
  });
  document.getElementById('createpicklist').addEventListener('submit', function (e) {
    if (!rows.some(function (r) { return r.querySelector('.orderCheckbox').checked; })) { e.preventDefault(); return; }
    btn.disabled = true; btn.innerHTML = 'Creating…';
  });
  sel();
})();
</script>
@endsection
