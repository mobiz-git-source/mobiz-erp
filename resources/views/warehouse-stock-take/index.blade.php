@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.') ?: '0';
    $stateOf = function ($st) {
        if ($st->status === 'Cancelled') return ['Cancelled', 'bad'];
        if ((int) $st->adjusted_status === 1) return ['Adjusted', 'ok'];
        if ($st->status === 'Complete') return ['Counted · to adjust', 'due'];
        return ['Counting', 'pend'];
    };
    $counting = $stockTakes->filter(fn ($s) => $s->status === 'Pending' && (int) $s->adjusted_status === 0);
    $toAdjust = $stockTakes->filter(fn ($s) => $s->status === 'Complete' && (int) $s->adjusted_status === 0);
    $adjusted = $stockTakes->filter(fn ($s) => (int) $s->adjusted_status === 1);
@endphp
<style>
  .pill.pend { background:var(--amber-soft); color:var(--amber); } .pill.due { background:#eef0ff; color:var(--accent); }
  .pill.bad { background:var(--bad-soft); color:var(--bad); }
  .st-new { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; padding:12px 14px; border-bottom:1px solid var(--line); }
  .st-new label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .st-new select { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; min-width:260px; }
  .st-new button { height:34px; padding:0 16px; border-radius:9px; border:1px solid var(--accent); background:var(--accent); color:#fff; font-weight:600; font-size:.82rem; }
  .st-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .st-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .st-f .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); }
  .st-card { cursor:pointer; text-align:left; font:inherit; color:inherit; }
  .st-card.on { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .mz-sub2 { display:block; font-size:.7rem; color:var(--muted); }
  .st-go { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 10px; border-radius:7px; border:1px solid var(--line); background:#fff; color:var(--ink) !important; }
  .st-go.pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Warehouse stock take</h1><p>Create a stock take here, scan the labels with the app, then complete the count and adjust stock here — per batch and expiry</p></div>
      </div>

      @if($m = Session::get('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if($m = Session::get('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if($m = Session::get('info'))<div class="mz-alert info">{{ $m }}</div>@endif
      @if($errors->any())<div class="mz-alert err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <div class="mz-kpis">
        @if($counting->count())
          <button type="button" class="mz-kpi amber st-card" data-f="Counting"><span>Counting</span><b>{{ $counting->count() }}</b><small>being scanned with the app</small></button>
        @endif
        @if($toAdjust->count())
          <button type="button" class="mz-kpi st-card" data-f="Counted · to adjust"><span>To adjust</span><b>{{ $toAdjust->count() }}</b><small>count completed, stock not adjusted yet</small></button>
        @endif
        <button type="button" class="mz-kpi good st-card" data-f="Adjusted"><span>Adjusted</span><b>{{ $adjusted->count() }}</b><small>stock corrected</small></button>
        <button type="button" class="mz-kpi st-card on" data-f=""><span>All</span><b>{{ $stockTakes->count() }}</b><small>stock takes</small></button>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form method="post" action="{{ url('warehouse-stock-tacke-store') }}" class="st-new" onsubmit="this.querySelector('button').disabled = true;">
          @csrf
          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
          <div><label>New stock take — warehouse</label>
            <select name="warehouse_id" required>
              <option value="">Select warehouse</option>
              @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->name ?? 'Warehouse ' . $w->id }}</option>@endforeach
            </select></div>
          <button type="submit"><i class="mdi mdi-plus"></i> Create</button>
          <span class="mz-sub" style="align-self:center">The app then scans into its number.</span>
        </form>
        <div class="st-f">
          <input type="search" class="fc" id="stSearch" placeholder="Search no, warehouse, user…" style="width:240px">
          <span class="cnt"><b id="stShown">{{ $stockTakes->count() }}</b> shown</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="stTable">
            <thead><tr><th>No</th><th>Date</th><th>Warehouse</th><th>Created by</th><th class="n">Scans</th><th class="n">Items</th><th>Last scan</th><th>Status</th><th></th></tr></thead>
            <tbody>
              @forelse($stockTakes as $st)
                @php [$label, $pill] = $stateOf($st); $sc = $scans[$st->id] ?? null; $ln = $lines[$st->id] ?? null; @endphp
                <tr data-state="{{ $label }}" data-text="{{ strtolower($st->invoice_no . ' ' . ($whNames[$st->warehouse_id] ?? '') . ' ' . ($userNames[$st->user_id] ?? '')) }}">
                  <td><a href="{{ route('warehouse-stock-tacke-view', $st->id) }}"><b>{{ $st->invoice_no }}</b></a></td>
                  <td>{{ sys_date($st->in_date) }}</td>
                  <td>{{ $whNames[$st->warehouse_id] ?? '–' }}</td>
                  <td>{{ $userNames[$st->user_id] ?? '–' }}</td>
                  <td class="n">{{ $sc ? number_format($sc->scans) : '–' }}@if($sc)<span class="mz-sub2">qty {{ $q($sc->qty) }}</span>@endif</td>
                  <td class="n">{{ $sc ? $sc->items : ($ln ? $ln->counted : '–') }}@if($ln && $ln->missing)<span class="mz-sub2" style="color:var(--bad)">{{ $ln->missing }} not scanned</span>@endif</td>
                  <td>{{ $sc && $sc->last_scan ? \Carbon\Carbon::parse($sc->last_scan)->diffForHumans() : '–' }}</td>
                  <td><span class="pill {{ $pill }}">{{ $label }}</span></td>
                  <td><a class="st-go {{ $label === 'Counting' || $label === 'Counted · to adjust' ? 'pri' : '' }}" href="{{ route('warehouse-stock-tacke-view', $st->id) }}">{{ $label === 'Counting' ? 'Review / complete' : ($label === 'Counted · to adjust' ? 'Adjust' : 'View') }}</a></td>
                </tr>
              @empty
                <tr><td colspan="9" class="mz-empty">No stock takes yet</td></tr>
              @endforelse
              <tr id="stNone" style="display:none"><td colspan="9" class="mz-empty">Nothing matches</td></tr>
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
  var rows = Array.prototype.slice.call(document.querySelectorAll('#stTable tbody tr[data-state]')), f = '';
  function apply() {
    var q = document.getElementById('stSearch').value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = (!f || r.dataset.state === f) && (!q || r.dataset.text.indexOf(q) !== -1); r.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('stShown').textContent = n;
    document.getElementById('stNone').style.display = (rows.length && !n) ? '' : 'none';
  }
  document.getElementById('stSearch').addEventListener('input', apply);
  document.querySelectorAll('.st-card').forEach(function (c) {
    c.addEventListener('click', function () { f = c.dataset.f; document.querySelectorAll('.st-card').forEach(function (x) { x.classList.toggle('on', x === c); }); apply(); });
  });
})();
</script>
@endsection
