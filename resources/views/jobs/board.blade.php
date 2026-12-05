@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Jobs board: open jobs as cards, by status or (one job type chosen) by stage. JobsBoardController@index --}}
@include('partials.mz-style')
@php
    $m0 = fn ($v) => number_format((float) $v, 0);
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $ini = function ($n) { $w = collect(preg_split('/\s+/', trim((string) $n)))->filter()->values(); return mb_strtoupper($w->count() > 1 ? mb_substr($w[0], 0, 1) . mb_substr($w[1], 0, 1) : mb_substr((string) $w->first(), 0, 2)); };
    $hue = fn ($n) => crc32((string) $n) % 360;
    $byCol = $cards->groupBy('col');
    $people = $cards->pluck('who')->filter()->unique()->sort()->values();
    $late = $cards->where('overdue', '>', 0)->whereNotIn('col', ['done', 'bill'])->count();
    $mine = $cards->where('who_id', $me)->count();
    $typeName = $typeId ? optional($types->firstWhere('id', $typeId))->name : null;
@endphp
<style>
  .kb-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin-bottom:12px; }
  .kb-bar select { height:36px; border:1px solid #e3e7ef; border-radius:10px; padding:0 10px; font-size:.8rem; background:#fff; max-width:260px; }
  .kb-bar .mz-search { width:260px; height:36px; }
  .kb-tg { display:inline-flex; align-items:center; gap:6px; height:36px; padding:0 13px; border-radius:10px; border:1px solid var(--line); background:#fff; font-size:.78rem; font-weight:600; color:#334155; cursor:pointer; }
  .kb-tg b { font-weight:800; } .kb-tg.on { border-color:#4f46e5; background:#eef0ff; color:#3730a3; }
  .kb-tg.late b { color:#c2362f; } .kb-tg.late.on { border-color:#ef4444; background:#fdecec; color:#b42318; }
  .kb-sp { flex:1; }
  .kb-mode { font-size:.74rem; color:var(--muted); }
  .kb { display:flex; gap:12px; overflow-x:auto; padding-bottom:12px; align-items:flex-start; scroll-snap-type:x proximity; }
  .kb-col { flex:0 0 292px; background:#eef0f6; border-radius:14px; display:flex; flex-direction:column; max-height:calc(100vh - 230px); min-height:180px; scroll-snap-align:start; }
  @media (max-width: 640px) { .kb-col { flex-basis:84vw; max-height:none; } }
  .kb-ch { padding:11px 12px 9px; border-top:4px solid var(--c, #6366f1); border-radius:14px 14px 0 0; }
  .kb-ch h3 { margin:0; font-size:.82rem; font-weight:800; color:var(--ink); display:flex; align-items:center; gap:7px; }
  .kb-ch h3 .n { margin-left:auto; background:#fff; border-radius:999px; padding:1px 9px; font-size:.72rem; color:#475569; }
  .kb-ch small { display:block; font-size:.7rem; color:var(--muted); margin-top:2px; }
  .kb-col.plan { --c:#94a3b8; } .kb-col.run { --c:#6366f1; } .kb-col.bill { --c:#f59e0b; } .kb-col.done { --c:#10b981; }
  .kb-list { padding:2px 8px 10px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; }
  .kb-card { display:block; background:#fff; border-radius:12px; padding:11px 12px; border:1px solid #e6e8f0; color:inherit !important; text-decoration:none !important; box-shadow:0 1px 2px rgba(16,24,40,.04); transition:transform .12s, box-shadow .12s, border-color .12s; }
  .kb-card:hover { transform:translateY(-1px); box-shadow:0 10px 24px -14px rgba(49,46,129,.45); border-color:#c9cdf8; }
  .kb-card.late { border-left:3px solid #ef4444; }
  .kb-top { display:flex; align-items:center; gap:6px; font-size:.7rem; color:var(--muted); }
  .kb-top .no { font-weight:800; color:#3730a3; }
  .kb-pill { margin-left:auto; font-size:.64rem; font-weight:800; padding:2px 7px; border-radius:6px; white-space:nowrap; }
  .kb-pill.late { background:#fdecec; color:#c2362f; } .kb-pill.bill { background:#fff4dd; color:#a86b0f; } .kb-pill.done { background:#e6f6ef; color:#12805c; } .kb-pill.plan { background:#eef0f5; color:#64748b; }
  .kb-mk { display:flex; align-items:center; gap:9px; margin:8px 0 6px; }
  .kb-th { flex:none; width:34px; height:34px; border-radius:9px; border:1px solid var(--line); background:#f4f3ff center/contain no-repeat; display:grid; place-items:center; font-size:.68rem; font-weight:800; color:#4f46e5; }
  .kb-mk div b { display:block; font-size:.86rem; line-height:1.2; color:var(--ink); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:210px; }
  .kb-mk div span { display:block; font-size:.72rem; color:#475569; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:210px; }
  .kb-type { font-size:.7rem; color:var(--muted); margin-bottom:6px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .kb-stage { display:inline-flex; align-items:center; gap:4px; font-size:.7rem; font-weight:700; color:#4338ca; background:#eef0ff; border-radius:6px; padding:2px 7px; margin-bottom:7px; max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .kb-prog { display:flex; align-items:center; gap:8px; font-size:.68rem; color:var(--muted); }
  .kb-prog .b { position:static; border-radius:0;  flex:1; height:6px; border-radius:6px; background:#eef0f6; overflow:hidden; } .kb-prog .b i { display:block; height:100%; background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .kb-card.late .kb-prog .b i { background:linear-gradient(90deg, #f59e0b, #ef4444); } .kb-col.done .kb-prog .b i, .kb-col.bill .kb-prog .b i { background:#10b981; }
  .kb-ft { display:flex; align-items:center; gap:7px; margin-top:9px; padding-top:8px; border-top:1px dashed #eceef4; font-size:.7rem; color:#475569; }
  .kb-av { flex:none; width:22px; height:22px; border-radius:50%; display:grid; place-items:center; font-size:.58rem; font-weight:800; color:#fff; background:hsl(var(--h), 52%, 44%); }
  .kb-av.none { background:#cbd5e1; }
  .kb-ft .t { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .kb-ft .d { white-space:nowrap; font-weight:700; } .kb-ft .d.late { color:#c2362f; }
  .kb-empty { font-size:.74rem; color:var(--muted); text-align:center; padding:18px 8px; border:1px dashed #d5d9e4; border-radius:10px; }
  .kb-hide { display:none !important; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Jobs board</h1><p>{{ $typeName ? $nice($typeName) . ': every job in its current stage' : 'Every open job at a glance: to start, in progress, ready to invoice and done' }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('jobs') }}"><i class="mdi mdi-format-list-bulleted"></i> List</a>
          <a class="mz-hb" href="{{ url('task-list') }}"><i class="mdi mdi-format-list-checks"></i> Tasks</a>
          <a class="mz-hb" href="{{ url('jobs-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
        </div>
      </div>

      <div class="kb-bar">
        <select id="kbType" title="Choose a job type to see its stages as columns">
          <option value="">All job types · by status</option>
          @foreach($types as $t)<option value="{{ $t->id }}" @selected($typeId === (int) $t->id)>{{ $nice($t->name) }} · by stage</option>@endforeach
        </select>
        <input type="search" class="mz-search" id="kbQ" placeholder="Search job, client, mark…" autocomplete="off">
        <select id="kbWho"><option value="">Anyone</option>@foreach($people as $p)<option>{{ $p }}</option>@endforeach<option value="-">Unassigned</option></select>
        <button type="button" class="kb-tg" id="kbMine"><i class="mdi mdi-account-outline"></i> My jobs <b>{{ $mine }}</b></button>
        <button type="button" class="kb-tg late" id="kbLate"><i class="mdi mdi-alert-circle-outline"></i> Overdue <b>{{ $late }}</b></button>
        <span class="kb-sp"></span>
        <span class="kb-mode" id="kbCount"></span>
      </div>

      <div class="kb" id="kb">
        @foreach($cols as $c)
          @php $list = $byCol[$c['key']] ?? collect(); @endphp
          <section class="kb-col {{ $c['tone'] }}" data-col="{{ $c['key'] }}">
            <div class="kb-ch">
              <h3>{{ $nice($c['title']) }} <span class="n" data-n>{{ $list->count() }}</span></h3>
              <small data-v>@if($list->sum('value') > 0){{ $m0($list->sum('value')) }} value @if($c['key'] === 'bill')· {{ $m0($list->sum(fn ($x) => $x->value - $x->invoiced)) }} to invoice @endif @else &nbsp; @endif</small>
            </div>
            <div class="kb-list">
              @foreach($list as $j)
                @php
                    $isLate = $j->overdue > 0 && !in_array($j->col, ['bill', 'done'], true);
                    $dueLate = $j->due && $j->due < now()->toDateString();
                @endphp
                <a class="kb-card {{ $isLate ? 'late' : '' }}" href="{{ route('jobs.show', $j->id) }}"
                   data-q="{{ mb_strtolower(implode(' ', [$j->no, $j->customer, $j->trademark, $j->type, $j->country, $j->stage])) }}"
                   data-who="{{ $j->who ?? '-' }}" data-mine="{{ (int) $j->who_id === $me ? 1 : 0 }}" data-late="{{ $isLate ? 1 : 0 }}" data-v="{{ $j->value }}">
                  <div class="kb-top"><span class="no">{{ $j->no }}</span><span>· {{ $j->age }}d</span>
                    @if($isLate)<span class="kb-pill late">{{ $j->overdue }} overdue</span>
                    @elseif($j->col === 'bill')<span class="kb-pill bill">{{ $m0($j->value - $j->invoiced) }} to invoice</span>
                    @elseif($j->col === 'done')<span class="kb-pill done">Done</span>
                    @elseif(!$j->tasks)<span class="kb-pill plan">Not planned</span>@endif
                  </div>
                  <div class="kb-mk">
                    <span class="kb-th" @if($j->logo) style="background-image:url('{{ asset('uploads/trademarks/' . $j->logo) }}');color:transparent" @endif>{{ $ini($j->trademark ?: $j->customer) ?: '–' }}</span>
                    <div><b>{{ $j->trademark ?: ($j->customer ?: '–') }}</b><span>{{ $j->trademark ? $j->customer : '' }}{{ $j->trademark && $j->country ? ' · ' : '' }}{{ $j->country }}</span></div>
                  </div>
                  @if(!$typeId)<div class="kb-type">{{ $nice($j->type) ?: 'Job' }}</div>@endif
                  @if(!$typeId && $j->stage && in_array($j->col, ['start', 'run'], true))<div class="kb-stage"><i class="mdi mdi-flag-outline"></i> {{ $nice($j->stage) }}</div>@endif
                  @if($j->tasks)<div class="kb-prog"><span class="b"><i style="width: {{ $j->pct }}%"></i></span>{{ $j->done }}/{{ $j->tasks }}</div>@endif
                  @if($j->next)
                    <div class="kb-ft">
                      @if($j->who)<span class="kb-av" style="--h: {{ $hue($j->who) }}" title="{{ $j->who }}">{{ $ini($j->who) }}</span>@else<span class="kb-av none" title="Unassigned">?</span>@endif
                      <span class="t" title="{{ $j->next }}">{{ $j->next }}</span>
                      @if($j->due)<span class="d {{ $dueLate ? 'late' : '' }}">{{ \Carbon\Carbon::parse($j->due)->format('d M') }}</span>@endif
                    </div>
                  @endif
                </a>
              @endforeach
              <div class="kb-empty" data-empty @if($list->count()) style="display:none" @endif>{{ $c['key'] === 'bill' ? 'Nothing waiting to be invoiced' : 'No jobs here' }}</div>
            </div>
          </section>
        @endforeach
      </div>
      @if(!$cards->count())
        <div class="mz-card"><div class="mz-empty">No jobs yet. A job is created from an approved quotation (Quotations › ⋯ › Create job).</div></div>
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var cards = Array.prototype.slice.call(document.querySelectorAll('.kb-card'));
  var q = document.getElementById('kbQ'), who = document.getElementById('kbWho'), mineB = document.getElementById('kbMine'), lateB = document.getElementById('kbLate');
  var mine = false, late = false, cnt = document.getElementById('kbCount');
  function apply() {
    var v = q.value.trim().toLowerCase(), shown = 0;
    cards.forEach(function (c) {
      var d = c.dataset, ok = (!v || d.q.indexOf(v) >= 0) && (!who.value || d.who === who.value) && (!mine || d.mine === '1') && (!late || d.late === '1');
      c.classList.toggle('kb-hide', !ok); if (ok) shown++;
    });
    document.querySelectorAll('.kb-col').forEach(function (col) {
      var vis = col.querySelectorAll('.kb-card:not(.kb-hide)');
      col.querySelector('[data-n]').textContent = vis.length;
      col.querySelector('[data-empty]').style.display = vis.length ? 'none' : '';
    });
    cnt.textContent = shown === cards.length ? cards.length + ' jobs' : shown + ' of ' + cards.length + ' jobs';
    try { localStorage.setItem('kbFilters', JSON.stringify({ q: q.value, who: who.value, mine: mine, late: late })); } catch (x) {}
  }
  try { var s = JSON.parse(localStorage.getItem('kbFilters') || 'null'); if (s) { q.value = s.q || ''; who.value = s.who || ''; mine = !!s.mine; late = !!s.late; } } catch (x) {}
  mineB.classList.toggle('on', mine); lateB.classList.toggle('on', late);
  mineB.addEventListener('click', function () { mine = !mine; this.classList.toggle('on', mine); apply(); });
  lateB.addEventListener('click', function () { late = !late; this.classList.toggle('on', late); apply(); });
  q.addEventListener('input', apply); who.addEventListener('change', apply);
  document.getElementById('kbType').addEventListener('change', function () { location.href = @json(route('jobs.board')) + (this.value ? '?type=' + this.value : ''); });
  apply();
})();
</script>
@endsection
