@extends('layouts.layout')
@section('content')
{{-- (2026-11-26) Documents as a dashboard: what is expired / expiring, by type, with renewed documents as history --}}
@include('partials.mz-style')
@php
  $today = \Carbon\Carbon::today();
  $rows = $documents->map(function ($d) use ($today, $window) {
      $exp = null; try { $exp = $d->expired_date ? \Carbon\Carbon::parse($d->expired_date) : null; } catch (\Throwable $e) {}
      $d->_exp = $exp;
      $d->_days = $exp ? (int) round($today->diffInDays($exp, false)) : null;
      $d->_state = $d->status === 'Renewed' ? 'renewed' : (!$exp ? 'noexp' : ($d->_days < 0 ? 'expired' : ($d->_days <= ((int) ($d->remind_days ?? 0) ?: $window) ? 'soon' : 'valid')));
      return $d;
  });
  $live = $rows->where('status', '!=', 'Renewed');
  $k = ['all' => $live->count(), 'expired' => $live->where('_state', 'expired')->count(), 'soon' => $live->where('_state', 'soon')->count(),
        'valid' => $live->where('_state', 'valid')->count(), 'noexp' => $live->where('_state', 'noexp')->count(), 'renewed' => $rows->where('_state', 'renewed')->count()];
  $byType = $live->groupBy(fn ($d) => $d->dms_type_id);
  $next = $live->whereIn('_state', ['expired', 'soon'])->sortBy('_days')->take(6);
  $f = in_array(request('f'), ['expired', 'soon', 'valid', 'noexp', 'renewed'], true) ? request('f') : '';
  $fmt = fn ($c) => $c ? $c->format('d-M-Y') : '—';
  // (2026-12-05) the next 12 months: how many current documents expire in each
  $cal = []; for ($i = 0; $i < 12; $i++) { $mm = $today->copy()->startOfMonth()->addMonths($i); $cal[$mm->format('Y-m')] = ['m' => $mm, 'n' => 0]; }
  foreach ($live as $d) if ($d->_exp && isset($cal[$d->_exp->format('Y-m')])) $cal[$d->_exp->format('Y-m')]['n']++;
  $calMax = max(1, collect($cal)->max('n'));
  $suggest = function ($d) { // next expiry: the same term as the current one, else one year
      try { $is = $d->issue_date ? \Carbon\Carbon::parse($d->issue_date) : null; } catch (\Throwable $e) { $is = null; }
      $base = $d->_exp && $d->_exp->gt(\Carbon\Carbon::today()) ? $d->_exp->copy() : \Carbon\Carbon::today();
      $months = ($is && $d->_exp && $d->_exp->gt($is)) ? max(1, (int) round($is->diffInDays($d->_exp) / 30.44)) : 12;
      return $base->copy()->addMonths($months)->format('Y-m-d');
  };
