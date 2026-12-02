{{-- Purchase invoice print (modernized 2026-11-14). Needs $purchase (supplier, user, purchasedetail.item, purchasedetail.unitData), $store, $currencyDecimals. --}}
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $f = fn ($v) => number_format((float) $v, $dec);
  $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ','), '0'), '.');
  $sup = collect($purchase->supplier ?? [])->first();
  $user = collect($purchase->user ?? [])->first();
  $lines = $purchase->purchasedetail ?? collect();
  $logoFile = $store->logo ?? null;
  $logoUrl = empty($logoFile) ? null : (file_exists(public_path('uploads/store/' . $logoFile)) ? asset('uploads/store/' . $logoFile)
      : (config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $logoFile : null));
  $confirmed = (string) $purchase->status === '2';
  $net = (float) $purchase->grand_total - (float) $purchase->total_tax - (float) $purchase->round_off;
  // amount in words (UAE dirhams / fils)
  $words = function ($n) {
      $o = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
      $t = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
      $w3 = function ($x) use ($o, $t) { $s = ''; if ($x >= 100) { $s .= $o[intdiv($x, 100)] . ' hundred'; $x %= 100; if ($x) $s .= ' and '; }
          if ($x >= 20) { $s .= $t[intdiv($x, 10)] . ($x % 10 ? '-' . $o[$x % 10] : ''); } elseif ($x) { $s .= $o[$x]; } return $s; };
      $n = round(abs((float) $n), 2); $int = (int) floor($n); $fils = (int) round(($n - $int) * 100);
      if ($int === 0) $s = 'zero';
      else { $s = ''; foreach ([1000000000 => 'billion', 1000000 => 'million', 1000 => 'thousand', 1 => ''] as $v => $name) {
          if ($int >= $v) { $s .= ($s ? ' ' : '') . $w3(intdiv($int, $v)) . ($name ? ' ' . $name : ''); $int %= $v; } } }
      return ucfirst($s) . ' dirhams' . ($fils ? ' and ' . $w3($fils) . ' fils' : '') . ' only';
  };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $purchase->invoice_no }}</title>
