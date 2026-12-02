@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="card">
      <div class="card-body">
        <h4>Gatepass {{ $delivery->gatepass_no }}</h4>
        <p><strong>Customer:</strong> {{ $delivery->customer->name ?? '-' }}</p>
        <p><strong>Date:</strong> {{ $delivery->delivery_date }}</p>
        <p><strong>Status:</strong> {{ $delivery->status }}</p>

        <table class="table table-bordered mt-3">
          <thead>
            <tr>
              <th>Barcode</th>
              <th>Description</th>
              <th>Order Qty</th>
              <th>Del. Qty</th>
              <th>CBM</th>
              <th>Weight</th>
            </tr>
          </thead>
          <tbody>
            @foreach($delivery->details as $d)
            <tr>
              <td>{{ $d->barcode }}</td>
              <td>{{ $d->description }}</td>
              <td>{{ $d->order_qty }}</td>
              <td>{{ $d->del_qty }}</td>
              <td>{{ $d->cbm }}</td>
              <td>{{ $d->weight }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>

        <a href="{{ url('delivery/'.$delivery->id.'/print') }}" class="btn btn-primary">Print</a>
      </div>
    </div>
  </div>
</div>
@endsection
