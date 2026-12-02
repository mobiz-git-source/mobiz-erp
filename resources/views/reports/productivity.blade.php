@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('reports._wc_filters_style')
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $r3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3);
  $period = $from === $to ? sys_date($from) : sys_date($from) . ' – ' . sys_date($to);
  $wcName = $wcId ? ($workCenters->firstWhere('id', $wcId)->name ?? '') : 'All work centers';
  $docTitle = 'Productivity Report - ' . ($wcId ? $wcName . ' - ' : '') . str_replace(' – ', ' to ', $period);
@endphp
<style>
  .pr-print-head, .pr-sign { display:none; }
  .pr-sign div { border-top:1px solid #333; padding-top:6px; font-size:.82rem; text-align:center; }
  .pr-sign em { display:block; font-style:normal; font-size:.74rem; color:#555; }
  .pr-sign small { display:block; color:#666; margin-top:14px; text-align:left; }
  @media print {
    @page { size:A4 landscape; margin:10mm; }
    .sidebar, .navbar, nav, footer, .pr-noprint, .mz-hero, .mz-alert { display:none !important; }
    .main-panel.mz-panel { width:100% !important; } .mz-panel > .content-wrapper { background:#fff !important; padding:0 !important; }
    .mz-card { border:1px solid #bbb; box-shadow:none; border-radius:4px; }
    .mz-scroll { overflow:visible !important; }
    .mz-tbl { font-size:9pt; } .mz-tbl td, .mz-tbl th { padding:3px 5px !important; } tr { break-inside:avoid; }
    .mz-kpis { grid-template-columns:repeat(7, 1fr); } .mz-kpi { padding:5px 8px; } .mz-kpi b { font-size:10.5pt; }
    .pr-print-head { display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #333; padding-bottom:6px; margin-bottom:8px; }
    .pr-print-head img { max-height:55px; }
    .pr-print-head h2 { margin:0; font-size:15pt; } .pr-print-head p { margin:0; font-size:9pt; }
    .pr-sign { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:40px; margin:46px 4px 10px; break-inside:avoid; }
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Productivity report</h1>
          <p>Summary of the work center production report: labour present, hours and cost against output in KG — by day, work center and shift. Click a row for its productions.</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('reports.work-center-production', ['from' => $from, 'to' => min($to, \Carbon\Carbon::parse($from)->addDays(31)->toDateString()), 'work_center_id' => $wcId, 'shift_type' => $shiftType]) }}" class="mz-hb"><i class="mdi mdi-format-list-bulleted"></i> Production details</a>
          <a href="#" class="mz-hb solid" onclick="window.print();return false"><i class="mdi mdi-printer"></i> Print</a>
          @include('partials.back-link', ['url' => url()->previous()])
        </div>
      </div>

      <form method="GET" action="{{ route('reports.productivity') }}" class="mz-card wc-f pr-noprint" style="margin-bottom:10px">
        <div><label>From</label><input type="date" class="fc" name="from" value="{{ $from }}" required></div>
        <div><label>To</label><input type="date" class="fc" name="to" value="{{ $to }}" required></div>
        <div><label>Work center</label>
          <select name="work_center_id" class="fc"><option value="">All work centers</option>
            @foreach($workCenters as $wc)<option value="{{ $wc->id }}" {{ (string) $wcId === (string) $wc->id ? 'selected' : '' }}>{{ $wc->name }}</option>@endforeach
          </select></div>
        <div><label>Shift</label>
          <select name="shift_type" class="fc"><option value="">All shifts</option>
            @foreach($shiftTypes as $t)<option value="{{ $t }}" {{ (string) $shiftType === (string) $t ? 'selected' : '' }}>{{ ucfirst(strtolower($t)) }}</option>@endforeach
          </select></div>
        <div><label>Show</label>
          <select name="view" class="fc" style="min-width:130px"><option value="daily" {{ $view === 'daily' ? 'selected' : '' }}>Day by day</option><option value="summary" {{ $view === 'summary' ? 'selected' : '' }}>Per work center</option><option value="periods" {{ $view === 'periods' ? 'selected' : '' }}>Summary by period</option></select></div>
        <div id="prSplit" @if($view !== 'periods') style="display:none" @endif><label>Columns</label>
          <select name="split" class="fc"><option value="day" {{ $split === 'day' ? 'selected' : '' }}>Daily</option><option value="week" {{ $split === 'week' ? 'selected' : '' }}>Weekly</option><option value="month" {{ $split === 'month' ? 'selected' : '' }}>Monthly</option><option value="year" {{ $split === 'year' ? 'selected' : '' }}>Yearly</option></select></div>
        <div><label>Signatures (print; "Title: Role", comma separated)</label><input type="text" class="fc" name="sign_labels" value="{{ implode(', ', $signLabels) }}" style="min-width:280px"></div>
        <div class="act">
          <button class="mz-btn pri" type="submit"><i class="mdi mdi-magnify"></i> Show</button>
          @if(count($rows) && ($view !== 'periods' || $periods))<a class="mz-btn" href="{{ route('reports.productivity', array_merge(request()->except('export'), ['from' => $from, 'to' => $to, 'export' => 1])) }}"><i class="mdi mdi-file-excel"></i> Excel</a>@endif
        </div>
      </form>

      @if($tooLong)<div class="mz-alert info" style="margin-bottom:10px">The range is limited to one year; showing {{ sys_date($from) }} – {{ sys_date($to) }}.</div>@endif

      <div class="pr-print-head">
        <div>
          <h2>Productivity Report</h2>
          <p>{{ $period }} · {{ $wcName }} · {{ $shiftType !== '' ? ucfirst(strtolower($shiftType)) . ' shift' : 'All shifts' }} · {{ $view === 'summary' ? 'per work center' : ($view === 'periods' ? 'summary by ' . ['day' => 'day', 'week' => 'week', 'month' => 'month', 'year' => 'year'][$split] : 'day by day') }}</p>
        </div>
        <div style="text-align:right">
          @if(!empty($store->logo))<img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="">@endif
          <p><b>{{ $store->name ?? '' }}</b></p>
        </div>
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Period</span><b>{{ sys_date($from) }} – {{ sys_date($to) }}</b><small>{{ $tot['batches'] }} batches</small></div>
        <div class="mz-kpi"><span>No. of labour</span><b>{{ rtrim(rtrim(number_format((float) $tot['labour'], 2), '0'), '.') }}</b></div>
        <div class="mz-kpi"><span>Labour hours</span><b>{{ number_format($tot['hours'], 2) }}</b></div>
        <div class="mz-kpi"><span>Labour cost</span><b>{{ $m($tot['cost']) }}</b></div>
        <div class="mz-kpi"><span>Labour hour rate</span><b>{{ $r3($tot['rate_hour']) }}</b><small>cost ÷ hours</small></div>
        <div class="mz-kpi"><span>Output</span><b>{{ number_format($tot['kg'], 3) }} KG</b><small>{{ $r3($tot['kg_per_hour']) }} KG / labour hour</small></div>
        <div class="mz-kpi good"><span>Labour cost / KG</span><b>{{ $r3($tot['rate_kg']) }}</b><small>cost ÷ KG</small></div>
      </div>

      @if($view === 'periods')
        {{-- (2026-12-01) labour productivity summary: figures as rows, average + each period with its % of the average --}}
        @if($periodError)
          <div class="mz-alert err">{{ $periodError }}</div>
        @elseif($periods)
          @php
            $fmtL = function ($v, $dp) { return $v === null ? '–' : number_format((float) $v, $dp); };
            $pct = function ($v, $avg, $lowerBetter) {
              if ($v === null || !$avg) return ['–', ''];
              $p = $v / $avg * 100; $diff = $p - 100;
              $cls = ($lowerBetter === null || abs($diff) < 2) ? '' : (($diff < 0) === $lowerBetter ? 'pr-good' : 'pr-bad');
              return [number_format($p, 0) . '%', $cls];
            };
          @endphp
          <style>
            .pr-sum th, .pr-sum td { white-space:nowrap; }
            .pr-sum th.per, .pr-sum td.per { border-left:1px solid #e6e8f0; }
            .pr-sum td.pc { font-size:.76rem; color:#6b7280; }
            .pr-sum td.pc.pr-good { color:#047857; font-weight:700; } .pr-sum td.pc.pr-bad { color:#b91c1c; font-weight:700; }
            .pr-sum td.avg, .pr-sum th.avg { background:#f5f6ff; font-weight:700; }
            .pr-sum th.sticky, .pr-sum td.sticky { position:sticky; left:0; background:#fff; z-index:1; }
            .pr-sum thead th.sticky { background:#f8f9fc; }
            @media print { .pr-sum { font-size:8pt; } }
          </style>
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>Labour productivity summary</h3><small>{{ $wcName }} · {{ $shiftType !== '' ? ucfirst(strtolower($shiftType)) . ' shift' : 'all shifts' }} · all batches · {{ $periods['active'] }} of {{ count($periods['cols']) }} {{ ['day' => 'day(s)', 'week' => 'week(s)', 'month' => 'month(s)', 'year' => 'year(s)'][$split] }} with work</small></div>
            <div class="mz-scroll">
              <table class="mz-tbl pr-sum">
                <thead><tr>
                  <th class="sticky">Particulars</th><th class="n avg">Avg<br><small style="font-weight:500">{{ $period }}</small></th>
                  @foreach($periods['cols'] as $c)<th class="n per">{{ $c['label'] }}@if(!empty($c['partial']))<small style="font-weight:500"> (part)</small>@endif</th><th class="n">% to avg</th>@endforeach
                </tr></thead>
                <tbody>
                  @foreach($periods['lines'] as $ln)
                    <tr>
                      <td class="sticky"><b>{{ $ln['label'] }}</b></td>
                      <td class="n avg">{{ $fmtL($ln['avg'], $ln['dp']) }}</td>
                      @foreach($periods['cols'] as $i => $c)
                        @php [$pt, $pc] = $pct($ln['vals'][$i], $ln['avg'], $ln['lower_better']); @endphp
                        <td class="n per">{{ $fmtL($ln['vals'][$i], $ln['dp']) }}</td><td class="n pc {{ $pc }}">{{ $pt }}</td>
                      @endforeach
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="mz-sub" style="padding:8px 14px 12px">Avg: labour hours, cost and output are averaged over the periods that had work; labour per batch, hour rate and cost per KG are from the whole range's totals. % to avg in <b style="color:#047857">green</b> is better than average (fewer labour per batch, lower hour rate and cost per KG, more output), <b style="color:#b91c1c">red</b> worse; hours and cost are not coloured.</div>
          </div>
        @endif
      @else
      <div class="mz-card" style="overflow:hidden">
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr>
              <th>{{ $view === 'summary' ? 'Days' : 'Date' }}</th><th>Work center</th><th>Shift</th>
              <th class="n">No. of labour</th><th class="n">Labour hours</th><th class="n">Labour cost</th>
              <th class="n">Hour rate</th><th class="n">Output (KG)</th><th class="n">Cost / KG</th><th class="n">KG / hour</th><th class="n">Batches</th>
            </tr></thead>
            <tbody>
            @forelse($rows as $r)
              @php
                $link = $view === 'daily'
                    ? route('reports.work-center-production', ['from' => $r['date'], 'shift_type' => $r['shift_type'], 'shift_id' => $r['shift_id'], 'work_center_id' => $r['work_center_id']])
                    : route('reports.work-center-production', ['from' => $from, 'to' => $to, 'shift_type' => $shiftType, 'work_center_id' => $r['work_center_id']]);
              @endphp
              <tr @if($link) style="cursor:pointer" onclick="location.href='{{ $link }}'" title="Open the production details" @endif>
                <td>{{ $view === 'summary' ? $r['days'] : sys_date($r['date']) }}</td>
                <td>{{ $r['work_center'] }}</td>
                <td>{{ $r['shift'] }}</td>
                <td class="n">{{ $r['labour'] ? rtrim(rtrim(number_format((float) $r['labour'], 2), '0'), '.') : '–' }}</td>
                <td class="n">{{ $r['hours'] ? number_format($r['hours'], 2) : '–' }}</td>
                <td class="n">{{ $r['cost'] ? $m($r['cost']) : '–' }}</td>
                <td class="n">{{ $r3($r['rate_hour']) }}</td>
                <td class="n">{{ $r['kg'] ? number_format($r['kg'], 3) : '–' }}@if($r['no_kg'])<span class="wc-muted" title="{{ $r['no_kg'] }} batch(es) have no KG unit and are not in the KG"> *</span>@endif</td>
                <td class="n cost">{{ $r3($r['rate_kg']) }}</td>
                <td class="n">{{ $r3($r['kg_per_hour']) }}</td>
                <td class="n">{{ $r['batches'] ?: '–' }}</td>
              </tr>
            @empty
              <tr><td colspan="11" class="mz-empty">No labour or production in this range.</td></tr>
            @endforelse
            </tbody>
            @if(count($rows))
              <tfoot><tr>
                <td colspan="3">Total</td>
                <td class="n">{{ rtrim(rtrim(number_format((float) $tot['labour'], 2), '0'), '.') }}</td><td class="n">{{ number_format($tot['hours'], 2) }}</td><td class="n">{{ $m($tot['cost']) }}</td>
                <td class="n">{{ $r3($tot['rate_hour']) }}</td><td class="n">{{ number_format($tot['kg'], 3) }}</td><td class="n">{{ $r3($tot['rate_kg']) }}</td>
                <td class="n">{{ $r3($tot['kg_per_hour']) }}</td><td class="n">{{ $tot['batches'] }}</td>
              </tr></tfoot>
            @endif
          </table>
        </div>
        <div class="mz-sub" style="padding:8px 14px 12px">Labour = employees marked present in the work center labour allocation; day cost from the latest salary line (monthly ÷ 30, or hourly rate × hours). * some batches have no KG unit and are left out of the KG.</div>
      </div>
      @endif
      <div class="pr-sign">
        @foreach($signLabels as $l)@php [$st, $sr] = array_pad(array_map('trim', explode(':', $l, 2)), 2, ''); @endphp<div>{{ $st }}@if($sr !== '')<em>{{ $sr }}</em>@endif<small>Name:</small><small>Date:</small></div>@endforeach
      </div>
    </div>
  </div>
</div>
<script>
  // (2026-12-01) the Columns choice only matters for the period summary
  (function () { var v = document.querySelector('select[name="view"]'), sp = document.getElementById('prSplit');
    if (v && sp) v.addEventListener('change', function () { sp.style.display = v.value === 'periods' ? '' : 'none'; }); })();
  // the browser names the saved PDF after the page title
  document.title = @json($docTitle);
</script>
@endsection
