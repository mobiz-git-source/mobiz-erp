@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Card Reconciliation Details</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
          <div class="row">
            <div class="col-6 col-md-6 col-sm-6 col-xs-12">
              
            </div>
            <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
              <a href="{{ route('card-reconciliation.index') }}" class="btn btn-sm btn-light rounded-pill px-3">
                <i class="mdi mdi-arrow-left"></i> Back
              </a>
            </div>
          </div>

          @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <strong>Error!</strong> {{ session('error') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <strong>Success!</strong> {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          @endif

          @php $statusInfo = $statusLabels[$reconciliation->status] ?? ['label' => 'Unknown', 'badge' => 'secondary']; @endphp

          <!-- Summary -->
          <div class="border rounded p-3 p-md-4 mb-4">
            <div class="d-flex align-items-center gap-2 mb-3">
              <h5 class="mb-0">Settlement {{ $reconciliation->settlement_no ?? '(Not settled yet)' }}</h5>
              <span class="badge badge-{{ $statusInfo['badge'] }}">{{ $statusInfo['label'] }}</span>
            </div>
            <div class="row">
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="text-uppercase small text-muted fw-bold">Receipt No</div>
                <div>{{ $reconciliation->invoice_no ?? '-' }}</div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="text-uppercase small text-muted fw-bold">Channel</div>
                <div>{{ $reconciliation->paymentChannel->channel_name ?? '-' }}</div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="text-uppercase small text-muted fw-bold">Supplier</div>
                <div>{{ $reconciliation->paymentChannel->supplier->name ?? '-' }}</div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3">
                <div class="text-uppercase small text-muted fw-bold">Bank</div>
                <div>{{ $reconciliation->paymentChannel->bank->bank_name ?? '-' }}</div>
              </div>
            </div>
            <hr class="my-3">
            <div class="row">
              <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                <div class="text-uppercase small text-muted fw-bold">Total Amount</div>
                <div>{{ number_format($reconciliation->total_amount, $currencyDecimals) }}</div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                <div class="text-uppercase small text-muted fw-bold">Settled Amount</div>
                <div>{{ number_format($reconciliation->settled_amount, $currencyDecimals) }}</div>
              </div>
              <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                <div class="text-uppercase small text-muted fw-bold">Commission</div>
                <div>{{ number_format($reconciliation->applied_commission, $currencyDecimals) }}</div>
              </div>
              <div class="col-md-3 col-sm-6">
                <div class="text-uppercase small text-muted fw-bold">Fee Allocation</div>
                <div>{{ number_format($reconciliation->fee_allocation ?? 0, $currencyDecimals) }}</div>
              </div>
            </div>
            <hr class="my-3">
            <div class="row">
              <div class="col-md-3 col-sm-6">
                <div class="text-uppercase small text-muted fw-bold">Settlement Date</div>
                <div>{{ $reconciliation->settlement_date ? sys_date($reconciliation->settlement_date) : '-' }}</div>
              </div>
            </div>
          </div>

          <!-- Reversal details, only when this record has actually been reversed -->
          @if ($reconciliation->reversal_invoice_no)
            <div class="border rounded p-3 p-md-4 mb-4 bg-light bg-opacity-50">
              <h6 class="fw-semibold mb-3"><i class="mdi mdi-undo-variant"></i> Reversal Details</h6>
              <div class="row">
                <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                  <div class="text-uppercase small text-muted fw-bold">Reversal No</div>
                  <div>{{ $reconciliation->reversal_invoice_no }}</div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                  <div class="text-uppercase small text-muted fw-bold">Reversal Date</div>
                  <div>{{ $reconciliation->reversal_date ? sys_date($reconciliation->reversal_date) : '-' }}</div>
                </div>
                <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
                  <div class="text-uppercase small text-muted fw-bold">Reversed By</div>
                  <div>{{ optional($reconciliation->reversedBy)->name ?? ('User #' . $reconciliation->reversed_by) }}</div>
                </div>
                <div class="col-md-3 col-sm-6">
                  <div class="text-uppercase small text-muted fw-bold">Reversed At</div>
                  <div>{{ $reconciliation->reversed_at ? sys_datetime($reconciliation->reversed_at) : '-' }}</div>
                </div>
              </div>
              <hr class="my-3">
              <div class="row">
                <div class="col-12">
                  <div class="text-uppercase small text-muted fw-bold">Reason</div>
                  <div>{{ $reconciliation->reversal_reason ?? '-' }}</div>
                </div>
              </div>
            </div>
          @endif

          <!-- Other receipts settled together in the same batch -->
          @if ($siblingReceipts->count() > 0)
            <div class="mb-4">
              <h6 class="fw-semibold mb-2">Other Receipts in This Settlement</h6>
              <div class="table-responsive border rounded">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Receipt No</th>
                      <th class="text-right">Total</th>
                      <th class="text-right">Settled Amt</th>
                      <th class="text-right">Commission</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($siblingReceipts as $sibling)
                      <tr>
                        <td>
                          <a href="{{ route('card-reconciliation.show', $sibling->id) }}">
                            {{ $sibling->invoice_no ?? '-' }}
                          </a>
                        </td>
                        <td class="text-right">{{ number_format($sibling->total_amount, $currencyDecimals) }}</td>
                        <td class="text-right">{{ number_format($sibling->settled_amount, $currencyDecimals) }}</td>
                        <td class="text-right">{{ number_format($sibling->applied_commission, $currencyDecimals) }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          @endif

          <!-- Aggregated bank/commission postings for this settlement -->
          @if ($settlementDetails->count() > 0)
            <div class="mb-4">
              <h6 class="fw-semibold mb-2">Settlement Postings</h6>
              <div class="table-responsive border rounded">
                <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Type</th>
                      <th class="text-right">Posted Amount</th>
                      <th>Posted At</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($settlementDetails as $detail)
                      <tr>
                        <td>{{ $detail->type }}</td>
                        <td class="text-right">{{ number_format($detail->posted_amount, $currencyDecimals) }}</td>
                        <td>{{ $detail->posted_at ? sys_datetime($detail->posted_at) : '-' }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          @endif

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
