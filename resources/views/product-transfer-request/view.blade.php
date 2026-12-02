@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Transfer Request Details</h1></div><div class="mz-right">@include('partials.back-link', ['url' => url('request-product-transfer/list')])</div></div>
      <div class="mz-card">
        <div class="skin-body">
                    
                    <div class="row">
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12">
                            
                        </div>
                        <div class="col-6 col-md-6 col-sm-6 col-xs-12 heading" style="text-align:end;">
                            
                            <a href="{{ route('product-transfer-request.print', $request->id) }}" target="_blank" class="btn btn-minier btn-info" style="margin-left: 10px;">
                                <i class="mdi mdi-printer"></i> Print
                            </a>
                        </div>
                    </div>
                    
                    @if($message = Session::get('success'))
                        <div class="alert alert-success">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <strong>Request No:</strong> {{ $request->request_no }}<br>
                            <strong>Request Date:</strong> {{ \Carbon\Carbon::parse($request->request_date)->format('d-m-Y') }}<br>
                            <!-- <strong>Request Time:</strong> {{ $request->request_time }}<br> -->
                        </div>
                        <div class="col-md-6">
                            <strong>From Warehouse:</strong> {{ $request->fromWarehouse->name ?? '-' }}<br>
                            <strong>To Warehouse:</strong> {{ $request->toWarehouse->name ?? '-' }}<br>
                            <!-- <strong>Status:</strong> 
                            @if($request->status == 'Draft')
                                <span class="badge badge-warning">Draft</span>
                            @elseif($request->status == 'Approved')
                                <span class="badge badge-success">Approved</span>
                            @elseif($request->status == 'Rejected')
                                <span class="badge badge-danger">Rejected</span>
                            @endif -->
                        </div>
                    </div>

                    @if($request->narration)
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <strong>Narration:</strong> {{ $request->narration }}<br>
                            </div>
                        </div>
                    @endif

                    @if($request->productionOrder)
                        <div class="row mb-4">
                            <div class="col-md-12">
                                <strong>Production Order:</strong> {{ $request->productionOrder->order_no ?? '-' }}<br>
                            </div>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Product</th>
                                    <th>Unit</th>
                                   <th>Batch</th>
                                   <th>Expiry</th>
                                   <!-- <th>Qty</th> -->
                                    <th class="text-right">Requested Quantity</th>
                                    <th class="text-right">Transferred Quantity</th>
                                    <th class="text-right">Pending Quantity</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($request->details as $key => $detail)
                                @php
                                    $transferQty = $detail->transferred_quantity ?? 0;
                                    $requestedQty = $detail->requested_quantity;
                                    $pendingQty = $requestedQty - $transferQty;
                                    
                                    $statusClass = '';
                                    $statusText = '';
                                    if($transferQty >= $requestedQty && $requestedQty > 0) {
                                        $statusClass = 'badge-success';
                                        $statusText = 'Completed';
                                    } elseif($transferQty > 0) {
                                        $statusClass = 'badge-warning';
                                        $statusText = 'Partial';
                                    } elseif($transferQty == 0) {
                                        $statusClass = 'badge-info';
                                        $statusText = 'Pending';
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $key + 1 }}</td>
                                    <td class="name">{{ $detail->product->name ?? '-' }}</td>
                                    <td class="name">{{ $detail->unit->name ?? '-' }}</td>
                           <td class="name">
    @if($detail->batch_data)
        @php
            $batches = json_decode($detail->batch_data, true);
        @endphp

        @if(is_array($batches))
            @foreach($batches as $batch)
                {{ $batch['batch_code'] ?? '-' }}<br>
            @endforeach
        @else
            -
        @endif
    @else
        -
    @endif
</td>

<td class="name">
    @if($detail->batch_data)
        @php
            $batches = json_decode($detail->batch_data, true);
        @endphp

        @if(is_array($batches))
            @foreach($batches as $batch)
                {{
                    !empty($batch['expiry']) && $batch['expiry'] != 'null'
                    ? \Carbon\Carbon::parse($batch['expiry'])->format('d-m-Y')
                    : '-'
                }}<br>
            @endforeach
        @else
            -
        @endif
    @else
        -
    @endif
</td>

<!-- <td class="text-right">
    @if($detail->batch_data)
        @php
            $batches = json_decode($detail->batch_data, true);
        @endphp

        @if(is_array($batches))
            @foreach($batches as $batch)
                {{ number_format($batch['qty'] ?? 0, 2) }}<br>
            @endforeach
        @else
            -
        @endif
    @else
        -
    @endif
</td> -->
                                    <td class="text-right">{{ number_format($requestedQty, 3) }}</td>
                                    <td class="text-right">{{ number_format($transferQty, 3) }}</td>
                                    <td class="text-right">{{ number_format($pendingQty, 3) }}</td>
                                    <td>
                                        <span class="badge {{ $statusClass }}">{{ $statusText }}</span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-light">
                                    <td colspan="5" class="text-right"><strong>Total:</strong></td>
                                    <td class="text-right"><strong>{{ number_format($request->details->sum('requested_quantity'), 3) }}</strong></td>
                                    <td class="text-right"><strong>{{ number_format($request->details->sum('transferred_quantity'), 3) }}</strong></td>
                                    <td class="text-right"><strong>{{ number_format($request->details->sum('requested_quantity') - $request->details->sum('transferred_quantity'), 3) }}</strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <hr>

                    @if($request->status != 'Draft')
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <strong>Requested By:</strong> {{ $request->user->name ?? '-' }}<br>
                                <strong>Date Time:</strong> {{ \Carbon\Carbon::parse($request->created_at)->format('d-m-Y H:i:s') ?? '-' }}<br>
                            </div>
                            <div class="col-md-6">
                                <strong>Confirmed By:</strong> {{ $request->confirmUser->name ?? '-' }}<br>
                                <strong>Date Time:</strong> 
                                {{ $request->confirm_date ? \Carbon\Carbon::parse($request->confirm_date)->format('d-m-Y') : '-' }} 
                                {{ $request->confirm_time ?? '-' }}<br>
                            </div>
                        </div>
                    @endif

                    <br>

                    <div class="row mt-3">
                        <div class="col-md-12 text-end">
                            <a href="{{ url('request-product-transfer/list') }}" class="btn btn-secondary">Back to List</a>
                            <!-- @if($request->status == 'Draft')
                                <a href="{{ route('product-transfer-request.edit', $request->id) }}" class="btn btn-warning">Edit Request</a>
                            @endif -->
                           
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        $('#value-table').DataTable({
            "order": [[0, 'asc']],
          
            "language": {
                "emptyTable": "No items found"
            }
        });
    });
</script>
@endsection