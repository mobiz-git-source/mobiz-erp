@extends('layouts.layout')

@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flashErrors' => true])
    <div class="col-12 grid-margin">
      <div class="card">
        <div class="card-body">

          <div class="wk-head"><h4 class="card-title">Packing</h4><div class="wk-back">@include('partials.back-link', ['url' => route('picking.index')])</div></div>
          
          <h5>Packed Items</h5>

          <h6>Picking No: {{ $picking->invoice_no ?: 'PK-' . $picking->id }}</h6>
          <table class="table table-bordered">
            <thead>
              <tr>
               
              
              <th>Carton Barcode</th>
                <th>Item</th>
                <th>Qty</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($packingDetails as $detail)
                <tr>
               
                  <td>{{ $detail->cartoon_barcode }}</td>
                  <td>{{ $detail->item->name ?? '-' }}</td>
                  <td>{{ $detail->qty }}</td>
                  <td>{{ $detail->status }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
@if(session('error'))
    <div class="alert alert-danger">
        {{ session('error') }}
    </div>
@endif

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif
          <h5>Add Item</h5>
          <form method="POST" action="{{ route('packing.store', $picking->id) }}">
            @csrf
            <div class="row">
              <div class="col-md-3">
                <label>Item</label>
                <select name="item_id" id="item_id" class="form-control select2">
    <option value="">Select Item</option>
    @foreach(
        \App\Models\WmsPickingDetail::where('picking_master_id', $picking->id)
            ->with('item')
            ->select('item_id')
            ->distinct()
            ->get() as $pickingItem
    )
        <option value="{{ $pickingItem->item_id }}">
            {{ $pickingItem->item->name ?? '' }}
        </option>
    @endforeach
</select>
              </div>
              <div class="col-md-2">
    <label>Picked Qty</label>
    <input type="text" id="picked_qty" class="form-control" readonly>
</div>
              <div class="col-md-2">
                <label>Qty</label>
                <input type="number" name="qty" class="form-control" min="0" step="any">
              </div>
              <div class="col-md-3">
                <label>Carton Barcode</label>
                <input type="text" name="cartoon_barcode" class="form-control">
              </div>
              <div class="col-md-2">
                <button type="submit" class="btn btn-success mt-4">Submit</button>
              </div>
            </div>
          </form>

        

        </div>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
$(document).ready(function () {
    $('#item_id').on('change', function () {
        let itemId = $(this).val();
        let pickingId = "{{ $picking->id }}";

        if (itemId) {
            $.ajax({
                url: "{{ url('/packing/item-picked-qty') }}/" + pickingId + "/" + itemId,
                type: "GET",
                success: function (response) {
                    $('#picked_qty').val(response.qty + ' picked · ' + response.remaining + ' left to pack');
                    $('input[name="qty"]').attr('max', response.remaining).val(response.remaining > 0 ? response.remaining : '');
                }
            });
        } else {
            $('#picked_qty').val('');
        }
    });
});
</script>
<script>
$('form').on('submit', function (e) {
    e.preventDefault();

    let form = this;
    let pickingId = "{{ $picking->id }}";
    let itemId = $('#item_id').val();
    let enteredQty = $('input[name="qty"]').val();

    $.get("{{ url('/packing/check-qty') }}/" + pickingId + "/" + itemId + "/" + enteredQty,
        function (response) {
            if (response.valid) {
                form.submit(); // safe, submit form
            } else {
                alert(response.message); // show nice alert
            }
        }
    );
});
</script>

@endsection

