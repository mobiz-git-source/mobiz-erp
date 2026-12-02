<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $recall->recall_no }} - Product Traceability and Recall Form</title>
    @php
        $isMock  = $recall->recall_type === 'Mock';
        $raw     = $f['raw'];
        $perRow  = 5;                                   // raw materials per block (columns)
        $blocks  = max(1, (int) ceil(count($raw) / $perRow));
        $rawRows = [
            'name' => 'Raw Material Name', 'batch' => 'Batch Number', 'production_date' => 'Production Date',
            'expiry' => 'Expiry Date', 'country' => 'Country of Origin', 'supplier' => 'Name of the Supplier',
            'received_date' => 'Date of Receiving', 'received_qty' => 'Total Quantity Received',
            'remaining' => 'Total Quantity remaining in store',
        ];
        $tick = fn($on) => '<span class="box">' . ($on ? '&#10004;' : '&nbsp;') . '</span>';
    @endphp
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Verdana, Arial, sans-serif; font-size: 11.5px; color: #111; margin: 0; padding: 0; background: #f2f2f2; }
        .sheet { width: 21cm; min-height: 29.7cm; margin: 1cm auto; padding: 1.1cm 1.1cm 1.3cm; background: #fff; box-shadow: 0 0 8px rgba(0,0,0,.15); }

        table.f { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.f td, table.f th { border: 1px solid #555; padding: 5px 7px; vertical-align: middle; word-wrap: break-word; }
        table.f + table.f { margin-top: -1px; }
        .lbl { background: #d9d9d9; font-weight: 700; }
        .val { white-space: pre-line; }
        .c { text-align: center; }
        .sec { font-weight: 700; padding: 12px 0 4px; font-size: 11.5px; text-transform: uppercase; }
        .gap { height: 10px; }

        .head td { height: 1.9cm; }
        .head .logo img { max-width: 4.2cm; max-height: 1.6cm; object-fit: contain; display: block; margin: 0 auto; }
        .head .title-top { background: #d9d9d9; font-weight: 700; font-size: 10px; text-align: center; padding: 2px; height: auto; }
        .head .title { font-weight: 700; font-size: 15px; text-align: center; letter-spacing: .3px; }
        .head .company { font-weight: 700; text-align: center; font-size: 11.5px; }
        .head .company small { display: block; font-weight: 400; font-size: 9.5px; color: #444; margin-top: 3px; white-space: pre-line; }
        .ref { display: flex; justify-content: space-between; font-size: 10.5px; color: #444; margin: 6px 0 2px; }

        table.cust th { background: #d9d9d9; font-weight: 700; text-align: center; }
        table.raw td { font-size: 10px; text-align: center; }
        table.raw td.lbl { text-align: left; font-size: 11px; }
        table.boxes th { background: #d9d9d9; font-weight: 700; text-align: center; font-size: 10.5px; }
        table.boxes td { text-align: center; white-space: pre-line; height: 1.2cm; }
        .pct { font-size: 14px; font-weight: 700; }

        .box { display: inline-block; width: 13px; height: 13px; border: 1px solid #333; text-align: center; line-height: 11px; font-size: 11px; margin-right: 5px; vertical-align: -2px; }
        .yn { white-space: nowrap; margin-right: 22px; }
        table.f.sign td { border: 0; padding: 22px 0 0; }
        .sign .line { border-top: 1px solid #555; padding-top: 4px; margin-right: 30px; }
        table.f.sign + table.f.foot { margin-top: 18px; }
        .foot td { text-align: center; padding: 3px; font-size: 10.5px; }
        .foot .lbl { font-weight: 400; }
        .foot .v { font-weight: 700; }
        .avoid { page-break-inside: avoid; }

        #buttons { width: 21cm; margin: 0 auto 1cm auto; text-align: right; }
        #buttons button { font-size: 13px; padding: 8px 18px; margin-left: 8px; border: 1px solid #444; background: #fff; border-radius: 4px; cursor: pointer; }
        #buttons button:hover { background: #eee; }

        @page { size: A4 portrait; margin: 0.8cm; }
        @media print {
            body { background: #fff; }
            .sheet { box-shadow: none; margin: 0; padding: 0; width: auto; min-height: 0; }
            #buttons { display: none; }
            .lbl, .head .title-top, table.cust th, table.boxes th { background: #d9d9d9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
<div class="sheet">

    {{-- ── Document header ── --}}
    <table class="f head">
        <colgroup><col style="width:24%"><col style="width:50%"><col style="width:26%"></colgroup>
        <tr>
            <td rowspan="2" class="logo">
                @if (!empty($store->logo))
                    <img src="{{ config('app.asset_base_url') }}/uploads/store/{{ $store->logo }}" alt="Logo">
                @endif
            </td>
            <td class="title-top">DOCUMENT TITLE</td>
            <td rowspan="2" class="company">{{ strtoupper($store->name ?? '') }}@if (!empty($store->address))<small>{{ $store->address }}</small>@endif</td>
        </tr>
        <tr><td class="title">PRODUCT TRACEABILITY AND RECALL FORM</td></tr>
    </table>
    <div class="ref">
        <span>Recall No: <b>{{ $recall->recall_no }}</b> · {{ $recall->recall_type }} recall</span>
        <span>Submitted {{ $recall->ended_at ? $recall->ended_at->format('d-M-Y H:i') : '' }}</span>
    </div>

    {{-- ── Recall header ── --}}
    <table class="f">
        <colgroup><col style="width:24%"><col style="width:26%"><col style="width:24%"><col style="width:26%"></colgroup>
        <tr><td class="lbl">Recall Date:</td><td class="val c">{{ $f['recall_date'] }}</td>
            <td class="lbl">Coordinator of the Recall:</td><td class="val">{{ $f['coordinator'] }}</td></tr>
        <tr><td class="lbl">Reason for the Recall:</td><td class="val">{{ $f['reason'] }}</td>
            <td class="lbl">Finished Product Affected:</td><td class="val">{{ $f['finished_product_affected'] }}</td></tr>
    </table>
    <table class="f">
        <colgroup><col style="width:32%"><col style="width:68%"></colgroup>
        <tr><td class="lbl">Number of people affected:</td><td class="val">{{ $f['people_affected'] }}</td></tr>
        <tr><td class="lbl">Common symptoms of victims:</td><td class="val">{{ $f['symptoms'] }}</td></tr>
        <tr><td class="lbl">Did informed Government Body?</td><td class="val">{{ $f['govt_informed'] }}</td></tr>
        <tr><td class="lbl">Is it required to inform media?</td><td class="val">{{ $f['media_required'] }}</td></tr>
        <tr><td class="lbl">Potential source of contaminant?</td><td class="val">{{ $f['contaminant_source'] }}</td></tr>
    </table>

    {{-- ── Forward traceability ── --}}
    <div class="sec">Product details (forward traceability)</div>
    <table class="f">
        <colgroup><col style="width:32%"><col style="width:68%"></colgroup>
        @foreach ([
            'Name of the Products:' => 'products', 'Ingredients:' => 'ingredients', 'Packing Details (Weight / Size):' => 'packing',
            'Lot Number:' => 'lots', 'Production Date:' => 'production_dates', 'Expiry Date:' => 'expiry_dates',
            'Is there any affected product in the store:' => 'in_store', 'Total quantity of product produced:' => 'total_produced',
            'Total quantity distributed:' => 'total_distributed'] as $label => $key)
            <tr><td class="lbl">{{ $label }}</td><td class="val">{{ $f[$key] }}</td></tr>
        @endforeach
    </table>
    <table class="f cust">
        <colgroup><col style="width:32%"><col style="width:36%"><col style="width:14%"><col style="width:18%"></colgroup>
        <tr><td class="lbl" rowspan="{{ max(1, count($f['customers'])) + 1 }}" style="vertical-align:top">Details of the customers with quantity distributed:</td>
            <th>Customer Name</th><th>Date of Delivery</th><th>Quantity</th></tr>
        @forelse ($f['customers'] as [$name, $date, $qty])
            <tr><td>{{ $name }}</td><td class="c">{{ $date }}</td><td class="c">{{ $qty }}</td></tr>
        @empty
            <tr><td colspan="3" class="c">Not distributed to any customer</td></tr>
        @endforelse
    </table>

    {{-- ── Backward traceability ── --}}
    <div class="sec">Raw material details (backward traceability)</div>
    @for ($b = 0; $b < $blocks; $b++)
        @php $chunk = array_slice($raw, $b * $perRow, $perRow); @endphp
        <table class="f raw avoid" @if ($b > 0) style="margin-top:6px" @endif>
            <colgroup><col style="width:25%">@for ($i = 0; $i < $perRow; $i++)<col style="width:15%">@endfor</colgroup>
            @foreach ($rawRows as $key => $label)
                <tr>
                    <td class="lbl">{{ $label }}:</td>
                    @for ($i = 0; $i < $perRow; $i++)
                        <td>{{ $chunk[$i][$key] ?? '' }}</td>
                    @endfor
                </tr>
            @endforeach
        </table>
    @endfor

    {{-- ── Boxes (A)–(E) ── --}}
    <div class="gap"></div>
    <table class="f boxes avoid">
        <colgroup><col style="width:22%"><col style="width:20%"><col style="width:19%"><col style="width:22%"><col style="width:17%"></colgroup>
        <tr><th>(A)</th><th>(B)</th><th>(C)</th><th>(D)</th><th>(E)</th></tr>
        <tr><th>Total quantity of finished product produced</th><th>Total quantity of finished product distributed</th>
            <th>Quantity of finished product still in storage</th><th>Quantity of raw ingredient lot / batch code Disposed or On-Hold (if applicable)</th>
            <th>Percentage (%) of Product Recovered =</th></tr>
        @forelse ($f['boxes'] as [$a, $bb, $c, $d, $e])
            <tr><td>{{ $a }}</td><td>{{ $bb }}</td><td>{{ $c }}</td><td>{{ $d }}</td><td class="pct">{{ $e }}</td></tr>
        @empty
            <tr><td></td><td></td><td></td><td></td><td></td></tr>
        @endforelse
    </table>

    {{-- ── Timing, summary ── --}}
    <div class="gap"></div>
    <table class="f avoid">
        <colgroup><col style="width:24%"><col style="width:34%"><col style="width:20%"><col style="width:22%"></colgroup>
        <tr><td class="lbl">Recall Start Time:</td><td class="val">{{ $f['start'] }}</td>
            <td class="lbl">Total Time for the {{ $isMock ? 'Mock ' : '' }}Recall:</td><td class="val">{{ $f['total_time'] }}</td></tr>
        <tr><td class="lbl">End Time:</td><td class="val">{{ $f['end'] }}</td>
            <td class="lbl">Total Time within 2 Hours?</td>
            <td><span class="yn">{!! $tick($f['within_2h'] === true) !!}YES</span><span class="yn">{!! $tick($f['within_2h'] === false) !!}NO</span></td></tr>
    </table>
    <table class="f avoid">
        <colgroup><col style="width:24%"><col style="width:76%"></colgroup>
        <tr><td class="lbl" style="height:2.2cm;vertical-align:top">Summary of the {{ $isMock ? 'Mock ' : '' }}Recall (understanding of the team, customer response, areas for improvement etc.)</td>
            <td class="val" style="vertical-align:top">{{ $f['summary'] }}</td></tr>
        <tr><td class="lbl">Product 100% Traced and Recalled?</td>
            <td><span class="yn">{!! $tick($f['fully_traced'] === 'Yes') !!}YES</span><span class="yn">{!! $tick($f['fully_traced'] === 'No') !!}NO</span></td></tr>
        <tr><td class="lbl" style="height:1.3cm;vertical-align:top">Documents of evidence attached:</td><td class="val" style="vertical-align:top">{{ $f['evidence'] }}</td></tr>
    </table>

    {{-- ── Sign-off ── --}}
    <table class="f sign avoid">
        <colgroup><col style="width:50%"><col style="width:50%"></colgroup>
        <tr>
            <td><div class="line"><b>Prepared by:</b> {{ $f['prepared_by'] }}</div></td>
            <td><div class="line"><b>Verified by:</b> {{ $f['verified_by'] }}</div></td>
        </tr>
    </table>

    {{-- ── Controlled document footer ── --}}
    <table class="f foot">
        <tr><td class="lbl">Document Number</td><td class="lbl">Revision Number</td><td class="lbl">Effective Date</td></tr>
        <tr><td class="v">{{ $doc->doc_no }}</td><td class="v">{{ $doc->rev_no }}</td><td class="v">{{ $doc->effective_date ? sys_date($doc->effective_date) : '—' }}</td></tr>
    </table>
</div>

<div id="buttons">
    <button onclick="window.print(); return false">Print</button>
    @if (Request::get('destination'))
        <button onclick="window.location='{{ URL::to(Request::get('destination')) }}'; return false">Close</button>
    @else
        <button onclick="window.close(); return false">Close</button>
    @endif
</div>
</body>
</html>
