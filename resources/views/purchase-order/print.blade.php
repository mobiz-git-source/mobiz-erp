<!DOCTYPE html>
<html lang="en">
<head>
  {{-- (2026-11-16) modern A4 purchase order (MobizErpController@po_print). Same data as before:
       $purchase (supplier, user, detail), $store, $currencyDecimals. --}}
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Purchase Order {{ $purchase->invoice_no }}</title>
  @php
    $dec = (int) ($currencyDecimals ?? 2);
    $money = fn ($v) => number_format((float) $v, $dec);
    $qtyf = function ($v) { $s = rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.'); return $s === '' ? '0' : $s; };
    $sup = $purchase->supplier->first();
    $usr = $purchase->user->first();
    $storeTitle = $store->invoice_company_name ?: ($store->display_store_name ?? $store->name);
    $vatLabel = $store->vat_label ?? 'TRN';
    $discountAmt = (float) ($purchase->discounted_amount ?? 0);
    $subTotal = (float) $purchase->total - $discountAmt;
    if (!function_exists('po_amount_words')) {
      function po_amount_words($n) {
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
        $int = (int) floor($n); $fils = (int) round(($n - $int) * 100);
        return $w($int) . ($fils ? ' AND ' . $w($fils) . ' FILS' : '') . ' ONLY';
      }
    }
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
    table.items th { background: #f3f4fa; color: #4b5563; font-size: 9.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; padding: 8px 8px; border-bottom: 1px solid #d9dce8; text-align: left; }
    table.items td { padding: 8px 8px; border-bottom: 1px solid #eef0f5; vertical-align: top; }
    table.items .n { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    table.items .c { text-align: center; }
    table.items .desc { color: #6b7280; font-size: 11px; }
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
    .sign { margin-top: auto; padding-top: 34px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .sign div { border-top: 1px solid #9ca3af; padding-top: 6px; text-align: center; font-size: 10.5px; color: #4b5563; }
    .sign b { display: block; color: #111827; font-size: 11px; }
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
    @if(Request::get('destination'))
      <button class="c" onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
    @else
      <button class="c" onclick="if (history.length > 1) history.back(); else window.close(); return false">Close</button>
    @endif
  </div>

  <div class="sheet">
    <div class="head">
      <div class="co">
        <h1>{{ $storeTitle }}</h1>
        @if($store->address)<div class="addr">{{ trim($store->address) }}</div>@endif
        {{-- only the address field is shown under the company name --}}
      </div>
      @if($store->logo)
        <div class="logo"><img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo"></div>
      @endif
    </div>

    <div class="title">
      <h2>PURCHASE ORDER</h2>
      <div class="no">PO number<b>{{ $purchase->invoice_no }}</b></div>
    </div>

    <div class="grid">
      <div class="box">
        <div class="k">Supplier</div>
        <div class="name">{{ $sup->name ?? '' }}</div>
        @if($sup && $sup->address)<div class="muted">{{ trim($sup->address) }}</div>@endif
        @if($sup && $sup->trn)<div class="muted">{{ $vatLabel }}: {{ $sup->trn }}</div>@endif
        @if($sup && ($sup->contact_number || $sup->email))
          <div class="muted">{{ $sup->contact_number }}@if($sup->contact_number && $sup->email) · @endif{{ $sup->email }}</div>
        @endif
      </div>
      <div class="box">
        <div class="meta">
          <span>PO date</span><b>{{ sys_date($purchase->in_date) }}</b>
          @if($purchase->ref_no)<span>Supplier ref</span><b>{{ $purchase->ref_no }}</b>@endif
          @if($purchase->ref_date)<span>Ref date</span><b>{{ sys_date($purchase->ref_date) }}</b>@endif
          @if($purchase->dalivery_date)<span>Delivery date</span><b>{{ sys_date($purchase->dalivery_date) }}</b>@endif
          <span>Prepared by</span><b>{{ $usr->name ?? '' }}</b>
        </div>
      </div>
    </div>

    <table class="items">
      <thead>
        <tr>
          <th class="c" style="width:7%">#</th>
          <th>Item</th>
          <th class="c" style="width:9%">Unit</th>
          <th class="n" style="width:10%">Qty</th>
          <th class="n" style="width:13%">Rate</th>
          <th class="n" style="width:11%">VAT</th>
          <th class="n" style="width:14%">Amount</th>
        </tr>
      </thead>
      <tbody>
        @foreach($purchase->detail as $key => $detail)
          <tr>
            <td class="c">{{ $key + 1 }}</td>
            <td>{{ $detail->name }}@if($detail->product_description)<div class="desc">{{ $detail->product_description }}</div>@endif</td>
            <td class="c">{{ $detail->unit }}</td>
            <td class="n">{{ $qtyf($detail->quantity) }}</td>
            <td class="n">{{ $money($detail->rate) }}</td>
            <td class="n">{{ $money($detail->tax_amt) }}</td>
            <td class="n">{{ $money($detail->amount) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <div class="after">
      <div class="terms">
        @if($purchase->peyment_terms)
          <div class="box"><div class="k">Payment terms</div><div class="muted">{{ $purchase->peyment_terms }}</div></div>
        @endif
        @if($purchase->delivery_terms)
          <div class="box"><div class="k">Delivery terms</div><div class="muted">{{ $purchase->delivery_terms }}</div></div>
        @endif
        @if($purchase->narration)
          <div class="box"><div class="k">Notes</div><div class="muted">{{ $purchase->narration }}</div></div>
        @endif
      </div>
      <div>
        <div class="totals">
          <div><span>Total</span><b>{{ $money($purchase->total) }}</b></div>
          @if($discountAmt > 0)
            <div><span>Discount{{ (string) $purchase->discount_type === '1' ? ' (' . rtrim(rtrim(number_format((float) $purchase->discount, 2), '0'), '.') . '%)' : '' }}</span><b>-{{ $money($discountAmt) }}</b></div>
            <div><span>Sub total</span><b>{{ $money($subTotal) }}</b></div>
          @endif
          <div><span>VAT</span><b>{{ $money($purchase->total_tax) }}</b></div>
          @if((float) $purchase->round_off != 0)
            <div><span>Round off</span><b>{{ $money($purchase->round_off) }}</b></div>
          @endif
          <div class="grand"><span>Grand total</span><b>{{ $money($purchase->grand_total) }}</b></div>
        </div>
        <div class="words">Amount in words: <b>{{ po_amount_words($purchase->grand_total) }}</b></div>
      </div>
    </div>

    <div class="foot">This is a computer-generated purchase order and does not require a signature · {{ $storeTitle }}</div>
  </div>
</body>
</html>
