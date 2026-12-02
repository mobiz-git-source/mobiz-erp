@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="card">
      <div class="card-body">
        <div class="wk-head"><h4 class="card-title">Delivery Details</h4><div class="wk-back"><a href="{{ route('wms.print.delivery', $delivery->id) }}" target="_blank" class="btn btn-sm btn-light" style="margin-right:8px"><i class="mdi mdi-printer"></i> Print</a>@include('partials.back-link', ['url' => route('delivery.index')])</div></div>

        <p><strong>Reference:</strong> {{ $delivery->delivery_reference }}</p>
         <p><strong>Loading Type:</strong> {{ $delivery->loading_type }}</p>
        <p><strong>Vehicle:</strong> {{ $delivery->vehicle_no }}</p>
        <p><strong>Driver:</strong> {{ $delivery->driver }}</p>
        <p><strong>Status:</strong> {{ $delivery->status == 1 ? 'Pending' : 'Completed' }}</p>

        <hr>
        <h5>Order Details</h5>
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Order No</th>
              <th>Type</th>
              <th>Reference</th>
              <th>Qty</th>
            </tr>
          </thead>
          <tbody>
            @foreach($delivery->details as $d)
              <tr>
                <td>{{ $d->doc_number }}</td>
                <td>{{ ucfirst($d->type) }}</td>
                <td>
                  @if($d->type == 'carton') {{ $d->carton_barcode }}
                  @elseif($d->type == 'item') {{ $d->item->name ?? '' }}
                  @elseif($d->type == 'pallet') {{ $d->pallet->pallet_no ?? '' }}
                  @endif
                </td>
                <td>{{ $d->qty }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>

        <a href="{{ route('delivery.index') }}" class="btn btn-secondary">Back</a>
      </div>
    </div>
  </div>
</div>

@endsection
