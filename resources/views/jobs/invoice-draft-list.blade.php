@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Job invoices waiting for approval: oldest first by age, total waiting, Review opens the invoice
     (approve / reject there, with the confirmation). Data: MobizErpController@jobInv_draftInvoices. --}}
@include('partials.mz-style')
@php
    $dec = $currencyDecimals ?? 2;
    $m = fn ($v) => number_format((float) $v, $dec);
    $today = now()->startOfDay();
    $total = $invoices->sum('grand_total');
    $oldest = $invoices->min('in_date');
    $age = fn ($d) => $d ? (int) \Carbon\Carbon::parse($d)->startOfDay()->diffInDays($today) : null;
    $old7 = $invoices->filter(fn ($i) => ($age($i->in_date) ?? 0) > 7)->count();
@endphp
<style>
  .ia-kpis { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 700px) { .ia-kpis { grid-template-columns:minmax(0, 1fr); } }
  .ia-tbl .no a { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .ia-tbl .sub { display:block; font-size:.7rem; color:var(--muted); }
  .ia-age { display:inline-block; font-size:.68rem; font-weight:800; padding:2px 8px; border-radius:7px; background:#eef0f5; color:#475569; white-space:nowrap; }
  .ia-age.a { background:#fff4dd; color:#a86b0f; } .ia-age.r { background:#fdecec; color:#c2362f; }
  .ia-bar { display:flex; gap:8px; align-items:center; padding:12px 14px; border-bottom:1px solid var(--line); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Invoices to approve</h1><p>Job invoices in draft: review each one, then approve it (posts to the accounts) or send it back</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('jobs.index') }}"><i class="mdi mdi-briefcase-outline"></i> Jobs</a></div>
      </div>
      @if ($msg = session('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if ($msg = session('error'))<div class="mz-alert err">{{ $msg }}</div>@endif
      @if ($msg = session('warning'))<div class="mz-alert info">{{ $msg }}</div>@endif

      <div class="ia-kpis">
        <div class="mz-kpi"><span>Waiting</span><b>{{ $invoices->count() }}</b><small>draft invoice{{ $invoices->count() === 1 ? '' : 's' }}</small></div>
        <div class="mz-kpi amber"><span>Value waiting</span><b>{{ $m($total) }}</b><small>not yet in the accounts</small></div>
        <div class="mz-kpi"><span>Oldest</span><b>{{ $oldest ? $age($oldest) . ' days' : '–' }}</b><small>{{ $old7 }} older than a week</small></div>
      </div>

      <div class="mz-card">
        <div class="ia-bar"><input type="search" class="mz-search" id="iaQ" placeholder="Search invoice no or client…" autocomplete="off"></div>
        <div class="mz-scroll">
          <table class="mz-tbl ia-tbl">
            <thead><tr><th>Invoice</th><th>Client</th><th>Waiting</th><th>Prepared by</th><th class="n">Amount</th><th></th></tr></thead>
            <tbody id="iaBody">
              @forelse($invoices->sortBy('in_date') as $inv)
                @php $a = $age($inv->in_date); @endphp
                <tr data-q="{{ mb_strtolower($inv->invoice_no . ' ' . ($inv->cust->name ?? '')) }}">
                  <td class="no"><a href="{{ route('invoices.view', $inv->id) }}">{{ $inv->invoice_no }}</a><span class="sub">{{ sys_date($inv->in_date) }}</span></td>
                  <td>{{ $inv->cust->name ?? '–' }}</td>
                  <td><span class="ia-age {{ $a > 14 ? 'r' : ($a > 7 ? 'a' : '') }}">{{ $a === 0 ? 'today' : $a . ' day' . ($a === 1 ? '' : 's') }}</span></td>
                  <td>{{ $inv->userdata->name ?? '–' }}</td>
                  <td class="n"><b>{{ $m($inv->grand_total) }}</b></td>
                  <td class="n"><a class="mz-btn pri" href="{{ route('invoices.view', $inv->id) }}"><i class="mdi mdi-eye-check-outline"></i> Review</a></td>
                </tr>
              @empty
                <tr><td colspan="6" class="mz-empty"><i class="mdi mdi-check-circle-outline" style="font-size:30px;color:#a7dcc4;display:block"></i>No invoices waiting for approval.</td></tr>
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
document.getElementById('iaQ').addEventListener('input', function () {
  var v = this.value.trim().toLowerCase();
  document.querySelectorAll('#iaBody tr[data-q]').forEach(function (r) { r.style.display = !v || r.dataset.q.indexOf(v) >= 0 ? '' : 'none'; });
});
</script>
@endsection
