@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => $staff])
<style>
  .pd-grid { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(0,1fr); gap:16px; margin-bottom:16px; }
  @media (max-width:1100px) { .pd-grid { grid-template-columns:1fr; } }
  .pd-prog td { vertical-align:middle; }
  .pd-types { display:flex; flex-direction:column; gap:5px; min-width:220px; }
  .pd-types div { display:grid; grid-template-columns:70px 1fr 48px; gap:8px; align-items:center; font-size:.76rem; }
  .pd-feed { display:flex; flex-direction:column; padding:6px; max-height:420px; overflow:auto; }
  .pd-it { display:grid; grid-template-columns:42px minmax(0,1fr) auto; gap:12px; align-items:center; padding:9px 10px; border-radius:12px;
           cursor:pointer; text-decoration:none !important; color:inherit; transition:background .12s; }
  .pd-it:hover { background:var(--soft); }
  .pd-ic { width:36px; height:36px; border-radius:11px; display:grid; place-items:center; font-size:1.05rem;
           background:color-mix(in srgb, var(--c, #4f46e5) 12%, transparent); color:var(--c, #4f46e5); }
  .pd-date { width:42px; height:42px; border-radius:12px; display:flex; flex-direction:column; align-items:center; justify-content:center; line-height:1;
             background:#ffe4ea; color:#be123c; }
  .pd-date b { font-size:1rem; } .pd-date small { font-size:.6rem; font-weight:700; text-transform:uppercase; margin-top:2px; }
  .pd-it .pd-t { font-weight:650; font-size:.84rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--ink); }
  .pd-it .pd-m { font-size:.74rem; color:var(--muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:1px; }
  .pd-it .pd-r { font-size:.72rem; color:var(--muted); white-space:nowrap; text-align:right; }
  .mz-kpi.bad b { color:var(--bad); } .mz-kpi.warn b { color:var(--amber); }
  a.mz-kpi { text-decoration:none; color:inherit; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>Projects · {{ $month }}</h1><p>Client packages, deliverables and approvals at a glance</p></div>
        <div class="mz-right">
          @if(\App\Http\Middleware\MenuAccess::can('pm/projects'))<a href="{{ route('pm.projects.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New project</a>@endif
          @include('partials.back-link', ['url' => url('/dashboard')])
        </div>
      </div>
      @include('pm._nav')

      <div class="mz-kpis">
        <a class="mz-kpi" href="{{ route('pm.projects') }}"><span>Active clients</span><b>{{ $kpi['clients'] }}</b><small>{{ $kpi['open'] }} open deliverables</small></a>
        @if($kpi['due_week'])<div class="mz-kpi"><span>Due in 7 days</span><b>{{ $kpi['due_week'] }}</b><small>deliverables</small></div>@endif
        @if($kpi['overdue'])<div class="mz-kpi bad"><span>Overdue</span><b>{{ $kpi['overdue'] }}</b><small>past their due date</small></div>@endif
        @if($kpi['waiting_client'])<div class="mz-kpi warn"><span>Waiting on clients</span><b>{{ $kpi['waiting_client'] }}</b><small>approval sent, no answer yet</small></div>@endif
        @if($kpi['in_review'])<div class="mz-kpi"><span>Internal review</span><b>{{ $kpi['in_review'] }}</b><small>waiting for an account manager</small></div>@endif
        @if($kpi['sla_late'])<div class="mz-kpi warn"><span>Stuck</span><b>{{ $kpi['sla_late'] }}</b><small>longer in a stage than its target</small></div>@endif
        <div class="mz-kpi good"><span>Delivered this month</span><b>{{ $kpi['done_month'] }}</b><small>ready to post</small></div>
      </div>

      <div class="pd-grid">
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>This month by client</h3><a class="mz-btn" href="{{ route('pm.projects') }}">All projects</a></div>
          <div class="mz-scroll">
            <table class="mz-tbl pd-prog">
              <thead><tr><th>Client project</th><th>Account manager</th><th>Package progress</th><th class="n">Done</th><th>Flags</th></tr></thead>
              <tbody>
                @forelse($progress as $p)
                  <tr style="cursor:pointer" onclick="location.href='{{ route('pm.projects.show', $p['id']) }}'">
                    <td><b>{{ $p['name'] }}</b><div class="mz-note">{{ $p['code'] }} · {{ $p['kind'] === 'retainer' ? 'monthly' : 'one-off' }}</div></td>
                    <td>{{ $p['am'] ?: '—' }}</td>
                    <td>
                      @if(count($p['items']))
                        <div class="pd-types">
                          @foreach($p['items'] as $it)
                            <div><span class="pm-chip" style="--c:{{ $it['color'] }}">{{ $it['type'] }}</span><span class="pm-bar"><i style="width:{{ $it['total'] ? round($it['done'] / $it['total'] * 100) : 0 }}%"></i></span><span>{{ $it['done'] }}/{{ $it['total'] }}</span></div>
                          @endforeach
                        </div>
                      @else <span class="mz-note">no plan for this month</span> @endif
                    </td>
                    <td class="n"><b>{{ $p['total'] ? round($p['done'] / $p['total'] * 100) : 0 }}%</b></td>
                    <td style="white-space:normal">
                      @if($p['overdue'])<span class="pm-tag bad">{{ $p['overdue'] }} overdue</span>@endif
                      @if($p['waiting_client'])<span class="pm-tag warn">{{ $p['waiting_client'] }} with client</span>@endif
                      @if($p['calendar'] === 'changes')<span class="pm-tag bad">calendar: changes</span>@elseif($p['calendar'] === 'sent')<span class="pm-tag warn">calendar sent</span>@elseif($p['calendar'] === 'approved')<span class="pm-tag ok">calendar approved</span>@endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="mz-empty">No active projects yet — <a href="{{ route('pm.projects.create') }}">create the first one</a>.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

        <div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
            <div class="mz-card-h"><h3>Waiting on clients</h3></div>
            <div class="pd-feed">
            @forelse($waiting as $w)
              @php $wd = (int) abs(\Carbon\Carbon::parse($w['waiting_client_since'])->startOfDay()->c2DiffInDays(now()->startOfDay())); @endphp
              <div class="pd-it" data-open="{{ $w['id'] }}">
                <span class="pd-ic" style="--c:#d97706"><i class="mdi mdi-account-clock-outline"></i></span>
                <div style="min-width:0"><div class="pd-t">{{ $w['title'] }}</div><div class="pd-m">{{ $w['project'] }} · {{ $w['stage'] }}</div></div>
                <span class="pm-tag {{ $wd >= 3 ? 'bad' : 'warn' }}">{{ $wd ? $wd . ' day' . ($wd > 1 ? 's' : '') : 'today' }}</span>
              </div>
            @empty
              <div class="pm-empty">Nothing waiting on clients.</div>
            @endforelse
            </div>
          </div>
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>Shoots · next 14 days</h3><a class="mz-btn" href="{{ route('pm.shoots') }}">Calendar</a></div>
            <div class="pd-feed">
            @forelse($shoots as $s)
              @php $sd = \Carbon\Carbon::parse($s->shoot_date); @endphp
              <a class="pd-it" href="{{ route('pm.shoots', ['month' => $sd->format('Y-m')]) }}">
                <span class="pd-date"><b>{{ $sd->format('d') }}</b><small>{{ $sd->format('M') }}</small></span>
                <div style="min-width:0"><div class="pd-t">{{ $s->title }}</div><div class="pd-m">{{ collect([$projNames[$s->project_id] ?? null, $s->location])->filter()->implode(' · ') }}</div></div>
                <span class="pd-r">{{ $sd->isToday() ? 'Today' : ($sd->isTomorrow() ? 'Tomorrow' : $sd->format('D')) }}@if($s->start_time)<br><b style="color:var(--ink)">{{ substr($s->start_time, 0, 5) }}</b>@endif</span>
              </a>
            @empty
              <div class="pm-empty">No shoots planned.</div>
            @endforelse
            </div>
          </div>
        </div>
      </div>

      <div class="pd-grid">
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Recent activity</h3></div>
          <div class="pd-feed">
          @forelse($recent as $r)
            @php
              [$lab, $ic, $col] = [
                'posted' => ['Posted on social', 'mdi-share-variant', '#059669'],
                'create' => ['Created', 'mdi-plus', '#4f46e5'], 'move' => ['Moved', 'mdi-arrow-right', '#475569'],
                'approve' => ['Approved', 'mdi-check', '#059669'], 'reject' => ['Sent back', 'mdi-undo', '#dc2626'],
                'client_approve' => ['Client approved', 'mdi-check-decagram', '#059669'], 'client_changes' => ['Client asked for changes', 'mdi-comment-alert-outline', '#d97706'],
                'sent' => ['Sent to client', 'mdi-send-outline', '#d97706'], 'assign' => ['Assigned', 'mdi-account-arrow-right-outline', '#0891b2'],
                'cancel' => ['Cancelled', 'mdi-close', '#94a3b8'], 'reopen' => ['Reopened', 'mdi-restore', '#7c3aed'],
              ][$r['action']] ?? [$r['action'], 'mdi-circle-small', '#64748b'];
              $ago = \Carbon\Carbon::parse($r['at'])->diffForHumans(null, true, true);
            @endphp
            <div class="pd-it" data-open="{{ $r['id'] }}">
              <span class="pd-ic" style="--c:{{ $col }}"><i class="mdi {{ $ic }}"></i></span>
              <div style="min-width:0">
                <div class="pd-t">{{ $r['title'] }} <span class="pm-chip" style="--c:{{ $col }};margin-left:4px">{{ $lab }}{{ $r['to'] ? ' → ' . $r['to'] : '' }}</span></div>
                <div class="pd-m">{{ $r['project'] }} · {{ $r['by'] }}{{ $r['note'] ? ' — ' . $r['note'] : '' }}</div>
              </div>
              <span class="pd-r">{{ $ago }}</span>
            </div>
          @empty
            <div class="pm-empty">No activity yet.</div>
          @endforelse
          </div>
        </div>
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Team workload</h3></div>
          <table class="mz-tbl">
            <thead><tr><th>Person</th><th class="n">Open</th><th class="n">In review</th><th class="n">Overdue</th></tr></thead>
            <tbody>
              @forelse($workload as $w)
                <tr style="cursor:pointer" onclick="location.href='{{ route('pm.my-work') }}?user={{ $w['id'] }}'"><td>{{ $w['name'] }}</td><td class="n"><b>{{ $w['open'] }}</b></td><td class="n">{{ $w['review'] ?: '—' }}</td><td class="n {{ $w['overdue'] ? 'neg' : '' }}">{{ $w['overdue'] ?: '—' }}</td></tr>
              @empty
                <tr><td colspan="4" class="mz-empty">No open work.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  document.querySelectorAll('[data-open]').forEach(el => el.addEventListener('click', () => PM.open(el.dataset.open, () => {})));
</script>
@endsection
