@php
    $logoUrl = !empty($store->logo) ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $store->logo : null;
    $storeName = $store->name ?? '';
    $storeAddress = $store->address ?? '';
    $nParams = $params->count();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $def['title'] }} - {{ sys_date($date) }}{{ $location ? ' - ' . $location : '' }}</title>
    <style>
        :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --line-strong:#d1d5db; --soft:#f8fafc; --brand:#1e3a8a; --brand-soft:#eef2ff;
                --ok:#047857; --ok-soft:#ecfdf5; --bad:#be123c; --bad-soft:#fef2f2; --warn:#b45309; --warn-soft:#fffbeb; }
        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { background:#e9edf3; }
        body { font-family:"Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size:11px; color:var(--ink); -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .print-fab { position:fixed; top:18px; right:22px; z-index:10; display:inline-flex; align-items:center; gap:8px; padding:10px 18px; border:0; border-radius:6px;
                     background:var(--brand); color:#fff; font-size:13px; font-weight:600; cursor:pointer; box-shadow:0 4px 14px rgba(30,58,138,.35); }
        .paper { width:297mm; max-width:calc(100% - 32px); margin:30px auto; padding:14mm 12mm; background:#fff; border-radius:4px; box-shadow:0 4px 24px rgba(15,23,42,.12); }
        .letterhead { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; padding-bottom:12px; }
        .company h2 { font-size:17px; font-weight:700; color:var(--brand); line-height:1.2; }
        .company .meta { font-style:normal; color:var(--muted); font-size:10px; line-height:1.6; margin-top:4px; white-space:pre-line; }
        .logo img { width:4.5cm; height:1.8cm; object-fit:contain; display:block; }
        .title-strip { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-top:3px solid var(--brand); border-bottom:1px solid var(--line); }
        .title-strip h1 { font-size:16px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
        .title-strip .right { display:flex; align-items:center; gap:12px; }
        .title-strip .date { color:var(--muted); font-size:10.5px; }
        .title-strip .ref { display:inline-block; padding:3px 12px; background:var(--brand-soft); color:var(--brand); border-radius:999px; font-weight:700; font-size:11px; }
        .summary { display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin:14px 0 14px; }
        .tile { border:1px solid var(--line); border-radius:8px; padding:8px 12px; background:var(--soft); }
        .tile .label { font-size:9px; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); font-weight:600; }
        .tile .value { font-size:13px; font-weight:700; margin-top:3px; }
        .tile.ok .value { color:var(--ok); } .tile.bad .value { color:var(--bad); }
        .section { border:1px solid var(--line); border-radius:8px; overflow:hidden; }
        table { width:100%; border-collapse:collapse; font-size:{{ $nParams > 7 ? '9.5px' : '10.5px' }}; }
        thead { display:table-header-group; }
        th { text-align:left; font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:#334155; padding:7px 6px; border-bottom:1px solid var(--line-strong); background:#f8fafc; vertical-align:bottom; }
        td { padding:5px 6px; border-bottom:1px solid var(--line); vertical-align:top; }
        tbody tr:nth-child(even) td { background:#fbfcfe; }
        tr { break-inside:avoid; }
        .c { text-align:center; } .muted { color:var(--muted); } .nowrap { white-space:nowrap; }
        .pill { display:inline-block; padding:1px 8px; border-radius:999px; font-size:9px; font-weight:700; }
        .p-Pass { background:var(--ok-soft); color:var(--ok); } .p-Fail { background:var(--bad-soft); color:var(--bad); } .p-Hold { background:var(--warn-soft); color:var(--warn); }
        .v-bad { color:var(--bad); font-weight:700; }
        .remarks { margin-top:12px; border:1px solid var(--line); border-radius:8px; padding:8px 12px; font-size:10.5px; min-height:34px; }
        .remarks b { color:var(--muted); font-size:9px; text-transform:uppercase; letter-spacing:.5px; margin-right:6px; }
        .signatures { display:grid; grid-template-columns:repeat(3, 1fr); gap:40px; margin-top:30px; break-inside:avoid; }
        .signatures div { border-top:1px solid var(--line-strong); padding-top:5px; text-align:center; color:var(--muted); font-size:10px; }
        .signatures div strong { display:block; color:var(--ink); font-size:10.5px; margin-bottom:2px; }
        .doc-strip { display:grid; grid-template-columns:repeat(3, 1fr); margin-top:16px; border:1px solid var(--line); border-radius:6px; overflow:hidden; font-size:9.5px; }
        .doc-strip div { padding:5px 10px; border-right:1px solid var(--line); }
        .doc-strip div:last-child { border-right:0; }
        .doc-strip span { display:block; color:var(--muted); font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; }
        .doc-footer { display:flex; justify-content:space-between; margin-top:10px; color:var(--muted); font-size:9px; }
        @page { size:A4 landscape; margin:10mm 10mm 12mm; }
        @media print { html, body { background:#fff; } .print-fab { display:none !important; } .paper { width:auto; max-width:none; margin:0; padding:0; box-shadow:none; border-radius:0; } }
    </style>
</head>
<body>
<button type="button" class="print-fab" onclick="window.print()">Print</button>
<div class="paper">
    <div class="letterhead">
        <div class="company">
            @if($storeName)<h2>{{ $storeName }}</h2>@endif
            @if($storeAddress)<address class="meta">{{ $storeAddress }}</address>@endif
        </div>
        @if($logoUrl)<div class="logo"><img src="{{ $logoUrl }}" alt="Logo" onerror="this.parentNode.style.display='none'"></div>@endif
    </div>

    <div class="title-strip">
        <h1>{{ $def['title'] }}</h1>
        <div class="right">
            @if($location)<span class="ref" style="background:#ecfdf5; color:#047857;">Location {{ $location }}{{ $locationName ? ' · ' . $locationName : '' }}</span>@endif
            <span class="date">Date: {{ sys_date($date) }}</span>
            <span class="ref">{{ $def['doc_no'] }}</span>
        </div>
    </div>

    @php
        $pass = $lines->where('overall_status', 'Pass')->count();
        $fail = $lines->where('overall_status', 'Fail')->count();
        $hold = $lines->where('overall_status', 'Hold')->count();
    @endphp
    <div class="summary">
        <div class="tile"><div class="label">Date</div><div class="value">{{ sys_date($date) }}</div></div>
        <div class="tile"><div class="label">{{ $report === 'retention' ? 'Samples retained' : 'Products inspected' }}</div><div class="value">{{ $lines->count() }}</div></div>
        @if($def['overall'])
            <div class="tile ok"><div class="label">Passed</div><div class="value">{{ $pass }}</div></div>
            <div class="tile {{ $fail || $hold ? 'bad' : '' }}"><div class="label">Failed / Hold</div><div class="value">{{ $fail }} / {{ $hold }}</div></div>
        @else
            <div class="tile"><div class="label">Batches</div><div class="value">{{ $lines->pluck('batch_no')->filter()->unique()->count() }}</div></div>
            <div class="tile"><div class="label">Recorded by</div><div class="value" style="font-size:12px;">{{ $savedBy ?: '—' }}</div></div>
        @endif
    </div>

    <div class="section">
        <table>
            <thead>
                <tr>
                    <th class="c" style="width:28px;">#</th>
                    @if($report === 'retention')<th class="nowrap">Date</th>@endif
                    <th>{{ $report === 'retention' ? 'Finished product' : 'Product name' }}</th>
                    @if($def['brand'])<th>Brand / Variety</th>@endif
                    @if($report === 'retention')
                        <th class="nowrap">Prod. date</th><th class="nowrap">Expiry</th><th class="nowrap">Batch code</th>
                    @else
                        <th class="nowrap">Batch code</th><th class="nowrap">Prod. date</th><th class="nowrap">Expiry</th>
                    @endif
                    @foreach($params as $p)<th class="c">{{ $paramName($p) }}</th>@endforeach
                    @if($def['overall'])<th class="c">Overall status</th>@endif
                    <th>Remarks</th>
                    @if($def['initial'])<th class="c">QC initial</th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse($lines as $i => $l)
                @php $v = json_decode($l->param_values, true) ?: []; $prod = $products[$l->product_id] ?? null; @endphp
                <tr>
                    <td class="c muted">{{ $i + 1 }}</td>
                    @if($report === 'retention')<td class="nowrap">{{ sys_date($date) }}</td>@endif
                    <td><strong>{{ $prod->name ?? ('#' . $l->product_id) }}</strong>
                        @if(!empty($productions[$l->production_id]))<div class="muted" style="font-size:8.5px;">{{ $productions[$l->production_id]->invoice_no }}</div>@endif</td>
                    @if($def['brand'])<td>{{ $prod && $prod->brand_id ? ($brands[$prod->brand_id] ?? '—') : '—' }}</td>@endif
                    @if($report === 'retention')
                        <td class="nowrap">{{ $l->prod_date ? sys_date($l->prod_date) : '—' }}</td>
                        <td class="nowrap">{{ $l->expiry_date ? sys_date($l->expiry_date) : '—' }}</td>
                        <td class="nowrap"><strong>{{ $l->batch_no ?: '—' }}</strong></td>
                    @else
                        <td class="nowrap"><strong>{{ $l->batch_no ?: '—' }}</strong></td>
                        <td class="nowrap">{{ $l->prod_date ? sys_date($l->prod_date) : '—' }}</td>
                        <td class="nowrap">{{ $l->expiry_date ? sys_date($l->expiry_date) : '—' }}</td>
                    @endif
                    @foreach($params as $p)
                        @php $val = $v[$p->id] ?? ''; $bad = in_array(mb_strtolower(trim($val)), ['not ok', 'nok', 'fail', 'rejected', 'x'], true); @endphp
                        <td class="c {{ $bad ? 'v-bad' : '' }}">{{ $val !== '' ? $val : '—' }}</td>
                    @endforeach
                    @if($def['overall'])<td class="c">@if($l->overall_status)<span class="pill p-{{ $l->overall_status }}">{{ $l->overall_status }}</span>@else — @endif</td>@endif
                    <td>{{ $l->remarks ?: '' }}</td>
                    @if($def['initial'])<td class="c">{{ $l->qc_initial ?: '' }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ 8 + $nParams }}" class="c muted" style="padding:14px;">Nothing recorded for this date.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="remarks"><b>Remarks</b>{{ $sheet->remarks ?: '' }}</div>

    <div class="signatures">
        <div><strong>{{ $savedBy ?: '' }}</strong>Prepared by (QC)</div>
        <div><strong>{{ $sheet->verified_by ?: '' }}</strong>Verified by</div>
        <div><strong>&nbsp;</strong>Date</div>
    </div>

    <div class="doc-strip">
        <div><span>Document number</span>{{ $def['doc_no'] }}</div>
        <div><span>Revision number</span>{{ $def['rev'] }}</div>
        <div><span>Effective date</span>{{ $def['effective'] ? sys_date($def['effective']) : '—' }}</div>
    </div>
    <div class="doc-footer">
        <span>Printed by {{ Auth::user()->name ?? '' }} on {{ now()->format('d-M-Y h:i A') }}</span>
        <span>{{ $storeName }}</span>
    </div>
</div>
</body>
</html>
