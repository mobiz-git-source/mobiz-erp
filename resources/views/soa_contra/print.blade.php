{{-- (2026-12-09) Supplier / customer contra statement (A4, statement shell: Print / PDF / Excel). Needs $store, $supplier,
     $customer, $opening / $closing (['C' => customer, 'S' => supplier]), $rows, $contra, $from, $to, $type, $currencyDecimals.
     Balance: positive = the party owes us, negative = we owe them. --}}
@extends('soa_report.partials.doc')
@section('title', 'Contra statement - ' . $customer->name)
@section('excel')
  <a class="light" href="{{ route('soa-contra.excel', request()->only(['link_id', 'from_date', 'to_date', 'report_type'])) }}">Excel</a>
@endsection
@section('body')
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $f = fn ($v) => number_format((float) $v, $dec);
  $out = $type === 'outstanding';
  $ob = $opening['C'] + $opening['S'];
  $cb = $closing['C'] + $closing['S'];
  $run = $ob; $dr = 0; $cr = 0;
  foreach ($rows as $r) { $dr += $r['dr']; $cr += abs($r['cr']); }
  $net = fn ($v) => abs($v) < 0.0000001 ? 'settled' : ($v > 0 ? 'due to us' : 'we owe');
  $side = ['C' => ['Customer', '#1e3a8a', '#eef2ff'], 'S' => ['Supplier', '#9a3412', '#fff7ed'], 'X' => ['Contra', '#047857', '#ecfdf5']];
  $logoFile = $store->logo ?? null;
  $logoUrl = empty($logoFile) ? null : (file_exists(public_path('uploads/store/' . $logoFile)) ? asset('uploads/store/' . $logoFile)
      : (config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $logoFile : null));
  $cols = $out ? 8 : 7;
@endphp
<style>
  .tiles.c5 { grid-template-columns:repeat(5, 1fr); }
  .tile small { display:block; color:var(--muted); font-size:8.5px; margin-top:1px; }
  .sd { display:inline-block; padding:1px 7px; border-radius:999px; font-size:8.5px; font-weight:700; white-space:nowrap; }
  table.st tr.cx td { background:#f6fdf9; }
  .note { margin-top:10px; font-size:9px; color:var(--muted); line-height:1.5; }
</style>
<div class="paper">
  <div class="lh">
    <div><h2>{{ $store->invoice_company_name ?? $store->name ?? '' }}</h2>@if(!empty($store->address))<address class="meta">{{ $store->address }}</address>@endif</div>
    @if($logoUrl)<img src="{{ $logoUrl }}" alt="" onerror="this.remove()">@endif
  </div>
  <div class="strip"><h1>Contra statement</h1><span class="pill">{{ $out ? 'Outstanding items' : 'All transactions' }} · {{ sys_date($from) }} – {{ sys_date($to) }}</span></div>

  <div class="info">
    <div><span>Customer</span><b>{{ $customer->name }}</b></div>
    <div><span>Supplier</span><b>{{ $supplier->name }}</b></div>
    <div><span>Statement date</span><b>{{ sys_date(now()->toDateString()) }}</b></div>
    <div><span>Address</span><b style="font-weight:600">{{ ($customer->address ?? '') ?: (($supplier->address ?? '') ?: '—') }}</b></div>
    <div><span>TRN</span><b>{{ ($customer->trn ?? $customer->trn_no ?? $supplier->trn ?? $supplier->trn_no ?? null) ?: '—' }}</b></div>
    <div><span>Period</span><b>{{ sys_date($from) }} – {{ sys_date($to) }}</b></div>
  </div>

  <div class="tiles c5">
    <div class="tile"><span>Opening (net)</span><b>{{ $f($ob) }}</b><small>{{ $net($ob) }}</small></div>
    <div class="tile"><span>Receivable · customer</span><b>{{ $f($closing['C']) }}</b><small>closing, customer side</small></div>
    <div class="tile"><span>Payable · supplier</span><b>{{ $f(-$closing['S']) }}</b><small>closing, {{ $closing['S'] <= 0 ? 'we owe the supplier' : 'advance with the supplier' }}</small></div>
    <div class="tile"><span>Offset in period</span><b>{{ $f($contra) }}</b><small>party offsets confirmed</small></div>
    <div class="tile main"><span>Net closing · {{ $net($cb) }}</span><b>{{ $f(abs($cb)) }}</b><small>{{ $cb > 0 ? $customer->name . ' owes us' : ($cb < 0 ? 'we owe ' . $supplier->name : 'nothing left either way') }}</small></div>
  </div>

  <table class="st">
    <thead><tr><th style="width:60px">Date</th><th style="width:58px">Side</th><th style="width:76px">Reference</th><th>Details</th><th class="n">Debit</th><th class="n">Credit</th>@if($out)<th class="n">Open</th>@endif<th class="n">Balance</th></tr></thead>
    <tbody>
      <tr class="ob"><td colspan="{{ $cols - 1 }}">Opening balance as of {{ sys_date($from) }} (customer {{ $f($opening['C']) }}, supplier {{ $f($opening['S']) }})</td><td class="n {{ $ob < 0 ? 'neg' : '' }}">{{ $f($ob) }}</td></tr>
      @forelse($rows as $r)
        @php $run += $out ? $r['open'] : $r['amount']; [$sl, $sc, $sb] = $side[$r['side']]; @endphp
        <tr class="{{ $r['side'] === 'X' ? 'cx' : '' }}">
          <td style="white-space:nowrap">{{ sys_date($r['date']) }}</td>
          <td><span class="sd" style="color:{{ $sc }};background:{{ $sb }}">{{ $sl }}{{ !empty($r['contra']) ? ' · offset' : '' }}</span></td>
          <td>@if($r['no'] !== '')<span class="ref" data-ref="{{ $r['no'] }}">{{ $r['no'] }}</span>@endif</td>
          <td class="nar">{{ $r['text'] }}</td>
          <td class="n">{{ $r['dr'] ? $f($r['dr']) : '' }}</td>
          <td class="n">{{ $r['cr'] ? $f(abs($r['cr'])) : '' }}</td>
          @if($out)<td class="n {{ $r['open'] < 0 ? 'neg' : '' }}">{{ $f($r['open']) }}</td>@endif
          <td class="n {{ $run < 0 ? 'neg' : '' }}">{{ $f($run) }}</td>
        </tr>
      @empty
        <tr><td colspan="{{ $cols }}" class="empty">No {{ $out ? 'open items' : 'transactions' }} on either side in this period.</td></tr>
      @endforelse
      <tr class="cb"><td colspan="4">Closing balance as of {{ sys_date($to) }} · {{ $net($cb) }}</td><td class="n">{{ $f($dr) }}</td><td class="n">{{ $f($cr) }}</td>@if($out)<td></td>@endif<td class="n">{{ $f($cb) }}</td></tr>
    </tbody>
  </table>
  <div class="note">Debit raises what {{ $customer->name }} owes us (our invoices, our payments to the supplier); credit lowers it (their payments to us, the supplier's bills, credit notes). A party offset settles the supplier's bills against the customer's invoices: it shows as one Contra line and does not change the net balance.</div>

  <div class="sign"><div>Prepared by</div><div>Received / confirmed by</div></div>
  <div class="foot"><span>This is a computer-generated statement.</span><span>Printed {{ sys_date(now()->toDateString()) }} {{ now()->format('H:i') }} · {{ Auth::user()->name ?? '' }}</span></div>
</div>
@endsection
