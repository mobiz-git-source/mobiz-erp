<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
{{-- (2026-12-05) Proposal PDF (dompdf: tables, no flex/grid). Data: MobizErpController@quotation_proposalData
     ($pLines, $pTot, $pStages, $pCountries, $pCur, $pDec, $pLogo) + the classic proposal's data. --}}
@php
    $m = fn ($v) => number_format((float) $v, $pDec);
    $co = $store->invoice_company_name ?: ($store->name ?? '');
    $fast = ($quotation->fast_track ?? 'No') === 'Yes';
    $valid = $quotation->valid_until ? \Carbon\Carbon::parse($quotation->valid_until)->format('d M Y') : null;
    $marks = collect($pLines)->pluck('mark')->filter()->unique()->values();
    $cust = $quotation->customer;
    // Title Case for names typed in capitals, keeping acronyms (UAE, GCC ...)
    $nice = function ($s) {
        $s = trim((string) $s);
        if ($s === '' || $s !== mb_strtoupper($s)) return $s;
        $keep = ['UAE', 'GCC', 'KSA', 'DET', 'ESMA', 'ECAS', 'TM', 'USA', 'UK', 'EU', 'WIPO', 'SAIP', 'POA', 'LLC', 'FZE', 'FZCO'];
        return preg_replace_callback('/[\p{L}\p{N}]+/u', fn ($w) => in_array($w[0], $keep, true) ? $w[0] : mb_convert_case(mb_strtolower($w[0]), MB_CASE_TITLE), $s);
    };
    $ctryNames = collect($pLines)->pluck('country')->filter()->unique()->values();
@endphp
<style>
  @page { margin: 16mm 0 18mm 0; }
  @page :first { margin-top: 0; }
  body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #1f2937; line-height: 1.45; }
  .pg { padding: 4mm 18mm 0 18mm; }
  .brk { page-break-before: always; }
  .foot { position: fixed; bottom: -14mm; left: 0; right: 0; height: 10mm; padding: 3mm 18mm 0; font-size: 7.5pt; color: #8a93a3; border-top: 1px solid #e8eaf0; }
  .foot td { color: #8a93a3; }
  .foot .pn:after { content: counter(page); }
  .band { position: fixed; top: -16mm; left: 0; right: 0; height: 5mm; background: #4338ca; }
  h1, h2, h3 { margin: 0; color: #111827; }
  h2 { font-size: 15pt; margin-bottom: 3mm; }
  h2 small { display: block; font-size: 8pt; font-weight: normal; color: #6366f1; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 1mm; }
  h3 { font-size: 10.5pt; margin: 5mm 0 2mm; }
  .muted { color: #6b7280; }
  table { border-collapse: collapse; width: 100%; }
  /* cover */
  .cover-top { background: #312e81; color: #fff; padding: 16mm 18mm 12mm; }
  .cover-top td { color: #fff; vertical-align: middle; }
  .logo-box { background: #fff; border-radius: 4mm; padding: 3mm; width: 34mm; height: 22mm; text-align: center; }
  .logo-box img { max-width: 34mm; max-height: 22mm; }
  .co-name { font-size: 12pt; font-weight: bold; }
  .co-sub { font-size: 8pt; color: #c7d2fe; }
  .kicker { font-size: 8pt; letter-spacing: 3px; text-transform: uppercase; color: #a5b4fc; margin-top: 10mm; }
  .ctrys { font-size: 10pt; color: #c7d2fe; margin-top: 2mm; }
  .title { font-size: 26pt; font-weight: bold; line-height: 1.15; margin-top: 2mm; color: #fff; }
  .fast { display: inline-block; margin-top: 4mm; background: #f59e0b; color: #3b2400; font-size: 8pt; font-weight: bold; padding: 1.5mm 4mm; border-radius: 3mm; letter-spacing: 1px; }
  .cover-body { padding: 8mm 18mm 0; }
  .box { border: 1px solid #e5e7f0; border-radius: 3mm; padding: 4mm 5mm; vertical-align: top; }
  .lbl { font-size: 7pt; letter-spacing: 1px; text-transform: uppercase; color: #8a93a3; }
  .val { font-size: 10pt; font-weight: bold; color: #111827; margin-bottom: 2.5mm; }
  .val.n { font-weight: normal; font-size: 9pt; }
  .chips span { display: inline-block; background: #eef0ff; color: #3730a3; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 3mm; border-radius: 2mm; margin: 0 1.5mm 1.5mm 0; }
  .invest { background: #f5f3ff; border-radius: 3mm; padding: 4mm 6mm; margin-top: 5mm; }
  .invest .big { font-size: 20pt; font-weight: bold; color: #312e81; }
  /* tables */
  .t th { background: #f3f4fa; color: #4b5563; font-size: 7pt; letter-spacing: .8px; text-transform: uppercase; text-align: left; padding: 2.2mm 2.5mm; border-bottom: 1px solid #dfe2ec; }
  .t td { padding: 2mm 2.5mm; border-bottom: 1px solid #f0f1f6; vertical-align: top; }
  .t .r { text-align: right; white-space: nowrap; }
  .t .grp td { background: #fafaff; color: #4338ca; font-weight: bold; font-size: 8pt; letter-spacing: .5px; padding-top: 2.5mm; }
  .t .sum td { font-weight: bold; border-top: 1.5px solid #c7cbe0; border-bottom: 0; }
  .line { margin-bottom: 6mm; page-break-inside: avoid; }
  .line-h { background: #312e81; color: #fff; border-radius: 2.5mm 2.5mm 0 0; padding: 3mm 4mm; }
  .line-h td { color: #fff; vertical-align: middle; }
  .line-h .mk { font-size: 11pt; font-weight: bold; }
  .line-h .meta { font-size: 8pt; color: #c7d2fe; }
  .line-h img { max-height: 11mm; max-width: 22mm; background: #fff; border-radius: 1.5mm; padding: 1mm; }
  .cls { font-size: 7.5pt; color: #6b7280; padding: 2mm 4mm; background: #fafbff; border-left: 1px solid #e5e7f0; border-right: 1px solid #e5e7f0; }
  .tot { width: 92mm; margin-left: auto; margin-top: 2mm; }
  .tot td { padding: 2mm 3mm; border-bottom: 1px solid #eef0f6; }
  .tot .gt td { background: #4338ca; color: #fff; font-weight: bold; font-size: 11pt; border: 0; }
  /* process */
  .step { margin-bottom: 4mm; page-break-inside: avoid; }
  .step .no { width: 9mm; height: 9mm; border-radius: 4.5mm; background: #4338ca; color: #fff; font-weight: bold; text-align: center; vertical-align: middle; font-size: 10pt; padding: 0; }
  .step td { vertical-align: top; }
  .step .nm { font-weight: bold; font-size: 10pt; color: #111827; }
  ul.dots { margin: 1mm 0 0; padding-left: 5mm; }
  ul.dots li { margin-bottom: 1mm; }
  .ctry { border: 1px solid #e5e7f0; border-radius: 3mm; padding: 3.5mm 4.5mm; margin-bottom: 4mm; page-break-inside: avoid; }
  .ctry .nm { font-weight: bold; font-size: 10.5pt; }
  .ctry .tf { float: right; font-size: 8pt; color: #4338ca; font-weight: bold; }
  .sign td { height: 16mm; border-bottom: 1px solid #9ca3af; vertical-align: bottom; }
  .sign .l { height: auto; border: 0; font-size: 7.5pt; color: #8a93a3; padding-top: 1.5mm; }
  .contact { background: #f5f3ff; border-radius: 3mm; padding: 5mm 6mm; }
</style>
</head>
<body>
<div class="band"></div>
<div class="foot">
  <table><tr>
    <td>{{ $co }}@if($store->contact_number) · {{ $store->contact_number }}@endif @if($store->email) · {{ $store->email }}@endif</td>
    <td style="text-align:right">{{ $quotation->quotation_no }} · page <span class="pn"></span></td>
  </tr></table>
</div>

{{-- 1. cover --}}
<div class="cover-top">
  <table><tr>
    <td style="width:40mm">@if($pLogo)<div class="logo-box"><img src="{{ $pLogo }}"></div>@endif</td>
    <td style="padding-left:4mm"><div class="co-name">{{ $co }}</div><div class="co-sub">{{ trim(preg_replace('/\s+/', ' ', (string) $store->address)) }}</div></td>
  </tr></table>
  <div class="kicker">Proposal {{ $quotation->quotation_no }}</div>
  <div class="title">Trademark registration proposal</div>
  @if($ctryNames->count())<div class="ctrys">{{ $ctryNames->implode('  ·  ') }}</div>@endif
  @if($fast)<div class="fast">FAST TRACK</div>@endif
</div>
<div class="cover-body">
  <table><tr>
    <td class="box" style="width:55%">
      <div class="lbl">Prepared for</div>
      <div class="val">{{ $cust->name ?? '' }}</div>
      @if($quotation->contactPerson)<div class="lbl">Attention</div><div class="val n">{{ $quotation->contactPerson->name }}</div>@endif
      @if(!empty($cust->address))<div class="lbl">Address</div><div class="val n">{!! nl2br(e($cust->address)) !!}</div>@endif
      @if(!empty($cust->email) || !empty($cust->contact_number))<div class="lbl">Contact</div><div class="val n">{{ collect([$cust->email ?? null, $cust->contact_number ?? null])->filter()->implode(' · ') }}</div>@endif
    </td>
    <td style="width:4mm"></td>
    <td class="box">
      <div class="lbl">Reference</div><div class="val">{{ $quotation->quotation_no }}</div>
      <div class="lbl">Date</div><div class="val n">{{ $quotation->created_at->format('d M Y') }}</div>
      @if($valid)<div class="lbl">Valid until</div><div class="val n">{{ $valid }}</div>@endif
      <div class="lbl">Prepared by</div><div class="val n">{{ $userName }}{{ $userDesignation ? ', ' . $userDesignation : '' }}</div>
    </td>
  </tr></table>

  @if($marks->count())
    <h3>Marks in this proposal</h3>
    <div class="chips">@foreach($marks as $mk)<span>{{ $mk }}</span>@endforeach</div>
  @endif

  <table class="t" style="margin-top:3mm">
    <tr><th>Mark</th><th>Class</th><th>Country</th><th>Service</th><th class="r">Amount</th></tr>
    @foreach($pLines as $l)
      <tr><td><b>{{ $l['mark'] ?: '–' }}</b></td><td>{{ $l['class'] ? 'Class ' . $l['class'] : '–' }}</td><td>{{ $l['country'] ?: '–' }}</td><td>{{ $l['service'] ? $nice($l['service']) : '–' }}</td><td class="r">{{ $pCur }} {{ $m($l['tot']['total']) }}</td></tr>
    @endforeach
  </table>

  <div class="invest">
    <table><tr>
      <td><div class="lbl">Total investment</div><div class="big">{{ $pCur }} {{ $m($pTot['total']) }}</div><div class="muted" style="font-size:8pt">including VAT of {{ $pCur }} {{ $m($pTot['vat']) }} on professional fees</div></td>
      <td style="text-align:right;vertical-align:bottom" class="muted"><div style="font-size:8pt">Government fees {{ $pCur }} {{ $m($pTot['gov']) }}</div><div style="font-size:8pt">Professional fees {{ $pCur }} {{ $m($pTot['pro']) }}</div></td>
    </tr></table>
  </div>
</div>

{{-- 2. fees --}}
<div class="pg brk">
  <h2><small>Fees</small>Fees by mark, class and country</h2>
  <p class="muted" style="margin:0 0 5mm">Each mark is filed separately for each class and each country. Government fees are paid to the authority at cost; VAT applies to our professional fees only.</p>
  @foreach($pLines as $l)
    <div class="line">
      <div class="line-h"><table><tr>
        <td>@if($l['logo'])<img src="{{ $l['logo'] }}">@endif</td>
        <td style="{{ $l['logo'] ? 'padding-left:3mm' : '' }}"><div class="mk">{{ $l['mark'] ?: 'Trademark' }}</div><div class="meta">{{ collect([$l['class'] ? 'Class ' . $l['class'] : null, $l['country'], $l['service'] ? $nice($l['service']) : null])->filter()->implode('  ·  ') }}</div></td>
        <td style="text-align:right;font-weight:bold;font-size:11pt">{{ $pCur }} {{ $m($l['tot']['total']) }}</td>
      </tr></table></div>
      @if($l['class_desc'])<div class="cls">{{ \Illuminate\Support\Str::limit(trim((string) $l['class_desc']), 420) }}</div>@endif
      <table class="t">
        <tr><th>Service</th><th class="r">Government</th><th class="r">Professional</th><th class="r">VAT</th><th class="r">Total</th></tr>
        @foreach($l['groups'] as $g => $items)
          <tr class="grp"><td colspan="5">{{ mb_strtoupper($g) }}</td></tr>
          @foreach($items as $it)
            <tr><td>{{ $it['name'] }}</td><td class="r">{{ $it['gov'] ? $m($it['amount']) : '–' }}</td><td class="r">{{ $it['gov'] ? '–' : $m($it['amount']) }}</td><td class="r">{{ $it['vat'] ? $m($it['vat']) : '–' }}</td><td class="r">{{ $m($it['total']) }}</td></tr>
          @endforeach
        @endforeach
        <tr class="sum"><td>Total for this mark</td><td class="r">{{ $m($l['tot']['gov']) }}</td><td class="r">{{ $m($l['tot']['pro']) }}</td><td class="r">{{ $m($l['tot']['vat']) }}</td><td class="r">{{ $m($l['tot']['total']) }}</td></tr>
      </table>
    </div>
  @endforeach

  <table class="tot">
    <tr><td>Government fees</td><td class="r" style="text-align:right">{{ $pCur }} {{ $m($pTot['gov']) }}</td></tr>
    <tr><td>Professional fees</td><td style="text-align:right">{{ $pCur }} {{ $m($pTot['pro']) }}</td></tr>
    <tr><td>VAT</td><td style="text-align:right">{{ $pCur }} {{ $m($pTot['vat']) }}</td></tr>
    <tr class="gt"><td>Total</td><td style="text-align:right">{{ $pCur }} {{ $m($pTot['total']) }}</td></tr>
  </table>
</div>

{{-- 3. process, countries, documents --}}
<div class="pg brk">
  <h2><small>How it works</small>The registration process</h2>
  @foreach($pStages as $i => $stg)
    <table class="step"><tr>
      <td style="width:14mm"><table style="width:9mm"><tr><td class="no">{{ $i + 1 }}</td></tr></table></td>
      <td><div class="nm">{{ $nice($stg['name']) }}</div>
        <div class="muted">{{ implode(' · ', array_keys($stg['items'])) }}</div></td>
    </tr></table>
  @endforeach

  @if(count($pCountries))
    <h3>Countries</h3>
    @foreach($pCountries as $c)
      <div class="ctry">
        @if($c['timeframe'])<span class="tf">Time frame: {{ $c['timeframe'] }}</span>@endif
        <div class="nm">{{ $c['name'] }}</div>
        @if($c['description'])<div class="muted" style="margin-top:1.5mm">{{ $c['description'] }}</div>@endif
        @if(count($c['terms']))<div class="lbl" style="margin-top:3mm">Payment terms</div><ul class="dots">@foreach($c['terms'] as $t)<li>{{ $t }}</li>@endforeach</ul>@endif
      </div>
    @endforeach
  @endif

  @if(count($requiredDocuments))
    <h3>Documents we need from you</h3>
    <ul class="dots">@foreach($requiredDocuments as $doc)<li>{{ $doc }}</li>@endforeach</ul>
  @endif
</div>

{{-- 4. terms and acceptance --}}
<div class="pg brk">
  <h2><small>Terms</small>Terms and acceptance</h2>
  <ul class="dots">
    <li>Fees are payable in advance at each stage. Government fees are paid to the authority on your behalf and are not refundable once filed.</li>
    <li>VAT is charged on professional fees as applicable. Courier, notarisation, legalisation, translation and bank charges are billed at actual cost.</li>
    <li>A separate application is filed for each mark, each class and each country. Time frames are estimates and depend on the authority.</li>
    <li>Objections, oppositions, office actions or amendments requested by the authority are quoted separately before any work is done.</li>
    <li>The registration decision rests with the trademark office; we keep you informed at every stage.</li>
    @if($valid)<li>This proposal is valid until <b>{{ $valid }}</b>.</li>@endif
  </ul>

  <h3 style="margin-top:8mm">Acceptance</h3>
  <p class="muted" style="margin:0 0 4mm">To go ahead, sign below and return this page with the documents listed, or simply reply to confirm.</p>
  <table class="sign">
    <tr><td style="width:47%"></td><td style="width:6%;border:0"></td><td></td></tr>
    <tr><td class="l">Name and designation</td><td class="l"></td><td class="l">Signature and company stamp</td></tr>
    <tr><td></td><td style="border:0"></td><td></td></tr>
    <tr><td class="l">Company</td><td class="l"></td><td class="l">Date</td></tr>
  </table>

  <div class="contact" style="margin-top:12mm">
    <table><tr>
      <td><div class="lbl">Your contact</div><div class="val" style="margin-bottom:1mm">{{ $userName }}</div><div class="muted">{{ $userDesignation }}</div></td>
      <td style="text-align:right;vertical-align:bottom">@if($userEmail)<div>{{ $userEmail }}</div>@endif @if($userMobile)<div>{{ $userMobile }}</div>@endif<div class="muted">{{ $co }}</div></td>
    </tr></table>
  </div>
</div>
</body>
</html>
