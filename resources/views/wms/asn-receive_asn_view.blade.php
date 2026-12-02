@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('wms.partials-skin')
<div class="main-panel mz-panel wms-skin">
  <div class="content-wrapper">
    @include('wms.partials-nav', ['flash' => ['success', 'info', 'error'], 'flashErrors' => true])
    <div class="card">
      <div class="card-body">
<div class="wk-back wk-abs">@include('partials.back-link', ['url' => route('receive.index')])</div>
        
        {{-- HEADER INFO --}}
        <h4>ASN Receive - {{ $header->doc_number }}</h4>
        <p><strong>Customer:</strong> {{ $header->customer->name ?? '-' }}</p>
        <p><strong>User:</strong> {{ $header->user->name ?? '-' }}</p>
        <p><strong>Status:</strong> {{ $header->status }}</p>
        <hr>

        {{-- LOOP SUBHEADERS --}}
       @foreach($header->receiveSubheaders as $sIndex => $subheader)
  <div class="mb-3 p-2 border rounded bg-light">
    <div class="row mb-1">
      <div class="col-md-2 fw-bold">Vessel</div>
      <div class="col-md-2">{{ $subheader->vessel_name ?? '-' }}</div>
      <div class="col-md-2 fw-bold">Voyage</div>
      <div class="col-md-2">{{ $subheader->voyage ?? '-' }}</div>
      <div class="col-md-2 fw-bold">HBL No</div>
      <div class="col-md-2">{{ $subheader->hbl_no ?? '-' }}</div>
    </div>
    <div class="row mb-1">
      <div class="col-md-2 fw-bold">MBL No</div>
      <div class="col-md-2">{{ $subheader->mbl_no ?? '-' }}</div>
      <div class="col-md-2 fw-bold">BE No</div>
      <div class="col-md-2">{{ $subheader->be_no ?? '-' }}</div>
      <div class="col-md-2 fw-bold">BE Date</div>
      <div class="col-md-2">{{ $subheader->be_date ?? '-' }}</div>
    </div>
    <div class="row mb-1">
      <div class="col-md-2 fw-bold">Container Type</div>
      <div class="col-md-2">{{ $subheader->containerType->name ?? '-' }}</div>
      <div class="col-md-2 fw-bold">Container</div>
      <div class="col-md-2">{{ $subheader->container_no ?? '-' }}</div>
      <div class="col-md-2 fw-bold">Seal</div>
      <div class="col-md-2">{{ $subheader->seal ?? '-' }}</div>
    </div>
  </div>



          {{-- DETAILS TABLE --}}
          <h6 class="mt-2">Details</h6>
          <table class="table table-bordered table-sm">
            <thead>
              <tr>
                <th>#</th>
                <th>Item</th>
                <th>Description</th>
                <th>ASN Qty</th>
                <th>Received Qty</th>
                <th>Damaged Qty</th>
                <th>Package Type</th>
                <th>L × W × H (cm)</th>
                <th>Unit CBM</th>
                <th>CBM</th>
                <th>Unit Wt (kg)</th>
                <th>Net Wt (kg)</th>
                <th>Gross Wt (kg)</th>
                <th>Price</th>
                <th>Serial</th>
                <th>Exp Date</th>
              </tr>
            </thead>
            <tbody>
              @php
                $totalAsnQty = 0;
                $totalReceiveQty = 0;
                $totalDamaged = 0;
                $totalVolume = 0;
                $totalNetWeight = 0;
                $totalGrossWeight = 0;
                $totalPrice = 0; 
                
              @endphp

              @foreach($subheader->receiveDetails as $i => $d)
                @php
                  $exptQty    = $d->asnSubheaderDetail->qty ?? 0; 
                  // (2026-11-18) net = unit weight x received qty; gross = as entered on receiving (was unit weight x qty for both)
                  $netWeight = (float) ($d->unit_weight ?? 0) * (float) ($d->receive_qty ?? 0);
                  $grossWeight = (float) ($d->gross_weight ?? 0);
                @endphp
                <tr>
                  <td>{{ $i+1 }}</td>
                  <td>{{ $d->product->name ?? '-' }}</td>
                  <td>{{ $d->description }}</td>
                    <td>{{ $exptQty }}</td> 
                  <td>{{ $d->receive_qty }}</td>
                  <td>{{ (float) ($d->damage_qty ?? $d->qty_damaged ?? 0) }}
                    {{-- (2026-11-18) damage reason, remarks and photos --}}
                    @if(!empty($d->damage_reason) || !empty($d->damage_remarks))<div style="font-size:.75rem;color:#b91c1c">{{ trim(($d->damage_reason ?? '') . (!empty($d->damage_reason) && !empty($d->damage_remarks) ? ' — ' : '') . ($d->damage_remarks ?? '')) }}</div>@endif
                    @foreach(($photos[$d->id] ?? []) as $ph)<a href="{{ route('wms.damage-photo', $ph) }}" target="_blank"><img src="{{ route('wms.damage-photo', $ph) }}" alt="damage photo" style="height:40px;margin:2px 2px 0 0;border:1px solid #ddd;border-radius:4px"></a>@endforeach
                  </td>
                  <td>{{ $d->package_type ?? '-' }}</td>
                  {{-- (2026-11-18) dimensions, unit CBM and the line's CBM (received qty x unit CBM) --}}
                  <td>{{ ((float) $d->length && (float) $d->width && (float) $d->height) ? ((float) $d->length . ' × ' . (float) $d->width . ' × ' . (float) $d->height) : '' }}</td>
                  <td>{{ rtrim(rtrim(number_format((float) ($d->unit_volume ?? 0), 6), '0'), '.') ?: '0' }}</td>
                  <td><b>{{ rtrim(rtrim(number_format((float) ($d->receive_qty ?? 0) * (float) ($d->unit_volume ?? 0), 4), '0'), '.') ?: '0' }}</b></td>
                  <td>{{ (float) ($d->unit_weight ?? 0) }}</td>
                  <td>{{ $netWeight }}</td>
                  <td>{{ $grossWeight }}</td>
                  <td>{{ $d->price }}</td>
                  <td>{{ $d->serial_no }}</td>
                  <td>{{ $d->expiry }}</td>
                </tr>

                @php
                  $totalAsnQty += $exptQty;
                  $totalReceiveQty += $d->receive_qty ?? 0;
                  $totalDamaged += $d->qty_damaged ?? 0;
                  $totalVolume += (float) ($d->receive_qty ?? 0) * (float) ($d->unit_volume ?? 0);   // (2026-11-18) was the sum of unit volumes
                  $totalNetWeight += $netWeight;
                  $totalGrossWeight += $grossWeight;
                   $totalPrice += $d->price ?? 0;
                @endphp
              @endforeach
            </tbody>
            <tfoot>
              <tr>
                <th colspan="3" class="text-end">Total</th>
                <th>{{ $totalAsnQty }}</th>
                <th>{{ $totalReceiveQty }}</th>
                <th>{{ $totalDamaged }}</th>
                <th>-</th>
                <th></th>
                <th></th>
                <th>{{ rtrim(rtrim(number_format((float) $totalVolume, 4), '0'), '.') ?: '0' }}</th>
                <th></th>
                <th>{{ $totalNetWeight }}</th>
                <th>{{ $totalGrossWeight }}</th>
                <th>{{ $totalPrice }}</th>
                <th colspan="4"></th>
              </tr>
            </tfoot>
          </table>
        @endforeach

<a href="{{ url('receive-asn/'.$header->id.'/print') }}" target="_blank" class="btn btn-primary">Print</a>
      </div>
    </div>
  </div>
</div>
@endsection
