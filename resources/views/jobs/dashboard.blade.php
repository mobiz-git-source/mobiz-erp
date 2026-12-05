@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Jobs & Trademarks dashboard (MobizErpController@jobsDash_index). Progress = completed job tasks. --}}
@include('partials.mz-style')
@php
    $m = fn ($v) => number_format((float) $v, $dec);
    $m0 = fn ($v) => number_format((float) $v, 0);
    $pctOf = fn ($a, $b) => $b > 0 ? min(100, round($a / $b * 100)) : 0;
    $late = (int) ($taskTot->late ?? 0);
    $taskPct = $pctOf((int) ($taskTot->done ?? 0), (int) ($taskTot->n ?? 0));
    $tmOrder = ['New', 'Filed', 'Under Examination', 'Published', 'Registered', 'Expired'];
    $tmColor = ['New' => '#94a3b8', 'Filed' => '#6366f1', 'Under Examination' => '#f59e0b', 'Published' => '#0ea5e9', 'Registered' => '#10b981', 'Expired' => '#ef4444'];
    $funnel = [
        ['Draft', $quot['draft'] + $quot['revision'], url('quotations')],
        ['Awaiting approval', $quot['awaiting'], url('awaiting-approval-internal-index')],
        ['Approved', $quot['approved'], url('quotations')],
        ['Job started', $quot['with_job'], url('jobs')],
    ];
    $fMax = max(1, max(array_column($funnel, 1)));
    $attention = array_values(array_filter([
        [$late, 'Overdue tasks', 'past their expected date', url('task-list'), 'bad', 'mdi-alarm'],
        [$quot['awaiting'], 'Quotations to approve', 'waiting for internal approval', url('awaiting-approval-internal-index'), 'amber', 'mdi-file-check-outline'],
        [$quot['pending_acts'], 'Quotations with unapproved activities', 'activities still pending', url('unapproved-activities'), 'amber', 'mdi-playlist-check'],
        [(int) $drafts->n, 'Invoices to approve', $cur . ' ' . $m($drafts->v) . ' in draft', url('job-invoice-draft'), 'amber', 'mdi-receipt-text-check-outline'],
        [$quot['ready'], 'Approved, no job yet', $cur . ' ' . $m($quot['ready_value']) . ' ready to start', url('quotations'), 'info', 'mdi-rocket-launch-outline'],
        [(int) ($taskTot->unassigned ?? 0), 'Open tasks with nobody assigned', 'assign them to a person', url('task-list'), 'info', 'mdi-account-question-outline'],
        [$tmNoRenewal, 'Trademarks without a renewal date', 'renewal reminders need it', url('trademark-renewals'), 'info', 'mdi-calendar-alert'],
        [$renewPast, 'Renewals overdue', 'renewal date has passed', url('trademark-renewals'), 'bad', 'mdi-calendar-remove-outline'],
    ], fn ($a) => $a[0] > 0));
