@extends('layouts.layout')
@section('content')
{{-- (2026-11-20) One sales invoice, read-only (MobizErpController::sales_invoiceDetailPage): header, lines, totals.
     Opened from invoice-view/{id} (dashboard, notifications, recalls ...) and from the sales report's View. --}}
@include('partials.mz-style')
@php
  $f = fn ($v) => number_format((float) $v, $dec);
  $c = $customer;
  $isCash = strtoupper((string) $inv->bill_mode) === 'CASH';
  $printable = !in_array((int) $inv->status, [0, 5], true);
  $sum = fn ($col) => $lines->sum(fn ($l) => (float) ($l->$col ?? 0));
  $lineDisc = $lines->contains(fn ($l) => (float) $l->prodiscount != 0);   // line discounts are not used today; shown only if a line has one
@endphp
<style>
  .iv-head { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:0; border:1px solid var(--line); border-radius:12px; overflow:hidden; margin-bottom:14px; background:#fff; }
  .iv-head > div { padding:10px 14px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); min-width:0; }
  .iv-head span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--mz-label-color); margin-bottom:2px; }
  .iv-head b { display:block; font-size:.92rem; color:var(--mz-ink); font-weight:600; overflow-wrap:anywhere; }
  .iv-head small { color:var(--mz-muted); font-size:.76rem; }
  .iv-cust { grid-column:span 2; border-left:4px solid var(--mz-accent); }
  .iv-cust b { font-size:1.02rem; font-weight:700; }
  @media (max-width:640px) { .iv-cust { grid-column:span 1; } }
  .iv-lines { border:1px solid var(--line); border-radius:12px; overflow:auto; background:#fff; }
  .iv-lines table { width:100%; border-collapse:collapse; font-size:.84rem; }
  .iv-lines th { background:var(--mz-th-bg); color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:700; letter-spacing:.05em; text-transform:uppercase;
                 padding:9px 10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .iv-lines td { padding:8px 10px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
  .iv-lines .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .iv-lines tfoot td { background:var(--mz-soft); font-weight:700; border-top:1px solid var(--line); border-bottom:0; }
  .iv-lines .code { color:var(--mz-muted); font-size:.74rem; }
  .iv-lines .desc { color:#4b5563; font-size:.78rem; margin-top:2px; white-space:pre-line; }
  .iv-foot { display:grid; grid-template-columns:1fr minmax(260px, 360px); gap:14px; margin-top:14px; align-items:start; }
  @media (max-width:760px) { .iv-foot { grid-template-columns:1fr; } }
  .iv-note { border:1px solid var(--line); border-radius:12px; padding:10px 14px; background:#fff; font-size:.84rem; }
  .iv-note span { display:block; font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--mz-label-color); margin-bottom:3px; }
  .iv-tot { border:1px solid var(--line); border-radius:12px; background:#fff; overflow:hidden; }
  .iv-tot div { display:flex; justify-content:space-between; gap:12px; padding:7px 14px; font-size:.86rem; font-variant-numeric:tabular-nums; }
  .iv-tot div span { color:var(--mz-muted); }
  .iv-tot .grand { background:var(--mz-soft); border-top:1px solid var(--line); font-size:1.05rem; font-weight:800; }
  .iv-tot .grand span { color:var(--mz-ink); }
  .iv-tot .open b { color:var(--mz-bad); } .iv-tot .settled b { color:var(--mz-good); }
  .iv-pill { display:inline-block; padding:3px 10px; border-radius:999px; font-weight:700; white-space:nowrap; }
  .iv-pill.ok { background:var(--mz-good-soft); color:var(--mz-good); } .iv-pill.bad { background:var(--mz-bad-soft); color:var(--mz-bad); }
  .iv-pill.warn { background:var(--mz-amber-soft); color:var(--mz-amber); } .iv-pill.mute { background:var(--mz-neutral-soft); color:var(--mz-neutral); }
  .iv-act { display:inline-flex; gap:8px; flex-wrap:wrap; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Invoice {{ $inv->invoice_no }} <span class="iv-pill {{ $status[1] }}" style="vertical-align:middle;font-size:.72rem">{{ $status[0] }}</span></h1>
          <p>{{ sys_date($inv->in_date) }}@if($inv->in_time) · {{ substr($inv->in_time, 0, 5) }}@endif · {{ $isCash ? 'Cash sale' : 'Credit sale' }}</p>
        </div>
        <div class="mz-right iv-act">
          @if($printable)
            <a href="{{ url('vanrsale/' . $inv->id . '/print_logo?record_type=invoice') }}" target="_blank" class="mz-hb"><i class="mdi mdi-printer"></i> Print</a>
            <a href="{{ url('vanrsale/' . $inv->id . '/print_without_logo?record_type=invoice') }}" target="_blank" class="mz-hb"><i class="mdi mdi-printer-outline"></i> Print without logo</a>
          @endif
          @include('partials.back-link', ['url' => url()->previous() !== url()->current() ? url()->previous() : url('vansale-report')])
        </div>
      </div>

      <div class="mz-card" style="padding:16px 18px">
        <div class="iv-head">
          <div class="iv-cust"><span>{{ !$c && $employee ? 'Sale to employee' : 'Customer' }}</span><b>{{ $c->name ?? ($employee ?: '—') }}</b>
            <small>{{ collect([$c->code ?? null, !empty($c->trn) ? 'TRN ' . $c->trn : null, $c->contact_number ?? null])->filter()->implode(' · ') }}</small></div>
          <div><span>Invoice date</span><b>{{ sys_date($inv->in_date) }}</b>@if($inv->in_time)<small>{{ substr($inv->in_time, 0, 5) }}</small>@endif</div>
          <div><span>Payment</span><b>{{ $isCash ? 'Cash' : 'Credit' }}@if(!empty($inv->cash_card)) · {{ ucfirst(strtolower($inv->cash_card)) }}@endif</b>@if(!$isCash && (int) ($c->credit_days ?? 0) > 0)<small>{{ (int) $c->credit_days }} days credit</small>@endif</div>
          <div><span>Salesman</span><b>{{ $salesman ?: '—' }}</b></div>
          @if($van)<div><span>Van</span><b>{{ $van }}</b></div>@endif
          @if($warehouse)<div><span>Warehouse</span><b>{{ $warehouse }}</b></div>@endif
          @if(!empty($inv->delivery_no))<div><span>Delivery / LPO</span><b>{{ $inv->delivery_no }}</b></div>@endif
          @if(!empty($receiptNo))<div><span>Receipt</span><b>{{ $receiptNo }}</b></div>@endif
          @if((float) ($inv->amount_paid ?? 0) != 0)<div><span>Paid at the counter</span><b>{{ $f($inv->amount_paid) }}</b></div>@endif
          @if((float) ($inv->bank_charge ?? 0) != 0)<div><span>Bank charge</span><b>{{ $f($inv->bank_charge) }}</b></div>@endif
          @if(!empty($inv->bank_reference))<div><span>Payment reference</span><b>{{ $inv->bank_reference }}</b></div>@endif
          @if(!empty($c->address))<div style="grid-column:span 2"><span>Address</span><b style="font-weight:500">{{ $c->address }}</b></div>@endif
        </div>

        <div class="iv-lines">
          <table>
            <thead><tr>
              <th style="width:40px">#</th><th>Product</th><th>Type</th><th>Unit</th>
              <th class="n">Qty</th><th class="n">Rate</th>@if($lineDisc)<th class="n">Discount</th>@endif<th class="n">Taxable</th><th class="n">VAT</th><th class="n">Amount</th>
            </tr></thead>
            <tbody>
              @forelse($lines as $i => $l)
                @php $p = $products[$l->item_id] ?? null; @endphp
                <tr>
                  <td>{{ $i + 1 }}</td>
                  <td>{{ $p->name ?? ('Product #' . $l->item_id) }}@if(!empty($p->code))<div class="code">{{ $p->code }}</div>@endif
                    @if(!empty($l->product_description))<div class="desc">{{ $l->product_description }}</div>@endif</td>
                  <td>{{ $types[$l->product_type] ?? ($l->product_type ?: '—') }}</td>
                  <td>{{ $units[$l->unit] ?? ($l->unit ?: '—') }}</td>
                  <td class="n">{{ rtrim(rtrim(number_format((float) $l->quantity, 3), '0'), '.') }}</td>
                  <td class="n">{{ $f($l->mrp) }}</td>
                  @if($lineDisc)<td class="n">{{ (float) $l->prodiscount != 0 ? $f($l->prodiscount) : '' }}</td>@endif
                  <td class="n">{{ $f($l->taxable) }}</td>
                  <td class="n">{{ $f($l->tax_amt) }}</td>
                  <td class="n"><b>{{ $f($l->amount) }}</b></td>
                </tr>
              @empty
                <tr><td colspan="{{ $lineDisc ? 10 : 9 }}" style="text-align:center;color:var(--mz-muted);padding:18px">No lines on this invoice.</td></tr>
              @endforelse
            </tbody>
            @if($lines->count())
              <tfoot><tr>
                <td colspan="4">{{ $lines->count() }} {{ $lines->count() === 1 ? 'line' : 'lines' }}</td>
                <td class="n">{{ rtrim(rtrim(number_format($sum('quantity'), 3), '0'), '.') }}</td><td></td>
                @if($lineDisc)<td class="n">{{ $f($sum('prodiscount')) }}</td>@endif
                <td class="n">{{ $f($sum('taxable')) }}</td><td class="n">{{ $f($sum('tax_amt')) }}</td><td class="n">{{ $f($sum('amount')) }}</td>
              </tr></tfoot>
            @endif
          </table>
        </div>

        <div class="iv-foot">
          <div>
            @if(!empty($inv->narration))<div class="iv-note"><span>Narration</span>{{ $inv->narration }}</div>@endif
          </div>
          <div class="iv-tot">
            <div><span>Total before VAT</span><b>{{ $f($inv->total) }}</b></div>
            @php $di = discount_info($inv, $dec); @endphp
            @if($di['amount'] != 0)<div><span>{{ $di['label'] }}</span><b>− {{ $f($di['amount']) }}</b></div>@endif
            <div><span>VAT</span><b>{{ $f($inv->total_tax) }}</b></div>
            @if((float) $inv->other_charge != 0)<div><span>Other charges</span><b>{{ $f($inv->other_charge) }}</b></div>@endif
            @if((float) $inv->round_off != 0)<div><span>Round off</span><b>{{ $f($inv->round_off) }}</b></div>@endif
            <div class="grand"><span>Invoice total</span><b>{{ $f($inv->grand_total) }}</b></div>
            @if((int) $inv->status !== 0 && $outstanding !== null)
              @if($paidSoFar != 0)<div><span>Received</span><b>{{ $f($paidSoFar) }}</b></div>@endif
              <div class="{{ abs($outstanding) >= 0.005 ? 'open' : 'settled' }}"><span>{{ abs($outstanding) >= 0.005 ? 'Still open' : 'Settled' }}</span><b>{{ $f($outstanding) }}</b></div>
            @endif
          </div>
        </div>

        @if(isset($accrualDetails) && count($accrualDetails))
          {{-- (2026-12-12) moved here from the old POS sale page: the deferred revenue recognised month by month --}}
          <h3 style="font-size:.95rem;font-weight:700;margin:18px 0 8px;color:var(--mz-ink)">Revenue recognition schedule</h3>
          <div class="iv-lines">
            <table>
              <thead><tr><th>Product</th><th class="n">Month</th><th>Recognition date</th><th class="n">Amount</th><th>Reference</th><th>Narration</th></tr></thead>
              <tbody>
                @foreach($accrualDetails as $a)
                  <tr><td>{{ $a->product_name ?? '—' }}</td><td class="n">{{ $a->month_no }}</td><td>{{ $a->recognition_date ? sys_date($a->recognition_date) : '—' }}</td>
                    <td class="n">{{ $f($a->amount) }}</td><td>@if(($a->reference_no ?? '') === 'Not Posted')<span class="iv-pill mute">Not posted yet</span>@else{{ $a->reference_no ?? '—' }}@endif</td><td>{{ $a->narration }}</td></tr>
                @endforeach
              </tbody>
              <tfoot><tr><td colspan="3">Total</td><td class="n">{{ $f($accrualDetails->sum('amount')) }}</td><td colspan="2"></td></tr></tfoot>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
