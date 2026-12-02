@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $nl = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
  $kg = $batches->sum(fn ($b) => $b->kg ?? 0);
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $wcName }} · {{ $shiftName }}</h1>
          <p>Labour allocation of {{ sys_date($date) }}@if($supervisor) · Supervisor {{ $supervisor }}@endif @if($manager) · Production manager {{ $manager }}@endif</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('reports.work-center-production', ['from' => $date, 'work_center_id' => $a->work_center_id, 'shift_id' => $a->shift_id]) }}" class="mz-hb"><i class="mdi mdi-format-list-bulleted"></i> Production details</a>
          <a href="{{ route('work-center-labor-allocations.edit', $a->id) }}" class="mz-hb solid"><i class="mdi mdi-pencil"></i> Edit</a>
          @include('partials.back-link', ['url' => route('work-center-labor-allocations.index', ['from_date' => $date, 'to_date' => $date])])
        </div>
      </div>

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Present</span><b>{{ $details->count() }}</b><small>{{ $nl($lab['labour'] ?? count($lab['employees'])) }} after sharing</small></div>
        <div class="mz-kpi"><span>Labour hours</span><b>{{ number_format($lab['hours'], 2) }}</b></div>
        <div class="mz-kpi"><span>Labour cost</span><b>{{ $m($lab['cost']) }}</b></div>
        <div class="mz-kpi"><span>Output</span><b>{{ number_format($kg, 3) }} KG</b><small>{{ $batches->count() }} production(s)</small></div>
        <div class="mz-kpi good"><span>Labour cost / KG</span><b>{{ $kg > 0 ? number_format($lab['cost'] / $kg, 3) : '–' }}</b></div>
      </div>
      @if($batches->isEmpty())<div class="mz-alert info" style="margin-bottom:10px">No production for {{ $wcName }} · {{ $shiftName }} on {{ sys_date($date) }} — this labour is not in any batch cost. Check the work center and shift of that day's productions.</div>@endif
      @if($a->remarks)<div class="mz-alert info" style="margin-bottom:10px">{{ $a->remarks }}</div>@endif

      <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
        <div class="mz-card-h"><h3>Employees present</h3></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>#</th><th>Employee</th><th class="n">Hours</th><th class="n">Cost</th><th>Shared</th>@if($qtyRequired)<th class="n">Qty (KG)</th>@endif<th>Remarks</th></tr></thead>
            <tbody>
            @foreach($details as $i => $d)
              @php $e = $lab['employees'][$d->employee_id] ?? null; @endphp
              <tr>
                <td>{{ $i + 1 }}</td><td><b>{{ $d->name }}</b></td>
                <td class="n">{{ $e ? number_format($e['hours'], 2) : '–' }}</td>
                <td class="n">{{ $e ? $m($e['cost']) : '–' }}</td>
                <td>@if($e && ($e['share'] ?? 1) < 1)<span class="pill" style="background:#eef0ff;color:var(--accent)">{{ round($e['share'] * 100) }}%</span> <span class="mz-sub">{{ implode(', ', array_unique($e['also'])) }}</span>@else – @endif</td>
                @if($qtyRequired)<td class="n">{{ (float) $d->total_qty_kg ? number_format($d->total_qty_kg, 2) : '–' }}</td>@endif
                <td class="wrap">{{ $d->remarks }}</td>
              </tr>
            @endforeach
            </tbody>
            @php
              $tH = collect($details)->sum(fn ($d) => (float) ($lab['employees'][$d->employee_id]['hours'] ?? 0));
              $tC = collect($details)->sum(fn ($d) => (float) ($lab['employees'][$d->employee_id]['cost'] ?? 0));
              $tQ = collect($details)->sum(fn ($d) => (float) $d->total_qty_kg);
            @endphp
            <tfoot><tr style="background:#eef0ff;font-weight:800">
              <td></td><td>Total · {{ $details->count() }} present</td>
              <td class="n">{{ number_format($tH, 2) }}</td><td class="n">{{ $m($tC) }}</td><td></td>
              @if($qtyRequired)<td class="n">{{ number_format($tQ, 2) }}@if($kg > 0 && abs($kg - $tQ) >= 0.01)<div style="font-size:.7rem;color:#b42318">{{ $kg > $tQ ? number_format($kg - $tQ, 2) . ' below' : number_format($tQ - $kg, 2) . ' above' }} output {{ number_format($kg, 2) }}</div>@endif</td>@endif
              <td></td>
            </tr></tfoot>
          </table>
        </div>
      </div>

      @if($machines->isNotEmpty())
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Machines</h3></div>
          <table class="mz-tbl"><thead><tr><th>Machine</th><th class="n">Hours</th><th>Notes</th></tr></thead>
            <tbody>@foreach($machines as $mc)<tr><td>{{ $mc->name }}</td><td class="n">{{ $nl($mc->hours) }}</td><td>{{ $mc->notes }}</td></tr>@endforeach</tbody>
            <tfoot><tr style="background:#eef0ff;font-weight:800"><td>Total</td><td class="n">{{ $nl($machines->sum('hours')) }}</td><td></td></tr></tfoot></table>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
