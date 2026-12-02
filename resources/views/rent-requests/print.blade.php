{{-- (2026-11-24) Cheques / Cash Request for the landlord: A4 landscape. RentRequestController@printRequest --}}
@php $fmt = fn ($v) => number_format((float) $v, 2); $isCash = $req->req_type === 'Cash';
  $sd = fn ($v) => $v ? (function_exists('sys_date') ? sys_date($v) : \Carbon\Carbon::parse($v)->format('d-M-Y')) : ''; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $req->request_no }} · {{ $isCash ? 'Cash Request' : 'Cheques Request' }} {{ $req->period->format('F Y') }}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#1d2433; --muted:#6b7385; --line:#dfe3ea; --navy:#222c3d; --soft:#f5f7fa; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter', Arial, sans-serif; font-size:11px; color:var(--ink); -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  @page { size:A4 landscape; margin:10mm 10mm 12mm; }
  @media screen { body { background:#e9ecf1; padding:20px 10px; } .sheet { width:297mm; min-height:200mm; margin:0 auto; background:#fff; padding:10mm; box-shadow:0 2px 18px rgba(20,30,50,.18); } }
  @media print { .no-print { display:none !important; } thead { display:table-header-group; } tr { break-inside:avoid; } }
  .top { display:flex; justify-content:space-between; align-items:center; gap:20px; padding-bottom:10px; border-bottom:3px solid var(--navy); }
  .top .co h1 { margin:0; font-size:16px; font-weight:800; color:var(--navy); }
  .top .co div { color:var(--muted); font-size:10px; white-space:pre-line; }
  .top img { max-height:16mm; max-width:55mm; object-fit:contain; }
  .title { display:flex; justify-content:space-between; align-items:flex-end; margin:12px 0 8px; }
  .title h2 { margin:0; font-size:20px; font-weight:800; letter-spacing:.01em; }
  .title h2 span { color:var(--muted); font-weight:600; font-size:15px; }
  .meta { text-align:right; font-size:10.5px; color:var(--muted); line-height:1.5; }
  .meta b { color:var(--ink); }
  .to { margin:0 0 10px; font-size:11.5px; }
  table { width:100%; border-collapse:collapse; }
  th { background:var(--navy); color:#fff; font-size:9.5px; text-transform:uppercase; letter-spacing:.04em; padding:6px 6px; text-align:left; }
  th.n, td.n { text-align:right; } th.c, td.c { text-align:center; }
  td { padding:5px 6px; border-bottom:1px solid var(--line); vertical-align:top; }
  tbody tr:nth-child(even) td { background:#fafbfc; }
  tfoot td { font-weight:800; font-size:12px; background:#e8ecf2; border-bottom:0; padding:7px 6px; }
  .sign { display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:34px; }
  .sign div { border-top:1px solid var(--ink); padding-top:5px; font-size:10.5px; }
  .sign small { display:block; color:var(--muted); }
  .foot { margin-top:14px; font-size:9px; color:var(--muted); display:flex; justify-content:space-between; }
  .actions { text-align:center; margin:16px 0 4px; }
  .actions button, .actions a { display:inline-block; padding:9px 22px; margin:0 5px; border-radius:6px; font:600 13px Inter, Arial; border:1px solid #cbd3da; background:#fff; color:var(--navy); text-decoration:none; cursor:pointer; }
  .actions .pri { background:var(--navy); color:#fff; border-color:var(--navy); }
</style>
</head>
<body>
<div class="sheet">
  <div class="top">
    <div class="co">
      <h1>{{ $store->name ?? '' }}</h1>
      @if(!empty($store->address))<div>{{ trim($store->address) }}</div>@endif
    </div>
    @if($logo)<img src="{{ $logo }}" alt="" onerror="this.style.display='none'">@endif
  </div>

  <div class="title">
    <h2>{{ $isCash ? 'Cash Request' : 'Cheques Request' }} <span>· {{ $req->period->format('F Y') }} · Batch {{ $req->batch_no }}</span></h2>
    <div class="meta">
      Request <b>{{ $req->request_no }}</b><br>
      Sl.No <b>{{ $req->serial_from }} – {{ $req->serial_to }}</b> · {{ $req->line_count }} lines<br>
      Date <b>{{ $sd($req->created_at) }}</b>
    </div>
  </div>
  @if($settings->landlord_name)
    <p class="to">To: <b>{{ $settings->landlord_name }}</b>@if($settings->landlord_address), {{ $settings->landlord_address }}@endif</p>
  @endif

  <table>
    <thead>
      <tr>
        <th class="c" style="width:44px">Sl.No</th>
        <th style="width:80px">Maturity Date</th>
        <th class="n" style="width:90px">Amount</th>
        <th style="width:92px">{{ $isCash ? 'Cash / Transfer' : 'Cheq No' }}</th>
        <th style="width:140px">Tower</th>
        <th style="width:120px">Unit</th>
        <th style="width:64px">Issuer Bank</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @foreach($req->entries as $e)
        <tr>
          <td class="c">{{ $e->serial_no }}</td>
          <td style="white-space:nowrap">{{ $sd($e->cheque_date) }}</td>
          <td class="n"><b>{{ $fmt($e->amount) }}</b></td>
          <td>{{ $e->cheque_no }}</td>
          <td>{{ $e->building }}</td>
          <td>{{ $e->unit_no }}</td>
          <td>{{ $e->bank }}</td>
          <td>{{ $e->details }}</td>
        </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr><td colspan="2">REPORT TOTAL</td><td class="n">{{ $fmt($req->entries->sum('amount')) }}</td><td colspan="5">AED · {{ $req->entries->count() }} {{ $isCash ? 'payments' : 'cheques' }}</td></tr>
    </tfoot>
  </table>

  <div class="sign">
    <div>Prepared by<small>{{ $store->name ?? '' }}</small></div>
    <div>Received by (Landlord)<small>Name, signature &amp; date</small></div>
  </div>
  <div class="foot"><span>{{ $req->request_no }}</span><span>Printed {{ $sd(now()) }} {{ now()->format('H:i') }}</span></div>

  <div class="actions no-print">
    <button class="pri" onclick="window.print()">Print</button>
    <a href="{{ route('rent-requests.excel', $req->id) }}">Excel</a>
    <button onclick="window.close()">Close</button>
  </div>
</div>
</body>
</html>
