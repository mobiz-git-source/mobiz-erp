@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
    <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">

                    <h4 class="card-title">Invoice List</h4>
                    <div class="col-md-12 text-right mb-3">
                        <a href="{{ route('invoice-generate.create') }}" class="newicon"><i class="mdi mdi-new-box"></i></a>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="thead-dark">
                                <tr>
                                    <th>#</th>
                                    <th>Invoice No</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-right">VAT</th>
                                    <th class="text-right">Total</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($invoices as $invoice)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $invoice->invoice_no }}</td>
                                        <td>{{ sys_date($invoice->invoice_date) }}</td>
                                        <td>{{ $invoice->customer->name ?? 'N/A' }}</td>
                                        <td class="text-right">{{ number_format($invoice->amount,  $currencyDecimals) }}</td>
                                        <td class="text-right">{{ number_format($invoice->vat,  $currencyDecimals) }}</td>
                                        <td class="text-right">{{ number_format($invoice->total,  $currencyDecimals) }}</td>
                                        <td>
                                            @if($invoice->status == 1)
                                                <span class="badge bg-success">Active</span>
                                            @else
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endif
                                        </td>
                                        <td><a href="{{ route('wms.print.invoice', $invoice->id) }}" target="_blank" class="btn btn-sm btn-light"><i class="mdi mdi-printer"></i> Print</a></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No invoices found</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection
