{{-- (2026-12-01) sales order A4 print, same look as the purchase order / note prints: company logo and details,
     customer, order details, items, totals, amount in words, narration and the company's invoice footer --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sales Order {{ $o->invoice_no }}</title>
  @php
    $money = fn ($v) => number_format((float) $v, $dec);
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
    $dt = fn ($v) => $v ? sys_date($v) : '';
    $g = fn ($k) => $o->{$k} ?? null;
    $storeTitle = $store->invoice_company_name ?: ($store->display_store_name ?? $store->name);
    $vatLabel = $store->vat_label ?? 'TRN';
    $dn = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5);
    $cancelled = (int) $o->status === 0;
    $closed = (int) ($o->close_status ?? 0) === 1;
    $hasDisc = $lines->sum(fn ($l) => abs((float) ($l->prodiscount ?? 0))) > 0;
    $na = fn ($v) => ($v && $v !== 'NA') ? $v : null;
    $addr = $customer ? trim(implode(', ', array_filter([$na($customer->address ?? null), $na($customer->Building ?? null), $na($customer->Flat_no ?? null)]))) : '';
    if (!function_exists('so_amount_words')) {
      function so_amount_words($n, $minor = 'FILS') {
        $d = [0=>'ZERO',1=>'ONE',2=>'TWO',3=>'THREE',4=>'FOUR',5=>'FIVE',6=>'SIX',7=>'SEVEN',8=>'EIGHT',9=>'NINE',10=>'TEN',11=>'ELEVEN',12=>'TWELVE',13=>'THIRTEEN',14=>'FOURTEEN',15=>'FIFTEEN',16=>'SIXTEEN',17=>'SEVENTEEN',18=>'EIGHTEEN',19=>'NINETEEN',20=>'TWENTY',30=>'THIRTY',40=>'FORTY',50=>'FIFTY',60=>'SIXTY',70=>'SEVENTY',80=>'EIGHTY',90=>'NINETY'];
        $w = function ($n) use (&$w, $d) {
          $n = (int) $n;
          if ($n < 21) return $d[$n];
          if ($n < 100) return $d[intdiv($n, 10) * 10] . ($n % 10 ? '-' . $d[$n % 10] : '');
          if ($n < 1000) return $d[intdiv($n, 100)] . ' HUNDRED' . ($n % 100 ? ' AND ' . $w($n % 100) : '');
          foreach ([1000000000 => 'BILLION', 1000000 => 'MILLION', 1000 => 'THOUSAND'] as $v => $name)
            if ($n >= $v) return $w(intdiv($n, $v)) . ' ' . $name . ($n % $v ? ($n % $v < 100 ? ' AND ' : ' ') . $w($n % $v) : '');
          return '';
        };
        $n = round(abs((float) $n), 2);
        $int = (int) floor($n); $fr = (int) round(($n - $int) * 100);
        return $w($int) . ($fr ? ' AND ' . $w($fr) . ' ' . $minor : '') . ' ONLY';
      }
    }
    $minor = strtoupper((string) $code) === 'USD' ? 'CENTS' : 'FILS';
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
    .meta { display: grid; grid-template-columns: auto 1fr; gap: 4px 12px; }
    .meta span { color: #6b7280; } .meta b { text-align: right; font-weight: 700; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th { background: #f3f4fa; color: #4b5563; font-size: 9.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; padding: 8px 6px; border-bottom: 1px solid #d9dce8; text-align: left; }
    table.items td { padding: 7px 6px; border-bottom: 1px solid #eef0f5; vertical-align: top; }
    table.items .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    table.items .c { text-align: center; }
    table.items .desc { color: #6b7280; font-size: 10.5px; }
    table.items .tag { display: inline-block; margin-left: 4px; padding: 0 6px; border-radius: 6px; background: #e0e7ff; color: #3730a3; font-size: 9px; font-weight: 800; }
    table.items tbody tr:nth-child(even) td { background: #fbfbfe; }
    .after { display: grid; grid-template-columns: 1fr 78mm; gap: 14px; margin-top: 14px; align-items: start; }
    .totals { border: 1px solid #e3e6ef; border-radius: 10px; overflow: hidden; }
    .totals div { display: flex; justify-content: space-between; padding: 6px 12px; border-bottom: 1px solid #eef0f5; font-variant-numeric: tabular-nums; }
    .totals div span { color: #6b7280; }
    .totals .grand { background: #4f46e5; color: #fff; border-bottom: 0; font-size: 14px; font-weight: 800; padding: 9px 12px; }
    .totals .grand span { color: #e0e7ff; }
    .words { margin-top: 6px; font-size: 10.5px; color: #4b5563; }
    .words b { color: #111827; }
    .terms .box { margin-bottom: 10px; }
    .sign { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 40px; }
    .sign div { border-top: 1px solid #9ca3af; padding-top: 5px; text-align: center; font-size: 10.5px; color: #6b7280; }
    .stamp { position: fixed; top: 42%; left: 50%; transform: translate(-50%, -50%) rotate(-24deg); font-size: 92px; font-weight: 900; letter-spacing: .12em; color: rgba(220, 38, 38, .13); border: 8px solid rgba(220, 38, 38, .13); border-radius: 18px; padding: 4px 26px; pointer-events: none; z-index: 1; }
    .invfoot { margin-top: 14px; white-space: pre-line; font-size: 10.5px; color: #4b5563; }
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

    <div class="title">
      <h2>SALES ORDER</h2>
      <div class="no">Order number<b>{{ $o->invoice_no }}</b></div>
    </div>

    <div class="grid">
      <div class="box">
        <div class="k">Customer</div>
        @if($customer)
          <div class="name">{{ $dn($customer->name) }}</div>
          @if($customer->code ?? null)<div class="muted">Code: {{ $customer->code }}</div>@endif
          @if($addr)<div class="muted">{{ $dn($addr) }}</div>@endif
          @if($customer->trn ?? null)<div class="muted">{{ $vatLabel }}: {{ $customer->trn }}</div>@endif
          @if($na($customer->contact_number ?? null) || $na($customer->email ?? null))
            <div class="muted">{{ $na($customer->contact_number ?? null) }}@if($na($customer->contact_number ?? null) && $na($customer->email ?? null)) · @endif{{ $na($customer->email ?? null) }}</div>
          @endif
          @if($g('delivery_location'))<div class="muted" style="margin-top:4px"><b>Deliver to:</b> {{ $o->delivery_location }}</div>@endif
        @endif
      </div>
      <div class="box">
        <div class="meta">
          <span>Order date</span><b>{{ $dt($o->in_date) }}</b>
          @if($g('customer_order_no'))<span>Customer PO</span><b>{{ $o->customer_order_no }}@if($g('customer_order_date')) · {{ $dt($o->customer_order_date) }}@endif</b>@endif
          @if($g('scheduled_date') || $g('schedule_date'))<span>Delivery date</span><b>{{ $dt($g('scheduled_date') ?: $g('schedule_date')) }}</b>@endif
          <span>Sales executive</span><b>{{ $salesman ?: '—' }}</b>
          <span>Payment terms</span><b>{{ ($customer->credit_days ?? 0) ? $customer->credit_days . ' days' : 'Cash' }}</b>
          <span>Currency</span><b>{{ $code }}@if($g('currency_id') && (float) $g('exchange_rate') > 0 && (float) $g('exchange_rate') != 1) · rate {{ rtrim(rtrim(number_format((float) $o->exchange_rate, 6), '0'), '.') }}@endif</b>
          @if($cancelled)<span>Status</span><b style="color:#dc2626">Cancelled</b>@elseif($closed)<span>Status</span><b>Closed</b>@endif
        </div>
      </div>
    </div>

    <table class="items">
      <thead>
        <tr>
          <th class="c" style="width:5%">#</th>
          <th>Description</th>
          <th style="width:8%">Unit</th>
          <th class="n" style="width:8%">Qty</th>
          <th class="n" style="width:11%">Rate</th>
          @if($hasDisc)<th class="n" style="width:10%">Discount</th>@endif
          <th class="n" style="width:12%">Taxable</th>
          <th class="n" style="width:10%">VAT</th>
          <th class="n" style="width:13%">Amount</th>
        </tr>
      </thead>
      <tbody>
        @forelse($lines as $i => $l)
          <tr>
            <td class="c">{{ $i + 1 }}</td>
            <td>
              {{ $dn($l->p_name ?? '') }}@if((int) $l->product_type === 2)<span class="tag">FOC</span>@elseif((int) $l->product_type === 3)<span class="tag">CHANGE</span>@endif
              @if($l->p_code ?? null)<div class="desc">{{ $l->p_code }}</div>@endif
              @if($l->description ?? null)<div class="desc">{{ $dn($l->description) }}</div>@endif
            </td>
            <td>{{ $l->u_name ?? '' }}</td>
            <td class="n">{{ $qty($l->quantity) }}</td>
            <td class="n">{{ $money($l->mrp ?? $l->rate) }}</td>
            @if($hasDisc)<td class="n">{{ (float) ($l->prodiscount ?? 0) ? $money($l->prodiscount) : '' }}</td>@endif
            <td class="n">{{ $money($l->taxable ?? 0) }}</td>
            <td class="n">{{ $money($l->tax_amt ?? 0) }}</td>
            <td class="n">{{ $money($l->amount) }}</td>
          </tr>
        @empty
          <tr><td colspan="9" class="c">No items</td></tr>
        @endforelse
      </tbody>
    </table>

    <div class="after">
      <div class="terms">
        @if($g('narration'))
          <div class="box"><div class="k">Narration</div><div class="muted">{{ $dn($o->narration) }}</div></div>
        @endif
        <div class="box"><div class="k">Summary</div><div class="muted">{{ $lines->count() }} item(s) · total quantity {{ $qty($lines->sum('quantity')) }}</div></div>
      </div>
      <div>
        <div class="totals">
          <div><span>Total</span><b>{{ $money($o->total) }}</b></div>
          @if((float) $o->discount)<div><span>Discount</span><b>- {{ $money($o->discount) }}</b></div>@endif
          @if((float) ($o->other_charge ?? 0))<div><span>Other charges</span><b>{{ $money($o->other_charge) }}</b></div>@endif
          <div><span>VAT</span><b>{{ $money($o->total_tax) }}</b></div>
          @if((float) $o->round_off)<div><span>Round off</span><b>{{ $money($o->round_off) }}</b></div>@endif
          <div class="grand"><span>Total ({{ $code }})</span><b>{{ $money($o->grand_total) }}</b></div>
        </div>
        <div class="words">Amount in words: <b>{{ $code }} {{ so_amount_words($o->grand_total, $minor) }}</b></div>
      </div>
    </div>

    <div class="sign"><div>Prepared by{{ $createdBy ? ': ' . $createdBy : '' }}</div><div>Customer acceptance</div></div>

    @if($store->invoice_footer)<div class="invfoot">{{ trim($store->invoice_footer) }}</div>@endif

    <div class="foot">This is a computer-generated sales order · {{ $storeTitle }}</div>
  </div>
</body>
</html>
