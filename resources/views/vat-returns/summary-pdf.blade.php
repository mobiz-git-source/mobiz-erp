{{-- (2026-11-25) VAT return summary PDF for the admin before filing (vat-returns/{id}/summary?format=pdf,
     also vat/summary/export?format=pdf for a plain period). Return lines first, then every document behind each line. --}}
@php
    $m = fn ($v) => $v === null ? '–' : number_format((float) $v, $dec);
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
@page { margin: 12mm 10mm 14mm; }
body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1f2033; }
.head { width: 100%; border-bottom: 2px solid #3f3a82; padding-bottom: 6px; margin-bottom: 8px; }
.head td { vertical-align: top; border: 0; padding: 0; }
.co { font-size: 14px; font-weight: bold; }
.muted { color: #6b6c80; }
.logo { max-height: 48px; max-width: 170px; }
h1 { font-size: 15px; margin: 0 0 2px; color: #3f3a82; }
h2 { font-size: 11px; margin: 14px 0 4px; color: #3f3a82; }
table.t { width: 100%; border-collapse: collapse; }
table.t th { background: #3f3a82; color: #fff; font-weight: bold; text-align: left; padding: 4px 5px; }
table.t td { border-bottom: 1px solid #e2e2ec; padding: 3px 5px; vertical-align: top; }
table.t .n { text-align: right; white-space: nowrap; }
tr.sub td { background: #f3f2fc; font-weight: bold; }
tr.total td { background: #dcdaf3; font-weight: bold; font-size: 10px; }
.warn { border: 1px solid #f0c27b; background: #fff7e8; color: #8a4b08; padding: 5px 7px; margin: 6px 0; }
table.t.sum { width: 62%; }
table.t.cnt { width: 62%; margin-top: 8px; }
.sign { width: 100%; margin-top: 26px; }
.sign td { border: 0; width: 50%; padding: 0 10px 0 0; }
.line { border-top: 1px solid #555; margin-top: 30px; padding-top: 3px; width: 80%; }
.narr { color: #4a4b60; }
.empty { color: #6b6c80; font-style: italic; }
thead { display: table-header-group; }
tr { page-break-inside: avoid; }
.footer { position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 7.5px; color: #8a8ba0; }
</style>
</head>
<body>
<div class="footer">{{ $store->name ?? '' }} · {{ $title }} · {{ $periodText }} · printed {{ $fmt(date('Y-m-d')) }} {{ date('H:i') }}</div>

<table class="head">
  <tr>
    <td>
      <div class="co">{{ $store->name ?? '' }}</div>
      @if(!empty($store->address))<div class="muted">{{ trim((string) $store->address) }}</div>@endif
      @if(!empty($store->trn))<div><b>TRN:</b> {{ $store->trn }}</div>@endif
    </td>
    <td style="text-align:right">@if($logo)<img class="logo" src="{{ $logo }}">@endif</td>
  </tr>
</table>

<h1>{{ $title }}@if($r) <span class="muted" style="font-size:10px;font-weight:normal">· {{ $r->status }}</span>@endif</h1>
<div>Period <b>{{ $periodText }}</b>@if($r && $r->due_date) · due {{ $fmt($r->due_date) }}@endif · prepared by {{ $preparedBy }}</div>
@if($drift)
  <div class="warn"><b>Documents of this period changed after the return figures were saved.</b> Recalculate the return before filing. The document lists below show the documents as they are now.</div>
@endif

<h2>Return figures</h2>
<table class="t sum">
  <thead><tr><th></th><th class="n">Amount</th><th class="n">VAT</th></tr></thead>
  <tbody>
  @foreach($rows as $sr)
    <tr class="{{ $sr[3] }}"><td>{{ $sr[0] }}</td><td class="n">{{ $sr[1] === null ? '' : $m($sr[1]) }}</td><td class="n">{{ $m($sr[2]) }}</td></tr>
  @endforeach
  </tbody>
</table>

<table class="t cnt">
  <thead><tr><th>Documents</th><th class="n">Count</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Total</th></tr></thead>
  <tbody>
  @foreach($sections as $sec)
    <tr><td>{{ $sec['title'] }}</td><td class="n">{{ $sec['rows']->count() }}</td><td class="n">{{ $m($sec['taxable']) }}</td><td class="n">{{ $m($sec['vat']) }}</td><td class="n">{{ $m($sec['total']) }}</td></tr>
  @endforeach
  </tbody>
</table>

<table class="sign">
  <tr>
    <td><div class="line">Prepared by: {{ $preparedBy }}</div><div class="muted">Date:</div></td>
    <td><div class="line">Approved by:</div><div class="muted">Date:</div></td>
  </tr>
</table>

@foreach($sections as $sec)
  <h2 style="{{ $loop->first ? 'page-break-before:always' : '' }}">{{ $sec['title'] }} <span class="muted" style="font-weight:normal;font-size:9px">· {{ $sec['rows']->count() }} document(s)</span></h2>
  <table class="t">
    <thead><tr>
      <th style="width:9%">Date</th><th style="width:11%">Document</th><th style="width:10%">Reference</th><th style="width:20%">{{ $sec['party'] }}</th>
      <th style="width:11%">TRN</th><th>Narration</th><th class="n" style="width:9%">Taxable</th><th class="n" style="width:8%">VAT</th><th class="n" style="width:9%">Total</th>
    </tr></thead>
    <tbody>
    @forelse($sec['rows'] as $l)
      <tr><td>{{ $l['date'] }}</td><td>{{ $l['no'] }}</td><td>{{ $l['ref'] }}</td><td>{{ $l['party'] }}</td><td>{{ $l['trn'] }}</td>
        <td class="narr">{{ \Illuminate\Support\Str::limit($l['narration'], 140) }}</td><td class="n">{{ $m($l['taxable']) }}</td><td class="n">{{ $m($l['vat']) }}</td><td class="n">{{ $m($l['total']) }}</td></tr>
    @empty
      <tr><td colspan="9" class="empty">No documents in this period.</td></tr>
    @endforelse
      <tr class="total"><td colspan="6">Total</td><td class="n">{{ $m($sec['taxable']) }}</td><td class="n">{{ $m($sec['vat']) }}</td><td class="n">{{ $m($sec['total']) }}</td></tr>
    </tbody>
  </table>
@endforeach
</body>
</html>
