@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Receipt Details</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 text-end">
                            <a href="{{ url('accounts-receipt') }}" class="btn btn-secondary btn-sm">
                                <i class="mdi mdi-arrow-left"></i> Back
                            </a>
                            <!-- @if($payment->status != 0)
                            <a href="{{ url('accounts-receipt/' . $payment->id . '/print') }}" 
                               class="btn btn-primary btn-sm" target="_blank">
                                <i class="mdi mdi-printer"></i> Print
                            </a>
                            @endif -->
                        </div>
                    </div>

                    @if ($message = Session::get('success'))
                        <div class="alert alert-success">{{ $message }}</div>
                    @endif

                    @if ($message = Session::get('error'))
                        <div class="alert alert-danger">{{ $message }}</div>
                    @endif

                    <!-- Receipt Summary -->
                    <div class="row mt-3">
                        <div class="col-md-12">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            <strong>Voucher No:</strong>
                                            <p class="mb-0">{{ $payment->voucher_no ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Date:</strong>
                                            <p class="mb-0">{{ $payment->in_date ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Payment Type:</strong>
                                            <p class="mb-0">{{ ucfirst($payment->collection_type ?? 'N/A') }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Status:</strong>
                                            <p class="mb-0">
                                                @if($payment->status == 0)
                                                    <span class="badge badge-danger">Cancelled</span>
                                                @else
                                                    <span class="badge badge-success">Confirmed</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <strong>Party Type:</strong>
                                            <p class="mb-0">{{ $payment->account_type ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Party Name:</strong>
                                            <p class="mb-0">{{ $payee->name ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Allocation Type:</strong>
                                            <p class="mb-0">{{ $allocation->allocation_name ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Total Amount:</strong>
                                            <p class="mb-0 font-weight-bold">
                                                {{ number_format($payment->total_amount ?? 0, $currencyDecimals) }}
                                            </p>
                                        </div>
                                    </div>
                                    
                                    @if(in_array($payment->collection_type, ['Cheque', 'Transfer']))
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-3">
                                            <strong>Bank:</strong>
                                            <p class="mb-0">{{ $bank->bank_name ?? $payment->bank ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Cheque No:</strong>
                                            <p class="mb-0">{{ $payment->cheque_no ?? 'N/A' }}</p>
                                        </div>
                                        <div class="col-md-3">
                                            <strong>Cheque Date:</strong>
                                            <p class="mb-0">{{ $payment->cheque_date ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                    @endif
                                    
                                    @if($payment->narration)
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <strong>Narration:</strong>
                                            <p class="mb-0">{{ $payment->narration }}</p>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        // sales / goodsOut may be hasMany (Collection) or belongsTo (Model).
                        // Normalise to a single model or null so property access never hits
                        // Collection::__get (which throws "Property [x] does not exist on
                        // this collection instance", even inside ??).
                        $one = function ($rel) {
                            return $rel instanceof \Illuminate\Support\Collection ? $rel->first() : $rel;
                        };
                    @endphp

                    <!-- Paid Invoices Table -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h5 class="card-title"> Allocations</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Invoice No</th>
                                            <th>Invoice Date</th>
                                            <th>Invoice Type</th>
                                            <th class="text-end">Amount</th>
                                            <th class="text-end">Paid Amount</th>
                                            <th class="text-end">Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($paymentDetails as $key => $detail)
                                            @php
                                                // Invoice outstanding rows are preloaded in the controller (keyed by id)
                                                $invoice  = $invoices[$detail->invoice_outstanding_id] ?? null;
                                                $sale     = $one($detail->sales);
                                                $goodsOut = $one($detail->goodsOut);

                                                $invoiceNo = $invoice->invoice_no
                                                    ?? $sale->invoice_no
                                                    ?? $goodsOut->invoice_no
                                                    ?? $detail->invoice_no
                                                    ?? 'N/A';

                                                $invoiceDate = $invoice->invoice_date ?? $detail->invoice_date ?? $detail->in_date ?? 'N/A';
                                                $invoiceType = $invoice->invoice_type ?? ($detail->invoice_type ?: 'Receipt');
                                                $amount      = $invoice->amount ?? 0;
                                                $balance     = $invoice ? ($invoice->amount - ($invoice->paid ?? 0)) : 0;
                                            @endphp
                                            <tr>
                                                <td>{{ $key + 1 }}</td>
                                                <td>{{ $invoiceNo }}</td>
                                                <td>{{ $invoiceDate }}</td>
                                                <td>{{ $invoiceType }}</td>
                                                <td class="text-end">{{ number_format($amount, $currencyDecimals) }}</td>
                                                <td class="text-end">{{ number_format($detail->amount ?? 0, $currencyDecimals) }}</td>
                                                <td class="text-end">{{ number_format($balance, $currencyDecimals) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center">No payment details found</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot>
                                        <tr class="font-weight-bold">
                                            <td colspan="4" class="text-end">Total:</td>
                                            <td class="text-end">
                                                {{ number_format($paymentDetails->sum(function ($d) use ($invoices) {
                                                    return $invoices[$d->invoice_outstanding_id]->amount ?? 0;
                                                }), $currencyDecimals) }}
                                            </td>
                                            <td class="text-end">
                                                {{ number_format($totalPaid, $currencyDecimals) }}
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .badge {
        padding: 5px 10px;
        font-size: 11px;
    }
    .card-title {
        margin-bottom: 0.5rem;
    }
    .text-end {
        text-align: right !important;
    }
    .table td, .table th {
        vertical-align: middle;
    }
    .bg-light {
        background-color: #f8f9fa !important;
    }
</style>
@endsection
