@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => $users])
@php
    $periodC = $period ? \Carbon\Carbon::parse($period) : null;
    $nextMonth = ($cycles->first() ? \Carbon\Carbon::parse($cycles->first()->period) : now()->subMonth())->addMonth()->format('Y-m');
    if ($periodC === null && $project->kind === 'retainer') $nextMonth = now()->format('Y-m');
@endphp
<style>
  .pw-months { display:flex; gap:6px; flex-wrap:wrap; align-items:center; margin-bottom:12px; }
  .pw-months a { padding:6px 12px; border-radius:99px; font-size:.78rem; font-weight:600; text-decoration:none; color:#475569; background:#fff; border:1px solid var(--line); }
  .pw-months a.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .pw-plan { display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding:12px 16px; }
  .pw-plan label { display:flex; align-items:center; gap:6px; font-size:.82rem; }
  .pw-plan input { width:64px; height:32px; text-align:right; }
  .pw-tb { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; margin:4px 0 12px; }
  .pw-seg { display:inline-flex; background:#fff; border:1px solid var(--line); border-radius:11px; padding:3px; }
  .pw-seg button { border:0; background:none; padding:6px 12px; border-radius:8px; font-weight:600; font-size:.8rem; color:var(--muted); cursor:pointer; }
  .pw-seg button.on { background:var(--accent); color:#fff; }
  .pw-cal { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); gap:6px; }
  .pw-cal .pw-wd { font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--muted); text-align:center; }
  .pw-day { background:#fff; border:1px solid var(--line); border-radius:10px; min-height:92px; padding:6px; display:flex; flex-direction:column; gap:4px; }
  .pw-day.out { background:transparent; border-style:dashed; opacity:.5; }
  .pw-day.today { border-color:var(--accent); box-shadow:0 0 0 2px #e0e3ff; }
  .pw-day .pw-dn { font-size:.72rem; font-weight:700; color:var(--muted); }
  .pw-ev { font-size:.72rem; font-weight:600; padding:3px 6px; border-radius:6px; cursor:pointer; background:color-mix(in srgb, var(--c) 14%, #fff); color:var(--c); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .pw-side { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:16px; }
  @media (max-width:1150px) { .pw-side { grid-template-columns:1fr; } }
  .pw-info { padding:12px 16px; display:grid; gap:8px; font-size:.84rem; }
  .pw-info div { display:flex; justify-content:space-between; gap:10px; } .pw-info span { color:var(--muted); }
  /* project costs (2026-11-11) */
  .pc-sum { display:grid; grid-template-columns:1fr 1fr; gap:8px; padding:10px 14px; border-bottom:1px solid var(--line); }
  .pc-sum div { background:var(--soft); border-radius:10px; padding:7px 10px; }
  .pc-sum span { display:block; font-size:.62rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .pc-sum b { font-size:.95rem; } .pc-sum .neg { color:var(--bad); } .pc-sum .pos { color:var(--good); }
  .pc-row { padding:9px 14px; border-top:1px solid var(--line); font-size:.82rem; }
  .pc-row.cx { opacity:.55; } .pc-row.cx .pc-amt { text-decoration:line-through; }
  .pc-top { display:flex; justify-content:space-between; gap:8px; align-items:flex-start; }
  .pc-top b { font-weight:700; } .pc-amt { font-weight:700; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .pc-sub { color:var(--muted); font-size:.74rem; margin-top:2px; }
  .pc-act { display:flex; flex-wrap:wrap; gap:4px; margin-top:6px; align-items:center; }
  .pc-act .pm-btn { height:24px; font-size:.7rem; padding:0 8px; }
  .pc-bar { height:4px; background:#eef0f5; border-radius:99px; overflow:hidden; margin-top:6px; } .pc-bar i { display:block; height:100%; background:var(--good); }
  .pc-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
  .pc-grid .full { grid-column:1 / -1; }
  .pc-tot { display:flex; justify-content:flex-end; gap:16px; font-size:.84rem; margin-top:4px; } .pc-tot b { font-size:.95rem; }
  #pcMd input[type=number]::-webkit-outer-spin-button, #pcMd input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  #pcMd input[type=number] { -moz-appearance:textfield; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>{{ $project->name }}</h1>
          <p>{{ $project->code }} · {{ $customer ?: ($project->client_contact ?: 'no customer linked') }} · {{ $project->kind === 'retainer' ? 'Monthly package' : 'One-off project' }}{{ $am ? ' · AM ' . $am->name : '' }}
            @if($project->status !== 'active') · <b>{{ ucfirst($project->status) }}</b>@endif</p></div>
        <div class="mz-right">
          <button class="mz-hb solid" type="button" id="pwAdd"><i class="mdi mdi-plus"></i> Add deliverable</button>
          <a href="{{ route('pm.projects.edit', $project->id) }}" class="mz-hb"><i class="mdi mdi-pencil-outline"></i> Edit</a>
          @include('partials.back-link', ['url' => route('pm.projects')])
        </div>
      </div>
      @include('pm._nav')
      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      @if($project->kind === 'retainer')
        <div class="pw-months">
          @foreach($cycles->sortBy('period')->take(-8) as $c)
            <a href="{{ route('pm.projects.show', ['id' => $project->id, 'month' => \Carbon\Carbon::parse($c->period)->format('Y-m')]) }}" class="{{ $period === $c->period ? 'on' : '' }}">{{ \Carbon\Carbon::parse($c->period)->format('M Y') }}</a>
          @endforeach
          <a href="#" id="pwPlanNext" style="border-style:dashed"><i class="mdi mdi-plus"></i> Plan {{ \Carbon\Carbon::createFromFormat('Y-m', $nextMonth)->format('M Y') }}</a>
        </div>
      @endif

      <div class="pw-side">
        <div>
          @if($cycle)
            <div class="mz-card" style="overflow:hidden;margin-bottom:12px">
              <form method="POST" action="{{ route('pm.cycle.generate', $project->id) }}" class="pw-plan">
                @csrf
                <input type="hidden" name="month" value="{{ $periodC->format('Y-m') }}">
                <b style="font-size:.86rem">{{ $periodC->format('F Y') }} plan</b>
                @foreach($types as $t)
                  <label><span class="pm-chip" style="--c:{{ $t->color }}">{{ $t->name }}</span><input class="fc" type="number" min="0" max="500" name="items[{{ $t->id }}]" value="{{ $cycleItems[$t->id] ?? 0 }}" title="Package: {{ $package[$t->id] ?? 0 }}"></label>
                @endforeach
                <button class="pm-btn sm" type="submit" title="Adds deliverables up to these numbers; never deletes">Update month</button>
                <span style="flex:1"></span>
                @php $cs = $cycle->calendar_status; @endphp
                @if($cs)<span class="pm-tag {{ ['approved' => 'ok', 'changes' => 'bad', 'sent' => 'warn'][$cs] ?? '' }}">Calendar {{ $cs === 'changes' ? 'needs changes' : $cs }}</span>@endif
                @if($project->approval_channel !== 'whatsapp')<button class="pm-btn sm pri" type="button" data-send-cal="link">Send calendar link</button>@endif
                @if($project->approval_channel !== 'link')<button class="pm-btn sm pri" type="button" data-send-cal="whatsapp">Calendar by WhatsApp</button>@endif
              </form>
              @if($cycle->client_note)<div class="mz-alert {{ $cycle->calendar_status === 'changes' ? 'err' : 'ok' }}" style="margin:0 16px 12px"><b>Client:</b> {{ $cycle->client_note }}</div>@endif
              <div id="pwCalSent" style="padding:0 16px"></div>
            </div>
          @elseif($project->kind === 'retainer')
            <div class="mz-card" style="margin-bottom:12px"><div class="pm-empty">No month planned yet. Use “Plan {{ \Carbon\Carbon::createFromFormat('Y-m', $nextMonth)->format('M Y') }}” above — the package creates the deliverables.</div></div>
          @endif

          <div class="pw-tb">
            <div class="pw-seg" id="pwView"><button data-v="board">Board</button><button data-v="list">List</button><button data-v="calendar">Calendar</button></div>
            <div class="pw-seg" id="pwType"><button data-v="">All</button>@foreach($types as $t)<button data-v="{{ $t->id }}">{{ $t->name }}</button>@endforeach</div>
            <span class="mz-sub" id="pwCount"></span>
          </div>
          <div id="pwBody"></div>
        </div>

        <div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
            <div class="mz-card-h"><h3>Project</h3></div>
            <div class="pw-info">
              <div><span>Approvals</span><b>{{ ['both' => 'Link + WhatsApp', 'link' => 'Link', 'whatsapp' => 'WhatsApp'][$project->approval_channel] }}</b></div>
              <div><span>Client contact</span><b>{{ $project->client_contact ?: '—' }}</b></div>
              <div><span>WhatsApp</span><b>{{ $project->client_phone ?: '—' }}</b></div>
              <div><span>Files</span><b style="word-break:break-all;text-align:right">{{ $project->files_root ?: '—' }}</b></div>
              <div><span>Period</span><b>{{ $project->start_date ? sys_date($project->start_date) : '—' }} → {{ $project->end_date ? sys_date($project->end_date) : 'open' }}</b></div>
            </div>
          </div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
            <div class="mz-card-h"><h3>Invoices</h3><a class="mz-btn" href="{{ route('pm.billing') }}">Billing</a></div>
            @forelse($invoices as $inv)
              <a class="pw-info" style="border-top:1px solid var(--line);text-decoration:none;color:inherit" href="{{ route('invoices.view', $inv->goods_out_id) }}">
                <div><b>{{ $inv->invoice_no }}</b><span class="pm-tag {{ ['approved' => 'ok', 'draft' => 'warn', 'rejected' => 'bad', 'cancelled' => 'bad'][$inv->approval_status] ?? '' }}">{{ $inv->approval_status }}</span></div>
                <div><span>{{ ucfirst(str_replace('_', ' ', $inv->kind)) }}{{ $inv->period ? ' · ' . \Carbon\Carbon::parse($inv->period)->format('M Y') : '' }}</span><b>{{ number_format((float) $inv->grand_total, 2) }}</b></div>
              </a>
            @empty
              <div class="pm-empty">Not invoiced yet.</div>
            @endforelse
          </div>
          @php $cdec = 2; $cm = fn ($v) => number_format((float) $v, $cdec); @endphp
          <div class="mz-card" style="overflow:hidden;margin-bottom:16px" id="pcCard">
            <div class="mz-card-h"><h3>Costs &amp; hires</h3><button type="button" class="mz-btn" data-pc-new><i class="mdi mdi-plus"></i> Add cost</button></div>
            @if($costs->count())
              <div class="pc-sum">
                <div><span>Costs (excl. VAT)</span><b>{{ $cm($costSum['cost']) }}</b></div>
                <div><span>To pay</span><b class="{{ $costSum['balance'] > 0 ? 'neg' : '' }}">{{ $cm($costSum['balance']) }}</b></div>
                @if($costSum['invoiced'] > 0)
                  <div><span>Invoiced (excl. VAT)</span><b>{{ $cm($costSum['invoiced']) }}</b></div>
                  <div><span>Margin</span><b class="{{ $costSum['margin'] < 0 ? 'neg' : 'pos' }}">{{ $cm($costSum['margin']) }}</b></div>
                @endif
              </div>
            @endif
            @forelse($costs as $c)
              @php $pct = $c->status == 2 && $c->total > 0 ? min(100, round($c->paid / $c->total * 100)) : 0; @endphp
              <div class="pc-row {{ $c->status == 0 ? 'cx' : '' }}">
                <div class="pc-top">
                  <div><b>{{ $c->supplier }}</b> <span class="pm-tag">{{ $c->type_label }}</span>
                    <div class="pc-sub">{{ $c->description }}{{ $c->shoot ? ' · ' . $c->shoot : '' }}</div>
                    <div class="pc-sub">{{ sys_date($c->cost_date) }}{{ $c->invoice_no ? ' · ' . $c->invoice_no : '' }}{{ $c->ref_no ? ' · ref ' . $c->ref_no : '' }}</div>
                  </div>
                  <div style="text-align:right">
                    <div class="pc-amt">{{ $cm($c->total) }}</div>
                    @if($c->status == 1)<span class="pm-tag warn">Draft</span>
                    @elseif($c->status == 0)<span class="pm-tag bad">Cancelled</span>
                    @elseif($c->balance <= 0.001)<span class="pm-tag ok">Paid</span>
                    @else<span class="pm-tag">{{ $c->paid > 0 ? 'Part paid' : 'Unpaid' }}</span>@endif
                  </div>
                </div>
                @if($c->status == 2)<div class="pc-bar" title="Paid {{ $cm($c->paid) }} of {{ $cm($c->total) }}"><i style="width:{{ $pct }}%"></i></div>@endif
                @if($c->status != 0)
                  <div class="pc-act">
                    @if($c->status == 1)
                      <button type="button" class="pm-btn sm pri" data-pc-act="post" data-id="{{ $c->id }}">Post</button>
                      <button type="button" class="pm-btn sm" data-pc-edit='{!! json_encode(['id' => $c->id, 'cost_type' => $c->cost_type, 'supplier_id' => $c->supplier_id, 'expense_item_id' => $c->expense_item_id, 'shoot_id' => $c->shoot_id, 'description' => $c->description, 'ref_no' => $c->ref_no, 'cost_date' => $c->cost_date, 'amount' => (float) $c->amount, 'vat_rate' => (float) $c->vat_rate], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}'>Edit</button>
                      <button type="button" class="pm-btn sm" data-pc-act="delete" data-id="{{ $c->id }}">Delete</button>
                    @else
                      @if($c->balance > 0.001)<a class="pm-btn sm pri" href="{{ url('accounts-payment/create') . '?' . http_build_query(['account_type' => 'Supplier', 'gl_id' => $c->supplier_id, 'outstanding_id' => $c->outstanding_id]) }}" title="Pay {{ $c->supplier }} — {{ $c->invoice_no }} is pre-selected">Pay {{ $cm($c->balance) }}</a>@endif
                      @if($c->paid <= 0)<button type="button" class="pm-btn sm" data-pc-act="cancel" data-id="{{ $c->id }}" data-no="{{ $c->invoice_no }}">Cancel</button>@endif
                    @endif
                  </div>
                @endif
              </div>
            @empty
              <div class="pm-empty">No costs yet. Add hired models, crew or rentals here — they count against this project's margin.</div>
            @endforelse
          </div>
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>Shoots</h3><a class="mz-btn" href="{{ route('pm.shoots') }}">Plan a shoot</a></div>
            @forelse($shoots as $s)
              <div class="pw-info" style="border-top:1px solid var(--line)"><div><b>{{ $s->title }}</b><span class="pm-tag {{ $s->status === 'done' ? 'ok' : '' }}">{{ $s->status }}</span></div>
                <div><span>{{ sys_date($s->shoot_date) }}{{ $s->start_time ? ' ' . substr($s->start_time, 0, 5) : '' }}</span><span>{{ $s->location }}</span></div></div>
            @empty
              <div class="pm-empty">No shoots yet.</div>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- add deliverable --}}
<div class="pm-md" id="pwMdAdd">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c">
    <div class="pm-md-h">Add deliverable <button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <div><span class="pm-lbl">Type</span><select class="fc" id="addType">@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>
      <div><span class="pm-lbl">Title</span><input class="fc" id="addTitle" maxlength="200" placeholder="e.g. Ramadan offer reel"></div>
      <div class="pm-grid2"><div><span class="pm-lbl">Due date</span><input class="fc" type="date" id="addDue" value="{{ $periodC ? $periodC->copy()->endOfMonth()->toDateString() : '' }}"></div>
        <div><span class="pm-lbl">Post date</span><input class="fc" type="date" id="addPost"></div></div>
      <div><span class="pm-lbl">Assigned to</span><select class="fc" id="addUser"><option value="">Unassigned</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
      @if($cycle)<div class="pf-hint" style="font-size:.76rem;color:var(--muted)">Added to {{ $periodC->format('F Y') }} as an extra item.</div>@endif
    </div>
    <div class="pm-md-f"><button class="pm-btn" data-close>Cancel</button><button class="pm-btn pri" id="addSave">Add</button></div>
  </div>
</div>

{{-- plan a new month --}}
<div class="pm-md" id="pwMdPlan">
  <div class="pm-md-bg" data-close></div>
  <form class="pm-md-c" method="POST" action="{{ route('pm.cycle.generate', $project->id) }}">
    @csrf
    <div class="pm-md-h">Plan a month <button type="button" class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <div><span class="pm-lbl">Month</span><input class="fc" type="month" name="month" value="{{ $nextMonth }}" required></div>
      @foreach($types as $t)
        <label style="display:flex;align-items:center;gap:8px"><span class="pm-chip" style="--c:{{ $t->color }}">{{ $t->name }}</span><input class="fc" type="number" min="0" max="500" name="items[{{ $t->id }}]" value="{{ $package[$t->id] ?? 0 }}" style="width:90px;text-align:right"><span class="mz-sub">package {{ $package[$t->id] ?? 0 }}</span></label>
      @endforeach
    </div>
    <div class="pm-md-f"><button type="button" class="pm-btn" data-close>Cancel</button><button class="pm-btn pri" type="submit">Create the month</button></div>
  </form>
</div>

<script>
(function () {
  const ROWS = {!! json_encode($rows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const STAGES = {!! json_encode($stages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const TYPES = {!! json_encode($types->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color, 'workflow_id' => $t->workflow_id])->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const PERIOD = {!! json_encode($period, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const CYCLE_ID = {!! json_encode(optional($cycle)->id, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const R = { add: {!! json_encode(route('pm.deliverables.store', $project->id), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, action: {!! json_encode(route('pm.deliverables.action', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, send: {!! json_encode($cycle ? route('pm.cycle.send', $cycle->id) : null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!} };
  const KORDER = ['work', 'shoot', 'upload', 'internal_review', 'client_approval', 'done'];
  const esc = PM.esc;
  const S = { view: (function () { try { return localStorage.getItem('pm.view') || 'board'; } catch (e) { return 'board'; } })(), type: '' };
  const body = document.getElementById('pwBody');

  const card = (r) => '<div class="pm-card" draggable="true" data-id="' + r.id + '" style="--c:' + esc(r.color) + '"><div class="pm-ct">' + esc(r.title) + '</div>' +
    '<div class="pm-cm">' + PM.badges(r) + '<span style="flex:1"></span>' + PM.av(r.assignee) + '</div></div>';
  const list = () => ROWS.filter(r => !S.type || String(r.type_id) === String(S.type));

  function board() {
    const rows = list();
    let cols;
    if (S.type) {
      const t = TYPES.find(x => String(x.id) === String(S.type));
      cols = (STAGES[t.workflow_id] || []).map(s => ({ key: s.id, name: s.name, kind: s.kind, rows: rows.filter(r => r.stage_id === s.id) }));
    } else {
      cols = KORDER.map(k => ({ key: k, name: PM.KIND[k], kind: k, rows: rows.filter(r => r.kind === k) })).filter(c => c.rows.length || c.kind !== 'shoot');
    }
    body.innerHTML = '<div class="pm-bwrap"><button type="button" class="pm-arr l" aria-label="Scroll left">‹</button><button type="button" class="pm-arr r" aria-label="Scroll right">›</button><div class="pm-board">' + cols.map(c => '<div class="pm-col' + (c.rows.length ? '' : ' empty') + '" data-col="' + c.key + '"><div class="pm-col-h"><span class="pm-chip k-' + c.kind + '">' + esc(c.name) + '</span><span class="mz-sub">' + c.rows.length + '</span></div><div class="pm-col-b">' +
      (c.rows.map(card).join('') || '<div class="pm-empty" style="padding:10px">—</div>') + '</div></div>').join('') + '</div></div>' +
      (S.type ? '' : '<div class="mz-sub" style="margin-top:4px">Pick a type above to see its exact stages and drag cards between them.</div>');
    boardArrows(body.querySelector('.pm-bwrap'));
  }
  // (2026-11-19) ‹ › when there are more columns than fit (the scrollbar is hidden on iPad / phones)
  function boardArrows(w) {
    if (!w) return;
    const b = w.querySelector('.pm-board');
    const upd = () => { w.classList.toggle('can-l', b.scrollLeft > 4); w.classList.toggle('can-r', b.scrollLeft + b.clientWidth < b.scrollWidth - 4); };
    w.querySelector('.pm-arr.l').onclick = () => { b.scrollLeft -= Math.max(240, b.clientWidth * .7); };
    w.querySelector('.pm-arr.r').onclick = () => { b.scrollLeft += Math.max(240, b.clientWidth * .7); };
    b.addEventListener('scroll', upd, { passive: true });
    if (!window.__pmArrRs) { window.__pmArrRs = 1; window.addEventListener('resize', () => document.querySelectorAll('.pm-bwrap .pm-board').forEach(x => x.dispatchEvent(new Event('scroll')))); }
    upd(); setTimeout(upd, 50);
  }
  function table() {
    const rows = list();
    body.innerHTML = '<div class="mz-card" style="overflow:hidden"><div class="mz-scroll"><table class="mz-tbl"><thead><tr><th>Deliverable</th><th>Type</th><th>Stage</th><th>Assigned</th><th>Due</th><th>Post</th><th>Platform</th><th class="n">Rev.</th></tr></thead><tbody>' +
      (rows.map(r => '<tr data-id="' + r.id + '" style="cursor:pointer"><td><b>' + esc(r.title) + '</b></td><td><span class="pm-chip" style="--c:' + esc(r.color) + '">' + esc(r.type) + '</span></td>' +
        '<td>' + PM.badges(r) + '</td><td>' + esc(r.assignee || '—') + '</td><td class="' + (r.overdue ? 'neg' : '') + '">' + (r.due ? PM.fdate(r.due) : '—') + '</td><td>' + (r.post_date ? PM.fdate(r.post_date) : '—') + '</td><td>' + esc(r.platform || '—') + '</td><td class="n">' + (r.revisions || '—') + '</td></tr>').join('')
        || '<tr><td colspan="8" class="mz-empty">No deliverables.</td></tr>') + '</tbody></table></div></div>';
  }
  function calendar() {
    const rows = list();
    const base = PERIOD ? new Date(PERIOD + 'T00:00:00') : new Date(PM.TODAY.slice(0, 8) + '01T00:00:00');
    const first = new Date(base.getFullYear(), base.getMonth(), 1), start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7));
    const z = (n) => String(n).padStart(2, '0'), key = (d) => d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    let h = '<div class="pw-cal">' + ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(d => '<div class="pw-wd">' + d + '</div>').join('');
    for (let i = 0; i < 42; i++) {
      const d = new Date(start); d.setDate(start.getDate() + i);
      const k = key(d), ev = rows.filter(r => r.post_date === k);
      if (i >= 35 && i % 7 === 0 && d.getMonth() !== base.getMonth()) break;
      h += '<div class="pw-day' + (d.getMonth() !== base.getMonth() ? ' out' : '') + (k === PM.TODAY ? ' today' : '') + '" data-day="' + k + '"><span class="pw-dn">' + d.getDate() + '</span>' +
        ev.map(r => '<div class="pw-ev" data-id="' + r.id + '" style="--c:' + esc(r.color) + '" title="' + esc(r.title + ' · ' + r.stage) + '">' + esc(r.title) + '</div>').join('') + '</div>';
    }
    const none = rows.filter(r => !r.post_date);
    body.innerHTML = h + '</div>' + (none.length ? '<div class="mz-card" style="margin-top:12px;overflow:hidden"><div class="mz-card-h"><h3>No post date yet (' + none.length + ')</h3></div><div style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px">' +
      none.map(r => '<span class="pw-ev" data-id="' + r.id + '" style="--c:' + esc(r.color) + ';max-width:240px">' + esc(r.title) + '</span>').join('') + '</div></div>' : '');
  }
  function render() {
    document.querySelectorAll('#pwView button').forEach(b => b.classList.toggle('on', b.dataset.v === S.view));
    document.querySelectorAll('#pwType button').forEach(b => b.classList.toggle('on', b.dataset.v === String(S.type)));
    const rows = list(), done = rows.filter(r => r.status === 'done').length;
    document.getElementById('pwCount').textContent = rows.length + ' items · ' + done + ' done';
    S.view === 'list' ? table() : S.view === 'calendar' ? calendar() : board();
  }
  const upsert = (row) => { const i = ROWS.findIndex(r => r.id === row.id); if (row.status === 'cancelled') { if (i >= 0) ROWS.splice(i, 1); } else if (i >= 0) ROWS[i] = row; else ROWS.push(row); render(); };

  document.getElementById('pwView').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; S.view = b.dataset.v; try { localStorage.setItem('pm.view', S.view); } catch (er) {} render(); });
  document.getElementById('pwType').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; S.type = b.dataset.v; render(); });
  body.addEventListener('click', e => { const c = e.target.closest('[data-id]'); if (c && !c.dataset.dragged) PM.open(c.dataset.id, upsert); });

  // drag between stages (type view only)
  body.addEventListener('dragstart', e => { const c = e.target.closest('.pm-card'); if (!c) return; if (!S.type) { e.preventDefault(); PM.toast('Pick a type first to move cards between its stages.'); return; } c.classList.add('drag'); c.dataset.dragged = 1; e.dataTransfer.setData('text/plain', c.dataset.id); });
  body.addEventListener('dragend', e => { const c = e.target.closest('.pm-card'); if (c) { c.classList.remove('drag'); setTimeout(() => delete c.dataset.dragged, 50); } body.querySelectorAll('.pm-col.over').forEach(x => x.classList.remove('over')); });
  body.addEventListener('dragover', e => { const col = e.target.closest('.pm-col'); if (!col || !S.type) return; e.preventDefault(); body.querySelectorAll('.pm-col.over').forEach(x => x !== col && x.classList.remove('over')); col.classList.add('over'); });
  body.addEventListener('drop', async e => {
    const col = e.target.closest('.pm-col'); if (!col || !S.type) return; e.preventDefault(); col.classList.remove('over');
    const id = e.dataTransfer.getData('text/plain'), r = ROWS.find(x => String(x.id) === id); if (!r || String(r.stage_id) === col.dataset.col) return;
    try { const d = await PM.post(R.action.replace('__ID__', id), { action: 'move', stage_id: +col.dataset.col }); upsert(d.row); PM.toast(r.title + ' → ' + d.row.stage, 'ok'); }
    catch (er) { PM.toast(er.message, 'bad'); }
  });

  // modals
  const md = (id, show) => document.getElementById(id).classList.toggle('show', show);
  document.querySelectorAll('.pm-md').forEach(m => m.addEventListener('click', e => { if (e.target.closest('[data-close]')) md(m.id, false); }));
  document.getElementById('pwAdd').addEventListener('click', () => { md('pwMdAdd', true); setTimeout(() => document.getElementById('addTitle').focus(), 50); });
  const pn = document.getElementById('pwPlanNext'); if (pn) pn.addEventListener('click', e => { e.preventDefault(); md('pwMdPlan', true); });
  document.getElementById('addSave').addEventListener('click', async function () {
    const title = document.getElementById('addTitle').value.trim(); if (!title) return PM.toast('Give it a title.', 'bad');
    this.disabled = true;
    try {
      const d = await PM.post(R.add, { type_id: +document.getElementById('addType').value, title, cycle_id: CYCLE_ID,
        due_date: document.getElementById('addDue').value || null, post_date: document.getElementById('addPost').value || null, assignee_id: document.getElementById('addUser').value || null });
      upsert(d.row); md('pwMdAdd', false); document.getElementById('addTitle').value = ''; PM.toast('Deliverable added', 'ok');
    } catch (er) { PM.toast(er.message, 'bad'); }
    this.disabled = false;
  });
  // send the month's content calendar
  document.querySelectorAll('[data-send-cal]').forEach(b => b.addEventListener('click', async () => {
    b.disabled = true;
    try {
      const d = await PM.post(R.send, { channel: b.dataset.sendCal });
      document.getElementById('pwCalSent').innerHTML = '<div style="margin-bottom:12px"><span class="pm-lbl">Calendar approval link</span><div class="pm-copy"><input class="fc" readonly value="' + esc(d.url) + '"><button class="pm-btn sm" type="button" onclick="navigator.clipboard.writeText(\'' + esc(d.url) + '\');PM.toast(\'Copied\',\'ok\')">Copy</button>' +
        (b.dataset.sendCal === 'whatsapp' ? (d.sent ? ' <span class="pm-tag ok">sent on WhatsApp</span>' : (d.wa_link ? ' <a class="pm-btn sm ok" target="_blank" rel="noopener" href="' + esc(d.wa_link) + '">Open WhatsApp</a>' : ' <span class="pm-tag bad">no client phone</span>')) : '') + '</div></div>';
      PM.toast('Calendar approval created', 'ok');
    } catch (er) { PM.toast(er.message, 'bad'); }
    b.disabled = false;
  }));

  const q = new URLSearchParams(location.search);
  render();
  if (q.get('open')) PM.open(q.get('open'), upsert);
})();
</script>

{{-- project cost (2026-11-11) --}}
<div class="pm-md" id="pcMd">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c" style="width:min(640px,100%)">
    <div class="pm-md-h"><span id="pcTitle">Add cost</span> <button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <input type="hidden" id="pcId">
      <div class="pc-grid">
        <div><span class="pm-lbl">Type</span><select class="fc" id="pcType">@foreach($costTypes as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div><span class="pm-lbl">Date</span><input class="fc" type="date" id="pcDate"></div>
        <div class="full"><span class="pm-lbl">Paid to (supplier) <a href="{{ url('supplier/create') }}" target="_blank" style="font-weight:600;text-transform:none;letter-spacing:0">+ new supplier</a></span>
          <select class="fc" id="pcSup"><option value="">— pick the model / agency —</option>@foreach($costSuppliers as $sp)<option value="{{ $sp->id }}">{{ $sp->name }}</option>@endforeach</select></div>
        <div class="full"><span class="pm-lbl">Description</span><input class="fc" id="pcDesc" maxlength="255" placeholder="e.g. Model for Ramadan campaign shoot, 1 day"></div>
        <div><span class="pm-lbl">Expense item (GL)</span><select class="fc" id="pcItem"><option value="">— pick —</option>@foreach($costItems as $it)<option value="{{ $it->id }}">{{ $it->name }}</option>@endforeach</select></div>
        <div><span class="pm-lbl">Shoot (optional)</span><select class="fc" id="pcShoot"><option value="">—</option>@foreach($shoots as $s)<option value="{{ $s->id }}">{{ $s->title }} · {{ sys_date($s->shoot_date) }}</option>@endforeach</select></div>
        <div><span class="pm-lbl">Amount (excl. VAT)</span><input class="fc" type="number" step="any" min="0" id="pcAmt" style="text-align:right"></div>
        <div><span class="pm-lbl">VAT %</span><input class="fc" type="number" step="any" min="0" max="100" id="pcVat" style="text-align:right"></div>
        <div class="full"><span class="pm-lbl">Their invoice / ref no (optional)</span><input class="fc" id="pcRef" maxlength="60"></div>
      </div>
      <div class="pc-tot"><span>VAT <b id="pcVatAmt">0</b></span><span>Total <b id="pcTot">0</b></span></div>
      <div class="mz-sub">Saved as a <b>draft</b>. <b>Post</b> books it as a cost of this project and as a bill of the supplier; pay it from Accounts › Payment.</div>
    </div>
    <div class="pm-md-f"><button class="pm-btn" data-close>Cancel</button><button class="pm-btn pri" id="pcSave">Save draft</button></div>
  </div>
</div>
<script>
(function () {
  const R = { save: {!! json_encode(route('pm.costs.save', $project->id), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, act: {!! json_encode(route('pm.costs.action', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!} };
  const VAT = {{ (float) $costVat }}, $ = (id) => document.getElementById(id), md = $('pcMd');
  const f2 = (v) => (Number(v) || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  function calc() { const a = parseFloat($('pcAmt').value) || 0, r = parseFloat($('pcVat').value) || 0, v = Math.round(a * r) / 100; $('pcVatAmt').textContent = f2(v); $('pcTot').textContent = f2(a + v); }
  function open(d) {
    d = d || {};
    $('pcTitle').textContent = d.id ? 'Edit cost' : 'Add cost';
    $('pcId').value = d.id || ''; $('pcType').value = d.cost_type || 'model'; $('pcDate').value = d.cost_date || PM.TODAY;
    $('pcSup').value = d.supplier_id || ''; $('pcDesc').value = d.description || ''; $('pcItem').value = d.expense_item_id || '';
    $('pcShoot').value = d.shoot_id || ''; $('pcAmt').value = d.amount || ''; $('pcVat').value = d.vat_rate != null ? d.vat_rate : VAT; $('pcRef').value = d.ref_no || '';
    calc(); md.classList.add('show');
  }
  ['pcAmt', 'pcVat'].forEach(id => $(id).addEventListener('input', calc));
  md.addEventListener('click', e => { if (e.target.closest('[data-close]')) md.classList.remove('show'); });
  document.addEventListener('click', async e => {
    let b;
    if (e.target.closest('[data-pc-new]')) return open();
    if ((b = e.target.closest('[data-pc-edit]'))) return open(JSON.parse(b.dataset.pcEdit));
    if ((b = e.target.closest('[data-pc-act]'))) {
      const act = b.dataset.pcAct, body = { action: act };
      if (act === 'post' && !confirm('Post this cost? It is booked to the project and as a bill of the supplier.')) return;
      if (act === 'delete' && !confirm('Delete this draft?')) return;
      if (act === 'cancel') { const r = prompt('Cancel ' + b.dataset.no + ' — reason?'); if (!r) return; body.reason = r; }
      b.disabled = true;
      try { const d = await PM.post(R.act.replace('__ID__', b.dataset.id), body); PM.toast(act === 'post' ? 'Posted as ' + d.invoice_no : 'Done', 'ok'); setTimeout(() => location.reload(), 600); }
      catch (er) { PM.toast(er.message, 'bad'); b.disabled = false; }
    }
  });
  $('pcSave').addEventListener('click', async function () {
    if (!$('pcSup').value) return PM.toast('Pick who is paid (supplier).', 'bad');
    if (!$('pcItem').value) return PM.toast('Pick the expense item.', 'bad');
    if (!$('pcDesc').value.trim()) return PM.toast('Add a description.', 'bad');
    if (!(parseFloat($('pcAmt').value) > 0)) return PM.toast('Enter the amount.', 'bad');
    this.disabled = true;
    try {
      await PM.post(R.save, { cost_id: $('pcId').value || null, cost_type: $('pcType').value, cost_date: $('pcDate').value, supplier_id: +$('pcSup').value,
        description: $('pcDesc').value.trim(), expense_item_id: +$('pcItem').value, shoot_id: $('pcShoot').value ? +$('pcShoot').value : null,
        amount: parseFloat($('pcAmt').value), vat_rate: parseFloat($('pcVat').value) || 0, ref_no: $('pcRef').value || null });
      PM.toast('Saved as draft', 'ok'); setTimeout(() => location.reload(), 500);
    } catch (er) { PM.toast(er.message, 'bad'); this.disabled = false; }
  });
})();
</script>
@endsection
