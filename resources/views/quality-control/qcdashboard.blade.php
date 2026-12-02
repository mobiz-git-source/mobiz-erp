@extends('layouts.layout')

@section('content')
<style>
    .qcd { --ink:#0f172a; --muted:var(--mz-muted); --line:#e2e8f0; --card:#ffffff; --bg:#f6f8fb;
           --ok:#16a34a; --ok-bg:#dcfce7; --bad:#dc2626; --bad-bg:#fee2e2; --warn:#d97706; --warn-bg:#fef3c7;
           --acc:#2563eb; --acc-bg:#dbeafe; font-size:14px; color:var(--ink); }
    .qcd .wrap { padding:24px 28px 32px; }
    @media (max-width: 768px) { .qcd .wrap { padding:16px; } }
    .qcd .head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:12px; margin-bottom:20px; }
    .qcd h1 { font-size:22px; font-weight:700; margin:0; letter-spacing:-.01em; }
    .qcd .sub { color:var(--muted); font-size:13px; margin-top:2px; }
    .qcd .filters { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; }
    .qcd .filters label { display:block; font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.04em; margin-bottom:2px; }
    .qcd .filters input, .qcd .filters select { height:36px; border:1px solid var(--line); border-radius:8px; padding:0 10px; background:#fff; min-width:140px; }
    .qcd .btn-q { height:36px; border-radius:8px; padding:0 14px; border:1px solid var(--acc); background:var(--acc); color:#fff; font-weight:600; display:inline-flex; align-items:center; gap:6px; text-decoration:none; }
    .qcd .btn-q.ghost { background:#fff; color:var(--acc); }
    .qcd .btn-q:hover { opacity:.92; text-decoration:none; }
    .qcd .chips { display:flex; gap:6px; margin-top:8px; flex-wrap:wrap; }
    .qcd .chip { font-size:12px; padding:4px 10px; border-radius:999px; border:1px solid var(--line); background:#fff; color:var(--muted); cursor:pointer; }
    .qcd .chip:hover { border-color:var(--acc); color:var(--acc); }

    .qcd .kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:16px; margin-bottom:20px; }
    .qcd .kpi { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:14px 16px; position:relative; overflow:hidden; }
    .qcd .kpi::before { content:""; position:absolute; left:0; top:0; bottom:0; width:4px; background:var(--k,var(--acc)); }
    .qcd .kpi .lbl { color:var(--muted); font-size:12px; font-weight:600; text-transform:uppercase; letter-spacing:.04em; }
    .qcd .kpi .val { font-size:26px; font-weight:700; margin-top:4px; line-height:1.1; font-variant-numeric:tabular-nums; }
    .qcd .kpi .meta { font-size:12px; color:var(--muted); margin-top:4px; }
    .qcd .up { color:var(--ok); } .qcd .down { color:var(--bad); }
    .qcd .kpi.click { cursor:pointer; transition:.15s; }
    .qcd .kpi.click:hover { box-shadow:0 6px 18px rgba(15,23,42,.08); transform:translateY(-1px); border-color:#cbd5e1; }
    .qcd .kpi.click::after { content:"View ›"; position:absolute; right:12px; top:12px; font-size:11px; color:var(--acc); font-weight:600; opacity:0; transition:.15s; }
    .qcd .kpi.click:hover::after, .qcd .kpi.click:focus::after { opacity:1; }

    .qcd .mdl { position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:2000; display:none; align-items:flex-start; justify-content:center; padding:5vh 16px; }
    .qcd .mdl.on { display:flex; }
    .qcd .mdl-box { background:#fff; border-radius:14px; width:min(1200px,100%); max-height:90vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); }
    .qcd .mdl-h { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding:16px 20px; border-bottom:1px solid var(--line); }
    .qcd .mdl-h h3 { font-size:17px; font-weight:700; margin:0; }
    .qcd .mdl-h .sub2 { color:var(--muted); font-size:12px; margin-top:2px; }
    .qcd .mdl-tools { display:flex; gap:8px; align-items:center; padding:12px 20px 0; flex-wrap:wrap; }
    .qcd .mdl-tools input { flex:1; min-width:200px; height:36px; border:1px solid var(--line); border-radius:8px; padding:0 12px; }
    .qcd .mdl-tools .cnt { color:var(--muted); font-size:12px; }
    .qcd .mdl-b { padding:12px 20px 20px; overflow:auto; }
    .qcd .mdl-x { border:0; background:#f1f5f9; width:34px; height:34px; border-radius:8px; font-size:20px; line-height:1; cursor:pointer; color:var(--muted); }
    .qcd .mdl-x:hover { background:#e2e8f0; color:var(--ink); }
    .qcd .p-Missing { background:var(--bad-bg); color:var(--bad); }
    .qcd .batch { font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-size:12px; background:#f1f5f9; border-radius:6px; padding:1px 6px; }
    .qcd .loading { text-align:center; padding:40px; color:var(--muted); }
    .qcd .mdl-b td.nw, .qcd .mdl-b th { white-space:nowrap; }
    .qcd .mdl-b td.wrap { min-width:180px; }

    .qcd .grid { display:grid; grid-template-columns:repeat(12,1fr); gap:20px; }
    .qcd .card-q { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:18px 20px; min-width:0; }
    .qcd .card-q h3 { font-size:15px; font-weight:700; margin:0 0 2px; }
    .qcd .card-q .hint { color:var(--muted); font-size:12px; margin-bottom:12px; }
    .qcd .c4{grid-column:span 4} .qcd .c5{grid-column:span 5} .qcd .c6{grid-column:span 6} .qcd .c7{grid-column:span 7} .qcd .c8{grid-column:span 8} .qcd .c12{grid-column:span 12}
    @media (max-width: 1100px){ .qcd .c4,.qcd .c5,.qcd .c6,.qcd .c7,.qcd .c8{grid-column:span 12} }

    .qcd table.t { width:100%; border-collapse:collapse; font-size:13px; }
    .qcd table.t th { text-align:left; color:var(--mz-th-color); font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.04em; padding:8px; border-bottom:1px solid var(--line); white-space:nowrap; }
    .qcd table.t td { padding:8px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .qcd table.t tr:hover td { background:#f8fafc; }
    .qcd .num, .qcd table.t th.num { text-align:right; font-variant-numeric:tabular-nums; }
    .qcd table.t td.nw { white-space:nowrap; }
    #recentTable td { white-space:nowrap; }
    #recentTable td.wrap { white-space:normal; min-width:160px; }
    .qcd .row-drill { cursor:pointer; border-radius:6px; padding:3px 4px; margin:0 -4px 5px; transition:background .12s; }
    .qcd .row-drill:hover { background:#f1f5f9; }
    .qcd tr.row-drill:hover td { background:#f1f5f9; }
    .qcd .scroll { max-height:360px; overflow:auto; }
    .qcd .pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; }
    .qcd .p-Approved{background:var(--ok-bg);color:var(--ok)} .qcd .p-Rejected{background:var(--bad-bg);color:var(--bad)} .qcd .p-Hold{background:var(--warn-bg);color:var(--warn)}
    .qcd .bar { height:8px; background:#f1f5f9; border-radius:99px; overflow:hidden; display:flex; }
    .qcd .bar span { display:block; height:100%; }
    .qcd .empty { color:var(--muted); text-align:center; padding:24px 8px; font-size:13px; }
    .qcd a.lnk { color:var(--acc); font-weight:600; }
    .qcd .trace { color:var(--acc); font-size:12px; white-space:nowrap; }
    .qcd .gauge { display:flex; align-items:center; gap:16px; }
    .qcd .ring { width:110px; height:110px; flex:0 0 auto; }
    .qcd .legend-mini { font-size:12px; color:var(--muted); }
    .qcd .legend-mini b { color:var(--ink); }
</style>

<div class="main-panel">
  <div class="content-wrapper">
    <div class="qcd">
    <div class="wrap">

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="head">
            <div>
                <h1><i class="mdi mdi-shield-check-outline"></i> Quality Control Dashboard</h1>
                <div class="sub">{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} · inspections, rejections, holds, expiry and traceability</div>
            </div>
            <form method="GET" action="{{ route('qc.dashboard') }}" class="filters" id="qcFilter">
                <div><label>From</label><input type="date" name="from_date" value="{{ $from->toDateString() }}"></div>
                <div><label>To</label><input type="date" name="to_date" value="{{ $to->toDateString() }}"></div>
                <div><label>Type</label>
                    <select name="type_id">
                        <option value="">All types</option>
                        @foreach ($types as $t)
                            <option value="{{ $t->id }}" @selected($typeId == $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label>Supplier</label>
                    <select name="supplier_id">
                        <option value="">All suppliers</option>
                        @foreach ($suppliers as $s)
                            <option value="{{ $s->id }}" @selected($supplierId == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn-q" type="submit"><i class="mdi mdi-filter-variant"></i> Apply</button>
                <a class="btn-q ghost" href="{{ route('qc.batch-trace') }}"><i class="mdi mdi-source-branch"></i> Batch Trace</a>
            <a class="btn-q ghost" href="{{ route('qc.recall.index') }}"><i class="mdi mdi-alert-octagon-outline"></i> Recalls</a>
                <a class="btn-q ghost" href="{{ route('quality-control.create') }}"><i class="mdi mdi-plus"></i> New QC</a>
            </form>
        </div>
        <div class="chips" style="margin:-8px 0 20px">
            <span class="chip" data-range="today">Today</span>
            <span class="chip" data-range="7">Last 7 days</span>
            <span class="chip" data-range="30">Last 30 days</span>
            <span class="chip" data-range="month">This month</span>
            <span class="chip" data-range="quarter">This quarter</span>
            <span class="chip" data-range="year">This year</span>
        </div>

        {{-- ── KPIs ─────────────────────────────────────────────── --}}
        @php
            $delta = function ($v, $goodWhenUp = true) {
                if ($v === null) return '<span>no previous data</span>';
                $up = $v >= 0; $good = $goodWhenUp ? $up : !$up;
                return '<span class="' . ($v == 0 ? '' : ($good ? 'up' : 'down')) . '">' . ($up ? '▲ ' : '▼ ') . abs($v) . '</span> vs previous period';
            };
        @endphp
        <div class="kpis">
            <div class="kpi click" style="--k:var(--acc)" data-drill="total" tabindex="0" role="button" title="Show the records behind this number">
                <div class="lbl">Inspections</div>
                <div class="val">{{ number_format($kpis['total']) }}</div>
                <div class="meta">{!! $kpis['total_delta'] === null ? 'no previous data' : str_replace(' vs', '% vs', $delta($kpis['total_delta'])) !!}</div>
            </div>
            <div class="kpi click" style="--k:var(--ok)" data-drill="approved" tabindex="0" role="button" title="Show the records behind this number">
                <div class="lbl">Pass rate</div>
                <div class="val">{{ $kpis['pass_rate'] }}%</div>
                <div class="meta">{{ number_format($kpis['approved']) }} approved</div>
            </div>
            <div class="kpi click" style="--k:var(--bad)" data-drill="rejected" tabindex="0" role="button" title="Show the records behind this number">
                <div class="lbl">Rejection rate</div>
                <div class="val">{{ $kpis['rejection_rate'] }}%</div>
                <div class="meta">{{ number_format($kpis['rejected']) }} rejected · {!! $kpis['rejection_delta'] === null ? 'no previous data' : str_replace(' vs', ' pts vs', $delta($kpis['rejection_delta'], false)) !!}</div>
            </div>
            <div class="kpi click" style="--k:var(--warn)" data-drill="hold" tabindex="0" role="button" title="Show the records behind this number">
                <div class="lbl">On hold (open)</div>
                <div class="val">{{ number_format($kpis['hold_open']) }}</div>
                <div class="meta">{{ number_format($kpis['hold_period']) }} put on hold this period</div>
            </div>
            <div class="kpi click" style="--k:#7c3aed" data-drill="param_fail" tabindex="0" role="button" title="Show the records behind this number">
                <div class="lbl">Parameter fail rate</div>
                <div class="val">{{ $kpis['param_fail_rate'] }}%</div>
                <div class="meta">across {{ number_format($kpis['tests']) }} parameter tests</div>
            </div>
            <div class="kpi click" style="--k:#0891b2" data-drill="coverage" tabindex="0" role="button" title="Show the records behind this number">
                <div class="lbl">Receipt QC coverage</div>
                <div class="val">{{ $kpis['coverage_rate'] === null ? '—' : $kpis['coverage_rate'] . '%' }}</div>
                <div class="meta">{{ $kpis['coverage_checked'] }} of {{ $kpis['coverage_total'] }} GRN batches inspected</div>
            </div>
        </div>

        <div class="grid">

            {{-- Trend --}}
            <div class="card-q c8">
                <h3>Inspection outcomes over time</h3>
                <div class="hint">Daily count of QC records by final status</div>
                <div style="height:280px"><canvas id="trendChart"></canvas></div>
            </div>

            {{-- Outcome split --}}
            <div class="card-q c4">
                <h3>Outcome split</h3>
                <div class="hint">Share of inspections in the period</div>
                @if ($kpis['total'] > 0)
                    <div style="height:200px"><canvas id="splitChart"></canvas></div>
                    <div class="legend-mini" style="display:flex;justify-content:space-around;margin-top:10px">
                        <div><b>{{ $kpis['approved'] }}</b> Approved</div>
                        <div><b>{{ $kpis['rejected'] }}</b> Rejected</div>
                        <div><b>{{ $kpis['hold_period'] }}</b> Hold</div>
                    </div>
                @else
                    <div class="empty">No inspections in this period.</div>
                @endif
            </div>

            {{-- Pareto --}}
            <div class="card-q c7">
                <h3>Top failing parameters</h3>
                <div class="hint">Parameters with the most "Fail" results — fix the top few to remove most failures</div>
                @if ($pareto->isNotEmpty())
                    <div style="height:280px"><canvas id="paretoChart"></canvas></div>
                @else
                    <div class="empty">No parameter failures in this period. 🎉</div>
                @endif
            </div>

            {{-- By type --}}
            <div class="card-q c5">
                <h3>By QC type</h3>
                <div class="hint">Volume and outcome per parameter type</div>
                @forelse ($byType as $t)
                    <div style="margin-bottom:12px">
                        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px">
                            <b>{{ $t['name'] }}</b>
                            <span style="color:var(--muted)">{{ $t['total'] }} · {{ $t['rejection_rate'] }}% rejected</span>
                        </div>
                        <div class="bar">
                            <span style="width:{{ $t['total'] ? $t['Approved'] / $t['total'] * 100 : 0 }}%;background:var(--ok)"></span>
                            <span style="width:{{ $t['total'] ? $t['Hold'] / $t['total'] * 100 : 0 }}%;background:var(--warn)"></span>
                            <span style="width:{{ $t['total'] ? $t['Rejected'] / $t['total'] * 100 : 0 }}%;background:var(--bad)"></span>
                        </div>
                    </div>
                @empty
                    <div class="empty">No data.</div>
                @endforelse
            </div>

            {{-- Supplier scorecard --}}
            <div class="card-q c7">
                <h3>Supplier scorecard</h3>
                <div class="hint">Top 10 suppliers by inspection volume</div>
                <div class="scroll">
                    <table class="t">
                        <thead><tr><th>Supplier</th><th class="num">Inspections</th><th class="num">Approved</th><th class="num">Hold</th><th class="num">Rejected</th><th style="width:30%">Quality</th></tr></thead>
                        <tbody>
                        @forelse ($suppliersScore as $s)
                            @php $pr = $s['total'] ? round($s['Approved'] / $s['total'] * 100, 1) : 0; @endphp
                            <tr>
                                <td>{{ $s['name'] }}</td>
                                <td class="num">{{ $s['total'] }}</td>
                                <td class="num">{{ $s['Approved'] }}</td>
                                <td class="num">{{ $s['Hold'] }}</td>
                                <td class="num" style="{{ $s['Rejected'] ? 'color:var(--bad);font-weight:700' : '' }}">{{ $s['Rejected'] }}</td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:8px">
                                        <div class="bar" style="flex:1"><span style="width:{{ $pr }}%;background:{{ $pr >= 95 ? 'var(--ok)' : ($pr >= 85 ? 'var(--warn)' : 'var(--bad)') }}"></span></div>
                                        <span style="font-size:12px;width:44px;text-align:right">{{ $pr }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No data.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Rejected products + inspectors --}}
            <div class="card-q c5">
                <h3>Most rejected products</h3>
                <div class="hint">Count of rejected QC records · click a product to see them</div>
                @forelse ($topRejected as $r)
                    @php $max = max($topRejected->max('count'), 1); @endphp
                    <div class="row-drill" data-drill="rejected" data-product-id="{{ $r['product_id'] }}" tabindex="0" role="button" title="Show the rejected inspections of this product" style="display:flex;align-items:center;gap:10px;font-size:13px">
                        <div style="width:42%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $r['name'] }}">{{ $r['name'] }}</div>
                        <div class="bar" style="flex:1"><span style="width:{{ $r['count'] / $max * 100 }}%;background:var(--bad)"></span></div>
                        <b style="width:28px;text-align:right">{{ $r['count'] }}</b>
                    </div>
                @empty
                    <div class="empty">No rejections in this period.</div>
                @endforelse

                <h3 style="margin-top:18px">Inspector activity</h3>
                <div class="hint">QC records created per user · click a user to see them</div>
                <table class="t">
                    <thead><tr><th>User</th><th class="num">Inspections</th><th class="num">Rejected</th></tr></thead>
                    <tbody>
                    @forelse ($inspectors as $i)
                        <tr class="row-drill" data-drill="total" data-user-id="{{ $i['user_id'] }}" tabindex="0" role="button" title="Show this user's inspections"><td>{{ $i['name'] }}</td><td class="num">{{ $i['count'] }}</td><td class="num">{{ $i['rejected'] }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="empty">No data.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Hold queue --}}
            <div class="card-q c6">
                <h3><i class="mdi mdi-pause-circle-outline" style="color:var(--warn)"></i> Open hold queue</h3>
                <div class="hint">Batches waiting for a decision — oldest first (all dates)</div>
                <div class="scroll">
                    <table class="t">
                        <thead><tr><th>QC #</th><th>Product</th><th>Batch</th><th>Supplier</th><th class="num">Age</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($holdQueue as $h)
                            <tr>
                                <td><a class="lnk" href="{{ route('quality-control.show', $h['id']) }}">{{ $h['qc_number'] }}</a></td>
                                <td>{{ $h['product'] }}</td>
                                <td>{{ $h['batch'] }}</td>
                                <td>{{ $h['supplier'] }}</td>
                                <td class="num" style="{{ $h['days'] > 7 ? 'color:var(--bad);font-weight:700' : '' }}">{{ $h['days'] }}d</td>
                                <td><a class="trace" href="{{ route('qc.batch-trace', ['batch' => $h['batch'], 'product_id' => $h['product_id']]) }}"><i class="mdi mdi-source-branch"></i> Trace</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Nothing on hold.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Expiry watch --}}
            <div class="card-q c6">
                <h3><i class="mdi mdi-calendar-alert" style="color:var(--bad)"></i> Expiry watch</h3>
                <div class="hint">Approved batches still in stock that expire within {{ $expiryDays }} days (or already expired)</div>
                <div class="scroll">
                    <table class="t">
                        <thead><tr><th>Product</th><th>Batch</th><th>Expiry</th><th class="num">Days</th><th class="num">On hand</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($expiryWatch as $e)
                            <tr>
                                <td>{{ $e['product'] }}</td>
                                <td>{{ $e['batch'] }}</td>
                                <td class="nw">{{ $e['expiry'] }}</td>
                                <td class="num">
                                    <span class="pill {{ $e['days_left'] < 0 ? 'p-Rejected' : ($e['days_left'] <= 7 ? 'p-Hold' : 'p-Approved') }}">
                                        {{ $e['days_left'] < 0 ? 'Expired ' . abs($e['days_left']) . 'd' : $e['days_left'] . 'd' }}
                                    </span>
                                </td>
                                <td class="num">{{ rtrim(rtrim(number_format($e['on_hand'], 3), '0'), '.') }} {{ $e['base_unit'] }}</td>
                                <td><a class="trace" href="{{ route('qc.batch-trace', ['batch' => $e['batch'], 'product_id' => $e['product_id']]) }}"><i class="mdi mdi-source-branch"></i> Trace</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">No approved batches near expiry with stock on hand.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Uninspected receipts --}}
            <div class="card-q c12">
                <h3><i class="mdi mdi-alert-outline" style="color:var(--warn)"></i> Received batches without a QC record</h3>
                <div class="hint">Confirmed GRN receipts in this period whose product + batch has no inspection on file</div>
                <div class="scroll">
                    <table class="t">
                        <thead><tr><th>Received</th><th>GRN</th><th>Supplier</th><th>Product</th><th>Batch</th><th class="num">Qty</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($uninspected as $u)
                            <tr>
                                <td class="nw">{{ $u['date'] }}</td>
                                <td>{{ $u['ref'] }}</td>
                                <td>{{ $u['supplier'] }}</td>
                                <td>{{ $u['product'] }}</td>
                                <td>{{ $u['batch'] }}</td>
                                <td class="num">{{ rtrim(rtrim(number_format($u['qty'], 3), '0'), '.') }} {{ $u['base_unit'] }}</td>
                                <td style="white-space:nowrap">
                                    <a class="trace" href="{{ route('qc.batch-trace', ['batch' => $u['batch'], 'product_id' => $u['product_id']]) }}"><i class="mdi mdi-source-branch"></i> Trace</a>
                                    &nbsp;<a class="trace" href="{{ route('quality-control.create') }}"><i class="mdi mdi-plus"></i> Inspect</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="empty">Every received batch in this period has a QC record.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent --}}
            <div class="card-q c12">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap">
                    <div><h3>Recent inspections</h3><div class="hint">Latest 50 in the period</div></div>
                    <input type="search" id="recentSearch" placeholder="Search QC #, product, batch, supplier…" style="height:34px;border:1px solid var(--line);border-radius:8px;padding:0 10px;min-width:260px">
                </div>
                <div class="scroll" style="max-height:440px">
                    <table class="t" id="recentTable">
                        <thead><tr><th>QC #</th><th>Date</th><th>Type</th><th>Product</th><th>Supplier</th><th>Batch</th><th class="num">Qty</th><th>Expiry</th><th>Status</th><th>By</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($recent as $r)
                            <tr>
                                <td><a class="lnk" href="{{ route('quality-control.show', $r['id']) }}">{{ $r['qc_number'] }}</a></td>
                                <td>{{ $r['date'] }}</td>
                                <td>{{ $r['type'] }}</td>
                                <td class="wrap">{{ $r['product'] }}</td>
                                <td class="wrap">{{ $r['supplier'] }}</td>
                                <td>{{ $r['batch'] }}</td>
                                <td class="num">{{ $r['quantity'] }}</td>
                                <td>{{ $r['expiry'] }}</td>
                                <td><span class="pill p-{{ $r['status'] }}">{{ $r['status'] }}</span></td>
                                <td>{{ $r['user'] }}</td>
                                <td><a class="trace" href="{{ route('qc.batch-trace', ['batch' => $r['batch'], 'product_id' => $r['product_id']]) }}"><i class="mdi mdi-source-branch"></i> Trace</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="empty">No inspections in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="qcd">
    <div class="mdl" id="qcModal" role="dialog" aria-modal="true" aria-labelledby="qcModalTitle">
        <div class="mdl-box">
            <div class="mdl-h">
                <div><h3 id="qcModalTitle"></h3><div class="sub2" id="qcModalSub"></div></div>
                <button type="button" class="mdl-x" id="qcModalClose" aria-label="Close">&times;</button>
            </div>
            <div class="mdl-tools">
                <input type="search" id="qcModalSearch" placeholder="Filter these rows…">
                <span class="cnt" id="qcModalCount"></span>
                <button type="button" class="btn-q ghost" style="height:34px" id="qcModalCsv"><i class="mdi mdi-file-delimited-outline"></i> CSV</button>
            </div>
            <div class="mdl-b" id="qcModalBody"></div>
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
    const C = { ok:'#16a34a', bad:'#dc2626', warn:'#d97706', acc:'#2563eb', grid:'#eef2f7', muted:'#64748b' };
    const trend  = @json($trend);
    const pareto = @json($pareto);
    const split  = { a: {{ $kpis['approved'] }}, r: {{ $kpis['rejected'] }}, h: {{ $kpis['hold_period'] }} };

    if (window.Chart) {
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.color = C.muted;

        new Chart(document.getElementById('trendChart'), {
            type: 'bar',
            data: { labels: trend.labels, datasets: [
                { label:'Approved', data: trend.Approved, backgroundColor: C.ok, borderRadius: 3, stack:'s' },
                { label:'Hold',     data: trend.Hold,     backgroundColor: C.warn, borderRadius: 3, stack:'s' },
                { label:'Rejected', data: trend.Rejected, backgroundColor: C.bad, borderRadius: 3, stack:'s' },
            ]},
            options: { maintainAspectRatio:false, interaction:{ mode:'index', intersect:false },
                plugins:{ legend:{ position:'top', align:'end', labels:{ boxWidth:10, usePointStyle:true } } },
                scales:{ x:{ stacked:true, grid:{ display:false } }, y:{ stacked:true, beginAtZero:true, ticks:{ precision:0 }, grid:{ color:C.grid } } } }
        });

        const sp = document.getElementById('splitChart');
        if (sp) new Chart(sp, {
            type:'doughnut',
            data:{ labels:['Approved','Rejected','Hold'], datasets:[{ data:[split.a, split.r, split.h], backgroundColor:[C.ok, C.bad, C.warn], borderWidth:2, borderColor:'#fff' }] },
            options:{ maintainAspectRatio:false, cutout:'68%', plugins:{ legend:{ display:false } } }
        });

        const pc = document.getElementById('paretoChart');
        if (pc) new Chart(pc, {
            data:{ labels: pareto.map(p => p.name), datasets:[
                { type:'bar', label:'Failures', data: pareto.map(p => p.fails), backgroundColor:C.bad, borderRadius:4, yAxisID:'y' },
                { type:'line', label:'Cumulative %', data: pareto.map(p => p.cum_pct), borderColor:C.acc, backgroundColor:C.acc, tension:.25, pointRadius:3, yAxisID:'y1' },
            ]},
            options:{ maintainAspectRatio:false,
                plugins:{ legend:{ position:'top', align:'end', labels:{ boxWidth:10, usePointStyle:true } },
                    tooltip:{ callbacks:{ afterLabel: (ctx) => ctx.datasetIndex === 0 ? `${pareto[ctx.dataIndex].fail_rate}% of ${pareto[ctx.dataIndex].tests} tests failed` : '' } } },
                scales:{ x:{ grid:{ display:false }, ticks:{ autoSkip:false, maxRotation:40 } },
                    y:{ beginAtZero:true, ticks:{ precision:0 }, grid:{ color:C.grid } },
                    y1:{ position:'right', min:0, max:100, grid:{ display:false }, ticks:{ callback:v => v + '%' } } } }
        });
    }

    // quick date ranges
    const f = document.getElementById('qcFilter');
    const iso = d => d.toISOString().slice(0, 10);
    document.querySelectorAll('.qcd .chip').forEach(ch => ch.addEventListener('click', () => {
        const t = new Date(); let from = new Date(t);
        switch (ch.dataset.range) {
            case '7': from.setDate(t.getDate() - 6); break;
            case '30': from.setDate(t.getDate() - 29); break;
            case 'month': from = new Date(t.getFullYear(), t.getMonth(), 1); break;
            case 'quarter': from = new Date(t.getFullYear(), Math.floor(t.getMonth() / 3) * 3, 1); break;
            case 'year': from = new Date(t.getFullYear(), 0, 1); break;
        }
        const off = d => new Date(d.getTime() - d.getTimezoneOffset() * 60000);
        f.from_date.value = iso(off(from)); f.to_date.value = iso(off(t)); f.submit();
    }));

    // ── card drill-downs ──
    const DRILL_URL = @json(route('qc.dashboard.drill'));
    const DRILL_PARAMS = {!! json_encode(['from_date' => $from->toDateString(), 'to_date' => $to->toDateString(), 'type_id' => $typeId, 'supplier_id' => $supplierId], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!};
    const modal = document.getElementById('qcModal'), mBody = document.getElementById('qcModalBody'),
          mSearch = document.getElementById('qcModalSearch'), mCount = document.getElementById('qcModalCount');
    let drillData = null;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));

    function cell(c, r, traceUrl) {
        const v = r[c.key];
        switch (c.kind) {
            case 'link':   return r[c.href] ? `<a class="lnk" href="${esc(r[c.href])}" target="_blank">${esc(v)}</a>` : esc(v);
            case 'status': return v ? `<span class="pill p-${esc(v)}">${esc(v === 'Missing' ? 'No QC' : v)}</span>` : '';
            case 'batch':  return v ? `<span class="batch">${esc(v)}</span>` : '';
            case 'num':    return esc(v ?? '');
            case 'trace':  return r.batch ? `<a class="trace" href="${esc(traceUrl)}?batch=${encodeURIComponent(r.batch)}&product_id=${encodeURIComponent(r.product_id || '')}"><i class="mdi mdi-source-branch"></i> Trace</a>` : '';
            default:       return esc(v ?? '');
        }
    }

    // Long text (product, supplier, remarks) wraps; everything else stays on one line.
    const WRAP_COLS = ['product', 'supplier', 'remarks', 'parameter', 'observed'];
    const tdClass = c => [c.kind === 'num' ? 'num' : '', WRAP_COLS.includes(c.key) ? 'wrap' : 'nw'].join(' ').trim();

    function openDrill(key, extra = {}) {
        modal.classList.add('on'); document.body.style.overflow = 'hidden';
        document.getElementById('qcModalTitle').textContent = 'Loading…';
        document.getElementById('qcModalSub').textContent = '';
        mBody.innerHTML = '<div class="loading">Loading records…</div>'; mCount.textContent = ''; mSearch.value = ''; drillData = null;
        const params = new URLSearchParams({ type: key });
        Object.entries(extra).forEach(([k, v]) => { if (v) params.set(k, v); });
        Object.entries(DRILL_PARAMS).forEach(([k, v]) => { if (v) params.set(k, v); });
        fetch(DRILL_URL + '?' + params, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(d => {
                if (d.error) throw new Error(d.error);
                drillData = d;
                document.getElementById('qcModalTitle').textContent = d.title;
                document.getElementById('qcModalSub').textContent = d.sub;
                mBody.innerHTML = d.rows.length
                    ? `<table class="t"><thead><tr>${d.columns.map(c => `<th class="${c.kind === 'num' ? 'num' : ''}">${esc(c.label)}</th>`).join('')}</tr></thead>
                       <tbody>${d.rows.map(r => `<tr>${d.columns.map(c => `<td class="${tdClass(c)}">${cell(c, r, d.trace_url)}</td>`).join('')}</tr>`).join('')}</tbody></table>`
                    : '<div class="empty">No records.</div>';
                countRows();
                mSearch.focus();
            })
            .catch(err => { document.getElementById('qcModalTitle').textContent = 'Could not load'; mBody.innerHTML = `<div class="empty">${esc(err.message)}</div>`; });
    }
    function countRows() {
        if (!drillData) return;
        const vis = [...mBody.querySelectorAll('tbody tr')].filter(tr => tr.style.display !== 'none').length;
        mCount.textContent = `${vis} of ${drillData.total} record${drillData.total === 1 ? '' : 's'}` + (drillData.limited ? ` (first ${drillData.shown} loaded)` : '');
    }
    function closeDrill() { modal.classList.remove('on'); document.body.style.overflow = ''; }

    document.querySelectorAll('.qcd [data-drill]').forEach(el => {
        const extra = { product_id: el.dataset.productId || '', user_id: el.dataset.userId || '' };
        el.addEventListener('click', () => openDrill(el.dataset.drill, extra));
        el.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openDrill(el.dataset.drill, extra); } });
    });
    document.getElementById('qcModalClose').addEventListener('click', closeDrill);
    modal.addEventListener('click', e => { if (e.target === modal) closeDrill(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal.classList.contains('on')) closeDrill(); });
    mSearch.addEventListener('input', () => {
        const q = mSearch.value.toLowerCase();
        mBody.querySelectorAll('tbody tr').forEach(tr => tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
        countRows();
    });
    document.getElementById('qcModalCsv').addEventListener('click', () => {
        if (!drillData) return;
        const cols = drillData.columns.filter(c => c.kind !== 'trace');
        const rows = [cols.map(c => c.label), ...drillData.rows.map(r => cols.map(c => r[c.key]))];
        const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\r\n');
        const a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
        a.download = (drillData.title + '-' + DRILL_PARAMS.from_date + '-to-' + DRILL_PARAMS.to_date + '.csv').replace(/[^\w.\-]+/g, '_');
        a.click();
    });

    // recent table search
    const rs = document.getElementById('recentSearch');
    rs && rs.addEventListener('input', () => {
        const q = rs.value.toLowerCase();
        document.querySelectorAll('#recentTable tbody tr').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
})();
</script>
@endsection
