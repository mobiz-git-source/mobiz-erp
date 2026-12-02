@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $names = fn ($rel) => $rel instanceof \Illuminate\Support\Collection ? $rel->pluck('name')->filter()->implode(', ') : (string) ($rel->name ?? '');
    $oldest = $results->min('in_date');
    $today = \Carbon\Carbon::today();
@endphp
<style>
  .ex-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ex-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .ex-f .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); }
  .ex-go { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 10px; border-radius:7px; border:1px solid var(--accent); background:var(--accent); color:#fff !important; }
  .ex-age { font-size:.7rem; color:var(--muted); display:block; }
  .ex-age.old { color:var(--bad); font-weight:600; }
  .ex-clip { color:var(--muted); font-size:.74rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Expenses to approve</h1><p>Salesman expenses waiting for approval. Approving posts them to the expense GL and the salesman's account.</p></div>
        <div class="mz-right"><a href="{{ url('expense-report') }}" class="mz-hb"><i class="mdi mdi-file-chart-outline"></i> Report</a></div>
      </div>

      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('info'))<div class="mz-alert info">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi amber"><span>Waiting</span><b>{{ $results->count() }}</b><small>{{ $results->map(fn ($e) => $names($e->user))->filter()->unique()->count() }} salesmen</small></div>
        <div class="mz-kpi"><span>Total</span><b>{{ $m($results->sum('total_amount')) }}</b><small>VAT {{ $m($results->sum('vat_amount')) }}</small></div>
        <div class="mz-kpi"><span>Oldest</span><b>{{ $oldest ? sys_date($oldest) : '–' }}</b><small>{{ $oldest ? \Carbon\Carbon::parse($oldest)->diffForHumans() : 'nothing waiting' }}</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="ex-f">
          <input type="search" class="fc" id="apSearch" placeholder="Search no, type, van, salesman…" style="width:280px">
          <span class="cnt"><b id="apShown">{{ $results->count() }}</b> shown</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="apTable">
            <thead><tr><th>No</th><th>Date</th><th>Expense</th><th>Van</th><th>Salesman</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Total</th><th></th></tr></thead>
            <tbody>
              @forelse($results as $data)
                @php
                    $type = $names($data->expense); $van = $names($data->van); $who = $names($data->user);
                    $days = $data->in_date ? \Carbon\Carbon::parse($data->in_date)->c2DiffInDays($today) : 0; $days = (int) abs($days);
                @endphp
                <tr data-text="{{ strtolower($data->invoice_no . ' ' . $type . ' ' . $van . ' ' . $who) }}">
                  <td><a href="{{ url('expense-view', $data->id) }}"><b>{{ $data->invoice_no }}</b></a>
                    @if($data->documents->count())<span class="ex-clip" title="{{ $data->documents->count() }} document(s)"><i class="mdi mdi-paperclip"></i>{{ $data->documents->count() }}</span>@endif</td>
                  <td>{{ $data->in_date ? sys_date($data->in_date) : '–' }}<span class="ex-age {{ $days > 7 ? 'old' : '' }}">{{ $days ? $days . ' day(s) ago' : 'today' }}</span></td>
                  <td>{{ $type ?: '–' }}</td>
                  <td>{{ $van ?: '–' }}</td>
                  <td>{{ $who ?: '–' }}</td>
                  <td class="n">{{ $m($data->amount) }}</td>
                  <td class="n">{{ $m($data->vat_amount) }}</td>
                  <td class="n"><b>{{ $m($data->total_amount) }}</b></td>
                  <td><a class="ex-go" href="{{ url('expense-view', $data->id) }}">Review</a></td>
                </tr>
              @empty
                <tr><td colspan="9" class="mz-empty">Nothing waiting for approval</td></tr>
              @endforelse
              <tr id="apNone" style="display:none"><td colspan="9" class="mz-empty">Nothing matches the search</td></tr>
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
  var rows = Array.prototype.slice.call(document.querySelectorAll('#apTable tbody tr[data-text]'));
  document.getElementById('apSearch').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = !q || r.dataset.text.indexOf(q) !== -1; r.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('apShown').textContent = n;
    document.getElementById('apNone').style.display = (rows.length && !n) ? '' : 'none';
  });
})();
</script>
@endsection
