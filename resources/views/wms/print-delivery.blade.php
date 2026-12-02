@extends('wms.print')
@section('body')
  <h3 class="sec">Goods loaded</h3>
  <table class="g">
    <thead><tr><th class="c">#</th><th>Order</th><th>Customer</th><th>Type</th><th>Carton / item / pallet</th><th>Contents</th><th class="r">Qty</th></tr></thead>
    <tbody>
      @foreach($d->details as $i => $l)
        @php
          $o = $orders[$l->order_id] ?? null; $type = strtolower((string) $l->type);
          $ref = $type === 'carton' ? $l->carton_barcode : ($type === 'item' ? ($items[$l->item_id] ?? 'Item #' . $l->item_id) : ($pallets[$l->pallet_id] ?? 'Pallet #' . $l->pallet_id));
          $contents = $type === 'carton' ? collect($cartonItems[$l->carton_barcode] ?? [])->groupBy('item_id')->map(fn ($g, $it) => ($cItems[$it] ?? '#' . $it) . ' × ' . $q($g->sum('qty')))->implode(', ') : '';
        @endphp
        <tr><td class="c">{{ $i + 1 }}</td><td class="b">{{ $o->doc_number ?? $l->doc_number }}@if($o && $o->reference_no)<div style="font-weight:400;color:#6b7280">{{ $o->reference_no }}</div>@endif</td>
          <td>{{ optional(optional($o)->customer)->name }}</td><td>{{ ucfirst($type) }}</td><td class="b">{{ $ref }}</td><td>{{ $contents }}</td><td class="r b">{{ $q($l->qty) }}</td></tr>
      @endforeach
    </tbody>
    <tfoot><tr><td colspan="6">Total — {{ $d->details->count() }} line(s)</td><td class="r">{{ $q($d->details->sum('qty')) }}</td></tr></tfoot>
  </table>
  <div class="note">Gate pass: the vehicle above may leave the premises with the goods listed. Received in good order and condition unless noted below.</div>
@endsection
