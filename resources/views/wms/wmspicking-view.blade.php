@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="col-12 grid-margin">
      <div class="card">
        <div class="card-body">

          <div class="row">
            <div class="col-md-12">
              <div class="wk-head"><h4 class="card-title">Picking Details</h4><div class="wk-back">@include('partials.back-link', ['url' => route('picking.index')])</div></div>
            </div>
            <div class="col-md-6 text-right">
              
            </div>
          </div>

          <hr>

          <!-- Master Info -->
          <div class="row mb-3">
            <div class="col-md-6">
              <strong>Date:</strong> {{ $master->created_at }}
            </div>
          
          </div>
          

          <!-- Details Table -->
          <h5>Details</h5>
          <table class="table table-sm table-bordered">
            <thead>
              <tr>
                <th>S No</th>
                <th>Item</th>
                <th>Qty</th>
                <th>Picking Qty</th>
                <th>COO</th>
                <th>BE Number</th>
                <th>Serial Barcode</th>
                <th>Batch</th>
                <th>Expiry</th>
                <th>Pallet</th>
              </tr>
            </thead>
            <tbody>
              @forelse($master->details as $i => $detail)
              <tr>
                <td>{{ $i+1 }}</td>
                <td>{{ $detail->item->name ?? 'N/A' }}</td>
                <td>{{ $detail->qty }}</td>
                <td>{{ $detail->picking_qty }}</td>
                <td>{{ $detail->coo }}</td>
                <td>{{ $detail->be_number }}</td>
                <td>{{ $detail->serial_barcode }}</td>
                <td>{{ $detail->batch }}</td>
                <td>{{ $detail->expiry }}</td>
                <td>{{ $detail->pallet_id }}</td>
              </tr>
              @empty
              <tr>
                <td colspan="9" class="text-center">No details found</td>
              </tr>
              @endforelse
            </tbody>
          </table>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