@endphp
<style>
  .jd-kpis { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 1200px) { .jd-kpis { grid-template-columns:repeat(3, minmax(0, 1fr)); } }
  @media (max-width: 640px) { .jd-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .jd-kpi { position:relative; overflow:hidden; display:block; background:#fff; border:1px solid var(--line); border-radius:14px; padding:12px 14px; color:var(--ink) !important; transition:transform .12s, box-shadow .15s; }
  .jd-kpi:hover { transform:translateY(-2px); box-shadow:0 10px 24px -12px rgba(55,48,163,.35); }
  .jd-kpi:after { content:""; position:absolute; right:-26px; top:-26px; width:84px; height:84px; border-radius:50%; background:var(--c); opacity:.08; }
  .jd-kpi i.mdi { position:absolute; right:12px; top:10px; font-size:20px; color:var(--c); }
  .jd-kpi span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); }
  .jd-kpi b { display:block; font-size:1.45rem; font-weight:800; letter-spacing:-.02em; margin-top:3px; color:var(--c); }
  .jd-kpi small { display:block; font-size:.72rem; color:var(--muted); margin-top:1px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .jd-grid { display:grid; gap:10px; margin-bottom:10px; }
  .jd-g21 { grid-template-columns:minmax(0, 2fr) minmax(0, 1fr); }
  .jd-g3 { grid-template-columns:repeat(3, minmax(0, 1fr)); }
  .jd-g11 { grid-template-columns:repeat(2, minmax(0, 1fr)); }
  @media (max-width: 1100px) { .jd-g21, .jd-g3, .jd-g11 { grid-template-columns:minmax(0, 1fr); } }
  .jd-body { padding:12px 14px; }
  .jd-prog { height:7px; border-radius:6px; background:#eef0f6; overflow:hidden; min-width:90px; }
  .jd-prog i { display:block; height:100%; border-radius:6px; background:linear-gradient(90deg, #6366f1, #8b5cf6); }
  .jd-prog.done i { background:var(--good); } .jd-prog.late i { background:linear-gradient(90deg, #f59e0b, #ef4444); }
  .jd-pc { font-size:.72rem; color:var(--muted); margin-top:3px; }
  .jd-tbl td { vertical-align:middle; }
  .jd-tbl .jno a { font-weight:700; color:#3730a3 !important; }
  .jd-tbl .tm { font-weight:600; }
  .jd-tbl .meta { display:block; font-size:.7rem; color:var(--muted); }
  .jd-next b { display:block; font-weight:600; font-size:.78rem; }
  .jd-next small { color:var(--muted); font-size:.7rem; }
  .pill.late { background:var(--bad-soft); color:var(--bad); }
  .pill.track { background:var(--good-soft); color:var(--good); }
  .pill.idle { background:#eef0f6; color:#64748b; }
  .jd-att { list-style:none; margin:0; padding:6px; }
  .jd-att a { display:flex; align-items:center; gap:11px; padding:9px 10px; border-radius:10px; color:var(--ink) !important; }
  .jd-att a:hover { background:#f6f7ff; }
  .jd-att .ic { flex:none; width:34px; height:34px; border-radius:10px; display:grid; place-items:center; font-size:18px; }
  .jd-att .bad .ic { background:var(--bad-soft); color:var(--bad); } .jd-att .amber .ic { background:var(--amber-soft); color:var(--amber); }
  .jd-att .info .ic { background:#eef0ff; color:#4f46e5; }
  .jd-att .t { flex:1; min-width:0; } .jd-att .t b { display:block; font-size:.82rem; font-weight:600; } .jd-att .t small { color:var(--muted); font-size:.72rem; }
  .jd-att .n { font-weight:800; font-size:1rem; }
  .jd-att .bad .n { color:var(--bad); } .jd-att .amber .n { color:var(--amber); } .jd-att .info .n { color:#4f46e5; }
  .jd-allgood { padding:26px 14px; text-align:center; color:var(--good); font-weight:600; }
  .jd-funnel { display:flex; flex-direction:column; gap:9px; }
  .jd-fr { display:grid; grid-template-columns:130px 1fr 44px; align-items:center; gap:10px; font-size:.8rem; color:var(--ink) !important; }
  .jd-fr .bar { height:26px; border-radius:8px; background:#f1f2f8; overflow:hidden; }
  .jd-fr .bar i { display:block; height:100%; border-radius:8px; background:linear-gradient(90deg, #4f46e5, #8b5cf6); min-width:6px; }
  .jd-fr:nth-child(2) .bar i { background:linear-gradient(90deg, #f59e0b, #fbbf24); } .jd-fr:nth-child(4) .bar i { background:linear-gradient(90deg, #059669, #34d399); }
  .jd-fr b { text-align:right; font-size:.95rem; }
  .jd-foot { margin-top:10px; padding-top:10px; border-top:1px dashed var(--line); font-size:.76rem; color:var(--muted); display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; }
  .jd-team { display:flex; flex-direction:column; gap:10px; }
  .jd-tr { display:grid; grid-template-columns:32px 1fr auto; gap:10px; align-items:center; }
  .jd-av { width:32px; height:32px; border-radius:50%; display:grid; place-items:center; font-size:.72rem; font-weight:800; color:#fff; background:linear-gradient(135deg, #6366f1, #8b5cf6); }
  .jd-tr .nm { font-size:.8rem; font-weight:600; }
  .jd-tr .bars { display:flex; height:6px; border-radius:6px; overflow:hidden; background:#eef0f6; margin-top:4px; }
  .jd-tr .bars i { display:block; height:100%; }
  .jd-tr .nums { font-size:.72rem; color:var(--muted); text-align:right; white-space:nowrap; }
  .jd-tr .nums b { color:var(--ink); }
  .jd-tm { display:flex; height:12px; border-radius:7px; overflow:hidden; background:#eef0f6; margin:4px 0 12px; }
  .jd-tm i { display:block; height:100%; }
  .jd-leg { display:grid; grid-template-columns:1fr 1fr; gap:6px 14px; font-size:.78rem; }
  .jd-leg span { display:flex; align-items:center; gap:7px; } .jd-leg span i { width:9px; height:9px; border-radius:3px; flex:none; }
  .jd-leg span b { margin-left:auto; }
  .jd-ren { list-style:none; margin:0; padding:0; }
  .jd-ren li { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:8px 0; border-bottom:1px solid #f1f2f6; }
  .jd-ren li:last-child { border-bottom:0; }
  .jd-ren b { font-size:.82rem; } .jd-ren small { display:block; color:var(--muted); font-size:.7rem; }
  .jd-days { font-size:.7rem; font-weight:800; padding:3px 8px; border-radius:7px; white-space:nowrap; }
  .jd-days.r { background:var(--bad-soft); color:var(--bad); } .jd-days.a { background:var(--amber-soft); color:var(--amber); } .jd-days.g { background:var(--good-soft); color:var(--good); }
  .jd-money { display:grid; grid-template-columns:repeat(3, 1fr); gap:8px; margin-bottom:12px; }
  .jd-money div { background:#f8f9fd; border-radius:10px; padding:9px 11px; }
  .jd-money span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .jd-money b { font-size:.98rem; }
  .jd-feed { list-style:none; margin:0; padding:0; }
  .jd-feed li { display:flex; gap:10px; padding:8px 0; border-bottom:1px solid #f1f2f6; font-size:.8rem; }
  .jd-feed li:last-child { border-bottom:0; }
  .jd-feed .dot { flex:none; width:26px; height:26px; border-radius:50%; background:var(--good-soft); color:var(--good); display:grid; place-items:center; font-size:14px; }
  .jd-feed small { display:block; color:var(--muted); font-size:.7rem; }
  .jd-feed a { color:#3730a3 !important; font-weight:600; }
  .jd-types { display:flex; flex-direction:column; gap:8px; }
  .jd-types div { display:grid; grid-template-columns:1fr auto; gap:3px 10px; font-size:.78rem; }
  .jd-types div .prog { grid-column:1 / -1; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Jobs &amp; Trademarks</h1>
          <p>Quotations, jobs, team workload, approvals and trademark renewals at a glance</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('trademarks') }}"><i class="mdi mdi-registered-trademark"></i> Trademarks</a>
          <a class="mz-hb" href="{{ url('jobs-board') }}"><i class="mdi mdi-view-column-outline"></i> Board</a>
          <a class="mz-hb" href="{{ url('jobs-report') }}"><i class="mdi mdi-chart-box-outline"></i> Profit report</a>
          <a class="mz-hb" href="{{ url('jobs') }}"><i class="mdi mdi-briefcase-outline"></i> Jobs</a>
          <a class="mz-hb solid" href="{{ route('quotations.create') }}"><i class="mdi mdi-plus"></i> New quotation</a>
        </div>
      </div>

      <div class="jd-kpis">
        <a class="jd-kpi" style="--c:#4f46e5" href="{{ url('quotations') }}"><i class="mdi mdi-file-document-outline"></i><span>Quotations</span><b>{{ $quot['total'] }}</b><small>{{ $quot['draft'] + $quot['awaiting'] + $quot['revision'] }} in progress</small></a>
        <a class="jd-kpi" style="--c:#0ea5e9" href="{{ url('quotations') }}"><i class="mdi mdi-rocket-launch-outline"></i><span>Ready to start</span><b>{{ $quot['ready'] }}</b><small>{{ $cur }} {{ $m0($quot['ready_value']) }} approved, no job</small></a>
        <a class="jd-kpi" style="--c:#7c3aed" href="{{ url('jobs') }}"><i class="mdi mdi-briefcase-clock-outline"></i><span>Jobs in progress</span><b>{{ $open->count() }}</b><small>{{ $doneJobs }} completed</small></a>
        <a class="jd-kpi" style="--c:{{ $late ? '#ef4444' : '#10b981' }}" href="{{ url('task-list') }}"><i class="mdi mdi-alarm"></i><span>Overdue tasks</span><b>{{ $late }}</b><small>{{ $taskPct }}% of all tasks done</small></a>
        <a class="jd-kpi" style="--c:#f59e0b" href="{{ url('job-invoice-draft') }}"><i class="mdi mdi-receipt-text-check-outline"></i><span>Invoices to approve</span><b>{{ (int) $drafts->n }}</b><small>{{ $cur }} {{ $m0($drafts->v) }}</small></a>
        <a class="jd-kpi" style="--c:#10b981" href="{{ url('trademarks') }}"><i class="mdi mdi-registered-trademark"></i><span>Trademarks</span><b>{{ $tmTotal }}</b><small>{{ $renew90 }} renewal{{ $renew90 === 1 ? '' : 's' }} in 90 days</small></a>
      </div>

      <div class="jd-grid jd-g21">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Jobs in progress</h3><small>{{ $open->count() }} open · next task and who has it</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl jd-tbl">
              <thead><tr><th>Job</th><th>Trademark</th><th style="width:170px">Progress</th><th>Next task</th><th>Status</th></tr></thead>
              <tbody>
                @forelse($open->take(10) as $j)
                  @php
                      $p = $pctOf((int) $j->done, (int) $j->tasks);
                      $nt = $nextTask[$j->id] ?? null;
                      $isLate = (int) $j->overdue > 0;
                  @endphp
                  <tr>
                    <td class="jno"><a href="{{ route('jobs.show', $j->id) }}">{{ $j->job_number ?: 'Job #' . $j->id }}</a><span class="meta">{{ \Illuminate\Support\Str::limit($j->customer ?: '–', 28) }}</span></td>
                    <td><span class="tm">{{ $j->trademark ?: '–' }}</span><span class="meta">{{ collect([$j->class ? 'Class ' . $j->class : null, $j->country])->filter()->implode(' · ') ?: \Illuminate\Support\Str::limit($j->job_type, 30) }}</span></td>
                    <td>
                      <div class="jd-prog {{ $isLate ? 'late' : '' }}"><i style="width: {{ $p }}%"></i></div>
                      <div class="jd-pc">{{ (int) $j->done }} of {{ (int) $j->tasks }} tasks · {{ $p }}%</div>
                    </td>
                    <td class="jd-next">@if($nt)<b>{{ \Illuminate\Support\Str::limit($nt->task_name, 34) }}</b><small>{{ $nt->assignee ?: 'Unassigned' }}@if($nt->expected_end_date) · due {{ sys_date($nt->expected_end_date) }}@endif</small>@else<small>No tasks yet</small>@endif</td>
                    <td>@if($isLate)<span class="pill late">{{ (int) $j->overdue }} overdue</span>@elseif((int) $j->tasks === 0)<span class="pill idle">Not planned</span>@else<span class="pill track">On track</span>@endif</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="mz-empty">No jobs in progress. Approved quotations become jobs from the quotation list.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if($open->count() > 10)<div class="jd-body" style="padding-top:8px"><a href="{{ url('jobs') }}" style="font-weight:600;font-size:.8rem">All {{ $open->count() }} open jobs →</a></div>@endif
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Needs attention</h3><small>{{ count($attention) }} item{{ count($attention) === 1 ? '' : 's' }}</small></div>
          @if($attention)
            <ul class="jd-att">
              @foreach($attention as [$n, $t, $sub, $href, $tone, $icon])
                <li class="{{ $tone }}"><a href="{{ $href }}"><span class="ic"><i class="mdi {{ $icon }}"></i></span><span class="t"><b>{{ $t }}</b><small>{{ $sub }}</small></span><span class="n">{{ $n }}</span></a></li>
              @endforeach
            </ul>
          @else
            <div class="jd-allgood"><i class="mdi mdi-check-circle-outline"></i> All clear: nothing waiting</div>
          @endif
        </div>
      </div>

      <div class="jd-grid jd-g11">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Quotation pipeline</h3><small>{{ $quot['total'] }} quotations</small></div>
          <div class="jd-body">
            <div class="jd-funnel">
              @foreach($funnel as [$label, $n, $href])
                <a class="jd-fr" href="{{ $href }}"><span>{{ $label }}</span><span class="bar"><i style="width: {{ max(2, round($n / $fMax * 100)) }}%"></i></span><b>{{ $n }}</b></a>
              @endforeach
            </div>
            <div class="jd-foot">
              <span>Approved value <b style="color:var(--ink)">{{ $cur }} {{ $m($quot['approved_value']) }}</b></span>
              <span>Win rate <b style="color:var(--ink)">{{ $pctOf($quot['approved'], $quot['approved'] + $quot['rejected']) }}%</b> · {{ $quot['rejected'] }} rejected</span>
            </div>
          </div>
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Team workload</h3><small>open · overdue · done in 30 days</small></div>
          <div class="jd-body">
            @if($team->count())
              @php $tMax = max(1, (int) $team->max(fn ($u) => (int) $u->open_n + (int) $u->done_30)); @endphp
              <div class="jd-team">
                @foreach($team as $u)
                  @php $ini = collect(preg_split('/\s+/', trim($u->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''); $on = (int) $u->open_n - (int) $u->late_n; @endphp
                  <div class="jd-tr">
                    <span class="jd-av">{{ $ini }}</span>
                    <div><div class="nm">{{ $u->name }}</div>
                      <div class="bars"><i style="width: {{ round((int) $u->late_n / $tMax * 100) }}%; background:#ef4444"></i><i style="width: {{ round($on / $tMax * 100) }}%; background:#6366f1"></i><i style="width: {{ round((int) $u->done_30 / $tMax * 100) }}%; background:#34d399"></i></div></div>
                    <div class="nums"><b>{{ (int) $u->open_n }}</b> open{!! (int) $u->late_n ? ' · <b style="color:var(--bad)">' . (int) $u->late_n . '</b> late' : '' !!} · {{ (int) $u->done_30 }} done</div>
                  </div>
                @endforeach
              </div>
            @else
              <div class="mz-empty">No tasks are assigned to anyone yet.</div>
            @endif
          </div>
        </div>
      </div>

      <div class="jd-grid jd-g3">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Upcoming renewals</h3><a href="{{ url('trademark-renewals') }}" style="font-size:.74rem;font-weight:600">Renewals →</a></div>
          <div class="jd-body">
            @if($renewals->count())
              <ul class="jd-ren">
                @foreach($renewals as $r)
                  @php $d = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($r->renewal_date), false); @endphp
                  <li><div><b>{{ $r->trademark }}</b><small>{{ collect([$r->customer, $r->class ? 'Class ' . $r->class : null, $r->country])->filter()->implode(' · ') }}</small></div>
                    <span class="jd-days {{ $d < 0 ? 'r' : ($d <= 60 ? 'a' : 'g') }}">{{ $d < 0 ? abs($d) . ' days late' : ($d === 0 ? 'today' : 'in ' . $d . ' days') }}</span></li>
                @endforeach
              </ul>
            @else
              <div class="mz-empty">No renewals in the next 6 months.@if($tmNoRenewal)<br><small>{{ $tmNoRenewal }} trademarks have no renewal date yet.</small>@endif</div>
            @endif
          </div>
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Trademark portfolio</h3><small>{{ $tmTotal }} marks</small></div>
          <div class="jd-body">
            @php $others = $tmStatus->except($tmOrder)->sum(); @endphp
            <div class="jd-tm">
              @foreach($tmOrder as $st)@if(($tmStatus[$st] ?? 0) > 0)<i style="width: {{ $pctOf($tmStatus[$st], $tmTotal) }}%; background:{{ $tmColor[$st] }}" title="{{ $st }}"></i>@endif @endforeach
              @if($others)<i style="width: {{ $pctOf($others, $tmTotal) }}%; background:#cbd5e1"></i>@endif
            </div>
            <div class="jd-leg">
              @foreach($tmOrder as $st)<span><i style="background:{{ $tmColor[$st] }}"></i>{{ $st }}<b>{{ (int) ($tmStatus[$st] ?? 0) }}</b></span>@endforeach
            </div>
          </div>
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Job types</h3><small>{{ $open->count() + $doneJobs }} jobs</small></div>
          <div class="jd-body">
            @php $tyMax = max(1, (int) $types->max()); @endphp
            <div class="jd-types">
              @forelse($types as $name => $n)
                <div><span>{{ \Illuminate\Support\Str::limit(ucwords(strtolower($name)), 40) }}</span><b>{{ $n }}</b><div class="prog jd-prog"><i style="width: {{ round($n / $tyMax * 100) }}%"></i></div></div>
              @empty
                <div class="mz-empty">No jobs yet.</div>
              @endforelse
            </div>
          </div>
        </div>
      </div>

      <div class="jd-grid jd-g11">
        <div class="mz-card">
          <div class="mz-card-h"><h3>Billing</h3><small>activities on jobs</small></div>
          <div class="jd-body">
            <div class="jd-money">
              <div><span>Job value</span><b>{{ $m0($bill->v) }}</b></div>
              <div><span>Invoiced</span><b>{{ $m0($bill->inv) }}</b></div>
              <div><span>Collected</span><b style="color:var(--good)">{{ $m0($bill->paid) }}</b></div>
            </div>
            <div class="jd-pc" style="margin-bottom:4px">Invoiced {{ $pctOf($bill->inv, $bill->v) }}% of job value</div>
            <div class="jd-prog"><i style="width: {{ $pctOf($bill->inv, $bill->v) }}%"></i></div>
            <div class="jd-pc" style="margin:10px 0 4px">Collected {{ $pctOf($bill->paid, $bill->inv) }}% of invoiced</div>
            <div class="jd-prog done"><i style="width: {{ $pctOf($bill->paid, $bill->inv) }}%"></i></div>
            <div class="jd-foot"><span>To collect <b style="color:var(--ink)">{{ $cur }} {{ $m(max(0, $bill->inv - $bill->paid)) }}</b></span><span>Not invoiced yet <b style="color:var(--ink)">{{ $cur }} {{ $m(max(0, $bill->v - $bill->inv)) }}</b></span></div>
          </div>
        </div>

        <div class="mz-card">
          <div class="mz-card-h"><h3>Recently completed</h3><a href="{{ url('task-list') }}" style="font-size:.74rem;font-weight:600">Task list →</a></div>
          <div class="jd-body">
            <ul class="jd-feed">
              @forelse($recent as $r)
                <li><span class="dot"><i class="mdi mdi-check"></i></span><div><b>{{ $r->task_name }}</b> on <a href="{{ route('jobs.show', $r->job_id) }}">{{ $r->job_number ?: 'Job #' . $r->job_id }}</a><small>{{ $r->who ?: 'Someone' }} · {{ \Carbon\Carbon::parse($r->at)->diffForHumans() }}</small></div></li>
              @empty
                <li class="mz-empty" style="justify-content:center">Nothing completed yet.</li>
              @endforelse
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
