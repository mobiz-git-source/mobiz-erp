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
@endphp
<style>
  .sd { --ln:#e6e8f0; --mu:#6b7280; --ac:#4f46e5; }
  .sd-bar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; margin-bottom:12px; }
  .sd-bar input, .sd-bar select { height:36px; border:1px solid var(--ln); border-radius:8px; padding:0 10px; background:#fff; font-size:.84rem; }
  .sd-kpis { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width:1100px) { .sd-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } }
  @media (max-width:600px) { .sd-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .sd-kpi { background:#fff; border:1px solid var(--ln); border-radius:12px; padding:10px 14px; }
  .sd-kpi span { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mu); }
  .sd-kpi b { font-size:1.25rem; font-variant-numeric:tabular-nums; display:block; }
  .sd-kpi small { color:var(--mu); font-size:.74rem; }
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
          <a class="mz-hb" href="{{ url('sales-order-pending') }}"><i class="mdi mdi-clipboard-plus-outline"></i> To pick</a>
          <a class="mz-hb" href="{{ url('picklist-report') }}"><i class="mdi mdi-clipboard-list-outline"></i> Pick lists</a>
          <a class="mz-hb solid" href="{{ route('sales-order.create') }}"><i class="mdi mdi-plus"></i> New order</a>
        </div>
      </div>
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <form class="sd-bar" method="GET">
        <input type="date" name="from" value="{{ $from }}"> <span class="text-muted">to</span> <input type="date" name="to" value="{{ $to }}">
        <select name="user_id"><option value="">All salesmen</option>@foreach($users as $u)<option value="{{ $u->id }}" {{ $uid === (int) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach</select>
        <button class="mz-btn primary" style="height:36px">Show</button>
        @php $mth = \Carbon\Carbon::today(); @endphp
        <a class="mz-btn" style="height:36px;display:inline-flex;align-items:center" href="?from={{ $mth->copy()->startOfMonth()->toDateString() }}&to={{ $mth->toDateString() }}&user_id={{ $uid ?: '' }}">This month</a>
        <a class="mz-btn" style="height:36px;display:inline-flex;align-items:center" href="?from={{ $mth->copy()->subMonthNoOverflow()->startOfMonth()->toDateString() }}&to={{ $mth->copy()->subMonthNoOverflow()->endOfMonth()->toDateString() }}&user_id={{ $uid ?: '' }}">Last month</a>
        <span class="text-muted" style="margin-left:auto;font-size:.78rem">Figures as of {{ \Carbon\Carbon::parse($built)->format('H:i') }} · <a href="?from={{ $from }}&to={{ $to }}&user_id={{ $uid ?: '' }}&fresh=1">Refresh</a></span>
      </form>

      <div class="sd-kpis">
        <div class="sd-kpi"><span>Orders taken</span><b>{{ number_format($k->n - $k->cancelled) }}</b><small>{{ number_format($k->customers) }} customers</small></div>
        <div class="sd-kpi"><span>Order value</span><b>{{ $m($k->v) }}</b><small>{{ $fmtD($from) }} – {{ $fmtD($to) }}</small></div>
        <div class="sd-kpi"><span>Delivered</span><b>{{ number_format($pDel, 1) }}%</b><small>of ordered quantity</small></div>
        <div class="sd-kpi"><span>Invoiced</span><b>{{ number_format($pInv, 1) }}%</b><small>{{ number_format((int) $lineAgg->full_lines) }} of {{ number_format((int) $lineAgg->n_lines) }} lines in full</small></div>
        <div class="sd-kpi"><span>Cancelled</span><b style="{{ $k->cancelled ? 'color:#b91c1c' : '' }}">{{ number_format($k->cancelled) }}</b><small>{{ $m($k->cancelled_v) }}</small></div>
        <div class="sd-kpi"><span>Open now (all dates)</span><b>{{ number_format($openN) }}</b><small>{{ $m($openV) }} still to invoice</small></div>
      </div>

      <div class="sd-g2">
        <div class="sd-c">
          <div class="sd-h">Open orders by stage <small>value still to invoice · click a stage to act on it</small></div>
          <div class="sd-b">
            @foreach($stages as $key => [$label, $n, $v, $url])
              <a class="sd-stage" href="{{ $url }}">
                <span class="l">{{ $label }}<small>{{ number_format($n) }} order{{ $n === 1 ? '' : 's' }}</small></span>
                <span class="sd-track"><i style="width:{{ max(1, $v / $maxStage * 100) }}%;background:{{ $stageCol[$key] }}"></i></span>
                <span class="v">{{ $m($v) }}</span>
              </a>
            @endforeach
          </div>
        </div>
        <div class="sd-c">
          <div class="sd-h">Age of open orders <small>since the order date</small></div>
          <div class="sd-b">
            @foreach($aging as $label => [$n, $v])
              <div class="sd-stage" style="grid-template-columns:100px 1fr 110px">
                <span class="l">{{ $label }}<small>{{ number_format($n) }} orders</small></span>
                <span class="sd-track"><i style="width:{{ max(1, $v / $maxAge * 100) }}%;background:{{ $loop->index >= 3 ? '#ef4444' : ($loop->index === 2 ? '#f59e0b' : '#a5b4fc') }}"></i></span>
                <span class="v">{{ $m($v) }}</span>
              </div>
            @endforeach
          </div>
        </div>
      </div>

      <div class="sd-g2">
        <div class="sd-c">
          <div class="sd-h">Orders per day <small>value of orders taken (cancelled left out)</small></div>
          <div class="sd-b">
            @if($trend->isEmpty())<div class="sd-empty">No orders in this period.</div>
            @else
              <div class="sd-trend">@foreach($trend as $t)<div style="height:{{ max(1.5, $t->v / $maxT * 100) }}%" title="{{ $fmtD($t->d) }} · {{ $t->n }} orders · {{ $m($t->v) }}"></div>@endforeach</div>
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
              <tr><td>{{ html_entity_decode((string) $c['name'], ENT_QUOTES) }}</td><td class="n">{{ $c['n'] }} ord.</td><td class="n"><b>{{ $m($c['v']) }}</b></td></tr>
            @empty
              <tr><td class="sd-empty">No open orders.</td></tr>
            @endforelse
          </tbody></table>
        </div>
      </div>

      <div class="sd-c" style="margin-bottom:12px">
        <div class="sd-h">By salesman <small>orders taken in the period · open orders of all dates</small></div>
        <div class="table-responsive"><table class="sd-t">
          <thead><tr><th>Salesman</th><th class="n">Orders</th><th class="n">Value</th><th class="n">Closed</th><th class="n">Cancelled</th><th class="n">Open now</th><th class="n">Open value</th></tr></thead>
          <tbody>
          @forelse($bySales as $b)
            <tr><td><a href="?from={{ $from }}&to={{ $to }}&user_id={{ $b->user_id }}">{{ $b->name ?? '—' }}</a></td><td class="n">{{ number_format($b->n) }}</td><td class="n"><b>{{ $m($b->v) }}</b></td>
              <td class="n">{{ number_format($b->closed) }}</td><td class="n">{{ $b->cancelled ? number_format($b->cancelled) : '–' }}</td>
              <td class="n">{{ number_format($b->open_n) }}</td><td class="n">{{ $m($b->open_v) }}</td></tr>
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
            <tr><td><a href="{{ route('van-salesorder.view', $o->id) }}"><b>{{ $o->invoice_no }}</b></a></td><td>{{ $fmtD($o->in_date) }}</td>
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
