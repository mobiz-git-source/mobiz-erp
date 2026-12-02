{{-- Customer-facing WMS documents (2026-11-12): letterhead, title, info grid, @yield('body'), signatures, footer.
     Needs $store, $title, $docNo; optional $info (label => value), $signs (labels), $landscape. --}}
@php
  $co = $store->invoice_company_name ?? null ?: ($store->name ?? '');
  $logo = !empty($store->logo) ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $store->logo : null;
  $trn = $store->trn ?? $store->trn_no ?? $store->vat_no ?? $store->vat_number ?? $store->tax_number ?? null;
  $contact = collect([$store->phone ?? $store->mobile ?? null, $store->email ?? null])->filter()->implode(' · ');
  $signs = $signs ?? ['Prepared by', 'Checked by', 'Received by (customer)'];
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} {{ $docNo }}</title>
<style>
  @page { size:A4 {{ !empty($landscape) ? 'landscape' : 'portrait' }}; margin:12mm 12mm 14mm; }
  * { box-sizing:border-box; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  html, body { margin:0; background:#e9ebf0; color:#111827; font-family:Arial, Helvetica, sans-serif; font-size:9.5pt; }
  .sheet { background:#fff; width:{{ !empty($landscape) ? '297mm' : '210mm' }}; min-height:{{ !empty($landscape) ? '210mm' : '297mm' }}; margin:16px auto; padding:12mm; box-shadow:0 4px 24px rgba(0,0,0,.12); }
  .bar { position:sticky; top:0; display:flex; justify-content:center; gap:8px; padding:10px; background:#1f2937; z-index:5; }
  .bar button, .bar a { font:600 13px Arial; padding:7px 16px; border-radius:6px; border:0; cursor:pointer; text-decoration:none; }
  .bar .p { background:#4f46e5; color:#fff; } .bar .c { background:#fff; color:#111827; }
  @media print { html, body { background:#fff; } .sheet { margin:0; padding:0; width:auto; min-height:0; box-shadow:none; } .bar { display:none; } }

  .lh { display:flex; justify-content:space-between; align-items:center; gap:20px; padding-bottom:9px; border-bottom:3px solid #1f2937; }
  .lh-name { font-size:15pt; font-weight:800; margin:0 0 2px; }
  .lh-addr { font-size:8.5pt; color:#4b5563; white-space:pre-line; line-height:1.35; }
  .lh-trn { font-size:8.5pt; color:#111827; font-weight:700; margin-top:3px; }
  .lh-logo img { max-height:2.1cm; max-width:5.5cm; object-fit:contain; }
  .dt { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; margin:12px 0 12px; }
  .dt-t { font-size:16pt; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
  .dt-no { display:inline-block; margin-top:4px; padding:2px 10px; border:1.5px solid #111827; border-radius:4px; font-size:11pt; font-weight:700; }
  .info { border-collapse:collapse; }
  .info td { padding:3px 8px; border:1px solid #c7cbd4; font-size:8.8pt; vertical-align:top; }
  .info td.k { background:#f1f3f6; color:#4b5563; font-size:7.4pt; font-weight:700; text-transform:uppercase; letter-spacing:.04em; white-space:nowrap; }
  .info td.v { min-width:120px; font-weight:600; }
  h3.sec { font-size:8.5pt; text-transform:uppercase; letter-spacing:.06em; margin:14px 0 6px; padding-left:7px; border-left:3px solid #4f46e5; }
  .meta { display:grid; grid-template-columns:repeat(4, 1fr); gap:0; border:1px solid #c7cbd4; margin-bottom:8px; }
  .meta div { padding:4px 7px; border-right:1px solid #e5e7eb; font-size:8.6pt; } .meta div:last-child { border-right:0; }
  .meta b { display:block; font-size:7pt; color:#6b7280; text-transform:uppercase; letter-spacing:.04em; }
  table.g { width:100%; border-collapse:collapse; margin-bottom:6px; }
  table.g th { background:#1f2937; color:#fff; font-size:7.4pt; font-weight:700; text-transform:uppercase; letter-spacing:.04em; padding:5px 6px; border:1px solid #1f2937; text-align:left; }
  table.g td { padding:5px 6px; border:1px solid #c7cbd4; font-size:8.8pt; vertical-align:top; }
  table.g tbody tr:nth-child(even) td { background:#f7f8fa; }
  table.g .r { text-align:right; } table.g .c { text-align:center; } table.g .b { font-weight:800; }
  table.g tfoot td { font-weight:800; background:#eef0f4; border-top:2px solid #1f2937; }
  table.g tr { page-break-inside:avoid; } table.g thead { display:table-header-group; }
  .note { font-size:8.3pt; color:#374151; margin-top:8px; padding:6px 8px; background:#f7f8fa; border:1px dashed #c7cbd4; }
  .signs { display:grid; grid-template-columns:repeat({{ count($signs) }}, 1fr); gap:26px; margin-top:28px; page-break-inside:avoid; }
  .signs div { font-size:8pt; color:#4b5563; text-transform:uppercase; letter-spacing:.04em; font-weight:700; }
  .signs span { display:block; border-bottom:1px solid #111827; height:34px; margin-top:4px; }
  .signs small { display:block; text-transform:none; letter-spacing:0; font-weight:400; color:#6b7280; margin-top:3px; }
  .ft { margin-top:16px; padding-top:6px; border-top:1px solid #d1d5db; font-size:7.4pt; color:#6b7280; display:flex; justify-content:space-between; }
</style>
</head>
<body>
<div class="bar"><button class="p" onclick="window.print()">Print / Save as PDF</button><a class="c" href="javascript:history.back()">Back</a></div>
<div class="sheet">
  <div class="lh">
    <div>
      <div class="lh-name">{{ $co }}</div>
      <div class="lh-addr">{{ $store->address ?? '' }}</div>
      @if($contact)<div class="lh-addr">{{ $contact }}</div>@endif
      @if($trn)<div class="lh-trn">TRN {{ $trn }}</div>@endif
    </div>
    @if($logo)<div class="lh-logo"><img src="{{ $logo }}" alt=""></div>@endif
  </div>
  <div class="dt">
    <div><div class="dt-t">{{ $title }}</div>@if($docNo)<div class="dt-no">{{ $docNo }}</div>@endif</div>
    @if(!empty($info))
      @php $pairs = array_chunk($info, 2, true); @endphp
      <table class="info">
        @foreach($pairs as $pair)
          <tr>@foreach($pair as $k => $v)<td class="k">{{ $k }}</td><td class="v">{{ $v === null || $v === '' ? '—' : $v }}</td>@endforeach
            @if(count($pair) < 2)<td class="k"></td><td class="v"></td>@endif</tr>
        @endforeach
      </table>
    @endif
  </div>

  @yield('body')

  <div class="signs">@foreach($signs as $s)<div>{{ $s }}<span></span><small>Name / signature / date</small></div>@endforeach</div>
  <div class="ft"><span>{{ $co }} · {{ $title }} {{ $docNo }}</span><span>Printed {{ sys_date(now()) }} {{ now()->format('H:i') }} by {{ Auth::user()->name ?? '' }}</span></div>
</div>
</body>
</html>
