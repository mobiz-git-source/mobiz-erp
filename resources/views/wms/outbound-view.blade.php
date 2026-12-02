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
              <div class="wk-head"><h4 class="card-title">Outbound Details</h4><div class="wk-back"><a href="{{ route('wms.print.outbound', $master->id) }}" target="_blank" class="btn btn-sm btn-light" style="margin-right:8px"><i class="mdi mdi-printer"></i> Print</a>@include('partials.back-link', ['url' => route('outbound.index')])</div></div>
            </div>
            <div class="col-md-6 text-right">
              
            </div>
          </div>

          <hr>

          <!-- Master Info -->
          <div class="row mb-3">
            <div class="col-md-6">
              <strong>Customer:</strong> {{ $master->customer->name ?? '—' }} &nbsp; · &nbsp; <strong>Doc Number:</strong> {{ $master->doc_number }}
            </div>
            <div class="col-md-6">
              <strong>Reference No:</strong> {{ $master->reference_no }}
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

          <div style="margin-top:22px">
            <div class="wk-head" style="margin-bottom:8px">
              <h5 style="margin:0">Pick plan @if($picklist)<span class="wl-sub" style="text-transform:none;letter-spacing:0;font-weight:600"> · picklist {{ $picklist->invoice_no }} · {{ !$picking ? 'reserved' : ($picking->status === 'Complete' ? 'picked' : 'picking') }}</span>@endif</h5>
              @if($picklist)<a href="{{ route('picklist.view', $picklist->id) }}" class="btn btn-sm btn-light">Open picklist</a>
              @else<a href="{{ route('outbound.create-picklist', $master->id) }}" class="btn btn-sm btn-primary">Create picklist</a>@endif
            </div>
            @if($picklist)
              @include('wms.partials-pickplan')
            @else
              <div class="mz-note">No picklist yet — creating it reserves this customer's stock and shows the bin to pick from for each line.</div>
            @endif
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
