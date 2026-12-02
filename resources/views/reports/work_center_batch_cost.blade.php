@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('reports._wc_filters_style')
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $r3 = fn ($v) => $v === null ? '–' : number_format((float) $v, 3);
@endphp
<style>
  tr.batch { cursor:pointer; }
  tr.emp-row > td { background:#fbfbfe; padding:0 10px 10px 34px !important; white-space:normal; }
  .emp-tbl { width:auto; min-width:520px; margin-top:6px; }
  .emp-tbl th, .emp-tbl td { padding:4px 10px !important; }
  .chev { transition:transform .15s; color:var(--muted); }
  tr.open .chev { transform:rotate(180deg); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Work center batch cost</h1>
          <p>Labour of the day (present employees) shared over the batches of the same work center and shift, by KG.</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('reports.productivity') }}" class="mz-hb"><i class="mdi mdi-chart-line"></i> Productivity report</a>
          @include('partials.back-link', ['url' => url()->previous()])
        </div>
      </div>

      <form method="GET" action="{{ route('reports.work-center-batch-cost') }}" class="mz-card wc-f" style="margin-bottom:10px">
        <div><label>Date</label><input type="date" class="fc" name="date" value="{{ $date }}" required></div>
        <div><label>Shift</label>
          <select name="shift_type" class="fc"><option value="">All shifts</option>
            @foreach($shiftTypes as $t)<option value="{{ $t }}" {{ (string) $selected_shift_type === (string) $t ? 'selected' : '' }}>{{ ucfirst(strtolower($t)) }}</option>@endforeach
          </select></div>
        <div><label>Work center</label>
          <select name="work_center_id" class="fc"><option value="">All work centers</option>
            @foreach($workCenters as $wc)<option value="{{ $wc->id }}" {{ (string) $selected_work_center === (string) $wc->id ? 'selected' : '' }}>{{ $wc->name }}</option>@endforeach
          </select></div>
        <div><label>Batch no</label><input type="text" class="fc" name="batch_no" value="{{ $batch_no }}" placeholder="Any"></div>
        <div class="act">
          <button class="mz-btn pri" type="submit"><i class="mdi mdi-magnify"></i> Show</button>
          @if(count($report))<a class="mz-btn" href="{{ route('reports.work-center-batch-cost', array_merge(request()->except('export'), ['export' => 1])) }}"><i class="mdi mdi-file-excel"></i> Excel</a>@endif
        </div>
      </form>

      @if($summary)
        <div class="mz-kpis">
          <div class="mz-kpi"><span>Date</span><b>{{ sys_date($date) }}</b><small>{{ $selected_shift_type !== '' ? ucfirst(strtolower($selected_shift_type)) . ' shift' : 'All shifts' }} · {{ $summary['batches'] }} {{ $summary['batches'] === 1 ? 'batch' : 'batches' }}</small></div>
          <div class="mz-kpi"><span>Labour</span><b>{{ rtrim(rtrim(number_format((float) $summary['labour'], 2), '0'), '.') }}</b><small>present</small></div>
          <div class="mz-kpi"><span>Labour hours</span><b>{{ number_format($summary['hours'], 2) }}</b></div>
          <div class="mz-kpi"><span>Labour cost</span><b>{{ $m($summary['cost']) }}</b></div>
          <div class="mz-kpi"><span>Labour hour rate</span><b>{{ $r3($summary['rate_hour']) }}</b><small>cost ÷ hours</small></div>
          <div class="mz-kpi"><span>Output</span><b>{{ number_format($summary['kg'], 3) }} KG</b>@if($summary['no_kg'])<small>{{ $summary['no_kg'] }} batch(es) with no KG unit</small>@endif</div>
          <div class="mz-kpi good"><span>Labour cost / KG</span><b>{{ $r3($summary['rate_kg']) }}</b><small>cost ÷ KG</small></div>
        </div>
      @endif

      @if(!empty($idle))
        <div class="mz-alert info" style="margin-bottom:10px">
          Labour present with no production (not in any batch cost):
          @foreach($idle as $i)<b>{{ $i['work_center_name'] }} / {{ $i['shift_name'] }}</b> {{ $i['count'] }} labour, {{ number_format($i['hours'], 2) }} h, {{ $m($i['cost']) }}@if(!$loop->last); @endif @endforeach
        </div>
      @endif

      @if(count($report))
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Batches</h3><small>Click a batch to see the employees</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th>Batch no</th><th>Product</th><th>Work center</th><th>Shift</th><th class="n">Qty</th><th>Unit</th><th class="n">Qty in KG</th><th class="n">Share</th><th class="n">Labour hours</th><th class="n">Labour cost</th><th class="n">Cost / unit</th><th class="n">Cost / KG</th><th></th></tr></thead>
              <tbody>
              @foreach($report as $i => $b)
                <tr class="batch" onclick="this.classList.toggle('open');document.getElementById('emp{{ $i }}').hidden=!document.getElementById('emp{{ $i }}').hidden">
                  <td><b>{{ $b['batch_no'] }}</b></td>
                  <td class="wrap">{{ $b['product_name'] }}</td>
                  <td>{{ $b['work_center_name'] }}</td>
                  <td>{{ $b['shift_name'] }}</td>
                  <td class="n">{{ rtrim(rtrim(number_format($b['qty'], 3), '0'), '.') }}</td>
                  <td>{{ $b['unit_name'] }}</td>
                  <td class="n">{{ $b['kg'] === null ? '–' : number_format($b['kg'], 3) }}</td>
                  <td class="n" title="by {{ $b['share_basis'] }}">{{ number_format($b['share'] * 100, 1) }}%</td>
                  <td class="n">{{ number_format($b['hours'], 2) }}</td>
                  <td class="n cost">{{ $m($b['cost']) }}</td>
                  <td class="n">{{ $r3($b['cost_per_unit']) }}</td>
                  <td class="n">{{ $r3($b['cost_per_kg']) }}</td>
                  <td><i class="mdi mdi-chevron-down chev"></i></td>
                </tr>
                <tr class="emp-row" id="emp{{ $i }}" hidden>
                  <td colspan="13">
                    @if(count($b['employees']))
                      <table class="mz-tbl emp-tbl">
                        <thead><tr><th>Employee</th><th class="n">Hours</th><th class="n">Hour rate</th><th class="n">Cost here</th><th class="n">This batch ({{ number_format($b['share'] * 100, 1) }}%)</th></tr></thead>
                        <tbody>
                          @foreach($b['employees'] as $e)
                            <tr><td>{{ $e['name'] }}@if(($e['share'] ?? 1) < 1)<span class="wc-muted" style="font-size:.72rem"> · {{ round($e['share'] * 100) }}% of the day (also {{ implode(', ', array_unique($e['also'])) }})</span>@endif</td><td class="n">{{ number_format($e['hours'], 2) }}</td><td class="n">{{ number_format($e['rate'], 4) }}</td><td class="n">{{ $m($e['cost']) }}</td><td class="n">{{ $m($e['share_cost']) }}</td></tr>
                          @endforeach
                        </tbody>
                        <tfoot><tr><td>{{ count($b['employees']) }} labour · work center / shift total</td><td class="n">{{ number_format($b['group_hours'], 2) }}</td><td></td><td class="n">{{ $m($b['group_cost']) }}</td><td class="n">{{ $m($b['cost']) }}</td></tr></tfoot>
                      </table>
                    @else
                      <div class="wc-muted" style="padding:8px 0">No employees marked present for {{ $b['work_center_name'] }} / {{ $b['shift_name'] }} on this date.</div>
                    @endif
                  </td>
                </tr>
              @endforeach
              </tbody>
              <tfoot><tr>
                <td colspan="6">Total</td>
                <td class="n">{{ number_format($summary['kg'], 3) }}</td><td></td>
                <td class="n">{{ number_format($summary['hours'], 2) }}</td>
                <td class="n">{{ $m($summary['cost']) }}</td><td></td>
                <td class="n">{{ $r3($summary['rate_kg']) }}</td><td></td>
              </tr></tfoot>
            </table>
          </div>
        </div>
      @elseif($date)
        <div class="mz-card mz-empty" style="padding:30px;text-align:center">No batches for {{ sys_date($date) }} with these filters.</div>
      @endif
    </div>
  </div>
</div>
@endsection
