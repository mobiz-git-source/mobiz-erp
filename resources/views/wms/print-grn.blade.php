@extends('wms.print')
@section('body')
  @php $t = ['asn' => 0, 'rcv' => 0, 'dmg' => 0, 'cbm' => 0, 'net' => 0, 'gross' => 0]; @endphp
  @foreach($h->subheaders as $i => $sub)
    <h3 class="sec">Container {{ $i + 1 }}{{ $sub->container_no ? ' — ' . $sub->container_no : '' }}</h3>
    <div class="meta">
      <div><b>Container / seal</b>{{ $sub->container_no ?: '—' }}{{ $sub->seal ? ' / ' . $sub->seal : '' }}</div>
      <div><b>Vessel / voyage</b>{{ $sub->vessel_name ?: '—' }}{{ $sub->voyage ? ' / ' . $sub->voyage : '' }}</div>
      <div><b>HBL / MBL</b>{{ $sub->hbl_no ?: '—' }}{{ $sub->mbl_no ? ' / ' . $sub->mbl_no : '' }}</div>
      <div><b>Bill of Entry</b>{{ $sub->be_no ?: '—' }}{{ $sub->be_date ? ' · ' . sys_date($sub->be_date) : '' }}</div>
    </div>
    <table class="g">
      <thead><tr><th class="c">#</th><th>Item</th><th>Unit</th><th class="r">Expected</th><th class="r">Received</th><th class="r">Damaged</th><th class="r">Short / excess</th><th>L × W × H (cm)</th><th class="r">Unit CBM</th><th class="r">CBM</th><th class="r">Unit wt (kg)</th><th class="r">Net wt (kg)</th><th class="r">Gross wt (kg)</th><th>COO</th><th>Batch</th><th>Expiry</th><th>Pallet</th><th>Location</th><th>Remarks</th></tr></thead>
      <tbody>
        @foreach($sub->details as $j => $d)
          @php
            $diff = (float) $d->receive_qty + (float) $d->damage_qty - (float) $d->qty;
            $t['asn'] += (float) $d->qty; $t['rcv'] += (float) $d->receive_qty; $t['dmg'] += (float) $d->damage_qty;
            // (2026-11-18) storage is billed on CBM: received qty x unit CBM
            $lineCbm = (float) $d->receive_qty * (float) $d->unit_volume; $t['cbm'] += $lineCbm;
            $lineNet = (float) $d->receive_qty * (float) $d->unit_weight; $t['net'] += $lineNet; $t['gross'] += (float) $d->gross_weight;
            $dims = ((float) $d->length && (float) $d->width && (float) $d->height) ? $q($d->length) . ' × ' . $q($d->width) . ' × ' . $q($d->height) : '';
            $loc = collect($put[$d->id] ?? [])->groupBy('bin_id')->map(fn ($g, $b) => ($bins[$b] ?? '#' . $b) . ' (' . $q($g->sum('qty')) . ')')->implode(', ');
            $left = (float) $d->receive_qty - collect($put[$d->id] ?? [])->sum('qty');
            if ($left > 0.0005 && $d->bin_id) $loc .= ($loc ? ', ' : '') . ($bins[$d->bin_id] ?? '') . ' (' . $q($left) . ')';
          @endphp
          <tr><td class="c">{{ $j + 1 }}</td><td class="b">{{ $items[$d->item_id] ?? 'Item #' . $d->item_id }}</td><td>{{ $units[$d->getRawOriginal('unit')] ?? '' }}</td>
            <td class="r">{{ (float) $d->qty ? $q($d->qty) : '—' }}</td><td class="r b">{{ $q($d->receive_qty) }}</td><td class="r">{{ (float) $d->damage_qty ? $q($d->damage_qty) : '' }}</td>
            <td class="r">{{ (float) $d->qty && abs($diff) > 0.0005 ? ($diff > 0 ? '+' : '') . $q($diff) : '' }}</td>
            <td>{{ $dims }}</td><td class="r">{{ (float) $d->unit_volume ? rtrim(rtrim(number_format((float) $d->unit_volume, 6), '0'), '.') : '' }}</td>
            <td class="r b">{{ $lineCbm ? rtrim(rtrim(number_format($lineCbm, 4), '0'), '.') : '' }}</td>
            <td class="r">{{ (float) $d->unit_weight ? $q($d->unit_weight) : '' }}</td><td class="r">{{ $lineNet ? $q($lineNet) : '' }}</td><td class="r">{{ (float) $d->gross_weight ? $q($d->gross_weight) : '' }}</td>
            <td>{{ $d->coo }}</td><td>{{ $d->batch }}</td><td>{{ $d->expiry ? sys_date($d->expiry) : '' }}</td><td>{{ $d->pallet_id }}</td><td>{{ $loc }}</td><td>{{ trim(($d->damage_reason ?? '') . (($d->damage_reason ?? '') && $d->damage_remarks ? ' — ' : '') . $d->damage_remarks) }}
              @foreach(($photos[$d->id] ?? []) as $ph)<a href="{{ route('wms.damage-photo', $ph) }}" target="_blank"><img src="{{ route('wms.damage-photo', $ph) }}" alt="damage" style="height:34px;margin:2px 2px 0 0;border:1px solid #ddd;border-radius:3px"></a>@endforeach</td></tr>
        @endforeach
      </tbody>
    </table>
  @endforeach
  <table class="g"><tfoot><tr><td>Total</td><td class="r" style="width:120px">Expected {{ $q($t['asn']) }}</td><td class="r" style="width:120px">Received {{ $q($t['rcv']) }}</td><td class="r" style="width:120px">Damaged {{ $q($t['dmg']) }}</td><td class="r" style="width:140px">CBM {{ rtrim(rtrim(number_format($t['cbm'], 4), '0'), '.') ?: '0' }}</td><td class="r" style="width:140px">Net {{ $q($t['net']) }} kg</td><td class="r" style="width:140px">Gross {{ $q($t['gross']) }} kg</td></tr></tfoot></table>
  <div class="note">Goods are held on behalf of the customer under the warehouse terms and conditions. Quantities are as counted on receipt; damages and discrepancies are noted above.</div>
@endsection
