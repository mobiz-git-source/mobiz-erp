@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<style>
  /* Compact rows for the commission detail page */
  .commission-detail .table > :not(caption) > * > *,
  .commission-detail .table th,
  .commission-detail .table td {
    padding: 0.25rem 0.5rem !important;
    line-height: 1.2 !important;
    font-size: 0.8125rem;
    vertical-align: middle;
  }
  .commission-detail .table .badge {
    padding: 0.2em 0.45em;
    font-size: 0.72rem;
    line-height: 1;
  }
  .commission-detail .table { margin-bottom: 0.75rem; }
  .commission-detail .excluded-box {
    border: 1px solid #f0c36d;
    background: #fff9ec;
    border-radius: 4px;
    padding: 0.5rem 0.75rem;
    margin-bottom: 0.75rem;
  }
  .commission-detail .excluded-box h6 { margin: 0 0 0.35rem; font-size: 0.875rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin commission-detail">
      <div class="mz-hero"><div><h1>Details for {{ $month }} {{ $year }}</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          <h4>Details for {{ $month }} {{ $year }}</h4>

          @if (!empty($periodStart) && !empty($periodEnd))
            <div class="text-muted mb-2" style="font-size:0.875rem;">
              Salary period:
              <strong>{{ sys_date($periodStart) }}</strong>
              to
              <strong>{{ sys_date($periodEnd) }}</strong>
            </div>
          @endif

          {{-- Group customers excluded from Net Sales commission --}}
          @if (!is_null($excludedCustomers ?? null))
            <div class="excluded-box">
              <h6>Excluded from net sales: group customers</h6>
              @if ($excludedCustomers->isEmpty())
                <div class="text-muted" style="font-size:0.8125rem;">
                  No group-customer transactions in this period. Nothing excluded.
                </div>
              @else
                <table class="table table-bordered table-sm mb-0">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Customer</th>
                      <th style="text-align:right;">Docs</th>
                      <th style="text-align:right;">Sales</th>
                      <th style="text-align:right;">Returns</th>
                      <th style="text-align:right;">Net Excluded</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($excludedCustomers as $i => $ex)
                      <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $ex->customer_name }}</td>
                        <td style="text-align:right;">{{ $ex->docs }}</td>
                        <td style="text-align:right;">{{ number_format($ex->sales, $currencyDecimals ?? 2) }}</td>
                        <td style="text-align:right; {{ $ex->returns > 0 ? 'color:red;' : '' }}">
                          {{ $ex->returns > 0 ? '-' : '' }}{{ number_format($ex->returns, $currencyDecimals ?? 2) }}
                        </td>
                        <td style="text-align:right; {{ $ex->net < 0 ? 'color:red;' : '' }}">
                          {{ number_format($ex->net, $currencyDecimals ?? 2) }}
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                  <tfoot>
                    <tr>
                      <th colspan="3" style="text-align:right;">Total excluded</th>
                      <th style="text-align:right;">{{ number_format($excludedCustomers->sum('sales'), $currencyDecimals ?? 2) }}</th>
                      <th style="text-align:right; color:red;">
                        {{ $excludedCustomers->sum('returns') > 0 ? '-' : '' }}{{ number_format($excludedCustomers->sum('returns'), $currencyDecimals ?? 2) }}
                      </th>
                      <th style="text-align:right;">{{ number_format($excludedCustomers->sum('net'), $currencyDecimals ?? 2) }}</th>
                    </tr>
                  </tfoot>
                </table>
              @endif
            </div>
          @endif

          {{-- Books vs commission: why the trial balance revenue differs (2026-10-29) --}}
          @include('sales-commission.partials.tb-reconciliation')

          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Doc No</th>
                <th>Type</th>
                <th style="text-align: right;">Amount</th>
              </tr>
            </thead>
            <tbody>
              @php $totalAmount = 0; @endphp

              @forelse($collectionData as $index => $item)
                @php
                  $amount = $item->amount ?? 0;
                  $totalAmount += $amount;
                  $badge = match($item->type ?? '') {
                    'Sales'                => 'bg-success',
                    'Goods Return'         => 'bg-danger',
                    'SO Return'            => 'bg-danger',
                    'Cancelled Invoice'    => 'bg-dark',
                    'Cancelled Return'     => 'bg-warning text-dark',
                    'Cancelled SO Return'  => 'bg-warning text-dark',
                    'Payment'              => 'bg-primary',
                    'Cheque (Individual)'  => 'bg-info text-dark',
                    'Cheque (Group)'       => 'bg-info text-dark',
                    default                => 'bg-secondary',
                  };
                @endphp
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ sys_date($item->date) }}</td>
                  <td>{{ $item->customer_name ?? '-' }}</td>
                  <td>{{ $item->invoice_no ?? '-' }}</td>
                  <td>
                    <span class="badge {{ $badge }}">{{ $item->type ?? '—' }}</span>
                    @if (!empty($item->note))
                      <small class="text-muted d-block">{{ $item->note }}</small>
                    @endif
                  </td>
                  <td style="text-align: right; {{ $amount < 0 ? 'color:red;' : '' }}">
                    {{ number_format($amount,$currencyDecimals ?? 2) }}
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center">No records available.</td>
                </tr>
              @endforelse
            </tbody>
            <tfoot>
              <tr>
                <th colspan="5" style="text-align: right;">Total</th>
                <th style="text-align: right; {{ $totalAmount < 0 ? 'color:red;' : '' }}">
                  {{ number_format($totalAmount,$currencyDecimals ?? 2) }}
                </th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
