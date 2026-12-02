@php
    $img = function ($file) {
        if (empty($file) || !is_string($file) || str_contains($file, 'tmp') || str_contains($file, '\\') || str_contains($file, ':')) return null;
        if (file_exists(public_path('uploads/store/' . $file))) return asset('uploads/store/' . $file);
        return config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $file : null;
    };
    $logoUrl = $img($store->logo ?? null);
    $wmUrl = $img($store->watermark_logo ?? null);
    $qrUrl = $img($store->qr ?? null);
    $details = $qc->details;
    $total = $details->count();
    $pass = $details->where('result', 'Pass')->count();
    $fail = $details->where('result', 'Fail')->count();
    $pct = fn ($n) => $total ? rtrim(rtrim(number_format($n / $total * 100, 1), '0'), '.') . '%' : '0%';
    $status = $qc->status ?: 'Hold';
    $decision = ['Approved' => ['ok', 'Approved for use'], 'Rejected' => ['bad', 'Rejected - not for use']][$status] ?? ['warn', 'On hold - pending review'];
    $byLabel = ['Approved' => 'Approved by', 'Rejected' => 'Rejected by'][$status] ?? 'Held by';
    $title = $doc->form_title ?: 'Material Inspection';
    $inspector = optional($qc->qcInspector)->name;
    $unitName = optional($qc->unitdata)->name;
    $qty = rtrim(rtrim(number_format((float) $qc->quantity, 3, '.', ','), '0'), '.');
    $d = fn ($v) => $v ? sys_date(\Carbon\Carbon::parse($v)->toDateString()) : '—';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ $qc->qc_number }}</title>
    <style>
        :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --line-strong:#d1d5db; --soft:#f8fafc; --brand:#1e3a8a; --brand-soft:#eef2ff;
                --ok:#047857; --ok-soft:#ecfdf5; --bad:#be123c; --bad-soft:#fef2f2; --warn:#b45309; --warn-soft:#fffbeb; }
        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { background:#e9edf3; }
        body { font-family:"Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size:11px; color:var(--ink); -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .print-fab { position:fixed; top:18px; right:22px; z-index:10; display:inline-flex; gap:8px; }
        .print-fab button { padding:10px 18px; border:0; border-radius:6px; background:var(--brand); color:#fff; font-size:13px; font-weight:600; cursor:pointer; box-shadow:0 4px 14px rgba(30,58,138,.35); }
        .print-fab button.light { background:#fff; color:var(--ink); box-shadow:0 2px 8px rgba(15,23,42,.15); }
        .paper { position:relative; width:210mm; max-width:calc(100% - 32px); margin:30px auto; padding:14mm 13mm; background:#fff; border-radius:4px; box-shadow:0 4px 24px rgba(15,23,42,.12); overflow:hidden; }
        .wm { position:absolute; top:50%; left:50%; transform:translate(-50%, -50%); width:11cm; opacity:.06; pointer-events:none; z-index:0; }
        .paper > * { position:relative; z-index:1; }
        .letterhead { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; padding-bottom:12px; }
        .company h2 { font-size:17px; font-weight:700; color:var(--brand); line-height:1.2; }
        .company .meta { font-style:normal; color:var(--muted); font-size:10px; line-height:1.6; margin-top:4px; white-space:pre-line; }
        .logo img { width:4.5cm; height:1.8cm; object-fit:contain; display:block; }
        .title-strip { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 0; border-top:3px solid var(--brand); border-bottom:1px solid var(--line); }
        .title-strip h1 { font-size:16px; font-weight:700; letter-spacing:.5px; text-transform:uppercase; }
        .title-strip .right { display:flex; align-items:center; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
        .ref { display:inline-block; padding:3px 12px; background:var(--brand-soft); color:var(--brand); border-radius:999px; font-weight:700; font-size:11px; white-space:nowrap; }
        .ref.loc { background:var(--ok-soft); color:var(--ok); }
        .info { display:grid; grid-template-columns:repeat(3, 1fr); gap:0; margin:14px 0; border:1px solid var(--line); border-radius:8px; overflow:hidden; }
        .info div { padding:7px 12px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
        .info div:nth-child(3n) { border-right:0; }
        .info span { display:block; font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; color:#475569; font-weight:600; }
        .info b { display:block; font-size:11px; margin-top:2px; word-break:break-word; }
        .info .wide { grid-column:span 3; border-right:0; }
        .summary { display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin:0 0 14px; }
        .tile { border:1px solid var(--line); border-radius:8px; padding:8px 12px; background:var(--soft); }
        .tile .label { font-size:9px; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); font-weight:600; }
        .tile .value { font-size:14px; font-weight:700; margin-top:3px; }
        .tile .value small { font-size:10px; color:var(--muted); font-weight:600; margin-left:4px; }
        .tile.ok .value { color:var(--ok); } .tile.bad .value { color:var(--bad); } .tile.warn .value { color:var(--warn); }
        .section { border:1px solid var(--line); border-radius:8px; overflow:hidden; }
        table { width:100%; border-collapse:collapse; font-size:10.5px; }
        thead { display:table-header-group; }
        th { text-align:left; font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:#334155; padding:7px 8px; border-bottom:1px solid var(--line-strong); background:#f8fafc; }
        td { padding:6px 8px; border-bottom:1px solid var(--line); vertical-align:top; }
        tbody tr:last-child td { border-bottom:0; }
        tbody tr:nth-child(even) td { background:#fbfcfe; }
        tr { break-inside:avoid; }
        .c { text-align:center; } .muted { color:var(--muted); }
        .pill { display:inline-block; padding:1px 9px; border-radius:999px; font-size:9px; font-weight:700; }
        .p-ok { background:var(--ok-soft); color:var(--ok); } .p-bad { background:var(--bad-soft); color:var(--bad); } .p-warn { background:var(--warn-soft); color:var(--warn); }
        .remarks { margin-top:12px; border:1px solid var(--line); border-radius:8px; padding:8px 12px; font-size:10.5px; }
        .remarks b { color:var(--muted); font-size:9px; text-transform:uppercase; letter-spacing:.5px; margin-right:6px; }
        .decision { display:flex; justify-content:space-between; align-items:center; margin-top:12px; padding:10px 14px; border-radius:8px; border:1px solid var(--line); }
        .decision.ok { background:var(--ok-soft); border-color:#a7f3d0; } .decision.bad { background:var(--bad-soft); border-color:#fecdd3; } .decision.warn { background:var(--warn-soft); border-color:#fde68a; }
        .decision .lbl { font-size:9px; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); font-weight:700; }
        .decision .val { font-size:14px; font-weight:800; text-transform:uppercase; letter-spacing:.4px; }
        .decision.ok .val { color:var(--ok); } .decision.bad .val { color:var(--bad); } .decision.warn .val { color:var(--warn); }
        .signatures { display:grid; grid-template-columns:repeat(3, 1fr); gap:34px; margin-top:34px; break-inside:avoid; }
        .signatures div { border-top:1px solid var(--line-strong); padding-top:5px; text-align:center; color:var(--muted); font-size:10px; }
        .signatures div strong { display:block; color:var(--ink); font-size:10.5px; margin-bottom:2px; min-height:13px; }
        .doc-strip { display:grid; grid-template-columns:repeat(3, 1fr); margin-top:18px; border:1px solid var(--line); border-radius:6px; overflow:hidden; font-size:10px; break-inside:avoid; }
        .doc-strip div { padding:5px 10px; border-right:1px solid var(--line); }
        .doc-strip div:last-child { border-right:0; }
        .doc-strip span { display:block; color:var(--muted); font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; }
        .doc-strip b { font-size:10.5px; }
        .doc-footer { display:flex; justify-content:space-between; align-items:flex-end; gap:12px; margin-top:10px; color:var(--muted); font-size:9px; }
        .doc-footer img { width:2.2cm; height:auto; display:block; }
        @page { size:A4 portrait; margin:10mm 10mm 12mm; }
        @media print { html, body { background:#fff; } .print-fab { display:none !important; } .paper { width:auto; max-width:none; margin:0; padding:0; box-shadow:none; border-radius:0; overflow:visible; }
                       .wm { position:fixed; } }
    </style>
</head>
<body>
<div class="print-fab"><button type="button" onclick="window.print()">Print</button><button type="button" class="light" onclick="window.close()">Close</button></div>
<div class="paper">
    @if($wmUrl)<img class="wm" src="{{ $wmUrl }}" alt="" onerror="this.remove()">@endif

    <div class="letterhead">
        <div class="company">
            <h2>{{ $store->invoice_company_name ?? $store->name ?? '' }}</h2>
            @if(!empty($store->address))<address class="meta">{{ $store->address }}</address>@endif
        </div>
        @if($logoUrl)<div class="logo"><img src="{{ $logoUrl }}" alt="Logo" onerror="this.parentNode.style.display='none'"></div>@endif
    </div>

    <div class="title-strip">
        <h1>{{ $title }}</h1>
        <div class="right">
            @if($qc->location_code)<span class="ref loc">Location {{ $qc->location_code }}{{ $locationName ? ' · ' . $locationName : '' }}</span>@endif
            <span class="ref">{{ $qc->qc_number }}</span>
        </div>
    </div>

    <div class="info">
        <div><span>QC type</span><b>{{ optional($qc->parameterType)->name ?? '—' }}</b></div>
        <div><span>Date &amp; time</span><b>{{ $qc->date_time ? sys_date(\Carbon\Carbon::parse($qc->date_time)->toDateString()) . ' ' . \Carbon\Carbon::parse($qc->date_time)->format('H:i') : '—' }}</b></div>
        <div><span>Reference</span><b>{{ $qc->reference ?: '—' }}</b></div>
        <div class="wide"><span>Product</span><b>{{ optional($qc->product)->name ?? '—' }}</b></div>
        <div><span>Supplier</span><b>{{ optional($qc->supplier)->name ?? '—' }}</b></div>
        <div><span>Country of origin</span><b>{{ optional($qc->country)->name ?? '—' }}</b></div>
        <div><span>Quantity</span><b>{{ $qty }} {{ $unitName }}</b></div>
        <div><span>Batch / lot no.</span><b>{{ $qc->batch_lot_no ?: '—' }}</b></div>
        <div><span>Production date</span><b>{{ $d($qc->production_date) }}</b></div>
        <div><span>Expiry date</span><b>{{ $d($qc->expiry_date) }}</b></div>
    </div>

    <div class="summary">
        <div class="tile"><div class="label">Parameters checked</div><div class="value">{{ $total }}</div></div>
        <div class="tile ok"><div class="label">Passed</div><div class="value">{{ $pass }}<small>{{ $pct($pass) }}</small></div></div>
        <div class="tile {{ $fail ? 'bad' : '' }}"><div class="label">Failed</div><div class="value">{{ $fail }}<small>{{ $pct($fail) }}</small></div></div>
        <div class="tile {{ $decision[0] }}"><div class="label">Status</div><div class="value">{{ strtoupper($status) }}</div></div>
    </div>

    <div class="section">
        <table>
            <thead><tr><th class="c" style="width:30px">#</th><th style="width:26%">Parameter</th><th>Specification / expectation</th><th style="width:18%">Observed value</th><th class="c" style="width:62px">Result</th><th style="width:18%">Remarks</th></tr></thead>
            <tbody>
            @forelse($details as $i => $dt)
                <tr>
                    <td class="c muted">{{ $i + 1 }}</td>
                    <td><strong>{{ optional($dt->parameter)->parameter ?? '—' }}</strong></td>
                    <td class="muted">{{ optional($dt->parameter)->spec_expectation ?: '—' }}</td>
                    <td>{{ $dt->observed_value !== null && $dt->observed_value !== '' ? $dt->observed_value : '—' }}</td>
                    <td class="c"><span class="pill {{ $dt->result === 'Pass' ? 'p-ok' : 'p-bad' }}">{{ $dt->result === 'Pass' ? 'PASS' : 'FAIL' }}</span></td>
                    <td>{{ $dt->remarks ?: '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="c muted" style="padding:14px">No parameters recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($qc->remarks)<div class="remarks"><b>Narration</b>{{ $qc->remarks }}</div>@endif

    <div class="decision {{ $decision[0] }}">
        <div><div class="lbl">Overall decision</div><div class="val">{{ $decision[1] }}</div></div>
        <div style="text-align:right"><div class="lbl">{{ $byLabel }}</div><div style="font-weight:700;font-size:11px">{{ $inspector ?: '—' }}</div></div>
    </div>

    <div class="signatures">
        <div><strong>{{ $inspector }}</strong>Inspected by (QC)</div>
        <div><strong>&nbsp;</strong>Verified by</div>
        <div><strong>&nbsp;</strong>Date</div>
    </div>

    <div class="doc-strip">
        <div><span>Document number</span><b>{{ $doc->doc_no }}</b></div>
        <div><span>Revision number</span><b>{{ $doc->rev_no }}</b></div>
        <div><span>Effective date</span><b>{{ $doc->effective_date ? sys_date($doc->effective_date) : '—' }}</b></div>
    </div>
    <div class="doc-footer">
        <span>This is a computer-generated quality control report.<br>Printed by {{ Auth::user()->name ?? '' }} on {{ sys_date(now()->toDateString()) }} {{ now()->format('H:i') }}</span>
        @if($qrUrl)<img src="{{ $qrUrl }}" alt="QR" onerror="this.remove()">@endif
    </div>
</div>
</body>
</html>
