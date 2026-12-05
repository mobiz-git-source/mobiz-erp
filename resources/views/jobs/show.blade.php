@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Job page: the job's facts, progress, every activity with its tasks, fees, invoices, documents and log,
     and an activity feed. Work on the tasks happens on the job workspace (jobs.edit-details). --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, $dec);
    $pct = $stats['tasks'] ? round($stats['done'] / $stats['tasks'] * 100) : 0;
    $today = now()->startOfDay();
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
    $tm = $job->trademark;
    $actState = function ($a) use ($today) {
        $t = $a->tasks;
        if (!$t->count()) return ['idle', 'No tasks'];
        if ($t->every(fn ($x) => $x->status === 'Completed')) return ['done', 'Done'];
        if ($t->contains(fn ($x) => $x->status !== 'Completed' && $x->expected_end_date && \Carbon\Carbon::parse($x->expected_end_date)->lt($today))) return ['late', 'Overdue'];
        if ($t->contains(fn ($x) => $x->status === 'Completed' || $x->status === 'In Progress')) return ['run', 'In progress'];
        return ['idle', 'Not started'];
    };
    $ring = 2 * M_PI * 34;
@endphp
<style>
  .jv-top { display:grid; grid-template-columns:minmax(0, 1fr) 330px; gap:10px; margin-bottom:10px; }
  @media (max-width: 1100px) { .jv-top { grid-template-columns:minmax(0, 1fr); } }
  .jv-facts { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:14px 18px; padding:16px; }
  @media (max-width: 800px) { .jv-facts { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .jv-facts span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:2px; }
  .jv-facts b { font-weight:600; font-size:.86rem; }
  .jv-facts a { color:#3730a3 !important; font-weight:600; }
  .jv-mark { display:flex; align-items:center; gap:10px; }
  .jv-mark i.th { flex:none; width:38px; height:38px; border-radius:10px; border:1px solid var(--line); background:#f4f3ff center/contain no-repeat; display:grid; place-items:center; font-style:normal; font-weight:800; color:#4f46e5; font-size:.78rem; }
  .jv-prog { display:flex; align-items:center; gap:16px; padding:16px; }
  .jv-prog svg { flex:none; }
  .jv-prog .jv-big { display:block; font-size:1.5rem; line-height:1.15; font-weight:800; letter-spacing:-.02em; white-space:nowrap; color:var(--ink); position:static; }
  .jv-prog .jv-sm { display:block; color:var(--muted); font-size:.76rem; line-height:1.4; position:static; }
  .jv-prog .jv-txt { min-width:0; display:flex; flex-direction:column; }
  .jv-money { display:grid; grid-template-columns:repeat(3, 1fr); border-top:1px solid var(--line); }
  .jv-money div { padding:10px 12px; border-right:1px solid var(--line); }
  .jv-money div:last-child { border-right:0; }
  .jv-money span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .jv-money b { font-size:.92rem; }
  .jv-main { display:grid; grid-template-columns:minmax(0, 1fr) 330px; gap:10px; }
  @media (max-width: 1100px) { .jv-main { grid-template-columns:minmax(0, 1fr); } }
  .jv-act { margin-bottom:10px; overflow:hidden; }
  .jv-ah { display:flex; align-items:center; gap:12px; padding:12px 14px; border-bottom:1px solid var(--line); }
  .jv-ah .ix { flex:none; width:30px; height:30px; border-radius:50%; display:grid; place-items:center; font-weight:800; font-size:.8rem; background:#eef0ff; color:#4338ca; }
  .jv-act.done .ix { background:#10b981; color:#fff; } .jv-act.late .ix { background:#fdecec; color:#c2362f; }
  .jv-ah .nm { flex:1; min-width:0; } .jv-ah .nm b { display:block; font-size:.9rem; } .jv-ah .nm small { color:var(--muted); font-size:.72rem; }
  .ast { font-size:.68rem; font-weight:700; padding:3px 9px; border-radius:999px; white-space:nowrap; }
  .ast.done { background:#e6f6ef; color:#12805c; } .ast.run { background:#eef0ff; color:#4338ca; } .ast.late { background:#fdecec; color:#c2362f; } .ast.idle { background:#eef0f5; color:#64748b; }
  .jv-amt { text-align:right; font-size:.78rem; white-space:nowrap; } .jv-amt b { display:block; font-size:.88rem; } .jv-amt small { color:var(--muted); }
  .jv-tasks { list-style:none; margin:0; padding:4px 14px 6px 56px; }
  .jv-tasks li { display:flex; align-items:center; gap:10px; padding:7px 0; border-bottom:1px dashed #eceef5; font-size:.82rem; }
  .jv-tasks li:last-child { border-bottom:0; }
  .jv-tasks .ck { flex:none; width:20px; height:20px; border-radius:6px; border:2px solid #cfd3e1; display:grid; place-items:center; font-size:13px; color:#fff; }
  .jv-tasks li.done .ck { background:#10b981; border-color:#10b981; }
  .jv-tasks li.prog .ck { border-color:#6366f1; }
  .jv-tasks li.done .tn { color:#64748b; text-decoration:line-through; text-decoration-color:#cbd5e1; }
  .jv-tasks .tn { flex:1; min-width:0; }
  .jv-tasks .who { font-size:.72rem; color:var(--muted); white-space:nowrap; }
  .jv-tasks .dd { font-size:.72rem; white-space:nowrap; min-width:92px; text-align:right; color:var(--muted); }
  .jv-tasks .dd.late { color:#c2362f; font-weight:700; }
  .jv-extra { padding:6px 14px 12px 56px; display:flex; flex-wrap:wrap; gap:6px; }
  .jv-doc { display:inline-flex; align-items:center; gap:5px; font-size:.74rem; padding:4px 9px; border-radius:8px; background:#f6f7fb; border:1px solid var(--line); color:#334155 !important; }
  .jv-doc:hover { border-color:#c9cdf8; }
  .jv-feed { list-style:none; margin:0; padding:6px 14px; }
  .jv-feed li { display:flex; gap:10px; padding:9px 0; border-bottom:1px solid #f1f2f6; font-size:.8rem; }
  .jv-feed li:last-child { border-bottom:0; }
  .jv-feed .ic { flex:none; width:26px; height:26px; border-radius:50%; display:grid; place-items:center; font-size:14px; }
  .jv-feed .ok .ic { background:#e6f6ef; color:#12805c; } .jv-feed .info .ic { background:#eef0ff; color:#4338ca; } .jv-feed .doc .ic { background:#fff4dd; color:#a86b0f; }
  .jv-feed b { font-weight:600; } .jv-feed small { display:block; color:var(--muted); font-size:.7rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $job->job_number ?: 'Job #' . $job->id }}</h1>
          <p>{{ collect([$tm->trademark ?? null, $job->customer->name ?? null, $nice($facts['type'])])->filter()->implode(' · ') }}</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('jobs.index') }}"><i class="mdi mdi-arrow-left"></i> Jobs</a>
          @if($isAccounts)<a class="mz-hb" href="{{ route('jobs.edit', $job->id) }}"><i class="mdi mdi-receipt-text-outline"></i> Invoice</a>@endif
          <a class="mz-hb" href="{{ route('jobs.create-purchase', $job->id) }}"><i class="mdi mdi-cart-outline"></i> Purchase</a>
          <a class="mz-hb solid" href="{{ route('jobs.edit-details', $job->id) }}"><i class="mdi mdi-play-circle-outline"></i> Work on tasks</a>
        </div>
      </div>

      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif

      <div class="jv-top">
        <div class="mz-card">
          <div class="jv-facts">
            <div style="grid-column:span 2"><span>Mark</span>
              @if($tm)<div class="jv-mark"><i class="th" @if($tm->logo) style="background-image:url('{{ asset('uploads/trademarks/' . $tm->logo) }}');color:transparent" @endif>{{ mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N}]/u', '', (string) $tm->trademark), 0, 2)) }}</i><div><a href="{{ route('trademarks.show', $tm->id) }}">{{ $tm->trademark }}</a><br><small style="color:var(--muted)">{{ $tm->status ?: 'New' }}</small></div></div>@else<b>–</b>@endif</div>
            <div><span>Client</span><b>{{ $job->customer->name ?? '–' }}</b></div>
            <div><span>Quotation</span>@if($job->quotation)<a href="{{ route('quotations.edit', $job->quotation->id) }}">{{ $job->quotation->quotation_no }}</a>@else<b>–</b>@endif</div>
            <div><span>Job type</span><b>{{ $nice($facts['type']) ?: '–' }}</b></div>
            <div><span>Class · country</span><b>{{ collect([$facts['class'] ? 'Class ' . $facts['class'] : null, $facts['country']])->filter()->implode(' · ') ?: '–' }}</b></div>
            <div><span>Started</span><b>{{ $stats['start'] ? sys_date($stats['start']) : 'Not yet' }}</b></div>
            <div><span>Expected to finish</span><b>{{ $stats['due'] ? sys_date($stats['due']) : '–' }}</b></div>
          </div>
        </div>
        <div class="mz-card">
          <div class="jv-prog">
            <svg width="84" height="84" viewBox="0 0 84 84"><circle cx="42" cy="42" r="34" fill="none" stroke="#eef0f6" stroke-width="9"/>
              <circle cx="42" cy="42" r="34" fill="none" stroke="{{ $stats['late'] ? '#ef4444' : ($pct === 100 ? '#10b981' : '#6366f1') }}" stroke-width="9" stroke-linecap="round"
                      stroke-dasharray="{{ round($ring * $pct / 100, 1) }} {{ round($ring, 1) }}" transform="rotate(-90 42 42)"/>
              <text x="42" y="47" text-anchor="middle" font-size="16" font-weight="800" fill="#111827">{{ $pct }}%</text></svg>
            <div class="jv-txt"><span class="jv-big">{{ $stats['done'] }} / {{ $stats['tasks'] }}</span><span class="jv-sm">tasks completed</span>
              @if($stats['late'])<span class="jv-sm" style="color:#c2362f;font-weight:700">{{ $stats['late'] }} overdue</span>@elseif($stats['tasks'] && $pct === 100)<span class="jv-sm" style="color:#12805c;font-weight:700">All done</span>@endif</div>
          </div>
          <div class="jv-money">
            <div><span>Value</span><b>{{ $m($stats['value']) }}</b></div>
            <div><span>Invoiced</span><b>{{ $m($stats['invoiced']) }}</b></div>
            <div><span>Collected</span><b style="color:#12805c">{{ $m($stats['paid']) }}</b></div>
          </div>
        </div>
      </div>

      <div class="jv-main">
        <div>
          @forelse($job->activities as $i => $a)
            @php [$ak, $al] = $actState($a); $tdone = $a->tasks->where('status', 'Completed')->count(); @endphp
            <div class="mz-card jv-act {{ $ak }}">
              <div class="jv-ah">
                <span class="ix">@if($ak === 'done')<i class="mdi mdi-check"></i>@else{{ $i + 1 }}@endif</span>
                <div class="nm"><b>{{ $nice($a->title) }}</b><small>{{ $tdone }} of {{ $a->tasks->count() }} tasks{{ $a->assignedUser ? ' · ' . $a->assignedUser->name : ($a->department ? ' · ' . $a->department->name : '') }}{{ $a->requires_approval ? ' · needs approval' : '' }}</small></div>
                <span class="ast {{ $ak }}">{{ $al }}</span>
                <div class="jv-amt"><b>{{ $m($a->total_amount) }}</b>@if((float) $a->invoice_amount > 0)<small>invoiced {{ $m($a->invoice_amount) }}@if((float) $a->paid_amount > 0) · paid {{ $m($a->paid_amount) }}@endif</small>@else<small>not invoiced</small>@endif</div>
              </div>
              @if($a->tasks->count())
                <ul class="jv-tasks">
                  @foreach($a->tasks as $t)
                    @php
                        $done = $t->status === 'Completed';
                        $late = !$done && $t->expected_end_date && \Carbon\Carbon::parse($t->expected_end_date)->lt($today);
                    @endphp
                    <li class="{{ $done ? 'done' : ($t->status === 'In Progress' ? 'prog' : '') }}">
                      <span class="ck">@if($done)<i class="mdi mdi-check"></i>@endif</span>
                      <span class="tn">{{ $t->task_name }}</span>
                      <span class="who">{{ $t->assignedUser->name ?? 'Unassigned' }}</span>
                      <span class="dd {{ $late ? 'late' : '' }}">@if($done){{ $t->end_date ? 'done ' . sys_date($t->end_date) : 'done' }}@elseif($t->expected_end_date){{ $late ? 'was due ' : 'due ' }}{{ sys_date($t->expected_end_date) }}@else – @endif</span>
                    </li>
                  @endforeach
                </ul>
              @endif
              @if($a->documents->count())
                <div class="jv-extra">
                  @foreach($a->documents as $d)<a class="jv-doc" href="{{ asset('storage/' . $d->file_path) }}" target="_blank" rel="noopener"><i class="mdi mdi-paperclip"></i> {{ \Illuminate\Support\Str::limit($d->document_name ?: basename((string) $d->file_path), 34) }}</a>@endforeach
                </div>
              @endif
            </div>
          @empty
            <div class="mz-card"><div class="mz-empty">This job has no activities yet.</div></div>
          @endforelse
        </div>

        <div>
          <div class="mz-card">
            <div class="mz-card-h"><h3>Activity</h3><small>latest first</small></div>
            @if($feed->count())
              <ul class="jv-feed">
                @foreach($feed as $f)
                  <li class="{{ $f['tone'] }}"><span class="ic"><i class="mdi {{ $f['icon'] }}"></i></span><div><b>{{ \Illuminate\Support\Str::limit($f['text'], 70) }}</b><small>{{ $f['sub'] }} · {{ $f['at']->diffForHumans() }}</small></div></li>
                @endforeach
              </ul>
            @else
              <div class="mz-empty">Nothing recorded yet.</div>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
