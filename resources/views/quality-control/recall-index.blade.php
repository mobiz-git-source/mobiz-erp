@extends('layouts.layout')

@section('content')
@include('quality-control.partials.recall-ui')

<div class="main-panel">
  <div class="content-wrapper">
    <div class="rc">
    <div class="wrap">

        <div class="head">
            <div>
                <h1><i class="mdi mdi-alert-octagon-outline" style="color:var(--bad)"></i> Product Recall</h1>
                <div class="sub">Mock and actual recalls, traced both ways from a batch · form OS/FSMS/F25</div>
            </div>
            <div class="actions">
                <a class="btn-q ghost" href="{{ route('qc.dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> QC Dashboard</a>
                <a class="btn-q ghost" href="{{ route('qc.batch-trace') }}"><i class="mdi mdi-source-branch"></i> Batch Trace</a>
                <a class="btn-q" href="{{ route('qc.recall.create') }}"><i class="mdi mdi-plus"></i> Start recall</a>
            </div>
        </div>

        @include('quality-control.partials.recall-flash')

        <div class="kpis">
            <div class="kpi" style="--k:var(--warn)">
                <div class="lbl">Open recalls</div>
                <div class="val">{{ $kpis['open'] }}</div>
                <div class="meta">{{ $kpis['open'] ? 'in progress now' : 'nothing in progress' }}</div>
            </div>
            <div class="kpi" style="--k:var(--acc)">
                <div class="lbl">Recalls in {{ now()->year }}</div>
                <div class="val">{{ $kpis['year_total'] }}</div>
                <div class="meta">{{ $kpis['year_mock'] }} mock · {{ $kpis['year_real'] }} actual</div>
            </div>
            <div class="kpi" style="--k:var(--ok)">
                <div class="lbl">Average recovery</div>
                <div class="val">{{ $kpis['avg_pct'] === null ? '—' : round($kpis['avg_pct'], 1) . '%' }}</div>
                <div class="meta">across {{ $kpis['closed'] }} submitted recall{{ $kpis['closed'] == 1 ? '' : 's' }} this year</div>
            </div>
            <div class="kpi" style="--k:var(--vio)">
                <div class="lbl">Completed within 2 hours</div>
                <div class="val">{{ $kpis['within_2h'] === null ? '—' : $kpis['within_2h'] . '%' }}</div>
                <div class="meta">FSMS target for a mock recall</div>
            </div>
        </div>

        <div class="card-q">
            <form method="GET" action="{{ route('qc.recall.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
                <input class="in" style="flex:1;min-width:220px" type="search" name="q" value="{{ request('q') }}" placeholder="Search recall #, product, batch, coordinator, reason…">
                <select class="in" style="width:150px" name="status">
                    <option value="">All statuses</option>
                    @foreach (['Open', 'Submitted'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach
                </select>
                <select class="in" style="width:150px" name="type">
                    <option value="">Mock & actual</option>
                    @foreach (['Mock', 'Actual'] as $s)<option @selected(request('type') === $s)>{{ $s }}</option>@endforeach
                </select>
                <button class="btn-q" type="submit"><i class="mdi mdi-filter-variant"></i> Apply</button>
                @if (request()->hasAny(['q', 'status', 'type']))
                    <a class="btn-q ghost" href="{{ route('qc.recall.index') }}">Clear</a>
                @endif
            </form>

            @if ($recalls->isEmpty())
                <div class="empty">
                    <i class="mdi mdi-shield-search big"></i>
                    @if (request()->hasAny(['q', 'status', 'type']))
                        No recalls match these filters.
                    @else
                        No recalls yet. Run a mock recall to test that every batch can be traced within 2 hours.
                        <div style="margin-top:14px"><a class="btn-q" href="{{ route('qc.recall.create') }}"><i class="mdi mdi-plus"></i> Start a mock recall</a></div>
                    @endif
                </div>
            @else
                <div class="tbl-wrap">
                    <table class="t">
                        <thead><tr>
                            <th>Recall</th><th>Started · duration</th><th>Product · batch</th><th>Reason</th>
                            <th>Coordinator</th><th class="num">Deliveries</th><th style="min-width:130px">Recovered</th><th>Status</th><th></th>
                        </tr></thead>
                        <tbody>
                        @foreach ($recalls as $r)
                            @php $mins = $r->durationMinutes(); $pct = $r->recovery_pct; @endphp
                            <tr>
                                <td class="nw"><a class="lnk" href="{{ route('qc.recall.show', $r->id) }}">{{ $r->recall_no }}</a>
                                    <div style="margin-top:3px"><span class="pill p-{{ $r->recall_type }}">{{ $r->recall_type }}</span></div></td>
                                <td class="nw">{{ $r->started_at->format('d-M-Y H:i') }}
                                    <div class="hint" style="{{ $mins > 120 ? 'color:var(--bad);font-weight:700' : '' }}">{{ $r->durationLabel() }}{{ $r->isOpen() ? ' so far' : '' }}</div></td>
                                <td style="min-width:180px">{{ optional($r->product)->name ?? '—' }}<div><span class="batch">{{ $r->batch }}</span></div></td>
                                <td style="max-width:180px" title="{{ $r->reason }}"><div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $r->reason }}</div></td>
                                <td class="nw">{{ $r->coordinator }}</td>
                                <td class="num">{{ $r->lines_count }}</td>
                                <td>
                                    @if ($pct === null)
                                        <span class="muted">—</span>
                                    @else
                                        <div style="display:flex;align-items:center;gap:8px">
                                            <div class="bar" style="flex:1"><span style="width:{{ $pct }}%;background:{{ $pct >= 100 ? 'var(--ok)' : ($pct >= 80 ? 'var(--warn)' : 'var(--bad)') }}"></span></div>
                                            <b style="font-size:12px;width:44px;text-align:right">{{ rtrim(rtrim(number_format($pct, 1), '0'), '.') }}%</b>
                                        </div>
                                    @endif
                                </td>
                                <td><span class="pill p-{{ $r->status }}">{{ $r->status }}</span></td>
                                <td class="nw">
                                    <a class="btn-q sm ghost" href="{{ route('qc.recall.show', $r->id) }}" title="Open"><i class="mdi mdi-arrow-right"></i></a>
                                    @if (!$r->isOpen())<a class="btn-q sm ghost" target="_blank" href="{{ route('qc.recall.print', $r->id) }}" title="F25 report (print / PDF)"><i class="mdi mdi-printer"></i></a>@endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($recalls->hasPages())
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;font-size:13px" class="muted">
                        <div>{{ $recalls->firstItem() }}–{{ $recalls->lastItem() }} of {{ $recalls->total() }}</div>
                        <div style="display:flex;gap:6px">
                            @if ($recalls->previousPageUrl())<a class="btn-q sm ghost" href="{{ $recalls->previousPageUrl() }}">‹ Previous</a>@endif
                            @if ($recalls->nextPageUrl())<a class="btn-q sm ghost" href="{{ $recalls->nextPageUrl() }}">Next ›</a>@endif
                        </div>
                    </div>
                @endif
            @endif
        </div>

    </div>
    </div>
  </div>
</div>
@endsection
