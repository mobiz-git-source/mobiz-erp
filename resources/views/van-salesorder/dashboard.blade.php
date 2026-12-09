@extends('layouts.layout')
@section('content')
{{-- (2026-11-26) Sales order dashboard: where every open order stands, how old it is, and the period's orders by salesman --}}
@include('partials.mz-style')
@php
  $dec = (int) ($decimals ?? 2);
  $m = fn ($v) => number_format((float) $v, $dec);
  $openN = $openSummary->n; $openV = $openSummary->v;
  $q = (float) ($lineAgg->q ?? 0);
  $pDel = $q > 0 ? $lineAgg->dq / $q * 100 : 0; $pInv = $q > 0 ? $lineAgg->iq / $q * 100 : 0;
  $maxStage = max(1, max(array_map(fn ($s) => $s[2], $stages)));
  $maxAge = max(1, max(array_map(fn ($a) => $a[1], $aging)));
  $maxT = max(1, (float) $trend->max('v'));
  $stageCol = ['new' => '#6366f1', 'picking' => '#0ea5e9', 'to_invoice' => '#f59e0b', 'part' => '#10b981'];
  $stageLbl = array_map(fn ($s) => $s[0], $stages);
  $fmtD = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d-M-Y') : '—';
  // (2026-12-09) every card, bar and row opens the order desk with the same filters
  $desk = fn (array $p) => url('sales-orders') . '?' . http_build_query(array_filter($p + ['user_id' => $uid ?: null], fn ($v) => $v !== null && $v !== ''));
  $period = ['from' => $from, 'to' => $to];
  $ageRange = ['0–2 days' => '0-2', '3–7 days' => '3-7', '8–14 days' => '8-14', '15–30 days' => '15-30', 'Over 30 days' => '31-100000'];
  $t0 = \Carbon\Carbon::today();
  $presets = [
    'Today' => [$t0->toDateString(), $t0->toDateString()],
    'This week' => [$t0->copy()->startOfWeek()->toDateString(), $t0->toDateString()],
    'This month' => [$t0->copy()->startOfMonth()->toDateString(), $t0->toDateString()],
    'Last month' => [$t0->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $t0->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    'This year' => [$t0->copy()->startOfYear()->toDateString(), $t0->toDateString()],
  ];
  $qs = fn (array $p) => '?' . http_build_query(array_filter($p + ['from' => $from, 'to' => $to, 'user_id' => $uid ?: null], fn ($v) => $v !== null && $v !== ''));
@endphp
<style>
  .sd { --ln:#e6e8f0; --mu:#6b7280; --ac:#4f46e5; }
  /* (2026-12-09) one aligned filter bar: period presets, the dates, salesman, Show; figures time on the right */
  .sd-filter { display:flex; flex-wrap:wrap; align-items:center; gap:8px 10px; background:#fff; border:1px solid var(--ln); border-radius:14px; padding:10px 12px; margin-bottom:12px; }
  .sd-filter * { box-sizing:border-box; }
  .sd-seg { display:inline-flex; background:#f3f4f8; border-radius:10px; padding:3px; gap:2px; flex-wrap:wrap; }
  .sd-seg a { height:30px; display:inline-flex; align-items:center; padding:0 11px; border-radius:8px; font-size:.78rem; font-weight:600; color:#475569 !important; text-decoration:none !important; white-space:nowrap; }
  .sd-seg a:hover { color:var(--ac) !important; }
  .sd-seg a.on { background:#fff; color:var(--ac) !important; box-shadow:0 1px 3px rgba(15,23,42,.12); }
  .sd-range { display:inline-flex; align-items:center; height:36px; border:1px solid var(--ln); border-radius:10px; background:#fff; padding:0 4px; }
  .sd-range input { height:34px; border:0 !important; background:transparent; font-size:.8rem; padding:0 6px; margin:0; color:#0f172a; outline:none; }
  .sd-range span { color:var(--mu); font-size:.75rem; padding:0 2px; }
  .sd-range:focus-within, .sd-sel:focus { border-color:#a5b4fc; box-shadow:0 0 0 3px #e0e7ff; }
  .sd-sel { height:36px; border:1px solid var(--ln); border-radius:10px; padding:0 10px; background:#fff; font-size:.8rem; margin:0; min-width:170px; outline:none; }
  .sd-go { height:36px; border:0; border-radius:10px; padding:0 16px; background:var(--ac); color:#fff; font-size:.8rem; font-weight:700; cursor:pointer; display:inline-flex; align-items:center; gap:5px; }
  .sd-go:hover { background:#4338ca; }
  .sd-asof { margin-left:auto; display:inline-flex; align-items:center; gap:8px; font-size:.76rem; color:var(--mu); white-space:nowrap; }
  .sd-asof a { height:30px; display:inline-flex; align-items:center; gap:4px; padding:0 10px; border:1px solid var(--ln); border-radius:8px; color:#334155 !important; text-decoration:none !important; font-weight:600; }
  .sd-asof a:hover { border-color:#c7cbf6; color:var(--ac) !important; }
  @media (max-width:700px) { .sd-asof { margin-left:0; } .sd-range, .sd-sel { flex:1 1 100%; } .sd-range input { flex:1; min-width:0; } }
  .sd-kpis { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width:1100px) { .sd-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } }
  @media (max-width:600px) { .sd-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  a.sd-kpi { display:block; background:#fff; border:1px solid var(--ln); border-radius:12px; padding:10px 14px; color:inherit !important; text-decoration:none !important; position:relative; transition:border-color .15s, box-shadow .15s; }
  a.sd-kpi:hover { border-color:#c7cbf6; box-shadow:0 0 0 3px #eef2ff; }
  a.sd-kpi:focus-visible, .sd-c a:focus-visible { outline:2px solid var(--ac); outline-offset:2px; }
  a.sd-kpi::after { content:''; position:absolute; top:14px; right:13px; width:7px; height:7px; border-top:2px solid #c7cbd6; border-right:2px solid #c7cbd6; transform:rotate(45deg); }
  a.sd-kpi:hover::after { border-color:var(--ac); }
  .sd-kpi span { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mu); padding-right:16px; }
  .sd-kpi b { font-size:1.25rem; font-variant-numeric:tabular-nums; display:block; }
  .sd-kpi small { color:var(--mu); font-size:.74rem; }
  .sd-stage.go:hover .l { color:var(--ac); }
  .sd-trend a { flex:1; display:flex; align-items:flex-end; height:100%; text-decoration:none; }
  .sd-trend a div { width:100%; }
  .sd-t a.dl { color:inherit !important; text-decoration:none; } .sd-t a.dl:hover { color:var(--ac) !important; text-decoration:underline; }
  @media (max-width:600px) {
    .sd-stage, .sd-stage[style] { grid-template-columns:1fr auto !important; row-gap:4px; }
    .sd-stage .sd-track { grid-column:1 / -1; order:3; height:10px; }
    .sd-h { flex-wrap:wrap; }
  }
  .sd-t tr.go { cursor:pointer; } .sd-t tr.go:hover td { background:#f8f9ff; }
  .sd-g2 { display:grid; grid-template-columns:3fr 2fr; gap:12px; margin-bottom:12px; }
  .sd-g3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-bottom:12px; }
  @media (max-width:1000px) { .sd-g2, .sd-g3 { grid-template-columns:1fr; } }
  .sd-c { background:#fff; border:1px solid var(--ln); border-radius:14px; overflow:hidden; }
  .sd-h { padding:10px 14px; border-bottom:1px solid var(--ln); font-weight:800; display:flex; justify-content:space-between; align-items:center; gap:8px; }
  .sd-h small { font-weight:600; color:var(--mu); }
  .sd-b { padding:12px 14px; }
  .sd-stage { display:grid; grid-template-columns:170px 1fr 110px; gap:10px; align-items:center; padding:7px 0; text-decoration:none; color:inherit; }
  .sd-stage:hover .sd-track { box-shadow:0 0 0 2px #e0e7ff; }
  .sd-stage .l { font-weight:700; font-size:.84rem; } .sd-stage .l small { display:block; color:var(--mu); font-weight:600; }
  .sd-track { height:22px; background:#f3f4f8; border-radius:7px; overflow:hidden; }
  .sd-track i { display:block; height:100%; border-radius:7px; }
  .sd-stage .v { text-align:right; font-weight:800; font-variant-numeric:tabular-nums; font-size:.86rem; }
  .sd-meter { height:10px; border-radius:6px; background:#f3f4f8; overflow:hidden; margin:6px 0 12px; }
  .sd-meter i { display:block; height:100%; }
  .sd-t { width:100%; border-collapse:collapse; font-size:.82rem; }
  .sd-t th { background:#f8f9fc; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mu); padding:8px 10px; border-bottom:1px solid var(--ln); text-align:left; white-space:nowrap; }
  .sd-t td { padding:7px 10px; border-bottom:1px solid #f2f3f7; }
  .sd-t .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .sd-pill { display:inline-block; border-radius:999px; padding:1px 8px; font-size:.68rem; font-weight:800; color:#fff; white-space:nowrap; }
  .sd-trend { display:flex; align-items:flex-end; gap:3px; height:150px; padding:8px 4px 0; }
  .sd-trend div { flex:1; background:#c7d2fe; border-radius:4px 4px 0 0; min-height:2px; position:relative; }
  .sd-trend div:hover { background:var(--ac); }
  .sd-axis { display:flex; justify-content:space-between; font-size:.68rem; color:var(--mu); padding:4px 4px 0; }
  .sd-empty { color:var(--mu); font-size:.84rem; padding:14px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz sd">
      <div class="mz-hero">
        <div><h1>Sales order dashboard</h1><p>Where every open order stands · orders taken {{ $fmtD($from) }} to {{ $fmtD($to) }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('deliveries?tab=pick') }}"><i class="mdi mdi-clipboard-plus-outline"></i> To pick</a>
          <a class="mz-hb" href="{{ url('picklists') }}"><i class="mdi mdi-clipboard-list-outline"></i> Pick lists</a>
          <a class="mz-hb solid" href="{{ route('sales-order.create') }}"><i class="mdi mdi-plus"></i> New order</a>
        </div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form class="sd-filter" method="GET" id="sdFilter">
        <div class="sd-seg" role="group" aria-label="Period">
          @foreach($presets as $lbl => [$pf, $pt])
            <a href="{{ $qs(['from' => $pf, 'to' => $pt]) }}" class="{{ $pf === $from && $pt === $to ? 'on' : '' }}">{{ $lbl }}</a>
          @endforeach
        </div>
        <label class="sd-range" title="Orders taken between these dates">
          <input type="date" name="from" value="{{ $from }}" aria-label="From"><span>to</span><input type="date" name="to" value="{{ $to }}" aria-label="To">
        </label>
        <select name="user_id" class="sd-sel" aria-label="Salesman"><option value="">All salesmen</option>@foreach($users as $u)<option value="{{ $u->id }}" {{ $uid === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select>
        <button class="sd-go"><i class="mdi mdi-magnify"></i> Show</button>
        <span class="sd-asof">Figures as of {{ \Carbon\Carbon::parse($built)->format('H:i') }} <a href="{{ $qs(['fresh' => 1]) }}" title="Work the figures out again"><i class="mdi mdi-refresh"></i> Refresh</a></span>
      </form>

      <div class="sd-kpis">
        <a class="sd-kpi" href="{{ $desk(['tab' => 'all'] + $period) }}" title="See the orders taken in the period"><span>Orders taken</span><b>{{ number_format($k->n - $k->cancelled) }}</b><small>{{ number_format($k->customers) }} customers</small></a>
        <a class="sd-kpi" href="{{ $desk(['tab' => 'all'] + $period) }}" title="See the orders taken in the period"><span>Order value</span><b>{{ $m($k->v) }}</b><small>{{ $fmtD($from) }} – {{ $fmtD($to) }}</small></a>
        <a class="sd-kpi" href="{{ $desk(['tab' => 'to_invoice']) }}" title="Delivered orders still to invoice"><span>Delivered</span><b>{{ number_format($pDel, 1) }}%</b><small>of ordered quantity</small></a>
        <a class="sd-kpi" href="{{ $desk(['tab' => 'done'] + $period) }}" title="See the invoiced orders of the period"><span>Invoiced</span><b>{{ number_format($pInv, 1) }}%</b><small>{{ number_format((int) $lineAgg->full_lines) }} of {{ number_format((int) $lineAgg->n_lines) }} lines in full</small></a>
        <a class="sd-kpi" href="{{ $desk(['tab' => 'cancelled'] + $period) }}" title="See the cancelled orders of the period"><span>Cancelled</span><b style="{{ $k->cancelled ? 'color:#b91c1c' : '' }}">{{ number_format($k->cancelled) }}</b><small>{{ $m($k->cancelled_v) }}</small></a>
        <a class="sd-kpi" href="{{ $desk(['tab' => 'open']) }}" title="See every open order"><span>Open now (all dates)</span><b>{{ number_format($openN) }}</b><small>{{ $m($openV) }} still to invoice</small></a>
      </div>

      <div class="sd-g2">
        <div class="sd-c">
          <div class="sd-h">Open orders by stage <small>value still to invoice · click a stage to act on it</small></div>
          <div class="sd-b">
            @foreach($stages as $key => [$label, $n, $v, $url])
              <a class="sd-stage go" href="{{ $desk(['tab' => $key]) }}">
                <span class="l">{{ $label }}<small>{{ number_format($n) }} order{{ $n === 1 ? '' : 's' }}</small></span>
                <span class="sd-track"><i style="width:{{ max(1, $v / $maxStage * 100) }}%;background:{{ $stageCol[$key] }}"></i></span>
                <span class="v">{{ $m($v) }}</span>
              </a>
            @endforeach
          </div>
        </div>
        <div class="sd-c">
          <div class="sd-h">Age of open orders <small>since the order date · click a band to see its orders</small></div>
          <div class="sd-b">
            @foreach($aging as $label => [$n, $v])
              <a class="sd-stage go" style="grid-template-columns:100px 1fr 110px" href="{{ $desk(['tab' => 'open', 'aged' => $ageRange[$label] ?? null]) }}">
                <span class="l">{{ $label }}<small>{{ number_format($n) }} orders</small></span>
                <span class="sd-track"><i style="width:{{ max(1, $v / $maxAge * 100) }}%;background:{{ $loop->index >= 3 ? '#ef4444' : ($loop->index === 2 ? '#f59e0b' : '#a5b4fc') }}"></i></span>
                <span class="v">{{ $m($v) }}</span>
              </a>
            @endforeach
          </div>
        </div>
      </div>

      <div class="sd-g2">
        <div class="sd-c">
          <div class="sd-h">Orders per day <small>value of orders taken (cancelled left out) · click a day</small></div>
          <div class="sd-b">
            @if($trend->isEmpty())<div class="sd-empty">No orders in this period.</div>
            @else
              <div class="sd-trend">@foreach($trend as $t)@php $td = substr((string) $t->d, 0, 10); @endphp<a href="{{ $desk(['tab' => 'all', 'from' => $td, 'to' => $td]) }}" title="{{ $fmtD($t->d) }} · {{ $t->n }} orders · {{ $m($t->v) }} — click to see them"><div style="height:{{ max(1.5, $t->v / $maxT * 100) }}%"></div></a>@endforeach</div>
              <div class="sd-axis"><span>{{ $fmtD($trend->first()->d) }}</span><span>{{ $fmtD($trend->last()->d) }}</span></div>
            @endif
            <div style="margin-top:14px;font-size:.8rem;color:#6b7280">Delivered {{ number_format($pDel, 1) }}%</div>
            <div class="sd-meter"><i style="width:{{ min(100, $pDel) }}%;background:#0ea5e9"></i></div>
            <div style="font-size:.8rem;color:#6b7280">Invoiced {{ number_format($pInv, 1) }}%</div>
            <div class="sd-meter"><i style="width:{{ min(100, $pInv) }}%;background:#10b981"></i></div>
          </div>
        </div>
        <div class="sd-c">
          <div class="sd-h">Customers with most open <small>still to invoice</small></div>
          <table class="sd-t"><tbody>
            @forelse($openByCust as $c)
              @php $cu = $desk(['tab' => 'open', 'customer_id' => $c['id']]); @endphp
              <tr class="go" onclick="location.href='{{ $cu }}'"><td><a class="dl" href="{{ $cu }}">{{ html_entity_decode((string) $c['name'], ENT_QUOTES) }}</a></td><td class="n">{{ $c['n'] }} ord.</td><td class="n"><b>{{ $m($c['v']) }}</b></td></tr>
            @empty
              <tr><td class="sd-empty">No open orders.</td></tr>
            @endforelse
          </tbody></table>
        </div>
      </div>

      <div class="sd-c" style="margin-bottom:12px">
        <div class="sd-h">By salesman <small>orders taken in the period · open orders of all dates · click a figure to see the orders</small></div>
        <div class="table-responsive"><table class="sd-t">
          <thead><tr><th>Salesman</th><th class="n">Orders</th><th class="n">Value</th><th class="n">Closed</th><th class="n">Cancelled</th><th class="n">Open now</th><th class="n">Open value</th></tr></thead>
          <tbody>
          @forelse($bySales as $b)
            @php $bd = fn (array $p) => url('sales-orders') . '?' . http_build_query($p + ['user_id' => $b->user_id]); @endphp
            <tr><td><a href="{{ $qs(['user_id' => $b->user_id]) }}" title="This dashboard for {{ $b->name }}">{{ $b->name ?? '—' }}</a></td>
              <td class="n"><a class="dl" href="{{ $bd(['tab' => 'all'] + $period) }}">{{ number_format($b->n) }}</a></td><td class="n"><a class="dl" href="{{ $bd(['tab' => 'all'] + $period) }}"><b>{{ $m($b->v) }}</b></a></td>
              <td class="n"><a class="dl" href="{{ $bd(['tab' => 'closed'] + $period) }}">{{ number_format($b->closed) }}</a></td>
              <td class="n">@if($b->cancelled)<a class="dl" href="{{ $bd(['tab' => 'cancelled'] + $period) }}">{{ number_format($b->cancelled) }}</a>@else – @endif</td>
              <td class="n"><a class="dl" href="{{ $bd(['tab' => 'open']) }}">{{ number_format($b->open_n) }}</a></td><td class="n"><a class="dl" href="{{ $bd(['tab' => 'open']) }}">{{ $m($b->open_v) }}</a></td></tr>
          @empty
            <tr><td colspan="7" class="sd-empty">No orders in this period.</td></tr>
          @endforelse
          </tbody>
        </table></div>
      </div>

      <div class="sd-c">
        <div class="sd-h">Oldest open orders <small>the {{ $oldest->count() }} waiting longest</small></div>
        <div class="table-responsive"><table class="sd-t">
          <thead><tr><th>SO no</th><th>Date</th><th class="n">Age</th><th>Customer</th><th>Salesman</th><th>Stage</th><th class="n">Still to invoice</th></tr></thead>
          <tbody>
          @forelse($oldest as $o)
            <tr><td><a href="{{ route('sales-orders.show', $o->id) }}"><b>{{ $o->invoice_no }}</b></a></td><td>{{ $fmtD($o->in_date) }}</td>
              <td class="n" style="{{ $o->age > 14 ? 'color:#b91c1c;font-weight:800' : ($o->age > 7 ? 'color:#b45309;font-weight:700' : '') }}">{{ $o->age }} d</td>
              <td>{{ html_entity_decode((string) $o->customer_name, ENT_QUOTES) }}</td><td>{{ $o->user_name ?? '—' }}</td>
              <td><span class="sd-pill" style="background:{{ $stageCol[$o->stage] }}">{{ $stageLbl[$o->stage] }}</span></td>
              <td class="n"><b>{{ $m($o->remaining) }}</b></td></tr>
          @empty
            <tr><td colspan="7" class="sd-empty">No open orders.</td></tr>
          @endforelse
          </tbody>
        </table></div>
      </div>
    </div>
  </div>
</div>
@endsection
