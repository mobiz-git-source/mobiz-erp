@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $isLive = fn ($l) => in_array($l->status, ['Approved', 'Active']);
    $liveLoans = $loans->filter($isLive);
    $who = fn ($l) => $l->loan_type === 'Personal' ? ($l->employee->name ?? 'N/A') : ($l->bank->bank_name ?? 'N/A');
    $statusPill = fn ($st) => ['Active' => 'ok', 'Approved' => 'due', 'Closed' => 'mute', 'Cancelled' => 'bad', 'Draft' => 'pend'][$st] ?? 'pend';
    $today = date('Y-m-d');
@endphp
<style>
  .ln-cards { display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:10px; margin-bottom:10px; }
  .ln-card { text-align:left; background:#fff; border:1px solid var(--line); border-radius:12px; padding:11px 13px; cursor:pointer; font:inherit; color:inherit;
             transition:border-color .15s, box-shadow .15s, transform .15s; display:flex; flex-direction:column; gap:2px; }
  .ln-card:hover { border-color:#c9cdf8; box-shadow:0 6px 18px -10px rgba(79,70,229,.45); transform:translateY(-1px); }
  .ln-card.on { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ln-card span { font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .ln-card span i { font-size:.9rem; vertical-align:-1px; color:var(--accent); }
  .ln-card b { font-size:1.15rem; }
  .ln-card small { color:var(--muted); font-size:.74rem; }
  .ln-card.accent b { color:var(--accent); }
  .ln-card.bad b, .ln-card.bad span i { color:var(--bad); }
  .ln-card.amber b, .ln-card.amber span i { color:var(--amber); }
  .ln-meter { display:block; height:5px; border-radius:999px; background:#eceef4; overflow:hidden; margin:5px 0 2px; }
  .ln-meter i { display:block; height:100%; background:var(--good); border-radius:999px; }
  .ln-f { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .ln-f .fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.82rem; background:#fff; }
  .ln-f .cnt { margin-left:auto; font-size:.78rem; color:var(--muted); }
  .pill.due { background:#eef0ff; color:var(--accent); } .pill.pend { background:var(--amber-soft); color:var(--amber); }
  .pill.mute { background:#eceef2; color:#4b5563; } .pill.bad { background:var(--bad-soft); color:var(--bad); }
  .ln-bar { width:90px; height:6px; border-radius:999px; background:#eceef4; overflow:hidden; display:inline-block; vertical-align:middle; }
  .ln-bar i { display:block; height:100%; background:var(--good); border-radius:999px; }
  .ln-pct { font-size:.7rem; color:var(--muted); margin-left:6px; }
  .ln-act { white-space:nowrap; text-align:left; width:1%; }
  .ln-act > *:first-child { margin-left:0 !important; }
  .ln-act a, .ln-act button { display:inline-flex; align-items:center; gap:3px; font-size:.74rem; height:26px; padding:0 9px; border-radius:7px; border:1px solid var(--line);
                              background:#fff; color:var(--ink) !important; margin-right:3px; margin-left:0; cursor:pointer; }
  .ln-act a:hover, .ln-act button:hover { border-color:#c9cdf8; color:var(--accent) !important; }
  .ln-act .pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .ln-act .go { background:#e6f6ef; border-color:#bfe6d3; color:var(--good) !important; }
  .ln-act .del { color:var(--bad) !important; }
  .ln-act form { display:inline; margin:0; }
  .ln-late { color:var(--bad); font-weight:600; }
  .mz-sub2 { display:block; font-size:.7rem; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Loans</h1>
          <p>Employee loans repaid through payroll and bank loans repaid by installment</p>
        </div>
        <div class="mz-right">
          <a href="{{ route('loan.register') }}" class="mz-hb"><i class="mdi mdi-file-chart-outline"></i> Register</a>
          <a href="{{ route('loan.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New loan</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if($errors->any())
        <div class="mz-alert err"><b>Please check:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
      @endif

      @php
          $emp = $liveLoans->where('loan_type', 'Personal'); $bank = $liveLoans->where('loan_type', 'Business');
          $month = $liveLoans->filter(fn ($l) => $l->month_amount > 0); $late = $liveLoans->filter(fn ($l) => $l->late_count > 0);
          $closed = $loans->where('status', 'Closed'); $drafts = $loans->where('status', 'Draft');
      @endphp
      <div class="ln-cards">
        <button type="button" class="ln-card" data-view="running" data-type="">
          <span><i class="mdi mdi-cash-sync"></i> Running loans</span><b>{{ $liveLoans->count() }}</b>
          <small>{{ $m($liveLoans->sum('outstanding')) }} outstanding</small>
          <em class="ln-meter"><i style="width:{{ $liveLoans->sum('total') > 0 ? round($liveLoans->sum('paid') / $liveLoans->sum('total') * 100) : 0 }}%"></i></em>
          <small>{{ $m($liveLoans->sum('paid')) }} of {{ $m($liveLoans->sum('total')) }} repaid</small>
        </button>
        <button type="button" class="ln-card" data-view="running" data-type="Personal">
          <span><i class="mdi mdi-account-cash-outline"></i> Employee loans</span><b>{{ $m($emp->sum('outstanding')) }}</b>
          <small>{{ $emp->count() }} running · repaid through payroll</small>
        </button>
        <button type="button" class="ln-card" data-view="running" data-type="Business">
          <span><i class="mdi mdi-bank-outline"></i> Bank loans</span><b>{{ $m($bank->sum('outstanding')) }}</b>
          <small>{{ $bank->count() }} running · paid by installment</small>
        </button>
        <button type="button" class="ln-card accent" data-view="month" data-type="">
          <span><i class="mdi mdi-calendar-month-outline"></i> Due this month</span><b>{{ $m($month->sum('month_amount')) }}</b>
          <small>{{ $month->count() }} loan(s) · {{ now()->format('M Y') }}</small>
        </button>
        <button type="button" class="ln-card {{ $late->count() ? 'bad' : '' }}" data-view="late" data-type="">
          <span><i class="mdi mdi-alert-circle-outline"></i> Past due</span><b>{{ $m($late->sum('late_amount')) }}</b>
          <small>{{ $late->count() ? $late->count() . ' loan(s) · ' . $late->sum('late_count') . ' installment(s) before this month' : 'nothing overdue' }}</small>
        </button>
        <button type="button" class="ln-card {{ $drafts->count() ? 'amber' : '' }}" data-view="Draft" data-type="">
          <span><i class="mdi mdi-file-document-edit-outline"></i> Drafts</span><b>{{ $drafts->count() }}</b>
          <small>{{ $drafts->count() ? $m($drafts->sum('total')) . ' waiting for approval' : 'nothing to approve' }}</small>
        </button>
        <button type="button" class="ln-card" data-view="Closed" data-type="">
          <span><i class="mdi mdi-check-decagram-outline"></i> Closed</span><b>{{ $closed->count() }}</b>
          <small>{{ $m($closed->sum('paid')) }} repaid in full</small>
        </button>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="ln-f">
          <input type="search" class="fc" id="lnSearch" placeholder="Search loan no, name…" style="width:220px">
          <select class="fc" id="lnType"><option value="">All types</option><option value="Personal">Personal</option><option value="Business">Business</option></select>
          <select class="fc" id="lnStatus">
            <option value="open">Open (draft + running)</option><option value="running">Running</option><option value="month">Due this month</option><option value="late">Past due</option><option value="">All statuses</option>
            @foreach($loans->pluck('status')->unique()->sort() as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach
          </select>
          <span class="cnt"><b id="lnShown">0</b> shown</span>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="lnTable">
            <thead>
              <tr>
                <th>Loan</th><th>Name</th><th class="n">Principal</th><th class="n">Total</th><th class="n">Paid</th><th class="n">Balance</th>
                <th>Progress</th><th>Status</th><th>Period</th><th>Next EMI</th><th></th>
              </tr>
            </thead>
            <tbody>
              @forelse($loans as $loan)
                @php
                    $pct = (float) $loan->total > 0 ? max(0, min(100, round((float) $loan->paid / (float) $loan->total * 100))) : 0;
                    $name = $who($loan);
                @endphp
                <tr data-type="{{ $loan->loan_type }}" data-status="{{ $loan->status }}" data-live="{{ $isLive($loan) ? 1 : 0 }}" data-open="{{ ($isLive($loan) || $loan->status === 'Draft') ? 1 : 0 }}" data-month="{{ $isLive($loan) && $loan->month_amount > 0 ? 1 : 0 }}" data-late="{{ $isLive($loan) && $loan->late_count > 0 ? 1 : 0 }}"
                    data-text="{{ strtolower($loan->invoice_no . ' ' . $name . ' ' . $loan->narration) }}">
                  <td><a href="{{ route('loan.view', $loan->id) }}"><b>{{ $loan->invoice_no }}</b></a><span class="mz-sub2">{{ $loan->loan_type }}</span></td>
                  <td class="wrap" title="{{ $name }}">{{ $name }}</td>
                  <td class="n">{{ $m($loan->principal) }}</td>
                  <td class="n">{{ $m($loan->total) }}</td>
                  <td class="n">{{ $m($loan->paid) }}</td>
                  <td class="n"><b>{{ $m($loan->outstanding) }}</b></td>
                  <td><span class="ln-bar"><i style="width:{{ $pct }}%"></i></span><span class="ln-pct">{{ $pct }}%</span></td>
                  <td><span class="pill {{ $statusPill($loan->status) }}">{{ $loan->status }}</span></td>
                  <td>{{ sys_date($loan->start_date) }}<span class="mz-sub2">to {{ sys_date($loan->end_date) }}</span></td>
                  <td>@if($isLive($loan) && $loan->next_emi)<span class="{{ $loan->late_count ? 'ln-late' : '' }}">{{ sys_date($loan->next_emi) }}</span>
                      @if($loan->late_count)<span class="mz-sub2 ln-late">{{ $loan->late_count }} past due · {{ $m($loan->late_amount) }}</span>
                      @elseif($loan->month_amount > 0)<span class="mz-sub2">{{ $m($loan->month_amount) }} this month</span>@endif
                    @else<span class="mz-sub2">–</span>@endif</td>
                  <td class="ln-act">
                    <a href="{{ route('loan.view', $loan->id) }}">View</a>
                    @if($loan->status === 'Draft')
                      <a href="{{ route('loan.edit', $loan->id) }}">Edit</a>
                      <a href="{{ route('loan.approve', $loan->id) }}" class="go" title="Review and approve loan">Approve</a>
                      <form action="{{ route('loan.cancel', $loan->id) }}" method="POST" onsubmit="return confirm('Cancel loan {{ $loan->invoice_no }}?');">
                        @csrf
                        <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <button type="submit" class="del">Cancel</button>
                      </form>
                    @endif
                    @if($isLive($loan))
                      <a href="{{ route('loan.installments', $loan->id) }}" class="pri" title="Installments"><i class="mdi mdi-format-list-bulleted"></i> EMIs</a>
                      @if((float) $loan->paid === 0.0)
                        <form action="{{ route('loan.cancel', $loan->id) }}" method="POST"
                              onsubmit="return confirm('Loan {{ $loan->invoice_no }} has no payments yet. Cancel it entirely? This reverses the approval GL posting and stops all its payroll deductions.');">
                          @csrf
                          <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
                          <button type="submit" class="del" title="Nothing paid yet - cancelling reverses the approval posting">Cancel</button>
                        </form>
                      @endif
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="11" class="mz-empty">No loans found</td></tr>
              @endforelse
              <tr id="lnNone" style="display:none"><td colspan="11" class="mz-empty">No loans match the filter</td></tr>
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
  var rows = Array.prototype.slice.call(document.querySelectorAll('#lnTable tbody tr[data-type]'));
  function apply() {
    var q = document.getElementById('lnSearch').value.trim().toLowerCase(),
        t = document.getElementById('lnType').value, s = document.getElementById('lnStatus').value, n = 0;
    rows.forEach(function (r) {
      var ok = (!q || r.dataset.text.indexOf(q) !== -1) && (!t || r.dataset.type === t)
            && (!s || ({ running: r.dataset.live === '1', open: r.dataset.open === '1', month: r.dataset.month === '1', late: r.dataset.late === '1' }[s] ?? r.dataset.status === s));
      r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('lnShown').textContent = n;
    document.getElementById('lnNone').style.display = (rows.length && !n) ? '' : 'none';
    cards.forEach(function (c) { c.classList.toggle('on', c.dataset.view === s && c.dataset.type === t); });
  }
  var cards = Array.prototype.slice.call(document.querySelectorAll('.ln-card'));
  cards.forEach(function (c) {
    c.addEventListener('click', function () {
      var st = document.getElementById('lnStatus'), ty = document.getElementById('lnType');
      if (!Array.prototype.some.call(st.options, function (o) { return o.value === c.dataset.view; })) { st.add(new Option(c.dataset.view, c.dataset.view)); }
      st.value = c.dataset.view; ty.value = c.dataset.type; document.getElementById('lnSearch').value = '';
      apply();
      document.getElementById('lnTable').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
  });
  ['lnSearch', 'lnType', 'lnStatus'].forEach(function (id) {
    var el = document.getElementById(id); el.addEventListener('input', apply); el.addEventListener('change', apply);
  });
  apply();
})();
</script>
@endsection
