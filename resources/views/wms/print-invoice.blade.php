@extends('wms.print')
@section('body')
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:10px">
    <div style="border:1px solid #c7cbd4;padding:8px 10px">
      <div style="font-size:7.4pt;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Bill to</div>
      <div style="font-size:11pt;font-weight:800;margin-top:2px">{{ $cust->name }}</div>
      @if($cust->address)<div style="white-space:pre-line;font-size:8.6pt;color:#374151">{{ $cust->address }}</div>@endif
      @if($cust->phone || $cust->email)<div style="font-size:8.6pt;color:#374151">{{ collect([$cust->phone, $cust->email])->filter()->implode(' · ') }}</div>@endif
      @if($cust->trn)<div style="font-size:8.6pt;font-weight:700;margin-top:2px">TRN {{ $cust->trn }}</div>@endif
    </div>
    <div style="border:1px solid #c7cbd4;padding:8px 10px;background:#f7f8fa">
      <div style="font-size:7.4pt;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em">Amount due</div>
      <div style="font-size:17pt;font-weight:800;margin-top:2px">{{ $inv->currency ?: 'AED' }} {{ number_format($inv->total, $dec) }}</div>
      <div style="font-size:8.3pt;color:#374151">{{ $words }}</div>
    </div>
  </div>

  {{-- (2026-11-21) freight invoices: the shipment(s) behind the job orders, labelled for the mode (sea / air / road / courier) --}}
  @foreach($shipments ?? [] as $sh)
    <div style="border:1px solid #c7cbd4;padding:6px 10px;margin-bottom:8px">
      <div style="font-size:7.4pt;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;margin-bottom:3px">Shipment {{ $sh['title'] }}</div>
      <div style="display:grid;grid-template-columns:repeat(2, 1fr);gap:2px 16px;font-size:8.4pt">
        @foreach($sh['rows'] as $k => $v)<div><span style="color:#6b7280">{{ $k }}:</span> <b>{{ $v }}</b></div>@endforeach
      </div>
    </div>
  @endforeach

  <table class="g">
    <thead><tr><th class="c">#</th><th>Description</th><th>Job order</th><th>Basis</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Taxable amount</th><th class="r">VAT {{ rtrim(rtrim(number_format($rate, 2), '0'), '.') }}%</th><th class="r">Total</th></tr></thead>
    <tbody>
      @foreach($lines as $i => $l)
        @php $amt = (float) $l->selling_amount; $vat = round($amt * $rate / 100, $dec); @endphp
        <tr>
          <td class="c">{{ $i + 1 }}</td>
          <td><b>{{ optional($l->charge)->name ?? ('Charge ' . $l->charge_code) }}</b>@if($l->asn_number)<div style="color:#6b7280;font-size:8pt">{{ $l->asn_number }}</div>@endif</td>
          <td>{{ optional($l->jobOrder)->job_number }}</td>
          <td>{{ $l->basis }}</td>
          <td class="r">{{ $q($l->qty) }}</td>
          <td class="r">{{ rtrim(rtrim(number_format((float) $l->selling_rate, 4), '0'), '.') }}</td>
          <td class="r">{{ number_format($amt, $dec) }}</td>
          <td class="r">{{ number_format($vat, $dec) }}</td>
          <td class="r b">{{ number_format($amt + $vat, $dec) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <table style="margin-left:auto;border-collapse:collapse;min-width:300px;margin-top:4px">
    <tr><td style="padding:5px 10px;border:1px solid #c7cbd4;background:#f1f3f6;font-size:8.5pt;font-weight:700">Total taxable amount</td><td style="padding:5px 10px;border:1px solid #c7cbd4;text-align:right">{{ number_format($inv->amount, $dec) }}</td></tr>
    <tr><td style="padding:5px 10px;border:1px solid #c7cbd4;background:#f1f3f6;font-size:8.5pt;font-weight:700">VAT {{ rtrim(rtrim(number_format($rate, 2), '0'), '.') }}%</td><td style="padding:5px 10px;border:1px solid #c7cbd4;text-align:right">{{ number_format($inv->vat, $dec) }}</td></tr>
    <tr><td style="padding:7px 10px;border:1px solid #1f2937;background:#1f2937;color:#fff;font-weight:800">Total ({{ $inv->currency ?: 'AED' }})</td><td style="padding:7px 10px;border:1px solid #1f2937;text-align:right;font-weight:800;font-size:11pt">{{ number_format($inv->total, $dec) }}</td></tr>
  </table>
  <div class="note">{{ !empty($shipments) ? 'Freight and logistics services as per the agreed quotation.' : 'Warehouse storage and handling services as per the agreed tariff.' }} Please quote the invoice number with your payment.</div>
@endsection
