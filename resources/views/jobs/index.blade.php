@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Jobs: progress from the tasks, next task and who has it, overdue, billing; filters in the page. --}}
@include('partials.mz-style')
@php
    $m0 = fn ($v) => number_format((float) $v, 0);
    $state = function ($j) {
        if ((int) $j->tasks === 0) return ['plan', 'Not planned'];
        if ((int) $j->done >= (int) $j->tasks) return ['done', 'Completed'];
        if ((int) $j->overdue > 0) return ['late', 'Overdue'];
        return ['run', 'In progress'];
    };
    $cnt = ['run' => 0, 'late' => 0, 'done' => 0, 'plan' => 0];
    foreach ($jobs as $j) $cnt[$state($j)[0]]++;
    $types = $jobs->pluck('job_type')->filter()->unique()->sort()->values();
    $people = $next->pluck('assignee')->filter()->unique()->sort()->values();
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
@endphp
<style>
  .jl-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
  .jl-chip { display:inline-flex; align-items:center; gap:8px; height:36px; padding:0 14px; border-radius:11px; border:1px solid var(--line); background:#fff; font-size:.8rem; font-weight:600; color:#334155; cursor:pointer; }
  .jl-chip b { color:var(--ink); } .jl-chip:hover { border-color:#c9cdf8; }
  .jl-chip.on { border-color:#4f46e5; background:#eef0ff; color:#3730a3; box-shadow:0 0 0 3px rgba(79,70,229,.1); }
  .jl-chip.late b { color:#c2362f; } .jl-chip.done b { color:#12805c; }
  .jl-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line); }
  .jl-bar select { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; max-width:230px; }
  .jl-bar .mz-search { width:280px; }
  .jl-tbl .jno a { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .jl-tbl td.jno { white-space:nowrap; width:1%; }
  .jl-tbl .sub { display:block; font-size:.7rem; color:var(--muted); }
  .jl-tbl .mk { display:flex; align-items:center; gap:9px; }
  .jl-th { flex:none; width:32px; height:32px; border-radius:9px; border:1px solid var(--line); background:#f4f3ff center/contain no-repeat; display:grid; place-items:center; font-size:.68rem; font-weight:800; color:#4f46e5; }
  .jl-tbl .mk a { font-weight:700; color:var(--ink) !important; }
  .jl-prog { height:7px; border-radius:6px; background:#eef0f6; overflow:hidden; width:120px; }
  .jl-prog i { display:block; height:100%; border-radius:6px; background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .jl-prog.late i { background:linear-gradient(90deg, #f59e0b, #ef4444); } .jl-prog.done i { background:#10b981; }
  .jst { display:inline-block; font-size:.68rem; font-weight:700; padding:3px 9px; border-radius:999px; white-space:nowrap; }
  .jst.run { background:#eef0ff; color:#4338ca; } .jst.late { background:#fdecec; color:#c2362f; } .jst.done { background:#e6f6ef; color:#12805c; } .jst.plan { background:#eef0f5; color:#64748b; }
  .jl-next b { display:block; font-weight:600; font-size:.78rem; }
  .jl-bill { font-size:.76rem; white-space:nowrap; }
  .jl-foot { padding:9px 14px; font-size:.76rem; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Jobs</h1><p>Every job with its progress, the next task, who has it and what is billed</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('jobs-board') }}"><i class="mdi mdi-view-column-outline"></i> Board</a>
          <a class="mz-hb" href="{{ url('task-list') }}"><i class="mdi mdi-format-list-checks"></i> Task list</a>
          <a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
          <a class="mz-hb solid" href="{{ route('quotations.index', ['status' => 'Approved - internal']) }}" title="Jobs are created from approved quotations"><i class="mdi mdi-plus"></i> New job</a>
        </div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif

      <div class="jl-chips" id="jlChips">
        <button type="button" class="jl-chip on" data-f="">All <b>{{ $jobs->count() }}</b></button>
        <button type="button" class="jl-chip" data-f="run">In progress <b>{{ $cnt['run'] }}</b></button>
        <button type="button" class="jl-chip late" data-f="late">Overdue <b>{{ $cnt['late'] }}</b></button>
        <button type="button" class="jl-chip" data-f="plan">Not planned <b>{{ $cnt['plan'] }}</b></button>
        <button type="button" class="jl-chip done" data-f="done">Completed <b>{{ $cnt['done'] }}</b></button>
      </div>

      <div class="mz-card">
        <div class="jl-bar">
          <input type="search" class="mz-search" id="jlQ" placeholder="Search job no, client, mark, quotation…" autocomplete="off">
          <select id="jlType"><option value="">All job types</option>@foreach($types as $t)<option value="{{ $t }}">{{ $nice($t) }}</option>@endforeach</select>
          <select id="jlWho"><option value="">Anyone</option>@foreach($people as $p)<option>{{ $p }}</option>@endforeach</select>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl jl-tbl">
            <thead><tr><th>Job</th><th>Client</th><th>Mark</th><th>Job type</th><th>Progress</th><th>Next task</th><th>Billed</th><th>Status</th><th></th></tr></thead>
            <tbody id="jlBody">
              @forelse($jobs as $j)
                @php
                    [$sk, $sl] = $state($j);
                    $p = (int) $j->tasks ? round((int) $j->done / (int) $j->tasks * 100) : 0;
                    $nt = $next[$j->id] ?? null;
                    $mo = $money[$j->id] ?? null;
                @endphp
                <tr data-st="{{ $sk }}" data-type="{{ $j->job_type }}" data-who="{{ $nt->assignee ?? '' }}"
                    data-q="{{ mb_strtolower(implode(' ', [$j->job_number, $j->customer, $j->trademark, $j->quotation_no, $j->country])) }}">
                  <td class="jno"><a href="{{ route('jobs.show', $j->id) }}">{{ $j->job_number ?: 'Job #' . $j->id }}</a><span class="sub">{{ sys_date($j->created_at) }}@if($j->quotation_no) · {{ $j->quotation_no }}@endif</span></td>
                  <td>{{ $j->customer ?: '–' }}</td>
                  <td>@if($j->trademark)<div class="mk"><span class="jl-th" @if($j->logo) style="background-image:url('{{ asset('uploads/trademarks/' . $j->logo) }}');color:transparent" @endif>{{ mb_strtoupper(mb_substr($j->trademark, 0, 2)) }}</span><div><a href="{{ route('trademarks.show', $j->trademark_id) }}">{{ $j->trademark }}</a><span class="sub">{{ collect([$j->class ? 'Class ' . $j->class : null, $j->country])->filter()->implode(' · ') }}</span></div></div>@else<span class="sub">{{ collect([$j->class ? 'Class ' . $j->class : null, $j->country])->filter()->implode(' · ') ?: '–' }}</span>@endif</td>
                  <td>{{ \Illuminate\Support\Str::limit($nice($j->job_type) ?: '–', 36) }}</td>
                  <td><div class="jl-prog {{ $sk === 'late' ? 'late' : ($sk === 'done' ? 'done' : '') }}"><i style="width: {{ $p }}%"></i></div><span class="sub">{{ (int) $j->done }} of {{ (int) $j->tasks }} tasks · {{ $p }}%</span></td>
                  <td class="jl-next">@if($nt)<b>{{ \Illuminate\Support\Str::limit($nt->task_name, 34) }}</b><span class="sub">{{ $nt->assignee ?: 'Unassigned' }}@if($nt->expected_end_date) · due {{ sys_date($nt->expected_end_date) }}@endif</span>@else<span class="sub">{{ $sk === 'done' ? 'All tasks done' : 'No tasks' }}</span>@endif</td>
                  <td class="jl-bill">@if($mo && (float) $mo->v > 0){{ $m0($mo->inv) }} <span class="sub" style="display:inline">of {{ $m0($mo->v) }}</span>@else<span class="sub">–</span>@endif</td>
                  <td><span class="jst {{ $sk }}">{{ $sl }}@if($sk === 'late') · {{ (int) $j->overdue }}@endif</span></td>
                  <td class="n"><span class="mz-act">
                    <a class="mz-btn" href="{{ route('jobs.show', $j->id) }}">Open</a>
                    <a class="mz-btn pri" href="{{ route('jobs.edit-details', $j->id) }}" title="Work on the tasks"><i class="mdi mdi-play-circle-outline"></i></a>
                    @if($isAccounts)<a class="mz-btn" href="{{ route('jobs.edit', $j->id) }}" title="Create invoice"><i class="mdi mdi-receipt-text-outline"></i></a>@endif
                  </span></td>
                </tr>
              @empty
                <tr><td colspan="9" class="mz-empty">No jobs yet. A job is created from an approved quotation (Quotations › ⋯ › Create job).</td></tr>
              @endforelse
              <tr id="jlNone" style="display:none"><td colspan="9" class="mz-empty">No job matches these filters.</td></tr>
            </tbody>
          </table>
        </div>
        <div class="jl-foot" id="jlFoot"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var body = document.getElementById('jlBody'), none = document.getElementById('jlNone'), foot = document.getElementById('jlFoot');
  var rows = Array.prototype.slice.call(body.querySelectorAll('tr[data-st]'));
  var q = document.getElementById('jlQ'), ty = document.getElementById('jlType'), wh = document.getElementById('jlWho'), chip = '';
  function apply() {
    var v = q.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) {
      var d = r.dataset, ok = (!chip || d.st === chip) && (!v || d.q.indexOf(v) >= 0) && (!ty.value || d.type === ty.value) && (!wh.value || d.who === wh.value);
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    none.style.display = rows.length && !n ? '' : 'none';
    foot.textContent = n === rows.length ? rows.length + ' jobs' : n + ' of ' + rows.length + ' jobs';
  }
  document.getElementById('jlChips').addEventListener('click', function (e) {
    var b = e.target.closest('.jl-chip'); if (!b) return;
    this.querySelectorAll('.jl-chip').forEach(function (c) { c.classList.toggle('on', c === b); });
    chip = b.dataset.f; apply();
  });
  q.addEventListener('input', apply); ty.addEventListener('change', apply); wh.addEventListener('change', apply);
  apply();
})();
</script>
@endsection
