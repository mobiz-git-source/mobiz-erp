<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
{{-- (2026-12-05) Proforma invoice of a quotation, redesigned (quotation_print_quotation): company header, client, each
     line with its stages, VAT, totals with the amount in words, bank details, payment terms, QR. ?groups= keeps only
     the chosen groups (as before). --}}
@php
    $q = $results; $dec = (int) ($currencyDecimals ?? 2); $f = fn ($v) => number_format((float) $v, $dec);
    $img = function ($file) { if (!$file || !is_string($file) || preg_match('/tmp|xampp|\\\\|:/', $file)) return null;
        return file_exists(public_path('uploads/store/' . $file)) ? asset('uploads/store/' . $file) : (config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $file : null); };
    $logoUrl = $logo == 1 ? $img($store->logo ?? null) : null; $qrUrl = $img($store->qr ?? null);
    $bank = $goodsOutBank ?: $defaultBank;
    $co = $store->invoice_company_name ?? $store->name ?? '';
    $cid = optional($q->quotationDetails->first())->currency_id; $cur = ($cid ? optional(\App\Models\Currancy::find($cid))->code : null) ?: 'AED';
    $rows = []; $tAmt = 0; $tVat = 0;
    foreach ($q->quotationDetails as $d) {
        foreach ($d->quotationActivities as $a) {
            $amt = (float) $a->amount; if ($amt <= 0 && (float) $a->total_amount <= 0) continue;
            $vat = (float) $a->tax; $tAmt += $amt; $tVat += $vat;
            $rows[] = ['name' => $a->activity->product->name ?? ($a->activity->name ?? 'Service'), 'group' => $a->activity->group->name ?? null,
                'ctx' => collect([$d->trademark->trademark ?? null, $d->class ? 'Class ' . $d->class->name : null, $d->country->name ?? null])->filter()->implode(' · '),
                'job' => $d->job->name ?? null, 'amt' => $amt, 'rate' => $amt > 0 && $vat > 0 ? round($vat / $amt * 100, 2) : 0, 'vat' => $vat, 'tot' => $amt + $vat];
        }
    }
    $grand = $tAmt + $tVat;
    $terms = $store->invoice_footer ?? '';
    $terms = $terms !== '' ? preg_replace('/\*(.*?)\*/', '<b>$1</b>', e($terms)) : 'Payment is due within 14 days of the date of this invoice.';
    $nice = fn ($s) => ($s && $s === mb_strtoupper($s)) ? preg_replace_callback('/[\p{L}]+/u', fn ($w) => in_array($w[0], ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'POA', 'MOE'], true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s) : $s;
