@extends('layouts.layout')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --pd-ink:#1e1b3a; --pd-muted:#7c7a92; --pd-line:#e7e5f0; --pd-bg:#f8f8fc; --pd-card:#ffffff;
        --pd-primary:#4f46c7; --pd-primary-50:#f0eefb; --pd-primary-100:#e4e0f7;
        --pd-green:#0d9367; --pd-green-bg:#e9f9f2;
        --pd-teal:#0a8fa8;  --pd-teal-bg:#e7f8fb;
        --pd-amber:#c27a0a; --pd-amber-bg:#fff4e0;
        --pd-red:#d64545;   --pd-red-bg:#fcecec;
    }
    .pd { font-family:'Nunito',system-ui,-apple-system,sans-serif; color:var(--pd-ink); padding:1.25rem 1.5rem 2.5rem; }
    @media (max-width:576px){ .pd { padding:1rem .75rem 2rem; } }
    .pd * { box-sizing:border-box; }

    /* Header */
    .pd-head { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; }
    .pd-title { font-size:1.35rem; font-weight:800; margin:0; letter-spacing:-.01em; }
    .pd-sub { color:var(--pd-muted); font-size:.85rem; margin:.15rem 0 0; }
    .pd-filters { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; }
    .pd-select { border:1px solid var(--pd-line); background:#fff; border-radius:10px; padding:.45rem .8rem; font-size:.85rem; font-weight:600; color:var(--pd-ink); }
    .pd-select:focus { outline:2px solid var(--pd-primary-100); border-color:var(--pd-primary); }
    .pd-link { display:inline-flex; align-items:center; gap:.35rem; border-radius:10px; padding:.45rem .85rem; font-size:.85rem; font-weight:700; text-decoration:none; border:1px solid var(--pd-line); background:#fff; color:var(--pd-ink); }
    .pd-link:hover { border-color:var(--pd-primary); color:var(--pd-primary); }
    .pd-link.primary { background:var(--pd-primary); border-color:var(--pd-primary); color:#fff; }
    .pd-link.primary:hover { filter:brightness(1.08); color:#fff; }

    /* Hero */
    .pd-hero { background:linear-gradient(135deg,#4f46c7 0%,#6d5fe0 55%,#8a7cf0 100%); border-radius:18px; color:#fff; padding:1.4rem 1.6rem; display:flex; flex-wrap:wrap; gap:1.5rem; justify-content:space-between; align-items:center; margin-bottom:1.1rem; box-shadow:0 8px 24px rgba(79,70,199,.22); }
    .pd-hero-label { font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; opacity:.8; }
    .pd-hero-value { font-size:2.2rem; font-weight:800; letter-spacing:-.02em; line-height:1.15; font-variant-numeric:tabular-nums; }
    .pd-hero-meta { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:.5rem; align-items:center; font-size:.82rem; }
    .pd-pill { display:inline-flex; align-items:center; gap:.3rem; background:rgba(255,255,255,.18); border-radius:999px; padding:.18rem .65rem; font-weight:700; font-size:.76rem; }
    .pd-hero-side { display:flex; gap:2rem; flex-wrap:wrap; }
    .pd-hero-stat .v { font-size:1.2rem; font-weight:800; font-variant-numeric:tabular-nums; }
    .pd-hero-stat .l { font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; opacity:.8; font-weight:600; }

    /* KPI cards */
    .pd-grid { display:grid; gap:1rem; margin-bottom:1.1rem; }
    .pd-kpis { grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); }
    .pd-card { background:var(--pd-card); border:1px solid var(--pd-line); border-radius:16px; padding:1rem 1.15rem; box-shadow:0 1px 2px rgba(30,27,58,.04); min-width:0; }
    .pd-kpi { display:flex; gap:.85rem; align-items:center; }
    .pd-kpi-icon { width:42px; height:42px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; flex-shrink:0; }
    .pd-kpi-icon.p { background:var(--pd-primary-50); color:var(--pd-primary); }
    .pd-kpi-icon.g { background:var(--pd-green-bg); color:var(--pd-green); }
    .pd-kpi-icon.t { background:var(--pd-teal-bg); color:var(--pd-teal); }
    .pd-kpi-icon.r { background:var(--pd-red-bg); color:var(--pd-red); }
    .pd-kpi-icon.a { background:var(--pd-amber-bg); color:var(--pd-amber); }
    .pd-kpi-label { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--pd-muted); }
    .pd-kpi-value { font-size:1.25rem; font-weight:800; font-variant-numeric:tabular-nums; line-height:1.25; }
    .pd-kpi-sub { font-size:.74rem; color:var(--pd-muted); }

    /* Panels */
    .pd-row { display:grid; gap:1rem; margin-bottom:1.1rem; }
    .pd-row.r-2-1 { grid-template-columns:2fr 1fr; }
    .pd-row.r-1-1 { grid-template-columns:1fr 1fr; }
    .pd-row.r-3 { grid-template-columns:repeat(3,1fr); }
    @media (max-width:1100px){ .pd-row.r-2-1,.pd-row.r-1-1,.pd-row.r-3 { grid-template-columns:1fr; } }
    .pd-card-title { display:flex; justify-content:space-between; align-items:center; font-size:.95rem; font-weight:800; margin:0 0 .75rem; }
    .pd-card-title small { color:var(--pd-muted); font-weight:600; font-size:.74rem; }
    .pd-chart { position:relative; height:260px; }
    .pd-chart.tall { height:300px; }

    /* Lists */
    .pd-list { list-style:none; margin:0; padding:0; }
    .pd-list li { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:.55rem 0; border-bottom:1px dashed var(--pd-line); font-size:.85rem; }
    .pd-list li:last-child { border-bottom:none; }
    .pd-list .name { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-weight:600; }
    .pd-list .name small { display:block; color:var(--pd-muted); font-weight:500; font-size:.72rem; }
    .pd-list .amt { font-weight:700; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .pd-list .amt.ded { color:var(--pd-red); }
    .pd-rank { width:22px; height:22px; border-radius:7px; background:var(--pd-primary-50); color:var(--pd-primary); font-size:.72rem; font-weight:800; display:inline-flex; align-items:center; justify-content:center; margin-right:.55rem; flex-shrink:0; }

    /* Alerts */
    .pd-alert { display:flex; gap:.65rem; align-items:flex-start; padding:.6rem .75rem; border-radius:10px; font-size:.83rem; font-weight:600; margin-bottom:.5rem; }
    .pd-alert i { font-size:1.1rem; line-height:1.2; }
    .pd-alert.warn { background:var(--pd-amber-bg); color:var(--pd-amber); }
    .pd-alert.bad  { background:var(--pd-red-bg);   color:var(--pd-red); }
    .pd-alert.info { background:var(--pd-teal-bg);  color:var(--pd-teal); }
    .pd-alert.ok   { background:var(--pd-green-bg); color:var(--pd-green); }

    /* Progress */
    .pd-progress { height:10px; background:var(--pd-primary-50); border-radius:999px; overflow:hidden; }
    .pd-progress > span { display:block; height:100%; background:linear-gradient(90deg,var(--pd-primary),#8a7cf0); border-radius:999px; }
    .pd-mini { display:grid; grid-template-columns:repeat(3,1fr); gap:.5rem; margin-top:.9rem; text-align:center; }
    .pd-mini .v { font-weight:800; font-size:1rem; font-variant-numeric:tabular-nums; }
    .pd-mini .l { font-size:.68rem; text-transform:uppercase; letter-spacing:.05em; color:var(--pd-muted); font-weight:700; }

    /* Table */
    .pd-table { width:100%; border-collapse:collapse; font-size:.85rem; }
    .pd-table th { text-align:left; font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--pd-muted); font-weight:700; padding:.5rem .6rem; border-bottom:1px solid var(--pd-line); }
    .pd-table td { padding:.65rem .6rem; border-bottom:1px solid var(--pd-line); font-variant-numeric:tabular-nums; }
    .pd-table tr:last-child td { border-bottom:none; }
    .pd-table .num { text-align:right; }
    .pd-table tbody tr:hover { background:#fcfcfe; }
    .pd-badge { display:inline-block; border-radius:6px; padding:.12rem .5rem; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.03em; }
    .pd-badge.ok { background:var(--pd-green-bg); color:var(--pd-green); }
    .pd-badge.draft { background:var(--pd-amber-bg); color:var(--pd-amber); }
    .pd-table-wrap { overflow-x:auto; }
    .pd-empty { text-align:center; color:var(--pd-muted); padding:3rem 1rem; }
    .pd-empty i { font-size:2.5rem; color:var(--pd-primary); }
    /* Drill-down affordances */
    .pd-click { cursor:pointer; transition:transform .12s ease, box-shadow .12s ease, border-color .12s ease; position:relative; }
    .pd-card.pd-click:hover { border-color:var(--pd-primary); box-shadow:0 6px 18px rgba(79,70,199,.14); transform:translateY(-1px); }
    .pd-kpi.pd-click::after { content:'\203A'; position:absolute; right:.9rem; top:50%; transform:translateY(-50%); font-size:1.4rem; color:var(--pd-muted); opacity:.6; }
    .pd-hero .pd-click:hover { opacity:.88; }
    .pd-hero-stat.pd-click:hover { text-decoration:underline; }
    .pd-list li.pd-click:hover { background:#fcfcfe; }
    .pd-more { border:none; background:var(--pd-primary-50); color:var(--pd-primary); font-weight:700; font-size:.74rem; border-radius:8px; padding:.25rem .65rem; cursor:pointer; }
    .pd-more:hover { background:var(--pd-primary-100); }
    a.pd-alert { text-decoration:none; }
    .pd-alert.pd-click:hover { filter:brightness(.97); }

    /* Slide-over drawer */
    .dd-overlay { position:fixed; inset:0; background:rgba(30,27,58,.45); opacity:0; pointer-events:none; transition:opacity .2s ease; z-index:2000; }
    .dd-overlay.open { opacity:1; pointer-events:auto; }
    .dd-drawer { position:fixed; top:0; right:0; height:100%; width:min(920px,100%); background:#fff; box-shadow:-12px 0 40px rgba(30,27,58,.18); transform:translateX(100%); transition:transform .25s ease; z-index:2001; display:flex; flex-direction:column; font-family:'Nunito',system-ui,sans-serif; color:var(--pd-ink); }
    .dd-drawer.open { transform:translateX(0); }
    .dd-head { display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; padding:1.1rem 1.4rem; border-bottom:1px solid var(--pd-line); }
    .dd-title { font-size:1.15rem; font-weight:800; margin:0; }
    .dd-sub { font-size:.8rem; color:var(--pd-muted); margin:.1rem 0 0; }
    .dd-close { border:none; background:var(--pd-primary-50); color:var(--pd-primary); width:34px; height:34px; border-radius:10px; font-size:1.2rem; cursor:pointer; flex-shrink:0; }
    .dd-tools { display:flex; gap:.6rem; align-items:center; padding:.75rem 1.4rem; border-bottom:1px solid var(--pd-line); background:var(--pd-bg); }
    .dd-search { flex:1; border:1px solid var(--pd-line); border-radius:10px; padding:.45rem .8rem; font-size:.85rem; }
    .dd-search:focus { outline:2px solid var(--pd-primary-100); border-color:var(--pd-primary); }
    .dd-count { font-size:.78rem; color:var(--pd-muted); font-weight:700; white-space:nowrap; }
    .dd-body { flex:1; overflow:auto; padding:0 1.4rem 1.4rem; }
    .dd-table { width:100%; border-collapse:collapse; font-size:.85rem; }
    .dd-table th { position:sticky; top:0; background:#fff; z-index:1; text-align:left; font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color:var(--pd-muted); font-weight:700; padding:.7rem .6rem; border-bottom:1px solid var(--pd-line); cursor:pointer; white-space:nowrap; user-select:none; }
    .dd-table th.num, .dd-table td.num { text-align:right; font-variant-numeric:tabular-nums; }
    .dd-table td { padding:.6rem; border-bottom:1px solid var(--pd-line); }
    .dd-table td.nw { white-space:nowrap; }
    .dd-table tbody tr:hover { background:#fcfcfe; }
    .dd-table tfoot td { position:sticky; bottom:0; background:var(--pd-primary-50); font-weight:800; border-top:1px solid var(--pd-primary-100); }
    .dd-state { text-align:center; color:var(--pd-muted); padding:3rem 1rem; font-weight:600; }
    .dd-state.err { color:var(--pd-red); }
    .pd-delta.up { color:#c8ffe9; } .pd-delta.down { color:#ffd3d3; }
</style>

@php
    $dec = $currencyDecimals ?? 2;
    $fmt = fn($n) => number_format((float) $n, $dec);
    $hrDeptJson = [];
    foreach (($hr['byDept'] ?? []) as $hName => $hCount) { $hrDeptJson[] = ['name' => $hName, 'count' => $hCount]; }
    $deptJson = [];
    foreach (($deptNet ?? []) as $dName => $dVals) {
        $deptJson[] = ['name' => $dName, 'net' => round($dVals['net'], $dec), 'count' => $dVals['count']];
    }
@endphp

<div class="main-panel">
  <div class="content-wrapper">
    <div class="pd">

        {{-- ================= HEADER ================= --}}
        <div class="pd-head">
            <div>
                <h4 class="pd-title">Payroll &amp; HR Dashboard</h4>
                <p class="pd-sub">
                    @if(!$empty && $selected)
                        {{ $selected->narration ?? ($selected->month . ' ' . $selected->year) }} &middot; {{ $selected->invoice_no }}
                    @else
                        No payroll calculated yet
                    @endif
                </p>
            </div>
            <form method="GET" action="{{ route('payroll-dashboard') }}" class="pd-filters" id="pdFilters">
                <select name="year" class="pd-select" onchange="document.getElementById('pdCalc')?.remove(); this.form.submit()">
                    @forelse($years as $y)
                        <option value="{{ $y }}" {{ (int) $y === (int) $year ? 'selected' : '' }}>{{ $y }}</option>
                    @empty
                        <option value="{{ $year }}">{{ $year }}</option>
                    @endforelse
                </select>
                @if(!$empty)
                    <select name="calc" id="pdCalc" class="pd-select" onchange="this.form.submit()">
                        @foreach($yearCalcs as $c)
                            <option value="{{ $c->id }}" {{ $c->id === $selected->id ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::parse($c->in_date)->format('F Y') }} &middot; {{ $c->invoice_no }}
                            </option>
                        @endforeach
                    </select>
                    <a class="pd-link" href="{{ route('payroll-calculation.view', $selected->id) }}"><i class="mdi mdi-eye-outline"></i> Details</a>
                @endif
                <a class="pd-link primary" href="{{ route('payroll-calculation.index') }}"><i class="mdi mdi-format-list-bulleted"></i> All payrolls</a>
            </form>
        </div>

        @if($empty)
            <div class="pd-card pd-empty">
                <i class="mdi mdi-cash-multiple"></i>
                <h5 class="mt-2">Nothing to show yet</h5>
                <p>Create a payroll calculation and it will appear here.</p>
                <a class="pd-link primary" href="{{ route('payroll-calculation.create') }}">New payroll calculation</a>
            </div>
        @else

        {{-- ================= HERO ================= --}}
        <div class="pd-hero">
            <div>
                <div class="pd-hero-label">Net payroll &middot; {{ \Carbon\Carbon::parse($selected->in_date)->format('F Y') }}</div>
                <div class="pd-hero-value pd-click" data-dd="net" title="View by employee">{{ $fmt($selected->net_total) }}</div>
                <div class="pd-hero-meta">
                    <span class="pd-pill">{{ (int) $selected->status === 2 ? 'Confirmed' : 'Not confirmed' }}</span>
                    @if(!is_null($deltaPct))
                        <span class="pd-pill pd-delta {{ $deltaPct >= 0 ? 'up' : 'down' }}">
                            <i class="mdi {{ $deltaPct >= 0 ? 'mdi-trending-up' : 'mdi-trending-down' }}"></i>
                            {{ $deltaPct >= 0 ? '+' : '' }}{{ $deltaPct }}% vs {{ \Carbon\Carbon::parse($previous->in_date)->format('M Y') }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="pd-hero-side">
                <div class="pd-hero-stat pd-click" data-dd="ytd"><div class="v">{{ $fmt($ytdNet) }}</div><div class="l">{{ $year }} year to date</div></div>
                <div class="pd-hero-stat pd-click" data-dd="net"><div class="v">{{ $employeeCount }}</div><div class="l">Employees paid</div></div>
                <div class="pd-hero-stat pd-click" data-dd="avg"><div class="v">{{ $fmt($avgNet) }}</div><div class="l">Average net pay</div></div>
            </div>
        </div>

        {{-- ================= KPI CARDS ================= --}}
        <div class="pd-grid pd-kpis">
            <div class="pd-card pd-kpi pd-click" data-dd="gross">
                <div class="pd-kpi-icon p"><i class="mdi mdi-cash-multiple"></i></div>
                <div><div class="pd-kpi-label">Gross earnings</div><div class="pd-kpi-value">{{ $fmt($gross) }}</div><div class="pd-kpi-sub">Basic + allowances + commission + OT</div></div>
            </div>
            <div class="pd-card pd-kpi pd-click" data-dd="deductions">
                <div class="pd-kpi-icon r"><i class="mdi mdi-minus-circle-outline"></i></div>
                <div><div class="pd-kpi-label">Deductions</div><div class="pd-kpi-value">{{ $fmt($composition['Deduction']) }}</div><div class="pd-kpi-sub">{{ $gross > 0 ? round($composition['Deduction'] / $gross * 100, 1) : 0 }}% of gross</div></div>
            </div>
            <div class="pd-card pd-kpi pd-click" data-dd="wps">
                <div class="pd-kpi-icon t"><i class="mdi mdi-bank-outline"></i></div>
                <div><div class="pd-kpi-label">WPS payroll</div><div class="pd-kpi-value">{{ $fmt($selected->wpsTotal) }}</div><div class="pd-kpi-sub">{{ $remit['wps_employees'] }} employee(s)</div></div>
            </div>
            <div class="pd-card pd-kpi pd-click" data-dd="nonwps">
                <div class="pd-kpi-icon g"><i class="mdi mdi-wallet-outline"></i></div>
                <div><div class="pd-kpi-label">Non-WPS payroll</div><div class="pd-kpi-value">{{ $fmt($selected->nonWpsTotal) }}</div><div class="pd-kpi-sub">{{ max($employeeCount - $remit['wps_employees'], 0) }} employee(s)</div></div>
            </div>
            @if($loans)
            <div class="pd-card pd-kpi pd-click" data-dd="loans">
                <div class="pd-kpi-icon a"><i class="mdi mdi-hand-coin-outline"></i></div>
                <div><div class="pd-kpi-label">Loans outstanding</div><div class="pd-kpi-value">{{ $fmt($loans['outstanding']) }}</div><div class="pd-kpi-sub">{{ $loans['count'] }} active loan(s)</div></div>
            </div>
            @endif
            @if($headcount)
            <div class="pd-card pd-kpi pd-click" data-dd="employees">
                <div class="pd-kpi-icon p"><i class="mdi mdi-account-group-outline"></i></div>
                <div><div class="pd-kpi-label">Active employees</div><div class="pd-kpi-value">{{ $headcount['active'] }}</div><div class="pd-kpi-sub">{{ $headcount['wps'] }} on WPS</div></div>
            </div>
            @endif
        </div>

        {{-- ================= TREND + COMPOSITION ================= --}}
        <div class="pd-row r-2-1">
            <div class="pd-card">
                <div class="pd-card-title">Monthly net payroll <small>{{ $year }} &middot; click a bar to open that month</small></div>
                <div class="pd-chart tall"><canvas id="trendChart"></canvas></div>
            </div>
            <div class="pd-card">
                <div class="pd-card-title">Pay composition <small>click a slice for details</small></div>
                <div class="pd-chart tall"><canvas id="compChart"></canvas></div>
            </div>
        </div>

        {{-- ================= DEPARTMENTS + ATTENTION/REMIT ================= --}}
        <div class="pd-row r-2-1">
            <div class="pd-card">
                <div class="pd-card-title">Net pay by department <small>click a bar for details</small></div>
                <div class="pd-chart tall"><canvas id="deptChart"></canvas></div>
            </div>
            <div style="display:flex;flex-direction:column;gap:1rem;min-width:0">
                <div class="pd-card">
                    <div class="pd-card-title">Remit progress <button type="button" class="pd-more" data-dd="remit">Batches &rsaquo;</button></div>
                    @php $remitPct = $remit['wps_employees'] > 0 ? round($remit['remitted'] / $remit['wps_employees'] * 100) : 0; @endphp
                    <div class="d-flex justify-content-between mb-1" style="font-size:.82rem;font-weight:700">
                        <span>{{ $remit['remitted'] }} of {{ $remit['wps_employees'] }} remitted</span><span>{{ $remitPct }}%</span>
                    </div>
                    <div class="pd-progress"><span style="width:{{ $remitPct }}%"></span></div>
                    <div class="pd-mini">
                        <div><div class="v">{{ $fmt($remit['wps']) }}</div><div class="l">To bank (WPS)</div></div>
                        <div><div class="v">{{ $fmt($remit['cash']) }}</div><div class="l">Cash portion</div></div>
                        <div><div class="v">{{ $remit['batches'] }}</div><div class="l">Remit batches</div></div>
                    </div>
                    @if((int) $selected->status === 2 && $remit['pending'] > 0)
                        <div class="d-flex gap-2 flex-wrap mt-3"><button type="button" class="pd-link" data-dd="remitpending">View pending</button><a class="pd-link primary" href="{{ url('payroll-calculation.remit/' . $selected->id) }}"><i class="mdi mdi-bank-transfer"></i> Remit now</a></div>
                    @endif
                </div>
                <div class="pd-card">
                    <div class="pd-card-title">Needs attention</div>
                    @forelse($alerts as $a)
                        @if(!empty($a['dd']))
                            <div class="pd-alert pd-click {{ $a['level'] }}" data-dd="{{ $a['dd'] }}"><i class="mdi {{ $a['icon'] }}"></i><span>{{ $a['text'] }}</span></div>
                        @elseif(!empty($a['url']))
                            <a class="pd-alert pd-click {{ $a['level'] }}" href="{{ $a['url'] }}"><i class="mdi {{ $a['icon'] }}"></i><span>{{ $a['text'] }}</span></a>
                        @else
                            <div class="pd-alert {{ $a['level'] }}"><i class="mdi {{ $a['icon'] }}"></i><span>{{ $a['text'] }}</span></div>
                        @endif
                    @empty
                        <div class="pd-alert ok"><i class="mdi mdi-check-circle-outline"></i><span>Everything is up to date</span></div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ================= HR SNAPSHOT ================= --}}
        @if($hr)
        <div class="pd-row r-2-1">
            <div class="pd-card">
                <div class="pd-card-title">Headcount by department <small>click a bar for the employee list</small></div>
                <div class="pd-chart tall"><canvas id="hrDeptChart"></canvas></div>
            </div>
            <div class="pd-card">
                <div class="pd-card-title">Workforce today</div>
                <ul class="pd-list">
                    <li class="pd-click" data-dd="employees"><span class="name">Active employees</span><span class="amt">{{ $hr['active'] }}</span></li>
                    <li class="pd-click" data-dd="onleave"><span class="name">On leave today</span><span class="amt">{{ $hr['onLeave'] }}</span></li>
                    <li class="pd-click" data-dd="employees" data-key="wps"><span class="name">Paid through WPS</span><span class="amt">{{ $hr['wps'] }}</span></li>
                    <li class="pd-click" data-dd="employees" data-key="nonwps"><span class="name">Non-WPS (cash / other)</span><span class="amt">{{ $hr['nonWps'] }}</span></li>
                    @if($loans)
                        <li class="pd-click" data-dd="loans"><span class="name">Active loans</span><span class="amt">{{ $loans['count'] }}</span></li>
                    @endif
                    <li class="pd-click" data-dd="noentity"><span class="name">WPS without entity</span><span class="amt {{ $hr['noEntity'] ? 'ded' : '' }}">{{ $hr['noEntity'] }}</span></li>
                </ul>
            </div>
        </div>
        @endif

        {{-- ================= TOP LISTS ================= --}}
        <div class="pd-row r-1-1">
            <div class="pd-card">
                <div class="pd-card-title">Highest net pay <button type="button" class="pd-more" data-dd="net">View all &rsaquo;</button></div>
                <ul class="pd-list">
                    @foreach($topEarners as $i => $e)
                        <li>
                            <span class="name"><span class="pd-rank">{{ $i + 1 }}</span>{{ $e['name'] }}<small>{{ $e['dept'] }} &middot; {{ $e['wps'] ? 'WPS' : 'Non-WPS' }}</small></span>
                            <span class="amt">{{ $fmt($e['net']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="pd-card">
                <div class="pd-card-title">Largest deductions <button type="button" class="pd-more" data-dd="deductions">View all &rsaquo;</button></div>
                <ul class="pd-list">
                    @forelse($topDeductions as $i => $d)
                        <li class="pd-click" data-dd="deductions">
                            <span class="name"><span class="pd-rank">{{ $i + 1 }}</span>{{ $d['name'] }}</span>
                            <span class="amt ded">&minus;{{ $fmt($d['amount']) }}</span>
                        </li>
                    @empty
                        <li><span class="name" style="color:var(--pd-muted)">No deductions this period</span></li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- ================= RECENT PAYROLLS ================= --}}
        <div class="pd-card">
            <div class="pd-card-title">Payroll runs in {{ $year }} <small>latest first</small></div>
            <div class="pd-table-wrap">
                <table class="pd-table">
                    <thead>
                        <tr><th>Period</th><th>Date</th><th>Invoice</th><th class="num">Employees</th><th class="num">WPS</th><th class="num">Non-WPS</th><th class="num">Net total</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach($recent as $c)
                            <tr>
                                <td><strong>{{ \Carbon\Carbon::parse($c->in_date)->format('F Y') }}</strong></td>
                                <td>{{ sys_date($c->in_date) }}</td>
                                <td>{{ $c->invoice_no }}</td>
                                <td class="num">{{ collect($trend)->firstWhere('id', $c->id)['employees'] ?? 0 }}</td>
                                <td class="num">{{ $fmt($c->wpsTotal) }}</td>
                                <td class="num">{{ $fmt($c->nonWpsTotal) }}</td>
                                <td class="num"><strong>{{ $fmt($c->net_total) }}</strong></td>
                                <td><span class="pd-badge {{ (int) $c->status === 2 ? 'ok' : 'draft' }}">{{ (int) $c->status === 2 ? 'Confirmed' : 'Draft' }}</span></td>
                                <td class="num"><a class="pd-link" href="{{ route('payroll-calculation.view', $c->id) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @endif
    </div>
  </div>
</div>

@if(!$empty)
<div class="dd-overlay" id="ddOverlay"></div>
<aside class="dd-drawer" id="ddDrawer" aria-hidden="true" role="dialog" aria-labelledby="ddTitle">
    <div class="dd-head">
        <div><h5 class="dd-title" id="ddTitle"></h5><p class="dd-sub" id="ddSub"></p></div>
        <button type="button" class="dd-close" id="ddClose" aria-label="Close">&times;</button>
    </div>
    <div class="dd-tools">
        <input type="search" class="dd-search" id="ddSearch" placeholder="Search..." autocomplete="off">
        <span class="dd-count" id="ddCount"></span>
        <button type="button" class="pd-link" id="ddCsv"><i class="mdi mdi-download"></i> CSV</button>
    </div>
    <div class="dd-body" id="ddBody"></div>
</aside>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') { return; }

    const DEC     = {{ (int) $dec }};
    const trend   = @json($trend);
    const comp    = @json($composition);
    const dept    = @json($deptJson);
    const hrDept  = @json($hrDeptJson);
    const selId   = {{ (int) $selected->id }};
    const DD_URL  = "{{ route('payroll-dashboard.detail') }}";
    const PAGE_URL = "{{ route('payroll-dashboard') }}";
    const YEAR    = {{ (int) $year }};

    const INK = '#1e1b3a', MUTED = '#7c7a92', LINE = '#e7e5f0';
    const C = { primary:'#4f46c7', primaryLight:'#a79df2', green:'#0d9367', teal:'#0a8fa8', amber:'#e0a030', red:'#d64545' };
    const nf  = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
    const nfs = new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 });

    Chart.defaults.font.family = "'Nunito', system-ui, sans-serif";
    Chart.defaults.color = MUTED;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;

    // ---------- Drill-down drawer ----------
    const $ = id => document.getElementById(id);
    const drawer = $('ddDrawer'), overlay = $('ddOverlay'), body = $('ddBody');
    let ddData = null, ddSort = { key: null, dir: 1 };

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // date / short columns never wrap (a date split over two lines is unreadable)
    const NOWRAP = ['date', 'next', 'from', 'to', 'status', 'type', 'loan', 'ref', 'invoice', 'period'];
    const cell = (col, v) => col.type === 'money' ? nf.format(v ?? 0) : (col.type === 'int' ? (v ?? 0) : esc(v));

    function closeDD() { drawer.classList.remove('open'); overlay.classList.remove('open'); drawer.setAttribute('aria-hidden', 'true'); }

    function renderDD() {
        if (!ddData) { return; }
        const q = $('ddSearch').value.trim().toLowerCase();
        let rows = ddData.rows.filter(r => !q || ddData.columns.some(c => String(r[c.key] ?? '').toLowerCase().includes(q)));
        if (ddSort.key) {
            rows = rows.slice().sort((a, b) => {
                const x = a[ddSort.key], y = b[ddSort.key];
                return (typeof x === 'number' && typeof y === 'number' ? x - y : String(x ?? '').localeCompare(String(y ?? ''), undefined, { numeric: true })) * ddSort.dir;
            });
        }
        $('ddCount').textContent = rows.length + ' of ' + ddData.rows.length;
        if (!rows.length) { body.innerHTML = '<div class="dd-state">Nothing to show</div>'; return; }
        let h = '<table class="dd-table"><thead><tr>' + ddData.columns.map(c =>
            '<th class="' + (c.type ? 'num' : '') + '" data-sort="' + c.key + '">' + esc(c.label) + (ddSort.key === c.key ? (ddSort.dir > 0 ? ' &#9650;' : ' &#9660;') : '') + '</th>').join('') + '</tr></thead><tbody>';
        rows.forEach(r => { h += '<tr>' + ddData.columns.map(c => '<td class="' + (c.type ? 'num' : '') + (NOWRAP.includes(c.key) ? ' nw' : '') + '">' + cell(c, r[c.key]) + '</td>').join('') + '</tr>'; });
        h += '</tbody>';
        if (ddData.totals) {
            h += '<tfoot><tr>' + ddData.columns.map((c, i) => '<td class="' + (c.type ? 'num' : '') + '">' + (i === 0 ? esc(ddData.totals.__label) : (c.key in ddData.totals ? cell(c, ddData.totals[c.key]) : '')) + '</td>').join('') + '</tr></tfoot>';
        }
        body.innerHTML = h + '</table>';
    }

    function openDD(type, key) {
        ddData = null; ddSort = { key: null, dir: 1 }; $('ddSearch').value = ''; $('ddCount').textContent = '';
        $('ddTitle').textContent = 'Loading...'; $('ddSub').textContent = '';
        body.innerHTML = '<div class="dd-state">Loading...</div>';
        drawer.classList.add('open'); overlay.classList.add('open'); drawer.setAttribute('aria-hidden', 'false');
        const url = DD_URL + '?type=' + encodeURIComponent(type) + '&key=' + encodeURIComponent(key || '') + '&calc=' + selId;
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(r => r.ok ? r.json() : r.json().catch(() => ({})).then(j => { throw new Error(j.message || ('Request failed (' + r.status + ')')); }))
            .then(d => { ddData = d; $('ddTitle').textContent = d.title; $('ddSub').textContent = d.subtitle || ''; renderDD(); })
            .catch(err => { $('ddTitle').textContent = 'Could not load details'; body.innerHTML = '<div class="dd-state err">' + esc(err.message) + '</div>'; });
    }
    window.openDD = openDD;

    document.addEventListener('click', e => {
        const t = e.target.closest('[data-dd]');
        if (t) { e.preventDefault(); openDD(t.dataset.dd, t.dataset.key || ''); return; }
        const th = e.target.closest('#ddBody th[data-sort]');
        if (th) { ddSort = { key: th.dataset.sort, dir: ddSort.key === th.dataset.sort ? -ddSort.dir : 1 }; renderDD(); }
    });
    $('ddClose').addEventListener('click', closeDD);
    overlay.addEventListener('click', closeDD);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeDD(); } });
    $('ddSearch').addEventListener('input', renderDD);
    $('ddCsv').addEventListener('click', () => {
        if (!ddData) { return; }
        const q = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const lines = [ddData.columns.map(c => q(c.label)).join(',')]
            .concat(ddData.rows.map(r => ddData.columns.map(c => q(r[c.key])).join(',')));
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' }));
        a.download = (ddData.title || 'details').replace(/[^\w]+/g, '_') + '.csv';
        document.body.appendChild(a); a.click(); a.remove();
    });

    // 1) Monthly trend - stacked WPS / Non-WPS, selected month highlighted
    new Chart(document.getElementById('trendChart'), {
        type: 'bar',
        data: {
            labels: trend.map(t => t.label),
            datasets: [
                { label: 'WPS', data: trend.map(t => t.wps),
                  backgroundColor: trend.map(t => t.id === selId ? C.primary : '#8d85e8'), borderRadius: 6, stack: 's' },
                { label: 'Non-WPS', data: trend.map(t => t.nonWps),
                  backgroundColor: trend.map(t => t.id === selId ? C.green : '#7fd3b6'), borderRadius: 6, stack: 's' }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            onClick: (e, els) => { if (els.length) { window.location = PAGE_URL + '?year=' + YEAR + '&calc=' + trend[els[0].index].id; } },
            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            scales: {
                x: { stacked: true, grid: { display: false } },
                y: { stacked: true, grid: { color: LINE }, border: { display: false }, ticks: { callback: v => nfs.format(v) } }
            },
            plugins: {
                tooltip: { callbacks: {
                    afterTitle: items => trend[items[0].dataIndex].invoice,
                    footer: items => 'Net total: ' + nf.format(trend[items[0].dataIndex].net) + '  |  ' + trend[items[0].dataIndex].employees + ' employees'
                } }
            }
        }
    });

    // 2) Composition doughnut (earnings vs deductions)
    const compItems = [
        ['Basic', comp.Basic, C.primary], ['Allowances', comp.Allowance, C.teal],
        ['Commission', comp.Commission, C.green], ['OT', comp.OT, C.amber], ['Deductions', comp.Deduction, C.red]
    ].filter(i => i[1] > 0);
    new Chart(document.getElementById('compChart'), {
        type: 'doughnut',
        data: { labels: compItems.map(i => i[0]), datasets: [{ data: compItems.map(i => i[1]), backgroundColor: compItems.map(i => i[2]), borderWidth: 2, borderColor: '#fff' }] },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '64%',
            onClick: (e, els) => { if (els.length) { openDD('comp', compItems[els[0].index][0]); } },
            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: ctx => ' ' + ctx.label + ': ' + nf.format(ctx.parsed) } }
            }
        }
    });

    // 3) Department split (horizontal bars)
    const deptEl = document.getElementById('deptChart');
    deptEl.parentElement.style.height = Math.max(260, dept.length * 34 + 40) + 'px';
    new Chart(deptEl, {
        type: 'bar',
        data: { labels: dept.map(d => d.name), datasets: [{ label: 'Net pay', data: dept.map(d => d.net), backgroundColor: C.primary, borderRadius: 6, barThickness: 18 }] },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            onClick: (e, els) => { if (els.length) { openDD('dept', dept[els[0].index].name); } },
            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            scales: {
                x: { grid: { color: LINE }, border: { display: false }, ticks: { callback: v => nfs.format(v) } },
                y: { grid: { display: false } }
            },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ' ' + nf.format(ctx.parsed.x) + '  (' + dept[ctx.dataIndex].count + ' employees)' } }
            }
        }
    });

    // 4) HR - headcount by department
    const hrEl = document.getElementById('hrDeptChart');
    if (hrEl) {
        hrEl.parentElement.style.height = Math.max(260, hrDept.length * 34 + 40) + 'px';
        new Chart(hrEl, {
            type: 'bar',
            data: { labels: hrDept.map(d => d.name), datasets: [{ label: 'Employees', data: hrDept.map(d => d.count), backgroundColor: C.teal, borderRadius: 6, barThickness: 18 }] },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                onClick: (e, els) => { if (els.length) { openDD('hrdept', hrDept[els[0].index].name); } },
                onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
                scales: { x: { grid: { color: LINE }, border: { display: false }, ticks: { precision: 0 } }, y: { grid: { display: false } } },
                plugins: { legend: { display: false } }
            }
        });
    }
})();
</script>
@endif

@endsection
