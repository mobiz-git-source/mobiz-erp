@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Tasks: open tasks grouped by when they are due, completed ones of the last 30 days; who has each,
     the job, mark and client; reassign (person, due date). Data: MobizErpController@job_report. --}}
@include('partials.mz-style')
@php
    $today = now()->startOfDay();
    $weekEnd = now()->endOfWeek();
    $bucket = function ($t) use ($today, $weekEnd) {
        if ($t->status === 'Completed') return 'done';
        if (!$t->expected_end_date) return 'nodate';
        $d = \Carbon\Carbon::parse($t->expected_end_date)->startOfDay();
        if ($d->lt($today)) return 'late';
        if ($d->eq($today)) return 'today';
        if ($d->lte($weekEnd)) return 'week';
        return 'later';
    };
    $groups = ['late' => 'Overdue', 'today' => 'Due today', 'week' => 'This week', 'later' => 'Later', 'nodate' => 'No due date', 'done' => 'Completed in the last 30 days'];
    $by = $tasks->groupBy($bucket);
    $open = $tasks->where('status', '<>', 'Completed');
    $mine = $open->where('assigned_to', $me)->count();
    $unassigned = $open->whereNull('assigned_to')->count();
    $people = $tasks->pluck('assignee')->filter()->unique()->sort()->values();
    $types = $tasks->pluck('job_type')->filter()->unique()->sort()->values();
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $ini = fn ($n) => collect(preg_split('/\s+/', trim((string) $n)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<style>
  .tk-chips { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:10px; }
  .tk-chip { display:inline-flex; align-items:center; gap:8px; height:36px; padding:0 14px; border-radius:11px; border:1px solid var(--line); background:#fff; font-size:.8rem; font-weight:600; color:#334155; cursor:pointer; }
  .tk-chip b { color:var(--ink); } .tk-chip:hover { border-color:#c9cdf8; }
  .tk-chip.on { border-color:#4f46e5; background:#eef0ff; color:#3730a3; box-shadow:0 0 0 3px rgba(79,70,229,.1); }
  .tk-chip.late b { color:#c2362f; } .tk-chip.done b { color:#12805c; }
  .tk-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:10px; }
  .tk-bar select { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; }
  .tk-bar .mz-search { width:300px; height:34px; }
  .tk-grp { margin-bottom:10px; overflow:hidden; }
  .tk-grp .mz-card-h h3 { display:flex; align-items:center; gap:8px; }
  .tk-grp .mz-card-h h3 i { width:10px; height:10px; border-radius:50%; display:inline-block; }
  .tk-row { display:grid; grid-template-columns:28px minmax(0, 2.2fr) minmax(0, 1.6fr) minmax(0, 1.1fr) 120px auto; gap:12px; align-items:center; padding:10px 14px; border-bottom:1px solid #f1f2f6; }
  .tk-row:last-child { border-bottom:0; }
  .tk-row:hover { background:#fafaff; }
  @media (max-width: 900px) { .tk-row { grid-template-columns:28px minmax(0, 1fr) auto; } .tk-row .c3, .tk-row .c4 { display:none; } }
  .tk-ck { width:22px; height:22px; border-radius:7px; border:2px solid #cfd3e1; display:grid; place-items:center; color:#fff; font-size:14px; }
  .tk-row.done .tk-ck { background:#10b981; border-color:#10b981; }
  .tk-row.prog .tk-ck { border-color:#6366f1; box-shadow:inset 0 0 0 3px #fff, inset 0 0 0 9px #c7d2fe; }
  .tk-nm b { display:block; font-size:.86rem; font-weight:600; }
  .tk-row.done .tk-nm b { color:#64748b; text-decoration:line-through; text-decoration-color:#cbd5e1; }
  .tk-nm small, .tk-c small { display:block; font-size:.72rem; color:var(--muted); }
  .tk-c a { font-weight:700; color:#3730a3 !important; font-size:.8rem; }
  .tk-who { display:flex; align-items:center; gap:8px; font-size:.8rem; }
  .tk-av { flex:none; width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-size:.62rem; font-weight:800; color:#fff; background:linear-gradient(135deg, #6366f1, #8b5cf6); }
  .tk-av.none { background:#eef0f5; color:#94a3b8; }
  .tk-due { font-size:.78rem; text-align:right; white-space:nowrap; }
  .tk-due small { display:block; font-size:.7rem; color:var(--muted); }
  .tk-due.late { color:#c2362f; font-weight:700; } .tk-due.today { color:#a86b0f; font-weight:700; }
  .tk-act { display:flex; gap:5px; justify-content:flex-end; }
  .tk-empty { padding:40px 14px; text-align:center; color:var(--muted); }
  .tk-empty i { font-size:40px; color:#c7e9d8; display:block; margin-bottom:6px; }
  dialog.tk-dlg { border:0; border-radius:16px; padding:0; width:min(440px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; }
  dialog.tk-dlg * { box-sizing:border-box; }
  dialog.tk-dlg::backdrop { background:rgba(17,24,39,.45); }
  .tk-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .tk-dlg .b { position:static; border-radius:0;  padding:14px 18px 18px; }
  .tk-dlg label { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#8a93a3; margin:10px 0 4px; }
  .tk-dlg select, .tk-dlg input { width:100%; border:1px solid #e3e7ef; border-radius:10px; padding:8px 10px; font:inherit; font-size:.86rem; }
  .tk-dlg .act { display:flex; justify-content:flex-end; gap:8px; margin-top:16px; }
  .tk-dlg .act button { height:36px; padding:0 16px; border-radius:10px; font-weight:600; border:1px solid #e3e7ef; background:#fff; cursor:pointer; }
  .tk-dlg .act .pri { background:#4f46e5; border-color:#4f46e5; color:#fff; }
  .tk-dlg .msg { font-size:.8rem; color:#c2362f; margin-top:8px; min-height:1em; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Tasks</h1><p>What is due, who has it and which job it belongs to</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('jobs') }}"><i class="mdi mdi-briefcase-outline"></i> Jobs</a>
          <a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
        </div>
      </div>

      <div class="tk-chips" id="tkChips">
        <button type="button" class="tk-chip on" data-f="open">All open <b>{{ $open->count() }}</b></button>
        <button type="button" class="tk-chip" data-f="mine">Mine <b>{{ $mine }}</b></button>
        <button type="button" class="tk-chip late" data-f="late">Overdue <b>{{ ($by['late'] ?? collect())->count() }}</b></button>
        <button type="button" class="tk-chip" data-f="today">Due today <b>{{ ($by['today'] ?? collect())->count() }}</b></button>
        <button type="button" class="tk-chip" data-f="unassigned">Unassigned <b>{{ $unassigned }}</b></button>
        <button type="button" class="tk-chip done" data-f="done">Completed (30 days) <b>{{ ($by['done'] ?? collect())->count() }}</b></button>
      </div>

      <div class="tk-bar">
        <input type="search" class="mz-search" id="tkQ" placeholder="Search task, job, mark, client…" autocomplete="off">
        <select id="tkWho"><option value="">Anyone</option>@foreach($people as $p)<option>{{ $p }}</option>@endforeach</select>
        <select id="tkType"><option value="">All job types</option>@foreach($types as $t)<option value="{{ $t }}">{{ $nice($t) }}</option>@endforeach</select>
      </div>

      @foreach($groups as $gk => $gl)
        @php $list = $by[$gk] ?? collect(); @endphp
        <div class="mz-card tk-grp" data-grp="{{ $gk }}" @if(!$list->count()) style="display:none" @endif>
          <div class="mz-card-h"><h3><i style="background:{{ ['late' => '#ef4444', 'today' => '#f59e0b', 'week' => '#6366f1', 'later' => '#94a3b8', 'nodate' => '#cbd5e1', 'done' => '#10b981'][$gk] }}"></i>{{ $gl }}</h3><small class="tk-n">{{ $list->count() }}</small></div>
          @foreach($list as $t)
            @php
                $due = $t->expected_end_date ? \Carbon\Carbon::parse($t->expected_end_date)->startOfDay() : null;
                $days = $due ? (int) $today->diffInDays($due, false) : null;
            @endphp
            <div class="tk-row {{ $t->status === 'Completed' ? 'done' : ($t->status === 'In Progress' ? 'prog' : '') }}" data-b="{{ $gk }}" data-who="{{ $t->assignee }}" data-mine="{{ (int) $t->assigned_to === $me ? 1 : 0 }}" data-un="{{ $t->assigned_to ? 0 : 1 }}" data-type="{{ $t->job_type }}"
                 data-q="{{ mb_strtolower(implode(' ', [$t->task_name, $t->activity, $t->job_number, $t->trademark, $t->customer])) }}">
              <span class="tk-ck">@if($t->status === 'Completed')<i class="mdi mdi-check"></i>@endif</span>
              <div class="tk-nm"><b>{{ $t->task_name }}</b><small>{{ $t->activity }}{{ $t->status === 'In Progress' ? ' · in progress' : '' }}</small></div>
              <div class="tk-c c3"><a href="{{ route('jobs.show', $t->job_id) }}">{{ $t->job_number ?: 'Job #' . $t->job_id }}</a><small>{{ collect([$t->trademark, $t->customer])->filter()->implode(' · ') }}</small></div>
              <div class="tk-who c4"><span class="tk-av {{ $t->assignee ? '' : 'none' }}">{{ $t->assignee ? $ini($t->assignee) : '?' }}</span>{{ $t->assignee ?: 'Unassigned' }}</div>
              <div class="tk-due {{ $gk === 'late' ? 'late' : ($gk === 'today' ? 'today' : '') }}">
                @if($t->status === 'Completed'){{ sys_date($t->end_date ?: $t->updated_at) }}<small>completed</small>
                @elseif($due){{ sys_date($due) }}<small>{{ $days < 0 ? abs($days) . ' days late' : ($days === 0 ? 'today' : 'in ' . $days . ' days') }}</small>
                @else – @endif
              </div>
              <div class="tk-act">
                @if($canReassign && $t->status !== 'Completed')<button type="button" class="mz-btn tk-re" data-id="{{ $t->id }}" data-name="{{ $t->task_name }}" data-user="{{ $t->assigned_to }}" data-due="{{ $t->expected_end_date ? substr($t->expected_end_date, 0, 10) : '' }}" title="Reassign or change the due date"><i class="mdi mdi-account-switch-outline"></i></button>@endif
                <a class="mz-btn pri" href="{{ route('jobs.work', $t->job_id) }}" title="Open the job workspace">Work</a>
              </div>
            </div>
          @endforeach
        </div>
      @endforeach
      <div class="mz-card tk-empty" id="tkNone" style="display:none"><i class="mdi mdi-check-circle-outline"></i>Nothing here. All clear.</div>
    </div>
  </div>
</div>

@if($canReassign)
<dialog class="tk-dlg" id="tkDlg">
  <div class="h" id="tkDlgH">Reassign task</div>
  <div class="b">
    <label>Assign to</label>
    <select id="tkUser"><option value="">Choose a person</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
    <label>Due date</label>
    <input type="date" id="tkDue">
    <div class="msg" id="tkMsg"></div>
    <div class="act"><button type="button" id="tkCancel">Cancel</button><button type="button" class="pri" id="tkSave">Save</button></div>
  </div>
</dialog>
@endif
@endsection

@section('script')
<script>
(function () {
  var rows = Array.prototype.slice.call(document.querySelectorAll('.tk-row'));
  var q = document.getElementById('tkQ'), who = document.getElementById('tkWho'), ty = document.getElementById('tkType'), chip = 'open';
  function apply() {
    var v = q.value.trim().toLowerCase(), shown = {};
    rows.forEach(function (r) {
      var d = r.dataset, ok;
      if (chip === 'done') ok = d.b === 'done';
      else if (chip === 'mine') ok = d.b !== 'done' && d.mine === '1';
      else if (chip === 'unassigned') ok = d.b !== 'done' && d.un === '1';
      else if (chip === 'late' || chip === 'today') ok = d.b === chip;
      else ok = d.b !== 'done';
      ok = ok && (!v || d.q.indexOf(v) >= 0) && (!who.value || d.who === who.value) && (!ty.value || d.type === ty.value);
      r.style.display = ok ? '' : 'none';
      if (ok) shown[d.b] = (shown[d.b] || 0) + 1;
    });
    var any = false;
    document.querySelectorAll('.tk-grp').forEach(function (g) { var n = shown[g.dataset.grp] || 0; g.style.display = n ? '' : 'none'; g.querySelector('.tk-n').textContent = n; if (n) any = true; });
    document.getElementById('tkNone').style.display = any ? 'none' : '';
  }
  document.getElementById('tkChips').addEventListener('click', function (e) {
    var b = e.target.closest('.tk-chip'); if (!b) return;
    this.querySelectorAll('.tk-chip').forEach(function (c) { c.classList.toggle('on', c === b); });
    chip = b.dataset.f; apply();
  });
  q.addEventListener('input', apply); who.addEventListener('change', apply); ty.addEventListener('change', apply);
  apply();

  var dlg = document.getElementById('tkDlg'); if (!dlg) return;
  var cur = null, msg = document.getElementById('tkMsg');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.tk-re'); if (!b) return;
    cur = b; msg.textContent = '';
    document.getElementById('tkDlgH').textContent = 'Reassign · ' + b.dataset.name;
    document.getElementById('tkUser').value = b.dataset.user || '';
    document.getElementById('tkDue').value = b.dataset.due || '';
    dlg.showModal();
  });
  document.getElementById('tkCancel').addEventListener('click', function () { dlg.close(); });
  document.getElementById('tkSave').addEventListener('click', function () {
    var btn = this, body = { task_id: cur.dataset.id, store_id: @json($sid) };
    var u = document.getElementById('tkUser').value, d = document.getElementById('tkDue').value;
    if (u && u !== cur.dataset.user) body.user_id = u;
    if (d && d !== cur.dataset.due) body.expected_end_date = d;
    if (!body.user_id && !body.expected_end_date) { msg.textContent = 'Change the person or the due date first.'; return; }
    btn.disabled = true; msg.textContent = '';
    fetch(@json(route('tasks.reassign')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return { success: false, message: 'Server error (' + r.status + ')' }; }); })
      .then(function (j) { btn.disabled = false; if (j.success) { location.reload(); } else { msg.textContent = j.message || 'Not saved.'; } })
      .catch(function () { btn.disabled = false; msg.textContent = 'Could not reach the server.'; });
  });
})();
</script>
@endsection
