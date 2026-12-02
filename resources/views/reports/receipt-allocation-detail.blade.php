{{-- resources/views/reports/receipt-allocation-detail.blade.php --}}
@extends('layouts.layout')

@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Receipt allocation detail</h1></div><div class="mz-right"></div></div>
      <div class="mz-card">
        <div class="skin-body">
                    <div class="d-flex justify-content-between align-items-center">
                        
                        <a href="{{ route('reports.receipt-allocation.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr>
                                    <th style="width: 40%">Receipt Type</th>
                                    <td>
                                        @if($type == 'cheque')
                                            <span class="badge badge-warning">Cheque</span>
                                        @else
                                            <span class="badge badge-success">{{ ucfirst($detail->collection_type ?? 'N/A') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Voucher No</th>
                                    <td>
                                        @if($type == 'cheque')
                                            {{ $detail->chequeCollectionMaster->voucher_no ?? 'N/A' }}
                                        @else
                                            {{ $detail->voucher_no ?? 'N/A' }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Date</th>
                                    <td>
                                        @if($type == 'cheque')
                                            {{ $detail->created_at ?? 'N/A' }}
                                        @else
                                            {{ $detail->in_date ?? 'N/A' }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Customer</th>
                                    <td>{{ $detail->custom->name ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-bordered">
                                <tr>
                                    <th style="width: 40%">Invoice No</th>
                                    <td>
                                        @if($type == 'cheque')
                                            {{ $detail->invoive_no ?? 'N/A' }}
                                        @else
                                            {{ $detail->invoice_no ?? 'N/A' }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Amount</th>
                                    <td><strong>{{ number_format($detail->amount ?? 0, 2) }}</strong></td>
                                </tr>
                                <tr>
                                    <th>Bank</th>
                                    <td>
                                        @if($type == 'cheque')
                                            {{ $detail->chequeCollectionMaster->bank ?? $detail->bank ?? 'N/A' }}
                                        @else
                                            {{ $detail->bank ?? 'N/A' }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Cheque No</th>
                                    <td>
                                        @if($type == 'cheque')
                                            {{ $detail->chequeCollectionMaster->cheque_no ?? $detail->cheque_no ?? 'N/A' }}
                                        @else
                                            {{ $detail->cheque_no ?? 'N/A' }}
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection