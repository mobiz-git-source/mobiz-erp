@extends('wms.print')
@section('body')
  @php $gq = 0; $gc = 0; @endphp
  @foreach($asn->subheaders as $i => $sub)
    <h3 class="sec">Container {{ $i + 1 }}{{ $sub->container_no ? ' — ' . $sub->container_no : '' }}</h3>
    <div class="meta">
      <div><b>Container / type</b>{{ $sub->container_no ?: '—' }} {{ optional($sub->containerType)->name ? '· ' . $sub->containerType->name : '' }}</div>
      <div><b>Seal</b>{{ $sub->seal ?: '—' }}</div>
      <div><b>Vessel / voyage</b>{{ $sub->vessel_name ?: '—' }}{{ $sub->voyage ? ' / ' . $sub->voyage : '' }}</div>
      <div><b>HBL / MBL</b>{{ $sub->hbl_no ?: '—' }}{{ $sub->mbl_no ? ' / ' . $sub->mbl_no : '' }}</div>
      <div><b>Bill of Entry</b>{{ $sub->be_no ?: '—' }}</div><div><b>BoE date</b>{{ $sub->be_date ? sys_date($sub->be_date) : '—' }}</div>
      <div><b>Shipping line</b>{{ $sub->shipping_line ?: '—' }}</div><div><b>ETA</b>{{ $sub->eta ? sys_date($sub->eta) : '—' }}</div>
      <div><b>Port of loading</b>{{ $sub->pol ?: '—' }}</div><div><b>Port of discharge</b>{{ $sub->pod ?: '—' }}</div>
    </div>
    <table class="g">
      <thead><tr><th class="c">#</th><th>Item</th><th>Description</th><th>Unit</th><th class="r">Qty</th><th>COO</th><th>Batch</th><th>Expiry</th><th>Pallet</th><th class="r">Kg / unit</th><th class="r">CBM / unit</th><th class="r">Total CBM</th></tr></thead>
      <tbody>
        @foreach($sub->details as $j => $d)
          @php $cbm = (float) $d->qty * (float) $d->unit_volume; $gq += (float) $d->qty; $gc += $cbm; @endphp
          <tr><td class="c">{{ $j + 1 }}</td><td class="b">{{ $items[$d->item_id] ?? 'Item #' . $d->item_id }}</td><td>{{ $d->description }}</td><td>{{ $units[$d->unit] ?? '' }}</td>
            <td class="r b">{{ $q($d->qty) }}</td><td>{{ $d->coo }}</td><td>{{ $d->batch }}</td><td>{{ $d->expiry ? sys_date($d->expiry) : '' }}</td><td>{{ $d->pallet_id }}</td>
            <td class="r">{{ (float) $d->unit_weight ? $q($d->unit_weight) : '' }}</td><td class="r">{{ (float) $d->unit_volume ? $q($d->unit_volume) : '' }}</td><td class="r">{{ $cbm ? $q($cbm) : '' }}</td></tr>
        @endforeach
      </tbody>
    </table>
  @endforeach
  <table class="g"><tfoot><tr><td>Total — {{ $asn->subheaders->count() }} container(s), {{ $asn->subheaders->flatMap->details->count() }} line(s)</td><td class="r" style="width:110px">Qty {{ $q($gq) }}</td><td class="r" style="width:140px">CBM {{ $q($gc) }}</td></tr></tfoot></table>
@endsection
