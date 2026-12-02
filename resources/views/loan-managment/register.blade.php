@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $f = fn ($k) => $filters[$k] ?? '';
    $statusPill = fn ($st) => ['Active' => 'ok', 'Approved' => 'due', 'Closed' => 'mute', 'Cancelled' => 'bad', 'Draft' => 'pend'][$st] ?? 'pend';
    $t = $totals;
    $repaidPct = ($t->total_amount ?? 0) > 0 ? round(($t->total_paid ?? 0) / $t->total_amount * 100) : 0;
    $active = collect(['date_from', 'date_to', 'status', 'loan_type', 'employee', 'search'])->filter(fn ($k) => $f($k) !== '')->count();
@endphp
<style>
  .rg-f { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-end; padding:12px 14px; border-bottom:1px solid var(--line); }
  .rg-f label { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .rg-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; width:100%; }
  .rg-f .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .rg-f .w1 { width:145px; } .rg-f .w2 { width:200px; } .rg-f .w3 { width:230px; }
  .rg-f .go { height:34px; padding:0 16px; border-radius:9px; border:1px solid var(--accent); background:var(--accent); color:#fff; font-weight:600; font-size:.82rem; cursor:pointer; }
  .rg-f .rs { height:34px; display:inline-flex; align-items:center; padding:0 12px; border-radius:9px; border:1px solid #e3e7ef; color:#334155 !important; font-size:.82rem; font-weight:600; }
  .pill.due { background:#eef0ff; color:var(--accent); } .pill.pend { background:var(--amber-soft); color:var(--amber); }
  .pill.mute { background:#eceef2; color:#4b5563; } .pill.bad { background:var(--bad-soft); color:var(--bad); }
  .rg-bar { width:80px; height:6px; border-radius:999px; background:#eceef4; overflow:hidden; display:inline-block; vertical-align:middle; }
  .rg-bar i { display:block; height:100%; background:var(--good); border-radius:999px; }
  .rg-pct { font-size:.7rem; color:var(--muted); margin-left:6px; }
  .rg-meter { display:block; height:5px; border-radius:999px; background:#eceef4; overflow:hidden; margin:5px 0 2px; }
  .rg-meter i { display:block; height:100%; background:var(--good); }
  .mz-sub2 { display:block; font-size:.7rem; color:var(--muted); }
  .rg-act a { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 10px; border-radius:7px; border:1px solid var(--line); background:#fff; color:var(--ink) !important; }
  .rg-act a:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .rg-foot { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px; padding:10px 14px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  .rg-foot .pagination { margin:0; }
  .rg-foot .page-link { border-radius:8px !important; margin:0 2px; border-color:#e3e7ef; color:#334155; font-size:.78rem; padding:4px 10px; }
  .rg-foot .page-item.active .page-link { background:var(--accent); border-color:var(--accent); color:#fff; }
  .rg-foot nav > div:first-child { display:none; }  /* bootstrap-5 links: hide the duplicate "Showing x to y" line, shown on the left instead */
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Loan register</h1>
          <p>Every loan with what was lent, repaid and still outstanding{{ $active ? ' · ' . $active . ' filter(s) on' : '' }}</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('loan.register.pdf', request()->query()) }}" target="_blank" class="mz-hb"><i class="mdi mdi-printer-outline"></i> Print / PDF</a>
          <a href="{{ route('loan.register.excel', request()->query()) }}" class="mz-hb"><i class="mdi mdi-file-excel-outline"></i> Excel</a>
          @include('partials.back-link', ['url' => route('loan.index')])
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Loans</span><b>{{ number_format($t->loan_count ?? 0) }}</b><small>matching the filters</small></div>
        <div class="mz-kpi"><span>Lent</span><b>{{ $m($t->total_amount ?? 0) }}</b><small>principal {{ $m($t->total_principal ?? 0) }}@if(($t->total_interest ?? 0) > 0) · interest {{ $m($t->total_interest) }}@endif</small></div>
        <div class="mz-kpi good"><span>Repaid</span><b>{{ $m($t->total_paid ?? 0) }}</b>
          <em class="rg-meter"><i style="width:{{ $repaidPct }}%"></i></em><small>{{ $repaidPct }}% of the amount lent</small></div>
        <div class="mz-kpi amber"><span>Outstanding</span><b>{{ $m($t->total_outstanding ?? 0) }}</b><small>still to be repaid</small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form method="GET" action="{{ route('loan.register') }}" class="rg-f">
          <div class="w1"><label>Date from</label><input type="date" name="date_from" class="fc" value="{{ $f('date_from') }}"></div>
          <div class="w1"><label>Date to</label><input type="date" name="date_to" class="fc" value="{{ $f('date_to') }}"></div>
          <div class="w1"><label>Status</label>
            <select name="status" class="fc"><option value="">All</option>
              @foreach(['Draft', 'Approved', 'Active', 'Closed', 'Cancelled'] as $status)<option value="{{ $status }}" @selected($f('status') === $status)>{{ $status }}</option>@endforeach
            </select></div>
          <div class="w1"><label>Loan type</label>
            <select name="loan_type" class="fc"><option value="">All</option>
              <option value="Personal" @selected($f('loan_type') === 'Personal')>Personal</option>
              <option value="Business" @selected($f('loan_type') === 'Business')>Business</option>
            </select></div>
          <div class="w2"><label>Employee</label>
            <input type="text" name="employee" list="employee-options" autocomplete="off" placeholder="All" class="fc" value="{{ $f('employee') }}">
            <datalist id="employee-options">@foreach($employees as $employee)<option value="{{ $employee->name }}"></option>@endforeach</datalist></div>
          <div class="w3"><label>Search</label><input type="text" name="search" class="fc" value="{{ $f('search') }}" placeholder="Loan no / narration"></div>
          <div><button class="go"><i class="mdi mdi-filter-outline"></i> Filter</button> @if($active)<a href="{{ route('loan.register') }}" class="rs">Reset</a>@endif</div>
        </form>

        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead>
              <tr>
                <th>Loan</th><th>Date</th><th>Borrower / lender</th><th class="n">Principal</th>
                @if(($t->total_interest ?? 0) > 0)<th class="n">Interest</th>@endif
                <th class="n">Total</th><th class="n">Paid</th><th class="n">Outstanding</th><th>Repaid</th><th>Status</th><th>Next EMI</th><th></th>
              </tr>
            </thead>
            <tbody>
              @forelse($loans as $loan)
                @php
                    $pct = (float) $loan->total > 0 ? max(0, min(100, round((float) $loan->paid / (float) $loan->total * 100))) : 0;
                    $live = in_array($loan->status, ['Approved', 'Active']);
                @endphp
                <tr>
                  <td><a href="{{ route('loan.register.installments', $loan->id) }}"><b>{{ $loan->invoice_no }}</b></a><span class="mz-sub2">{{ $loan->loan_type }}</span></td>
                  <td>{{ sys_date($loan->date) }}</td>
                  <td class="wrap">{{ $loan->loan_type === 'Personal' ? ($loan->employee->name ?? '–') : ($loan->bank->bank_name ?? '–') }}</td>
                  <td class="n">{{ $m($loan->principal) }}</td>
                  @if(($t->total_interest ?? 0) > 0)<td class="n">{{ $m($loan->interest) }}</td>@endif
                  <td class="n">{{ $m($loan->total) }}</td>
                  <td class="n">{{ $m($loan->paid) }}</td>
                  <td class="n"><b>{{ $m($loan->outstanding) }}</b></td>
                  <td><span class="rg-bar"><i style="width:{{ $pct }}%"></i></span><span class="rg-pct">{{ $pct }}%</span></td>
                  <td><span class="pill {{ $statusPill($loan->status) }}">{{ $loan->status }}</span></td>
                  <td>{{ $live && $loan->next_emi ? sys_date($loan->next_emi) : '–' }}</td>
                  <td class="rg-act"><a href="{{ route('loan.register.installments', $loan->id) }}">View</a></td>
                </tr>
              @empty
                <tr><td colspan="12" class="mz-empty">No loans found for these filters</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if($loans->total())
          <div class="rg-foot">
            <span>Showing {{ $loans->firstItem() }}–{{ $loans->lastItem() }} of {{ $loans->total() }}</span>
            {{ $loans->links('pagination::bootstrap-5') }}
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
