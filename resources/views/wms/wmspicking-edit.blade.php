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
              <div class="wk-head"><h4 class="card-title">Update Picking Details</h4><div class="wk-back">@include('partials.back-link', ['url' => route('picking.index')])</div></div>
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
          <form id="pickingForm" method="POST" action="">
            @csrf
            <input type="hidden" name="idempotency_token" id="picking_idempotency_token" value="{{ \Illuminate\Support\Str::uuid() }}">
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
                  <td>
                    <input type="number" 
                           name="picking_qty[{{ $detail->id }}]" 
                           value="{{ $detail->picking_qty }}" 
                           class="form-control picking-input" 
                           max="{{ $detail->qty }}" 
                           min="0">
                  </td>
                  <td>{{ $detail->coo }}</td>
                  <td>{{ $detail->be_number }}</td>
                  <td>{{ $detail->serial_barcode }}</td>
                  <td>{{ $detail->batch }}</td>
                  <td>{{ $detail->expiry }}</td>
                  <td>{{ $detail->pallet_id }}</td>
                </tr>
                @empty
                <tr>
                  <td colspan="10" class="text-center">No details found</td>
                </tr>
                @endforelse
              </tbody>
            </table>

          <div class="mt-3">
  <button type="button" class="btn btn-primary" id="updateBtn">Update</button>
  <button type="button" class="btn btn-success" id="completeBtn">Complete</button>
</div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<script>
  // Prevent entering qty > allowed
  document.querySelectorAll('.picking-input').forEach(input => {
    input.addEventListener('input', function() {
      let max = parseInt(this.getAttribute('max'));
      if (parseInt(this.value) > max) {
        alert("Picking Qty cannot be greater than Ordered Qty!");
        this.value = max;
      }
    });
  });

  // ✅ Fresh idempotency token per button click — double-click on the same
  // button is blocked, but Update-then-Complete on the same page load works.
  function generateUUID() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      const r = Math.random() * 16 | 0;
      const v = c === 'x' ? r : (r & 0x3 | 0x8);
      return v.toString(16);
    });
  }

  document.getElementById('updateBtn').addEventListener('click', function () {
    document.getElementById('picking_idempotency_token').value = generateUUID();
    const form = document.getElementById('pickingForm');
    form.action = "{{ route('picking.update', $master->id) }}";
    form.submit();
  });

  document.getElementById('completeBtn').addEventListener('click', function () {
    if (!confirm('Complete this picking process? This cannot be undone.')) {
      return;
    }
    document.getElementById('picking_idempotency_token').value = generateUUID();
    const form = document.getElementById('pickingForm');
    form.action = "{{ route('picking.complete', $master->id) }}";
    form.submit();
  });
</script>

@endsection
