@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')

<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav')
    <div class="col-12 grid-margin createtable">
      <div class="card">
        <div class="card-body">
          <div class="wk-head"><h4 class="card-title">Putaway - {{ $header->doc_number }}</h4><div class="wk-back">@include('partials.back-link', ['url' => route('receive.index')])</div></div>
 @if ($errors->any())
          <div class="alert alert-danger">
            <ul>
              @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
              @endforeach 
            </ul>
          </div><br />
             @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Validation Error!</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

          @endif
          <form method="POST" action="{{ route('putaway.store', $header->id) }}">
            @csrf
            <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <input type="hidden" name="receive_reference_no" value="{{ $header->doc_number }}">

            <div class="table-responsive">
              <table class="table ">
                <thead>
                  <tr>
                    <th>S No</th>
                    <th>Item Code</th>
                    <th>Unit</th>
                    <th>Received Qty</th>
                    <th>Putaway Qty</th>
                    <th>Balance Qty</th>
                    <th>Qty</th>
                    <th>Bin</th>
                  </tr>
                </thead>
               <tbody>
@foreach($details as $index => $detail)
@php
    $recv   = (float)($detail->receive_qty ?? 0);
    $put    = (float)($detail->total_putaway_qty ?? 0);   // use sum from putaway details
    $balance = max($recv - $put, 0);
    $itemId = $detail->product_id ?? $detail->item_id ?? null;
    $unitId = $detail->unit ?? $detail->unit ?? null;
    $itemName = $detail->product->name ?? $detail->item->name ?? '-';
    $unitName = $detail->unitData->name ?? $detail->unit->name ?? '-';
@endphp

<tr>
  <td>{{ $index + 1 }}</td>

  <td>
    {{ $itemName }}
    <input type="hidden" name="rows[{{ $index }}][item_id]" value="{{ $itemId }}">
  </td>
   <td>
    {{ $unitName }}
    <input type="hidden" name="rows[{{ $index }}][unit]" value="{{ $unitId }}">
  </td>

  <td>
    {{ number_format($recv, 2) }}
    <input type="hidden" name="rows[{{ $index }}][receive_qty]" value="{{ $recv }}">
  </td>

  <td>
    {{ number_format($put, 2) }}
    <input type="hidden" name="rows[{{ $index }}][putaway_qty]" value="{{ $put }}">
  </td>

  <td>
    {{ $balance }}
    <input type="hidden" name="rows[{{ $index }}][balance_qty]" value="{{ $balance }}">
  </td>

  <td>
    <input type="hidden" name="rows[{{ $index }}][detail_id]" value="{{ $detail->id }}">
    <input type="number"
           name="rows[{{ $index }}][qty]"
           class="form-control qty-input"
           min="0"
           max="{{ $balance }}">
  </td>

  <td>
    <select name="rows[{{ $index }}][bin_id]" class="form-control" required>
      <option value="">Select Bin</option>
      @foreach($warehouses as $warehouse)
        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
      @endforeach
    </select>
  </td>
</tr>
@endforeach
</tbody>

              </table>
            </div>

            <div class="mt-3">
              <button type="submit" class="btn btn-success">Save </button>
            </div>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

@endsection
@section('scripts')
<script>
document.querySelectorAll('.qty-input').forEach(input => {
    input.addEventListener('input', function() {
        let max = parseInt(this.getAttribute('max')) || 0;
        let val = parseInt(this.value) || 0;
        if (val > max) {
            alert("Qty cannot be greater than Balance Qty (" + max + ")");
            this.value = max;
        }
    });
});
</script>
@endsection

