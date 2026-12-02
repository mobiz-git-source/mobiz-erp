@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $st = (int) $purchase->status;
    $supplierName = $purchase->supplier->first()->name ?? 'N/A';
    $sumQtyLines = $purchaseDetail->count();
    $sumTaxable = $purchaseDetail->sum('taxable');
    $sumVat = $purchaseDetail->sum('tax_amt');
    $sumAmt = $purchaseDetail->sum('amount');
@endphp
<style>
  .pv-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:14px 18px; padding:14px 16px; }
  .pv-f span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pv-f b { font-size:.9rem; font-weight:600; }
  .pv-nar { padding:0 16px 14px; font-size:.85rem; color:#374151; white-space:pre-line; }
  .pv-nar span { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
  .pv-kpis .mz-kpi.grand { background:#eef0ff; border-color:#d9dcfb; } .pv-kpis .mz-kpi.grand b { color:var(--accent); }
  .pv-kpis .mz-kpi.neg b { color:var(--bad); }
  .pill.act { background:var(--amber-soft); color:var(--amber); } .pill.cx { background:var(--bad-soft); color:var(--bad); }
  .pill.ty { background:#eef0f5; color:#475569; }
  .pv-acc td { background:#fcfcfe; }
  .pv-acc .mz-tbl { margin:4px 0 6px; border:1px solid var(--line); border-radius:10px; overflow:hidden; }
  .pv-acc .mz-tbl th { font-size:.6rem; padding:6px 10px; }
  .pv-acc .mz-tbl td { padding:5px 10px; }
  .mz-hero .pill { font-size:.7rem; vertical-align:3px; margin-left:8px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>{{ $purchase->invoice_no ?? 'Purchase' }}
            @if($st === 0)<span class="pill cx">Cancelled</span>@elseif($st === 1)<span class="pill act">Active</span>@else<span class="pill ok">Confirmed</span>@endif
          </h1>
          <p>{{ $supplierName }} · {{ $purchase->in_date ? sys_date($purchase->in_date) : '' }}{{ $purchase->ref_no ? ' · Ref ' . $purchase->ref_no : '' }}</p>
        </div>
        <div class="mz-right">
          @if($st === 1)
            <a href="{{ url('warehouse-purchase.view-confirm', $purchase->id) }}" class="mz-hb solid"><i class="mdi mdi-check"></i> Confirm</a>
            <a href="{{ url('warehouse-purchase.edit', $purchase->id) }}" class="mz-hb"><i class="mdi mdi-pencil"></i> Edit</a>
          @endif
          @if($st !== 0)
            <a href="{{ route('warehouse-purchase.print', $purchase->id) }}" class="mz-hb" target="_blank"><i class="mdi mdi-printer"></i> Print</a>
          @endif
          @include('partials.back-link', ['url' => url('warehouse-purchase/list')])
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($st === 0 && $purchase->reversal_invoice_no)
        <div class="mz-alert err">Cancelled · reversed by {{ $purchase->reversal_invoice_no }}</div>
      @endif

      <div class="mz-kpis pv-kpis">
        <div class="mz-kpi"><span>Taxable</span><b>{{ $m($purchase->total) }}</b><small>{{ $sumQtyLines }} line{{ $sumQtyLines === 1 ? '' : 's' }}</small></div>
        @if((float) $purchase->discounted_amount > 0)
          <div class="mz-kpi neg"><span>Discount</span><b>−{{ $m($purchase->discounted_amount) }}</b>
            <small>{{ $purchase->discount_type == 1 ? rtrim(rtrim(number_format((float) $purchase->discount, 4), '0'), '.') . '% of taxable' : 'fixed amount' }}</small></div>
        @endif
        <div class="mz-kpi"><span>VAT</span><b>{{ $m($purchase->total_tax) }}</b><small>&nbsp;</small></div>
        @if((float) $purchase->round_off != 0)
          <div class="mz-kpi"><span>Round off</span><b>{{ $m($purchase->round_off) }}</b><small>&nbsp;</small></div>
        @endif
        <div class="mz-kpi grand"><span>Grand total</span><b>{{ $m($purchase->grand_total) }}</b><small>{{ $purchase->bill_mode ?: '' }}</small></div>
      </div>

      <div class="mz-card" style="margin-bottom:10px">
        <div class="mz-card-h"><h3>Details</h3></div>
        <div class="pv-grid">
          <div class="pv-f"><span>Supplier</span><b>{{ $supplierName }}</b></div>
          <div class="pv-f"><span>Date</span><b>{{ $purchase->in_date ? sys_date($purchase->in_date) : '—' }}{{ $purchase->in_time ? ' · ' . $purchase->in_time : '' }}</b></div>
          <div class="pv-f"><span>Supplier ref no</span><b>{{ $purchase->ref_no ?: '—' }}</b></div>
          <div class="pv-f"><span>Ref date</span><b>{{ $purchase->ref_date ? sys_date($purchase->ref_date) : '—' }}</b></div>
          <div class="pv-f"><span>Bill mode</span><b>{{ $purchase->bill_mode ?: '—' }}</b></div>
          <div class="pv-f"><span>Created by</span><b>{{ $purchase->user->first()->name ?? '—' }}</b></div>
        </div>
        @if($purchase->narration)
          <div class="pv-nar"><span>Narration</span>{{ $purchase->narration }}</div>
        @endif
      </div>

      <div class="mz-card" style="overflow:hidden;margin-bottom:10px">
        <div class="mz-card-h"><h3>Items</h3><small>{{ $sumQtyLines }} line{{ $sumQtyLines === 1 ? '' : 's' }}</small></div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead>
              <tr><th class="no">#</th><th>Product</th><th>Type</th><th>Unit</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Amount</th><th>GRN</th></tr>
            </thead>
            <tbody>
              @forelse($purchaseDetail as $key => $detail)
                @php
                    $pname = $detail->product->pluck('name')->implode(', ');
                    $ptype = $detail->product->pluck('product_type')->filter()->implode(', ');
                    $uname = $detail->units->pluck('name')->implode(', ');
                @endphp
                <tr>
                  <td class="no">{{ $key + 1 }}</td>
                  <td class="wrap"><b>{{ $pname ?: '—' }}</b>@if($detail->product_description)<span class="mz-note">{{ $detail->product_description }}</span>@endif</td>
                  <td>@if($ptype)<span class="pill ty">{{ $ptype === 'Service' ? 'Expense' : $ptype }}</span>@endif</td>
                  <td>{{ $uname }}</td>
                  <td class="n">{{ rtrim(rtrim(number_format((float) $detail->quantity, 3), '0'), '.') }}</td>
                  <td class="n">{{ $m($detail->rate) }}</td>
                  <td class="n">{{ $m($detail->taxable) }}</td>
                  <td class="n">{{ $m($detail->tax_amt) }}</td>
                  <td class="n"><b>{{ $m($detail->amount) }}</b></td>
                  <td>{{ $detail->grn->invoice_no ?? '' }}</td>
                </tr>
                @if(isset($accrualData[$detail->id]) && count($accrualData[$detail->id]))
                  @php $accrualTotal = collect($accrualData[$detail->id])->sum('amount'); @endphp
                  <tr class="pv-acc">
                    <td></td>
                    <td colspan="9" class="wrap">
                      <table class="mz-tbl">
                        <thead><tr><th>Month</th><th>Accrual date</th><th>Account</th><th class="n">Amount</th></tr></thead>
                        <tbody>
                          @foreach($accrualData[$detail->id] as $accrual)
                            <tr><td>{{ $accrual['month_no'] }}</td><td>{{ sys_date($accrual['accrual_date']) }}</td><td>{{ $accrual['accrual_account_name'] }}</td><td class="n">{{ $m($accrual['amount']) }}</td></tr>
                          @endforeach
                        </tbody>
                        <tfoot><tr><td colspan="3">Total accrual</td><td class="n">{{ $m($accrualTotal) }}</td></tr></tfoot>
                      </table>
                    </td>
                  </tr>
                @endif
              @empty
                <tr><td colspan="10" class="mz-empty">No purchase items found</td></tr>
              @endforelse
            </tbody>
            @if($purchaseDetail->count())
              <tfoot>
                <tr><td colspan="6">Total</td><td class="n">{{ $m($sumTaxable) }}</td><td class="n">{{ $m($sumVat) }}</td><td class="n">{{ $m($sumAmt) }}</td><td></td></tr>
              </tfoot>
            @endif
          </table>
        </div>
      </div>

      @if(isset($employeeDeductions) && $employeeDeductions->count())
        @php $employeeDeductionTotal = collect($employeeDeductions)->sum('amount'); @endphp
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Employee fines / payroll deductions</h3><small>{{ $m($employeeDeductionTotal) }} allocated</small></div>
          <div class="mz-scroll">
            <table class="mz-tbl">
              <thead><tr><th class="no">#</th><th>Employee</th><th class="n">Amount</th><th>Reason / narration</th><th>Deduction date</th><th>Payroll status</th></tr></thead>
              <tbody>
                @foreach($employeeDeductions as $i => $ed)
                  @php $pc = ['Posted' => 'ok', 'Confirm' => 'act', 'Not yet linked' => 'cx'][$ed['status']] ?? 'ty'; @endphp
                  <tr>
                    <td class="no">{{ $i + 1 }}</td>
                    <td><b>{{ $ed['employee_name'] }}</b></td>
                    <td class="n">{{ $m($ed['amount']) }}</td>
                    <td class="wrap">{{ $ed['narration'] }}</td>
                    <td>{{ $ed['date'] ? sys_date($ed['date']) : '—' }}</td>
                    <td><span class="pill {{ $pc }}">{{ $ed['status'] }}</span></td>
                  </tr>
                @endforeach
              </tbody>
              <tfoot><tr><td colspan="2">Total allocated</td><td class="n">{{ $m($employeeDeductionTotal) }}</td><td colspan="3"></td></tr></tfoot>
            </table>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
