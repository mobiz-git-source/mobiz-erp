@extends('layouts.layout')
@section('content')
<style>
/* ═══════════ Production dashboard (scoped to .pd) ═══════════ */
.pd {
    --pd-accent: #4b49ac;
    --pd-accent-soft: #eeedfb;
    --pd-line: #eceef4;
    --pd-border: #e3e6ee;
    --pd-text: #1f2937;
    --pd-muted: #6b7280;
    --pd-faint: #9ca3af;
    --pd-surface: #ffffff;
    --pd-bg: #f6f7fb;
    --st-confirmed: #15803d;
    --st-pending: #2563eb;
    --st-awaiting: #d97706;
    --st-cancelled: #dc2626;
    color: var(--pd-text);
    font-size: 13px;
    padding: 24px 28px 32px;
}
@media (max-width: 767px) { .pd { padding: 16px; } }
.pd * { box-sizing: border-box; }

/* Header + filters */
.pd-head { display: flex; flex-direction: column; gap: 16px; margin-bottom: 20px; }
.pd-title h4 { margin: 0 0 4px; font-size: 22px; font-weight: 700; line-height: 1.3; color: var(--pd-text); }
.pd-title p { margin: 0; color: var(--pd-muted); font-size: 12px; line-height: 1.5; }
.pd-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; background: var(--pd-surface); border: 1px solid var(--pd-line); border-radius: 10px; padding: 12px 14px; }
.pd-quick { margin-left: auto; align-self: flex-end; }
.pd-filters label { display: block; font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--pd-muted); margin: 0 0 4px; }
.pd-filters .form-control { height: 34px !important; padding: 4px 10px !important; font-size: 13px; border: 1px solid var(--pd-border) !important; border-radius: 6px !important; min-width: 140px; box-shadow: none !important; }
.pd-filters .form-control:focus { border-color: var(--pd-accent) !important; }
.pd .pd-filters input.form-control,
.pd .pd-filters select.form-control {
    box-sizing: border-box !important;
    height: 34px !important;
    min-height: 34px !important;
    max-height: 34px !important;
    line-height: 1.4 !important;
    padding: 4px 10px !important;
    border: 1px solid var(--pd-border) !important;
    border-radius: 6px !important;
    outline: none !important;
    box-shadow: none !important;
    background-color: #fff !important;
    color: var(--pd-text) !important;
    font-size: 13px !important;
    margin: 0 !important;
}
.pd .pd-filters select.form-control { padding-right: 28px !important; }
.pd .pd-filters > div { margin: 0; }
.pd .pd-filters > .pd-quick { margin-left: auto; }
.pd-quick { display: flex; gap: 4px; }
.pd-btn { height: 34px; padding: 0 14px; border-radius: 6px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--pd-border); background: #fff; color: var(--pd-text); cursor: pointer; text-decoration: none !important; }
.pd-btn:hover { border-color: var(--pd-accent); color: var(--pd-accent); }
.pd-btn.primary { background: var(--pd-accent); border-color: var(--pd-accent); color: #fff; }
.pd-btn.primary:hover { filter: brightness(1.08); color: #fff; }
.pd-btn.chip { height: 28px; padding: 0 10px; font-size: 12px; font-weight: 500; }

/* KPI tiles */
.pd-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 16px; }
.pd-kpi { background: var(--pd-surface); border: 1px solid var(--pd-line); border-radius: 10px; padding: 14px 16px; position: relative; overflow: hidden; }
.pd-kpi .k-label { font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--pd-muted); display: flex; align-items: center; gap: 6px; }
.pd-kpi .k-value { font-size: 26px; font-weight: 700; line-height: 1.15; margin-top: 6px; font-variant-numeric: tabular-nums; color: var(--pd-text); }
.pd-kpi .k-sub { font-size: 12px; color: var(--pd-muted); margin-top: 2px; }
.pd-kpi .k-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.pd-kpi.wide .k-value { font-size: 22px; }
.pd-kpi[data-drill] { cursor: pointer; transition: border-color .15s, box-shadow .15s, transform .15s; }
.pd-kpi[data-drill]:hover, .pd-kpi[data-drill]:focus { border-color: #c9c8ee; box-shadow: 0 4px 14px rgba(75, 73, 172, .10); outline: none; }
.pd-kpi[data-drill]::after { content: '\F0142'; font-family: 'Material Design Icons'; position: absolute; top: 12px; right: 12px; color: var(--pd-faint); font-size: 16px; opacity: 0; transition: opacity .15s; }
.pd-kpi[data-drill]:hover::after { opacity: 1; }
.k-stale { cursor: pointer; }

/* Drill-down modal */
.pd-modal { position: fixed; inset: 0; z-index: 1060; display: none; align-items: flex-start; justify-content: center; padding: 48px 16px; background: rgba(17, 24, 39, .45); }
.pd-modal.open { display: flex; }
.pd-modal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 1180px; max-height: calc(100vh - 96px); display: flex; flex-direction: column; box-shadow: 0 20px 50px rgba(0, 0, 0, .25); }
.pd-modal-h { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-bottom: 1px solid var(--pd-line); }
.pd-modal-h h5 { margin: 0; font-size: 16px; font-weight: 700; flex: 1; }
.pd-modal-h .meta { font-size: 12px; color: var(--pd-muted); }
.pd-modal-h input { height: 32px; border: 1px solid var(--pd-border); border-radius: 6px; padding: 0 10px; font-size: 13px; width: 240px; }
.pd-modal-h input:focus { outline: none; border-color: var(--pd-accent); }
.pd-x { border: 0; background: none; font-size: 22px; line-height: 1; color: var(--pd-muted); cursor: pointer; padding: 0 4px; }
.pd-x:hover { color: var(--pd-text); }
.pd-modal-b { overflow: auto; flex: 1; }
.pd-modal-b thead th { position: sticky; top: 0; z-index: 1; }
.pd-modal-f { padding: 10px 18px; border-top: 1px solid var(--pd-line); font-size: 12px; color: var(--pd-muted); }

