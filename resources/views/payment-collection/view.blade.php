@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $dec = $currencyDecimals ?? 2;
  $refund = !empty($isSupplierRefund);
  $names = function ($rel) {
      if ($rel instanceof \Illuminate\Support\Collection) return $rel->pluck('name')->filter()->implode(', ');
      return $rel->name ?? '';
  };
  $mode = strtolower($report_view->collection_type ?? '');
  $typeLabel = ['Payment' => 'Advance / Payment', 'CreditNote' => 'Credit note', 'purchase_return' => 'Purchase return', 'Balance' => 'Opening balance'];
  $facts = array_filter([
      'Date'           => $report_view->in_date ? sys_date($report_view->in_date) : '',
      $refund ? 'Supplier' : 'Van' => $refund ? $report_view->supplier_name : $names($report_view->van),
      'Recorded by'    => $names($report_view->user),
      'Mode'           => $report_view->collection_type,
      'Bank'           => in_array($mode, ['cheque', 'transfer']) ? $report_view->bank : '',
      'Cheque no'      => $mode === 'cheque' ? $report_view->cheque_no : '',
      'Cheque date'    => $mode === 'cheque' && $report_view->cheque_date ? sys_date($report_view->cheque_date) : '',
      'Transfer ref'   => $mode === 'transfer' ? $report_view->transfer_id : '',
      'Cancel ref'     => $report_view->reversal_invoice_no,
  ], function ($v) { return $v !== null && $v !== ''; });
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>{{ $refund ? 'Supplier refund' : 'Receipt' }} {{ $report_view->voucher_no }}</h1><p>{{ $refund ? 'Refund received from supplier' : 'Customer receipt detail' }}</p></div>
        <div class="mz-right">
          @include('partials.back-link', ['url' => url('group-cheque-collection')])
          <a class="mz-hb solid" href="{{ $printUrl ?? url('payment-collection/'.$report_view->id.'/print') }}" target="_blank"><i class="mdi mdi-printer"></i> Print</a>
        </div>
      </div>
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if($report_view->reversal_invoice_no)<div class="mz-alert err">This {{ $refund ? 'refund' : 'receipt' }} was cancelled — reversal {{ $report_view->reversal_invoice_no }}.</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Total</span><b>{{ number_format((float) $report_view->total_amount, $dec) }}</b></div>
        @foreach($facts as $k => $v)<div class="mz-kpi"><span>{{ $k }}</span><b style="font-size:.95rem">{{ $v }}</b></div>@endforeach
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h">{{ $refund ? 'Settled against' : 'Invoices settled' }}</div>
        <div class="mz-scroll">
          <table class="mz-tbl" id="value-table">
            <thead><tr><th>#</th><th>Invoice no</th>@if($refund)<th>Type</th>@endif<th class="n">Amount</th></tr></thead>
            <tbody>
              @forelse($detail as $i => $d)
                <tr><td>{{ $i + 1 }}</td><td><b>{{ $d->invoice_no }}</b></td>@if($refund)<td>{{ $typeLabel[$d->invoice_type] ?? $d->invoice_type }}</td>@endif<td class="n">{{ number_format((float) $d->amount, $dec) }}</td></tr>
              @empty
                <tr><td colspan="{{ $refund ? 4 : 3 }}" class="mz-empty">No invoice lines.</td></tr>
              @endforelse
            </tbody>
            <tfoot>
              @if((float) $report_view->round_off != 0)
                <tr><td colspan="{{ $refund ? 3 : 2 }}" class="n">Round off</td><td class="n">{{ number_format((float) $report_view->round_off, $dec) }}</td></tr>
              @endif
              <tr><td colspan="{{ $refund ? 3 : 2 }}" class="n"><b>Total</b></td><td class="n"><b>{{ number_format((float) $report_view->total_amount, $dec) }}</b></td></tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
