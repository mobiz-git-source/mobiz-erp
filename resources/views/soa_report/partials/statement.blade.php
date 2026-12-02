{{-- One party's statement page. Needs $store, $soaMeta, $currencyDecimals, $party, $rows (soa rows), $opening, $fromDate, $toDate, $reportType.
     Row: [date, reference, debit, credit(negative), remaining, other reference, narration].
     Running balance: Outstanding = opening + each open item's remaining; All = opening + debit + credit of each posting. --}}
@php
  $dec = (int) ($currencyDecimals ?? 2);
  $f = fn ($v) => number_format((float) $v, $dec);
  $rows = collect($rows)->sortBy(fn ($r) => (string) $r[0])->values();
  $out = $reportType === 'outstanding';
  $label = $soaMeta['label'];
  $dr = 0; $cr = 0; $run = (float) $opening;
  foreach ($rows as $r) { $dr += abs((float) ($r[2] ?? 0)); $cr += abs((float) ($r[3] ?? 0)); }
  $closing = (float) $opening + $rows->sum(fn ($r) => $out ? (float) ($r[4] ?? 0) : (float) ($r[2] ?? 0) + (float) ($r[3] ?? 0));
  $side = fn ($v) => match ($soaMeta['key']) {
      'supplier' => $v < 0 ? 'we owe' : ($v > 0 ? 'advance with supplier' : ''),
      'customer' => $v > 0 ? 'due from customer' : ($v < 0 ? 'credit to customer' : ''),
      default    => '',
  };
  $logoFile = $store->logo ?? null;
  $logoUrl = empty($logoFile) ? null : (file_exists(public_path('uploads/store/' . $logoFile)) ? asset('uploads/store/' . $logoFile)
      : (config('app.asset_base_url') ? rtrim(config('app.asset_base_url'), '/') . '/uploads/store/' . $logoFile : null));
@endphp
<div class="paper">
  <div class="lh">
    <div><h2>{{ $store->invoice_company_name ?? $store->name ?? '' }}</h2>@if(!empty($store->address))<address class="meta">{{ $store->address }}</address>@endif</div>
    @if($logoUrl)<img src="{{ $logoUrl }}" alt="" onerror="this.remove()">@endif
  </div>
  <div class="strip"><h1>Statement of account</h1><span class="pill">{{ $out ? 'Outstanding items' : 'All transactions' }} · {{ sys_date($fromDate) }} – {{ sys_date($toDate) }}</span></div>

  <div class="info">
    <div><span>{{ $label }}</span><b>{{ $party->name }}</b></div>
    <div><span>Period</span><b>{{ sys_date($fromDate) }} – {{ sys_date($toDate) }}</b></div>
    <div><span>Statement date</span><b>{{ sys_date(now()->toDateString()) }}</b></div>
    <div><span>Address</span><b style="font-weight:600">{{ $party->address ?? '' ?: '—' }}</b></div>
    @if($soaMeta['key'] === 'customer')
      <div><span>Credit limit</span><b>{{ (float) ($party->credit_limit ?? 0) > 0 ? $f($party->credit_limit) : '—' }}</b></div>
      <div><span>Credit days</span><b>{{ (int) ($party->credit_days ?? 0) > 0 ? (int) $party->credit_days . ' days' : '—' }}</b></div>
    @else
      <div><span>{{ $soaMeta['key'] === 'employee' ? 'Employee code' : 'TRN' }}</span><b>{{ ($soaMeta['key'] === 'employee' ? ($party->emp_code ?? $party->employee_code ?? $party->code ?? null) : ($party->trn ?? $party->trn_no ?? $party->vat_no ?? null)) ?: '—' }}</b></div>
      <div><span>Phone</span><b>{{ ($party->phone ?? $party->mobile ?? $party->contact_no ?? null) ?: '—' }}</b></div>
    @endif
  </div>

  <div class="tiles">
    <div class="tile"><span>Opening balance</span><b>{{ $f($opening) }}</b></div>
    <div class="tile"><span>Debits</span><b>{{ $f($dr) }}</b></div>
    <div class="tile"><span>Credits</span><b>{{ $f($cr) }}</b></div>
    <div class="tile main"><span>Closing balance{{ $side($closing) ? ' · ' . $side($closing) : '' }}</span><b>{{ $f($closing) }}</b></div>
  </div>

  <table class="st">
    <thead><tr><th style="width:62px">Date</th><th style="width:78px">Reference</th><th>Other reference / narration</th><th class="n">Debit</th><th class="n">Credit</th>@if($out)<th class="n">Open</th>@endif<th class="n">Balance</th></tr></thead>
    <tbody>
      <tr class="ob"><td colspan="{{ $out ? 6 : 5 }}">Opening balance as of {{ sys_date($fromDate) }}</td><td class="n">{{ $f($opening) }}</td></tr>
      @forelse($rows as $r)
        @php
          $d = abs((float) ($r[2] ?? 0)); $c = abs((float) ($r[3] ?? 0)); $rem = (float) ($r[4] ?? 0);
          $run += $out ? $rem : (float) ($r[2] ?? 0) + (float) ($r[3] ?? 0);
          $txt = trim(implode(' · ', array_filter([$r[5] ?? '', $r[6] ?? ''], fn ($x) => $x !== null && $x !== '')));
        @endphp
        <tr>
          <td style="white-space:nowrap">{{ sys_date($r[0]) }}</td>
          <td>@if(!empty($r[1]))<span class="ref" data-ref="{{ $r[1] }}">{{ $r[1] }}</span>@endif</td>
          <td class="nar">{{ $txt }}</td>
          <td class="n">{{ $d ? $f($d) : '' }}</td>
          <td class="n">{{ $c ? $f($c) : '' }}</td>
          @if($out)<td class="n {{ $rem < 0 ? 'neg' : '' }}">{{ $f($rem) }}</td>@endif
          <td class="n {{ $run < 0 ? 'neg' : '' }}">{{ $f($run) }}</td>
        </tr>
      @empty
        <tr><td colspan="{{ $out ? 7 : 6 }}" class="empty">No {{ $out ? 'open items' : 'transactions' }} in this period.</td></tr>
      @endforelse
      <tr class="cb"><td colspan="3">Closing balance as of {{ sys_date($toDate) }}</td><td class="n">{{ $f($dr) }}</td><td class="n">{{ $f($cr) }}</td>@if($out)<td></td>@endif<td class="n">{{ $f($closing) }}</td></tr>
    </tbody>
  </table>

  <div class="sign"><div>Prepared by</div><div>Received / confirmed by</div></div>
  <div class="foot"><span>This is a computer-generated statement.</span><span>Printed {{ sys_date(now()->toDateString()) }} {{ now()->format('H:i') }} · {{ Auth::user()->name ?? '' }}</span></div>
</div>
