@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Job workspace, rebuilt (JobWorkController@show): stages in order, each task worked one action at a time. --}}
@include('partials.mz-style')
@php
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'POA', 'MOE'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $ini = function ($n) { $w = collect(preg_split('/\s+/', trim((string) $n)))->filter()->values(); return mb_strtoupper($w->count() > 1 ? mb_substr($w[0], 0, 1) . mb_substr($w[1], 0, 1) : mb_substr((string) $w->first(), 0, 2)); };
    $hue = fn ($n) => crc32((string) $n) % 360;
    $dt = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M, H:i') : null;
    $pct = $tot ? (int) round($dn / $tot * 100) : 0;
    $late = collect($stages)->flatMap(fn ($s) => $s['rows'])->filter(fn ($r) => $r['late'])->count();
    $cur = collect($stages)->first(fn ($s) => $s['open'] && !$s['done']);
    $tm = $job->trademark;
    $pill = ['Completed' => 'ok', 'In Progress' => 'run', 'Skipped' => 'skip', 'Pending' => 'wait', 'Not assigned' => 'none'];
@endphp
<style>
  .jw-top { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width: 760px) { .jw-top { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .jw-bar { height:7px; border-radius:6px; background:#eef0f6; overflow:hidden; margin-top:6px; } .jw-bar i { display:block; height:100%; background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .jw-grid { display:grid; grid-template-columns:250px minmax(0, 1fr); gap:12px; align-items:start; }
  @media (max-width: 980px) { .jw-grid { grid-template-columns:minmax(0, 1fr); } .jw-rail { position:static !important; } }
  .jw-rail { position:sticky; top:80px; background:#fff; border:1px solid var(--line); border-radius:14px; padding:8px; }
  .jw-rail a { display:flex; align-items:center; gap:9px; padding:8px; border-radius:10px; color:#334155 !important; text-decoration:none !important; font-size:.8rem; }
  .jw-rail a:hover { background:#f6f7fb; } .jw-rail a.cur { background:#eef0ff; color:#3730a3 !important; font-weight:700; }
  .jw-rail .ic { flex:none; width:24px; height:24px; border-radius:8px; display:grid; place-items:center; font-size:.68rem; font-weight:800; background:#f1f2f7; color:#64748b; }
  .jw-rail .ic.ok { background:#10b981; color:#fff; } .jw-rail .ic.run { background:#6366f1; color:#fff; } .jw-rail .ic.lock { background:#f1f2f7; color:#a0a7b8; }
  .jw-rail .nm { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; } .jw-rail small { color:var(--muted); font-size:.68rem; }
  .jw-st { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; overflow:hidden; scroll-margin-top:80px; }
  .jw-st > summary { list-style:none; cursor:pointer; display:flex; align-items:center; gap:12px; padding:14px 16px; }
  .jw-st > summary::-webkit-details-marker { display:none; }
  .jw-st .no { flex:none; width:36px; height:36px; border-radius:11px; display:grid; place-items:center; font-weight:800; color:#fff; background:linear-gradient(135deg, #4f46e5, #7c3aed); }
  .jw-st.done .no { background:#10b981; } .jw-st.lock .no { background:#cbd0dc; }
  .jw-st h3 { margin:0; font-size:.95rem; } .jw-st h3 small { display:block; font-weight:500; font-size:.72rem; color:var(--muted); margin-top:2px; }
  .jw-st .sp { flex:1; min-width:0; }
  .jw-st .pr { width:120px; } .jw-st .pr span { font-size:.68rem; color:var(--muted); }
  .jw-st .chev { color:#94a3b8; transition:transform .15s; } .jw-st[open] .chev { transform:rotate(180deg); }
  .jw-lockmsg { margin:0 16px 12px; font-size:.76rem; color:#64748b; background:#f6f7fb; border-radius:10px; padding:8px 12px; }
  .jw-t { border-top:1px solid #f0f1f6; padding:11px 16px; }
  .jw-t.dim { opacity:.6; }
  .jw-tr { display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
  .jw-dot { flex:none; width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-size:.7rem; font-weight:800; border:2px solid #dfe3ec; color:#94a3b8; background:#fff; }
  .jw-dot.ok { background:#10b981; border-color:#10b981; color:#fff; } .jw-dot.run { border-color:#6366f1; color:#4338ca; box-shadow:0 0 0 4px rgba(99,102,241,.15); } .jw-dot.skip { border-color:#a855f7; color:#7e22ce; }
  .jw-tn { flex:1; min-width:200px; } .jw-tn b { font-size:.86rem; font-weight:600; } .jw-t.okrow .jw-tn b { color:#64748b; }
  .jw-meta { display:flex; flex-wrap:wrap; gap:10px; margin-top:3px; font-size:.72rem; color:var(--muted); align-items:center; }
  .jw-av { display:inline-grid; place-items:center; width:20px; height:20px; border-radius:50%; font-size:.56rem; font-weight:800; color:#fff; background:hsl(var(--h), 52%, 44%); margin-right:4px; vertical-align:middle; }
  .jw-p { font-size:.66rem; font-weight:800; padding:3px 8px; border-radius:999px; white-space:nowrap; }
  .jw-p.ok { background:#e6f6ef; color:#12805c; } .jw-p.run { background:#eef0ff; color:#4338ca; } .jw-p.skip { background:#f5edff; color:#7e22ce; } .jw-p.wait { background:#fff4dd; color:#a86b0f; } .jw-p.none { background:#eef0f5; color:#64748b; }
  .jw-late { color:#c2362f; font-weight:700; }
  .jw-acts { display:flex; gap:6px; flex-wrap:wrap; } .jw-acts form { margin:0; } .jw-acts .mz-btn { height:30px; }
  .jw-more { margin:8px 0 0 38px; }
  .jw-more > summary { cursor:pointer; font-size:.74rem; font-weight:600; color:#4338ca; list-style:none; } .jw-more > summary::-webkit-details-marker { display:none; }
  .jw-box { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:10px; margin-top:8px; }
  .jw-sub { border:1px solid #eceef4; border-radius:12px; padding:10px 12px; background:#fcfcfe; }
  .jw-sub h5 { margin:0 0 6px; font-size:.64rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
  .jw-ck { display:flex; gap:8px; align-items:flex-start; padding:4px 0; font-size:.8rem; } .jw-ck input[type=checkbox] { margin-top:3px; width:16px; height:16px; accent-color:#10b981; }
  .jw-ck .x { flex:1; } .jw-ck small { color:var(--muted); } .jw-ck input[type=date], .jw-ck input[type=text] { height:28px; border:1px solid #e3e7ef; border-radius:7px; padding:0 7px; font-size:.74rem; margin-top:4px; }
  .jw-sub select, .jw-sub input:not([type=checkbox]), .jw-sub textarea { width:100%; border:1px solid #e3e7ef; border-radius:8px; padding:6px 8px; font:inherit; font-size:.8rem; }
  .jw-sub label { display:block; font-size:.72rem; font-weight:600; color:#475569; margin:6px 0 3px; }
  .jw-foot { display:grid; grid-template-columns:1fr 1fr; gap:12px; padding:12px 16px 16px; border-top:1px solid #f0f1f6; background:#fbfbfe; }
  @media (max-width: 760px) { .jw-foot { grid-template-columns:1fr; } }
  .jw-foot h4 { margin:0 0 8px; font-size:.66rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
  .jw-note { font-size:.78rem; padding:6px 0; border-bottom:1px dashed #eceef4; } .jw-note small { display:block; color:var(--muted); font-size:.68rem; }
  .jw-doc { display:inline-flex; align-items:center; gap:5px; margin:0 6px 6px 0; padding:4px 9px; border-radius:8px; border:1px solid var(--line); background:#fff; font-size:.76rem; color:#334155 !important; }
  .jw-in { display:flex; gap:6px; margin-top:8px; } .jw-in input[type=text] { flex:1; height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font:inherit; font-size:.8rem; }
  .jw-in input[type=file] { flex:1; font-size:.74rem; }
  .jw-money { text-align:right; font-size:.7rem; color:var(--muted); white-space:nowrap; } .jw-money b { display:block; font-size:.86rem; color:var(--ink); }
  .jw-reps { margin:6px 0 0 38px; }
  .jw-addt { display:flex; gap:6px; align-items:center; flex-wrap:wrap; padding:10px 16px; border-top:1px solid #f0f1f6; color:#94a3b8; }
  .jw-addt input[type=text] { flex:1; min-width:180px; height:32px; border:1px dashed #d5d9e4; border-radius:9px; padding:0 9px; font:inherit; font-size:.8rem; }
  .jw-addt select, .jw-addt input[type=datetime-local] { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 7px; font-size:.76rem; background:#fff; }
  .jw-addt .mz-btn { height:32px; }
  dialog.jw-dlg { border:0; border-radius:16px; padding:0; width:min(460px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.jw-dlg * { box-sizing:border-box; } dialog.jw-dlg::backdrop { background:rgba(17,24,39,.45); }
  .jw-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .jw-dlg .b { position:static; border-radius:0;  padding:14px 18px; font-size:.84rem; color:#334155; }
  .jw-dlg label { display:block; font-weight:600; font-size:.76rem; margin:10px 0 4px; }
  .jw-dlg select, .jw-dlg input { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; background:#fff; }
  .jw-dlg .hint { font-size:.72rem; color:var(--muted); margin-top:4px; }
  .jw-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .jw-dlg .mz-btn { height:34px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $job->job_number ?: 'Job #' . $job->id }}</h1><p>{{ collect([$tm->trademark ?? null, $job->customer->name ?? null, $nice($type)])->filter()->implode(' · ') }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('jobs.show', $job->id) }}"><i class="mdi mdi-arrow-left"></i> Job</a>
          <a class="mz-hb" href="{{ route('jobs.create-purchase', $job->id) }}"><i class="mdi mdi-cart-outline"></i> Purchase</a>
          @if($isAccounts)<a class="mz-hb" href="{{ route('jobs.edit', $job->id) }}"><i class="mdi mdi-receipt-text-outline"></i> Invoice</a>@endif
          @if($all)<button type="button" class="mz-hb solid" id="jwAddStage"><i class="mdi mdi-plus"></i> Add stage</button>@endif
        </div>
      </div>

      @foreach(['success' => 'ok', 'warning' => 'err', 'error' => 'err'] as $k => $cls)@if(session($k))<div class="mz-alert {{ $cls }}">{{ session($k) }}</div>@endif @endforeach
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      <div class="jw-top">
        <div class="mz-kpi"><span>Progress</span><b>{{ $dn }} / {{ $tot }} tasks</b><div class="jw-bar"><i style="width: {{ $pct }}%"></i></div></div>
        <div class="mz-kpi"><span>Now</span><b style="font-size:.95rem">{{ $cur ? $nice($cur['a']->title) : ($tot && $dn >= $tot ? 'All done' : '–') }}</b><small>{{ $cur ? $cur['d'] . ' of ' . $cur['n'] . ' tasks' : '' }}</small></div>
        <div class="mz-kpi"><span>My open tasks</span><b>{{ $mineOpen }}</b><small>on this job</small></div>
        <div class="mz-kpi"><span>Overdue</span><b style="{{ $late ? 'color:#c2362f' : '' }}">{{ $late }}</b><small>tasks past their date</small></div>
      </div>

      <div class="jw-grid">
        <nav class="jw-rail">
          @foreach($stages as $i => $s)
            <a href="#st{{ $s['a']->id }}" class="{{ $cur && $cur['a']->id === $s['a']->id ? 'cur' : '' }}">
              <span class="ic {{ $s['done'] ? 'ok' : ($s['open'] ? 'run' : 'lock') }}">@if($s['done'])<i class="mdi mdi-check"></i>@elseif(!$s['open'])<i class="mdi mdi-lock-outline"></i>@else{{ $i + 1 }}@endif</span>
              <span class="nm">{{ $nice($s['a']->title) }}</span><small>{{ $s['d'] }}/{{ $s['n'] }}</small>
            </a>
          @endforeach
          @if(!count($stages))<div class="mz-empty">No stages</div>@endif
        </nav>

        <div>
          @forelse($stages as $i => $s)
            @php
                $a = $s['a']; $vis = collect($s['rows'])->filter(fn ($r) => $r['visible']);
                $isCur = $cur && $cur['a']->id === $a->id;
            @endphp
            <details class="jw-st {{ $s['done'] ? 'done' : (!$s['open'] ? 'lock' : '') }}" id="st{{ $a->id }}" @if($isCur || (!$cur && $i === 0)) open @endif>
              <summary>
                <span class="no">@if($s['done'])<i class="mdi mdi-check"></i>@else{{ $i + 1 }}@endif</span>
                <div class="sp"><h3>{{ $nice($a->title) }}<small>{{ collect([$s['type'] ? $nice($s['type']) : null, $s['done'] ? 'complete' : (!$s['open'] ? 'opens when the stage before it is complete' : 'in progress')])->filter()->implode(' · ') }}</small></h3></div>
                @php $bill = (float) $a->total_amount; @endphp
                @if($bill > 0)<div class="jw-money" title="Value · invoiced · paid"><b>{{ number_format($bill, $dec) }}</b><span>{{ (float) $a->invoice_amount > 0 && $a->invoice_id ? 'invoiced' : 'not invoiced' }}{{ (float) $a->paid_amount > 0 ? ' · paid ' . number_format((float) $a->paid_amount, $dec) : '' }}{{ $a->purchase_id ? ' · purchase' : '' }}</span></div>@endif
                <div class="pr"><div class="jw-bar" style="margin:0 0 3px"><i style="width: {{ $s['n'] ? round($s['d'] / $s['n'] * 100) : 0 }}%"></i></div><span>{{ $s['d'] }} of {{ $s['n'] }} tasks</span></div>
                <i class="mdi mdi-chevron-down chev"></i>
              </summary>

              @if(!$s['n'])<div class="jw-lockmsg">This stage has no tasks.</div>@endif
              @if($s['n'] && !$vis->count())<div class="jw-lockmsg">No task of this stage is assigned to you.</div>@endif

              @foreach($s['rows'] as $r)
                @continue(!$r['visible'])
                @php
                    $t = $r['t']; $m = $r['m']; $st = $r['status']; $cls = $pill[$st] ?? 'none';
                    $name = $t->task_name ?? $m->task_name ?? 'Task';
                    $who = $t && $t->assignedUser ? $t->assignedUser->name : null;
                    $hasMore = $t && $m && ($m->checklists->count() || $m->subtasks->count() || $r['forms']->count());
                @endphp
                <div class="jw-t {{ $st === 'Completed' ? 'okrow' : '' }} {{ !$r['unlocked'] && !$t ? 'dim' : '' }}">
                  <div class="jw-tr">
                    <span class="jw-dot {{ $cls }}">@if($st === 'Completed')<i class="mdi mdi-check"></i>@else{{ $r['k'] + 1 }}@endif</span>
                    <div class="jw-tn"><b>{{ $name }}</b>
                      <div class="jw-meta">
                        <span class="jw-p {{ $cls }}">{{ $st }}</span>
                        @if($m && $m->department)<span><i class="mdi mdi-domain"></i> {{ $m->department->name }}</span>@endif
                        @if($who)<span><span class="jw-av" style="--h: {{ $hue($who) }}">{{ $ini($who) }}</span>{{ $who }}</span>@endif
                        @if($t && $t->expected_end_date && $st !== 'Completed')<span class="{{ $r['late'] ? 'jw-late' : '' }}"><i class="mdi mdi-calendar-clock"></i> due {{ $dt($t->expected_end_date) }}</span>@endif
                        @if($t && $t->start_date && $st !== 'Completed')<span>started {{ $dt($t->start_date) }}</span>@endif
                        @if($t && $st === 'Completed' && $t->end_date)<span>done {{ $dt($t->end_date) }}</span>@endif
                        @if($m && (int) $m->is_skippable === 1)<span>optional</span>@endif
                        @if($r['forms_missing'] && $st !== 'Completed')<span class="jw-late">{{ $r['forms_missing'] }} required field{{ $r['forms_missing'] === 1 ? '' : 's' }} to fill</span>@endif
                      </div>
                    </div>
                    <div class="jw-acts">
                      @if($r['can_assign'])
                        <button type="button" class="mz-btn jw-assign" data-act="{{ $a->id }}" data-mt="{{ $m->id ?? '' }}" data-task="{{ $m ? '' : ($t->id ?? '') }}" data-name="{{ $name }}" data-dept="{{ $m->department_id ?? '' }}" data-user="{{ $t->assigned_to ?? '' }}"><i class="mdi mdi-account-plus-outline"></i> {{ $t && $t->assigned_to ? 'Reassign' : 'Assign' }}</button>
                      @endif
                      @if($r['can_start'])
                        <form method="POST" action="{{ route('jobs.work.start', $job->id) }}">@csrf<input type="hidden" name="activity_id" value="{{ $a->id }}"><input type="hidden" name="task_id" value="{{ $t->id }}"><button class="mz-btn pri" type="submit"><i class="mdi mdi-play"></i> Start</button></form>
                      @endif
                      @if($r['can_skip'])
                        <button type="button" class="mz-btn jw-finish" data-mode="skip" data-act="{{ $a->id }}" data-task="{{ $t->id }}" data-name="{{ $name }}" data-next='@json($r['handover'])'><i class="mdi mdi-skip-next"></i> Skip ahead</button>
                      @endif
                      @if($r['can_end'])
                        <button type="button" class="mz-btn pri jw-finish" data-mode="complete" data-act="{{ $a->id }}" data-task="{{ $t->id }}" data-name="{{ $name }}" data-next='@json($t->skip_used ? [] : $r['handover'])' data-missing="{{ $m && (int) $m->allow_without_complete === 1 ? 0 : $r['forms_missing'] }}" style="background:#10b981;border-color:#10b981"><i class="mdi mdi-check"></i> Complete</button>
                      @endif
                    </div>
                  </div>

                  @if($t && $r['reports']->count())
                    <div class="jw-reps">@foreach($r['reports'] as $rp)<a class="jw-doc" href="{{ route('jobs.work.report', [$job->id, $t->id, $rp->id]) }}" target="_blank" rel="noopener"><i class="mdi mdi-file-document-outline"></i> {{ $rp->report->name ?? 'Report' }}</a>@endforeach</div>
                  @endif
                  @if($hasMore)
                    <details class="jw-more" @if($r['mine'] && $st === 'In Progress') open @endif>
                      <summary><i class="mdi mdi-chevron-right"></i> {{ collect([$m->checklists->count() ? $m->checklists->count() . ' checklist' : null, $m->subtasks->count() ? $m->subtasks->count() . ' sub-tasks' : null, $r['forms']->count() ? $r['forms']->count() . ' form fields' : null])->filter()->implode(' · ') }}</summary>
                      <div class="jw-box">
                        @if($m->checklists->count())
                          <div class="jw-sub"><h5>Checklist</h5>
                            @foreach($m->checklists as $c)
                              @php $have = $t->checklists->firstWhere('job_master_checklist_id', $c->id); @endphp
                              <form class="jw-ck jw-ckf" method="POST" action="{{ route('jobs.work.checklist', $job->id) }}">@csrf
                                <input type="hidden" name="activity_id" value="{{ $a->id }}"><input type="hidden" name="task_id" value="{{ $t->id }}"><input type="hidden" name="item_id" value="{{ $c->id }}">
                                <input type="hidden" name="done" value="0"><input type="checkbox" name="done" value="1" @checked($have)>
                                <div class="x">{{ $c->name }}@if($c->validity_required)<small> · needs a valid-until date</small>@endif
                                  <div><input type="text" name="remarks" placeholder="Remarks" value="{{ $have->remarks ?? '' }}">@if($c->validity_required) <input type="date" name="valid_until" value="{{ $have && $have->valid_until ? \Carbon\Carbon::parse($have->valid_until)->format('Y-m-d') : '' }}">@endif</div>
                                </div>
                              </form>
                            @endforeach
                          </div>
                        @endif
                        @if($m->subtasks->count())
                          <div class="jw-sub"><h5>Sub-tasks</h5>
                            @foreach($m->subtasks as $sb)
                              @php $have = $t->subTasks->firstWhere('job_master_subtask_id', $sb->id); $sst = $have->status ?? 'Pending'; @endphp
                              <form class="jw-ck" method="POST" action="{{ route('jobs.work.subtask', $job->id) }}">@csrf
                                <input type="hidden" name="activity_id" value="{{ $a->id }}"><input type="hidden" name="task_id" value="{{ $t->id }}"><input type="hidden" name="item_id" value="{{ $sb->id }}">
                                <div class="x">{{ $sb->name }}</div>
                                <select name="status" onchange="this.form.submit()" style="width:auto;height:28px;font-size:.72rem">@foreach(['Pending', 'In Progress', 'Completed'] as $o)<option @selected($sst === $o)>{{ $o }}</option>@endforeach</select>
                              </form>
                            @endforeach
                          </div>
                        @endif
                        @if($r['forms']->count())
                          <form class="jw-sub" method="POST" action="{{ route('jobs.work.forms', $job->id) }}">@csrf<h5>Form</h5>
                            <input type="hidden" name="activity_id" value="{{ $a->id }}"><input type="hidden" name="task_id" value="{{ $t->id }}">
                            @foreach($r['forms'] as $f)
                              @php
                                  $val = optional($r['answers'][$f->id] ?? null)->response_value;
                                  $opts = $f->options ? (json_decode($f->options, true) ?: array_map('trim', explode(',', $f->options))) : [];
                                  $ft = strtolower((string) $f->field_type);
                              @endphp
                              <label>{{ $f->field_name }}@if((int) $f->required === 1) <b style="color:#c2362f">*</b>@endif</label>
                              @if(in_array($ft, ['select', 'dropdown', 'radio'], true) && $opts)
                                <select name="f[{{ $f->id }}]"><option value=""></option>@foreach($opts as $o)<option @selected((string) $val === (string) $o)>{{ $o }}</option>@endforeach</select>
                              @elseif($ft === 'textarea')
                                <textarea name="f[{{ $f->id }}]" rows="2">{{ $val }}</textarea>
                              @elseif(in_array($ft, ['checkbox', 'yes/no', 'boolean'], true))
                                <select name="f[{{ $f->id }}]"><option value=""></option>@foreach($opts ?: ['Yes', 'No'] as $o)<option @selected((string) $val === (string) $o)>{{ $o }}</option>@endforeach</select>
                              @else
                                <input type="{{ in_array($ft, ['date', 'number', 'email', 'time'], true) ? $ft : 'text' }}" name="f[{{ $f->id }}]" value="{{ $val }}">
                              @endif
                            @endforeach
                            <button class="mz-btn pri" type="submit" style="margin-top:8px;height:30px"><i class="mdi mdi-content-save-outline"></i> Save</button>
                          </form>
                        @endif
                      </div>
                    </details>
                  @endif
                </div>
              @endforeach

              @if($all)
                <form class="jw-addt" method="POST" action="{{ route('jobs.work.addTask', $job->id) }}">@csrf<input type="hidden" name="activity_id" value="{{ $a->id }}">
                  <i class="mdi mdi-plus"></i><input type="text" name="name" placeholder="Add a task to this stage…" required maxlength="255">
                  <select name="user_id"><option value="">Assign later</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
                  <input type="datetime-local" name="due" title="Due by"><button class="mz-btn" type="submit">Add</button>
                </form>
              @endif
              <div class="jw-foot">
                <div><h4>Notes</h4>
                  @forelse($a->logs->take(5) as $l)
                    <div class="jw-note">{{ $l->remarks }}<small>{{ $l->user->name ?? '' }} · {{ $l->logged_at ? \Carbon\Carbon::parse($l->logged_at)->diffForHumans() : '' }}{{ $l->status && $l->status !== 'Note' ? ' · ' . $l->status : '' }}</small></div>
                  @empty<div class="jw-note" style="color:var(--muted)">No notes yet.</div>@endforelse
                  <form class="jw-in" method="POST" action="{{ route('jobs.work.note', $job->id) }}">@csrf<input type="hidden" name="activity_id" value="{{ $a->id }}"><input type="text" name="remarks" placeholder="Add a note for the team…" required maxlength="2000"><button class="mz-btn" type="submit"><i class="mdi mdi-send"></i></button></form>
                </div>
                <div><h4>Documents</h4>
                  @forelse($a->documents as $d)<a class="jw-doc" href="{{ asset('storage/' . $d->file_path) }}" target="_blank" rel="noopener"><i class="mdi mdi-paperclip"></i> {{ \Illuminate\Support\Str::limit($d->document_name ?: basename((string) $d->file_path), 34) }}</a>@empty<div class="jw-note" style="color:var(--muted)">No documents yet.</div>@endforelse
                  <form class="jw-in" method="POST" action="{{ route('jobs.work.document', $job->id) }}" enctype="multipart/form-data">@csrf<input type="hidden" name="activity_id" value="{{ $a->id }}"><input type="file" name="files[]" multiple required><button class="mz-btn" type="submit"><i class="mdi mdi-upload"></i></button></form>
                </div>
              </div>
            </details>
          @empty
            <div class="mz-card"><div class="mz-empty">This job has no stages yet.@if($all) Click <b>Add stage</b> at the top.@endif</div></div>
          @endforelse
        </div>
      </div>
    </div>
  </div>
</div>

<select id="jwUsersTpl" hidden>@foreach($users as $u)<option value="{{ $u->id }}" data-dept="{{ $dept[$u->id] ?? '' }}">{{ $u->name }}</option>@endforeach</select>

<dialog class="jw-dlg" id="jwAssign">
  <form method="POST" action="{{ route('jobs.work.assign', $job->id) }}">@csrf
    <div class="h">Assign <span data-name></span></div>
    <div class="b"><input type="hidden" name="activity_id"><input type="hidden" name="master_task_id"><input type="hidden" name="task_id">
      <label>Who does it</label><select name="user_id" required></select><div class="hint" data-hint></div>
      <label>Due by</label><input type="datetime-local" name="due" required>
    </div>
    <div class="f"><button type="button" class="mz-btn" data-x>Cancel</button><button type="submit" class="mz-btn pri"><i class="mdi mdi-account-check-outline"></i> Assign</button></div>
  </form>
</dialog>

<dialog class="jw-dlg" id="jwFinish">
  <form method="POST" action="{{ route('jobs.work.finish', $job->id) }}">@csrf
    <div class="h" data-title></div>
    <div class="b"><input type="hidden" name="activity_id"><input type="hidden" name="task_id"><input type="hidden" name="mode">
      <div data-msg></div>
      <div data-next>
        <label>Next task</label><select name="next"></select>
        <label>Who does it</label><select name="next_user_id"></select><div class="hint" data-hint></div>
        <label>Due by</label><input type="datetime-local" name="next_due">
      </div>
    </div>
    <div class="f"><button type="button" class="mz-btn" data-x>Cancel</button><button type="submit" class="mz-btn pri" data-go></button></div>
  </form>
</dialog>
@if($all)
<dialog class="jw-dlg" id="jwStage">
  <form method="POST" action="{{ route('jobs.work.addStage', $job->id) }}">@csrf
    <div class="h">Add a stage to this job</div>
    <div class="b">
      <label>Service</label>
      <select name="product_id" required><option value="">Choose a service</option>@foreach($services as $p)<option value="{{ $p->id }}" data-price="{{ (float) $p->price }}" data-vat="{{ (float) ($p->taxx->percentage ?? 0) }}">{{ $p->name }}</option>@endforeach</select>
      <label>Amount to invoice</label><input type="number" name="amount" step="0.01" min="0" value="0">
      <label style="display:flex;gap:8px;align-items:center;font-weight:600"><input type="checkbox" name="vat" value="1" style="width:auto;height:auto"> Add VAT <span data-vat class="hint" style="margin:0"></span></label>
      <label>Cost (government fee / purchase)</label><input type="number" name="cost" step="0.01" min="0" value="0">
      <label>Remarks</label><input type="text" name="remarks" maxlength="500">
      <div class="hint">The stage is added after the others. Add its tasks once it is created.</div>
    </div>
    <div class="f"><button type="button" class="mz-btn" data-x>Cancel</button><button type="submit" class="mz-btn pri"><i class="mdi mdi-plus"></i> Add stage</button></div>
  </form>
</dialog>
@endif
@endsection

@section('script')
<script>
(function () {
  var tpl = document.getElementById('jwUsersTpl');
  function fillUsers(sel, dept, current) {
    var opts = Array.prototype.slice.call(tpl.options), inDept = dept ? opts.filter(function (o) { return o.dataset.dept === String(dept); }) : [];
    var list = inDept.length ? inDept : opts;
    sel.innerHTML = '<option value="">Choose a person</option>';
    list.forEach(function (o) { var n = o.cloneNode(true); if (String(current || '') === n.value) n.selected = true; sel.appendChild(n); });
    if (list.length === 1) sel.value = list[0].value;
    return dept ? (inDept.length ? 'People in this task\'s department' : 'Nobody is set up in this task\'s department: showing everyone') : '';
  }
  function soon(days) { var d = new Date(Date.now() + days * 864e5); d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); return d.toISOString().slice(0, 16); }
  document.querySelectorAll('.jw-dlg [data-x]').forEach(function (b) { b.addEventListener('click', function () { b.closest('dialog').close(); }); });

  var ad = document.getElementById('jwAssign');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.jw-assign'); if (!b) return;
    var f = ad.querySelector('form');
    f.activity_id.value = b.dataset.act; f.master_task_id.value = b.dataset.mt; f.task_id.value = b.dataset.task || '';
    ad.querySelector('[data-name]').textContent = '“' + b.dataset.name + '”';
    ad.querySelector('[data-hint]').textContent = fillUsers(f.user_id, b.dataset.dept, b.dataset.user);
    f.due.value = soon(2); ad.showModal();
  });

  var fd = document.getElementById('jwFinish');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.jw-finish'); if (!b) return;
    var f = fd.querySelector('form'), next = JSON.parse(b.dataset.next || '[]'), skip = b.dataset.mode === 'skip';
    if (!skip && +b.dataset.missing > 0) { alert('Fill in the required form fields of this task first (open its details below the task).'); return; }
    f.activity_id.value = b.dataset.act; f.task_id.value = b.dataset.task; f.mode.value = b.dataset.mode;
    fd.querySelector('[data-title]').textContent = (skip ? 'Skip ahead: ' : 'Complete: ') + b.dataset.name;
    fd.querySelector('[data-go]').innerHTML = skip ? '<i class="mdi mdi-skip-next"></i> Skip ahead' : '<i class="mdi mdi-check"></i> Complete';
    fd.querySelector('[data-msg]').textContent = skip
      ? 'The task stays open (you complete it later) and the next task is handed over now.'
      : (next.length ? 'Hand the next task over:' : 'The task is marked complete. ' + (b.dataset.next === '[]' ? '' : ''));
    var nb = fd.querySelector('[data-next]'), ns = f.next;
    nb.style.display = next.length ? '' : 'none';
    [ns, f.next_user_id, f.next_due].forEach(function (x) { x.required = next.length > 0; });
    ns.innerHTML = '';
    next.forEach(function (t) { var o = document.createElement('option'); o.value = t.id; o.dataset.dept = t.dept || ''; o.textContent = t.name + (t.dept_name ? ' (' + t.dept_name + ')' : '') + (t.skippable ? ' · optional' : ''); ns.appendChild(o); });
    function pick() { var o = ns.options[ns.selectedIndex]; fd.querySelector('[data-hint]').textContent = fillUsers(f.next_user_id, o ? o.dataset.dept : '', ''); }
    ns.onchange = pick; if (next.length) { ns.selectedIndex = next.length - 1; pick(); }
    f.next_due.value = soon(2);
    if (skip && !next.length) fd.querySelector('[data-msg]').textContent = 'The task stays open (you complete it later). The next task already has someone.';
    fd.showModal();
  });

  var sd = document.getElementById('jwStage'), sb = document.getElementById('jwAddStage');
  if (sd && sb) {
    sb.addEventListener('click', function () { sd.showModal(); });
    sd.querySelectorAll('[data-x]').forEach(function (x) { x.addEventListener('click', function () { sd.close(); }); });
    var f = sd.querySelector('form');
    f.product_id.addEventListener('change', function () {
      var o = this.options[this.selectedIndex], v = +(o.dataset.vat || 0);
      if (o.dataset.price) f.amount.value = (+o.dataset.price).toFixed(2);
      f.vat.checked = v > 0; sd.querySelector('[data-vat]').textContent = v ? '(' + v + '%)' : '(no VAT on this service)';
    });
  }
  // checklist ticks save on change
  document.querySelectorAll('.jw-ckf').forEach(function (f) {
    f.addEventListener('change', function (e) { if (e.target.type === 'checkbox' || e.target.type === 'date') f.submit(); });
    f.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); f.submit(); } });
  });
  // keep the stage from the address open
  if (location.hash) { var d = document.querySelector(location.hash); if (d && d.tagName === 'DETAILS') d.open = true; }
})();
</script>
@endsection
