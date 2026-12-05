@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Jobs profit and turnaround (JobsReportController@index) --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, 0);
    $pc = fn ($v) => $v === null ? '–' : number_format($v, 1) . '%';
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'POA', 'MOE'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $maxM = max(1, collect($months)->map(fn ($x) => max($x['rev'], $x['cost']))->max() ?: 1);
    $mc = fn ($v) => $v === null ? '' : ($v < 0 ? 'color:#c2362f' : ($v < 20 ? 'color:#a86b0f' : 'color:#12805c'));
    $days = fn ($v) => $v === null ? '–' : ($v < 1 ? '< 1 day' : number_format($v, $v < 10 ? 1 : 0) . ' days');
@endphp
<style>
  .jr-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin-bottom:12px; }
  .jr-bar label { font-size:.66rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; display:flex; flex-direction:column; gap:4px; }
  .jr-bar input, .jr-bar select { height:36px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; font-size:.82rem; background:#fff; min-width:150px; }
  .jr-bar button { height:36px; }
  .jr-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width: 760px) { .jr-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .jr-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; }
  @media (max-width: 1000px) { .jr-grid { grid-template-columns:minmax(0, 1fr); } }
  .jr-chart { display:flex; align-items:flex-end; gap:6px; height:180px; padding:14px 16px 6px; overflow-x:auto; }
  .jr-mo { flex:1; min-width:34px; display:flex; flex-direction:column; align-items:center; gap:4px; }
  .jr-mo .b { position:static; border-radius:0;  display:flex; align-items:flex-end; gap:2px; height:140px; }
  .jr-mo .b i { display:block; width:12px; border-radius:4px 4px 0 0; } .jr-mo .b i.r { background:linear-gradient(#6366f1, #8b5cf6); } .jr-mo .b i.c { background:#f59e0b; }
  .jr-mo span { font-size:.62rem; color:#94a3b8; white-space:nowrap; }
  .jr-leg { display:flex; gap:14px; padding:0 16px 12px; font-size:.72rem; color:#64748b; } .jr-leg i { display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:4px; vertical-align:-1px; }
  .jr-tbl td.n, .jr-tbl th.n { text-align:right; white-space:nowrap; }
  .jr-stuck { color:#c2362f; font-weight:700; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Jobs profit &amp; turnaround</h1><p>Invoiced against purchases for each job, job type and client; how long each stage takes and where jobs wait</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a></div>
      </div>

      <form class="jr-bar" method="GET">
        <label>From<input type="date" name="from" value="{{ $from->format('Y-m-d') }}"></label>
        <label>To<input type="date" name="to" value="{{ $to->format('Y-m-d') }}"></label>
        <label>Job type<select name="type"><option value="">All</option>@foreach($types as $t)<option value="{{ $t->id }}" @selected($typeId === (int) $t->id)>{{ $nice($t->name) }}</option>@endforeach</select></label>
        <label>Client<select name="customer"><option value="">All</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected($custId === (int) $c->id)>{{ $c->name }}</option>@endforeach</select></label>
        <button class="mz-btn pri" type="submit"><i class="mdi mdi-filter-outline"></i> Show</button>
      </form>

      <div class="jr-kpis">
        <div class="mz-kpi"><span>Invoiced</span><b>{{ $m($tot->rev) }}</b><small>approved job invoices, before VAT</small></div>
        <div class="mz-kpi"><span>Costs</span><b>{{ $m($tot->cost) }}</b><small>purchases for the jobs</small></div>
        <div class="mz-kpi"><span>Profit</span><b style="{{ $mc($tot->margin) }}">{{ $m($tot->profit) }}</b><small>margin {{ $pc($tot->margin) }}</small></div>
        <div class="mz-kpi"><span>Jobs</span><b>{{ $rows->count() }}</b><small>with invoices or costs in the period</small></div>
      </div>

      <div class="mz-card">
        <div class="mz-card-h"><h3>By month</h3></div>
        <div class="jr-chart">
          @foreach($months as $ym => $v)
            <div class="jr-mo" title="{{ \Carbon\Carbon::parse($ym . '-01')->format('M Y') }}: invoiced {{ $m($v['rev']) }}, costs {{ $m($v['cost']) }}">
              <div class="b"><i class="r" style="height: {{ max(2, $v['rev'] / $maxM * 140) }}px"></i><i class="c" style="height: {{ max(2, $v['cost'] / $maxM * 140) }}px"></i></div>
              <span>{{ \Carbon\Carbon::parse($ym . '-01')->format('M y') }}</span>
            </div>
          @endforeach
        </div>
        <div class="jr-leg"><span><i style="background:#6366f1"></i>Invoiced</span><span><i style="background:#f59e0b"></i>Costs</span></div>
      </div>

      <div class="jr-grid">
        <div class="mz-card"><div class="mz-card-h"><h3>By job type</h3></div>
          <div class="mz-scroll"><table class="mz-tbl jr-tbl"><thead><tr><th>Job type</th><th class="n">Jobs</th><th class="n">Invoiced</th><th class="n">Costs</th><th class="n">Profit</th><th class="n">Margin</th></tr></thead><tbody>
            @forelse($byType as $r)<tr><td>{{ $nice($r->name) ?: 'Other' }}</td><td class="n">{{ $r->jobs }}</td><td class="n">{{ $m($r->rev) }}</td><td class="n">{{ $m($r->cost) }}</td><td class="n">{{ $m($r->profit) }}</td><td class="n" style="{{ $mc($r->margin) }}">{{ $pc($r->margin) }}</td></tr>
            @empty<tr><td colspan="6" class="mz-empty">Nothing in this period.</td></tr>@endforelse
          </tbody></table></div>
        </div>
        <div class="mz-card"><div class="mz-card-h"><h3>Top clients</h3></div>
          <div class="mz-scroll"><table class="mz-tbl jr-tbl"><thead><tr><th>Client</th><th class="n">Jobs</th><th class="n">Invoiced</th><th class="n">Profit</th><th class="n">Margin</th></tr></thead><tbody>
            @forelse($byClient as $r)<tr><td>{{ $r->name }}</td><td class="n">{{ $r->jobs }}</td><td class="n">{{ $m($r->rev) }}</td><td class="n">{{ $m($r->profit) }}</td><td class="n" style="{{ $mc($r->margin) }}">{{ $pc($r->margin) }}</td></tr>
            @empty<tr><td colspan="5" class="mz-empty">Nothing in this period.</td></tr>@endforelse
          </tbody></table></div>
        </div>
      </div>

      <div class="mz-card"><div class="mz-card-h"><h3>Stage turnaround</h3><span style="font-size:.74rem;color:var(--muted)">finished stages: average time from the first task started to the last one done · open stages: how long they have been open</span></div>
        <div class="mz-scroll"><table class="mz-tbl jr-tbl"><thead><tr><th>Stage</th><th class="n">Finished</th><th class="n">Average time</th><th class="n">Open now</th><th class="n">Open for (avg)</th><th class="n">Longest open</th></tr></thead><tbody>
          @forelse($turn as $s)
            <tr><td>{{ $nice($s->name) }}</td><td class="n">{{ $s->done ?: '–' }}</td><td class="n">{{ $days($s->avg) }}</td><td class="n">{{ $s->open ?: '–' }}</td>
              <td class="n {{ $s->avg && $s->age && $s->age > $s->avg * 1.5 ? 'jr-stuck' : '' }}">{{ $days($s->age) }}</td><td class="n">{{ $s->open ? $days($s->max) : '–' }}</td></tr>
          @empty<tr><td colspan="6" class="mz-empty">No stage has started yet.</td></tr>@endforelse
        </tbody></table></div>
        <div style="padding:8px 16px;font-size:.72rem;color:var(--muted)">In red: open stages that have been open 1.5× longer than that stage usually takes.</div>
      </div>

      <div class="mz-card"><div class="mz-card-h"><h3>Jobs</h3><span style="font-size:.74rem;color:var(--muted)">the 25 with the most invoiced</span></div>
        <div class="mz-scroll"><table class="mz-tbl jr-tbl"><thead><tr><th>Job</th><th>Client</th><th>Job type</th><th class="n">Invoiced</th><th class="n">Costs</th><th class="n">Profit</th><th class="n">Margin</th></tr></thead><tbody>
          @forelse($top as $r)<tr><td><a href="{{ route('jobs.show', $r->id) }}" style="font-weight:700">{{ $r->no }}</a></td><td>{{ $r->customer }}</td><td>{{ $nice($r->type) }}</td><td class="n">{{ $m($r->rev) }}</td><td class="n">{{ $m($r->cost) }}</td><td class="n">{{ $m($r->profit) }}</td><td class="n" style="{{ $mc($r->margin) }}">{{ $pc($r->margin) }}</td></tr>
          @empty<tr><td colspan="7" class="mz-empty">No invoices or purchases for jobs in this period.</td></tr>@endforelse
        </tbody></table></div>
      </div>
    </div>
  </div>
</div>
@endsection