<style>
  :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --line2:#d1d5db; --soft:#f8fafc; --brand:#1e3a8a; --brand-soft:#eef2ff; --amber:#92400e; }
  * { margin:0; padding:0; box-sizing:border-box; }
  html, body { background:#e9edf3; }
  body { font-family:"Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size:11px; color:var(--ink); -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  .fab { position:fixed; top:16px; right:20px; z-index:10; display:flex; gap:8px; }
  .fab button { padding:9px 16px; border:0; border-radius:7px; background:var(--brand); color:#fff; font-size:13px; font-weight:600; cursor:pointer; box-shadow:0 4px 14px rgba(30,58,138,.3); }
  .fab .light { background:#fff; color:var(--ink); box-shadow:0 2px 8px rgba(15,23,42,.15); }
  .paper { width:210mm; max-width:calc(100% - 24px); margin:28px auto; padding:13mm 12mm; background:#fff; border-radius:4px; box-shadow:0 4px 24px rgba(15,23,42,.12); }
  .lh { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; padding-bottom:10px; }
  .lh h2 { font-size:17px; color:var(--brand); }
  .lh .meta { font-style:normal; color:var(--muted); font-size:10px; line-height:1.55; margin-top:3px; white-space:pre-line; }
  .lh img { width:4.6cm; height:1.8cm; object-fit:contain; }
  .strip { display:flex; justify-content:space-between; align-items:center; padding:9px 0; border-top:3px solid var(--brand); border-bottom:1px solid var(--line); }
  .strip h1 { font-size:15px; letter-spacing:.6px; text-transform:uppercase; }
  .pill { padding:3px 12px; border-radius:999px; background:var(--brand-soft); color:var(--brand); font-weight:700; font-size:10.5px; }
  .pill.draft { background:#fffbeb; color:var(--amber); }
  .info { display:grid; grid-template-columns:1.7fr 1fr 1fr; margin:12px 0; border:1px solid var(--line); border-radius:8px; overflow:hidden; }
  .info div { padding:7px 11px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
  .info div:nth-child(3n) { border-right:0; }
  .info span { display:block; font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); font-weight:600; }
  .info b { display:block; font-size:11px; margin-top:2px; word-break:break-word; }
  table.ln { width:100%; border-collapse:collapse; font-size:10.5px; }
  table.ln thead { display:table-header-group; }
  table.ln th { text-align:left; font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:var(--muted); padding:7px 6px; border-bottom:1.5px solid var(--line2); background:var(--soft); white-space:nowrap; }
  table.ln td { padding:6px; border-bottom:1px solid var(--line); vertical-align:top; }
  table.ln tr { break-inside:avoid; }
  table.ln .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  table.ln .c { text-align:center; }
  table.ln .desc { color:var(--muted); font-size:9.5px; margin-top:1px; }
  .bottom { display:grid; grid-template-columns:1.3fr 1fr; gap:16px; margin-top:12px; break-inside:avoid; }
  .notes div { margin-bottom:8px; }
  .notes span { display:block; font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); font-weight:600; }
  .notes b { font-weight:600; font-size:10.5px; }
  .tot { border:1px solid var(--line); border-radius:8px; overflow:hidden; }
  .tot div { display:flex; justify-content:space-between; padding:6px 12px; border-bottom:1px solid var(--line); font-variant-numeric:tabular-nums; }
  .tot div:last-child { border-bottom:0; background:var(--brand-soft); color:var(--brand); font-weight:800; font-size:13px; }
  .tot .muted { color:var(--muted); }
  .novat { color:var(--amber); font-size:9.5px; font-weight:600; }
  .sign { display:grid; grid-template-columns:repeat(3, 1fr); gap:30px; margin-top:34px; break-inside:avoid; }
  .sign div { border-top:1px solid var(--line2); padding-top:5px; text-align:center; color:var(--muted); font-size:10px; }
  .sign div b { display:block; color:var(--ink); font-size:10.5px; min-height:13px; margin-bottom:2px; }
  .foot { display:flex; justify-content:space-between; margin-top:12px; color:var(--muted); font-size:9px; }
  @page { size:A4 portrait; margin:10mm 9mm 12mm; }
  @media print { html, body { background:#fff; } .fab { display:none !important; } .paper { width:auto; max-width:none; margin:0; padding:0; box-shadow:none; border-radius:0; } }
</style>
</head>
<body>
<div class="fab">
  <button type="button" onclick="window.print()">Print / PDF</button>
  @if(Request::get('destination'))
    <button type="button" class="light" onclick="window.location='{{ URL::to(Request::get('destination')) }}'">Close</button>
  @else
    <button type="button" class="light" onclick="window.close()">Close</button>
  @endif
</div>
<div class="paper">
  <div class="lh">
    <div><h2>{{ $store->invoice_company_name ?? $store->name ?? '' }}</h2>@if(!empty($store->address))<address class="meta">{{ $store->address }}</address>@endif
      @if(!empty($store->trn ?? $store->vat_no ?? null))<div class="meta">TRN {{ $store->trn ?? $store->vat_no }}</div>@endif</div>
    @if($logoUrl)<img src="{{ $logoUrl }}" alt="" onerror="this.remove()">@endif
  </div>
  <div class="strip"><h1>Purchase invoice</h1><span class="pill {{ $confirmed ? '' : 'draft' }}">{{ $purchase->invoice_no }}{{ $confirmed ? '' : ' · draft' }}</span></div>

  <div class="info">
    <div><span>Supplier</span><b>{{ $sup->name ?? '—' }}</b></div>
    <div><span>Date</span><b>{{ $purchase->in_date ? sys_date($purchase->in_date) : '—' }}</b></div>
    <div><span>Supplier invoice no.</span><b>{{ $purchase->ref_no ?: '—' }}</b></div>
    <div><span>Address</span><b style="font-weight:600">{{ ($sup->address ?? null) ?: '—' }}</b></div>
    <div><span>Supplier TRN</span><b>{{ ($sup->trn ?? null) ?: '—' }}</b></div>
    <div><span>Supplier invoice date</span><b>{{ $purchase->ref_date ? sys_date($purchase->ref_date) : '—' }}</b></div>
  </div>

  <table class="ln">
    <thead><tr><th class="c" style="width:28px">#</th><th>Description</th><th class="c">Unit</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">Amount</th></tr></thead>
    <tbody>
    @forelse($lines as $i => $d)
      @php
        $taxable = (float) $d->amount != 0 && (float) $d->discounted_amount == 0 ? $d->taxable : $d->discounted_taxable;
        $vat = (float) $d->amount != 0 && (float) $d->discounted_amount == 0 ? $d->tax_amt : $d->discounted_tax_amt;
      @endphp
      <tr>
        <td class="c" style="color:var(--muted)">{{ $i + 1 }}</td>
        <td><b style="font-weight:600">{{ $d->item->name ?? '—' }}</b>@if($d->product_description)<div class="desc">{{ $d->product_description }}</div>@endif</td>
        <td class="c">{{ $d->unitData->name ?? '—' }}</td>
        <td class="n">{{ $q($d->quantity) }}</td>
        <td class="n">{{ rtrim(rtrim(number_format((float) $d->rate, 4, '.', ','), '0'), '.') }}</td>
        <td class="n">{{ $f($taxable) }}</td>
        <td class="n">{{ $f($vat) }}</td>
        <td class="n"><b>{{ $f($d->amount) }}</b></td>
      </tr>
    @empty
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:14px">No lines.</td></tr>
    @endforelse
    </tbody>
  </table>

  <div class="bottom">
    <div class="notes">
      <div><span>Amount in words</span><b>{{ $words($purchase->grand_total) }}</b></div>
      @if($purchase->narration)<div><span>Narration</span><b>{{ $purchase->narration }}</b></div>@endif
      @if(!empty($purchase->no_vat))<div class="novat">No VAT on this purchase{{ $purchase->no_vat_reason ? ' — ' . $purchase->no_vat_reason : '' }}</div>@endif
    </div>
    <div class="tot">
      <div><span class="muted">Total before VAT</span><b>{{ $f($net) }}</b></div>
      @if((float) $purchase->discounted_amount != 0)<div><span class="muted">Discount (already deducted)</span><span>{{ $f($purchase->discounted_amount) }}</span></div>@endif
      <div><span class="muted">VAT</span><span>{{ $f($purchase->total_tax) }}</span></div>
      @if((float) $purchase->round_off != 0)<div><span class="muted">Round off</span><span>{{ $f($purchase->round_off) }}</span></div>@endif
      <div><span>Total</span><span>{{ $f($purchase->grand_total) }}</span></div>
    </div>
  </div>

  <div class="sign"><div><b>{{ $user->name ?? '' }}</b>Prepared by</div><div><b>&nbsp;</b>Checked by</div><div><b>&nbsp;</b>Approved by</div></div>
  <div class="foot"><span>Computer-generated document.</span><span>Printed {{ sys_date(now()->toDateString()) }} {{ now()->format('H:i') }} · {{ Auth::user()->name ?? '' }}</span></div>
</div>
</body>
</html>
