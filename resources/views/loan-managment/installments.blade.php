@extends('layouts.layout')
@section('content')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $fd = fn ($d) => \Carbon\Carbon::parse($d)->format('d M Y');
    $personal = $loan->loan_type === 'Personal';
    $who = ($personal && $loan->employee) ? $loan->employee->name : ((!$personal && $loan->bank) ? $loan->bank->bank_name : $loan->borrower_lender);
    $pct = (float) $loan->total > 0 ? max(0, min(100, round((float) $loan->paid / (float) $loan->total * 100))) : 0;
    $nextEmi = $loan->emiDetails->first(fn ($e) => in_array($e->status, ['Due', 'Overdue', 'Pending']));
    $today = date('Y-m-d');
    $overdueCount = $loan->emiDetails->filter(fn ($e) => in_array($e->status, ['Due', 'Overdue', 'Pending']) && $e->due_date < $today)->count();
    $cols = $personal ? 8 : 10;
@endphp
<style>
    .main-panel.li-panel { flex: 1 1 auto; width: auto !important; min-width: 0; }
    .li-panel > .content-wrapper { padding: 10px !important; background: #f4f5fa !important; }
    .li { --ink:#111827; --muted:var(--mz-muted); --line:#e8eaf0; --soft:#f6f7fb; --accent:var(--mz-accent);
          --good:#12805c; --good-soft:#e6f6ef; --bad:#c2362f; --bad-soft:#fdecec; --amber:#a86b0f; --amber-soft:#fff4dd; --sky:#0e7fb8; --sky-soft:#e6f4fb;
          width:100%; color:var(--ink); font-variant-numeric:tabular-nums; }
    .li *, .li *::before, .li *::after { box-sizing:border-box; }
    .li a { text-decoration:none; }
    .li-hero { border-radius:14px; padding:16px 20px; margin-bottom:10px; color:#fff;
               background: radial-gradient(120% 140% at 100% 0%, #8b7cff 0%, rgba(139,124,255,0) 55%), linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #6d5dfc 100%); }
    .li-hero .row1 { display:flex; flex-wrap:wrap; gap:10px 16px; align-items:center; justify-content:space-between; }
    .li-hero h1 { margin:0; font-size:1.3rem; font-weight:700; color:#fff !important; }
    .li-hero p { margin:3px 0 0; font-size:.84rem; color:#fff !important; opacity:.9; }
    .li-hb { display:inline-flex; align-items:center; gap:6px; height:34px; padding:0 13px; border-radius:10px; font-size:.8rem; font-weight:600;
             background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.3); color:#fff !important; }
    .li-hb:hover { background:rgba(255,255,255,.24); }
    .li-hb.warn { background:#fbbf24; border-color:#fbbf24; color:#3b2a00 !important; }
    .li-prog { margin-top:14px; }
    .li-prog .bar { height:8px; border-radius:999px; background:rgba(255,255,255,.22); overflow:hidden; }
    .li-prog .bar i { display:block; height:100%; border-radius:999px; background:#fff; }
    .li-prog .lbl { display:flex; justify-content:space-between; font-size:.76rem; margin-top:5px; opacity:.92; }
    .li-kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:10px; margin-bottom:10px; }
    .li-kpi { background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 13px; }
    .li-kpi span { display:block; font-size:.68rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
    .li-kpi b { display:block; font-size:1.15rem; margin-top:2px; }
    .li-kpi small { color:var(--muted); font-size:.74rem; }
    .li-kpi.bad b { color:var(--bad); } .li-kpi.good b { color:var(--good); }
    .li-card { background:#fff; border:1px solid var(--line); border-radius:14px; overflow:hidden; }
    .li-card-h { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:10px 14px; border-bottom:1px solid var(--line); }
    .li-card-h h3 { margin:0; font-size:.92rem; font-weight:700; }
    .li-card-h small { color:var(--muted); font-size:.74rem; }
    .li-scroll { overflow-x:auto; }
    .li-tbl { width:100%; border-collapse:collapse; font-size:.82rem; }
    .li-tbl th { text-align:left; font-size:var(--mz-th-size); letter-spacing:.05em; text-transform:uppercase; color:var(--mz-th-color); font-weight:700;
                 padding:7px 10px; border-bottom:1px solid var(--line); background:var(--soft); white-space:nowrap; position:sticky; top:0; }
    .li-tbl td { padding:5px 10px; line-height:1.35; border-bottom:1px solid #f1f2f6; vertical-align:middle; white-space:nowrap; }
    .li-tbl tbody tr:hover td { background:#fafaff; }
    .li-tbl tr.is-next td { background:#f5f4ff; }
    .li-tbl tr.is-next td:first-child { box-shadow: inset 3px 0 0 var(--accent); }
    .li-tbl tr.is-closed td { color:#6b7280; }
    .li-tbl .n { text-align:right; }
    .li-tbl .no { font-weight:700; color:var(--muted); width:46px; }
    .li-tbl tfoot td { font-weight:700; background:#fafbff; border-top:1px solid var(--line); border-bottom:none; padding:6px 10px; }
    .li-tbl tfoot tr.bal td { color:var(--accent); font-weight:800; }
    .pill { display:inline-block; font-size:.68rem; font-weight:700; padding:2px 9px; border-radius:999px; white-space:nowrap; line-height:1.5; }
    .pill.paid { background:var(--good-soft); color:var(--good); }
    .pill.early { background:#d9f3ec; color:#0d6b54; }
    .pill.skip { background:#eceef2; color:#4b5563; }
    .pill.over { background:var(--bad-soft); color:var(--bad); }
    .pill.due { background:#eef0ff; color:var(--accent); }
    .pill.pend { background:var(--amber-soft); color:var(--amber); }
    .li-late { font-size:.68rem; color:var(--bad); font-weight:600; margin-left:4px; }
    .li-act { display:inline-flex; gap:6px; align-items:center; }
    .li-btn { display:inline-flex; align-items:center; height:24px; padding:0 9px; border-radius:7px; font-size:.72rem; font-weight:600; border:1px solid #e3e7ef; background:#fff; color:#334155 !important; }
    .li-btn:hover { border-color:#c9cdf8; color:var(--accent) !important; }
    .li-btn.ok { background:#12805c; border-color:#12805c; color:#fff !important; }
    .li-muted { color:var(--muted); font-size:.74rem; }
    .li-alert { border-radius:10px; padding:9px 14px; font-size:.84rem; margin-bottom:10px; border:1px solid; }
    .li-alert.err { background:var(--bad-soft); border-color:#f6d0d0; color:var(--bad); }
    .li-alert.ok { background:var(--good-soft); border-color:#c8ecda; color:var(--good); }
</style>

<div class="main-panel li-panel">
  <div class="content-wrapper">
    <div class="li">
      <div class="li-hero">
        <div class="row1">
          <div>
            <h1>{{ $loan->invoice_no }} &middot; {{ $who }}</h1>
            <p>{{ $loan->loan_type }} loan &middot; {{ $m($loan->principal) }} principal &middot; {{ $totalEmis }} installments{{ $personal ? ' · deducted from payroll' : '' }} &middot; status {{ $loan->status }}</p>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            @if(in_array($loan->status, ['Approved', 'Active']) && $personal)
              <a href="{{ route('loan.early-settlement', $loan->id) }}" class="li-hb warn"><i class="mdi mdi-cash-fast"></i> Early settlement</a>
            @endif
            <a href="{{ route('loan.index') }}" class="li-hb"><i class="mdi mdi-arrow-left"></i> Back to loans</a>
          </div>
        </div>
        <div class="li-prog">
          <div class="bar"><i style="width:{{ $pct }}%"></i></div>
          <div class="lbl"><span>{{ $m($loan->paid) }} repaid ({{ $pct }}%)</span><span>{{ $m($loan->outstanding) }} outstanding of {{ $m($loan->total) }}</span></div>
        </div>
      </div>

      @if(session('success'))<div class="li-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="li-alert err">{{ session('error') }}</div>@endif

      <div class="li-kpis">
        <div class="li-kpi"><span>Total</span><b>{{ $m($loan->total) }}</b><small>principal {{ $m($totalPrincipal) }}@if(!$personal) · interest {{ $m($totalInterest) }}@endif</small></div>
        <div class="li-kpi good"><span>Paid</span><b>{{ $m($loan->paid) }}</b><small>{{ $paidEmis }} of {{ $totalEmis }} installments @if(($adjustedEmis ?? 0) > 0) · {{ $adjustedEmis }} early settled @endif</small></div>
        <div class="li-kpi {{ $overdueCount ? 'bad' : '' }}"><span>Outstanding</span><b>{{ $m($loan->outstanding) }}</b><small>{{ $pendingEmis }} open @if($overdueCount) · {{ $overdueCount }} past due @endif @if(($deferredEmis ?? 0) > 0) · {{ $deferredEmis }} skipped @endif</small></div>
        <div class="li-kpi"><span>Next installment</span>
          @if($nextEmi)<b>{{ $m($nextEmi->total_emi) }}</b><small>EMI {{ $nextEmi->emi_no }} · {{ $fd($nextEmi->due_date) }}</small>
          @else<b>&ndash;</b><small>nothing open</small>@endif
        </div>
      </div>

      <div class="li-card">
        <div class="li-card-h"><h3>Installments</h3><small>Click a reference to see the document trail</small></div>
        <div class="li-scroll">
          <table class="li-tbl">
            <thead>
              <tr>
                <th>#</th><th>Due date</th><th class="n">Principal</th>
                @if(!$personal)<th class="n">Interest</th><th class="n">Insurance</th>@endif
                <th class="n">EMI</th><th>Status</th><th>Paid on</th><th>Reference</th><th>Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse($loan->emiDetails as $emi)
                @php
                    $open = in_array($emi->status, ['Pending', 'Due', 'Overdue']);
                    $late = $open && $emi->due_date < $today;
                    $closed = in_array($emi->status, ['Paid', 'Adjusted', 'Deferred']);
                @endphp
                <tr class="{{ $nextEmi && $nextEmi->id === $emi->id ? 'is-next' : '' }} {{ $closed ? 'is-closed' : '' }}">
                  <td class="no">{{ $emi->emi_no }}</td>
                  <td>{{ $fd($emi->due_date) }}@include('loan-managment._emi-history', ['emi' => $emi, 'fd' => $fd])</td>
                  <td class="n">{{ $m($emi->principal) }}</td>
                  @if(!$personal)<td class="n">{{ $m($emi->interest) }}</td><td class="n">{{ $m($emi->insurance) }}</td>@endif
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
                    @if($late && $emi->status !== 'Overdue')<span class="li-late">past due</span>@endif
                  </td>
                  <td>{{ $emi->paid_date ? $fd($emi->paid_date) : '–' }}</td>
                  <td>@if($emi->reference_no)<button type="button" class="ref-link" data-trail="{{ $emi->id }}" title="Open document trail">{{ $emi->reference_no }}</button>@else<span class="li-muted">–</span>@endif</td>
                  <td>
                    @if($open && !$personal)
                      <a href="{{ route('loan.pay-installment', $emi->id) }}" class="li-btn ok">Pay</a>
                    @elseif($open && $personal)
                      <span class="li-act"><span class="li-muted" title="Deducted automatically from payroll">via payroll</span>
                        <a href="{{ route('loan.skip-installment', $emi->id) }}" class="li-btn" title="Skip or reschedule this installment">Skip</a></span>
                    @else
                      <span class="li-muted">–</span>
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="{{ $cols }}" style="text-align:center;padding:20px" class="li-muted">No installments found</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr>
                <td colspan="2">Total</td>
                <td class="n">{{ $m($totalPrincipal) }}</td>
                @if(!$personal)<td class="n">{{ $m($totalInterest) }}</td><td class="n">{{ $m($loan->emiDetails->sum('insurance')) }}</td>@endif
                <td class="n">{{ $m($totalAmount) }}</td><td colspan="4"></td>
              </tr>
              <tr>
                <td colspan="2">Paid</td>
                <td class="n">{{ $m($paidPrincipal) }}</td>
                @if(!$personal)<td class="n">{{ $m($paidInterest) }}</td><td class="n">{{ $m($loan->emiDetails->whereIn('status', ['Paid', 'Adjusted'])->sum('insurance')) }}</td>@endif
                <td class="n">{{ $m($paidAmount) }}</td><td colspan="4"></td>
              </tr>
              <tr class="bal">
                <td colspan="2">Balance</td>
                <td class="n">{{ $m($totalPrincipal - $paidPrincipal) }}</td>
                @if(!$personal)<td class="n">{{ $m($totalInterest - $paidInterest) }}</td><td></td>@endif
                <td class="n">{{ $m($totalAmount - $paidAmount) }}</td><td colspan="4"></td>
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