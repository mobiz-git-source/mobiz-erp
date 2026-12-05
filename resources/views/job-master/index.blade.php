@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Job types catalogue: each type's stages, tasks, fee, days and use. JobSetupController@types --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, $dec);
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'POA'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $on = $types->filter(fn ($t) => (bool) $t->active)->count();
    $used = $types->filter(fn ($t) => isset($st['jobs'][$t->id]))->count();
@endphp
<style>
  .jt-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width: 760px) { .jt-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .jt-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:12px; }
  .jt-bar .mz-search { width:280px; height:36px; }
  .jt-seg { display:inline-flex; border:1px solid var(--line); border-radius:10px; overflow:hidden; background:#fff; }
  .jt-seg button { border:0; background:none; height:34px; padding:0 13px; font-size:.78rem; font-weight:600; color:#475569; cursor:pointer; }
  .jt-seg button.on { background:#eef0ff; color:#3730a3; }
  .jt-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(330px, 1fr)); gap:12px; }
  @media (max-width: 520px) { .jt-grid { grid-template-columns:minmax(0, 1fr); } }
  .jt { background:#fff; border:1px solid var(--line); border-radius:16px; display:flex; flex-direction:column; overflow:hidden; transition:box-shadow .15s, border-color .15s; }
  .jt:hover { border-color:#c9cdf8; box-shadow:0 14px 30px -20px rgba(49,46,129,.5); }
  .jt.off { opacity:.72; }
  .jt-h { display:flex; gap:12px; align-items:flex-start; padding:16px 16px 10px; }
  .jt-ic { flex:none; width:42px; height:42px; border-radius:12px; display:grid; place-items:center; font-size:20px; color:#fff; background:linear-gradient(135deg, hsl(var(--h), 62%, 52%), hsl(calc(var(--h) + 30), 62%, 46%)); }
  .jt-h h3 { margin:0; font-size:.98rem; line-height:1.25; } .jt-h h3 a { color:var(--ink) !important; }
  .jt-h p { margin:3px 0 0; font-size:.74rem; color:var(--muted); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
  .jt-st { margin-left:auto; flex:none; font-size:.64rem; font-weight:800; padding:3px 8px; border-radius:999px; }
  .jt-st.on { background:#e6f6ef; color:#12805c; } .jt-st.off { background:#eef0f5; color:#64748b; }
  .jt-flow { display:flex; flex-wrap:wrap; gap:4px; align-items:center; padding:0 16px 12px; font-size:.68rem; color:#475569; }
  .jt-flow span { background:#f4f5fa; border:1px solid #eceef4; border-radius:6px; padding:2px 7px; max-width:150px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .jt-flow i { color:#c0c5d4; font-size:12px; }
  .jt-nums { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); border-top:1px solid #f0f1f6; border-bottom:1px solid #f0f1f6; }
  .jt-nums div { padding:9px 12px; border-right:1px solid #f0f1f6; } .jt-nums div:last-child { border-right:0; }
  .jt-nums span { display:block; font-size:.6rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:#94a3b8; }
  .jt-nums b { font-size:.9rem; }
  .jt-f { display:flex; align-items:center; gap:6px; padding:10px 12px; margin-top:auto; }
  .jt-f .use { font-size:.72rem; color:var(--muted); margin-right:auto; }
  .jt-f form { margin:0; }
  .jt-f .mz-btn { height:30px; }
  .jt-tags { display:flex; gap:5px; padding:0 16px 10px; flex-wrap:wrap; }
  .jt-tag { font-size:.64rem; font-weight:700; padding:2px 7px; border-radius:6px; background:#fff4dd; color:#a86b0f; }
  .jt-tag.b { position:static;  background:#eef0ff; color:#4338ca; }
  dialog.jt-dlg { border:0; border-radius:16px; padding:0; width:min(420px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.jt-dlg * { box-sizing:border-box; } dialog.jt-dlg::backdrop { background:rgba(17,24,39,.45); }
  .jt-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .jt-dlg .b { position:static; border-radius:0;  padding:16px 18px; font-size:.84rem; color:#334155; }
  .jt-dlg input { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font:inherit; margin-top:6px; }
  .jt-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .jt-dlg .mz-btn { height:34px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Job types</h1><p>The services you sell: their stages, tasks, documents and fees. Quotations and jobs are built from them.</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('activity-groups') }}"><i class="mdi mdi-folder-multiple-outline"></i> Activity groups</a>
          <a class="mz-hb" href="{{ url('class-master') }}"><i class="mdi mdi-format-list-numbered"></i> Classes</a>
          <a class="mz-hb solid" href="{{ route('job-master.create') }}"><i class="mdi mdi-plus"></i> New job type</a>
        </div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif

      <div class="jt-kpis">
        <div class="mz-kpi"><span>Job types</span><b>{{ $types->count() }}</b><small>{{ $on }} switched on</small></div>
        <div class="mz-kpi"><span>In use</span><b>{{ $used }}</b><small>have jobs</small></div>
        <div class="mz-kpi"><span>Stages</span><b>{{ (int) collect($st['acts'])->sum('n') }}</b><small>{{ (int) collect($st['tasks'])->sum() }} tasks</small></div>
        <div class="mz-kpi"><span>Jobs, last 90 days</span><b>{{ (int) collect($st['jobs'])->sum('recent') }}</b><small>{{ (int) collect($st['jobs'])->sum('n') }} in all</small></div>
      </div>

      <div class="jt-bar">
        <input type="search" class="mz-search" id="jtQ" placeholder="Search job types, stages…" autocomplete="off">
        <div class="jt-seg" id="jtSeg"><button type="button" class="on" data-f="">All</button><button type="button" data-f="on">On</button><button type="button" data-f="off">Off</button></div>
      </div>

      <div class="jt-grid" id="jtGrid">
        @forelse($types as $t)
          @php
              $a = $st['acts'][$t->id] ?? null; $jb = $st['jobs'][$t->id] ?? null; $qn = (int) ($st['quotes'][$t->id] ?? 0);
              $flow = $firstActs[$t->id] ?? [];
              $h = crc32((string) $t->name) % 360;
          @endphp
          <div class="jt {{ $t->active ? '' : 'off' }}" data-on="{{ $t->active ? 'on' : 'off' }}" data-q="{{ mb_strtolower($t->name . ' ' . $t->description . ' ' . implode(' ', $flow)) }}">
            <div class="jt-h">
              <span class="jt-ic" style="--h: {{ $h }}"><i class="mdi {{ preg_match('/renew/i', $t->name) ? 'mdi-autorenew' : (preg_match('/search/i', $t->name) ? 'mdi-magnify' : (preg_match('/oppos|object/i', $t->name) ? 'mdi-gavel' : 'mdi-briefcase-check-outline')) }}"></i></span>
              <div style="min-width:0"><h3><a href="{{ route('job-master.show', $t->id) }}">{{ $nice($t->name) }}</a></h3>@if($t->description)<p>{{ $t->description }}</p>@endif</div>
              <span class="jt-st {{ $t->active ? 'on' : 'off' }}">{{ $t->active ? 'ON' : 'OFF' }}</span>
            </div>
            @if(count($flow))
              <div class="jt-flow">@foreach(array_slice($flow, 0, 5) as $i => $f)@if($i)<i class="mdi mdi-chevron-right"></i>@endif<span title="{{ $f }}">{{ $nice($f) }}</span>@endforeach @if(count($flow) > 5)<i class="mdi mdi-chevron-right"></i><span>+{{ count($flow) - 5 }}</span>@endif</div>
            @endif
            @if($a && ((int) $a->appr || (int) $a->pay))
              <div class="jt-tags">@if((int) $a->appr)<span class="jt-tag b">{{ (int) $a->appr }} client approval{{ (int) $a->appr === 1 ? '' : 's' }}</span>@endif @if((int) $a->pay)<span class="jt-tag">{{ (int) $a->pay }} payment step{{ (int) $a->pay === 1 ? '' : 's' }}</span>@endif</div>
            @endif
            <div class="jt-nums">
              <div><span>Stages</span><b>{{ (int) ($a->n ?? 0) }}</b></div>
              <div><span>Tasks</span><b>{{ (int) ($st['tasks'][$t->id] ?? 0) }}</b></div>
              <div><span>Days</span><b>{{ (int) ($a->days ?? 0) ?: '–' }}</b></div>
              <div><span>Fee</span><b>{{ $a && (float) $a->fee ? number_format((float) $a->fee, 0) : '–' }}</b></div>
            </div>
            <div class="jt-f">
              <span class="use">{{ $jb ? (int) $jb->n . ' job' . ((int) $jb->n === 1 ? '' : 's') : 'No jobs yet' }}{{ $qn ? ' · ' . $qn . ' quotation' . ($qn === 1 ? '' : 's') : '' }}</span>
              <a class="mz-btn" href="{{ route('job-master.show', $t->id) }}" title="See the workflow"><i class="mdi mdi-eye-outline"></i></a>
              <a class="mz-btn" href="{{ route('job-master.edit', $t->id) }}" title="Edit"><i class="mdi mdi-pencil-outline"></i></a>
              <button type="button" class="mz-btn jt-dup" data-url="{{ route('job-master.duplicate', $t->id) }}" data-name="{{ $t->name }}" title="Duplicate"><i class="mdi mdi-content-copy"></i></button>
              <form method="POST" action="{{ route('job-master.toggle', $t->id) }}">@csrf<button class="mz-btn" type="submit" title="{{ $t->active ? 'Switch off: no longer offered on new quotations' : 'Switch on' }}"><i class="mdi {{ $t->active ? 'mdi-toggle-switch' : 'mdi-toggle-switch-off-outline' }}" style="{{ $t->active ? 'color:#12805c' : '' }}"></i></button></form>
              @if(!$jb && !$qn)
                <form method="POST" action="{{ route('job-master.destroy', $t->id) }}" onsubmit="return confirm('Delete {{ addslashes($t->name) }} with its stages and tasks?')">@csrf @method('DELETE')<button class="mz-btn del" type="submit" title="Delete"><i class="mdi mdi-trash-can-outline"></i></button></form>
              @endif
            </div>
          </div>
        @empty
          <div class="mz-card" style="grid-column:1/-1"><div class="mz-empty">No job types yet. <a href="{{ route('job-master.create') }}">Create the first one</a>: e.g. Trademark registration with its stages (search, filing, publication, registration).</div></div>
        @endforelse
      </div>
      <div class="mz-empty" id="jtNone" style="display:none">No job type matches.</div>
    </div>
  </div>
</div>

<dialog class="jt-dlg" id="jtDlg">
  <form method="POST" id="jtDupForm">@csrf
    <div class="h">Duplicate job type</div>
    <div class="b">Copies every stage, task, checklist, form and document. The copy starts switched off.<br><br>
      <label style="font-weight:600">Name of the copy<input type="text" name="name" id="jtDupName" required maxlength="255"></label></div>
    <div class="f"><button type="button" class="mz-btn" id="jtDupX">Cancel</button><button type="submit" class="mz-btn pri"><i class="mdi mdi-content-copy"></i> Duplicate</button></div>
  </form>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var cards = Array.prototype.slice.call(document.querySelectorAll('.jt[data-q]')), q = document.getElementById('jtQ'), f = '';
  function apply() {
    var v = q.value.trim().toLowerCase(), n = 0;
    cards.forEach(function (c) { var ok = (!v || c.dataset.q.indexOf(v) >= 0) && (!f || c.dataset.on === f); c.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('jtNone').style.display = cards.length && !n ? '' : 'none';
  }
  q.addEventListener('input', apply);
  document.getElementById('jtSeg').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    this.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); f = b.dataset.f; apply();
  });
  var dlg = document.getElementById('jtDlg');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.jt-dup'); if (!b) return;
    document.getElementById('jtDupForm').action = b.dataset.url;
    document.getElementById('jtDupName').value = b.dataset.name + ' (copy)';
    dlg.showModal(); document.getElementById('jtDupName').select();
  });
  document.getElementById('jtDupX').addEventListener('click', function () { dlg.close(); });
})();
</script>
@endsection
