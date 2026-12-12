@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
  $dec = $currencyDecimals ?? 2;
  $lines = collect();
  foreach ($customerGroupCustomers as $d) $lines->push((object) ['party' => optional($d->customer)->name, 'type' => 'Customer', 'no' => $d->invoive_no, 'amount' => (float) $d->amount]);
  foreach (($customerGroupGroup ?? []) as $d) $lines->push((object) ['party' => optional($d->group)->name, 'type' => 'Group', 'no' => $d->invoive_no, 'amount' => (float) $d->amount]);
  $total = $lines->sum('amount');
@endphp
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Receipt {{ $collection->invoice_no }}</h1><p>Allocation detail{{ $collection->in_date ? ' · '.sys_date($collection->in_date) : '' }}</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('cheque-collection-report')])</div>
      </div>
      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif
      @if(!empty($cancelInfo))
        <div class="mz-alert err"><b>This receipt is cancelled.</b>
          @if($cancelInfo['reversal_no']) Reversal {{ $cancelInfo['reversal_no'] }}@endif
          @if($cancelInfo['date']) on {{ sys_date($cancelInfo['date']) }}@endif
          @if($cancelInfo['by']) by {{ $cancelInfo['by'] }}@endif.
          @if($cancelInfo['reason'])<br>Reason: {{ $cancelInfo['reason'] }}@endif
          <br>The invoices below are what it had settled before it was cancelled; the cancel released them.</div>
      @endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Receipt amount</span><b>{{ number_format((float) $collection->amount, $dec) }}</b></div>
        <div class="mz-kpi"><span>Allocated</span><b>{{ number_format($total, $dec) }}</b></div>
        @if(($advanceKept['kept'] ?? 0) > 0)
          {{-- (2026-12-12) the excess this receipt kept as the customer's advance, and what of it is still unused --}}
          <div class="mz-kpi"><span>Kept as advance (excess)</span><b>{{ number_format($advanceKept['kept'], $dec) }}</b></div>
          <div class="mz-kpi {{ $advanceKept['available'] > 0.0001 ? 'amber' : '' }}"><span>Advance still unused</span><b>{{ number_format($advanceKept['available'], $dec) }}</b></div>
          @if(count($advanceKept['lines'] ?? []) > 1)
            <div class="mz-kpi" style="flex-basis:100%"><span>Kept by</span><b style="font-size:.85rem">@foreach($advanceKept['lines'] as $ak){{ $ak['name'] }} {{ number_format($ak['kept'], $dec) }}@if(!$loop->last) · @endif @endforeach</b></div>
          @endif
        @elseif(abs((float) $collection->amount - $total) > 0.0001)
          <div class="mz-kpi amber"><span>Unallocated</span><b>{{ number_format((float) $collection->amount - $total, $dec) }}</b></div>
        @endif
        @if($collection->cheque_no)<div class="mz-kpi"><span>Cheque no</span><b>{{ $collection->cheque_no }}</b></div>@endif
      </div>

      <div class="mz-card" style="overflow:hidden">
        <div class="mz-card-h">{{ !empty($cancelInfo) ? 'Invoices settled before the cancel' : 'Invoices settled' }}</div>
        <div class="mz-scroll">
          <table class="mz-tbl">
            <thead><tr><th>#</th><th>Customer</th><th>Invoice no</th><th class="n">Amount</th></tr></thead>
            <tbody>
              @forelse($lines as $i => $l)
                <tr><td>{{ $i + 1 }}</td><td><b>{{ $l->party }}</b> @if($l->type === 'Group')<span class="mz-note">Group</span>@endif</td><td>{{ $l->no }}</td><td class="n">{{ number_format($l->amount, $dec) }}</td></tr>
              @empty
                <tr><td colspan="4" class="mz-empty">Nothing allocated on this receipt.</td></tr>
              @endforelse
            </tbody>
            @if($lines->count())
              <tfoot><tr><td colspan="3" class="n"><b>Total</b></td><td class="n"><b>{{ number_format($total, $dec) }}</b></td></tr></tfoot>
            @endif
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
