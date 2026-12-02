{{-- (2026-11-22) Sales invoice print, modern layout (vanrsale/{id}/print_logo).
     Used when the company's Setup key "sales_invoice_print_format" = modern; otherwise invoice-print-with-logo (classic).
     Follows the UAE tax invoice content (supplier and recipient name, address and TRN, invoice number and date, date of
     supply, per line unit price / taxable amount / VAT % / VAT, totals excl. VAT, VAT and payable, currency) plus export /
     foreign-currency lines ($x), discount, round off, bank, QR and the cancelled stamp. "Goods received" signature
     only when the invoice has stock items. --}}
@php
    $dec = $currencyDecimals;
    $fmt = fn ($v) => number_format((float) $v, $dec);
    $storeImg = function ($file) {
        if (!is_string($file) || $file === '' || str_contains($file, 'tmp') || str_contains($file, 'xampp')
            || str_contains($file, '\\') || str_contains($file, ':')) {
            return null;
        }
        if (file_exists(public_path('uploads/store/' . $file))) return asset('uploads/store/' . $file);
        if (config('app.asset_base_url')) return config('app.asset_base_url') . '/uploads/store/' . $file;
        return null;
    };
    $logoUrl = $storeImg($store->logo ?? null);
    $wmUrl = $storeImg($store->watermark_logo ?? null);
    $qrUrl = $storeImg($store->qr ?? null);

    $isEmployeeSale = ($results->sale_to === 'employee');
    if ($isEmployeeSale) {
        $partyLabel = 'Employee';
        $partyName = optional($results->employee)->name;
        $partyAddress = optional($results->employee)->address;
        $partyTrn = null;
    } else {
        $cust = $results->customer->first();
        $partyLabel = !empty($x['export']) ? 'Recipient (Importer)' : 'Bill To';
        $partyName = optional($cust)->name;
        $partyAddress = optional($cust)->address;
        $partyTrn = optional($cust)->trn;
    }

    $invoiceNos = array_filter(array_map('trim', explode(',', (string) $results->so_reference)));
    $deliveryLocation = $invoiceNos
        ? implode(', ', \App\Models\GoodsOutOrder::whereIn('invoice_no', $invoiceNos)->pluck('delivery_location')
            ->filter()->map(fn ($v) => trim($v))->unique()->toArray())
        : '';
    $reference = implode(',', $invoiceNos);

    $showBarcode = ($storeSettings->barcode_in_invoice ?? '') === 'Yes';
    $barcodes = [];
    if ($showBarcode) {
        foreach ($results->goodsoutdetail as $d) {
            $barcodes[$d->id] = \App\Models\productDetail::where('product_id', $d->item_id)->where('unit', $d->unit_id)->value('barcode');
        }
    }

    $bank = !empty($results->bank_id) ? \App\Models\BankMaster::find($results->bank_id) : null;
    $bank = $bank ?: $defaultBank;

    $code = $x['code'] ?? 'AED';
    $cur = !empty($x['foreign']) ? ' (' . $code . ')' : '';
    // "Goods received" only when the invoice has stock items (a service-only invoice has nothing to receive)
    $stockTypes = \Illuminate\Support\Facades\DB::table('product_setup')->where('store_id', $results->store_id ?? $store->id)
        ->where('inventory_required', 1)->pluck('name')->map(fn ($n) => strtolower(trim($n)))->all();
    $hasGoods = collect($results->goodsoutdetail)->contains(fn ($d) => in_array(strtolower(trim((string) ($d->prodt->product_type ?? ''))), $stockTypes, true));
    $heading = trim((string) ($store->invoice_heading ?? '')) ?: 'Tax Invoice';
    $addressHasTrn = $store->trn && str_contains((string) $store->address, (string) $store->trn);

    if (!function_exists('mz_invoiceAmountWords')) {
        function mz_invoiceAmountWords($number)
        {
            $dict = [0 => 'ZERO', 1 => 'ONE', 2 => 'TWO', 3 => 'THREE', 4 => 'FOUR', 5 => 'FIVE', 6 => 'SIX', 7 => 'SEVEN',
                8 => 'EIGHT', 9 => 'NINE', 10 => 'TEN', 11 => 'ELEVEN', 12 => 'TWELVE', 13 => 'THIRTEEN', 14 => 'FOURTEEN',
                15 => 'FIFTEEN', 16 => 'SIXTEEN', 17 => 'SEVENTEEN', 18 => 'EIGHTEEN', 19 => 'NINETEEN', 20 => 'TWENTY',
                30 => 'THIRTY', 40 => 'FORTY', 50 => 'FIFTY', 60 => 'SIXTY', 70 => 'SEVENTY', 80 => 'EIGHTY', 90 => 'NINETY'];
            $words = function ($n) use (&$words, $dict) {
                $n = (int) $n;
                if ($n < 21) return $dict[$n];
                if ($n < 100) return $dict[intdiv($n, 10) * 10] . ($n % 10 ? '-' . $dict[$n % 10] : '');
                if ($n < 1000) return $dict[intdiv($n, 100)] . ' HUNDRED' . ($n % 100 ? ' AND ' . $words($n % 100) : '');
                foreach ([1000000000 => 'BILLION', 1000000 => 'MILLION', 1000 => 'THOUSAND'] as $v => $w) {
                    if ($n >= $v) {
                        $r = $n % $v;
                        return $words(intdiv($n, $v)) . ' ' . $w . ($r ? ($r < 100 ? ' AND ' : ', ') . $words($r) : '');
                    }
                }
                return '';
            };
            $neg = $number < 0;
            $number = abs((float) $number);
            $int = (int) floor($number);
            $fils = (int) round(($number - $int) * 100);
            $s = $words($int) . ($fils > 0 ? ' AND ' . $words($fils) . ' FILS' : '');
            return ($neg ? 'NEGATIVE ' : '') . $s;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $results->invoice_no }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#1d2433; --muted:#6b7385; --line:#e3e7ee; --soft:#f5f7fa; --accent:#1f3a5f; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:'Inter', 'Helvetica Neue', Arial, sans-serif; font-size:11.5px; line-height:1.45; color:var(--ink);
               -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        @media screen {
            body { background:#e9ecf1; padding:24px 12px; }
            .sheet { width:21cm; min-height:29.7cm; margin:0 auto; background:#fff; box-shadow:0 2px 18px rgba(20,30,50,.18); padding:1.3cm 1.3cm 1cm; }
        }
        @page { size:A4; margin:1cm 1cm 1cm; }
        @media print {
            .sheet { padding:0; }
            .no-print { display:none !important; }
            .items tr { break-inside:avoid; }
            .items thead { display:table-header-group; }
        }
        .sheet { position:relative; }
        .content { position:relative; z-index:1; }

        .watermark { position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); width:11cm; opacity:.06; z-index:0; pointer-events:none; }
        .watermark img { width:100%; height:auto; }
        .cancelled { position:fixed; top:45%; left:50%; transform:translate(-50%,-50%) rotate(-22deg); z-index:9999; pointer-events:none;
                     font-size:54px; font-weight:700; letter-spacing:6px; color:rgba(200,0,20,.55); border:5px solid rgba(200,0,20,.55);
                     border-radius:8px; padding:10px 30px; text-transform:uppercase; white-space:nowrap; }

        /* header */
        .top { display:flex; justify-content:space-between; align-items:flex-start; gap:24px; padding-bottom:14px; border-bottom:3px solid var(--accent); }
        .top .co { max-width:58%; }
        .top .co .lbl { font-size:9px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); }
        .top .co h1 { margin:0 0 4px; font-size:17px; font-weight:700; color:var(--accent); }
        .top .co .addr { white-space:pre-line; color:var(--muted); font-size:10.5px; }
        .top .co .addr b { color:var(--ink); font-weight:600; }
        .top .logo img { max-width:5.2cm; max-height:2.2cm; object-fit:contain; display:block; }

        .title { display:flex; justify-content:space-between; align-items:flex-end; margin:16px 0 12px; }
        .title h2 { margin:0; font-size:20px; font-weight:700; letter-spacing:.02em; text-transform:uppercase; color:var(--ink); }
        .title .note { font-size:10.5px; font-weight:600; color:var(--muted); margin-top:2px; }
        .title .no { text-align:right; }
        .title .no .k { font-size:9px; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); }
        .title .no .v { font-size:15px; font-weight:700; color:var(--accent); }

        /* party + meta */
        .info { display:grid; grid-template-columns:1.35fr 1fr; gap:12px; margin-bottom:14px; }
        .box { border:1px solid var(--line); border-radius:6px; padding:10px 12px; }
        .box .k { font-size:9px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); margin-bottom:3px; }
        .box .name { font-size:13px; font-weight:700; }
        .box .line { color:var(--ink); white-space:pre-line; word-break:break-word; }
        .meta { width:100%; border-collapse:collapse; }
        .meta td { padding:2px 0; vertical-align:top; }
        .meta td:first-child { color:var(--muted); width:42%; }
        .meta td:last-child { font-weight:600; text-align:right; word-break:break-word; }
        .narr { margin:-4px 0 14px; padding:8px 12px; background:var(--soft); border-radius:6px; }
        .narr b { font-weight:600; }

        /* items */
        .items { width:100%; border-collapse:collapse; table-layout:auto; }
        .items th { background:var(--accent); color:#fff; font-weight:600; font-size:9.5px; text-transform:uppercase; letter-spacing:.03em;
                    padding:7px 6px; text-align:right; white-space:nowrap; }
        .items th.l, .items td.l { text-align:left; }
        .items th.c, .items td.c { text-align:center; }
        .items td { padding:6px 6px; border-bottom:1px solid var(--line); text-align:right; vertical-align:top; white-space:nowrap; }
        .items td.desc { white-space:normal; word-break:break-word; width:100%; min-width:4cm; }
        .items td.desc small { display:block; color:var(--muted); }
        .items tbody tr:nth-child(even) td { background:#fafbfc; }

        /* totals */
        .bottom { display:grid; grid-template-columns:1fr 7.6cm; gap:18px; margin-top:14px; align-items:start; }
        .words { font-size:10.5px; }
        .words .k, .bank .k, .ship .k { font-size:9px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); margin-bottom:2px; }
        .words .v { font-weight:600; }
        .bank, .ship { margin-top:12px; font-size:10.5px; }
        .bank table td { padding:1px 0; vertical-align:top; }
        .bank table td:first-child { color:var(--muted); padding-right:10px; white-space:nowrap; }
        .totals { width:100%; border-collapse:collapse; }
        .totals td { padding:5px 0; border-bottom:1px solid var(--line); }
        .totals td:last-child { text-align:right; font-weight:600; white-space:nowrap; }
        .totals tr.grand td { border-bottom:0; border-top:2px solid var(--accent); padding-top:8px; font-size:14px; font-weight:700; color:var(--accent); }
        .totals tr.base td { color:var(--muted); font-size:10.5px; }

        /* sign */
        .sign { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-top:26px; break-inside:avoid; }
        .sign .s { border-top:1px solid var(--ink); padding-top:5px; font-size:10.5px; }
        .sign .s small { color:var(--muted); display:block; }
        .qr img { width:2.4cm; height:auto; border:1px solid var(--line); border-radius:4px; margin-bottom:8px; }
        .foot { margin-top:18px; padding-top:8px; border-top:1px solid var(--line); text-align:center; font-size:9.5px; color:var(--muted); }

        .actions { display:flex; justify-content:center; gap:12px; margin:22px 0 4px; }
        .actions button { min-width:110px; padding:10px 24px; font:600 14px 'Inter', Arial, sans-serif; border-radius:6px; cursor:pointer;
                          border:1px solid #cbd3da; background:#fff; color:var(--accent); }
        .actions button.pri { background:var(--accent); color:#fff; border-color:var(--accent); }
    </style>
</head>
<body>
@if((int) $results->status === 0)<div class="cancelled">Cancelled</div>@endif
@if($wmUrl)<div class="watermark"><img src="{{ $wmUrl }}" alt=""></div>@endif

<div class="sheet"><div class="content">
    @if($logo == 1)
    <div class="top">
        <div class="co">
            @if(!empty($x['export']))<div class="lbl">Supplier (Exporter)</div>@endif
            <h1>{{ $store->name }}</h1>
            <div class="addr">{{ trim((string) $store->address) }}</div>
            @if($store->trn && !$addressHasTrn)<div class="addr"><b>TRN:</b> {{ $store->trn }}</div>@endif
        </div>
        @if($logoUrl)<div class="logo"><img src="{{ $logoUrl }}" alt="{{ $store->name }}" onerror="this.style.display='none'"></div>@endif
    </div>
    @else
    <div style="height:3.2cm"></div>
    @endif

    <div class="title">
        <div>
            <h2>{{ $heading }}</h2>
            @if(!empty($x['export']))<div class="note">Zero-rated supply — export of goods outside the UAE (VAT 0%)</div>@endif
        </div>
        <div class="no">
            <div class="k">Invoice No</div>
            <div class="v">{{ $results->invoice_no }}</div>
        </div>
    </div>

    <div class="info">
        <div class="box">
            <div class="k">{{ $partyLabel }}</div>
            <div class="name">{{ $partyName ?? '' }}</div>
            @if(trim((string) $partyAddress) !== '')<div class="line">{{ trim((string) $partyAddress) }}</div>@endif
            @if(!empty($x['country']))<div class="line">{{ $x['country'] }}</div>@endif
            @if(!$isEmployeeSale && !empty($partyTrn))<div class="line"><span style="color:var(--muted)">TRN:</span> <b>{{ $partyTrn }}</b></div>@endif
            @if($hasGoods && $deliveryLocation !== '')<div class="line" style="margin-top:4px"><span style="color:var(--muted)">Delivery:</span> {{ $deliveryLocation }}</div>@endif
        </div>
        <div class="box">
            <table class="meta">
                <tr><td>Invoice Date</td><td>{{ date('d M Y', strtotime($results->in_date)) }}</td></tr>
                @if(!empty($x['supply']))<tr><td>Date of Supply</td><td>{{ date('d M Y', strtotime($x['supply'])) }}</td></tr>@endif
                @if(!empty($x['foreign']))<tr><td>Currency</td><td>{{ $code }}</td></tr>@endif
                @if($reference !== '')<tr><td>Reference</td><td>{{ $reference }}</td></tr>@endif
                @if($results->po_reference)<tr><td>PO No</td><td>{{ $results->po_reference }}</td></tr>@endif
            </table>
        </div>
    </div>

    @if($results->narration)
        <div class="narr"><span style="color:var(--muted)">Narration:</span> <b>{{ $results->narration }}</b></div>
    @endif

    <table class="items">
        <thead>
        <tr>
            <th class="c">#</th>
            <th class="l">Description</th>
            @if($showBarcode)<th class="l">Barcode</th>@endif
            <th class="c">Unit</th>
            <th>Qty</th>
            <th>Unit Price</th>
            <th>Taxable Amount</th>
            <th class="c">VAT %</th>
            <th>VAT</th>
            <th>Total{{ $cur }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach($results->goodsoutdetail as $i => $d)
            @php $rate = ($x['rateOf'])($d); @endphp
            <tr>
                <td class="c">{{ $i + 1 }}</td>
                <td class="l desc">{{ $d->prodt->name ?? '-' }}@if($d->product_description)<small>{{ $d->product_description }}</small>@endif</td>
                @if($showBarcode)<td class="l">{{ $barcodes[$d->id] ?? '' }}</td>@endif
                <td class="c">{{ $d->unitRel->name ?? '-' }}</td>
                <td>{{ $d->quantity }}</td>
                <td>{{ $fmt($d->mrp) }}</td>
                <td>{{ $fmt($d->taxable) }}</td>
                <td class="c">{{ $rate }}%</td>
                <td>{{ $fmt($d->tax_amt) }}</td>
                <td><b>{{ $fmt($d->amount) }}</b></td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="bottom">
        <div>
            <div class="words">
                <div class="k">Amount in words</div>
                <div class="v">{{ $code }} {{ mz_invoiceAmountWords($results->grand_total) }} ONLY</div>
            </div>
            @if(!empty($x['ship']))
                <div class="ship">
                    <div class="k">Export &amp; shipping details</div>
                    @foreach($x['ship'] as $sk => $sv){{ $sk }}: <b>{{ $sv }}</b>@if(!$loop->last) &nbsp;·&nbsp; @endif @endforeach
                </div>
            @endif
            @if($bank)
                <div class="bank">
                    <div class="k">Our bank details</div>
                    <table>
                        <tr><td>Account Name</td><td>{{ $store->name }}</td></tr>
                        @if($bank->bank_name)<tr><td>Bank</td><td>{{ $bank->bank_name }}</td></tr>@endif
                        @if($bank->branch)<tr><td>Branch</td><td>{{ $bank->branch }}</td></tr>@endif
                        @if($bank->account_no)<tr><td>Account No</td><td>{{ $bank->account_no }}</td></tr>@endif
                        @if($bank->account_name)<tr><td>IBAN</td><td>{{ $bank->account_name }}</td></tr>@endif
                        @if($bank->swift_code)<tr><td>SWIFT</td><td>{{ $bank->swift_code }}</td></tr>@endif
                    </table>
                </div>
            @endif
        </div>
        <table class="totals">
            <tr><td>Total before VAT{{ $cur }}</td><td>{{ $fmt($results->total) }}</td></tr>
            @if(!empty($results->discount) && (float) $results->discount > 0)
                <tr><td>{{ discount_info($results, $dec)['label'] }}</td><td>- {{ $fmt($results->discount) }}</td></tr>
                <tr><td>Taxable amount</td><td>{{ $fmt($results->total - $results->discount) }}</td></tr>
            @endif
            <tr><td>VAT{{ !empty($x['export']) ? ' (0% zero-rated export)' : '' }}{{ $cur }}</td><td>{{ $fmt($results->total_tax) }}</td></tr>
            @if(!empty($results->round_off) && (float) $results->round_off != 0)
                <tr><td>Round off</td><td>{{ $fmt($results->round_off) }}</td></tr>
            @endif
            <tr class="grand"><td>{{ !empty($x['export']) ? 'Amount Payable' : 'Total' }} ({{ $code }})</td><td>{{ $fmt($results->grand_total) }}</td></tr>
            @if(!empty($x['foreign']))
                <tr class="base"><td>VAT ({{ $x['base'] }})</td><td>{{ number_format($x['baseTax'], $x['baseDec']) }}</td></tr>
                <tr class="base"><td>Total ({{ $x['base'] }})<br><small>1 {{ $code }} = {{ rtrim(rtrim(number_format($x['rate'], 6, '.', ''), '0'), '.') }} {{ $x['base'] }}</small></td>
                    <td>{{ number_format($x['baseGrand'], $x['baseDec']) }}</td></tr>
            @endif
        </table>
    </div>

    @if($qrUrl || $hasGoods)
    <div class="sign">
        <div>@if($qrUrl)<div class="qr"><img src="{{ $qrUrl }}" alt="QR code" onerror="this.style.display='none'"></div>@endif</div>
        @if($hasGoods)
        <div style="align-self:end"><div class="s">Goods received in good condition<small>Customer's signature &amp; stamp</small></div></div>
        @endif
    </div>
    @endif

    <div class="foot">
        @if(!empty($store->invoice_footer)){{ $store->invoice_footer }}<br>@endif
        This is a computer-generated document and does not require a physical signature.
    </div>

    <div class="actions no-print">
        <button class="pri" onclick="window.print(); return false">Print</button>
        @if(Request::get('destination'))
            <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
        @else
            <button onclick="window.close(); return false">Close</button>
        @endif
    </div>
</div></div>
</body>
</html>
