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
      $d->_state = $d->status === 'Renewed' ? 'renewed' : (!$exp ? 'noexp' : ($d->_days < 0 ? 'expired' : ($d->_days <= $window ? 'soon' : 'valid')));
      return $d;
  });
  $live = $rows->where('status', '!=', 'Renewed');
  $k = ['all' => $live->count(), 'expired' => $live->where('_state', 'expired')->count(), 'soon' => $live->where('_state', 'soon')->count(),
        'valid' => $live->where('_state', 'valid')->count(), 'noexp' => $live->where('_state', 'noexp')->count(), 'renewed' => $rows->where('_state', 'renewed')->count()];
  $byType = $live->groupBy(fn ($d) => $d->dms_type_id);
  $next = $live->whereIn('_state', ['expired', 'soon'])->sortBy('_days')->take(6);
  $f = in_array(request('f'), ['expired', 'soon', 'valid', 'noexp', 'renewed'], true) ? request('f') : '';
  $fmt = fn ($c) => $c ? $c->format('d-M-Y') : '—';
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
  .dx-add input { height:34px; border:1px solid var(--line, #e6e8f0); border-radius:8px; padding:0 10px; min-width:240px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Documents</h1><p>Company documents · what has expired and what expires in the next {{ $window }} days</p></div>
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

      <div class="mz-card" style="overflow:hidden">
        <div class="dx-tools">
          <input type="search" id="dxQ" placeholder="Search type, reference…">
          <span class="text-muted" id="dxN" style="font-size:.82rem"></span>
        </div>
        <div class="table-responsive">
          <table id="dxT">
            <thead><tr><th>Type</th><th>Reference no</th><th>Issued</th><th>Expires</th><th>Status</th><th>Files</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($rows as $d)
              @php
                $pct = $d->_days === null ? 0 : max(0, min(100, $d->_days / 365 * 100));
                $col = ['expired' => '#dc2626', 'soon' => '#f59e0b', 'valid' => '#10b981'][$d->_state] ?? '#cbd5e1';
              @endphp
              <tr data-s="{{ $d->_state }}" data-t="{{ $d->dms_type_id }}" class="{{ $d->_state === 'renewed' ? 'renewed' : '' }}">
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
                <td>{{ $d->details_count ?: '—' }}</td>
                <td>
                  <div class="dx-act">
                    <a href="{{ route('documents.view', $d->id) }}"><i class="mdi mdi-eye-outline"></i> View</a>
                    @if($d->status !== 'Renewed')
                      <a href="{{ route('documents.attachForm', $d->id) }}"><i class="mdi mdi-paperclip"></i> Attach</a>
                      <a href="{{ route('documents.edit', $d->id) }}"><i class="mdi mdi-pencil"></i> Edit</a>
                      @if($d->_state === 'expired')
                        <form action="{{ route('documents.renew', $d->id) }}" method="POST" style="display:inline" title="Mark this one as renewed, then add the new document">
                          @csrf
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                          <button type="submit" class="pri"><i class="mdi mdi-autorenew"></i> Renew</button>
                        </form>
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
              <tr><td colspan="7" class="text-center text-muted p-4">No documents yet. <a href="{{ route('documents.create') }}">Add the first one</a>.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var f = {!! json_encode($f) !!}, t = '', rows = Array.prototype.slice.call(document.querySelectorAll('#dxT tbody tr[data-s]'));
  function run() {
    var q = (document.getElementById('dxQ').value || '').toLowerCase(), n = 0;
    rows.forEach(function (r) {
      var s = r.dataset.s;
      var ok = (f ? s === f : s !== 'renewed') && (!t || r.dataset.t === t) && (!q || r.textContent.toLowerCase().indexOf(q) > -1);
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('dxN').textContent = n + ' document' + (n === 1 ? '' : 's');
    document.querySelectorAll('#dxK .dx-kpi').forEach(function (k) { k.classList.toggle('on', k.dataset.f === f); });
    document.querySelectorAll('#dxTypes .dx-type').forEach(function (k) { k.classList.toggle('on', k.dataset.t === t); });
  }
  document.querySelectorAll('#dxK .dx-kpi').forEach(function (k) { k.addEventListener('click', function () { f = k.dataset.f; run(); }); });
  document.querySelectorAll('#dxTypes .dx-type').forEach(function (k) { k.addEventListener('click', function () { t = k.dataset.t; run(); }); });
  document.getElementById('dxQ').addEventListener('input', run);
  document.getElementById('dxAddBtn').addEventListener('click', function () {
    var a = document.getElementById('dxAdd'); a.classList.add('on'); a.querySelector('input[name=name]').focus();
  });
  run();
})();
</script>
@endsection
