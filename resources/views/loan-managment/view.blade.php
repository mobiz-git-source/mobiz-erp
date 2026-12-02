@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $fd = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '–';
    $personal = $loan->loan_type === 'Personal';
    $who = ($personal && $loan->employee) ? $loan->employee->name : ((!$personal && $loan->bank) ? $loan->bank->bank_name : 'N/A');
    $pct = (float) $loan->total > 0 ? max(0, min(100, round((float) $loan->paid / (float) $loan->total * 100))) : 0;
    $today = date('Y-m-d');
    $nextEmi = $loan->emiDetails->first(fn ($e) => in_array($e->status, ['Due', 'Overdue', 'Pending']));
    $pastDue = $loan->emiDetails->filter(fn ($e) => in_array($e->status, ['Due', 'Overdue', 'Pending']) && $e->due_date < $today)->count();
    $live = in_array($loan->status, ['Approved', 'Active']);
    $statusPill = ['Active' => 'ok', 'Approved' => 'due', 'Closed' => 'mute', 'Cancelled' => 'bad', 'Overdue' => 'bad'][$loan->status] ?? 'pend';
    $gl = fn ($a) => $a ? trim(($a->Code ? $a->Code . ' - ' : '') . $a->name) : '–';
    $s = $emiSummary;
@endphp
<style>
  .lv-prog { margin-top:12px; width:100%; }
  .lv-prog .bar { height:8px; border-radius:999px; background:rgba(255,255,255,.22); overflow:hidden; }
  .lv-prog .bar i { display:block; height:100%; border-radius:999px; background:#fff; }
  .lv-prog .lbl { display:flex; justify-content:space-between; font-size:.76rem; margin-top:5px; color:#fff; opacity:.92; }
  .mz-kpi.bad b { color:var(--bad); }
  .lv-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:0; }
  .lv-grid > div { padding:12px 14px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
  .lv-grid h4 { margin:0 0 6px; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .lv-dl { display:grid; grid-template-columns:auto 1fr; gap:3px 12px; margin:0; font-size:.82rem; }
  .lv-dl dt { color:var(--muted); font-weight:500; }
  .lv-dl dd { margin:0; font-weight:600; text-align:right; }
  .lv-note { font-size:.82rem; white-space:pre-wrap; color:#374151; }
  .pill.paid { background:var(--good-soft); color:var(--good); }
  .pill.early { background:#d9f3ec; color:#0d6b54; }
  .pill.skip, .pill.mute { background:#eceef2; color:#4b5563; }
  .pill.over, .pill.bad { background:var(--bad-soft); color:var(--bad); }
  .pill.due { background:#eef0ff; color:var(--accent); }
  .pill.pend { background:var(--amber-soft); color:var(--amber); }
  .lv-late { font-size:.68rem; color:var(--bad); font-weight:600; margin-left:4px; }
  .mz-tbl tr.is-next td { background:#f5f4ff; }
  .mz-tbl tr.is-next td:first-child { box-shadow:inset 3px 0 0 var(--accent); }
  .mz-tbl tr.is-closed td { color:#6b7280; }
  .mz-tbl tfoot tr.bal td { color:var(--accent); font-weight:800; }
  .mz-hb.warn { background:#fbbf24; border-color:#fbbf24; color:#3b2a00 !important; }
  .lv-sec { margin-top:10px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $loan->invoice_no }} &middot; {{ $who }}</h1>
          <p>{{ $loan->loan_type }} loan &middot; {{ $m($loan->principal) }} principal &middot; {{ $s['total'] }} installments{{ $personal ? ' · deducted from payroll' : '' }}
             &middot; <span class="pill {{ $statusPill }}" style="vertical-align:1px">{{ $loan->status }}</span></p>
        </div>
        <div class="mz-right">
          @if($live && empty($readOnly))
            <a href="{{ route('loan.installments', $loan->id) }}" class="mz-hb"><i class="mdi mdi-format-list-bulleted"></i> Installments</a>
            @if($personal)<a href="{{ route('loan.early-settlement', $loan->id) }}" class="mz-hb warn"><i class="mdi mdi-cash-fast"></i> Early settlement</a>@endif
          @endif
          @include('partials.back-link', ['url' => $backUrl ?? route('loan.index')])
        </div>
        <div class="lv-prog">
          <div class="bar"><i style="width:{{ $pct }}%"></i></div>
          <div class="lbl"><span>{{ $m($loan->paid) }} repaid ({{ $pct }}%)</span><span>{{ $m($loan->outstanding) }} outstanding of {{ $m($loan->total) }}</span></div>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Total</span><b>{{ $m($loan->total) }}</b><small>principal {{ $m($loan->principal) }}@if(!$personal) · interest {{ $m($loan->interest) }}@endif</small></div>
        <div class="mz-kpi good"><span>Paid</span><b>{{ $m($loan->paid) }}</b><small>{{ $s['paid'] }} of {{ $s['total'] }} installments @if($s['adjusted']) · {{ $s['adjusted'] }} early settled @endif</small></div>
        <div class="mz-kpi {{ $pastDue ? 'bad' : '' }}"><span>Outstanding</span><b>{{ $m($loan->outstanding) }}</b><small>{{ $s['open'] }} open @if($pastDue) · {{ $pastDue }} past due @endif @if($s['deferred']) · {{ $s['deferred'] }} skipped @endif</small></div>
        <div class="mz-kpi"><span>Next installment</span>
          @if($nextEmi)<b>{{ $m($nextEmi->total_emi) }}</b><small>EMI {{ $nextEmi->emi_no }} · {{ $fd($nextEmi->due_date) }}</small>
          @else<b>&ndash;</b><small>nothing open</small>@endif
        </div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h"><h3>Loan details</h3></div>
        <div class="lv-grid">
          <div>
            <h4>Loan</h4>
            <dl class="lv-dl">
              <dt>Loan ID</dt><dd>{{ $loan->invoice_no }}</dd>
              <dt>Date</dt><dd>{{ $fd($loan->date) }}</dd>
              <dt>Type</dt><dd>{{ $loan->loan_type }}</dd>
              <dt>{{ $personal ? 'Employee' : 'Lender' }}</dt><dd>{{ $who }}</dd>
              <dt>Nature</dt><dd>{{ ucfirst($loan->loan_nature) }}</dd>
            </dl>
          </div>
          <div>
            <h4>Repayment</h4>
            <dl class="lv-dl">
              <dt>Term</dt><dd>{{ $loan->repayment_term }} months</dd>
              <dt>Method</dt><dd>{{ $loan->repayment_method }}</dd>
              <dt>Start</dt><dd>{{ $fd($loan->start_date) }}</dd>
              <dt>End</dt><dd>{{ $fd($loan->end_date) }}</dd>
              <dt>Next EMI</dt><dd>{{ $fd($loan->next_emi) }}</dd>
            </dl>
          </div>
          <div>
            <h4>Accounts</h4>
            <dl class="lv-dl">
              <dt>Loan account</dt><dd>{{ $gl($loan->loanLiabilityAccount) }}</dd>
              @unless($personal)
                <dt>Interest expense</dt><dd>{{ $gl($loan->interestExpenseAccount) }}</dd>
                <dt>Insurance</dt><dd>{{ $gl($loan->insurance) }}</dd>
                <dt>Charges &amp; fee</dt><dd>{{ $m($loan->charges_fee) }}</dd>
                <dt>Insurance premium</dt><dd>{{ $m($s['insurance']) }}</dd>
              @endunless
            </dl>
          </div>
          <div>
            <h4>Narration</h4>
            <div class="lv-note">{{ $loan->narration ?: '–' }}</div>
          </div>
        </div>
      </div>

      @unless($personal)
      <div class="mz-card lv-sec" style="overflow:hidden">
        <div class="mz-card-h"><h3>Charges &amp; fee</h3></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>Charge</th><th>Payment mode</th><th class="n">Amount</th></tr></thead>
            <tbody>
              @forelse($loan->chargefees as $cf)
                <tr><td>{{ $cf->charge->charges_name ?? 'N/A' }}</td><td>{{ $cf->payment_mode }}</td><td class="n">{{ $m($cf->amount) }}</td></tr>
              @empty
                <tr><td colspan="3" class="mz-empty">No charges</td></tr>
              @endforelse
            </tbody>
            @if($loan->chargefees->isNotEmpty())
              <tfoot><tr><td colspan="2">Total</td><td class="n">{{ $m($loan->chargefees->sum('amount')) }}</td></tr></tfoot>
            @endif
          </table>
        </div>
      </div>
      @endunless

      <div class="mz-card lv-sec" style="overflow:hidden">
        <div class="mz-card-h"><h3>Installments</h3><small>Click a reference to see the document trail</small></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead>
              <tr>
                <th>#</th><th>Due date</th><th class="n">Principal</th>
                @unless($personal)<th class="n">Interest</th><th class="n">Insurance</th>@endunless
                <th class="n">EMI</th><th>Status</th><th>Paid on</th><th>Reference</th>
              </tr>
            </thead>
            <tbody>
              @forelse($loan->emiDetails as $emi)
                @php
                    $open = in_array($emi->status, ['Pending', 'Due', 'Overdue']);
                    $late = $open && $emi->due_date < $today;
                    $closedRow = in_array($emi->status, ['Paid', 'Adjusted', 'Deferred']);
                @endphp
                <tr class="{{ $nextEmi && $nextEmi->id === $emi->id ? 'is-next' : '' }} {{ $closedRow ? 'is-closed' : '' }}">
                  <td class="no">{{ $emi->emi_no }}</td>
                  <td>{{ $fd($emi->due_date) }}@include('loan-managment._emi-history', ['emi' => $emi, 'fd' => $fd])</td>
                  <td class="n">{{ $m($emi->principal) }}</td>
                  @unless($personal)<td class="n">{{ $m($emi->interest) }}</td><td class="n">{{ $m($emi->insurance) }}</td>@endunless
                  <td class="n"><b>{{ $m($emi->total_emi) }}</b></td>
                  <td>
                    @switch($emi->status)
                      @case('Paid')<span class="pill paid">Paid</span>@break
                      @case('Adjusted')<span class="pill early" title="Closed by an early settlement receipt">Early settled</span>@break
                      @case('Deferred')<span class="pill skip" title="Skipped / rescheduled - the amount moved to another installment">Skipped</span>@break
                      @case('Overdue')<span class="pill over">Overdue</span>@break
                      @case('Due')<span class="pill due">Due</span>@break
                      @default<span class="pill pend">Pending</span>
                    @endswitch
                    @if($late && $emi->status !== 'Overdue')<span class="lv-late">past due</span>@endif
                  </td>
                  <td>{{ $emi->paid_date ? $fd($emi->paid_date) : '–' }}</td>
                  <td>@if($emi->reference_no)<button type="button" class="ref-link" data-trail="{{ $emi->id }}" title="Open document trail">{{ $emi->reference_no }}</button>@else<span class="mz-sub">–</span>@endif</td>
                </tr>
              @empty
                <tr><td colspan="{{ $personal ? 7 : 9 }}" class="mz-empty">No installments</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr>
                <td colspan="2">Total</td>
                <td class="n">{{ $m($s['principal']) }}</td>
                @unless($personal)<td class="n">{{ $m($s['interest']) }}</td><td class="n">{{ $m($s['insurance']) }}</td>@endunless
                <td class="n">{{ $m($s['amount']) }}</td><td colspan="3"></td>
              </tr>
              <tr>
                <td colspan="2">Paid</td>
                <td class="n">{{ $m($s['paidPrincipal']) }}</td>
                @unless($personal)<td class="n">{{ $m($s['paidInterest']) }}</td><td></td>@endunless
                <td class="n">{{ $m($s['paidAmount']) }}</td><td colspan="3"></td>
              </tr>
              <tr class="bal">
                <td colspan="2">Balance</td>
                <td class="n">{{ $m($s['principal'] - $s['paidPrincipal']) }}</td>
                @unless($personal)<td class="n">{{ $m($s['interest'] - $s['paidInterest']) }}</td><td></td>@endunless
                <td class="n">{{ $m($s['amount'] - $s['paidAmount']) }}</td><td colspan="3"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

@include('loan-managment._trail-drawer')
@endsection
