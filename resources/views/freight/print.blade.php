@extends('wms.print')
@section('body')
  @php
    $C = \App\Http\Controllers\FreightForwardingController::class;
    $box = 'border:1px solid #c7cbd4;padding:7px 9px;font-size:8.8pt;white-space:pre-line;min-height:62px';
    $lbl = 'font-size:7.2pt;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px';
  @endphp

  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:8px">
    <div style="{{ $box }}"><div style="{{ $lbl }}">Shipper</div>{{ $s->shipper }}</div>
    <div style="{{ $box }}"><div style="{{ $lbl }}">Consignee</div>{{ $s->consignee }}</div>
    <div style="{{ $box }}"><div style="{{ $lbl }}">Notify party</div>{{ $s->notify_party ?: 'Same as consignee' }}</div>
  </div>

  <div class="meta">
    <div><b>{{ $L['vessel'] }} / {{ $L['voyage'] }}</b>{{ trim($s->vessel . ' ' . $s->voyage) ?: '—' }}</div>
    <div><b>{{ $L['pol'] }}</b>{{ $s->pol ?: '—' }}</div>
    <div><b>{{ $L['pod'] }}</b>{{ $s->pod ?: '—' }}</div>
    <div><b>Place of delivery</b>{{ $s->place_of_delivery ?: '—' }}</div>
    <div><b>ETD / ATD</b>{{ $s->etd ? sys_date($s->etd) : '—' }}{{ $s->atd ? ' / ' . sys_date($s->atd) : '' }}</div>
    <div><b>ETA / ATA</b>{{ $s->eta ? sys_date($s->eta) : '—' }}{{ $s->ata ? ' / ' . sys_date($s->ata) : '' }}</div>
    <div><b>Incoterm / freight</b>{{ $s->incoterm ?: '—' }}{{ $s->freight_terms ? ' · ' . ucfirst($s->freight_terms) : '' }}</div>
    <div><b>Booking no</b>{{ $s->booking_no ?: '—' }}</div>
  </div>

  <h3 class="sec">Cargo</h3>
  <table class="g">
    <thead><tr><th>Marks / container</th><th>Type</th><th>Seal</th><th>Description of goods</th><th class="r">Packages</th><th class="r">Gross kg</th><th class="r">CBM</th></tr></thead>
    <tbody>
      @forelse($containers as $c)
        <tr><td class="b">{{ $c->container_no }}</td><td>{{ $c->size_type }}</td><td>{{ $c->seal_no }}</td><td>{{ $loop->first ? $s->commodity : '' }}{{ $loop->first && $s->hs_code ? ' · HS ' . $s->hs_code : '' }}</td>
          <td class="r">{{ $c->packages ? $q($c->packages) : '' }}</td><td class="r">{{ $c->gross_weight ? $q($c->gross_weight) : '' }}</td><td class="r">{{ $c->volume_cbm ? $q($c->volume_cbm) : '' }}</td></tr>
      @empty
        <tr><td class="b">{{ $s->package_type ?: '—' }}</td><td></td><td></td><td>{{ $s->commodity }}{{ $s->hs_code ? ' · HS ' . $s->hs_code : '' }}</td><td class="r">{{ $s->packages ? $q($s->packages) : '' }}</td><td class="r">{{ $s->gross_weight ? $q($s->gross_weight) : '' }}</td><td class="r">{{ $s->volume_cbm ? $q($s->volume_cbm) : '' }}</td></tr>
      @endforelse
    </tbody>
    <tfoot><tr><td colspan="4">Total{{ $s->chargeable_weight ? ' · ' . ($s->mode === 'sea_lcl' ? 'W/M ' : 'chargeable ') . $q($s->chargeable_weight) . ($s->mode === 'sea_lcl' ? '' : ' kg') : '' }}{{ $s->dangerous_goods ? ' · DANGEROUS GOODS' : '' }}{{ $s->temperature ? ' · ' . $s->temperature : '' }}</td>
      <td class="r">{{ $s->packages ? $q($s->packages) . ' ' . $s->package_type : '' }}</td><td class="r">{{ $s->gross_weight ? $q($s->gross_weight) : '' }}</td><td class="r">{{ $s->volume_cbm ? $q($s->volume_cbm) : '' }}</td></tr></tfoot>
  </table>

  @if($type === 'arrival')
    <h3 class="sec">Charges payable before release</h3>
    <table class="g"><thead><tr><th>Charge</th><th>Basis</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Amount</th></tr></thead><tbody>
      @php $tot = 0; @endphp
      @foreach($charges->where('sell_rate', '>', 0) as $c)
        @php $a = $c->qty * $c->sell_rate * $c->ex_rate; $tot += $a; @endphp
        <tr><td>{{ $names[$c->charge_id] ?? $c->description }}{{ $c->description && isset($names[$c->charge_id]) ? ' — ' . $c->description : '' }}</td><td>{{ $c->basis }}</td><td class="r">{{ $q($c->qty) }}</td><td class="r">{{ number_format($c->sell_rate * $c->ex_rate, $dec) }}</td><td class="r b">{{ number_format($a, $dec) }}</td></tr>
      @endforeach
    </tbody><tfoot><tr><td colspan="4">Total (excluding VAT)</td><td class="r">{{ number_format($tot, $dec) }}</td></tr></tfoot></table>
    <div class="note">Your cargo has arrived / is arriving at {{ $s->pod }}{{ $s->eta ? ' on ' . sys_date($s->ata ?: $s->eta) : '' }}. Please arrange customs documents and payment so we can release the delivery order.{{ $s->free_days ? ' Free time: ' . $s->free_days . ' days; detention / demurrage applies after that.' : '' }}</div>
  @elseif($type === 'do')
    <div class="note">To the terminal / warehouse in charge: please deliver the cargo above to the bearer of this order on behalf of the consignee{{ $s->boe_no ? ', customs Bill of Entry ' . $s->boe_no . ($s->boe_date ? ' dated ' . sys_date($s->boe_date) : '') : '' }}.{{ $s->free_days ? ' Free days: ' . $s->free_days . '.' : '' }} Valid only with stamp and signature.</div>
  @elseif($type === 'booking')
    <div class="note">We confirm the booking above with {{ $s->carrier ?: 'the carrier' }}. Please deliver the cargo with all documents before the cut-off; sailing / flight dates are subject to the carrier's schedule.</div>
  @elseif($type === 'house')
    <div class="note">DRAFT {{ strtoupper($L['house']) }} {{ $s->hbl_no }} under {{ $L['master'] }} {{ $s->mbl_no }} — for checking only, not negotiable. Freight {{ $s->freight_terms ?: 'as arranged' }}.</div>
  @else
    <h3 class="sec">Charges</h3>
    <table class="g"><thead><tr><th>Charge</th><th>Vendor</th><th class="r">Qty</th><th class="r">Sell</th><th class="r">Cost</th><th class="r">Profit</th></tr></thead><tbody>
      @php $S = 0; $Cc = 0; @endphp
      @foreach($charges as $c)
        @php $a = $c->qty * $c->sell_rate * $c->ex_rate; $b = $c->qty * $c->cost_rate * $c->ex_rate; $S += $a; $Cc += $b; @endphp
        <tr><td>{{ $names[$c->charge_id] ?? $c->description }}</td><td>{{ $c->vendor }}</td><td class="r">{{ $q($c->qty) }}</td><td class="r">{{ number_format($a, $dec) }}</td><td class="r">{{ number_format($b, $dec) }}</td><td class="r b">{{ number_format($a - $b, $dec) }}</td></tr>
      @endforeach
    </tbody><tfoot><tr><td colspan="3">Total</td><td class="r">{{ number_format($S, $dec) }}</td><td class="r">{{ number_format($Cc, $dec) }}</td><td class="r">{{ number_format($S - $Cc, $dec) }}</td></tr></tfoot></table>
    @if($events->count())
      <h3 class="sec">Milestones</h3>
      <table class="g"><thead><tr><th>Date</th><th>Milestone</th><th>Location</th><th>Remarks</th></tr></thead><tbody>
        @foreach($events as $e)<tr><td>{{ sys_date($e->event_at) }} {{ \Carbon\Carbon::parse($e->event_at)->format('H:i') }}</td><td class="b">{{ $e->event }}</td><td>{{ $e->location }}</td><td>{{ $e->remarks }}</td></tr>@endforeach
      </tbody></table>
    @endif
  @endif
@endsection
