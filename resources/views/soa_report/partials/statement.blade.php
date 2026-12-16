{{-- One party's statement page. Needs $store, $soaMeta, $currencyDecimals, $party, $rows (soa rows), $opening, $fromDate, $toDate, $reportType.
     Row: [date, reference, debit, credit(negative), remaining, other reference, narration].
     Running balance: Outstanding = opening + each open item's remaining; All = opening + debit + credit of each posting.
     (2026-12-16) customer: optional $extras (credit summary, average payment days, ageing by due date, post-dated
     cheques - MobizErpController::soa_customerExtras) and Due on / Overdue days on open invoices. --}}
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
  $x = $extras ?? null;
  $cdays = $x ? (int) $x['credit_days'] : 0;
  $toC = \Carbon\Carbon::parse($toDate)->startOfDay();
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
    @if($x)
      {{-- (2026-12-16) credit limit / days are in the tiles below --}}
      <div><span>TRN</span><b>{{ ($party->trn ?? $party->trn_no ?? $party->vat_no ?? null) ?: '—' }}</b></div>
      <div><span>Phone</span><b>{{ ($party->phone ?? $party->mobile ?? $party->contact_no ?? null) ?: '—' }}</b></div>
    @elseif($soaMeta['key'] === 'customer')
      <div><span>Credit limit</span><b>{{ (float) ($party->credit_limit ?? 0) > 0 ? $f($party->credit_limit) : '—' }}</b></div>
      <div><span>Credit days</span><b>{{ (int) ($party->credit_days ?? 0) > 0 ? (int) $party->credit_days . ' days' : '—' }}</b></div>
    @else
      <div><span>{{ $soaMeta['key'] === 'employee' ? 'Employee code' : 'TRN' }}</span><b>{{ ($soaMeta['key'] === 'employee' ? ($party->emp_code ?? $party->employee_code ?? $party->code ?? null) : ($party->trn ?? $party->trn_no ?? $party->vat_no ?? null)) ?: '—' }}</b></div>
      <div><span>Phone</span><b>{{ ($party->phone ?? $party->mobile ?? $party->contact_no ?? null) ?: '—' }}</b></div>
    @endif
  </div>

  @if($x)
    {{-- (2026-12-16) credit position and payment habit --}}
    <div class="tiles cr">
      <div class="tile"><span>Credit period</span><b>{{ $cdays > 0 ? $cdays . ' days' : '—' }}</b></div>
      <div class="tile"><span>Credit limit</span><b>{{ $x['limit'] > 0 ? $f($x['limit']) : '—' }}</b></div>
      <div class="tile"><span>Credit limit utilized</span><b>{{ $f($x['used']) }}</b>@if($x['used_pct'] !== null)<small class="{{ $x['used_pct'] > 100 ? 'neg' : '' }}">{{ number_format($x['used_pct'], 1) }}% of limit</small>@endif</div>
      <div class="tile"><span>Credit limit balance</span><b class="{{ ($x['balance'] ?? 0) < 0 ? 'neg' : '' }}">{{ $x['balance'] !== null ? $f($x['balance']) : '—' }}</b></div>
      <div class="tile"><span>Avg. payment days</span><b>{{ $x['avg_days'] !== null ? $x['avg_days'] . ' days' : '—' }}</b><small>{{ $x['payments'] ? 'based on ' . $x['payments'] . ' payment(s), last 12 months' : 'no payments in the last 12 months' }}</small></div>
    </div>
  @endif

  <div class="tiles">
    <div class="tile"><span>Opening balance</span><b>{{ $f($opening) }}</b></div>
    <div class="tile"><span>Debits</span><b>{{ $f($dr) }}</b></div>
    <div class="tile"><span>Credits</span><b>{{ $f($cr) }}</b></div>
    <div class="tile main"><span>Closing balance{{ $side($closing) ? ' · ' . $side($closing) : '' }}</span><b>{{ $f($closing) }}</b></div>
  </div>

  <table class="st">
    <thead><tr><th style="width:62px">Date</th><th style="width:{{ $x ? 96 : 78 }}px">Reference</th><th>Other reference / narration</th><th class="n">Debit</th><th class="n">Credit</th>@if($out)<th class="n">Open</th>@endif<th class="n">Balance</th>@if($x)<th style="width:62px">Due on</th><th class="n" style="width:44px">Overdue days</th>@endif</tr></thead>
    <tbody>
      <tr class="ob"><td colspan="{{ $out ? 6 : 5 }}">Opening balance as of {{ sys_date($fromDate) }}</td><td class="n">{{ $f($opening) }}</td>@if($x)<td colspan="2"></td>@endif</tr>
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
          @if($x)
            @php
              // an invoice still open: due = date + credit days; overdue counted to the statement's To date
              $dueOn = ($d > 0 && $rem > 0) ? \Carbon\Carbon::parse($r[0])->addDays($cdays) : null;
              $odays = $dueOn ? (int) $dueOn->diffInDays($toC, false) : null;
            @endphp
            <td style="white-space:nowrap">{{ $dueOn ? sys_date($dueOn->toDateString()) : '' }}</td>
            <td class="n {{ ($odays ?? 0) > 0 ? 'neg' : '' }}">{{ $dueOn ? ($odays > 0 ? $odays : '—') : '' }}</td>
          @endif
        </tr>
      @empty
        <tr><td colspan="{{ ($out ? 7 : 6) + ($x ? 2 : 0) }}" class="empty">No {{ $out ? 'open items' : 'transactions' }} in this period.</td></tr>
      @endforelse
      <tr class="cb"><td colspan="3">Closing balance as of {{ sys_date($toDate) }}</td><td class="n">{{ $f($dr) }}</td><td class="n">{{ $f($cr) }}</td>@if($out)<td></td>@endif<td class="n">{{ $f($closing) }}</td>@if($x)<td colspan="2"></td>@endif</tr>
    </tbody>
  </table>

  @if($x)
    @php
      $agTot = array_sum($x['aging']);
      $pct = fn ($v) => $agTot > 0 ? number_format($v / $agTot * 100, 1) . '%' : '—';
    @endphp
    <div class="ag">
      <h3>Ageing details <small>(open items on {{ sys_date($x['to_date']) }}, by due date{{ $cdays > 0 ? ' = invoice date + ' . $cdays . ' days' : ' = invoice date' }})</small></h3>
      <table class="st">
        <thead><tr><th>Days overdue</th>@foreach($x['aging'] as $k => $v)<th class="n">{{ $k }}</th>@endforeach<th class="n">Total</th></tr></thead>
        <tbody>
          <tr><td>Amount</td>@foreach($x['aging'] as $k => $v)<td class="n {{ $k !== 'Not due' && $v > 0 ? 'od' : '' }}">{{ $f($v) }}</td>@endforeach<td class="n"><b>{{ $f($agTot) }}</b></td></tr>
          <tr><td>% of total</td>@foreach($x['aging'] as $v)<td class="n">{{ $pct($v) }}</td>@endforeach<td class="n">{{ $agTot > 0 ? '100%' : '—' }}</td></tr>
        </tbody>
      </table>
      {{-- the open items are already net of the post-dated cheques received (they are allocated when received), so
           the total before them adds them back, as on a statement that lists the cheques separately --}}
      <table class="tot">
        @if(abs($x['credits']) > 0)
          <tr><td>Open invoices</td><td class="n">{{ $f($agTot) }}</td></tr>
          <tr><td>Less: payments / credits not yet allocated</td><td class="n">{{ $f($x['credits']) }}</td></tr>
        @endif
        <tr class="sub"><td>Total outstanding</td><td class="n">{{ $f($x['net'] + $x['pdc']) }}</td></tr>
        <tr><td>Less: post-dated cheques (received, not yet cleared)</td><td class="n">{{ $f($x['pdc']) }}</td></tr>
        <tr class="fin"><td>Final balance due</td><td class="n">{{ $f($x['net']) }}</td></tr>
      </table>
    </div>
  @endif

  <div class="sign"><div>Prepared by</div><div>Received / confirmed by</div></div>
  <div class="foot"><span>This is a computer-generated statement.</span><span>Printed {{ sys_date(now()->toDateString()) }} {{ now()->format('H:i') }} · {{ Auth::user()->name ?? '' }}</span></div>
</div>
