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

          <div class="wk-head"><h4 class="card-title">ASN Detail</h4><div class="wk-back"><a href="{{ route('wms.print.asn', $asn->id) }}" target="_blank" class="btn btn-sm btn-light" style="margin-right:8px"><i class="mdi mdi-printer"></i> Print</a>@include('partials.back-link', ['url' => route('asn.index')])</div></div>
<p><strong>Customer:</strong> {{ $asn->customer->name ?? 'N/A' }}</p>
          <p><strong>Doc Number:</strong> {{ $asn->doc_number }}</p>

          <hr>

          <h5>Subheaders</h5>

          @forelse($asn->subheaders as $index => $subheader)
            {{-- Subheader Info Table --}}
            <table class="table table-bordered table-sm mb-2">
              <thead class="table-secondary">
                <tr>
                  <th>S No</th>
                  <th>Vessel Name</th>
                  <th>Voyage</th>
                  <th>Shipping line</th>
                  <th>Port of loading</th>
                  <th>Port of discharge</th>
                  <th>ETA</th>
                  <th>HBL No</th>
                  <th>MBL No</th>
                  <th>BE No</th>
                  <th>BE Date</th>
                  <th>Container Type</th>
                  <th>Container No</th>
                  <th>Seal</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $subheader->vessel_name ?? 'N/A' }}</td>
                  <td>{{ $subheader->voyage ?? 'N/A' }}</td>
                  <td>{{ $subheader->shipping_line ?: 'N/A' }}</td>
                  <td>{{ $subheader->pol ?: 'N/A' }}</td>
                  <td>{{ $subheader->pod ?: 'N/A' }}</td>
                  <td>{{ $subheader->eta ? sys_date($subheader->eta) : 'N/A' }}</td>
                  <td>{{ $subheader->hbl_no ?? 'N/A' }}</td>
                  <td>{{ $subheader->mbl_no ?? 'N/A' }}</td>
                  <td>{{ $subheader->be_no ?? 'N/A' }}</td>
                  <td>{{ $subheader->be_date ?? 'N/A' }}</td>
                  <td>{{ $subheader->containerType->name ?? 'N/A' }}</td>
                  <td>{{ $subheader->container_no ?? 'N/A' }}</td>
                  <td>{{ $subheader->seal ?? 'N/A' }}</td>
                </tr>
              </tbody>
            </table>

            {{-- Subheader Details Table --}}
           <h5>Details</h5>
            <table class="table table-bordered table-sm mb-4">
              <thead >
                <tr>
                  <th>#</th>
                  <th>Item</th>
                  <th>Unit</th>
                  <th>Description</th>
                  <th>PackageType</th>
                  <th>Qty</th>
                  <th>COO</th>
                  <th>Currency</th>
                  <th>Price</th>
                  <th>Serial No</th>
                  <th>Pallet ID</th>
                  <th>Unit Weight</th>
                  <th>Unit CBM</th>
                  <th>Gross Weight</th>
                  <th>Storage Basis</th>
                  <th>Serial Barcode</th>
                  <th>Batch</th>
                  <th>Expiry</th>
                </tr>
              </thead>
              <tbody>
                @foreach($subheader->details as $i => $d)
                  <tr>
                    <td>{{ $i+1 }}</td>
                    <td>{{ $d->product->name ?? ("Item #" . $d->item_id) }}</td>
                    <td>{{ $d->unitData->name ?? '-' }}</td>
                    <td>{{ $d->description }}</td>
                    <td>{{ $d->package->name ??'-'}}</td>
                    <td>{{ $d->qty }}</td>
                    <td>{{ $d->coo }}</td>
                    <td>{{ $d->currency }}</td>
                    <td>{{ $d->price }}</td>
                    <td>{{ $d->serial_no }}</td>
                    <td>{{ $d->pallet_id }}</td>
                    <td>{{ $d->unit_weight }}</td>
                    <td>{{ $d->unit_volume }}</td>
                    <td>{{ $d->gross_weight }}</td>
                    <td>{{ $d->storage_basis }}</td>
                    <td>{{ $d->serial_barcode }}</td>
                    <td>{{ $d->batch }}</td>
                    <td>{{ $d->expiry }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          @empty
            <p class="text-center">No subheaders found</p>
          @endforelse

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
