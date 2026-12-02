@extends('wms.print')
@section('body')
  <h3 class="sec">Requested goods</h3>
  <table class="g">
    <thead><tr><th class="c">#</th><th>Item</th><th>COO</th><th>Bill of Entry</th><th>Batch</th><th>Expiry</th><th>Pallet</th><th class="r">Requested</th><th class="r">{{ $done ? 'Released' : 'Picked so far' }}</th></tr></thead>
    <tbody>
      @foreach($m->details as $i => $d)
        <tr><td class="c">{{ $i + 1 }}</td><td class="b">{{ optional($d->item)->name ?? 'Item #' . $d->item_id }}</td><td>{{ $d->coo }}</td><td>{{ $d->be_number }}</td><td>{{ $d->batch }}</td>
          <td>{{ $d->expiry ? sys_date($d->expiry) : '' }}</td><td>{{ $d->pallet_id }}</td><td class="r b">{{ $q($d->qty) }}</td><td class="r">{{ isset($picked[$d->id]) ? $q($picked[$d->id]) : '—' }}</td></tr>
      @endforeach
    </tbody>
    <tfoot><tr><td colspan="7">Total</td><td class="r">{{ $q($m->details->sum('qty')) }}</td><td class="r">{{ $picked->count() ? $q($picked->sum()) : '' }}</td></tr></tfoot>
  </table>
  <div class="note">The goods above are released from storage on the customer's instruction. Please check quantities on collection.</div>
@endsection
