@extends('layouts.layout')
@section('content')
{{-- (2026-12-02) Mobiz look (partials.mz-style tokens): indigo title bar, white tiles with soft status colours,
     cards for bank exposure / receipts vs payments / recent activity. Same data and links as before. --}}
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $portfolioTotal = ($portfolio['receipt'] ?? 0) + ($portfolio['payment'] ?? 0);
    $bouncedCount = $kpi['bounced']['receipt'] + $kpi['bounced']['payment'];
    $totalPendingBounced = $kpi['pending']['receipt'] + $kpi['pending']['payment'] + $bouncedCount;
    $tiles = [
        ['key' => 'pending',  'icon' => 'mdi-timer-sand',            'label' => 'Pending presentment', 'href' => route('pdc.index', ['state' => 'pending']),
         'value' => $kpi['pending']['receipt'] + $kpi['pending']['payment'], 'amount' => ($kpi['pending']['receipt_amount'] ?? 0) + ($kpi['pending']['payment_amount'] ?? 0),
         'split' => [$kpi['pending']['receipt'], $kpi['pending']['payment']], 'note' => null],
        ['key' => 'cleared',  'icon' => 'mdi-check-circle-outline',  'label' => 'Cleared', 'href' => route('pdc.index', ['state' => 'cleared']),
         'value' => $kpi['cleared']['receipt'] + $kpi['cleared']['payment'], 'amount' => ($kpi['cleared']['receipt_amount'] ?? 0) + ($kpi['cleared']['payment_amount'] ?? 0),
         'split' => [$kpi['cleared']['receipt'], $kpi['cleared']['payment']], 'note' => ($kpi['cleared']['this_month'] ?? 0) . ' this month'],
        ['key' => 'bounced',  'icon' => 'mdi-alert-circle-outline',  'label' => 'Bounced, awaiting decision', 'href' => route('pdc.index', ['state' => 'bounced']),
         'value' => $bouncedCount, 'amount' => ($kpi['bounced']['receipt_amount'] ?? 0) + ($kpi['bounced']['payment_amount'] ?? 0),
         'split' => [$kpi['bounced']['receipt'], $kpi['bounced']['payment']], 'note' => null],
        ['key' => 'returned', 'icon' => 'mdi-keyboard-return',       'label' => 'Returned this month', 'href' => route('pdc.index', ['state' => 'returned']),
         'value' => $kpi['returned_this_month']['receipt'] + $kpi['returned_this_month']['payment'], 'amount' => null,
         'split' => [$kpi['returned_this_month']['receipt'], $kpi['returned_this_month']['payment']], 'note' => null],
        ['key' => 'due',      'icon' => 'mdi-calendar-clock',        'label' => 'Due this week', 'href' => route('pdc.index', ['state' => 'pending', 'due' => 'week']),
         'value' => $kpi['due_this_week'], 'amount' => $kpi['due_this_week_amount'] ?? 0, 'split' => null, 'note' => 'pending, cheque date within 7 days'],
        ['key' => 'overdue',  'icon' => 'mdi-calendar-alert',        'label' => 'Past cheque date, still pending', 'href' => route('pdc.index', ['state' => 'pending', 'due' => 'overdue']),
         'value' => $kpi['overdue'], 'amount' => $kpi['overdue_amount'] ?? 0, 'split' => null, 'note' => 'never presented'],
    ];
    $rPct = $portfolioTotal > 0 ? (($portfolio['receipt'] ?? 0) / $portfolioTotal) * 100 : 50;
    $pPct = 100 - $rPct;
