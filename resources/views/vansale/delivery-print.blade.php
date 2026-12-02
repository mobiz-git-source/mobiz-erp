{{-- (2026-11-18) modern A4 delivery note (same look as the invoice / note prints).
     From MobizErpController@sales_delivery_report_print: $so, $dn, $lines, $customer, $store, $logoSrc,
     $driverName, $preparedBy. Nothing internal (supplier, direct delivery) is printed: the customer gets this. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Delivery Note {{ $dn->invoice_no }}</title>
  @php
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $d = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5);
    $storeTitle = ($store->invoice_company_name ?? null) ?: (($store->display_store_name ?? null) ?: ($store->name ?? ''));
    $vatLabel = $store->vat_label ?? 'TRN';
    $byUnit = [];
    foreach ($lines as $l) { $u = strtoupper((string) $l->unit); $byUnit[$u] = ($byUnit[$u] ?? 0) + $l->qty; }
    $na = fn ($v) => $v !== null && trim((string) $v) !== '' && strtoupper(trim((string) $v)) !== 'NA';
    $deliverTo = trim((string) ($so->delivery_location ?? ''));
  @endphp
  <style>
    @page { size: A4; margin: 12mm 12mm 14mm; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef0f5; color: #1f2937; font: 12px/1.45 'Segoe UI', Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .sheet { width: 210mm; min-height: 297mm; margin: 18px auto; background: #fff; padding: 14mm 14mm 16mm; box-shadow: 0 10px 30px rgba(17,24,39,.12); display: flex; flex-direction: column; }
    .bar { position: sticky; top: 0; z-index: 5; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #1e1b4b; }
    .bar button { border: 0; border-radius: 8px; padding: 8px 18px; font: 700 13px 'Segoe UI', Arial, sans-serif; cursor: pointer; }
    .bar .p { background: #fff; color: #1e1b4b; } .bar .c { background: rgba(255,255,255,.15); color: #fff; }
    .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 12px; border-bottom: 3px solid #4f46e5; }
    .co h1 { margin: 0 0 4px; font-size: 19px; font-weight: 800; color: #111827; }
    .co .addr { white-space: pre-line; color: #4b5563; font-size: 11px; }
    .co .trn { margin-top: 3px; font-size: 11px; color: #4b5563; }
    .logo img { max-width: 5.2cm; max-height: 2.2cm; object-fit: contain; display: block; }
    .title { display: flex; justify-content: space-between; align-items: flex-end; margin: 16px 0 12px; }
    .title h2 { margin: 0; font-size: 22px; letter-spacing: .08em; font-weight: 800; color: #4f46e5; }
    .title .no { text-align: right; font-size: 11px; color: #6b7280; }
    .title .no b { display: block; font-size: 15px; color: #111827; letter-spacing: .02em; }
    .grid { display: grid; grid-template-columns: 1.25fr 1fr; gap: 12px; margin-bottom: 14px; }
    .box { border: 1px solid #e3e6ef; border-radius: 10px; padding: 10px 12px; }
    .box .k { font-size: 9.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #6b7280; margin-bottom: 4px; }
    .box .name { font-size: 14px; font-weight: 800; color: #111827; }
    .box .muted { color: #4b5563; white-space: pre-line; }
    .box .to { margin-top: 8px; padding-top: 8px; border-top: 1px dashed #e3e6ef; }
    .meta { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; }
    .meta span { color: #6b7280; } .meta b { text-align: right; font-weight: 700; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { background: #f3f4fa; color: #4b5563; font-size: 9.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; padding: 8px 8px; border-bottom: 1px solid #d9dce8; text-align: left; }
    table.items td { padding: 8px 8px; border-bottom: 1px solid #eef0f5; vertical-align: top; }
    table.items .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    table.items .c { text-align: center; }
    table.items .code { color: #6b7280; font-size: 10.5px; }
    table.items .desc { color: #6b7280; font-size: 11px; }
    table.items tbody tr:nth-child(even) td { background: #fbfbfe; }
    table.items tfoot td { font-weight: 800; background: #f6f6ff; border-top: 2px solid #4f46e5; border-bottom: 0; }
    .note { margin-top: 14px; }
    .spacer { flex: 1; min-height: 18px; }
    .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; page-break-inside: avoid; }
    .sign { border: 1px solid #e3e6ef; border-radius: 10px; padding: 10px 14px 12px; }
    .sign .k { font-size: 9.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #4f46e5; margin-bottom: 4px; }
    .sign .row { display: flex; gap: 8px; margin-top: 16px; align-items: flex-end; }
    .sign .row span { color: #6b7280; white-space: nowrap; font-size: 11px; }
    .sign .row i { flex: 1; border-bottom: 1px dotted #9ca3af; font-style: normal; font-weight: 700; padding-left: 4px; min-height: 16px; }
    .ok { margin-top: 8px; font-size: 10.5px; color: #4b5563; }
    .invfoot { margin-top: 12px; white-space: pre-line; font-size: 10.5px; color: #4b5563; }
    .foot { padding-top: 14px; text-align: center; font-size: 9.5px; color: #9ca3af; }
    @media print {
      body { background: #fff; }
      .bar { display: none; }
      .sheet { width: auto; min-height: 270mm; margin: 0; padding: 0; box-shadow: none; }
      table.items thead { display: table-header-group; }
      table.items tr { page-break-inside: avoid; }
    }
  </style>
</head>
<body>
  <div class="bar" id="buttons">
    <button class="p" onclick="window.print(); return false">Print</button>
    @if(Request::get('destination'))
      <button class="c" onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
    @else
      <button class="c" onclick="if (history.length > 1) history.back(); else window.close(); return false">Close</button>
    @endif
  </div>

  <div class="sheet">
    <div class="head">
      <div class="co">
        <h1>{{ $d($storeTitle) }}</h1>
        @if($na($store->address ?? null))<div class="addr">{{ trim($d($store->address)) }}</div>@endif
        @if($na($store->trn ?? null))<div class="trn">{{ $vatLabel }}: {{ $store->trn }}</div>@endif
      </div>
      @if($logoSrc)
        <div class="logo"><img src="{{ $logoSrc }}" alt="Logo" onerror="this.style.display='none'"></div>
      @endif
    </div>

    <div class="title">
      <h2>DELIVERY NOTE</h2>
      <div class="no">Delivery note number<b>{{ $dn->invoice_no }}</b></div>
    </div>

    <div class="grid">
      <div class="box">
        <div class="k">Customer</div>
        <div class="name">{{ $d($customer->name ?? '') }}</div>
        @if($customer && $na($customer->address))<div class="muted">{{ trim($d($customer->address)) }}</div>@endif
        {{-- TRN / phone only when the address does not already carry them --}}
        @php
          $addrDigits = preg_replace('/\D+/', '', $d($customer->address ?? ''));
          $inAddr = fn ($v) => $addrDigits !== '' && ($dg = preg_replace('/\D+/', '', (string) $v)) !== '' && strlen($dg) >= 5 && str_contains($addrDigits, $dg);
          $hasTelWord = (bool) preg_match('/\b(tel|phone|mob)/i', $d($customer->address ?? ''));
        @endphp
        @if($customer && $na($customer->trn ?? null) && !$inAddr($customer->trn))<div class="muted">{{ $vatLabel }}: {{ $customer->trn }}</div>@endif
        @if($customer && $na($customer->contact_number) && strlen(preg_replace('/\D+/', '', (string) $customer->contact_number)) >= 7 && !$inAddr($customer->contact_number) && !$hasTelWord)<div class="muted">Tel: {{ $customer->contact_number }}</div>@endif
        @if($deliverTo !== '')
          <div class="to"><div class="k">Deliver to</div><div class="muted">{{ $d($deliverTo) }}</div></div>
        @endif
      </div>
      <div class="box">
        <div class="meta">
          <span>Delivery date</span><b>{{ $dn->in_date ? sys_date(\Carbon\Carbon::parse($dn->in_date)->toDateString()) : '' }}</b>
          <span>Sales order</span><b>{{ $so->invoice_no }}</b>
          @if($so->in_date)<span>Order date</span><b>{{ sys_date($so->in_date) }}</b>@endif
          @if($na($so->po_reference ?? null))<span>Your PO</span><b>{{ $so->po_reference }}</b>@endif
          @if($na($driverName))<span>Driver</span><b>{{ $driverName }}</b>@endif
          @if($na($preparedBy))<span>Prepared by</span><b>{{ $preparedBy }}</b>@endif
        </div>
      </div>
    </div>

    <table class="items">
      <thead>
        <tr>
          <th class="c" style="width:7%">#</th>
          <th>Item</th>
          <th style="width:14%">Unit</th>
          <th class="n" style="width:14%">Quantity</th>
        </tr>
      </thead>
      <tbody>
        @forelse($lines as $i => $l)
          <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>
              @if($na($l->code))<span class="code">{{ $l->code }}</span> @endif{{ $d($l->name) }}
              @if($na($l->description) && $d($l->description) !== $d($l->name))<div class="desc">{{ $d($l->description) }}</div>@endif
            </td>
            <td>{{ $l->unit }}</td>
            <td class="n">{{ $q($l->qty) }}</td>
          </tr>
        @empty
          <tr><td colspan="4" class="c" style="color:#6b7280;padding:18px">No items on this delivery note.</td></tr>
        @endforelse
      </tbody>
      @if(count($lines))
      <tfoot>
        <tr>
          <td colspan="3">{{ count($lines) }} item{{ count($lines) === 1 ? '' : 's' }} · total quantity</td>
          <td class="n">@foreach($byUnit as $u => $t){{ $q($t) }} {{ $u }}{{ !$loop->last ? ', ' : '' }}@endforeach</td>
        </tr>
      </tfoot>
      @endif
    </table>

    @if($na($dn->narration))
      <div class="note box"><div class="k">Narration</div><div class="muted">{{ $d($dn->narration) }}</div></div>
    @endif

    <div class="spacer"></div>

    <div class="signs">
      <div class="sign">
        <div class="k">Received by</div>
        <div class="row"><span>Name</span><i></i></div>
        <div class="row"><span>Signature &amp; stamp</span><i></i></div>
        <div class="row"><span>Date</span><i></i></div>
        <div class="ok">Goods received in good order and condition.</div>
      </div>
      <div class="sign">
        <div class="k">Delivered by</div>
        <div class="row"><span>Name</span><i>{{ $driverName }}</i></div>
        <div class="row"><span>Signature</span><i></i></div>
        <div class="row"><span>Date</span><i></i></div>
      </div>
    </div>

    @if($na($store->invoice_footer ?? null))<div class="invfoot">{{ trim($store->invoice_footer) }}</div>@endif
    <div class="foot">This is a computer-generated delivery note · {{ $d($storeTitle) }}</div>
  </div>
</body>
</html>
