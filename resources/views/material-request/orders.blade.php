@extends('layouts.layout')
@section('content')
{{-- (2026-11-28) Materials by production order: every open order with how much of its raw materials is requested and
     issued, so the store / production can see what still has to be requested and request it in one click.
     MobizErpController::materialRequest_orders() / materialRequest_orderSummaries(). --}}
@include('partials.mz-style')
@php
  $st = [
    'none' => ['Not requested', '#b91c1c', '#fef2f2'],
    'partly' => ['Partly requested', '#b45309', '#fffbeb'],
    'requested' => ['Fully requested', '#1d4ed8', '#eff6ff'],
    'issued' => ['Issued', '#047857', '#ecfdf5'],
    'nobom' => ['No materials', '#6b7280', '#f3f4f6'],
  ];
  $q = fn ($extra) => url('material-request/orders') . '?' . http_build_query(array_filter(array_merge($f, $extra), fn ($v) => $v !== null && $v !== ''));
  $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
@endphp
<style>
  .mo-tiles { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; padding:14px 16px; }
  @media (max-width: 1000px) { .mo-tiles { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .mo-tile { display:block; border:1px solid var(--line, #e5e7eb); border-radius:12px; padding:10px 13px; text-decoration:none !important; color:inherit; transition:border-color .12s, background .12s; }
  .mo-tile:hover { border-color:#c7d2fe; background:#fafbff; }
  .mo-tile.on { border-color:var(--accent, #4f46e5); box-shadow:0 0 0 1px var(--accent, #4f46e5) inset; }
  .mo-tile span { display:block; font-size:.64rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted, #6b7280); }
  .mo-tile b { display:block; font-size:1.25rem; margin-top:2px; }
  .mo-bar { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:0 16px 12px; }
  .mo-bar label { display:block; font-size:.64rem; font-weight:800; color:var(--muted, #6b7280); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
  .mo-bar input, .mo-bar select { height:36px; border:1px solid var(--line, #e5e7eb); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .mo-bar .go { height:36px; padding:0 16px; border:0; border-radius:8px; background:var(--accent, #4f46e5); color:#fff; font-weight:800; font-size:.82rem; }
  .mo-bar .rs { height:36px; line-height:36px; padding:0 12px; font-size:.8rem; font-weight:700; color:var(--muted, #6b7280); }
  .mo-t { width:100%; border-collapse:collapse; font-size:.83rem; }
  .mo-t th { background:#f8f9fc; color:var(--mz-th-color, #6b7280); font-size:var(--mz-th-size, .66rem); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line, #e5e7eb); text-align:left; white-space:nowrap; }
  .mo-t td { padding:8px 10px; border-bottom:1px solid #f1f3f8; vertical-align:middle; }
  .mo-t .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .mo-t tr.o { cursor:pointer; } .mo-t tr.o:hover td { background:#fafbff; }
  .mo-t small { color:var(--muted, #6b7280); }
  .mo-chip { display:inline-block; padding:3px 9px; border-radius:999px; font-size:.7rem; font-weight:800; white-space:nowrap; }
  .mo-prog { width:150px; }
  .mo-prog .lb { display:flex; justify-content:space-between; font-size:.68rem; color:var(--muted, #6b7280); font-weight:700; }
  .mo-prog .tr { height:7px; border-radius:6px; background:#eef0f5; overflow:hidden; position:relative; margin:2px 0 4px; }
  .mo-prog .tr i { position:absolute; left:0; top:0; bottom:0; border-radius:6px; }
  .mo-btn { display:inline-flex; align-items:center; gap:5px; height:30px; padding:0 11px; border-radius:8px; font-size:.76rem; font-weight:800; text-decoration:none !important; white-space:nowrap; }
  .mo-btn.req { background:var(--accent, #4f46e5); color:#fff !important; }
  .mo-btn.lk { border:1px solid var(--line, #e5e7eb); color:#374151 !important; background:#fff; }
  .mo-d td { background:#fbfbfe; padding:0 10px 12px 34px; }
  .mo-d table { width:100%; border-collapse:collapse; font-size:.8rem; margin-top:6px; }
  .mo-d th { text-align:left; font-size:.64rem; text-transform:uppercase; letter-spacing:.05em; color:var(--muted, #6b7280); padding:6px 8px; border-bottom:1px solid var(--line, #e5e7eb); }
  .mo-d td.c { padding:6px 8px; border-bottom:1px solid #f1f2f6; background:transparent; }
  .mo-d .pend { font-weight:800; color:#3730a3; }
  .mo-tg { display:inline-block; width:16px; color:var(--accent, #4f46e5); transition:transform .15s; }
  tr.o.open .mo-tg { transform:rotate(90deg); }
  .mo-ck { width:16px; height:16px; vertical-align:middle; margin-right:6px; cursor:pointer; }
  /* (2026-11-29) always in view while orders are ticked (it was at the end of the list) */
  .mo-sel { position:fixed; left:50%; transform:translateX(-50%); bottom:18px; width:min(900px, calc(100vw - 32px)); display:none; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px;
    border-radius:12px; background:#1e1b4b; color:#fff; box-shadow:0 12px 30px rgba(30,27,75,.35); z-index:5; }
  .mo-sel.on { display:flex; }
  .mo-sel a { background:#fff; color:#1e1b4b !important; border-radius:8px; padding:7px 14px; font-weight:800; font-size:.82rem; text-decoration:none !important; }
  .mo-sel button { background:none; border:0; color:#c7d2fe; font-weight:700; font-size:.8rem; }
  .mo-empty { padding:30px 16px; text-align:center; color:var(--muted, #6b7280); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Materials by production order</h1><p>What each open production order still needs from the store, and what is already requested or issued</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ url('material-request/list') }}"><i class="mdi mdi-format-list-bulleted"></i> Material requests</a></div>
      </div>

      <div class="mz-card">
        @if(session('error'))<div class="mz-alert err" style="margin:14px 16px 0">{{ session('error') }}</div>@endif
        <div class="mo-tiles">
          <a class="mo-tile {{ $show === 'todo' ? 'on' : '' }}" href="{{ $q(['show' => 'todo']) }}"><span>To request</span><b>{{ $kpi['none'] + $kpi['partly'] }}</b></a>
          <a class="mo-tile {{ $show === 'none' ? 'on' : '' }}" href="{{ $q(['show' => 'none']) }}"><span style="color:#b91c1c">Not requested</span><b>{{ $kpi['none'] }}</b></a>
          <a class="mo-tile {{ $show === 'partly' ? 'on' : '' }}" href="{{ $q(['show' => 'partly']) }}"><span style="color:#b45309">Partly requested</span><b>{{ $kpi['partly'] }}</b></a>
          <a class="mo-tile {{ $show === 'requested' ? 'on' : '' }}" href="{{ $q(['show' => 'requested']) }}"><span style="color:#1d4ed8">Fully requested</span><b>{{ $kpi['requested'] }}</b></a>
          <a class="mo-tile {{ $show === 'issued' ? 'on' : '' }}" href="{{ $q(['show' => 'issued']) }}"><span style="color:#047857">Issued</span><b>{{ $kpi['issued'] }}</b></a>
        </div>

        <form method="GET" action="{{ url('material-request/orders') }}" class="mo-bar">
          <input type="hidden" name="show" value="{{ $show }}">
          <div><label for="q">Search</label><input type="search" id="q" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Order no or product"></div>
          <div><label for="location">Production location</label>
            <select id="location" name="location"><option value="">All</option>@foreach($locations as $l)<option value="{{ $l->id }}" {{ (string) ($f['location'] ?? '') === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach</select></div>
          <div><label for="from">Order from</label><input type="date" id="from" name="from" value="{{ $f['from'] ?? '' }}"></div>
          <div><label for="to">Order to</label><input type="date" id="to" name="to" value="{{ $f['to'] ?? '' }}"></div>
          <div><label for="closed">Orders</label><select id="closed" name="closed"><option value="">Open</option><option value="1" {{ ($f['closed'] ?? '') === '1' ? 'selected' : '' }}>Closed</option></select></div>
          <button type="submit" class="go">Show</button>
          <a class="rs" href="{{ url('material-request/orders') }}">Reset</a>
          <a class="rs" href="{{ $q(['show' => 'all']) }}" style="margin-left:auto">Show all {{ $kpi['open'] }} orders</a>
          <a class="go" id="moTopGo" href="#" style="display:none;line-height:36px;text-decoration:none"><i class="mdi mdi-cart-arrow-down"></i> Request selected (<span id="moTopN">0</span>)</a>
        </form>

        <div class="table-responsive">
          <table class="mo-t">
            <thead><tr><th style="white-space:nowrap">@if(($f['closed'] ?? '') !== '1')<input type="checkbox" class="mo-ck" id="moAll" title="Select all orders with pending materials">@endif</th><th>Date</th><th>Order</th><th>Product</th><th class="n">Qty</th><th>Location</th><th>Materials</th><th>Status</th><th class="n">Requests</th><th></th></tr></thead>
            <tbody>
              @forelse($orders as $o)
                @php $m = $o->m; $s = $st[$m['status'] ?? 'nobom']; $closed = ($f['closed'] ?? '') === '1'; @endphp
                <tr class="o" data-k="{{ $o->id }}" title="Click to see the materials">
                  <td style="white-space:nowrap">@if(!$closed && $m && $m['pending_materials'] > 0)<input type="checkbox" class="mo-ck mo-pick" value="{{ $o->id }}" data-loc="{{ $o->production_store }}" data-no="{{ $o->invoice_no }}" onclick="event.stopPropagation()" title="Select to request together with other orders">@endif<span class="mo-tg"><i class="mdi mdi-chevron-right"></i></span></td>
                  <td style="white-space:nowrap">{{ $o->in_date ? sys_date($o->in_date) : '' }}</td>
                  <td><b>{{ $o->invoice_no }}</b></td>
                  <td>{{ $o->product }}</td>
                  <td class="n">{{ $n($o->quantity) }} <small>{{ $o->unit }}</small>@if((float) $o->produced_qty > 0)<br><small>produced {{ $n($o->produced_qty) }}</small>@endif</td>
                  <td>{{ $o->location ?? '—' }}</td>
                  <td>
                    @if($m && $m['materials'])
                      <div class="mo-prog">
                        <div class="lb"><span>Requested</span><span>{{ $m['requested_pct'] }}%</span></div>
                        <div class="tr"><i style="width:{{ $m['requested_pct'] }}%;background:#818cf8"></i></div>
                        <div class="lb"><span>Issued</span><span>{{ $m['issued_pct'] }}%</span></div>
                        <div class="tr"><i style="width:{{ $m['issued_pct'] }}%;background:#34d399"></i></div>
                      </div>
                      <small>{{ $m['materials'] }} material{{ $m['materials'] === 1 ? '' : 's' }}@if($m['pending_materials']) · {{ $m['pending_materials'] }} pending @endif</small>
                    @else
                      <small>No raw materials on the order</small>
                    @endif
                  </td>
                  <td><span class="mo-chip" style="color:{{ $s[1] }};background:{{ $s[2] }}">{{ $s[0] }}</span></td>
                  <td class="n">{{ $m['requests'] ?? 0 }}@if(($m['drafts'] ?? 0) > 0)<br><small>{{ $m['drafts'] }} draft{{ $m['drafts'] === 1 ? '' : 's' }}</small>@endif</td>
                  <td class="n">
                    @if(!$closed && $m && $m['pending_materials'] > 0)
                      <a class="mo-btn req" href="{{ url('material-request/create') }}?order={{ $o->id }}" onclick="event.stopPropagation()"><i class="mdi mdi-cart-arrow-down"></i> Request pending</a>
                    @endif
                    <a class="mo-btn lk" href="{{ url('material-request/list') }}?order={{ urlencode($o->invoice_no) }}" onclick="event.stopPropagation()">Requests</a>
                  </td>
                </tr>
                <tr class="mo-d" data-for="{{ $o->id }}" style="display:none">
                  <td colspan="10">
                    @if($m && $m['lines'])
                      <table>
                        <thead><tr><th>Material</th><th>Unit</th><th class="n">Needed</th><th class="n">Requested</th><th class="n">Issued</th><th class="n">Pending</th></tr></thead>
                        <tbody>
                          @php $lastStep = null; @endphp
                          @foreach($m['lines'] as $l)
                            @if(($l['step'] ?? null) !== $lastStep)
                              @php $lastStep = $l['step'] ?? null; @endphp
                              <tr><td class="c" colspan="6" style="background:#f5f6ff;color:#3730a3;font-weight:800">{{ $l['step'] }} <span style="font-weight:600;color:#6b7280">{{ ($l['level'] ?? 1) > 1 ? 'semi-finished step' : 'final product' }}</span></td></tr>
                            @endif
                            <tr><td class="c">{{ $l['product'] }} @if($l['code'])<small>{{ $l['code'] }}</small>@endif</td><td class="c">{{ $l['unit'] }}</td>
                              <td class="c n">{{ $n($l['needed']) }}</td><td class="c n">{{ $n($l['requested']) }}</td><td class="c n">{{ $n($l['issued']) }}</td>
                              <td class="c n {{ $l['pending'] > 0 ? 'pend' : '' }}">{{ $l['pending'] > 0 ? $n($l['pending']) : '–' }}</td></tr>
                          @endforeach
                        </tbody>
                      </table>
                    @else
                      <div class="mo-empty" style="padding:12px">This order has no raw materials (no BOM lines).</div>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="10" class="mo-empty">{{ $show === 'todo' ? 'Nothing left to request: every open production order has its materials requested.' : 'No production orders.' }}</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        {{-- (2026-11-29) several orders at once: their same materials become one request line --}}
        <div class="mo-sel" id="moSel"><span id="moSelT"></span><span><button type="button" id="moSelX">Clear</button> <a href="#" id="moSelGo"><i class="mdi mdi-cart-arrow-down"></i> Request materials of selected orders</a></span></div>
        @if($limited)<div class="mo-empty" style="padding:10px 16px;text-align:left">Showing the latest 400 orders: use the dates or the search to narrow it down.</div>@endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  (function () {
    var bar = document.getElementById('moSel'), go = document.getElementById('moSelGo'), base = @json(url('material-request/create'));
    function sel() { return Array.prototype.filter.call(document.querySelectorAll('.mo-pick'), function (c) { return c.checked; }); }
    function paint() {
      var s = sel(), loc = s.length ? s[0].dataset.loc : null;
      // one request = one production location: other locations are disabled while some are selected
      document.querySelectorAll('.mo-pick').forEach(function (c) { c.disabled = !!(loc && c.dataset.loc && loc && c.dataset.loc !== loc && !c.checked); });
      bar.classList.toggle('on', s.length > 0);
      document.body.style.paddingBottom = s.length ? '80px' : '';   // the last rows stay reachable under the bar
      document.getElementById('moSelT').textContent = s.length + ' order' + (s.length === 1 ? '' : 's') + ' selected: ' + s.map(function (c) { return c.dataset.no; }).join(', ');
      go.href = base + '?orders=' + s.map(function (c) { return c.value; }).join(',');
      var top = document.getElementById('moTopGo');
      top.href = go.href; top.style.display = s.length ? 'inline-block' : 'none'; document.getElementById('moTopN').textContent = s.length;
    }
    document.querySelectorAll('.mo-pick').forEach(function (c) { c.addEventListener('change', paint); });
    var all = document.getElementById('moAll');
    if (all) all.addEventListener('change', function () {
      var first = null;
      document.querySelectorAll('.mo-pick').forEach(function (c) { if (!all.checked) { c.checked = false; return; } if (!first) first = c.dataset.loc; c.checked = !c.dataset.loc || !first || c.dataset.loc === first; });
      paint();
    });
    document.getElementById('moSelX').addEventListener('click', function () { document.querySelectorAll('.mo-pick').forEach(function (c) { c.checked = false; }); if (all) all.checked = false; paint(); });
  })();
  document.querySelectorAll('.mo-t tr.o').forEach(function (tr) {
    tr.addEventListener('click', function () {
      var d = document.querySelector('.mo-t tr.mo-d[data-for="' + tr.dataset.k + '"]');
      var open = d.style.display === 'none';
      d.style.display = open ? '' : 'none';
      tr.classList.toggle('open', open);
    });
  });
</script>
@endsection
