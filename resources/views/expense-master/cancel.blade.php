@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $names = fn ($rel) => $rel instanceof \Illuminate\Support\Collection ? $rel->pluck('name')->filter()->implode(', ') : (string) ($rel->name ?? '');
    $results = $results ?? collect();
@endphp
<style>
  .ex-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ex-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .ex-f .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); }
  .ex-btn { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 9px; border-radius:7px; border:1px solid #f3d3d3; background:#fff; color:var(--bad) !important; }
  .ex-btn:hover { background:var(--bad-soft); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Cancel approved expenses</h1><p>Approved expenses whose day close is not yet approved. Open one to cancel it and reverse its GL entries.</p></div>
        <div class="mz-right"><a href="{{ url('expense-report') }}" class="mz-hb"><i class="mdi mdi-file-chart-outline"></i> Report</a></div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($message = Session::get('info'))<div class="mz-alert info">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Can be cancelled</span><b>{{ $results->count() }}</b><small>approved, day not closed</small></div>
        <div class="mz-kpi"><span>Total</span><b>{{ $m($results->sum('total_amount')) }}</b><small>VAT {{ $m($results->sum('vat_amount')) }}</small></div>
        <div class="mz-kpi"><span>Salesmen</span><b>{{ $results->map(fn ($e) => $names($e->user))->filter()->unique()->count() }}</b><small>with cancellable expenses</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="ex-f">
          <input type="search" class="fc" id="cxSearch" placeholder="Search no, type, salesman…" style="width:260px">
          <span class="cnt"><b id="cxShown">{{ $results->count() }}</b> shown</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="cxTable">
            <thead><tr><th>No</th><th>Date</th><th>Expense</th><th>Salesman</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Total</th><th></th></tr></thead>
            <tbody>
              @forelse($results as $expense)
                @php $type = $expense->expenses->name ?? $names($expense->expense ?? null); $who = $names($expense->user); @endphp
                <tr data-text="{{ strtolower($expense->invoice_no . ' ' . $type . ' ' . $who) }}">
                  <td><a href="{{ url('expense-report-view/' . $expense->id) }}?from=cancel"><b>{{ $expense->invoice_no }}</b></a></td>
                  <td>{{ sys_date($expense->in_date) }}</td>
                  <td>{{ $type ?: '–' }}</td>
                  <td>{{ $who ?: '–' }}</td>
                  <td class="n">{{ $m($expense->amount) }}</td>
                  <td class="n">{{ $m($expense->vat_amount) }}</td>
                  <td class="n"><b>{{ $m($expense->total_amount) }}</b></td>
                  <td><a class="ex-btn" href="{{ url('expense-report-view/' . $expense->id) }}?from=cancel"><i class="mdi mdi-close-circle-outline"></i> Cancel…</a></td>
                </tr>
              @empty
                <tr><td colspan="8" class="mz-empty">No approved expenses can be cancelled right now</td></tr>
              @endforelse
              <tr id="cxNone" style="display:none"><td colspan="8" class="mz-empty">Nothing matches the search</td></tr>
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
  var rows = Array.prototype.slice.call(document.querySelectorAll('#cxTable tbody tr[data-text]'));
  document.getElementById('cxSearch').addEventListener('input', function () {
    var q = this.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = !q || r.dataset.text.indexOf(q) !== -1; r.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('cxShown').textContent = n;
    document.getElementById('cxNone').style.display = (rows.length && !n) ? '' : 'none';
  });
})();
</script>
@endsection
