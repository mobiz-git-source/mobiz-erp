{{-- (2026-11-07) Payslips of one employee, latest first, with remit status.
     Needs $payslip (from payrollMaster_payslips), $payroll, $currencyDecimals. --}}
@php $psDec = (int) ($currencyDecimals ?? 2); @endphp
<style>
  .ps-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.84rem; }
  .ps-tbl th { background:#f5f6fa !important; color:#4b5563 !important; font-size:var(--mz-th-size); font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:.55rem .8rem !important; border-bottom:1px solid #e6e8ef; text-align:left; white-space:nowrap; }
  .ps-tbl td { padding:.5rem .8rem !important; border-bottom:1px solid #f0f1f5; vertical-align:middle; white-space:nowrap; }
  .ps-tbl td.n, .ps-tbl th.n { text-align:right; font-variant-numeric:tabular-nums; }
  .ps-tbl tr:hover td { background:#fafaff; }
  .ps-tbl .no { font-weight:700; color:#4f46c7; }
  .ps-pill { display:inline-block; padding:.15em .65em; border-radius:999px; font-size:.68rem; font-weight:700; }
  .ps-pill.ok { background:#e9f9f2; color:#0d9367; } .ps-pill.warn { background:#fff6e0; color:#a3730a; }
  .ps-pill.info { background:#f0eefb; color:#4f46c7; } .ps-pill.mute { background:#f1f2f4; color:#7c7a92; }
  .ps-sub { display:block; font-size:.7rem; color:#7c7a92; }
  .ps-act a { font-size:.74rem; padding:.2rem .6rem; border-radius:7px; border:1px solid #e7e5f0; color:#1e1b3a; text-decoration:none; margin-left:3px; }
  .ps-act a.pri { background:#4f46c7; border-color:#4f46c7; color:#fff; }
  .ps-act a.warn { background:#fff6e0; border-color:#f3d48a; color:#a3730a; }
</style>
@if($payslip->isEmpty())
  <div class="empty-note" style="color:#7c7a92;font-style:italic;padding:1rem 0">No pay slips found.</div>
@else
  @php
    $tiny = 0.5 / (10 ** $psDec);
    // owed = confirmed and still a balance on his salary payable (remitted, or paid by voucher / cash -> 0)
    $owed = fn ($c) => (int) $c->status === 2 && $c->has_payable && abs((float) $c->balance) > $tiny;
    $unremitted = $payslip->filter(fn ($c) => $owed($c) && !$c->remit);
  @endphp
  @if($unremitted->isNotEmpty())
    <div style="border:1px solid #f3d48a;background:#fffaf0;color:#7a5a06;border-radius:10px;padding:.6rem .9rem;margin-bottom:.8rem;font-size:.82rem">
      <b>{{ $unremitted->count() }} payslip(s) not paid yet:</b> {{ $unremitted->map(fn ($c) => $c->invoice_no . ' (' . number_format($c->balance, $psDec) . ')')->implode(', ') }} —
      remit or settle each one from <a href="{{ route('payroll-calculation.index') }}">Payroll Calculation</a>.
    </div>
  @endif
  <div class="table-responsive">
    <table class="ps-tbl">
      <thead><tr><th>Payroll</th><th>Type</th><th>Period</th><th>Date</th><th class="n">Net pay</th><th>Remit</th><th></th></tr></thead>
      <tbody>
      @foreach($payslip as $calc)
        <tr>
          <td class="no">{{ $calc->invoice_no }}</td>
          <td><span class="ps-pill {{ $calc->type === 'Leave Approval' ? 'info' : 'mute' }}">{{ $calc->kind }}</span></td>
          <td>{{ $calc->month }} {{ $calc->year }}</td>
          <td>{{ $calc->in_date ? sys_date($calc->in_date) : '—' }}</td>
          <td class="n"><b>{{ number_format($calc->net, $psDec) }}</b></td>
          <td>
            @if((int) $calc->status !== 2)
              <span class="ps-pill warn">Not confirmed</span>
            @elseif($calc->remit)
              <span class="ps-pill ok">Remitted</span>
              <span class="ps-sub">{{ $calc->remit->remit_invoice_no }}@if($calc->remit->remit_date) · {{ sys_date($calc->remit->remit_date) }}@endif @if((float) $calc->remit->cash_amount > 0) · cash {{ number_format($calc->remit->cash_amount, $psDec) }}@endif
                @if($owed($calc)) · <b style="color:#a3730a">balance {{ number_format($calc->balance, $psDec) }}</b>@endif</span>
            @elseif(!$calc->has_payable)
              <span class="ps-pill mute">—</span><span class="ps-sub">no salary payable recorded</span>
            @elseif(!$owed($calc))
              <span class="ps-pill ok">Paid</span><span class="ps-sub">by payment voucher / cash</span>
            @else
              <span class="ps-pill warn">Not paid</span><span class="ps-sub">balance {{ number_format($calc->balance, $psDec) }}</span>
            @endif
          </td>
          <td class="ps-act" style="text-align:right">
            <a class="pri" href="{{ route('payroll.payslip.detail', ['id' => $calc->id, 'employee_name' => $payroll->id]) }}">Detail</a>
            <a href="{{ route('payroll.payslip.print', ['id' => $calc->id, 'employee_name' => $payroll->id]) }}" target="_blank">Print</a>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
@endif