@endphp
<style>
  .dx-kpis { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:10px; margin-bottom:12px; }
  @media (max-width:1000px) { .dx-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); } }
  @media (max-width:560px) { .dx-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .dx-kpi { background:#fff; border:1px solid var(--line, #e6e8f0); border-radius:12px; padding:10px 14px; cursor:pointer; text-align:left; }
  .dx-kpi.on { border-color:var(--accent, #4f46e5); box-shadow:0 0 0 2px #e0e7ff; }
  .dx-kpi span { display:block; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted, #6b7280); }
  .dx-kpi b { font-size:1.35rem; font-variant-numeric:tabular-nums; }
  .dx-kpi.bad b { color:#b91c1c; } .dx-kpi.warn b { color:#b45309; } .dx-kpi.ok b { color:#047857; }
  .dx-grid { display:grid; grid-template-columns:2fr 1fr; gap:12px; margin-bottom:12px; }
  @media (max-width:1000px) { .dx-grid { grid-template-columns:1fr; } }
  .dx-h { padding:10px 14px; border-bottom:1px solid var(--line, #e6e8f0); font-weight:800; display:flex; justify-content:space-between; align-items:center; gap:8px; }
  .dx-next { list-style:none; margin:0; padding:4px 0; }
  .dx-next li { display:flex; justify-content:space-between; gap:10px; padding:8px 14px; border-bottom:1px solid #f2f3f7; font-size:.84rem; }
  .dx-next li:last-child { border-bottom:0; }
  .dx-types { display:flex; flex-wrap:wrap; gap:8px; padding:12px 14px; }
  .dx-type { border:1px solid var(--line, #e6e8f0); border-radius:10px; padding:7px 12px; background:#fff; cursor:pointer; font-size:.8rem; font-weight:700; color:#374151; }
  .dx-type.on { border-color:var(--accent, #4f46e5); background:#eef2ff; color:#3730a3; }
  .dx-type small { color:var(--muted, #6b7280); font-weight:600; margin-left:4px; }
  .dx-type .r { color:#b91c1c; } .dx-type .a { color:#b45309; }
  .dx-pill { display:inline-block; border-radius:999px; padding:2px 9px; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.03em; white-space:nowrap; }
  .dx-pill.expired { background:#fdecec; color:#b91c1c; } .dx-pill.soon { background:#fff4e0; color:#b45309; } .dx-pill.valid { background:#e7f8ef; color:#047857; }
  .dx-pill.noexp { background:#eef0f6; color:#475569; } .dx-pill.renewed { background:#f3f4f6; color:#6b7280; }
  .dx-bar { height:6px; border-radius:6px; background:#eef0f6; overflow:hidden; width:110px; margin-top:4px; }
  .dx-bar i { display:block; height:100%; }
  #dxT { width:100%; border-collapse:collapse; font-size:.84rem; }
  #dxT th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted, #6b7280); padding:9px 12px; border-bottom:1px solid var(--line, #e6e8f0); white-space:nowrap; text-align:left; }
  #dxT td { padding:9px 12px; border-bottom:1px solid #f2f3f7; vertical-align:middle; }
  #dxT tr:hover td { background:#fafbff; }
  #dxT tr.renewed td { color:#9ca3af; }
  .dx-act { display:flex; gap:4px; flex-wrap:wrap; }
  .dx-act a, .dx-act button { border:1px solid #e3e7ef; background:#fff; border-radius:8px; height:28px; padding:0 9px; font-size:.74rem; font-weight:600; color:#374151; display:inline-flex; align-items:center; gap:4px; text-decoration:none; cursor:pointer; }
  .dx-act .pri { background:var(--accent, #4f46e5); border-color:var(--accent, #4f46e5); color:#fff; } .dx-act .del { color:#b91c1c; }
  .dx-tools { display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:10px 14px; border-bottom:1px solid var(--line, #e6e8f0); }
  .dx-tools input[type=search] { height:36px; border:1px solid var(--line, #e6e8f0); border-radius:8px; padding:0 12px; min-width:240px; }
  .dx-add { display:none; gap:8px; align-items:center; flex-wrap:wrap; padding:10px 14px; border-top:1px solid var(--line, #e6e8f0); background:#fafbff; }
  .dx-add.on { display:flex; }
  .dx-cal { display:flex; align-items:flex-end; gap:6px; padding:12px 14px 10px; overflow-x:auto; }
  .dx-cal div { flex:1; min-width:44px; text-align:center; } .dx-cal i { display:block; margin:0 auto 4px; width:18px; border-radius:5px 5px 0 0; background:linear-gradient(#f59e0b, #fbbf24); }
  .dx-cal i.z { background:#eef0f6; } .dx-cal b { display:block; font-size:.78rem; } .dx-cal span { font-size:.64rem; color:var(--muted, #6b7280); }
  .dx-cal div { cursor:pointer; border-radius:8px; padding:2px 0; } .dx-cal div:hover, .dx-cal div.on { background:#eef2ff; } .dx-cal div.on i { background:var(--mz-accent, #4f46e5); }
  dialog.dx-dlg { border:0; border-radius:16px; padding:0; width:min(520px, 94vw); box-shadow:0 30px 80px -20px rgba(30,27,58,.45); font-family:inherit; --accent:var(--mz-accent, #4f46e5); }
  dialog.dx-dlg * { box-sizing:border-box; } dialog.dx-dlg::backdrop { background:rgba(17,24,39,.45); }
  .dx-dlg .h { background:linear-gradient(135deg, #3730a3, #4f46e5); color:#fff; padding:14px 18px; font-weight:700; }
  .dx-dlg .b { position:static; border-radius:0;  padding:14px 18px; display:grid; grid-template-columns:1fr 1fr; gap:10px; font-size:.84rem; }
  .dx-dlg label { display:flex; flex-direction:column; gap:4px; font-size:.7rem; font-weight:700; letter-spacing:.03em; text-transform:uppercase; color:#64748b; }
  .dx-dlg input, .dx-dlg select, .dx-dlg textarea { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font:inherit; font-size:.84rem; text-transform:none; letter-spacing:0; color:#1f2937; }
  .dx-dlg textarea { height:auto; padding:7px 9px; } .dx-dlg .w { grid-column:1 / -1; } .dx-dlg .was { grid-column:1 / -1; background:#f6f7fb; border-radius:10px; padding:8px 10px; font-size:.8rem; color:#475569; }
  .dx-dlg .f { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; } .dx-dlg .mz-btn { height:34px; }
  .dx-add input { height:34px; border:1px solid var(--line, #e6e8f0); border-radius:8px; padding:0 10px; min-width:240px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Documents</h1><p>Company documents · what has expired and what expires in the next {{ $window }} days{{ $hasCare && $costYear > 0 ? ' · renewals this year ' . number_format($costYear, $dec) : '' }}</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('type.index') }}"><i class="mdi mdi-shape-outline"></i> Document types</a>
          <a class="mz-hb solid" href="{{ route('documents.create') }}"><i class="mdi mdi-plus"></i> New document</a>
        </div>
      </div>
      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('info'))<div class="mz-alert">{{ session('info') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="mz-alert err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

      <div class="dx-kpis" id="dxK">
        <button type="button" class="dx-kpi" data-f=""><span>All current</span><b>{{ $k['all'] }}</b></button>
        <button type="button" class="dx-kpi bad" data-f="expired"><span>Expired</span><b>{{ $k['expired'] }}</b></button>
        <button type="button" class="dx-kpi warn" data-f="soon"><span>Expiring ≤ {{ $window }} days</span><b>{{ $k['soon'] }}</b></button>
        <button type="button" class="dx-kpi ok" data-f="valid"><span>Valid</span><b>{{ $k['valid'] }}</b></button>
        <button type="button" class="dx-kpi" data-f="noexp"><span>No expiry date</span><b>{{ $k['noexp'] }}</b></button>
        <button type="button" class="dx-kpi" data-f="renewed"><span>Renewed (history)</span><b>{{ $k['renewed'] }}</b></button>
      </div>

      <div class="dx-grid">
        <div class="mz-card" style="overflow:hidden">
          <div class="dx-h">Document types <button type="button" class="mz-btn" id="dxAddBtn"><i class="mdi mdi-plus"></i> Add type</button></div>
          <div class="dx-types" id="dxTypes">
            <button type="button" class="dx-type on" data-t="">All types<small>{{ $k['all'] }}</small></button>
            @foreach($types as $t)
              @php $ds = $byType[$t->id] ?? collect(); $ex = $ds->where('_state', 'expired')->count(); $so = $ds->where('_state', 'soon')->count(); @endphp
              <button type="button" class="dx-type" data-t="{{ $t->id }}">{{ $t->name }}<small>{{ $ds->count() }}</small>@if($ex)<small class="r">· {{ $ex }} expired</small>@endif @if($so)<small class="a">· {{ $so }} soon</small>@endif</button>
            @endforeach
            @if($types->isEmpty())<span class="text-muted" style="font-size:.84rem">No document types yet: add one (e.g. Trade licence, Tenancy contract, Insurance).</span>@endif
          </div>
          <form class="dx-add {{ $errors->has('name') ? 'on' : '' }}" id="dxAdd" method="POST" action="{{ route('type.store') }}">
            @csrf
            <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
            <input type="hidden" name="type" value="Company">
            <input type="hidden" name="return" value="documents">
            <input type="text" name="name" maxlength="255" required placeholder="New type, e.g. Trade licence" value="{{ old('name') }}">
            <button type="submit" class="mz-btn primary" style="height:34px">Add</button>
            <button type="button" class="mz-btn" style="height:34px" onclick="document.getElementById('dxAdd').classList.remove('on')">Cancel</button>
          </form>
        </div>
        <div class="mz-card" style="overflow:hidden">
          <div class="dx-h">Renew next</div>
          <ul class="dx-next">
            @forelse($next as $d)
              <li><span><b>{{ $d->type->name ?? '—' }}</b> <span class="text-muted">{{ $d->reference_no }}</span></span>
                <span class="dx-pill {{ $d->_state }}">{{ $d->_days < 0 ? 'expired ' . abs($d->_days) . ' d ago' : ($d->_days === 0 ? 'expires today' : $d->_days . ' days left') }}</span></li>
            @empty
              <li class="text-muted">Nothing expired or expiring in the next {{ $window }} days.</li>
            @endforelse
          </ul>
        </div>
      </div>

      <div class="mz-card" style="overflow:hidden;margin-bottom:12px">
        <div class="dx-h">Expiring in the next 12 months <span class="text-muted" style="font-size:.74rem;font-weight:500">current documents by month</span></div>
        <div class="dx-cal">@foreach($cal as $c)<div data-m="{{ $c['m']->format('Y-m') }}" title="{{ $c['n'] }} expiring in {{ $c['m']->format('F Y') }} (click to list)"><i class="{{ $c['n'] ? '' : 'z' }}" style="height: {{ 6 + $c['n'] / $calMax * 54 }}px"></i><b>{{ $c['n'] ?: '·' }}</b><span>{{ $c['m']->format('M') }}</span></div>@endforeach</div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="dx-tools">
          <input type="search" id="dxQ" placeholder="Search type, reference…">
          <span class="text-muted" id="dxN" style="font-size:.82rem"></span>
          <button type="button" class="mz-btn" id="dxCsv" style="margin-left:auto"><i class="mdi mdi-download"></i> Export</button>
        </div>
        <div class="table-responsive">
          <table id="dxT">
            <thead><tr><th>Type</th><th>Reference no</th><th>Issued</th><th>Expires</th><th>Status</th><th>Responsible</th><th>Files</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($rows as $d)
              @php
                $pct = $d->_days === null ? 0 : max(0, min(100, $d->_days / 365 * 100));
                $col = ['expired' => '#dc2626', 'soon' => '#f59e0b', 'valid' => '#10b981'][$d->_state] ?? '#cbd5e1';
              @endphp
              <tr data-s="{{ $d->_state }}" data-t="{{ $d->dms_type_id }}" data-m="{{ $d->_exp ? $d->_exp->format('Y-m') : '' }}" class="{{ $d->_state === 'renewed' ? 'renewed' : '' }}">
                <td><b>{{ $d->type->name ?? '—' }}</b></td>
                <td>{{ $d->reference_no }}</td>
                <td>{{ $fmt($d->issue_date ? \Carbon\Carbon::parse($d->issue_date) : null) }}</td>
                <td>{{ $fmt($d->_exp) }}
                  @if($d->_state !== 'renewed' && $d->_exp)<div class="dx-bar" title="{{ $d->_days }} days"><i style="width:{{ $d->_days < 0 ? 100 : $pct }}%;background:{{ $col }}"></i></div>@endif</td>
                <td>
                  @switch($d->_state)
                    @case('expired')<span class="dx-pill expired">Expired {{ abs($d->_days) }} d ago</span>@break
                    @case('soon')<span class="dx-pill soon">{{ $d->_days === 0 ? 'Expires today' : $d->_days . ' days left' }}</span>@break
                    @case('valid')<span class="dx-pill valid">Valid · {{ $d->_days }} d</span>@break
                    @case('noexp')<span class="dx-pill noexp">No expiry</span>@break
                    @default<span class="dx-pill renewed">Renewed</span>
                  @endswitch
                </td>
                <td>{{ $hasCare ? ($d->owner->name ?? '—') : '—' }}</td>
                <td>{{ $d->details_count ?: '—' }}</td>
                <td>
                  <div class="dx-act">
                    <a href="{{ route('documents.view', $d->id) }}"><i class="mdi mdi-eye-outline"></i> View</a>
                    @if($d->status !== 'Renewed')
                      <a href="{{ route('documents.attachForm', $d->id) }}"><i class="mdi mdi-paperclip"></i> Attach</a>
                      <a href="{{ route('documents.edit', $d->id) }}"><i class="mdi mdi-pencil"></i> Edit</a>
                      @if($hasCare && in_array($d->_state, ['expired', 'soon', 'valid', 'noexp'], true))
                        <button type="button" class="{{ in_array($d->_state, ['expired', 'soon'], true) ? 'pri' : '' }} dx-renew" data-url="{{ route('documents.renew', $d->id) }}"
                          data-type="{{ $d->type->name ?? '' }}" data-ref="{{ $d->reference_no }}" data-exp="{{ $fmt($d->_exp) }}" data-next="{{ $suggest($d) }}"
                          data-owner="{{ $d->owner_user_id }}" data-remind="{{ $d->remind_days }}"><i class="mdi mdi-autorenew"></i> Renew</button>
                      @endif
                    @endif
                    <form action="{{ route('documents.destroy', $d->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Delete this document?');">
                      @csrf @method('DELETE')
                      <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                      <button type="submit" class="del" title="Delete"><i class="mdi mdi-trash-can-outline"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="8" class="text-center text-muted p-4">No documents yet. <a href="{{ route('documents.create') }}">Add the first one</a>.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@if($hasCare)
<dialog class="dx-dlg" id="dxRenew">
  <form method="POST" enctype="multipart/form-data" id="dxRenewF">@csrf
    <div class="h">Renew <span data-type></span></div>
    <div class="b">
      <div class="was" data-was></div>
      <label>New reference no *<input type="text" name="reference_no" required maxlength="255"></label>
      <label>Renewal cost<input type="number" step="0.001" min="0" name="renewal_cost" placeholder="Optional"></label>
      <label>Issue date *<input type="date" name="issue_date" required value="{{ date('Y-m-d') }}"></label>
      <label>New expiry date<input type="date" name="expired_date"></label>
      <label>Responsible<select name="owner_user_id"><option value="">–</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
      <label>Remind days before<input type="number" name="remind_days" min="1" max="365" placeholder="{{ $window }}"></label>
      <label class="w">New document (scan / PDF)<input type="file" name="files[]" multiple style="height:auto;padding:6px"></label>
      <label class="w">Notes<textarea name="notes" rows="2" placeholder="e.g. renewed through the free zone portal"></textarea></label>
    </div>
    <div class="f"><button type="button" class="mz-btn" onclick="this.closest('dialog').close()">Cancel</button><button type="submit" class="mz-btn primary pri" style="background:#4f46e5;border-color:#4f46e5;color:#fff"><i class="mdi mdi-autorenew"></i> Renew</button></div>
  </form>
</dialog>
@endif
@endsection
@section('script')
<script>
(function () {
  var f = {!! json_encode($f) !!}, t = '', m = '', rows = Array.prototype.slice.call(document.querySelectorAll('#dxT tbody tr[data-s]'));
  function run() {
    var q = (document.getElementById('dxQ').value || '').toLowerCase(), n = 0;
    rows.forEach(function (r) {
      var s = r.dataset.s;
      var ok = (m || (f ? s === f : s !== 'renewed')) && (!t || r.dataset.t === t) && (!m || (r.dataset.m === m && s !== 'renewed')) && (!q || r.textContent.toLowerCase().indexOf(q) > -1);
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('dxN').textContent = n + ' document' + (n === 1 ? '' : 's');
    document.querySelectorAll('#dxK .dx-kpi').forEach(function (k) { k.classList.toggle('on', k.dataset.f === f); });
    document.querySelectorAll('#dxTypes .dx-type').forEach(function (k) { k.classList.toggle('on', k.dataset.t === t); });
    document.querySelectorAll('.dx-cal [data-m]').forEach(function (k) { k.classList.toggle('on', k.dataset.m === m); });
  }
  document.querySelectorAll('.dx-cal [data-m]').forEach(function (k) { k.addEventListener('click', function () { m = m === k.dataset.m ? '' : k.dataset.m; run(); }); });
  document.querySelectorAll('#dxK .dx-kpi').forEach(function (k) { k.addEventListener('click', function () { f = k.dataset.f; m = ''; run(); }); });
  document.querySelectorAll('#dxTypes .dx-type').forEach(function (k) { k.addEventListener('click', function () { t = k.dataset.t; run(); }); });
  document.getElementById('dxQ').addEventListener('input', run);
  document.getElementById('dxAddBtn').addEventListener('click', function () {
    var a = document.getElementById('dxAdd'); a.classList.add('on'); a.querySelector('input[name=name]').focus();
  });
  run();
  // (2026-12-05) renew: the new version with its dates, file and cost; the current one goes to the history
  var dlg = document.getElementById('dxRenew');
  document.querySelectorAll('.dx-renew').forEach(function (b) { b.addEventListener('click', function () {
    var f = document.getElementById('dxRenewF'); f.action = b.dataset.url;
    dlg.querySelector('[data-type]').textContent = b.dataset.type;
    dlg.querySelector('[data-was]').textContent = 'Now: ' + b.dataset.ref + (b.dataset.exp && b.dataset.exp !== '—' ? ' · expires ' + b.dataset.exp : '') + '. It stays in the history.';
    f.reference_no.value = b.dataset.ref; f.expired_date.value = b.dataset.next; f.owner_user_id.value = b.dataset.owner || ''; f.remind_days.value = b.dataset.remind || '';
    dlg.showModal(); f.reference_no.select();
  }); });
  var rf = document.getElementById('dxRenewF'); if (rf) rf.addEventListener('submit', function () { var s = rf.querySelector('button[type=submit]'); setTimeout(function () { s.disabled = true; s.textContent = 'Saving…'; }, 0); });
  // export what is shown
  document.getElementById('dxCsv').addEventListener('click', function () {
    var out = [['Type', 'Reference no', 'Issued', 'Expires', 'Status', 'Responsible', 'Files']];
    rows.forEach(function (r) { if (r.style.display === 'none') return; var c = r.children; out.push([0, 1, 2, 3, 4, 5, 6].map(function (i) { return (c[i].innerText || '').replace(/\s+/g, ' ').trim(); })); });
    var csv = out.map(function (l) { return l.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv' })); a.download = 'documents-' + new Date().toISOString().slice(0, 10) + '.csv'; a.click();
  });
})();
</script>
@endsection