@endphp
<title>Proforma {{ $q->quotation_no }}</title>
<style>
  @page { size:A4; margin:12mm; }
  * { box-sizing:border-box; }
  body { margin:0; background:#eef0f5; font-family:-apple-system, "Segoe UI", Roboto, Arial, sans-serif; color:#1f2937; font-size:12.5px; }
  .bar { position:sticky; top:0; display:flex; justify-content:flex-end; gap:8px; padding:10px 16px; background:#fff; border-bottom:1px solid #e5e7f0; }
  .bar button { height:34px; padding:0 14px; border-radius:9px; border:1px solid #4f46e5; background:#4f46e5; color:#fff; font:inherit; font-weight:600; cursor:pointer; }
  .page { width:210mm; min-height:297mm; margin:18px auto; background:#fff; padding:16mm 15mm; box-shadow:0 10px 30px -20px rgba(30,27,58,.45); position:relative; }
  .hd { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; }
  .hd img { max-height:20mm; max-width:60mm; object-fit:contain; }
  .co { text-align:right; } .co b { font-size:15px; color:#312e81; display:block; } .co span { display:block; color:#64748b; font-size:11px; }
  .title { display:flex; justify-content:space-between; align-items:flex-end; margin:16px 0 12px; padding-bottom:8px; border-bottom:3px solid #312e81; }
  .title h1 { margin:0; font-size:22px; letter-spacing:.06em; color:#312e81; } .title div { text-align:right; font-size:11.5px; color:#475569; } .title b { color:#1f2937; }
  .who { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px; }
  .box { border:1px solid #e5e7f0; border-radius:8px; padding:9px 12px; } .box span { display:block; font-size:9.5px; font-weight:700; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; margin-bottom:3px; }
  table.l { width:100%; border-collapse:collapse; }
  table.l th { background:#312e81; color:#fff; font-size:10px; letter-spacing:.04em; text-transform:uppercase; padding:7px 8px; text-align:left; }
  table.l td { padding:7px 8px; border-bottom:1px solid #eceef4; vertical-align:top; } table.l .r { text-align:right; white-space:nowrap; }
  table.l tr:nth-child(even) td { background:#fafbff; } table.l small { display:block; color:#64748b; font-size:10.5px; }
  .grp { font-size:9px; font-weight:700; color:#4338ca; background:#eef0ff; border-radius:4px; padding:1px 5px; margin-left:4px; }
  .tot { display:flex; justify-content:space-between; gap:20px; margin-top:12px; align-items:flex-start; }
  .words { flex:1; font-size:11.5px; color:#475569; } .words b { color:#1f2937; }
  .sum { width:72mm; } .sum div { display:flex; justify-content:space-between; padding:4px 0; } .sum .g { border-top:2px solid #312e81; margin-top:4px; padding-top:7px; font-size:15px; font-weight:800; color:#312e81; }
  .foot { display:grid; grid-template-columns:1fr auto; gap:16px; margin-top:18px; align-items:end; }
  .terms { font-size:11px; color:#475569; line-height:1.5; margin-top:12px; }
  .sign { text-align:right; font-size:11px; } .sign b { display:block; margin-top:28px; }
  .note { margin-top:16px; text-align:center; font-size:10px; color:#94a3b8; }
  @media print { body { background:#fff; } .bar { display:none; } .page { margin:0; box-shadow:none; width:auto; min-height:0; padding:0; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Print / PDF</button></div>
<div class="page">
  <div class="hd">
    <div>@if($logoUrl)<img src="{{ $logoUrl }}" alt="">@endif</div>
    <div class="co"><b>{{ $co }}</b>@if($store->name_ar ?? null)<span style="font-size:13px;color:#312e81">{{ $store->name_ar }}</span>@endif
      @if($store->address ?? null)<span>{{ $store->address }}</span>@endif
      <span>{{ collect([$store->contact_number ?? null, $store->email ?? null])->filter()->implode(' · ') }}</span>
      @if($store->trn ?? null)<span>TRN {{ $store->trn }}</span>@endif</div>
  </div>
  <div class="title"><h1>PROFORMA INVOICE</h1><div>No <b>{{ $q->quotation_no }}</b><br>Date <b>{{ now()->format('d M Y') }}</b>@if($q->valid_until)<br>Valid until <b>{{ \Carbon\Carbon::parse($q->valid_until)->format('d M Y') }}</b>@endif</div></div>
  <div class="who">
    <div class="box"><span>Bill to</span><b>{{ $q->customer->name ?? '–' }}</b>@if($q->customer->address ?? null)<br>{{ $q->customer->address }}@endif @if($q->customer->trn ?? null)<br>TRN {{ $q->customer->trn }}@endif</div>
    <div class="box"><span>Attention</span>{{ $q->contactPerson->name ?? '–' }}@if($q->remarks)<br><small style="color:#64748b">{{ $q->remarks }}</small>@endif</div>
  </div>
  <table class="l"><thead><tr><th style="width:5%">#</th><th>Description</th><th class="r" style="width:13%">Amount</th><th class="r" style="width:8%">VAT %</th><th class="r" style="width:12%">VAT</th><th class="r" style="width:14%">Total</th></tr></thead><tbody>
    @forelse($rows as $i => $r)
      <tr><td>{{ $i + 1 }}</td><td><b>{{ $nice($r['name']) }}</b>@if($r['group'])<span class="grp">{{ $r['group'] }}</span>@endif<small>{{ collect([$nice($r['job']), $r['ctx']])->filter()->implode(' · ') }}</small></td>
        <td class="r">{{ $f($r['amt']) }}</td><td class="r">{{ $r['rate'] ? rtrim(rtrim(number_format($r['rate'], 2), '0'), '.') . '%' : '–' }}</td><td class="r">{{ $f($r['vat']) }}</td><td class="r"><b>{{ $f($r['tot']) }}</b></td></tr>
    @empty
      <tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:18px">No lines</td></tr>
    @endforelse
  </tbody></table>
  <div class="tot">
    <div class="words">Amount in words<br><b>{{ $cur }} {{ amount_in_words($grand, $dec) }} only</b></div>
    <div class="sum"><div><span>Taxable amount</span><span>{{ $f($tAmt) }}</span></div><div><span>VAT</span><span>{{ $f($tVat) }}</span></div><div class="g"><span>Total {{ $cur }}</span><span>{{ $f($grand) }}</span></div></div>
  </div>
  <div class="foot">
    <div>
      @if($bank)<div class="box" style="max-width:110mm"><span>Pay to</span><b>{{ $bank->bank_name }}</b>@if($bank->branch) · {{ $bank->branch }}@endif<br>Account {{ $bank->account_no }}@if($bank->account_name)<br>IBAN {{ $bank->account_name }}@endif @if($bank->swift_code)<br>SWIFT {{ $bank->swift_code }}@endif</div>@endif
      <div class="terms">{!! nl2br($terms) !!}</div>
    </div>
    <div class="sign">@if($qrUrl)<img src="{{ $qrUrl }}" alt="" style="width:26mm;height:auto"><br>@endif<b>For {{ $co }}</b></div>
  </div>
  <div class="note">This is a computer-generated document and does not need a signature.</div>
</div>
</body>
</html>