@endphp
<style>
  .pdd { --pdd-rc:var(--mz-accent); --pdd-py:#a5b4fc; }
  .pdd-sum { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 900px) { .pdd-sum { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .pdd-sum .mz-kpi b { font-size:1.2rem; }
  .pdd-sum .mz-kpi.hi { background:#eef2ff; border-color:#e0e7ff; } .pdd-sum .mz-kpi.hi b { color:#3730a3; }
  .pdd-sum .mz-kpi.bad b { color:var(--bad); }

  .pdd-tiles { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 900px) { .pdd-tiles { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 560px) { .pdd-tiles { grid-template-columns:minmax(0, 1fr); } }
  .pdd-tile { display:flex; gap:11px; align-items:flex-start; background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 13px;
              color:var(--ink) !important; transition:border-color .12s, box-shadow .12s; }
  .pdd-tile:hover { border-color:#c7d2fe; box-shadow:0 6px 18px -10px rgba(55,48,163,.35); }
  .pdd-ic { flex:none; width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:19px; }
  .pdd-tile .pdd-tx { min-width:0; flex:1; }
  .pdd-tile .pdd-tx > span { display:block; }
  .pdd-tile .pdd-lb { display:block; font-size:.64rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .pdd-tile .pdd-vl { display:flex !important; display:flex; align-items:baseline; gap:8px; margin-top:2px; }
  .pdd-tile .pdd-vl b { font-size:1.2rem; line-height:1.2; }
  .pdd-tile .pdd-vl small { font-size:.8rem; color:#374151; font-weight:600; }
  .pdd-tile .pdd-sb { font-size:.72rem; color:var(--muted); margin-top:3px; }
  .pdd-tile .pdd-sb .pdd-r { color:#3730a3; font-weight:700; } .pdd-tile .pdd-sb .pdd-p { color:#6366f1; font-weight:700; }
  .pdd-tile.pending .pdd-ic  { background:var(--mz-info-soft); color:var(--mz-info); }
  .pdd-tile.cleared .pdd-ic  { background:var(--good-soft); color:var(--good); }
  .pdd-tile.bounced .pdd-ic  { background:var(--bad-soft); color:var(--bad); }
  .pdd-tile.returned .pdd-ic { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .pdd-tile.due .pdd-ic      { background:var(--amber-soft); color:var(--amber); }
  .pdd-tile.overdue .pdd-ic  { background:var(--bad-soft); color:var(--bad); }
  .pdd-tile.bounced .pdd-vl b, .pdd-tile.overdue .pdd-vl b { color:var(--bad); }
  .pdd-tile.zero { opacity:.7; }

  .pdd-grid { display:grid; grid-template-columns:minmax(0, 7fr) minmax(0, 5fr); gap:10px; align-items:start; }
  @media (max-width: 991px) { .pdd-grid { grid-template-columns:minmax(0, 1fr); } }
  .pdd-grid .mz-card { margin-bottom:10px; overflow:hidden; }
  .pdd-body { padding:12px 14px; }
  .pdd-leg { display:inline-flex; align-items:center; gap:12px; font-size:.72rem; color:var(--muted); font-weight:600; }
  .pdd-dot { display:inline-block; width:9px; height:9px; border-radius:3px; margin-right:5px; vertical-align:-1px; }
  .pdd-bank { margin-bottom:12px; } .pdd-bank:last-child { margin-bottom:0; }
  .pdd-bank .pdd-bh { display:flex; justify-content:space-between; gap:10px; font-size:.82rem; font-weight:700; margin-bottom:5px; }
  .pdd-bank .pdd-bh span:last-child { font-variant-numeric:tabular-nums; white-space:nowrap; }
  .pdd-track { display:flex; height:9px; border-radius:6px; overflow:hidden; background:#f1f2f7; }
  .pdd-track .pdd-pe { background:var(--mz-info); } .pdd-track .pdd-bo { background:var(--bad); }
  .pdd-split { display:flex; height:28px; border-radius:8px; overflow:hidden; background:#f1f2f7; margin-bottom:8px; }
  .pdd-split div { display:flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:800; }
  .pdd-split .pdd-rc { background:var(--pdd-rc); color:#fff; } .pdd-split .pdd-py { background:var(--pdd-py); color:#312e81; }
  .pdd-split-l { display:flex; justify-content:space-between; flex-wrap:wrap; gap:6px; font-size:.78rem; color:#374151; }
  .pdd-split-l b { font-variant-numeric:tabular-nums; }

  .pdd-ev { display:flex; gap:10px; padding:9px 14px; border-bottom:1px solid #f1f2f6; font-size:.82rem; }
  .pdd-ev:last-child { border-bottom:0; }
  .pdd-ev .pdd-evd { flex:none; width:8px; height:8px; border-radius:50%; margin-top:6px; background:var(--mz-neutral); }
  .pdd-ev .pdd-evd.cleared { background:var(--good); } .pdd-ev .pdd-evd.bounced { background:var(--bad); }
  .pdd-ev .pdd-evd.returned { background:var(--mz-neutral); } .pdd-ev .pdd-evd.reversed { background:var(--amber); }
  .pdd-ev .pdd-evm { flex:1; min-width:0; line-height:1.4; }
  .pdd-ev .pdd-ref { color:var(--accent) !important; font-weight:700; }
  .pdd-ev .pdd-ref:hover { text-decoration:underline; }
  .pdd-ev .pdd-amt { font-weight:700; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .pdd-ev .pdd-meta { font-size:.72rem; color:var(--muted); margin-top:1px; overflow-wrap:anywhere; }
  .pill.d-Receipt { background:#eef0ff; color:#3730a3; } .pill.d-Payment { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .pill.e-cleared { background:var(--good-soft); color:var(--good); } .pill.e-bounced { background:var(--bad-soft); color:var(--bad); }
  .pill.e-returned { background:var(--mz-neutral-soft); color:var(--mz-neutral); } .pill.e-reversed { background:var(--amber-soft); color:var(--amber); }
  .pdd-empty { padding:20px 14px; color:var(--muted); font-size:.82rem; text-align:center; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pdd">
      <div class="mz-hero">
        <div>
          <h1>PDC dashboard</h1>
          <p>Post-dated cheques received from customers and issued to suppliers</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('pdc.index', ['state' => 'pending']) }}" class="mz-hb solid"><i class="mdi mdi-format-list-bulleted"></i> PDC list</a>
        </div>
      </div>

      @if (session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if (session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      {{-- the live portfolio --}}
      <div class="pdd-sum">
        <div class="mz-kpi hi"><span>Live portfolio</span><b>{{ $m($portfolioTotal) }}</b><small>pending, cleared and bounced cheques in play</small></div>
        <div class="mz-kpi"><span>Receipts</span><b>{{ $m($portfolio['receipt'] ?? 0) }}</b><small>cheques from customers</small></div>
        <div class="mz-kpi"><span>Payments</span><b>{{ $m($portfolio['payment'] ?? 0) }}</b><small>cheques to suppliers</small></div>
        <div class="mz-kpi {{ ($kpi['overdue'] || $bouncedCount) ? 'bad' : '' }}"><span>Needs attention</span><b>{{ $totalPendingBounced }}</b><small>{{ $kpi['overdue'] }} past date · {{ $bouncedCount }} bounced</small></div>
      </div>

      {{-- by state: each tile opens the list with only those cheques --}}
      <div class="pdd-tiles">
        @foreach ($tiles as $t)
          <a href="{{ $t['href'] }}" class="pdd-tile {{ $t['key'] }} {{ $t['value'] ? '' : 'zero' }}">
            <span class="pdd-ic"><i class="mdi {{ $t['icon'] }}"></i></span>
            <span class="pdd-tx">
              <span class="pdd-lb">{{ $t['label'] }}</span>
              <span class="pdd-vl"><b>{{ $t['value'] }}</b>@if ($t['amount'] !== null)<small>{{ $m($t['amount']) }}</small>@endif</span>
              <span class="pdd-sb">
                @if ($t['split'])<span class="pdd-r">{{ $t['split'][0] }} {{ $t['split'][0] == 1 ? 'receipt' : 'receipts' }}</span> · <span class="pdd-p">{{ $t['split'][1] }} {{ $t['split'][1] == 1 ? 'payment' : 'payments' }}</span>@endif
                @if ($t['split'] && $t['note']) · @endif{{ $t['note'] }}
              </span>
            </span>
          </a>
        @endforeach
      </div>

      <div class="pdd-grid">
        <div>
          <div class="mz-card">
            <div class="mz-card-h">
              <h3>Bank exposure</h3>
              <span class="pdd-leg"><span><span class="pdd-dot" style="background:var(--mz-info)"></span>Pending</span><span><span class="pdd-dot" style="background:var(--bad)"></span>Bounced</span></span>
            </div>
            <div class="pdd-body">
              @if ($bankExposure->isEmpty())
                <div class="pdd-empty" style="padding:8px 0">No pending or bounced cheques right now.</div>
              @else
                @php $maxTotal = $bankExposure->map(fn ($b) => $b['pending'] + $b['bounced'])->max() ?: 1; @endphp
                @foreach ($bankExposure as $bankId => $amounts)
                  <div class="pdd-bank">
                    <div class="pdd-bh"><span>{{ $bankNames[$bankId] ?? ('Bank #' . $bankId) }}</span><span>{{ $m($amounts['pending'] + $amounts['bounced']) }}</span></div>
                    <div class="pdd-track" title="Pending {{ $m($amounts['pending']) }} · Bounced {{ $m($amounts['bounced']) }}">
                      <div class="pdd-pe" style="width: {{ ($amounts['pending'] / $maxTotal) * 100 }}%"></div>
                      <div class="pdd-bo" style="width: {{ ($amounts['bounced'] / $maxTotal) * 100 }}%"></div>
                    </div>
                  </div>
                @endforeach
              @endif
            </div>
          </div>

          <div class="mz-card">
            <div class="mz-card-h"><h3>Receipts vs payments</h3><small>live portfolio</small></div>
            <div class="pdd-body">
              <div class="pdd-split">
                <div class="pdd-rc" style="width: {{ $rPct }}%">{{ $rPct >= 12 ? round($rPct) . '%' : '' }}</div>
                <div class="pdd-py" style="width: {{ $pPct }}%">{{ $pPct >= 12 ? round($pPct) . '%' : '' }}</div>
              </div>
              <div class="pdd-split-l">
                <span><span class="pdd-dot" style="background:var(--pdd-rc)"></span>Receipts <b>{{ $m($portfolio['receipt'] ?? 0) }}</b></span>
                <span><span class="pdd-dot" style="background:var(--pdd-py)"></span>Payments <b>{{ $m($portfolio['payment'] ?? 0) }}</b></span>
              </div>
            </div>
          </div>
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Recent activity</h3><a href="{{ route('pdc.index') }}" class="mz-btn">All cheques</a></div>
          @if ($recentEvents->isEmpty())
            <div class="pdd-empty">No cheque cleared, bounced or returned yet.</div>
          @else
            @foreach ($recentEvents as $ev)
              <div class="pdd-ev">
                <span class="pdd-evd {{ $ev['event_type'] }}"></span>
                <div class="pdd-evm">
                  <a class="pdd-ref" href="{{ route('pdc.index', ['doc_search' => $ev['reference_no']]) }}">{{ $ev['reference_no'] }}</a>
                  <span class="pill d-{{ $ev['direction'] }}">{{ $ev['direction'] }}</span>
                  <span class="pill e-{{ $ev['event_type'] }}">{{ ucfirst($ev['event_type']) }}</span>
                  @if ($ev['amount'])<span class="pdd-amt">{{ $m($ev['amount']) }}</span>@endif
                  <div class="pdd-meta">
                    {{ $ev['event_date'] }}@if ($ev['by']) · by {{ $ev['by'] }}@endif @if ($ev['reason']) · {{ $ev['reason'] }}@endif
                  </div>
                </div>
              </div>
            @endforeach
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
