@php
    $dec = $currencyDecimals ?? 2;
    $money = fn ($v) => number_format((float) $v, $dec);
    // Unit costs follow the currency decimal setup too (was hardcoded to 4).
    $unitCostFmt = fn ($v) => number_format(round((float) $v, $dec), $dec);
    $qtyFmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';

    // Logo: same source as payment-collection print-group.blade.php
    $logoUrl = !empty($store->logo)
        ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $store->logo
        : null;

    $storeName    = $store->name ?? '';
    $storeAddress = $store->address ?? '';

    $prodQty     = (float) ($production->quantity ?? 0);
    $prodCost    = (float) ($production->production_cost ?? 0);
    $prodUnit    = $production->unitData->name ?? '';
    $costPerUnit = $prodQty > 0 ? $prodCost / $prodQty : 0;

    $typeClass = [
        'FINISHED'      => 't-finished',
        'SEMI-FINISHED' => 't-semi',
        'RAW-MATERIAL'  => 't-raw',
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cost Sheet - {{ $production->invoice_no }}</title>
    <style>
        :root {
            --ink: #1f2937;
            --muted: #6b7280;
            --line: #e5e7eb;
            --line-strong: #d1d5db;
            --soft: #f8fafc;
            --brand: #1e3a8a;
            --brand-soft: #eef2ff;
            --ok: #047857;
            --ok-soft: #ecfdf5;
            --warn: #b45309;
            --warn-soft: #fffbeb;
            --raw: #7c3aed;
            --raw-soft: #f5f3ff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { background: #e9edf3; }
        body {
            font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 11px;
            color: var(--ink);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

        /* ── Floating print button (screen only) ── */
        .print-fab {
            position: fixed; top: 18px; right: 22px; z-index: 10;
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 18px; border: 0; border-radius: 6px;
            background: var(--brand); color: #fff;
            font-size: 13px; font-weight: 600; cursor: pointer;
            box-shadow: 0 4px 14px rgba(30, 58, 138, .35);
        }
        .print-fab:hover { background: #172e6e; }
        .print-fab svg { width: 16px; height: 16px; }

        /* ── Floating paper ── */
        .paper {
            width: 297mm; max-width: calc(100% - 32px);
            margin: 30px auto; padding: 14mm 12mm;
            background: #fff; border-radius: 4px;
            box-shadow: 0 4px 24px rgba(15, 23, 42, .12);
        }

        /* ── Letterhead: company left, logo right ── */
        .letterhead {
            display: flex; justify-content: space-between; align-items: flex-start;
            gap: 20px; padding-bottom: 12px;
        }
        .company h2 { font-size: 17px; font-weight: 700; color: var(--brand); line-height: 1.2; }
        .company .meta { font-style: normal; color: var(--muted); font-size: 10px; line-height: 1.6; margin-top: 4px; white-space: pre-line; }
        .logo img { width: 4.5cm; height: 1.8cm; object-fit: contain; display: block; }

        /* ── Title strip ── */
        .title-strip {
            display: flex; justify-content: space-between; align-items: center;
            padding: 10px 0; border-top: 3px solid var(--brand); border-bottom: 1px solid var(--line);
        }
        .title-strip h1 {
            font-size: 18px; font-weight: 700; letter-spacing: .6px;
            text-transform: uppercase; color: var(--ink);
        }
        .title-strip .right { display: flex; align-items: center; gap: 12px; }
        .title-strip .date { color: var(--muted); font-size: 10.5px; }
        .title-strip .ref {
            display: inline-block; padding: 3px 12px;
            background: var(--brand-soft); color: var(--brand);
            border-radius: 999px; font-weight: 700; font-size: 11.5px;
        }

        /* ── Summary tiles ── */
        .summary {
            display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 10px; margin: 14px 0 16px;
        }
        .tile {
            border: 1px solid var(--line); border-radius: 8px;
            padding: 8px 12px; background: var(--soft);
        }
        .tile .label {
            font-size: 9px; text-transform: uppercase; letter-spacing: .6px;
            color: var(--muted); font-weight: 600;
        }
        .tile .value { font-size: 13px; font-weight: 700; margin-top: 3px; }
        .tile.highlight { background: var(--brand); border-color: var(--brand); }
        .tile.highlight .label { color: #c7d2fe; }
        .tile.highlight .value { color: #fff; }

        /* ── Sections ── */
        .section {
            border: 1px solid var(--line); border-radius: 8px;
            overflow: hidden; margin-bottom: 14px;
        }
        .section-head {
            display: flex; justify-content: space-between; align-items: center;
            gap: 12px; padding: 8px 12px;
            background: var(--soft); border-bottom: 1px solid var(--line);
            break-after: avoid;
        }
        .section-head .left { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .section-head .product { font-size: 12.5px; font-weight: 700; }
        .section-head .sub { color: var(--muted); font-size: 10px; }
        .pill {
            display: inline-block; padding: 2px 8px; border-radius: 999px;
            font-size: 9px; font-weight: 700; letter-spacing: .4px; white-space: nowrap;
        }
        .t-finished { background: var(--ok-soft); color: var(--ok); }
        .t-semi     { background: var(--warn-soft); color: var(--warn); }
        .t-raw      { background: var(--raw-soft); color: var(--raw); }
        .level { color: var(--muted); font-size: 9.5px; font-weight: 600; }

        table { width: 100%; border-collapse: collapse; font-size: 10.5px; table-layout: fixed; }
        thead { display: table-header-group; }
        th {
            text-align: left; font-size: 9px; font-weight: 700;
            text-transform: uppercase; letter-spacing: .5px; color: var(--muted);
            padding: 7px 10px; border-bottom: 1px solid var(--line-strong);
            background: #fff;
        }
        td { padding: 6px 10px; border-bottom: 1px solid var(--line); vertical-align: top; }
        tbody tr:nth-child(even) td { background: #fbfcfe; }
        tr { break-inside: avoid; }
        .src { font-size: 9px; max-width: 100%; white-space: normal; line-height: 1.3; }
        .src-prod { background: var(--brand-soft); color: var(--brand); }
        .src-mat  { background: #f1f5f9; color: #334155; }
        .src-cust { background: var(--warn-soft); color: var(--warn); }
        .ref-cell { color: var(--muted); font-size: 9.5px; word-break: break-word; }

        .total-row td {
            background: var(--brand-soft) !important;
            border-top: 1px solid #c7d2fe; border-bottom: 0;
            font-weight: 700; color: var(--brand);
        }
        .total-row .per-unit { font-weight: 600; font-size: 10px; }

        /* ── Footer ── */
        .signatures {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 40px;
            margin-top: 36px; break-inside: avoid;
        }
        .signatures div {
            border-top: 1px solid var(--line-strong); padding-top: 5px;
            text-align: center; color: var(--muted); font-size: 10px;
        }
        .doc-footer {
            display: flex; justify-content: space-between;
            margin-top: 18px; padding-top: 8px;
            border-top: 1px solid var(--line);
            color: var(--muted); font-size: 9px;
        }

        /* ── Print ── */
        @page {
            size: A4 landscape;
            margin: 10mm 10mm 12mm;
            @bottom-right {
                content: "Page " counter(page) " of " counter(pages);
                font-size: 8px; color: #6b7280;
            }
        }
        @media print {
            html, body { background: #fff; }
            .print-fab { display: none !important; }
            .paper {
                width: auto; max-width: none; margin: 0; padding: 0;
                box-shadow: none; border-radius: 0;
            }
        }
        @media (max-width: 700px) {
            .summary { grid-template-columns: 1fr 1fr; }
            .paper { padding: 16px; margin-top: 70px; overflow-x: auto; }
        }
    </style>
</head>
<body>

    <button type="button" class="print-fab" onclick="window.print()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        Print
    </button>

    <div class="paper">

        {{-- Letterhead: company details left, logo right --}}
        <div class="letterhead">
            <div class="company">
                @if($storeName)<h2>{{ $storeName }}</h2>@endif
                @if($storeAddress)<address class="meta">{{ $storeAddress }}</address>@endif
            </div>
            @if($logoUrl)
                <div class="logo">
                    <img src="{{ $logoUrl }}" alt="Logo" onerror="this.parentNode.style.display='none'">
                </div>
            @endif
        </div>

        {{-- Title strip --}}
        <div class="title-strip">
            <h1>Cost Sheet</h1>
            <div class="right">
                @if(!empty($production->in_date))
                    <span class="date">Production Date: {{ sys_date($production->in_date) }}</span>
                @endif
                <span class="ref">{{ $production->invoice_no }}</span>
            </div>
        </div>

        {{-- Summary --}}
        <div class="summary">
            <div class="tile">
                <div class="label">Product</div>
                <div class="value">{{ $production->product->name ?? 'N/A' }}</div>
            </div>
            <div class="tile">
                <div class="label">Produced Qty</div>
                <div class="value">{{ $qtyFmt($prodQty) }} {{ $prodUnit }}</div>
            </div>
            <div class="tile">
                <div class="label">Cost / {{ $prodUnit ?: 'Unit' }}</div>
                <div class="value">{{ $unitCostFmt($costPerUnit) }}</div>
            </div>
            <div class="tile">
                <div class="label">Cost Levels</div>
                <div class="value">{{ count($sections) }}</div>
            </div>
            <div class="tile highlight">
                <div class="label">Total Cost</div>
                <div class="value">{{ $money($prodCost) }}</div>
            </div>
        </div>

        {{-- Sections --}}
        @foreach($sections as $section)
            @php
                $level = (int) ($section['level'] ?? 0);
                $pillClass = $typeClass[$section['type']] ?? 't-semi';
            @endphp
            <div class="section">
                <div class="section-head">
                    <div class="left">
                        <span class="pill {{ $pillClass }}">{{ $section['type'] }}</span>
                        <span class="product">{{ $section['product_name'] }}</span>
                        <span class="sub">
                            {{ $section['invoice_no'] }}
                            @if(!empty($section['in_date'])) &middot; {{ sys_date($section['in_date']) }} @endif
                        </span>
                    </div>
                    <span class="level">{{ $level === 0 ? 'Main Production' : 'Sub-level ' . $level }}</span>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th style="width:4%;">#</th>
                            <th style="width:25%;">Component</th>
                            <th style="width:7%;">Unit</th>
                            <th style="width:9%;" class="num">Quantity</th>
                            <th style="width:10%;" class="num">Unit Cost</th>
                            <th style="width:11%;" class="num">Cost</th>
                            <th style="width:12%;">Source</th>
                            <th style="width:22%;">Source Reference</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($section['children'] as $i => $child)
                            @php
                                $isProd = stripos($child['source'] ?? '', 'production') !== false;
                                $isCust = stripos($child['source'] ?? '', 'customer') !== false;
                                $srcClass = $isProd ? 'src-prod' : ($isCust ? 'src-cust' : 'src-mat');
                            @endphp
                            <tr>
                                <td style="color:var(--muted);">{{ $i + 1 }}</td>
                                <td>{{ $child['product_name'] }}</td>
                                <td>{{ $child['unit'] }}</td>
                                <td class="num">{{ number_format($child['quantity'], 3) }}</td>
                                <td class="num">{{ $unitCostFmt($child['unit_cost']) }}</td>
                                <td class="num">{{ $money($child['total_cost']) }}</td>
                                <td><span class="pill src {{ $srcClass }}">{{ $child['source'] }}</span></td>
                                <td class="ref-cell">{{ $child['source_reference'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" style="text-align:center; color:var(--muted);">No components</td></tr>
                        @endforelse

                        <tr class="total-row">
                            <td colspan="5" class="num">Total Cost</td>
                            <td class="num">{{ $money($section['total_cost']) }}</td>
                            <td colspan="2" class="per-unit">
                                {{ $qtyFmt($section['total_qty']) }} {{ $section['unit'] }}
                                &nbsp;&middot;&nbsp;
                                {{ $unitCostFmt($section['per_unit_cost']) }} / {{ $section['unit'] }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endforeach

        {{-- Signatures --}}
        <div class="signatures">
            <div>Prepared By</div>
            <div>Checked By</div>
            <div>Approved By</div>
        </div>

        <div class="doc-footer">
            <span>Printed by {{ Auth::user()->name ?? '' }} on {{ now()->format('d-M-Y h:i A') }}</span>
            <span>{{ $storeName }}</span>
        </div>
    </div>

</body>
</html>
