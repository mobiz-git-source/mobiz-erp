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
              <div class="wk-head"><h4 class="card-title">PickList Details</h4><div class="wk-back">@include('partials.back-link', ['url' => route('outbound.index')])</div></div>
            </div>
            <div class="col-md-6 text-right">
              
            </div>
          </div>

          <hr>

          <!-- Master Info -->
          <div class="row mb-3">
            <div class="col-md-6">
              <strong>Doc Number:</strong> {{ $master->doc_number }}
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
                 <th>Customer stock</th>
                <th>COO</th>
                <th>BE Number</th>
                <th>Serial Barcode</th>
                <th>Batch</th>
                <th>Expiry</th>
                <th>Pallet</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
               @php
                $canSubmit = true;
            @endphp
              @forelse($master->details as $i => $detail)
                @php
                    $enoughStock = (float) $detail->qty <= (float) $detail->cust_stock + 0.0005;
                    if(!$enoughStock) $canSubmit = false;
                @endphp
              <tr>
                <td>{{ $i+1 }}</td>
                <td>{{ $detail->item->name ?? 'N/A' }}</td>
                <td>{{ $detail->qty }}</td>
                <td>{{ rtrim(rtrim(number_format((float) $detail->cust_stock, 3), '0'), '.') ?: '0' }}</td>
                <td>{{ $detail->coo }}</td>
                <td>{{ $detail->be_number }}</td>
                <td>{{ $detail->serial_barcode }}</td>
                <td>{{ $detail->batch }}</td>
                <td>{{ $detail->expiry }}</td>
                <td>{{ $detail->pallet_id }}</td>
                <td> <a href="{{ route('item.stock-for-picklist', $detail->id) }}" 
   class="btn btn-sm btn-info btn-show-stock">
   Stock
</a></td>
              </tr>
              @empty
              <tr>
                <td colspan="9" class="text-center">No details found</td>
              </tr>
              @endforelse
            </tbody>
          </table>


<!-- Submit Button -->
@if(!$pickListExists && $canSubmit && $master->details->count() > 0)
    <form action="{{ route('picklist.store', $master->id) }}" method="POST">
        @csrf
                <input type="hidden" name="idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">

        <button type="submit" class="btn btn-success">
            Submit Picklist
        </button>
    </form>
@elseif($pickListExists)
    <div class="alert alert-info">
        Picklist already created for this Outbound.
    </div>
@else
    <div class="alert alert-warning">
        Cannot create picklist — this customer does not have enough stock for some items (only stock confirmed to stock for this customer counts).
    </div>
@endif

        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="stockModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content"></div>
    </div>
</div>
@endsection
@section('script')
<script>
$(document).on('click', '.btn-show-stock', function(e) {
    e.preventDefault();
    let url = $(this).attr('href');

    $.get(url, function(data) {
        $('#stockModal .modal-content').html(data);
        $('#stockModal').modal('show');
    });
});
</script>
@endsection


