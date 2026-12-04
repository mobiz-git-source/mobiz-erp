@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
@php
    $p = $payments;
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $allocs = collect($accountsPaymentAllocation ?? []);
    $cx = (int) $p->status === 0;
    $typeLabel = $p->account_type === 'Customer' ? 'Customer refund' : ($p->account_type ?: 'Payment');
    $expenseTotal = (float) ($p->local_amount ?? 0) + (float) ($p->vat_amount ?? 0) + (float) ($p->round_off ?? 0);
@endphp
<style>
  .ap-doc { color:#3730a3 !important; white-space:nowrap; } .ap-doc:hover { text-decoration:underline; } .ap-doc i { font-size:.8rem; opacity:.6; }
  .pv-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px 18px; padding:14px 16px; }
  .pv-f span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pv-f b { font-size:.9rem; font-weight:600; }
  .pv-nar { padding:0 16px 14px; font-size:.85rem; color:#374151; white-space:pre-line; }
  .pv-nar span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pv-kpis .mz-kpi.grand { background:#eef0ff; border-color:#d9dcfb; } .pv-kpis .mz-kpi.grand b { color:var(--accent); }
  .mz-hero .ap-pill { font-size:.7rem; vertical-align:3px; margin-left:8px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div>
          <h1>{{ $p->voucher_no }} @if($cx)<span class="ap-pill bad">Cancelled</span>@else<span class="ap-pill ok">Confirmed</span>@endif</h1>
          <p>{{ $typeLabel }} · {{ $payee->name ?? $payee->bank_name ?? '—' }} · {{ sys_date($p->in_date) }}</p>
        </div>
        <div class="mz-right">
          @if(!$cx)
            <a href="{{ url('payment-print', $p->id) }}" class="mz-hb" target="_blank"><i class="mdi mdi-printer"></i> Print</a>
            @if($p->payment_type == 'Cheque')<a href="{{ url('cheque-print', $p->id) }}" class="mz-hb" target="_blank"><i class="mdi mdi-credit-card"></i> Cheque print</a>@endif
          @endif
          @include('partials.back-link', ['url' => url('accounts-payment')])
        </div>
      </div>

      <div class="mz-kpis pv-kpis">
        <div class="mz-kpi"><span>{{ $p->is_advance == 1 ? 'Advance' : 'Amount' }}</span><b>{{ $m($p->local_amount) }}</b><small>{{ $p->currency->currency ?? '' }}</small></div>
        @if((float) ($p->vat_amount ?? 0) != 0)<div class="mz-kpi"><span>VAT</span><b>{{ $m($p->vat_amount) }}</b><small>&nbsp;</small></div>@endif
        @if((float) ($p->round_off ?? 0) != 0)<div class="mz-kpi"><span>Round off</span><b>{{ $m($p->round_off) }}</b><small>&nbsp;</small></div>@endif
        @if($p->account_type === 'Expense')<div class="mz-kpi grand"><span>Total</span><b>{{ $m($expenseTotal) }}</b><small>&nbsp;</small></div>@endif
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <div class="mz-card-h"><h3>Details</h3></div>
        <div class="pv-grid">
          <div class="pv-f"><span>Paid to</span><b>{{ $payee->name ?? $payee->bank_name ?? '—' }}</b></div>
          <div class="pv-f"><span>Type</span><b>{{ $typeLabel }}{{ $p->is_advance == 1 ? ' · advance' : '' }}</b></div>
          <div class="pv-f"><span>Date</span><b>{{ sys_date($p->in_date) }}</b></div>
          <div class="pv-f"><span>Mode</span><b>{{ $p->payment_type }}</b></div>
          <div class="pv-f"><span>Bank / cash</span><b>{{ $p->bank->bank_name ?? '—' }}</b></div>
          @if($p->payment_type == 'Cheque')
            <div class="pv-f"><span>Cheque no</span><b>{{ $p->cheque_no ?: '—' }}</b></div>
            <div class="pv-f"><span>Cheque date</span><b>{{ $p->cheque_date ? sys_date($p->cheque_date) : '—' }}</b></div>
            <div class="pv-f"><span>Payee name</span><b>{{ $p->payee_name ?: '—' }}</b></div>
          @endif
          @if(!empty($p->transfer_id))<div class="pv-f"><span>Transfer id</span><b>{{ $p->transfer_id }}</b></div>@endif
        </div>
        @if($p->narration)<div class="pv-nar"><span>Narration</span>{{ $p->narration }}</div>@endif
      </div>

      @if($p->account_type === 'Expense')
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Expense</h3></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th>Description</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Round off</th><th class="n">Total</th></tr></thead>
              <tbody><tr><td class="wrap">{{ $p->narration ?? 'Expense payment' }}</td><td class="n">{{ $m($p->local_amount) }}</td><td class="n">{{ $m($p->vat_amount) }}</td><td class="n">{{ $m($p->round_off) }}</td><td class="n"><b>{{ $m($expenseTotal) }}</b></td></tr></tbody>
            </table>
          </div>
        </div>
      @else
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>{{ $p->is_advance == 1 ? 'Allocated from this advance' : 'Bills paid' }}</h3><small>{{ $allocs->count() }} line{{ $allocs->count() === 1 ? '' : 's' }}</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th class="no">#</th><th>Date</th><th>Reference</th><th>Type</th><th class="n">Amount</th></tr></thead>
              <tbody>
                @php $tot = 0; @endphp
                @forelse($allocs as $a)
                  @php $amt = (float) $a->paid_amount * -1; $tot += $amt; $o = $a->outstanding; @endphp
                  <tr>
                    <td class="no">{{ $loop->iteration }}</td>
                    <td>{{ $o && $o->invoice_date ? sys_date($o->invoice_date) : '—' }}</td>
                    <td>@if(!empty($a->doc_url))<a href="{{ $a->doc_url }}" class="ap-doc" title="Open {{ $o->invoice_no }}"><b>{{ $o->invoice_no }}</b> <i class="mdi mdi-open-in-new"></i></a>@else<b>{{ $o->invoice_no ?? ('Transaction #' . $a->transaction_id) }}</b>@endif</td>
                    <td><span class="ap-pill mute">{{ $o->invoice_type ?? ($p->account_type == 'Employee' ? 'Employee payment' : $p->account_type) }}</span></td>
                    <td class="n">{{ $m($amt) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="mz-empty">{{ $p->is_advance == 1 ? 'Not allocated to any bill yet.' : 'No allocations found for this payment.' }}</td></tr>
                @endforelse
              </tbody>
              @if($allocs->count())
                <tfoot><tr><td colspan="4">{{ $p->is_advance == 1 ? 'Total allocated' : 'Total' }}</td><td class="n">{{ $m($tot) }}</td></tr></tfoot>
              @endif
            </table>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
