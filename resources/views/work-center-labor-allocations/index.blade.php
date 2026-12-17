@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php $nl = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); @endphp
<style>
  .la-f { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; padding:12px 14px; }
  .la-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .la-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; min-width:150px; }
  .la-f .act { display:flex; gap:6px; margin-left:auto; }
  .pill { display:inline-block; padding:1px 8px; border-radius:999px; font-size:.68rem; font-weight:600; }
  .pill.warn { background:var(--amber-soft); color:var(--amber); } .pill.info { background:#eef0ff; color:var(--accent); }
  .la-miss { border:1px solid #f3c9c9; background:#fdf3f3; color:#9f1d1d; border-radius:12px; padding:10px 14px; margin-bottom:10px; }
  .la-miss table { width:auto; margin-top:6px; font-size:.8rem; } .la-miss td { padding:2px 12px 2px 0; }
  .la-act a, .la-act button { font-size:.74rem; padding:3px 9px; border-radius:7px; border:1px solid var(--line); background:#fff; color:var(--ink); }
  .la-act button { color:#b42318; }
  tr.click { cursor:pointer; } tr.click:hover td { background:#fafaff; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Work center labour allocation</h1>
          <p>Who worked in which work center, per date and shift. It gives the labour cost and productivity reports; End Shift needs it for every work center with production.</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('reports.productivity') }}" class="mz-hb"><i class="mdi mdi-chart-line"></i> Productivity</a>
          <a href="{{ route('work-center-labor-allocations.qty-report') }}" class="mz-hb"><i class="mdi mdi-trophy-outline"></i> Qty per person</a>
          <a href="{{ route('work-center-labor-allocations.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New allocation</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok" style="margin-bottom:10px">{{ session('success') }}</div>@endif
      @if(session('info'))<div class="mz-alert info" style="margin-bottom:10px">{{ session('info') }}</div>@endif
      @if(session('error'))<div class="mz-alert err" style="margin-bottom:10px">{{ session('error') }}</div>@endif

      <form method="GET" action="{{ route('work-center-labor-allocations.index') }}" class="mz-card la-f" style="margin-bottom:10px">
        <div><label>From</label><input type="date" class="fc" name="from_date" value="{{ $fromDate }}"></div>
        <div><label>To</label><input type="date" class="fc" name="to_date" value="{{ $toDate }}"></div>
        <div><label>Shift</label><select class="fc" name="shift_id"><option value="">All shifts</option>@foreach($shifts as $s)<option value="{{ $s->id }}" {{ (string) $shiftId === (string) $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
        <div><label>Work center</label><select class="fc" name="work_center_id"><option value="">All work centers</option>@foreach($workCenters as $w)<option value="{{ $w->id }}" {{ (string) $wcId === (string) $w->id ? 'selected' : '' }}>{{ $w->name }}</option>@endforeach</select></div>
        <div class="act"><button class="mz-btn pri" type="submit"><i class="mdi mdi-magnify"></i> Show</button><a class="mz-btn" href="{{ route('work-center-labor-allocations.index') }}">Reset</a></div>
      </form>

      @if($missing->isNotEmpty())
        <div class="la-miss">
          <b><i class="mdi mdi-account-alert-outline"></i> Production with no labour allocation ({{ $missing->count() }})</b> — their labour cost is zero in the reports, and End Shift will ask for it.
          <table>
            @foreach($missing as $m)
              <tr><td>{{ sys_date($m->d) }}</td><td>{{ $m->shift }}</td><td><b>{{ $m->work_center }}</b></td><td>{{ $m->n }} production(s)</td>
                <td><a href="{{ route('work-center-labor-allocations.create', ['date' => $m->d, 'shift_id' => $m->shift_id, 'work_center_id' => $m->work_center_id]) }}">Allocate →</a></td></tr>
            @endforeach
          </table>
        </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>Date</th><th>Shift</th><th>Work center</th><th class="n">Present</th><th>Production</th><th>Supervisor</th><th>Production manager</th><th class="n">Machine hrs</th><th></th></tr></thead>
            <tbody>
            @forelse($rows as $r)
              @php $n = $counts[$r->id] ?? 0; $pk = $prodKeys[$r->d . '|' . $r->shift_id . '|' . $r->work_center_id] ?? 0; @endphp
              <tr class="click" onclick="location.href='{{ route('work-center-labor-allocations.show', $r->id) }}'">
                <td>{{ sys_date($r->d) }}</td>
                <td>{{ $r->shift }}</td>
                <td><b>{{ $r->work_center }}</b></td>
                <td class="n">{{ $n }}@if(!empty($shared[$r->id])) <span class="pill info" title="Present in another allocation the same day: their day is split">{{ $shared[$r->id] }} shared</span>@endif</td>
                <td>@if($pk){{ $pk }} production(s)@else<span class="pill warn" title="No production for this date, shift and work center">no production</span>@endif</td>
                <td>{{ $r->supervisor ?? '–' }}</td>
                <td>{{ $r->manager ?? '–' }}</td>
                <td class="n">{{ (float) $r->total_machine_hours ? $nl($r->total_machine_hours) : '–' }}</td>
                <td class="la-act" onclick="event.stopPropagation()" style="white-space:nowrap">
                  <a href="{{ route('work-center-labor-allocations.edit', $r->id) }}">Edit</a>
                  <form action="{{ route('work-center-labor-allocations.destroy', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete the {{ $r->work_center }} · {{ $r->shift }} allocation of {{ sys_date($r->d) }}?')">
                    @csrf @method('DELETE')
                    <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
                    <button type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="9" class="mz-empty">No labour allocations for {{ sys_date($fromDate) }} – {{ sys_date($toDate) }}.</td></tr>
            @endforelse
            </tbody>
            @if(count($rows))
              <tfoot><tr style="background:#eef0ff;font-weight:800">
                <td colspan="3">Total · {{ count($rows) }} allocation(s)</td>
                <td class="n">{{ collect($rows)->sum(fn ($r) => (int) ($counts[$r->id] ?? 0)) }}</td>
                <td>{{ collect($rows)->sum(fn ($r) => (int) ($prodKeys[$r->d . '|' . $r->shift_id . '|' . $r->work_center_id] ?? 0)) }} production(s)</td>
                <td></td><td></td>
                <td class="n">{{ $nl(collect($rows)->sum(fn ($r) => (float) $r->total_machine_hours)) }}</td>
                <td></td>
              </tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
