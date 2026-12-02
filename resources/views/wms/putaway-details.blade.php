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
        <div class="wk-head"><h4 class="card-title">Putaway Details - {{ $header->doc_number ?? '' }}</h4><div class="wk-back" style="gap:8px">@if($header->status != 2)<a href="{{ route('receive.edit', $header->id) }}" class="btn btn-sm btn-light"><i class="mdi mdi-pencil"></i> Edit receipt</a>@endif <a href="{{ route('wms.print.grn', $header->id) }}" target="_blank" class="btn btn-sm btn-light"><i class="mdi mdi-printer"></i> GRN</a> @include('partials.back-link', ['url' => route('receive.index')])</div></div>

        <form action="{{ route('putaway.saveDetails', $header->id) }}" method="POST">
          @csrf
          <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
          <div class="table-responsive">
            <table class="table table-hover" id="value-table">
              <thead>
                <tr>
                  <th>Product</th>
                  <th>Unit</th>
                  <th>Received Qty</th>
                  <th>Putaway Qty</th>
                  <th>Balance Qty</th>
                  <th>Putaway Bin</th>
                  <th>Warehouse</th>
                </tr>
              </thead>

              <tbody>
              @foreach($details as $index => $detail)
                @php 
                  $putaways   = $detail->putawayDetails; 
                  $putawayQty = $detail->total_putaway_qty ?? 0;
                    $balanceQty = $detail->balance_qty ?? ($detail->receive_qty - ($detail->total_putaway_qty ?? 0));
                @endphp

                <tr>
                  {{-- Hidden fields --}}
                  <input type="hidden" name="rows[{{ $index }}][detail_id]" value="{{ $detail->id }}">
                  <input type="hidden" name="rows[{{ $index }}][item_id]" value="{{ $detail->item_id }}">
                  <input type="hidden" name="rows[{{ $index }}][unit]" value="{{ optional($detail->unitData)->id ?? $detail->getRawOriginal('unit') }}">


                  {{-- Product --}}
                  <td>
                    <input type="text" class="form-control" value="{{ optional($detail->product)->name ?? 'Item #' . $detail->item_id }}" readonly>
                  </td>
                   <td>
                    <input type="text" class="form-control" value="{{ optional($detail->unitData)->name ?? optional(\App\Models\Unit::find($detail->getRawOriginal('unit')))->name ?? '—' }}" readonly>
                  </td>

                  {{-- Received Qty --}}
                  <td>
                    <input type="number" class="form-control" 
                           name="rows[{{ $index }}][receive_qty]" 
                           value="{{ $detail->receive_qty }}" readonly>
                  </td>

                  {{-- Putaway Qty --}}
                  <td>
                    <input type="number" class="form-control putaway-input" 
                           name="rows[{{ $index }}][putaway_qty]" 
                           value="{{ $putawayQty }}" min="0" readonly>
                  </td>

                  {{-- Balance Qty --}}
          <td>        <input type="number" class="form-control balance-input" 
       name="rows[{{ $index }}][balance_qty]"   
       value="{{ $balanceQty }}" readonly></td>


                  {{-- Putaway Bin --}}
                  <td>
                    <input type="hidden" name="rows[{{ $index }}][putaway_bin_id]" 
                           value="{{ optional(optional($putaways->first())->bin)->id ?? '' }}">
                    {{ optional(optional($putaways->first())->bin)->name ?? '-' }}
                  </td>

                  {{-- Warehouse (display only, not posted) --}}
                  <td>
                    @if($putaways->isNotEmpty())
                      {{ optional(optional(optional($putaways->first())->bin)->parent)->name ?? '-' }}
                    @else
                      {{ optional($detail->bin->parent)->name ?? '-' }}
                    @endif
                  </td>

                  {{-- Extra fields --}}
                  <input type="hidden" name="rows[{{ $index }}][asn_bin_id]" value="{{ optional($detail->bin)->id ?? '' }}">
                  <input type="hidden" name="rows[{{ $index }}][coo]" value="{{ $detail->coo }}">
                  <input type="hidden" name="rows[{{ $index }}][currency]" value="{{ $detail->currency }}">
                  <input type="hidden" name="rows[{{ $index }}][price]" value="{{ $detail->price }}">
                  <input type="hidden" name="rows[{{ $index }}][serial_no]" value="{{ $detail->serial_no }}">
                  <input type="hidden" name="rows[{{ $index }}][pallet_id]" value="{{ $detail->pallet_id }}">
                  <input type="hidden" name="rows[{{ $index }}][unit_weight]" value="{{ $detail->unit_weight }}">
                  <input type="hidden" name="rows[{{ $index }}][unit_volume]" value="{{ $detail->unit_volume }}">
                  <input type="hidden" name="rows[{{ $index }}][length]" value="{{ $detail->length }}">
                  <input type="hidden" name="rows[{{ $index }}][width]" value="{{ $detail->width }}">
                  <input type="hidden" name="rows[{{ $index }}][height]" value="{{ $detail->height }}">
                  <input type="hidden" name="rows[{{ $index }}][storage_basis]" value="{{ $detail->storage_basis }}">
                  <input type="hidden" name="rows[{{ $index }}][serial_barcode]" value="{{ $detail->serial_barcode }}">
                  <input type="hidden" name="rows[{{ $index }}][batch]" value="{{ $detail->batch }}">
                  <input type="hidden" name="rows[{{ $index }}][expiry]" value="{{ $detail->expiry }}">
                  <input type="hidden" name="rows[{{ $index }}][damage_remarks]" value="{{ $detail->damage_remarks }}">
                  <input type="hidden" name="rows[{{ $index }}][excess_flag]" value="{{ $detail->excess_flag }}">
                  <input type="hidden" name="rows[{{ $index }}][package_type_id]" value="{{ $detail->package_type_id }}">
                  <input type="hidden" name="rows[{{ $index }}][gross_weight]" value="{{ $detail->gross_weight }}">
                    <input type="hidden" name="rows[{{ $index }}][damage_flag]" value="{{ $detail->damage_flag }}">
                  <input type="hidden" name="rows[{{ $index }}][damage_qty]" value="{{ $detail->damage_qty }}">


                </tr>
              @endforeach
              </tbody>

              <tfoot>
                <tr>
                  <td colspan="23" class="text-left">
  @if($header->status != 2)
       <button type="submit" class="btn btn-primary">Confirm to stock</button>
   @endif                  </td>
                </tr>
              </tfoot>
            </table>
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
  // Auto-update balance qty
  $(document).on('input', '.putaway-input', function () {
    let $row = $(this).closest('tr');
    let receiveQty = parseFloat($row.find('input[name*="[receive_qty]"]').val()) || 0;
    let putawayQty = parseFloat($(this).val()) || 0;
    let balanceQty = receiveQty - putawayQty;
    $row.find('.balance-input').val(balanceQty);
  });
});
</script>
@endsection
