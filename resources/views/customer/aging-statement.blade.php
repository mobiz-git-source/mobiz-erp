{{-- (2026-11-19) One customer's ageing as an A4 page (Print / PDF / Email / WhatsApp), opened from the share icon in the
     Customer Ageing report. Uses the statement-of-account page shell. Needs $customer, $row (ageing builder row:
     invoices, total, salesman), $asOn, $store, $currencyDecimals, $shared. --}}
@extends('soa_report.partials.doc')
@section('title', 'Customer ageing - ' . ($customer->name ?? ''))
@section('excel')
  @unless($shared)
    @include('partials.print-share', [
      'shareDoc' => 'aging', 'shareId' => 0,
      'shareInfoUrl' => route('aging-share.info'), 'shareMailUrl' => route('aging-share.mail'),
      'shareParams' => ['customer_id' => $customer->id, 'as_on_date' => $asOn],
    ])
  @endunless
@endsection
@section('body')
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $f = fn ($v) => number_format((float) $v, $dec);
  $inv = collect($row['invoices'] ?? [])->sortByDesc('days')->values();
  $agB = aging_buckets();   // (2026-11-29) this company's age buckets
  $buckets = collect($agB)->map(fn ($b) => $b['long'])->all();
  $tot = $row['total'] ?? [];
  $open = $inv->sum(fn ($i) => (float) $i['unpaid']);
  $cl = (float) ($customer->credit_limit ?? 0); $cd = (int) ($customer->credit_days ?? 0);
  $logoFile = $store->logo ?? null;
  $logoUrl = empty($logoFile) ? null : (file_exists(public_path('uploads/store/' . $logoFile)) ? asset('uploads/store/' . $logoFile)
      : (config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $logoFile : null));
  $phone = ($customer->contact_number ?? $customer->phone ?? $customer->mobile ?? null) ?: '—';
@endphp
<style>
  .tiles.ag5 { grid-template-columns:repeat(5, 1fr); }
  .tile.late b { color:var(--red); }
  table.st .dd { display:inline-block; min-width:30px; text-align:center; padding:0 5px; border-radius:5px; font-weight:700; }
  table.st .dd.h3, table.st .dd.h4 { background:#fdecec; color:var(--red); }
</style>
<div class="paper">
  <div class="lh">
    <div><h2>{{ $store->invoice_company_name ?? $store->name ?? '' }}</h2>@if(!empty($store->address))<address class="meta">{{ $store->address }}</address>@endif</div>
    @if($logoUrl)<img src="{{ $logoUrl }}" alt="" onerror="this.remove()">@endif
  </div>
  <div class="strip"><h1>Customer ageing</h1><span class="pill">Open invoices · as on {{ sys_date($asOn) }}</span></div>

  <div class="info">
    <div><span>Customer</span><b>{{ $customer->name }}</b></div>
    <div><span>As on</span><b>{{ sys_date($asOn) }}</b></div>
    <div><span>Salesman</span><b>{{ ($row['salesman'] ?? null) ?: '—' }}</b></div>
    <div><span>Address</span><b style="font-weight:600">{{ ($customer->address ?? '') ?: '—' }}</b></div>
    <div><span>Credit limit</span><b>{{ $cl > 0 ? $f($cl) : '—' }}</b></div>
    <div><span>Credit days</span><b>{{ $cd > 0 ? $cd . ' days' : '—' }}</b></div>
    <div><span>TRN</span><b>{{ ($customer->trn ?? $customer->trn_no ?? $customer->vat_no ?? null) ?: '—' }}</b></div>
    <div><span>Phone</span><b>{{ $phone }}</b></div>
    <div><span>Open invoices</span><b>{{ $inv->count() }}</b></div>
  </div>

  <div class="tiles ag5" style="grid-template-columns:repeat({{ count($buckets) }}, 1fr)">
    @foreach($buckets as $k => $label)
      <div class="tile {{ !empty($agB[$k]['late']) && (float) ($tot[$k] ?? 0) > 0 ? 'late' : '' }}"><span>{{ $label }}</span><b>{{ $f($tot[$k] ?? 0) }}</b></div>
    @endforeach
  </div>

  <table class="st">
    <thead><tr><th>Invoice</th><th>Date</th><th class="n">Days</th><th class="n">Amount</th><th class="n">Paid</th><th class="n">Open</th></tr></thead>
    <tbody>
      @forelse($inv as $i)
        @php $dd = (int) $i['days']; $h = $agB[aging_bucket_key($dd, $agB)]['heat'] ?? 'h4'; @endphp
        <tr>
          <td>{{ $i['invoice_no'] }}</td>
          <td style="white-space:nowrap">{{ $i['invoice_date'] }}</td>
          <td class="n"><span class="dd {{ $h }}">{{ $dd }}</span></td>
          <td class="n">{{ $f($i['amount'] ?? 0) }}</td>
          <td class="n">{{ (float) ($i['paid'] ?? 0) != 0 ? $f($i['paid']) : '' }}</td>
          <td class="n {{ (float) $i['unpaid'] < 0 ? 'neg' : '' }}">{{ $f($i['unpaid']) }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="empty">No open invoices.</td></tr>
      @endforelse
      <tr class="cb"><td colspan="5">Total open as on {{ sys_date($asOn) }}</td><td class="n">{{ $f($open) }}</td></tr>
    </tbody>
  </table>

  <div class="sign"><div>Prepared by</div><div>Received / confirmed by</div></div>
  <div class="foot"><span>This is a computer-generated statement.</span><span>Printed {{ sys_date(now()->toDateString()) }} {{ now()->format('H:i') }}{{ $shared ? '' : ' · ' . (Auth::user()->name ?? '') }}</span></div>
</div>
@endsection
