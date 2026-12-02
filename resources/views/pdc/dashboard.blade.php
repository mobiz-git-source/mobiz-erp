@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
    .pdc-hero {
        display: flex; flex-wrap: wrap; gap: 20px; align-items: stretch;
        background: linear-gradient(135deg, #0d6efd 0%, #4f8cff 55%, #74a9ff 100%);
        border-radius: 14px; padding: 24px 28px; color: #fff; margin-bottom: 24px;
        box-shadow: 0 8px 24px rgba(13,110,253,0.18);
    }
    .pdc-hero-stat { flex: 1 1 180px; }
    .pdc-hero-label { font-size: 12px; text-transform: uppercase; letter-spacing: .06em; opacity: .85; margin-bottom: 6px; }
    .pdc-hero-value { font-size: 28px; font-weight: 700; line-height: 1.1; }
    .pdc-hero-sub { font-size: 12px; opacity: .8; margin-top: 4px; }
    .pdc-hero-divider { width: 1px; background: rgba(255,255,255,0.25); align-self: stretch; }

    .pdc-kpi-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 28px; }
    .pdc-kpi-tile {
        background: #fff; border-radius: 12px; border: 1px solid #eef0f3;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04); padding: 18px 20px 16px;
        text-decoration: none; color: inherit; display: block; position: relative; overflow: hidden;
        transition: box-shadow .15s ease, transform .15s ease;
    }
    .pdc-kpi-tile:hover { box-shadow: 0 6px 18px rgba(0,0,0,0.10); transform: translateY(-3px); color: inherit; text-decoration: none; }
    .pdc-kpi-tile::before {
        content: ""; position: absolute; top: 0; left: 0; bottom: 0; width: 4px;
    }
    .pdc-kpi-tile.pending::before  { background: #6c757d; }
    .pdc-kpi-tile.cleared::before  { background: #198754; }
    .pdc-kpi-tile.bounced::before  { background: #dc3545; }
    .pdc-kpi-tile.returned::before { background: #fd7e14; }
    .pdc-kpi-tile.due::before      { background: #0d6efd; }
    .pdc-kpi-tile.overdue::before  { background: #c2185b; }

    .pdc-kpi-icon {
        width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center;
        justify-content: center; margin-bottom: 10px;
    }
    .pdc-kpi-tile.pending .pdc-kpi-icon  { background: #f1f3f5; color: #6c757d; }
    .pdc-kpi-tile.cleared .pdc-kpi-icon  { background: #e6f6ec; color: #198754; }
    .pdc-kpi-tile.bounced .pdc-kpi-icon  { background: #fdeaec; color: #dc3545; }
    .pdc-kpi-tile.returned .pdc-kpi-icon { background: #fff2e5; color: #fd7e14; }
    .pdc-kpi-tile.due .pdc-kpi-icon      { background: #e7f0ff; color: #0d6efd; }
    .pdc-kpi-tile.overdue .pdc-kpi-icon  { background: #fde7f0; color: #c2185b; }

    .pdc-kpi-label { font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: #8a94a6; margin-bottom: 4px; font-weight: 600; }
    .pdc-kpi-value { font-size: 24px; font-weight: 700; line-height: 1.15; margin-bottom: 4px; color: #1a2233; }
    .pdc-kpi-amount { font-size: 13px; color: #495057; margin-bottom: 6px; }
    .pdc-kpi-split { font-size: 12px; color: #6c757d; }
    .pdc-kpi-split .r { color: #0d6efd; font-weight: 600; }
    .pdc-kpi-split .p { color: #d63384; font-weight: 600; }

    .pdc-panel {
        background: #fff; border-radius: 12px; border: 1px solid #eef0f3;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04); padding: 22px; margin-bottom: 24px;
    }
    .pdc-panel-title { font-weight: 700; font-size: 15px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; }

    .pdc-bank-row { margin-bottom: 14px; }
    .pdc-bank-row:last-child { margin-bottom: 0; }
    .pdc-bank-name { font-size: 13px; font-weight: 600; color: #343a40; display: flex; justify-content: space-between; margin-bottom: 5px; }
    .pdc-bank-bar-track { background: #f1f3f5; border-radius: 6px; height: 10px; width: 100%; overflow: hidden; display: flex; }
    .pdc-bank-bar-pending { background: #6c757d; height: 100%; }
    .pdc-bank-bar-bounced { background: #dc3545; height: 100%; }
    .pdc-bank-legend { font-size: 11px; color: #8a94a6; margin-top: 4px; }
    .pdc-bank-legend .dot { display: inline-block; width: 8px; height: 8px; border-radius: 2px; margin-right: 4px; }

    .pdc-split-bar-track { display: flex; height: 26px; border-radius: 6px; overflow: hidden; background: #f1f3f5; margin-bottom: 8px; }
    .pdc-split-bar-r { background: #0d6efd; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 11px; font-weight: 600; }
    .pdc-split-bar-p { background: #d63384; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 11px; font-weight: 600; }

    .pdc-activity-item { display: flex; align-items: flex-start; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f1f3f5; }
    .pdc-activity-item:last-child { border-bottom: none; }
    .pdc-activity-dot { width: 8px; height: 8px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; }
    .pdc-activity-dot.cleared { background: #198754; }
    .pdc-activity-dot.bounced { background: #dc3545; }
    .pdc-activity-dot.returned { background: #fd7e14; }
    .pdc-activity-dot.reversed { background: #6610f2; }
    .pdc-activity-main { flex: 1; font-size: 13px; }
    .pdc-activity-meta { font-size: 11px; color: #8a94a6; margin-top: 2px; }

    .pdc-quicklinks a { margin-right: 10px; }
    /* FIX (2026-09-25): same contrast fix as pdc.list -- these badges only
       set `background`, leaving text color to the theme's badge default
       (flat/dark-on-color). Explicit soft-pill colors, kept identical to
       pdc.list's palette so a direction reads the same everywhere. */
    .badge-dir-Receipt, .badge-dir-Payment { font-weight: 600; padding: 0.4em 0.75em; border-radius: 999px; }
    .badge-dir-Receipt { background: #e7f1ff; color: #1d4ed8; }
    .badge-dir-Payment { background: #fce4ef; color: #be185d; }
    /* Small solid-color swatch for the split-bar legend below -- kept
       separate from badge-dir-* (which is a pastel text pill for the
       Recent Activity feed) because a legend dot needs a solid, visible
       color, not a light tint. */
    .pdc-legend-dot { display: inline-block; width: 10px; height: 10px; border-radius: 3px; }
    .pdc-legend-dot.receipt { background: #0d6efd; }
    .pdc-legend-dot.payment { background: #d63384; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>PDC Dashboard</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    {{-- FIX (2026-09-26): this "Open Full List" quicklink and the
                         "Go to PDC List" button at the bottom of the page both went
                         to the exact same place (pdc.index, no state filter) --
                         two links for one destination. Removed this one and kept
                         the bottom button as the single entry point, now defaulting
                         to the Pending tab (see its updated href below) instead of
                         the unfiltered "All" list, since Pending is what most people
                         actually want when they click through from the dashboard. --}}

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
                    @endif

                    {{-- HERO: live portfolio value --}}
                    @php
                        $portfolioTotal = ($portfolio['receipt'] ?? 0) + ($portfolio['payment'] ?? 0);
                        $totalPendingBounced = $kpi['pending']['receipt'] + $kpi['pending']['payment'] + $kpi['bounced']['receipt'] + $kpi['bounced']['payment'];
                    @endphp
                    <div class="pdc-hero">
                        <div class="pdc-hero-stat">
                            <div class="pdc-hero-label">Live PDC Portfolio</div>
                            <div class="pdc-hero-value">{{ number_format($portfolioTotal, $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-hero-sub">Pending + Cleared + Bounced, all cheques currently in play</div>
                        </div>
                        <div class="pdc-hero-divider d-none d-md-block"></div>
                        <div class="pdc-hero-stat">
                            <div class="pdc-hero-label">Receipts (customer cheques)</div>
                            <div class="pdc-hero-value">{{ number_format($portfolio['receipt'] ?? 0, $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-hero-sub">&nbsp;</div>
                        </div>
                        <div class="pdc-hero-divider d-none d-md-block"></div>
                        <div class="pdc-hero-stat">
                            <div class="pdc-hero-label">Payments (cheques to suppliers)</div>
                            <div class="pdc-hero-value">{{ number_format($portfolio['payment'] ?? 0, $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-hero-sub">&nbsp;</div>
                        </div>
                        <div class="pdc-hero-divider d-none d-md-block"></div>
                        <div class="pdc-hero-stat">
                            <div class="pdc-hero-label">Needs Attention</div>
                            <div class="pdc-hero-value">{{ $totalPendingBounced }}</div>
                            <div class="pdc-hero-sub">{{ $kpi['overdue'] }} overdue &middot; {{ $kpi['bounced']['receipt'] + $kpi['bounced']['payment'] }} bounced</div>
                        </div>
                    </div>

                    {{-- KPI TILES --}}
                    <div class="pdc-kpi-row">
                        <a href="{{ route('pdc.index', ['state' => 'pending']) }}" class="pdc-kpi-tile pending">
                            <div class="pdc-kpi-icon">&#8987;</div>
                            <div class="pdc-kpi-label">Pending Presentment</div>
                            <div class="pdc-kpi-value">{{ $kpi['pending']['receipt'] + $kpi['pending']['payment'] }}</div>
                            <div class="pdc-kpi-amount">{{ number_format(($kpi['pending']['receipt_amount'] ?? 0) + ($kpi['pending']['payment_amount'] ?? 0), $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-kpi-split">
                                <span class="r">{{ $kpi['pending']['receipt'] }} Receipts</span> &middot; <span class="p">{{ $kpi['pending']['payment'] }} Payments</span>
                            </div>
                        </a>

                        <a href="{{ route('pdc.index', ['state' => 'cleared']) }}" class="pdc-kpi-tile cleared">
                            <div class="pdc-kpi-icon">&#10003;</div>
                            <div class="pdc-kpi-label">Cleared</div>
                            <div class="pdc-kpi-value">{{ $kpi['cleared']['receipt'] + $kpi['cleared']['payment'] }}</div>
                            <div class="pdc-kpi-amount">{{ number_format(($kpi['cleared']['receipt_amount'] ?? 0) + ($kpi['cleared']['payment_amount'] ?? 0), $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-kpi-split">
                                <span class="r">{{ $kpi['cleared']['receipt'] }} Receipts</span> &middot; <span class="p">{{ $kpi['cleared']['payment'] }} Payments</span> &middot; {{ $kpi['cleared']['this_month'] ?? 0 }} this month
                            </div>
                        </a>

                        <a href="{{ route('pdc.index', ['state' => 'bounced']) }}" class="pdc-kpi-tile bounced">
                            <div class="pdc-kpi-icon">&#9888;</div>
                            <div class="pdc-kpi-label">Bounced &mdash; Awaiting Decision</div>
                            <div class="pdc-kpi-value">{{ $kpi['bounced']['receipt'] + $kpi['bounced']['payment'] }}</div>
                            <div class="pdc-kpi-amount">{{ number_format(($kpi['bounced']['receipt_amount'] ?? 0) + ($kpi['bounced']['payment_amount'] ?? 0), $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-kpi-split">
                                <span class="r">{{ $kpi['bounced']['receipt'] }} Receipts</span> &middot; <span class="p">{{ $kpi['bounced']['payment'] }} Payments</span>
                            </div>
                        </a>

                        <a href="{{ route('pdc.index', ['state' => 'returned']) }}" class="pdc-kpi-tile returned">
                            <div class="pdc-kpi-icon">&#8617;</div>
                            <div class="pdc-kpi-label">Returned This Month</div>
                            <div class="pdc-kpi-value">{{ $kpi['returned_this_month']['receipt'] + $kpi['returned_this_month']['payment'] }}</div>
                            <div class="pdc-kpi-amount">&nbsp;</div>
                            <div class="pdc-kpi-split">
                                <span class="r">{{ $kpi['returned_this_month']['receipt'] }} Receipts</span> &middot; <span class="p">{{ $kpi['returned_this_month']['payment'] }} Payments</span>
                            </div>
                        </a>

                        {{-- FIX (2026-10-01): due/overdue tiles now open only the rows they count. --}}
                        <a href="{{ route('pdc.index', ['state' => 'pending', 'due' => 'week']) }}" class="pdc-kpi-tile due">
                            <div class="pdc-kpi-icon">&#128197;</div>
                            <div class="pdc-kpi-label">Due This Week</div>
                            <div class="pdc-kpi-value">{{ $kpi['due_this_week'] }}</div>
                            <div class="pdc-kpi-amount">{{ number_format($kpi['due_this_week_amount'] ?? 0, $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-kpi-split">pending, cheque date within 7 days</div>
                        </a>

                        <a href="{{ route('pdc.index', ['state' => 'pending', 'due' => 'overdue']) }}" class="pdc-kpi-tile overdue">
                            <div class="pdc-kpi-icon">&#128680;</div>
                            <div class="pdc-kpi-label">Overdue &amp; Still Pending</div>
                            <div class="pdc-kpi-value">{{ $kpi['overdue'] }}</div>
                            <div class="pdc-kpi-amount">{{ number_format($kpi['overdue_amount'] ?? 0, $currencyDecimals ?? 2) }}</div>
                            <div class="pdc-kpi-split">cheque date already passed, never presented</div>
                        </a>
                    </div>

                    <div class="row">
                        {{-- BANK EXPOSURE --}}
                        <div class="col-lg-7">
                            <div class="pdc-panel">
                                <div class="pdc-panel-title">
                                    <span>Bank Exposure</span>
                                    <span class="pdc-bank-legend">
                                        <span class="dot" style="background:#6c757d;"></span>Pending
                                        &nbsp;&nbsp;<span class="dot" style="background:#dc3545;"></span>Bounced
                                    </span>
                                </div>
                                @if ($bankExposure->isEmpty())
                                    <p class="text-muted mb-0">No pending or bounced PDCs in the system right now.</p>
                                @else
                                    @php $maxTotal = $bankExposure->map(fn($b) => $b['pending'] + $b['bounced'])->max() ?: 1; @endphp
                                    @foreach ($bankExposure as $bankId => $amounts)
                                        @php
                                            $pendingPct = ($amounts['pending'] / $maxTotal) * 100;
                                            $bouncedPct = ($amounts['bounced'] / $maxTotal) * 100;
                                        @endphp
                                        <div class="pdc-bank-row">
                                            <div class="pdc-bank-name">
                                                <span>{{ $bankNames[$bankId] ?? ('Bank #' . $bankId) }}</span>
                                                <span>{{ number_format($amounts['pending'] + $amounts['bounced'], $currencyDecimals ?? 2) }}</span>
                                            </div>
                                            <div class="pdc-bank-bar-track">
                                                <div class="pdc-bank-bar-pending" style="width: {{ $pendingPct }}%"></div>
                                                <div class="pdc-bank-bar-bounced" style="width: {{ $bouncedPct }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>

                            <div class="pdc-panel">
                                <div class="pdc-panel-title"><span>Receipts vs Payments (live portfolio)</span></div>
                                @php
                                    $rPct = $portfolioTotal > 0 ? ($portfolio['receipt'] / $portfolioTotal) * 100 : 50;
                                    $pPct = 100 - $rPct;
                                @endphp
                                <div class="pdc-split-bar-track">
                                    <div class="pdc-split-bar-r" style="width: {{ $rPct }}%">{{ $rPct >= 12 ? round($rPct) . '%' : '' }}</div>
                                    <div class="pdc-split-bar-p" style="width: {{ $pPct }}%">{{ $pPct >= 12 ? round($pPct) . '%' : '' }}</div>
                                </div>
                                <div class="d-flex justify-content-between" style="font-size:12px; color:#6c757d;">
                                    <span><span class="pdc-legend-dot receipt"></span> Receipts: {{ number_format($portfolio['receipt'] ?? 0, $currencyDecimals ?? 2) }}</span>
                                    <span><span class="pdc-legend-dot payment"></span> Payments: {{ number_format($portfolio['payment'] ?? 0, $currencyDecimals ?? 2) }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- RECENT ACTIVITY --}}
                        <div class="col-lg-5">
                            <div class="pdc-panel">
                                <div class="pdc-panel-title"><span>Recent Activity</span></div>
                                @if ($recentEvents->isEmpty())
                                    <p class="text-muted mb-0">No clear/bounce/return actions recorded yet.</p>
                                @else
                                    @foreach ($recentEvents as $ev)
                                        <div class="pdc-activity-item">
                                            <div class="pdc-activity-dot {{ $ev['event_type'] }}"></div>
                                            <div class="pdc-activity-main">
                                                <a href="javascript:void(0)" onclick="window.location='{{ route('pdc.index') }}'">{{ $ev['reference_no'] }}</a>
                                                <span class="badge badge-dir-{{ $ev['direction'] }}">{{ $ev['direction'] }}</span>
                                                marked <strong>{{ ucfirst($ev['event_type']) }}</strong>
                                                @if ($ev['amount'])&mdash; {{ number_format($ev['amount'], $currencyDecimals ?? 2) }}@endif
                                                <div class="pdc-activity-meta">
                                                    {{ $ev['event_date'] }}
                                                    @if ($ev['by']) &middot; by {{ $ev['by'] }} @endif
                                                    @if ($ev['reason']) &middot; {{ $ev['reason'] }} @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('pdc.index', ['state' => 'pending']) }}" class="btn btn-primary">Go to PDC List &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
