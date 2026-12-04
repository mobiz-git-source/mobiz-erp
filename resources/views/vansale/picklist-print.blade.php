{{-- (2026-12-04) pick list A4 print, same look as the sales order print: company header, the orders on the pick list
     (customer, deliver to), lines grouped by order. "Picked" is filled from the app's scanner picking (in the line's
     unit, with batch / expiry / location); where nothing is picked yet it is left blank to write in. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pick List {{ $picklist->invoice_no }}</title>
  @php
    $qf = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5);
    $storeTitle = $store ? ($store->invoice_company_name ?: ($store->display_store_name ?? $store->name)) : '';
    $vatLabel = $store->vat_label ?? 'TRN';
    $cancelled = (int) $picklist->status === 0;
    $by = $picklist->user->pluck('name')->implode(', ');
    $driver = $picklist->driver->pluck('name')->implode(', ');
    $hasPicking = count($picked) > 0;
    $byUnit = [];
    foreach ($lines as $l) { $u = $l->unit ?: '—'; $byUnit[$u] = ($byUnit[$u] ?? 0) + (float) $l->quantity; }
    $pickedTotal = collect($picked)->sum(fn ($p) => (float) ($p['picked'] ?? 0));
    $qtyTotal = $lines->sum(fn ($l) => (float) $l->quantity);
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
    .grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 12px; margin-bottom: 14px; }
    .box { border: 1px solid #e3e6ef; border-radius: 10px; padding: 10px 12px; }
    .box .k { font-size: 9.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #6b7280; margin-bottom: 4px; }
    .ords div { padding: 3px 0; border-bottom: 1px dashed #eef0f5; }
    .ords div:last-child { border-bottom: 0; }
    .ords b { color: #111827; } .ords .loc { color: #6b7280; font-size: 10.5px; }
    .meta { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; }
    .meta span { color: #6b7280; } .meta b { text-align: right; font-weight: 700; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { background: #f3f4fa; color: #4b5563; font-size: 9.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; padding: 8px 6px; border-bottom: 1px solid #d9dce8; text-align: left; }
    table.items td { padding: 7px 6px; border-bottom: 1px solid #eef0f5; vertical-align: top; }
    table.items .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    table.items .c { text-align: center; }
    table.items .desc { color: #6b7280; font-size: 10.5px; }
    table.items .scan { color: #4b5563; font-size: 10px; }
    table.items .scan.wrong { color: #dc2626; }
    table.items tr.grp td { background: #eef0ff; color: #3730a3; font-weight: 800; font-size: 11px; padding: 6px; border-bottom: 1px solid #d9dce8; }
    table.items tr.grp td span { font-weight: 600; color: #4b5563; }
    .write { display: inline-block; min-width: 16mm; border-bottom: 1px solid #9ca3af; height: 14px; }
    .tick { display: inline-block; width: 12px; height: 12px; border: 1.4px solid #6b7280; border-radius: 3px; }
    .picked { font-weight: 800; } .picked.full { color: #047857; } .picked.short { color: #b45309; } .picked.over { color: #dc2626; }
    .after { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 14px; }
    .sum div { display: flex; justify-content: space-between; padding: 3px 0; font-variant-numeric: tabular-nums; }
    .sum div span { color: #6b7280; }
    .sign { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 30px; margin-top: 44px; }
    .sign div { border-top: 1px solid #9ca3af; padding-top: 5px; text-align: center; font-size: 10.5px; color: #6b7280; }
    .stamp { position: fixed; top: 42%; left: 50%; transform: translate(-50%, -50%) rotate(-24deg); font-size: 92px; font-weight: 900; letter-spacing: .12em; color: rgba(220, 38, 38, .13); border: 8px solid rgba(220, 38, 38, .13); border-radius: 18px; padding: 4px 26px; pointer-events: none; z-index: 1; }
    .foot { margin-top: auto; padding-top: 24px; text-align: center; font-size: 9.5px; color: #9ca3af; }
    @media print {
      body { background: #fff; }
      .bar { display: none; }
      .sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
      table.items thead { display: table-header-group; }
      table.items tr { page-break-inside: avoid; }
    }
  </style>
</head>
<body>
  <div class="bar" id="buttons">
    <button class="p" onclick="window.print(); return false">Print</button>
    <button class="c" onclick="if (history.length > 1) history.back(); else window.close(); return false">Close</button>
  </div>

  @if($cancelled)<div class="stamp">CANCELLED</div>@endif

  <div class="sheet">
    @if($store)
    <div class="head">
      <div class="co">
        <h1>{{ $storeTitle }}</h1>
        @if($store->address)<div class="addr">{{ trim($store->address) }}</div>@endif
        @if($store->contact_number ?? $store->phone ?? null)<div class="trn">Tel: {{ $store->contact_number ?? $store->phone }}@if($store->email ?? null) · {{ $store->email }}@endif</div>@endif
        @if($store->trn)<div class="trn">{{ $vatLabel }}: {{ $store->trn }}</div>@endif
      </div>
      @if($store->logo)
        <div class="logo"><img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo"></div>
      @endif
    </div>
    @endif

    <div class="title">
      <h2>PICK LIST</h2>
      <div class="no">Pick list number<b>{{ $picklist->invoice_no }}</b></div>
    </div>

    <div class="grid">
      <div class="box ords">
        <div class="k">Sales order{{ $orders->count() === 1 ? '' : 's' }} &amp; customer{{ $orders->count() === 1 ? '' : 's' }}</div>
        @foreach($orders as $soId => $ls)
          @php $f = $ls->first(); @endphp
          <div><b>{{ $f->so_no ?: '—' }}</b> · {{ $dn($f->customer) }}@if($f->delivery_location)<div class="loc">Deliver to: {{ $f->delivery_location }}</div>@endif</div>
        @endforeach
      </div>
      <div class="box">
        <div class="meta">
          <span>Date</span><b>{{ sys_date($picklist->in_date) }}@if($picklist->in_time) · {{ substr($picklist->in_time, 0, 5) }}@endif</b>
          <span>Salesman</span><b>{{ $by ?: '—' }}</b>
          <span>Driver</span><b>{{ $driver ?: '—' }}</b>
          <span>Lines</span><b>{{ $lines->count() }}</b>
          @if($hasPicking)<span>Picked (app)</span><b>{{ $qf($pickedTotal) }} of {{ $qf($qtyTotal) }}</b>@endif
          @if($cancelled)<span>Status</span><b style="color:#dc2626">Cancelled</b>@endif
        </div>
      </div>
    </div>

    <table class="items">
      <thead>
        <tr>
          <th class="c" style="width:5%">#</th>
          <th>Product</th>
          <th style="width:9%">Unit</th>
          <th class="n" style="width:9%">Qty</th>
          <th class="n" style="width:13%">Picked</th>
          <th class="c" style="width:8%">Checked</th>
        </tr>
      </thead>
      <tbody>
        @php $n = 0; @endphp
        @forelse($orders as $soId => $ls)
          @if($orders->count() > 1)
            @php $f = $ls->first(); @endphp
            <tr class="grp"><td colspan="6">{{ $f->so_no ?: 'Without sales order' }} <span>· {{ $dn($f->customer) }}</span></td></tr>
          @endif
          @foreach($ls as $l)
            @php
              $n++;
              $p = $picked[$l->id] ?? null;
              $pq = (float) ($p['picked'] ?? 0);
              $cls = $p && !empty($p['over']) ? 'over' : ($pq + 0.0005 >= (float) $l->quantity ? 'full' : 'short');
            @endphp
            <tr>
              <td class="c">{{ $n }}</td>
              <td>
                {{ $dn($l->product) }}
                @if($l->product_code)<div class="desc">{{ $l->product_code }}</div>@endif
                @if($p && !empty($p['rows']))
                  @foreach($p['rows'] as $r)
                    <div class="scan {{ $r['wrong'] ? 'wrong' : '' }}">{{ $r['wrong'] ? 'Wrong product: ' . $r['product'] . ' · ' : '' }}{{ $qf($r['qty']) }} {{ $r['unit'] }}@if($r['batch']) · batch {{ $r['batch'] }}@endif @if($r['expiry']) · exp {{ sys_date($r['expiry']) }}@endif @if($r['warehouse']) · {{ $r['warehouse'] }}@endif</div>
                  @endforeach
                @endif
              </td>
              <td>{{ $l->unit }}</td>
              <td class="n"><b>{{ $qf($l->quantity) }}</b></td>
              <td class="n">@if($p)<span class="picked {{ $cls }}">{{ $qf($pq) }}</span>@else<span class="write"></span>@endif</td>
              <td class="c"><span class="tick"></span></td>
            </tr>
          @endforeach
        @empty
          <tr><td colspan="6" class="c">No items</td></tr>
        @endforelse
      </tbody>
    </table>

    <div class="after">
      <div class="box sum">
        <div class="k">Quantity by unit</div>
        @foreach($byUnit as $u => $q)<div><span>{{ $u }}</span><b>{{ $qf($q) }}</b></div>@endforeach
      </div>
      <div class="box">
        <div class="k">Notes</div>
        <div style="color:#6b7280;font-size:10.5px">{{ $hasPicking ? 'Picked quantities come from the scanner (mobile app), in each line\'s unit.' : 'Nothing picked in the app yet: write the picked quantity by hand.' }}</div>
      </div>
    </div>

    <div class="sign"><div>Picked by</div><div>Checked by</div><div>Driver{{ $driver ? ': ' . $driver : '' }}</div></div>

    <div class="foot">Computer-generated pick list · {{ $storeTitle }}</div>
  </div>
</body>
</html>
