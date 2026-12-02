@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Inter-branch stock transfer</h1></div><div class="mz-right">@include('partials.back-link', ['url' => route('inter-branch-stock-transfer.index')])</div></div>
      <div class="mz-card">
        <div class="skin-body">

                    

                    @if($message = Session::get('success'))
                    <div class="alert alert-success">
                        <p>{{ $message }}</p>
                    </div>
                    @endif

                    <div class="row mb-4">

                        <div class="col-md-6">
                            <strong>Transfer No:</strong> {{ $transfer->invoice_no }}<br>
                            <strong>Date:</strong> {{ $transfer->transfer_date }}<br>
                            <strong>Time:</strong> {{ $transfer->transfer_time }}<br>
                            <strong>Status:</strong> {{ $transfer->status }}<br>
                        </div>

                        <div class="col-md-6">
                            <strong>From Branch:</strong> {{ $transfer->fromBranch->branch_name ?? '-' }}<br>
                            <strong>To Branch:</strong> {{ $transfer->toBranch->branch_name ?? '-' }}<br>
                            <strong>From Location:</strong> {{ $transfer->fromLocation->name ?? '-' }}<br>
                            <strong>To Location:</strong> {{ $transfer->toLocation->name ?? '-' }}<br>
                        </div>

                        @if($transfer->narration)
                        <div class="col-md-12 mt-2">
                            <strong>Narration:</strong> {{ $transfer->narration }}
                        </div>
                        @endif

                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover" id="value-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Product</th>
                                    <th>Unit</th>
                                 
                                    <th>Quantity</th>
                                    <th>Transferred Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transfer->detail as $key => $item)
                                <tr>
                                    <td>{{ $key + 1 }}</td>
                                    <td>{{ $item->product->name ?? '-' }}</td>
                                    <td>{{ $item->unit->name ?? '-' }}</td>
                                    <td>{{ number_format($item->quantity, 3) }}</td>
                                    <td>{{ number_format($item->transferred_quantity, 3) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <hr>

                   

                  
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

@endsection