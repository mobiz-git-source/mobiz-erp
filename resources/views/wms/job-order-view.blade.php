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

                <div class="wk-head"><h4 class="card-title mb-4">Job Order Details</h4><div class="wk-back">@include('partials.back-link', ['url' => route('job-order.index')])</div></div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Date</label>
                        <input type="text" class="form-control" value="{{ $jobOrder->date }}" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Customer</label>
                        <input type="text" class="form-control" value="{{ $jobOrder->customer->name }}" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Job Number</label>
                        <input type="text" class="form-control" value="{{ $jobOrder->job_number }}" readonly>
                    </div>
                </div>

                <h5 class="mt-4">ASN & Charges</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>S No</th>
                                <th>Shipment Reference</th>
                                <th>Charge Code</th>
                                <th>Basis</th>
                                <th>Qty</th>
                                <th>Selling Rate</th>
                                <th>Selling Amount</th>
                                <th>Cost Rate</th>
                                <th>Cost Amount</th>
                                <th>Invoice No</th>
                                <th>PO Number</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($jobOrder->details as $i => $detail)
                                <tr>
                                    <td>{{ $i+1 }}</td>
                                    <td>{{ $detail->asn_number }}</td>
                                    <td>{{ $detail->charge ? $detail->charge->name : '' }}</td>
                                    <td>{{ $detail->basis }}</td>
                                    <td>{{ $detail->qty }}</td>
                                    <td>{{ $detail->selling_rate }}</td>
                                    <td>{{ $detail->selling_amount }}</td>
                                    <td>{{ $detail->cost_rate }}</td>
                                    <td>{{ $detail->cost_amount }}</td>
                                    <td>{{ $detail->invoice_no }}</td>
                                    <td>{{ $detail->po_number }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    <a href="{{ route('job-order.index') }}" class="btn btn-secondary">Back</a>
                </div>

            </div>
        </div>
    </div>
</div>
</div>
@endsection