/* Cards */
.pd-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
.pd-col-8 { grid-column: span 8; } .pd-col-4 { grid-column: span 4; }
.pd-col-6 { grid-column: span 6; } .pd-col-12 { grid-column: span 12; } .pd-col-3 { grid-column: span 3; }
@media (max-width: 1399px) { .pd-col-3 { grid-column: span 6; } .pd-grid > .pd-col-6:first-child:nth-last-child(3) { grid-column: span 12; } }
@media (max-width: 1199px) { .pd-col-8, .pd-col-4, .pd-col-6, .pd-col-3 { grid-column: span 12; } }
.pd-card { background: var(--pd-surface); border: 1px solid var(--pd-line); border-radius: 10px; overflow: hidden; display: flex; flex-direction: column; }
.pd-card-h { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--pd-line); }
.pd-card-h h5 { margin: 0; font-size: 14px; font-weight: 700; color: var(--pd-text); }
.pd-card-h .sub { font-size: 12px; color: var(--pd-muted); }
.pd-card-b { padding: 14px 16px; flex: 1; }
.pd-card-b.flush { padding: 0; }
.pd-empty { padding: 28px 16px; text-align: center; color: var(--pd-faint); font-size: 13px; }

/* Status meter */
.pd-meter { display: flex; height: 12px; border-radius: 6px; overflow: hidden; gap: 2px; background: var(--pd-bg); margin: 4px 0 14px; }
.pd-meter span { display: block; height: 100%; }
.pd-legend { list-style: none; margin: 0; padding: 0; }
.pd-legend li { display: flex; align-items: center; gap: 8px; padding: 7px 0; border-bottom: 1px solid var(--pd-line); }
.pd-legend li:last-child { border-bottom: 0; }
.pd-legend .sw { width: 10px; height: 10px; border-radius: 3px; flex: none; }
.pd-legend .nm { flex: 1; color: var(--pd-text); }
.pd-legend .vl { font-weight: 700; font-variant-numeric: tabular-nums; }
.pd-legend .pc { width: 48px; text-align: right; color: var(--pd-muted); font-variant-numeric: tabular-nums; }

/* Ranked bars */
.pd-rank { list-style: none; margin: 0; padding: 0; }
.pd-rank li { padding: 8px 0; border-bottom: 1px solid var(--pd-line); }
.pd-rank li:last-child { border-bottom: 0; }
.pd-rank .r-top { display: flex; align-items: baseline; gap: 10px; }
.pd-rank .r-name { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 500; }
.pd-rank .r-val { font-variant-numeric: tabular-nums; font-weight: 700; white-space: nowrap; }
.pd-rank .r-meta { font-size: 12px; color: var(--pd-muted); white-space: nowrap; font-variant-numeric: tabular-nums; }
.pd-rank .r-bar { height: 6px; background: var(--pd-bg); border-radius: 3px; margin-top: 6px; overflow: hidden; }
.pd-rank .r-bar span { display: block; height: 100%; background: var(--pd-accent); border-radius: 3px; }
.pd-rank .r-no { width: 20px; color: var(--pd-faint); font-weight: 600; font-variant-numeric: tabular-nums; }

/* Tables */
.pd-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.pd-table th { background: #f7f8fb; color: var(--pd-muted); font-size: 11px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; padding: 9px 12px; border-bottom: 1px solid var(--pd-line); white-space: nowrap; text-align: left; }
.pd-table td { padding: 9px 12px; border-bottom: 1px solid var(--pd-line); vertical-align: top; color: var(--pd-text); }
.pd-table tr:last-child td { border-bottom: 0; }
.pd-table tbody tr:hover td { background: #fafaff; }
.pd-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.pd-table .nowrap { white-space: nowrap; }
.pd-table .prod { max-width: 280px; }
.pd-table .prod div { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.pd-table .remark { max-width: 340px; color: #374151; }
.pd-table .muted { color: var(--pd-muted); font-size: 12px; }
.pd-table a.pno { color: var(--pd-accent); font-weight: 600; text-decoration: none; }
.pd-table a.pno:hover { text-decoration: underline; }
.pd-scroll { overflow-x: auto; }

/* Pills */
.pd-pill { display: inline-flex; align-items: center; gap: 5px; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
.pd-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
.pd-pill.confirmed { background: #dcfce7; color: var(--st-confirmed); }
.pd-pill.pending   { background: #dbeafe; color: var(--st-pending); }
.pd-pill.awaiting  { background: #fef3c7; color: #b45309; }
.pd-pill.cancelled { background: #fee2e2; color: var(--st-cancelled); }
.pd-pill.neutral   { background: #f3f4f6; color: #4b5563; }
.pd-pill.neutral::before { display: none; }
.pd-age { font-weight: 600; font-variant-numeric: tabular-nums; }
.pd-age.old { color: var(--st-cancelled); }

/* Tabs */
.pd-tabs { display: flex; gap: 4px; padding: 0 12px; border-bottom: 1px solid var(--pd-line); }
.pd-tab { border: 0; background: none; padding: 11px 12px; font-size: 13px; font-weight: 500; color: var(--pd-muted); border-bottom: 2px solid transparent; margin-bottom: -1px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
.pd-tab:hover { color: var(--pd-text); }
.pd-tab.active { color: var(--pd-accent); border-bottom-color: var(--pd-accent); font-weight: 600; }
.pd-tab .cnt { background: var(--pd-bg); color: var(--pd-muted); border-radius: 999px; padding: 0 7px; font-size: 11px; font-weight: 700; line-height: 18px; }
.pd-tab.active .cnt { background: var(--pd-accent-soft); color: var(--pd-accent); }
.pd-pane { display: none; } .pd-pane.active { display: block; }

.pd-chart { position: relative; height: 300px; }
.pd-note { font-size: 12px; color: var(--pd-muted); padding: 10px 16px; border-top: 1px solid var(--pd-line); background: #fcfcfe; }
</style>

@php
    $fmtQty  = fn($v) => number_format((float) $v, 3);
    $fmtCost = fn($v) => number_format((float) $v, $decimals);
    $statusMeta = [
        0 => ['Cancelled', 'cancelled'], 1 => ['In Progress', 'pending'],
        2 => ['Confirmed', 'confirmed'], 5 => ['Awaiting Approval', 'awaiting'],
    ];
    $mixTotal = max(1, collect($statusMix)->sum('count'));
    $mixColor = ['confirmed' => 'var(--st-confirmed)', 'pending' => 'var(--st-pending)', 'awaiting' => 'var(--st-awaiting)', 'cancelled' => 'var(--st-cancelled)'];
    $maxRuns  = max(1, (int) optional($topProducts->first())->runs);
    $maxWc    = max(1, (int) optional($byWorkCenter->first())->runs);
    $maxShift = max(1, (int) optional($byShift->first())->runs);
    $qs       = request()->only(['location', 'work_center']);
@endphp

<div class="main-panel">
<div class="content-wrapper">
<div class="pd">

    {{-- ── Header + filters ── --}}
    <div class="pd-head">
        <div class="pd-title">
            <h4>Production Dashboard</h4>
            <p>{{ sys_date($from) }} – {{ sys_date($to) }} · period figures use Prod Date; open queues show everything still open</p>
        </div>
        <form method="GET" action="{{ route('production.dashboard') }}" class="pd-filters">
            <div>
                <label>From</label>
                <input type="date" name="from_date" class="form-control" value="{{ $from->format('Y-m-d') }}">
            </div>
            <div>
                <label>To</label>
                <input type="date" name="to_date" class="form-control" value="{{ $to->format('Y-m-d') }}">
            </div>
            <div>
                <label>Location</label>
                <select name="location" class="form-control">
                    <option value="all">All Locations</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ (string) $locationId === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Work Center</label>
                <select name="work_center" class="form-control">
                    <option value="all">All Work Centers</option>
                    @foreach($workCenters as $wc)
                        <option value="{{ $wc->id }}" {{ (string) $workCenterId === (string) $wc->id ? 'selected' : '' }}>{{ $wc->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="pd-btn primary"><i class="mdi mdi-filter-variant"></i> Apply</button>
            <div class="pd-quick">
                <a class="pd-btn chip" href="{{ route('production.dashboard', $qs + ['from_date' => now()->toDateString(), 'to_date' => now()->toDateString()]) }}">Today</a>
                <a class="pd-btn chip" href="{{ route('production.dashboard', $qs + ['from_date' => now()->subDays(6)->toDateString(), 'to_date' => now()->toDateString()]) }}">7 days</a>
                <a class="pd-btn chip" href="{{ route('production.dashboard', $qs + ['from_date' => now()->startOfMonth()->toDateString(), 'to_date' => now()->toDateString()]) }}">This month</a>
                <a class="pd-btn chip" href="{{ route('production.dashboard', $qs + ['from_date' => now()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to_date' => now()->subMonthNoOverflow()->endOfMonth()->toDateString()]) }}">Last month</a>
            </div>
        </form>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    {{-- ── KPI tiles ── --}}
    <div class="pd-kpis">
        <div class="pd-kpi" data-drill="total" data-title="Productions in period" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label">Productions</div>
            <div class="k-value">{{ number_format($kpis['total']) }}</div>
            <div class="k-sub">in period · <span class="k-stale" data-drill="today" data-title="Productions today" style="text-decoration:underline dotted;">{{ number_format($kpis['today']) }} today</span></div>
        </div>
        <div class="pd-kpi" data-drill="confirmed" data-title="Confirmed productions" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label"><span class="k-dot" style="background:var(--st-confirmed)"></span>Confirmed</div>
            <div class="k-value">{{ number_format($kpis['confirmed']) }}</div>
            <div class="k-sub">{{ $kpis['total'] ? round($kpis['confirmed'] / $kpis['total'] * 100) : 0 }}% of period</div>
        </div>
        <div class="pd-kpi" data-drill="pending" data-title="In progress (open)" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label"><span class="k-dot" style="background:var(--st-pending)"></span>In Progress</div>
            <div class="k-value">{{ number_format($kpis['pending']) }}</div>
            <div class="k-sub">open now @if($kpis['stale'] > 0)· <span class="k-stale" data-drill="stale" data-title="In progress, older than 30 days" style="color:var(--st-cancelled); font-weight:600; text-decoration:underline dotted;" title="Pending productions with a Prod Date more than 30 days ago">{{ number_format($kpis['stale']) }} older than 30 days</span>@endif</div>
        </div>
        <div class="pd-kpi" data-drill="awaiting" data-title="Awaiting approval" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label"><span class="k-dot" style="background:var(--st-awaiting)"></span>Awaiting Approval</div>
            <div class="k-value">{{ number_format($kpis['awaiting']) }}</div>
            <div class="k-sub">open now</div>
        </div>
        <div class="pd-kpi" data-drill="approved" data-title="Approved after cost review" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label"><i class="mdi mdi-check-decagram" style="color:var(--st-confirmed)"></i>Approved</div>
            <div class="k-value">{{ number_format($kpis['approved']) }}</div>
            <div class="k-sub">after cost review</div>
        </div>
        <div class="pd-kpi" data-drill="rejected" data-title="Rejected" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label"><i class="mdi mdi-close-octagon" style="color:var(--st-cancelled)"></i>Rejected</div>
            <div class="k-value">{{ number_format($kpis['rejected']) }}</div>
            <div class="k-sub">sent back to pending</div>
        </div>
        <div class="pd-kpi" data-drill="cancelled" data-title="Cancelled productions" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label"><span class="k-dot" style="background:var(--st-cancelled)"></span>Cancelled</div>
            <div class="k-value">{{ number_format($kpis['cancelled']) }}</div>
            <div class="k-sub">in period</div>
        </div>
        <div class="pd-kpi wide" data-drill="cost" data-title="Confirmed productions by cost" role="button" tabindex="0" title="Click to see the list">
            <div class="k-label">Production Cost</div>
            <div class="k-value">{{ $fmtCost($kpis['cost']) }}</div>
            <div class="k-sub">confirmed in period</div>
        </div>
    </div>

    {{-- ── Trend + status mix ── --}}
    <div class="pd-grid">
        <div class="pd-card pd-col-8">
            <div class="pd-card-h">
                <h5>Confirmed productions per day</h5>
                <span class="sub">{{ count($trend) }} days</span>
            </div>
            <div class="pd-card-b">
                @if(collect($trend)->sum('count') > 0)
                    <div class="pd-chart"><canvas id="pdTrend" aria-label="Confirmed productions per day" role="img"></canvas></div>
                @else
                    <div class="pd-empty">No confirmed productions in this period.</div>
                @endif
            </div>
        </div>

        <div class="pd-card pd-col-4">
            <div class="pd-card-h">
                <h5>Status mix</h5>
                <span class="sub">{{ number_format(collect($statusMix)->sum('count')) }} in period</span>
            </div>
            <div class="pd-card-b">
                <div class="pd-meter" role="img" aria-label="Status mix">
                    @foreach($statusMix as $s)
                        @if($s['count'] > 0)
                            <span style="width:{{ $s['count'] / $mixTotal * 100 }}%; background:{{ $mixColor[$s['key']] }}" title="{{ $s['label'] }}: {{ $s['count'] }}"></span>
                        @endif
                    @endforeach
                </div>
                <ul class="pd-legend">
                    @foreach($statusMix as $s)
                        <li>
                            <span class="sw" style="background:{{ $mixColor[$s['key']] }}"></span>
                            <span class="nm">{{ $s['label'] }}</span>
                            <span class="vl">{{ number_format($s['count']) }}</span>
                            <span class="pc">{{ round($s['count'] / $mixTotal * 100) }}%</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    {{-- ── Most produced + by work center ── --}}
    <div class="pd-grid">
        <div class="pd-card pd-col-6">
            <div class="pd-card-h">
                <h5>Most produced</h5>
                <span class="sub">confirmed runs · total qty</span>
            </div>
            <div class="pd-card-b">
                @forelse($topProducts as $i => $tp)
                    @if($loop->first)<ul class="pd-rank">@endif
                    <li>
                        <div class="r-top">
                            <span class="r-no">{{ $i + 1 }}</span>
                            <span class="r-name" title="{{ $tp->product_name }}">{{ $tp->product_name }}</span>
                            <span class="r-meta">{{ $fmtQty($tp->qty) }} {{ $tp->unit_name }}</span>
                            <span class="r-val">{{ number_format($tp->runs) }} runs</span>
                        </div>
                        <div class="r-bar"><span style="width:{{ $tp->runs / $maxRuns * 100 }}%"></span></div>
                    </li>
                    @if($loop->last)</ul>@endif
                @empty
                    <div class="pd-empty">No confirmed productions in this period.</div>
                @endforelse
            </div>
        </div>

        <div class="pd-card pd-col-3">
            <div class="pd-card-h">
                <h5>By work center</h5>
                <span class="sub">confirmed runs · cost</span>
            </div>
            <div class="pd-card-b">
                @forelse($byWorkCenter as $wc)
                    @if($loop->first)<ul class="pd-rank">@endif
                    <li>
                        <div class="r-top">
                            <span class="r-name">{{ $wc->name }}</span>
                            <span class="r-meta">{{ $fmtCost($wc->cost) }}</span>
                            <span class="r-val">{{ number_format($wc->runs) }} runs</span>
                        </div>
                        <div class="r-bar"><span style="width:{{ $wc->runs / $maxWc * 100 }}%"></span></div>
                    </li>
                    @if($loop->last)</ul>@endif
                @empty
                    <div class="pd-empty">No confirmed productions in this period.</div>
                @endforelse
            </div>
        </div>

        <div class="pd-card pd-col-3">
            <div class="pd-card-h">
                <h5>By shift</h5>
                <span class="sub">confirmed runs</span>
            </div>
            <div class="pd-card-b">
                @forelse($byShift as $sh)
                    @if($loop->first)<ul class="pd-rank">@endif
                    <li>
                        <div class="r-top">
                            <span class="r-name">{{ $sh->name }}</span>
                            <span class="r-val">{{ number_format($sh->runs) }} runs</span>
                        </div>
                        <div class="r-bar"><span style="width:{{ $sh->runs / $maxShift * 100 }}%"></span></div>
                    </li>
                    @if($loop->last)</ul>@endif
                @empty
                    <div class="pd-empty">No confirmed productions in this period.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ── Approvals: awaiting / approved / rejected ── --}}
    <div class="pd-grid">
        <div class="pd-card pd-col-12">
            <div class="pd-card-h">
                <h5>Approvals</h5>
                <span class="sub">cost-deviation reviews</span>
            </div>
            <div class="pd-tabs" role="tablist">
                <button type="button" class="pd-tab active" data-pane="pane-awaiting">Awaiting <span class="cnt">{{ $kpis['awaiting'] }}</span></button>
                <button type="button" class="pd-tab" data-pane="pane-approved">Approved <span class="cnt">{{ $kpis['approved'] }}</span></button>
                <button type="button" class="pd-tab" data-pane="pane-rejected">Rejected <span class="cnt">{{ $kpis['rejected'] }}</span></button>
            </div>

            {{-- Awaiting --}}
            <div class="pd-pane active" id="pane-awaiting">
                @if($awaiting->count())
                <div class="pd-scroll">
                <table class="pd-table">
                    <thead><tr>
                        <th>Prod No</th><th>Product</th><th class="num">Qty</th><th class="num">Est. Cost</th><th>Reason</th>
                        <th>Sent to</th><th>Created by</th><th>Waiting</th><th></th>
                    </tr></thead>
                    <tbody>
                    @foreach($awaiting as $r)
                        @php $days = $r->updated_at ? \Carbon\Carbon::parse($r->updated_at)->c2DiffInDays(now()) : null; @endphp
                        <tr>
                            <td class="nowrap"><a class="pno" href="{{ url('production.view/' . $r->id) }}">{{ $r->invoice_no }}</a><div class="muted">{{ sys_date($r->in_date) }}</div></td>
                            <td class="prod"><div title="{{ $r->product_name }}">{{ $r->product_name }}</div><div class="muted">{{ $r->work_center_name ?? '-' }}</div></td>
                            <td class="num">{{ $fmtQty($r->quantity) }} <span class="muted">{{ $r->unit_name }}</span></td>
                            <td class="num">{{ $r->est_cost !== null ? $fmtCost($r->est_cost) : '-' }}</td>
                            <td><span class="pd-pill awaiting">{{ ucwords(str_replace('_', ' ', $r->approval_reason ?? 'Review')) }}</span></td>
                            <td class="nowrap">{{ $r->approver_name ?? '-' }}</td>
                            <td class="nowrap">{{ $r->created_by ?? '-' }}</td>
                            <td class="nowrap"><span class="pd-age {{ $days !== null && $days >= 2 ? 'old' : '' }}">{{ $days === null ? '-' : ($days == 0 ? 'Today' : $days . ' day' . ($days > 1 ? 's' : '')) }}</span></td>
                            <td class="nowrap">
                                @if((int) $r->approver_id === (int) auth()->id())
                                    <a class="pd-btn chip primary" href="{{ route('production.approval-view', $r->id) }}">Review</a>
                                @else
                                    <a class="pd-btn chip" href="{{ url('production.view/' . $r->id) }}" title="Only {{ $r->approver_name ?? 'the assigned approver' }} can approve">View</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @else
                    <div class="pd-empty"><i class="mdi mdi-check-all"></i> Nothing waiting for approval.</div>
                @endif
            </div>

            {{-- Approved --}}
            <div class="pd-pane" id="pane-approved">
                @if($approved->count())
                <div class="pd-scroll">
                <table class="pd-table">
                    <thead><tr>
                        <th>Prod No</th><th>Product</th><th class="num">Qty</th><th class="num">Cost</th>
                        <th>Approved by</th><th>Approved on</th><th>Remarks</th>
                    </tr></thead>
                    <tbody>
                    @foreach($approved as $r)
                        <tr>
                            <td class="nowrap"><a class="pno" href="{{ url('production.view/' . $r->id) }}">{{ $r->invoice_no }}</a><div class="muted">{{ sys_date($r->in_date) }}</div></td>
                            <td class="prod"><div title="{{ $r->product_name }}">{{ $r->product_name }}</div><div class="muted">by {{ $r->created_by ?? '-' }}</div></td>
                            <td class="num">{{ $fmtQty($r->quantity) }} <span class="muted">{{ $r->unit_name }}</span></td>
                            <td class="num">{{ $fmtCost($r->production_cost) }}</td>
                            <td class="nowrap">{{ $r->approved_by_name ?? '—' }}</td>
                            <td class="nowrap">{{ sys_date($r->updated_at) }}</td>
                            <td class="remark">{{ $r->approval_remarks }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @else
                    <div class="pd-empty">No approved productions in this period.</div>
                @endif
            </div>

            {{-- Rejected --}}
            <div class="pd-pane" id="pane-rejected">
                @if($rejected->count())
                <div class="pd-scroll">
                <table class="pd-table">
                    <thead><tr>
                        <th>Prod No</th><th>Product</th><th class="num">Qty</th>
                        <th>Rejected by</th><th>Rejected on</th><th>Reason</th><th>Now</th>
                    </tr></thead>
                    <tbody>
                    @foreach($rejected as $r)
                        @php $st = $statusMeta[(int) $r->status] ?? ['-', 'neutral']; @endphp
                        <tr>
                            <td class="nowrap"><a class="pno" href="{{ url('production.view/' . $r->id) }}">{{ $r->invoice_no }}</a></td>
                            <td class="prod"><div title="{{ $r->product_name }}">{{ $r->product_name }}</div><div class="muted">by {{ $r->created_by ?? '-' }}</div></td>
                            <td class="num">{{ $fmtQty($r->quantity) }} <span class="muted">{{ $r->unit_name }}</span></td>
                            <td class="nowrap">{{ $r->rejected_by_name ?? '—' }}</td>
                            <td class="nowrap">{{ sys_date($r->rejected_on) }}</td>
                            <td class="remark">{{ $r->rejection_reason }}</td>
                            <td><span class="pd-pill {{ $st[1] }}">{{ $st[0] }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @else
                    <div class="pd-empty">No rejections in this period.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── In progress + recently confirmed ── --}}
    <div class="pd-grid">
        <div class="pd-card pd-col-6">
            <div class="pd-card-h">
                <h5>In progress</h5>
                <span class="sub">oldest first · {{ number_format($kpis['pending']) }} open</span>
            </div>
            <div class="pd-card-b flush">
                @if($inProgress->count())
                <div class="pd-scroll">
                <table class="pd-table">
                    <thead><tr><th>Prod No</th><th>Product</th><th class="num">Qty</th><th>Age</th><th></th></tr></thead>
                    <tbody>
                    @foreach($inProgress as $r)
                        @php $age = $r->in_date ? \Carbon\Carbon::parse($r->in_date)->startOfDay()->c2DiffInDays(now()->startOfDay()) : 0; @endphp
                        <tr>
                            <td class="nowrap"><a class="pno" href="{{ url('production.view/' . $r->id) }}">{{ $r->invoice_no }}</a><div class="muted">{{ sys_date($r->in_date) }}</div></td>
                            <td class="prod">
                                <div title="{{ $r->product_name }}">{{ $r->product_name }}</div>
                                <div class="muted">{{ $r->work_center_name ?? '-' }} · {{ $r->created_by ?? '-' }}@if($r->rejection_reason) · <span style="color:var(--st-cancelled)">was rejected</span>@endif</div>
                            </td>
                            <td class="num">{{ $fmtQty($r->quantity) }} <span class="muted">{{ $r->unit_name }}</span></td>
                            <td class="nowrap"><span class="pd-age {{ $age >= 2 ? 'old' : '' }}">{{ $age == 0 ? 'Today' : $age . 'd' }}</span></td>
                            <td class="nowrap"><a class="pd-btn chip" href="{{ url('production.edit/' . $r->id) }}">Open</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @else
                    <div class="pd-empty"><i class="mdi mdi-check-all"></i> Nothing in progress.</div>
                @endif
            </div>
        </div>

        <div class="pd-card pd-col-6">
            <div class="pd-card-h">
                <h5>Recently confirmed</h5>
                <a class="sub" href="{{ url('list/production') }}">View all →</a>
            </div>
            <div class="pd-card-b flush">
                @if($recent->count())
                <div class="pd-scroll">
                <table class="pd-table">
                    <thead><tr><th>Prod No</th><th>Product</th><th class="num">Qty</th><th class="num">Cost</th></tr></thead>
                    <tbody>
                    @foreach($recent as $r)
                        <tr>
                            <td class="nowrap"><a class="pno" href="{{ url('production.view/' . $r->id) }}">{{ $r->invoice_no }}</a><div class="muted">{{ sys_date($r->in_date) }}</div></td>
                            <td class="prod"><div title="{{ $r->product_name }}">{{ $r->product_name }}</div><div class="muted">{{ $r->work_center_name ?? '-' }}</div></td>
                            <td class="num">{{ $fmtQty($r->quantity) }} <span class="muted">{{ $r->unit_name }}</span></td>
                            <td class="num">{{ $fmtCost($r->production_cost) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @else
                    <div class="pd-empty">No confirmed productions in this period.</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Drill-down modal (filled by AJAX when a KPI card is clicked) --}}
    <div class="pd-modal" id="pdDrill" aria-hidden="true">
        <div class="pd-modal-box" role="dialog" aria-modal="true" aria-labelledby="pdDrillTitle">
            <div class="pd-modal-h">
                <h5 id="pdDrillTitle">Productions</h5>
                <span class="meta" id="pdDrillMeta"></span>
                <input type="search" id="pdDrillSearch" placeholder="Search prod no, product…">
                <button type="button" class="pd-x" id="pdDrillClose" aria-label="Close">&times;</button>
            </div>
            <div class="pd-modal-b">
                <table class="pd-table">
                    <thead><tr>
                        <th>Prod No</th><th>Prod Date</th><th>Product</th><th class="num">Qty</th>
                        <th>Work Center</th><th>Status</th><th class="num">Cost</th><th>Detail</th>
                    </tr></thead>
                    <tbody id="pdDrillBody"></tbody>
                </table>
            </div>
            <div class="pd-modal-f" id="pdDrillFoot"></div>
        </div>
    </div>

</div>
</div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
    // Approvals tabs
    document.querySelectorAll('.pd-tab').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.pd-tab').forEach(function (b) { b.classList.remove('active'); });
            document.querySelectorAll('.pd-pane').forEach(function (p) { p.classList.remove('active'); });
            btn.classList.add('active');
            document.getElementById(btn.dataset.pane).classList.add('active');
        });
    });

    // ── KPI drill-down ──
    var drillUrl = @json(route('production.dashboard.drill'));
    @php $drillParams = ['from_date' => $from->toDateString(), 'to_date' => $to->toDateString(), 'location' => $locationId, 'work_center' => $workCenterId]; @endphp
    var drillParams = {!! json_encode($drillParams) !!};
    var modal = document.getElementById('pdDrill'), body = document.getElementById('pdDrillBody'),
        meta = document.getElementById('pdDrillMeta'), foot = document.getElementById('pdDrillFoot'),
        search = document.getElementById('pdDrillSearch'), drillRows = [];
    function esc(v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; }
    function renderRows() {
        var term = search.value.trim().toLowerCase();
        var rows = !term ? drillRows : drillRows.filter(function (r) {
            return (r.invoice_no + ' ' + r.product + ' ' + r.work_center + ' ' + r.detail).toLowerCase().indexOf(term) !== -1;
        });
        body.innerHTML = rows.length ? rows.map(function (r) {
            return '<tr>'
                + '<td class="nowrap"><a class="pno" href="' + esc(r.view_url) + '">' + esc(r.invoice_no) + '</a></td>'
                + '<td class="nowrap">' + esc(r.in_date) + '</td>'
                + '<td class="prod"><div title="' + esc(r.product) + '">' + esc(r.product) + '</div></td>'
                + '<td class="num">' + esc(r.qty) + ' <span class="muted">' + esc(r.unit) + '</span></td>'
                + '<td class="nowrap">' + esc(r.work_center) + '</td>'
                + '<td><span class="pd-pill ' + esc(r.status_key) + '">' + esc(r.status) + '</span></td>'
                + '<td class="num">' + esc(r.cost) + '</td>'
                + '<td class="remark">' + esc(r.detail) + '</td>'
                + '</tr>';
        }).join('') : '<tr><td colspan="8"><div class="pd-empty">' + (term ? 'No matches.' : 'Nothing to show.') + '</div></td></tr>';
        meta.textContent = term ? rows.length + ' of ' + drillRows.length : '';
    }
    function openDrill(type, title) {
        document.getElementById('pdDrillTitle').textContent = title;
        meta.textContent = ''; foot.textContent = ''; search.value = ''; drillRows = [];
        body.innerHTML = '<tr><td colspan="8"><div class="pd-empty">Loading…</div></td></tr>';
        modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false');
        var qs = new URLSearchParams(Object.assign({ type: type }, drillParams)).toString();
        fetch(drillUrl + '?' + qs, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.error) throw new Error(res.error);
                drillRows = res.rows || [];
                renderRows();
                foot.textContent = res.total > res.shown
                    ? 'Showing the first ' + res.shown.toLocaleString() + ' of ' + res.total.toLocaleString() + ' — narrow the dates to see the rest.'
                    : res.total.toLocaleString() + ' production' + (res.total === 1 ? '' : 's');
                search.focus();
            })
            .catch(function (e) {
                body.innerHTML = '<tr><td colspan="8"><div class="pd-empty" style="color:var(--st-cancelled)">Could not load the list: ' + esc(e.message) + '</div></td></tr>';
            });
    }
    function closeDrill() { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); }
    document.querySelectorAll('[data-drill]').forEach(function (el) {
        el.addEventListener('click', function (ev) { ev.stopPropagation(); openDrill(el.dataset.drill, el.dataset.title); });
        el.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); openDrill(el.dataset.drill, el.dataset.title); } });
    });
    search.addEventListener('input', renderRows);
    document.getElementById('pdDrillClose').addEventListener('click', closeDrill);
    modal.addEventListener('click', function (ev) { if (ev.target === modal) closeDrill(); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && modal.classList.contains('open')) closeDrill(); });

    // Daily trend: one series, so no legend; tooltip shows count + cost
    var el = document.getElementById('pdTrend');
    if (!el || typeof Chart === 'undefined') return;
    var trend = @json($trend);
    var decimals = {{ (int) $decimals }};
    new Chart(el, {
        type: 'bar',
        data: {
            labels: trend.map(function (t) { return t.label; }),
            datasets: [{
                label: 'Confirmed',
                data: trend.map(function (t) { return t.count; }),
                backgroundColor: '#4b49ac',
                hoverBackgroundColor: '#3a3891',
                borderRadius: { topLeft: 4, topRight: 4 },
                borderSkipped: 'bottom',
                maxBarThickness: 28,
                categoryPercentage: 0.8,
                barPercentage: 0.9
            }]
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#1f2937', padding: 10, displayColors: false,
                    callbacks: {
                        title: function (items) { return items[0].label; },
                        label: function (ctx) {
                            var t = trend[ctx.dataIndex];
                            return [t.count + ' confirmed', 'Cost ' + Number(t.cost).toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals })];
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#6b7280', font: { size: 11 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#eef0f4' }, ticks: { color: '#6b7280', font: { size: 11 }, precision: 0 } }
            }
        }
    });
})();
</script>
@endsection
