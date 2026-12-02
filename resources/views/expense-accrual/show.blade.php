@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $m = fn ($v) => number_format((float) $v, $dec);
  $pc = ['Open' => 'open', 'Part paid' => 'part', 'Settled' => 'ok', 'Cancelled' => 'cancel'][$a->status] ?? '';
  $canPay = in_array($a->status, ['Open', 'Part paid'], true);
  $hasPosted = $settlements->where('status', 'Posted')->isNotEmpty();
@endphp
<style>
  .ea-top { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; flex-wrap:wrap; }
  .ea-top h1 { margin:0; font-size:1.25rem; font-weight:700; color:var(--ink); }
  .ea-top p { margin:3px 0 0; font-size:.82rem; color:var(--muted); }
  .ea-info { display:grid; grid-template-columns:repeat(auto-fill, minmax(180px, 1fr)); gap:12px 16px; padding:14px 16px; }
  .ea-info span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .ea-info b { font-size:.9rem; font-weight:600; }
  .ea-grid2 { display:grid; grid-template-columns:minmax(0, 2fr) minmax(280px, 1fr); gap:10px; }
  @media (max-width:1000px) { .ea-grid2 { grid-template-columns:1fr; } }
  .mz .fc { width:100%; height:36px; border-radius:10px; border:1px solid #e3e7ef; font-size:.84rem; background:#fff; padding:0 10px; }
  .mz label.l { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin:8px 0 4px; }
  .pill.open { background:var(--amber-soft); color:var(--amber); } .pill.part { background:#eef0ff; color:var(--accent); }
  tr.rev td { color:#9ca3af; text-decoration:line-through; } tr.rev td.keep { text-decoration:none; }
  @media print {
    .sidebar, .navbar, nav, .ea-noprint, .mz-alert { display:none !important; }
    .main-panel.mz-panel { width:100% !important; } .mz-panel > .content-wrapper { background:#fff !important; padding:0 !important; }
    .mz-card { border:1px solid #ccc; box-shadow:none; break-inside:avoid; }
  }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-card" style="padding:14px 16px;margin-bottom:10px">
        <div class="ea-top">
          <div>
            <h1>{{ $a->voucher_no }} <span class="pill {{ $pc }}" style="vertical-align:middle;margin-left:6px">{{ $a->status }}</span></h1>
            <p>{{ $a->narration }}</p>
          </div>
          <div style="margin-left:auto;display:flex;gap:8px;align-items:center" class="ea-noprint">
            <a class="mz-btn" href="{{ route('expense-accrual.print', $a->id) }}" target="_blank"><i class="mdi mdi-printer"></i> Print</a>
            @include('partials.back-link', ['url' => route('expense-accrual.index')])
          </div>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif
      @if ($errors->any())<div class="mz-alert err">{{ $errors->first() }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Amount</span><b>{{ $m($a->total) }}</b></div>
        <div class="mz-kpi good"><span>Paid</span><b>{{ $m($a->settled) }}</b></div>
        <div class="mz-kpi {{ $canPay ? 'amber' : '' }}"><span>Open</span><b>{{ $a->status === 'Cancelled' ? '–' : $m($open) }}</b></div>
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <div class="ea-info">
          <div><span>Date</span><b>{{ sys_date($a->voucher_date) }}</b></div>
          <div><span>For month</span><b>{{ $a->period_month ? \Carbon\Carbon::parse($a->period_month)->format('F Y') : '–' }}</b></div>
          <div><span>Payable account</span><b>{{ $payableName }}</b></div>
          <div><span>Owed to</span><b>{{ $a->party_name ?: '–' }}</b></div>
          <div><span>Reference</span><b>{{ $a->reference ?: '–' }}</b></div>
          <div><span>Created by</span><b>{{ $userName }}</b></div>
          @if($a->status === 'Cancelled')<div style="grid-column:1/-1"><span>Cancelled</span><b>{{ sys_date($a->cancelled_at) }} · {{ $a->cancel_reason }}</b></div>@endif
        </div>
      </div>

      <div class="ea-grid2">
        <div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
            <div class="mz-card-h"><h3>Expenses</h3></div>
            <table class="mz-tbl">
              <thead><tr><th>#</th><th>Expense</th><th>Posted to (GL)</th><th>Description</th><th class="n">Amount</th></tr></thead>
              <tbody>@foreach($lines as $i => $l)<tr><td class="no">{{ $i + 1 }}</td><td>{{ $l->item_name ?: '–' }}</td><td>{{ $l->account_code ? $l->account_code . ' – ' : '' }}{{ $l->account_name }}</td><td class="wrap">{{ $l->description ?: '–' }}</td><td class="n">{{ $m($l->amount) }}</td></tr>@endforeach</tbody>
              <tfoot><tr><td colspan="4">Total</td><td class="n">{{ $m($a->total) }}</td></tr></tfoot>
            </table>
          </div>

          <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
            <div class="mz-card-h"><h3>Payments</h3><small>{{ $settlements->where('status', 'Posted')->count() }} posted</small></div>
            <table class="mz-tbl">
              <thead><tr><th>Voucher</th><th>Date</th><th>Bank / cash</th><th>Reference</th><th class="n">Amount</th><th>By</th><th class="ea-noprint"></th></tr></thead>
              <tbody>
              @forelse($settlements as $s)
                <tr class="{{ $s->status === 'Reversed' ? 'rev' : '' }}">
                  @php $bn = $s->batch_no ?? null; $inBatch = $bn ? (int) ($batchSizes[$bn] ?? 1) : 0; @endphp
                  <td><b>{{ $s->voucher_no }}</b>@if($bn)<div class="mz-sub" title="Paid together with other accruals in one bank payment">{{ $bn }}{{ $inBatch > 1 ? ' · ' . $inBatch . ' vouchers' : '' }}</div>@endif</td><td>{{ sys_date($s->pay_date) }}</td><td>{{ $s->bank_name }}</td><td>{{ $s->reference ?: '–' }}</td>
                  <td class="n">{{ $m($s->amount) }}</td><td>{{ $s->user_name }}</td>
                  <td class="keep ea-noprint">
                    @if($s->status === 'Posted')
                      <form method="POST" action="{{ route('expense-accrual.settlement.reverse', [$a->id, $s->id]) }}" style="display:flex;gap:6px" onsubmit="return confirm('{{ $inBatch > 1 ? 'This was one payment for ' . $inBatch . ' vouchers (' . $bn . '). Reversing it reverses all of them. Continue?' : 'Reverse payment ' . $s->voucher_no . '?' }}');">
                        @csrf
                        <input type="text" name="reason" class="fc" placeholder="Reason" required minlength="3" style="height:26px;width:130px;font-size:.74rem">
                        <button class="mz-btn del">Reverse</button>
                      </form>
                    @else
                      <span class="pill cancel" title="{{ $s->reverse_reason }}">Reversed</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="mz-empty">No payments yet.</td></tr>
              @endforelse
              </tbody>
            </table>
          </div>

          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>Accounting entries</h3></div>
            <table class="mz-tbl">
              <thead><tr><th>Date</th><th>Reference</th><th>Type</th><th>Account</th><th class="n">Debit</th><th class="n">Credit</th></tr></thead>
              <tbody>@foreach($gl as $g)<tr><td>{{ sys_date($g->date) }}</td><td>{{ $g->reference_no }}</td><td>{{ $g->transaction_type }}</td><td>{{ $g->account_name }}</td><td class="n">{{ (float) $g->dr ? $m($g->dr) : '' }}</td><td class="n">{{ (float) $g->cr ? $m($g->cr) : '' }}</td></tr>@endforeach</tbody>
            </table>
          </div>
        </div>

        <div class="ea-noprint">
          @if($canPay)
            <form method="POST" action="{{ route('expense-accrual.settle', $a->id) }}" class="mz-card" style="padding:14px;margin-bottom:10px" onsubmit="var b=this.querySelector('button');setTimeout(function(){b.disabled=true;},0);">
              @csrf
              <h3 style="margin:0 0 4px;font-size:.92rem;font-weight:700">Record payment</h3>
              <div class="mz-sub">Posts Dr {{ $payableName }}, Cr the bank.</div>
              <label class="l">Date</label><input type="date" class="fc" name="pay_date" value="{{ old('pay_date', date('Y-m-d')) }}" min="{{ \Carbon\Carbon::parse($a->voucher_date)->toDateString() }}" required>
              <label class="l">Paid from</label>
              <select class="fc" name="bank_id" required><option value="">Choose bank / cash</option>@foreach($banks as $b)<option value="{{ $b->id }}" {{ (string) old('bank_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->bank_name }}</option>@endforeach</select>
              <label class="l">Amount (open {{ $m($open) }})</label><input type="number" class="fc" style="text-align:right" name="amount" value="{{ old('amount', number_format($open, $dec, '.', '')) }}" step="{{ 1 / (10 ** $dec) }}" min="0" max="{{ $open }}" required>
              <label class="l">Reference</label><input type="text" class="fc" name="reference" value="{{ old('reference') }}" maxlength="100" placeholder="Cheque / transfer no">
              <label class="l">Narration</label><input type="text" class="fc" name="narration" value="{{ old('narration') }}" maxlength="255" placeholder="Payment of {{ $a->voucher_no }}">
              <button class="mz-btn" style="margin-top:12px;height:36px;background:var(--accent);border-color:var(--accent);color:#fff !important;width:100%;justify-content:center">Post payment</button>
            </form>
          @endif

          @if($a->status !== 'Cancelled')
            <form method="POST" action="{{ route('expense-accrual.cancel', $a->id) }}" class="mz-card" style="padding:14px" onsubmit="return confirm('Cancel {{ $a->voucher_no }}? Its entries are reversed on the cancel date.');">
              @csrf
              <h3 style="margin:0 0 4px;font-size:.92rem;font-weight:700">Cancel accrual</h3>
              @if($hasPosted)
                <div class="mz-sub">Reverse its payments first.</div>
              @else
                <div class="mz-sub">Reverses the expense and the payable on the date below.</div>
                <label class="l">Cancel date</label><input type="date" class="fc" name="cancel_date" value="{{ \Carbon\Carbon::parse($a->voucher_date)->toDateString() }}" min="{{ \Carbon\Carbon::parse($a->voucher_date)->toDateString() }}" required>
                <label class="l">Reason</label><input type="text" class="fc" name="reason" required minlength="3" maxlength="255">
                <button class="mz-btn del" style="margin-top:12px;height:36px;width:100%;justify-content:center">Cancel accrual</button>
              @endif
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
