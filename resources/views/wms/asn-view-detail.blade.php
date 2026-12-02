@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">
        <h4 class="card-title">Subheader Detail</h4>

        <p><strong>Vessel:</strong> {{ $subheader->vessel_name }}</p>
        <p><strong>Voyage:</strong> {{ $subheader->voyage }}</p>
        <p><strong>Shipping line:</strong> {{ $subheader->shipping_line }}</p>
        <p><strong>Port of loading / discharge:</strong> {{ $subheader->pol }}{{ $subheader->pod ? ' → ' . $subheader->pod : '' }}</p>
        <p><strong>ETA:</strong> {{ $subheader->eta ? sys_date($subheader->eta) : '' }}</p>
        <p><strong>Container No:</strong> {{ $subheader->container_no }}</p>

        <h5>Details</h5>
        <table class="table table-bordered table-sm">
          <thead>
            <tr>
              <th>#</th>
              <th>Item</th>
              <th>Description</th>
              <th>Qty</th>
              <th>Price</th>
              <th>Serial</th>
            </tr>
          </thead>
          <tbody>
            @foreach($details as $i => $d)
            <tr>
              <td>{{ $i+1 }}</td>
              <td>{{ $d->item_id }}</td>
              <td>{{ $d->description }}</td>
              <td>{{ $d->qty }}</td>
              <td>{{ $d->price }}</td>
              <td>{{ $d->serial_no }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>

      </div>
    </div>
  </div>
</div>
</div>

@endsection
