@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $noGl = $results->filter(fn ($r) => empty($r->gl_id) || !isset($gls[$r->gl_id]))->count();
    $spent = $usage->sum('total');
@endphp
<style>
  .ex-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ex-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .ex-f .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); }
  .ex-act { white-space:nowrap; width:1%; }
  .ex-act a, .ex-act button { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 9px; border-radius:7px; border:1px solid var(--line);
                              background:#fff; color:var(--ink) !important; margin-right:3px; cursor:pointer; }
  .ex-act a:hover, .ex-act button:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .ex-act .del { color:var(--bad) !important; }
  .ex-act form { display:inline; margin:0; }
  .ex-warn { color:var(--bad); font-weight:600; font-size:.76rem; }
  .ex-share { width:80px; height:6px; border-radius:999px; background:#eceef4; overflow:hidden; display:inline-block; vertical-align:middle; }
  .ex-share i { display:block; height:100%; background:var(--accent); }
  .mz-sub2 { display:block; font-size:.7rem; color:var(--muted); }
  .mz-kpi.bad b { color:var(--bad); }
  a.mz-kpi { color:inherit; }
  a.mz-kpi:hover { border-color:#c9cdf8; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Expense types</h1>
          <p>Expense heads salesmen book from the van, each posted to its own GL account</p>
        </div>
        <div class="mz-right">
          <a href="{{ url('expense-report') }}" class="mz-hb"><i class="mdi mdi-file-chart-outline"></i> Report</a>
          <a href="{{ route('expense-master.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New type</a>
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($message = Session::get('info'))<div class="mz-alert info">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Expense types</span><b>{{ $results->count() }}</b><small>{{ $usage->count() }} used on approved expenses</small></div>
        <div class="mz-kpi {{ $noGl ? 'bad' : 'good' }}"><span>Without GL</span><b>{{ $noGl }}</b><small>{{ $noGl ? 'cannot be approved until linked' : 'every type is linked' }}</small></div>
        <div class="mz-kpi"><span>Approved spend</span><b>{{ $m($spent) }}</b><small>{{ number_format($usage->sum('cnt')) }} expenses, all time</small></div>
        <a class="mz-kpi {{ $pending ? 'amber' : '' }}" href="{{ url('pending-expense') }}"><span>Waiting for approval</span><b>{{ $pending }}</b><small>open the approval list</small></a>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="ex-f">
          <input type="search" class="fc" id="exSearch" placeholder="Search name or GL…" style="width:240px">
          <select class="fc" id="exGl"><option value="">All</option><option value="nogl">Without GL</option><option value="used">Used</option><option value="unused">Never used</option></select>
          <span class="cnt"><b id="exShown">{{ $results->count() }}</b> shown</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="exTable">
            <thead><tr><th>Name</th><th>GL account</th><th class="n">Expenses</th><th class="n">Approved total</th><th>Share</th><th>Last used</th><th></th></tr></thead>
            <tbody>
              @forelse($results as $data)
                @php
                    $gl = $data->gl_id ? ($gls[$data->gl_id] ?? null) : null;
                    $u = $usage[$data->id] ?? null;
                    $share = $spent > 0 && $u ? round($u->total / $spent * 100) : 0;
                @endphp
                <tr data-text="{{ strtolower($data->name . ' ' . ($gl->Code ?? '') . ' ' . ($gl->name ?? '')) }}" data-nogl="{{ $gl ? 0 : 1 }}" data-used="{{ $u ? 1 : 0 }}">
                  <td><b>{{ $data->name }}</b></td>
                  <td>@if($gl){{ $gl->Code }} - {{ $gl->name }}@else<span class="ex-warn"><i class="mdi mdi-alert-circle-outline"></i> No GL linked</span>@endif</td>
                  <td class="n">{{ $u ? number_format($u->cnt) : '–' }}</td>
                  <td class="n">{{ $u ? $m($u->total) : '–' }}</td>
                  <td>@if($u)<span class="ex-share"><i style="width:{{ $share }}%"></i></span> <span class="mz-sub" style="display:inline">{{ $share }}%</span>@endif</td>
                  <td>{{ $u && $u->last_date ? sys_date($u->last_date) : '–' }}</td>
                  <td class="ex-act">
                    <a href="{{ route('expense-master.edit', $data->id) }}"><i class="mdi mdi-pencil-outline"></i> Edit</a>
                    @unless($u)
                      <form action="{{ route('expense-master.destroy', $data->id) }}" method="post" onsubmit="return confirm('Delete expense type {{ addslashes($data->name) }}?');">
                        @csrf @method('DELETE')
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <button type="submit" class="del"><i class="mdi mdi-delete-outline"></i> Delete</button>
                      </form>
                    @endunless
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">No expense types yet</td></tr>
              @endforelse
              <tr id="exNone" style="display:none"><td colspan="7" class="mz-empty">Nothing matches the filter</td></tr>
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
  var rows = Array.prototype.slice.call(document.querySelectorAll('#exTable tbody tr[data-text]'));
  function apply() {
    var q = document.getElementById('exSearch').value.trim().toLowerCase(), f = document.getElementById('exGl').value, n = 0;
    rows.forEach(function (r) {
      var ok = (!q || r.dataset.text.indexOf(q) !== -1)
            && (!f || (f === 'nogl' && r.dataset.nogl === '1') || (f === 'used' && r.dataset.used === '1') || (f === 'unused' && r.dataset.used === '0'));
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('exShown').textContent = n;
    document.getElementById('exNone').style.display = (rows.length && !n) ? '' : 'none';
  }
  ['exSearch', 'exGl'].forEach(function (id) { var el = document.getElementById(id); el.addEventListener('input', apply); el.addEventListener('change', apply); });
})();
</script>
@endsection
