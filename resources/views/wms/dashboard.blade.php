@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $n = fn ($v, $p = 0) => number_format((float) $v, $p);
  $stock = $d['stock'] ?? null; $bins = $d['bins'] ?? null; $boe = $d['boe'] ?? null; $bill = $d['billing'] ?? null;
  $trend = $d['trend'] ?? []; $tMax = max(1, collect($trend)->flatMap(fn ($t) => [$t['in'], $t['out']])->max() ?: 1);
  $age = $d['ageing'] ?? collect(); $aMax = max(1, collect($age)->max() ?: 1);
  $regime = \App\Http\Controllers\WmsController::WMS_REGIMES[$settings->regime] ?? $settings->regime;
@endphp
<style>
  .wd-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:14px; }
  @media (max-width:1100px) { .wd-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  @media (max-width:560px) { .wd-grid { grid-template-columns:1fr; } }
  .wd-flow { background:#fff; border:1px solid var(--line); border-radius:12px; padding:14px; text-decoration:none !important; color:inherit; display:block; transition:border-color .15s, transform .15s; }
  .wd-flow:hover { border-color:var(--accent); transform:translateY(-1px); }
  .wd-flow .wd-fh { display:flex; align-items:center; justify-content:space-between; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .wd-flow .wd-fh i { font-size:1.15rem; color:var(--accent); }
  .wd-flow .wd-fv { font-size:1.7rem; font-weight:800; color:var(--ink); margin:6px 0 2px; font-variant-numeric:tabular-nums; }
  .wd-flow .wd-fs { font-size:.76rem; color:var(--muted); }
  .wd-two { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(0,1fr); gap:14px; margin-bottom:14px; }
  @media (max-width:980px) { .wd-two { grid-template-columns:1fr; } }
  .wd-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:14px 16px; min-width:0; }
  .wd-card h3 { font-size:.86rem; font-weight:800; margin:0 0 12px; display:flex; justify-content:space-between; align-items:center; gap:8px; }
  .wd-card h3 a { font-size:.74rem; font-weight:600; color:var(--accent); }
  .wd-trend { display:flex; align-items:flex-end; gap:6px; height:170px; padding-top:6px; }
  .wd-trend .wd-tc { flex:1; display:flex; flex-direction:column; align-items:center; gap:4px; min-width:0; height:100%; }
  .wd-trend .wd-tbars { flex:1; width:100%; display:flex; align-items:flex-end; justify-content:center; gap:2px; }
  .wd-trend .wd-tb { width:42%; max-width:14px; border-radius:4px 4px 0 0; min-height:2px; }
  .wd-trend .wd-tb.wd-in { background:var(--accent); } .wd-trend .wd-tb.wd-out { background:#f59e0b; }
  .wd-trend .wd-tl { font-size:.6rem; color:var(--muted); white-space:nowrap; }
  .wd-leg { display:flex; gap:14px; font-size:.72rem; color:var(--muted); margin-top:8px; }
  .wd-leg i { display:inline-block; width:9px; height:9px; border-radius:2px; margin-right:5px; vertical-align:middle; }
  .wd-hb { display:grid; grid-template-columns:70px 1fr 70px; gap:8px; align-items:center; font-size:.78rem; margin-bottom:8px; }
  .wd-hb .wd-hbt { height:10px; background:#f1f3f9; border-radius:6px; overflow:hidden; } .wd-hb .wd-hbt span { display:block; height:100%; background:var(--accent); border-radius:6px; }
  .wd-hb .wd-hbq { text-align:right; font-variant-numeric:tabular-nums; font-weight:700; }
  .wd-meter { height:12px; background:#f1f3f9; border-radius:8px; overflow:hidden; margin:8px 0 6px; } .wd-meter span { display:block; height:100%; background:linear-gradient(90deg,var(--accent),#7c3aed); }
  .wd-list { list-style:none; margin:0; padding:0; } .wd-list li { display:flex; justify-content:space-between; gap:8px; padding:7px 0; border-bottom:1px dashed var(--line); font-size:.8rem; }
  .wd-list li:last-child { border-bottom:0; } .wd-list .wd-lm { color:var(--muted); font-size:.74rem; white-space:nowrap; }
  .wd-tasks { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
  @media (max-width:1100px) { .wd-tasks { grid-template-columns:repeat(2,minmax(0,1fr)); } } @media (max-width:560px) { .wd-tasks { grid-template-columns:1fr; } }
  .wd-empty { font-size:.78rem; color:var(--muted); padding:6px 0; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Warehouse dashboard</h1><p>{{ $regime }}{{ $settings->zone_name ? ' · ' . $settings->zone_name : '' }} · {{ sys_date(now()) }}</p></div>
        <div class="mz-right">
          <a href="{{ route('asn.create') }}" class="mz-hb"><i class="mdi mdi-plus"></i> ASN</a>
          <a href="{{ route('outbound.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> Outbound</a>
        </div>
      </div>
      @include('wms.partials-nav')

      <div class="wd-grid">
        <a class="wd-flow" href="{{ route('asn.index') }}"><div class="wd-fh">Inbound <i class="mdi mdi-download"></i></div>
          <div class="wd-fv">{{ $n($d['asn_open'] ?? 0) }}</div><div class="wd-fs">ASNs open · {{ $n($d['receive_pending'] ?? 0) }} waiting put away</div></a>
        <a class="wd-flow" href="{{ route('outbound.index') }}"><div class="wd-fh">Outbound <i class="mdi mdi-upload"></i></div>
          <div class="wd-fv">{{ $n(($d['outbound_no_picklist'] ?? 0) + ($d['picking_open'] ?? 0)) }}</div><div class="wd-fs">{{ $n($d['outbound_no_picklist'] ?? 0) }} need picklist · {{ $n($d['picking_open'] ?? 0) }} picking</div></a>
        <a class="wd-flow" href="{{ route('delivery.index') }}"><div class="wd-fh">Delivery <i class="mdi mdi-truck"></i></div>
          <div class="wd-fv">{{ $n($d['delivery_pending'] ?? 0) }}</div><div class="wd-fs">pending · {{ $n($d['delivered_today'] ?? 0) }} delivered today</div></a>
        <a class="wd-flow" href="{{ route('wms.report', 'stock') }}"><div class="wd-fh">Stock on hand <i class="mdi mdi-warehouse"></i></div>
          <div class="wd-fv">{{ $stock ? $n($stock['onhand']) : '—' }}</div><div class="wd-fs">{{ $stock ? $n($stock['items']) . ' items · ' . $n($stock['booked']) . ' reserved' : 'not available' }}</div></a>
      </div>

      <div class="wd-two">
        <div class="wd-card">
          <h3>Last 14 days <a href="{{ route('wms.report', 'movement') }}?from={{ now()->subDays(13)->toDateString() }}">Movement report →</a></h3>
          @if($trend)
            <div class="wd-trend">
              @foreach($trend as $t)
                <div class="wd-tc" title="{{ $t['d'] }} — in {{ $n($t['in']) }}, out {{ $n($t['out']) }}">
                  <div class="wd-tbars"><span class="wd-tb wd-in" style="height:{{ round($t['in'] / $tMax * 100, 1) }}%"></span><span class="wd-tb wd-out" style="height:{{ round($t['out'] / $tMax * 100, 1) }}%"></span></div>
                  <span class="wd-tl">{{ \Illuminate\Support\Str::before($t['d'], ' ') }}</span>
                </div>
              @endforeach
            </div>
            <div class="wd-leg"><span><i style="background:var(--accent)"></i>Put away (qty)</span><span><i style="background:#f59e0b"></i>Picked out (qty)</span></div>
          @else <div class="wd-empty">No movement data.</div> @endif
        </div>

        <div class="wd-card">
          <h3>Bin occupancy <a href="{{ route('wms.report', 'occupancy') }}">Bins →</a></h3>
          @if($bins && $bins['total'])
            @php $pct = round($bins['used'] / $bins['total'] * 100); @endphp
            <div style="font-size:1.6rem;font-weight:800">{{ $pct }}%</div>
            <div class="wd-meter"><span style="width:{{ min(100, $pct) }}%"></span></div>
            <div class="wd-fs" style="font-size:.78rem;color:var(--muted)">{{ $n($bins['used']) }} of {{ $n($bins['total']) }} bins hold stock · {{ $n($bins['total'] - $bins['used']) }} free</div>
          @else <div class="wd-empty">No bins set up.</div> @endif
          <h3 style="margin-top:18px">Stock ageing (days) <a href="{{ route('wms.report', 'ageing') }}">Ageing →</a></h3>
          @forelse($age as $k => $v)
            <div class="wd-hb"><span>{{ $k }}</span><span class="wd-hbt"><span style="width:{{ round($v / $aMax * 100, 1) }}%"></span></span><span class="wd-hbq">{{ $n($v) }}</span></div>
          @empty <div class="wd-empty">No stock.</div> @endforelse
        </div>
      </div>

      <div class="wd-two">
        <div class="wd-card">
          <h3>Top customers by stock <a href="{{ route('wms.report', 'stock') }}">Stock report →</a></h3>
          @if(!empty($d['by_customer']) && count($d['by_customer']))
            <table class="mz-tbl"><thead><tr><th>Customer</th><th class="n">Items</th><th class="n">Qty on hand</th></tr></thead><tbody>
              @foreach($d['by_customer'] as $c)<tr><td>{{ $c->name ?: '—' }}</td><td class="n">{{ $n($c->items) }}</td><td class="n"><b>{{ $n($c->qty) }}</b></td></tr>@endforeach
            </tbody></table>
          @else <div class="wd-empty">No stock held.</div> @endif
        </div>
        <div class="wd-card">
          <h3>Customs <a href="{{ route('wms.boe.index') }}">Bills of Entry →</a></h3>
          @if($boe)
            <div style="display:flex;gap:18px;margin-bottom:10px">
              <div><div style="font-size:1.4rem;font-weight:800">{{ $n($boe['open']) }}</div><div style="font-size:.74rem;color:var(--muted)">open BoEs</div></div>
              <div><div style="font-size:1.4rem;font-weight:800;color:{{ $boe['expired'] ? '#b91c1c' : 'inherit' }}">{{ $n($boe['expired']) }}</div><div style="font-size:.74rem;color:var(--muted)">past validity</div></div>
            </div>
            <ul class="wd-list">
              @forelse($boe['soon'] as $b)
                <li><a class="lnk" href="{{ route('wms.boe.show', $b->id) }}" style="color:var(--accent);font-weight:700">{{ $b->boe_no }}</a><span class="wd-lm">ends {{ sys_date($b->valid_until) }}</span></li>
              @empty <li class="wd-empty">Nothing expiring in the next {{ (int) $settings->alert_days }} days.</li> @endforelse
            </ul>
          @else <div class="wd-empty">Run the WMS customs SQL to enable the BoE register.</div> @endif
          @if($bill)
            <h3 style="margin-top:16px">Billing <a href="{{ route('job-order.index') }}">Job orders →</a></h3>
            <ul class="wd-list"><li>Unbilled job orders<b>{{ number_format($bill['unbilled'], $dec) }}</b></li><li>Invoiced this month<b>{{ number_format($bill['month'], $dec) }}</b></li></ul>
          @endif
        </div>
      </div>

      <div class="wd-card">
        <h3>Waiting on the floor</h3>
        <div class="wd-tasks">
          @foreach(($d['tasks'] ?? []) as $title => $list)
            <div>
              <div style="font-size:.72rem;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--muted);margin-bottom:4px">{{ $title }}</div>
              <ul class="wd-list">
                @forelse($list as $t)<li><a href="{{ $t['url'] }}" style="color:var(--accent);font-weight:700">{{ $t['no'] ?: '—' }}</a><span class="wd-lm">{{ $t['when'] ? \Carbon\Carbon::parse($t['when'])->diffForHumans() : '' }}</span></li>
                @empty <li class="wd-empty">All clear</li> @endforelse
              </ul>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
