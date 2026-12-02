@extends('layouts.layout')
@section('content')
{{-- (2026-11-17) cash flow statement, worked out automatically (MobizErpController@cashFlow_index).
     No "cash flow category" in the COA any more: each cash movement takes its section from the account on the other side. --}}
@include('partials.mz-style')
@php
  $dec = $currencyDecimals ?? 2;
  $m = fn ($v) => abs((float) $v) < 0.5 / (10 ** max($dec, 2)) ? '–' : (($v < 0 ? '(' : '') . number_format(abs((float) $v), $dec) . ($v < 0 ? ')' : ''));
  $titles = ['Operating' => 'Operating activities', 'Investing' => 'Investing activities', 'Financing' => 'Financing activities'];
  $hints = ['Operating' => 'customers, suppliers, expenses, VAT, payroll', 'Investing' => 'fixed assets bought or sold', 'Financing' => 'capital, drawings and business loans'];
@endphp
<style>
  .cf-bar { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--line); }
  .cf-bar label { display:block; font-size:.66rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
  .cf-bar input { height:36px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; }
  .cf-bar .go { height:36px; padding:0 18px; border:0; border-radius:8px; background:var(--accent); color:#fff; font-weight:800; font-size:.82rem; cursor:pointer; }
  .cf-bar .xl { margin-left:auto; height:36px; padding:0 14px; border:1px solid var(--line); border-radius:8px; background:#fff; font-weight:700; font-size:.8rem; cursor:pointer; }
  .cf-tiles { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; padding:14px 16px; }
  @media (max-width: 1000px) { .cf-tiles { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .cf-tile { border:1px solid var(--line); border-radius:12px; padding:10px 13px; }
  .cf-tile span { display:block; font-size:.64rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .cf-tile b { display:block; font-size:1.08rem; margin-top:2px; font-variant-numeric:tabular-nums; }
  .cf-tile.hi { background:#eef2ff; border-color:#e0e7ff; } .cf-tile.hi b { color:#3730a3; }
  /* (2026-11-28) beats the ".cf-bar label" field-caption style (block, small capitals) */
  .cf-bar label.cf-sw { display:inline-flex; align-items:center; gap:8px; height:36px; margin:0; padding:0 12px; border:1px solid var(--line); border-radius:8px; background:#fff;
    font-size:.8rem; font-weight:700; color:#374151; text-transform:none; letter-spacing:normal; cursor:pointer; user-select:none; white-space:nowrap; position:relative; }
  .cf-bar label.cf-sw:hover { border-color:#c7d2fe; background:#fafbff; }
  .cf-sw input { position:absolute; opacity:0; width:0; height:0; pointer-events:none; }
  .cf-sw .tr { display:inline-block; position:relative; width:34px; height:20px; border-radius:20px; background:#d1d5db; transition:background .15s; flex:none; }
  .cf-sw .tr::after { content:''; position:absolute; top:2px; left:2px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 2px rgba(0,0,0,.25); transition:transform .15s; }
  .cf-sw input:checked + .tr { background:var(--accent); } .cf-sw input:checked + .tr::after { transform:translateX(14px); }
  .cf-sw input:focus-visible + .tr { outline:2px solid var(--accent); outline-offset:2px; }
  .cf-chip { display:inline-flex; align-items:center; gap:6px; height:30px; padding:0 12px; border:1px solid var(--line); border-radius:999px; background:#fff; color:#374151; font-size:.76rem; font-weight:700; cursor:pointer; transition:background .12s, border-color .12s; }
  .cf-chip i { font-size:1rem; color:var(--accent); } .cf-chip:hover { background:#f5f6ff; border-color:#c7d2fe; }
  .cf-tbl tr.rev td { color:#6b7280; font-style:italic; }
  .cf-tbl { width:100%; border-collapse:collapse; font-size:.84rem; }
  .cf-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 12px; border-bottom:1px solid var(--line); text-align:left; }
  .cf-tbl td { padding:7px 12px; border-bottom:1px solid #f1f3f8; }
  .cf-tbl .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; width:150px; }
  .cf-tbl .sec td { background:#f5f6ff; font-weight:800; color:#3730a3; padding-top:10px; }
  .cf-tbl .sec small { font-weight:600; color:var(--muted); margin-left:8px; }
  .cf-tbl .sub td { font-weight:800; border-top:1px solid #c7cbe0; border-bottom:2px solid #e5e7f0; }
  .cf-tbl .acc td:first-child { padding-left:24px; }
  .cf-tbl .code { color:var(--muted); font-size:.74rem; margin-right:6px; }
  .cf-tbl .tot td { font-weight:800; font-size:.9rem; background:#fafbff; }
  .cf-tbl .grand td { font-weight:800; font-size:.95rem; background:#eef2ff; color:#3730a3; border-top:2px solid #c7d2fe; }
  .cf-note { padding:12px 16px; font-size:.78rem; color:var(--muted); line-height:1.55; }
  .cf-diff { margin:12px 16px; padding:10px 12px; border-radius:9px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; font-weight:600; font-size:.82rem; }
  .cf-h { padding:14px 16px 6px; font-size:.82rem; font-weight:800; }
  .cf-tbl tr.dd { cursor:pointer; }
  .cf-tbl tr.dd:hover td { background:#fafbff; }
  .cf-tbl tr.dd td:first-child::after { content:'details \2192'; margin-left:8px; font-size:.7rem; font-weight:600; color:var(--accent); opacity:0; }
  .cf-tbl tr.dd:hover td:first-child::after { opacity:1; }
  .cf-lg { color:inherit; text-decoration:none; } .cf-lg:hover { color:var(--accent); } .cf-lg i { font-size:.75rem; color:var(--muted); }
  .cf-mdl { position:fixed; inset:0; background:rgba(17,24,39,.45); display:none; align-items:flex-start; justify-content:center; padding:5vh 16px; z-index:1060; }
  .cf-mdl.on { display:flex; }
  .cf-box { background:#fff; border-radius:14px; width:100%; max-width:1200px; max-height:90vh; display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); }
  .cf-mh { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:14px 18px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .cf-mh b { display:block; font-size:.98rem; } .cf-mh small { color:var(--muted); font-size:.76rem; }
  .cf-mh input[type=search], .cf-mh select { height:30px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.8rem; }
  .cf-mh input[type=search] { width:230px; max-width:100%; }
  .cf-mh .bt { height:30px; padding:0 10px; border:1px solid var(--line); border-radius:8px; background:#fff; font-size:.76rem; font-weight:700; cursor:pointer; }
  .cf-x { border:0; background:#f3f4f6; width:30px; height:30px; border-radius:8px; font-size:1.2rem; line-height:1; cursor:pointer; }
  .cf-mb { overflow:auto; padding:0 18px 14px; }
  .cf-mb table { width:100%; border-collapse:collapse; font-size:.8rem; }
  .cf-mb th { position:sticky; top:0; z-index:1; background:#f8f9fc; text-align:left; font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.04em; color:var(--mz-th-color); padding:9px 8px; border-bottom:1px solid var(--line); }
  .cf-mb td { padding:7px 8px; border-bottom:1px solid #f1f2f6; vertical-align:top; }
  .cf-mb .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .cf-mb tfoot td { position:sticky; bottom:0; background:#f6f6ff; font-weight:800; }
  .cf-mb tr.go { cursor:pointer; } .cf-mb tr.go:hover td { background:#fafbff; }
  .cf-mb tr.go td.rf { color:var(--accent); font-weight:600; }
  .cf-mb .sp { font-size:.68rem; color:var(--muted); }
  .cf-mb .pos { color:#047857; } .cf-mb .neg { color:#b91c1c; }
  .cf-empty { padding:30px; text-align:center; color:var(--muted); }
  /* (2026-11-25) inflow / outflow by period */
  .cfp { border:1px solid #e6e8f0; border-radius:14px; background:#fff; overflow:hidden; }
  .cfp-h { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; padding:12px 16px; border-bottom:1px solid #eef0f5; }
  .cfp-h b { display:block; font-size:.9rem; color:#1f2937; } .cfp-h small { color:#6b7280; font-size:.74rem; }
  .cfp-tools { display:flex; gap:12px; align-items:center; flex-wrap:wrap; font-size:.78rem; font-weight:600; color:#374151; }
  .cfp-tools label { display:inline-flex; gap:5px; align-items:center; margin:0; cursor:pointer; }
  .cfp-tools .xl { margin:0; }
  .cfp-w { overflow:auto; max-height:75vh; }
  .cfp-t { width:100%; border-collapse:separate; border-spacing:0; font-size:.8rem; }
  .cfp-t th { position:sticky; top:0; z-index:2; background:#f8f9fc; color:#6b7280; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:8px 10px; border-bottom:1px solid #e6e8f0; text-align:right; white-space:nowrap; }
  .cfp-t td { padding:5px 10px; border-bottom:1px solid #f2f3f7; text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .cfp-t th:first-child, .cfp-t td:first-child { position:sticky; left:0; z-index:1; background:#fff; text-align:left; min-width:240px; white-space:normal; box-shadow:1px 0 0 #eef0f5; }
  .cfp-t th:first-child { z-index:3; background:#f8f9fc; }
  .cfp-t td small { color:#9ca3af; font-size:.68rem; margin-left:4px; }
  .cfp-t tr.hd td { background:#eef2ff; color:#3730a3; font-weight:800; font-size:.74rem; text-transform:uppercase; letter-spacing:.04em; padding-top:8px; }
  .cfp-t tr.hd td:first-child { background:#eef2ff; }
  .cfp-t tr.sh td { color:#6b7280; font-weight:700; font-size:.72rem; } .cfp-t tr.sh td:first-child { padding-left:16px; }
  .cfp-t tr.ln td:first-child { padding-left:22px; }
  .cfp-t tr.grp td:first-child { padding-left:22px; cursor:pointer; font-weight:700; color:#1f2937; }
  .cfp-t tr.grp td { font-weight:700; } .cfp-t tr.grp:hover td { background:#fafbff; }
  .cfp-t tr.grp .tg { display:inline-flex; align-items:center; justify-content:center; width:18px; height:18px; margin-right:6px; border-radius:5px; background:#eef2ff; color:#4f46e5; font-size:.95rem; transition:transform .15s; vertical-align:-3px; }
  .cfp-t tr.grp.open .tg { transform:rotate(90deg); }
  .cfp-t tr.grp .ct { font-weight:600; color:#9ca3af; font-size:.68rem; margin-left:6px; }
  .cfp-t tr.ch td:first-child { padding-left:44px; color:#4b5563; }
  .cfp-t tr.ch td { color:#4b5563; font-size:.78rem; }
  .cfp-t tr.tot td { font-weight:800; background:#f8f9fc; border-top:1px solid #e6e8f0; } .cfp-t tr.tot td:first-child { background:#f8f9fc; }
  .cfp-t tr.net td { font-weight:800; background:#f3f4ff; } .cfp-t tr.net td:first-child { background:#f3f4ff; }
  .cfp-t tr.cash td { font-weight:700; color:#0f2a4d; } 
  .cfp-t td.z { color:#d1d5db; } .cfp-t td.tt { font-weight:700; background:#fafaff; }
  .cfp-t .neg { color:#b91c1c; }
  .cf-pre { display:flex; gap:6px; flex-wrap:wrap; align-items:flex-end; }
  .cf-pre a { height:34px; display:inline-flex; align-items:center; padding:0 10px; border:1px solid var(--line); border-radius:8px; font-size:.76rem; font-weight:600; color:#374151; text-decoration:none; background:#fff; }
  .cf-pre a:hover { border-color:#c7d2fe; color:#3730a3; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Cash flow statement</h1><p>{{ sys_date($from) }} to {{ sys_date($to) }} · worked out from the cash and bank movements</p></div>
      </div>

      <div class="mz-card">
        <form method="GET" action="{{ route('cash-flow-statement') }}" class="cf-bar">
          <div><label for="from_date">From</label><input type="date" id="from_date" name="from_date" value="{{ $from }}" required></div>
          <div><label for="to_date">To</label><input type="date" id="to_date" name="to_date" value="{{ $to }}" required></div>
          <button type="submit" class="go">Show</button>
          {{-- (2026-11-28) cancelled documents: their entry and its reversal are kept out of received / paid by default --}}
          <input type="hidden" name="rev" id="cfRev" value="{{ ($hideRev ?? true) ? 1 : 0 }}">
          <label class="cf-sw" title="A cancelled document posts an entry and its reversal: both would show as received and paid. Hidden, they are shown as one net line instead (zero when both are in the period).">
            <input type="checkbox" id="cfRevCb" {{ ($hideRev ?? true) ? 'checked' : '' }} onchange="document.getElementById('cfRev').value = this.checked ? 1 : 0; this.form.submit();">
            <span class="tr"></span> Hide cancelled &amp; reversed
          </label>
          @php
            $pr = function ($f, $t) use ($hideRev) { return route('cash-flow-statement') . '?' . http_build_query(['from_date' => $f, 'to_date' => $t, 'rev' => ($hideRev ?? true) ? 1 : 0]); };
            $today = \Carbon\Carbon::today();
          @endphp
          <div class="cf-pre">
            <a href="{{ $pr($today->copy()->startOfMonth()->toDateString(), $today->toDateString()) }}">This month</a>
            <a href="{{ $pr($today->copy()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), $today->toDateString()) }}">Last 3 months</a>
            <a href="{{ $pr($today->copy()->subMonthsNoOverflow(5)->startOfMonth()->toDateString(), $today->toDateString()) }}">Last 6 months</a>
            <a href="{{ $pr($today->copy()->subMonthsNoOverflow(11)->startOfMonth()->toDateString(), $today->toDateString()) }}">Last 12 months</a>
            <a href="{{ $pr($today->copy()->startOfYear()->toDateString(), $today->toDateString()) }}">This year</a>
          </div>
          @if(empty($error))<span style="margin-left:auto;display:inline-flex;gap:8px;align-self:center">@if(\App\Http\Middleware\MenuAccess::can('fund-flow-statement'))<a class="cf-chip" href="{{ route('fund-flow-statement', ['from_date' => $from, 'to_date' => $to, 'rev' => ($hideRev ?? true) ? 1 : 0]) }}" style="text-decoration:none" title="Fund flow statement: where working capital came from and went"><i class="mdi mdi-swap-horizontal"></i> Fund flow</a>@endif<button type="button" class="cf-chip" id="cfAll"><i class="mdi mdi-format-list-bulleted"></i> All entries</button><button type="button" class="cf-chip" onclick="cfExcel()"><i class="mdi mdi-file-excel-outline"></i> Excel</button></span>@endif
        </form>

        @if(!empty($error))
          <div class="cf-diff">{{ $error }}</div>
        @else
          <div class="cf-tiles">
            <div class="cf-tile"><span>Cash at start</span><b>{{ $m($opening) }}</b></div>
            <div class="cf-tile"><span>Operating</span><b>{{ $m($sections['Operating']['net']) }}</b></div>
            <div class="cf-tile"><span>Investing</span><b>{{ $m($sections['Investing']['net']) }}</b></div>
            <div class="cf-tile"><span>Financing</span><b>{{ $m($sections['Financing']['net']) }}</b></div>
            <div class="cf-tile hi"><span>Cash at end</span><b>{{ $m($closing) }}</b></div>
          </div>

          {{-- (2026-11-25) weekly / monthly / quarterly / half-yearly / yearly comparison --}}
          @include('partials.period-split')
          <div style="padding:0 16px"><div id="cfSplit"></div></div>

          {{-- (2026-11-25) the statement with a column per period: inflow of cash, outflow of cash (by account), net, cash at start / end --}}
          <div style="padding:0 16px 14px">
            <div class="cfp">
              <div class="cfp-h">
                <div><b>Inflow and outflow by period</b><small>Where the cash came from and went to, account by account, with the period chosen above (weekly … yearly).</small></div>
                <div class="cfp-tools">
                  <label title="Accounts under the same group in the chart of accounts (e.g. each salesman's cash collection) are shown as that group; click it to open the accounts"><input type="checkbox" id="cfpCoa" checked> Group as in chart of accounts</label>
                  <button type="button" class="cf-chip" id="cfpExp"><i class="mdi mdi-unfold-more-horizontal"></i><span>Expand all</span></button>
                  <label><input type="checkbox" id="cfpSec"> Group by section</label>
                  <label><input type="checkbox" id="cfpZero"> Hide small rows</label>
                  <button type="button" class="cf-chip" id="cfpXl"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
                </div>
              </div>
              <div class="cfp-w"><table class="cfp-t" id="cfpT"><tbody><tr><td class="cf-empty">Loading…</td></tr></tbody></table></div>
            </div>
          </div>

          @if(abs($difference) >= 0.5 / (10 ** max($dec, 2)))
            <div class="cf-diff">Cash at start + net cash flow does not equal cash at end: difference {{ $m($difference) }}. Some cash entries may be dated in a format the report cannot read, or posted without a journal group.</div>
          @endif

          <div class="table-responsive">
            <table class="cf-tbl" id="cfTable">
              <thead><tr><th>Account</th><th class="n">Received</th><th class="n">Paid</th><th class="n">Net</th></tr></thead>
              <tbody>
                @foreach(['Operating', 'Investing', 'Financing'] as $sec)
                  @php $S = $sections[$sec]; @endphp
                  <tr class="sec"><td colspan="4">{{ $titles[$sec] }}<small>{{ $hints[$sec] }}</small></td></tr>
                  @forelse($S['rows'] as $r)
                    <tr class="acc dd" data-acc="{{ $r['id'] }}" title="Show the entries">
                      <td>@if($r['code'])<span class="code">{{ $r['code'] }}</span>@endif{{ $r['name'] }}</td>
                      <td class="n">{{ $m($r['in']) }}</td>
                      <td class="n">{{ $m($r['out']) }}</td>
                      <td class="n">{{ $m($r['net']) }}</td>
                    </tr>
                  @empty
                    <tr class="acc"><td colspan="4" style="color:var(--muted)">No cash movement.</td></tr>
                  @endforelse
                  <tr class="sub"><td>Net cash from {{ strtolower($titles[$sec]) }}</td><td class="n">{{ $m($S['in']) }}</td><td class="n">{{ $m($S['out']) }}</td><td class="n">{{ $m($S['net']) }}</td></tr>
                @endforeach
                @if(abs($unallocated) >= 0.5 / (10 ** max($dec, 2)))
                  <tr class="acc dd" data-acc="unallocated" title="Show the entries"><td>Cash entries without a journal group (older entries; the other side cannot be found)</td><td class="n"></td><td class="n"></td><td class="n">{{ $m($unallocated) }}</td></tr>
                @endif
                @if(($hideRev ?? true) && ($reversedCount ?? 0) > 0)
                  <tr class="acc dd rev" data-acc="reversed" title="Show the entries"><td>Cancelled and reversed entries ({{ number_format($reversedCount) }}; net, left out of received / paid)</td><td class="n"></td><td class="n"></td><td class="n">{{ $m($reversed) }}</td></tr>
                @endif
                <tr class="tot"><td>Net change in cash</td><td class="n"></td><td class="n"></td><td class="n">{{ $m($netFlow) }}</td></tr>
                <tr class="tot"><td>Cash at start ({{ sys_date($from) }})</td><td class="n"></td><td class="n"></td><td class="n">{{ $m($opening) }}</td></tr>
                <tr class="grand"><td>Cash at end ({{ sys_date($to) }})</td><td class="n"></td><td class="n"></td><td class="n">{{ $m($closing) }}</td></tr>
              </tbody>
            </table>
          </div>

          <div class="cf-h">Cash and bank accounts</div>
          <div class="table-responsive">
            <table class="cf-tbl">
              <thead><tr><th>Account</th><th class="n">At start</th><th class="n">At end</th><th class="n">Change</th></tr></thead>
              <tbody>
                @forelse($cashAccounts as $c)
                  <tr><td><a class="cf-lg" href="{{ route('ledger.index', ['account' => $c['id'], 'from' => $from, 'to' => $to]) }}" target="_blank" title="Open the ledger">@if($c['code'])<span class="code">{{ $c['code'] }}</span>@endif{{ $c['name'] }} <i class="mdi mdi-open-in-new"></i></a></td><td class="n">{{ $m($c['open']) }}</td><td class="n">{{ $m($c['close']) }}</td><td class="n">{{ $m($c['close'] - $c['open']) }}</td></tr>
                @empty
                  <tr><td colspan="4" style="color:var(--muted)">No balances.</td></tr>
                @endforelse
                <tr class="sub"><td>Total</td><td class="n">{{ $m($opening) }}</td><td class="n">{{ $m($closing) }}</td><td class="n">{{ $m($closing - $opening) }}</td></tr>
              </tbody>
            </table>
          </div>

          <div class="cf-note">
            How it is worked out: every entry that moves a cash or bank account (the Bank Master GLs and accounts ticked "Bank")
            is split over the accounts on its other side, and each of those accounts puts it in a section. Fixed-asset accounts
            (Investing) come from the asset items; capital and business-loan accounts (Financing) from Equity accounts and Loan
            management. {{ number_format($journals) }} entries moved cash in this period; {{ number_format($transfers) }} were transfers between cash and bank accounts and are left out.
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
<div class="cf-mdl" id="cfM" aria-hidden="true">
  <div class="cf-box" role="dialog" aria-modal="true" aria-labelledby="cfMT">
    <div class="cf-mh">
      <div><b id="cfMT">Entries</b><small id="cfMS"></small></div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <select id="cfMSec" style="display:none"><option value="">All sections</option><option>Operating</option><option>Investing</option><option>Financing</option><option value="-">No journal group</option></select>
        <input type="search" id="cfMQ" placeholder="Search reference, type, description..." autocomplete="off">
        <button type="button" class="bt" id="cfMX"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
        <button type="button" class="cf-x" data-close aria-label="Close">&times;</button>
      </div>
    </div>
    <div class="cf-mb" id="cfMB"></div>
  </div>
</div>
<div class="cf-mdl" id="cfV" aria-hidden="true" style="z-index:1062">
  <div class="cf-box" style="max-width:900px" role="dialog" aria-modal="true">
    <div class="cf-mh"><div><b id="cfVT">Voucher</b><small id="cfVS"></small></div><button type="button" class="cf-x" data-close aria-label="Close">&times;</button></div>
    <div class="cf-mb" id="cfVB"></div>
  </div>
</div>
@endsection

@section('script')
<script>
  // (2026-11-28) formatted Excel (ExcelJS): title, period, navy header, section bands, bold totals, numbers as numbers
  var CFX = {
    dec: {{ (int) ($currencyDecimals ?? 2) }},
    load: function (cb) {
      if (window.ExcelJS) return cb();
      if (CFX._wait) { CFX._wait.push(cb); return; }
      CFX._wait = [cb];
      var sc = document.createElement('script');
      sc.src = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js';
      sc.onload = function () { var w = CFX._wait; CFX._wait = null; w.forEach(function (f) { f(); }); };
      sc.onerror = function () { CFX._wait = null; alert('The Excel library could not load. Check the internet connection and try again.'); };
      document.head.appendChild(sc);
    },
    /* o: {file, sheet, title, sub, head[], widths[], num: first numeric column (0-based), rows: [{k, v[], ind}]} */
    save: function (o) {
      CFX.load(function () {
        var z = CFX.dec ? '.' + '0'.repeat(CFX.dec) : '', NF = '#,##0' + z + ';(#,##0' + z + ');"–"';
        var NAVY = 'FF312E81', thin = { style: 'thin', color: { argb: 'FFE3E6EF' } };
        var fill = function (c) { return { type: 'pattern', pattern: 'solid', fgColor: { argb: c } }; };
        var wb = new ExcelJS.Workbook(); wb.created = new Date();
        var n = o.head.length;
        var ws = wb.addWorksheet(o.sheet.slice(0, 31), {
          views: [{ state: 'frozen', ySplit: 4, xSplit: o.freeze || 1 }],
          pageSetup: { orientation: n > 6 ? 'landscape' : 'portrait', paperSize: 9, fitToPage: true, fitToWidth: 1, fitToHeight: 0, margins: { left: 0.4, right: 0.4, top: 0.5, bottom: 0.5, header: 0.2, footer: 0.2 } },
          headerFooter: { oddFooter: '&L' + o.title + '&RPage &P of &N' }
        });
        ws.pageSetup.printTitlesRow = '4:4';
        ws.getCell('A1').value = o.title; ws.getCell('A1').font = { bold: true, size: 14, color: { argb: NAVY } };
        ws.getCell('A2').value = o.sub + '   |   Generated ' + new Date().toLocaleString('en-GB'); ws.getCell('A2').font = { italic: true, size: 9, color: { argb: 'FF6B7280' } };
        var hr = ws.getRow(4); hr.values = o.head; hr.height = 22;
        hr.eachCell(function (c, i) {
          c.font = { bold: true, color: { argb: 'FFFFFFFF' } }; c.fill = fill(NAVY);
          c.alignment = { horizontal: i - 1 >= o.num ? 'right' : 'left', vertical: 'middle', wrapText: true };
          c.border = { bottom: thin };
        });
        var style = {
          hd:    { font: { bold: true, color: { argb: NAVY } }, fill: 'FFEEF2FF' },
          sh:    { font: { bold: true, color: { argb: 'FF6B7280' } } },
          grp:   { font: { bold: true } },
          ch:    { font: { color: { argb: 'FF4B5563' } } },
          sub:   { font: { bold: true }, top: true },
          tot:   { font: { bold: true }, fill: 'FFFAFBFF', top: true },
          net:   { font: { bold: true, color: { argb: NAVY } }, fill: 'FFF5F6FF', top: true },
          cash:  { font: { bold: true } },
          grand: { font: { bold: true, size: 12, color: { argb: NAVY } }, fill: 'FFEEF2FF', top: true, medium: true },
          rev:   { font: { italic: true, color: { argb: 'FF6B7280' } } }
        };
        o.rows.forEach(function (r, ri) {
          var xr = ws.getRow(5 + ri), st = style[r.k] || {};
          var vals = r.v.slice(); while (vals.length < n) vals.push(null);
          xr.values = vals;
          for (var i = 1; i <= n; i++) {
            var c = xr.getCell(i), isNum = i - 1 >= o.num;
            if (isNum && typeof c.value === 'number') c.numFmt = NF;
            c.alignment = { horizontal: isNum ? 'right' : 'left', vertical: 'top', indent: i === 1 ? (r.ind || 0) : 0, wrapText: i === 1 };
            if (st.font) c.font = st.font;
            if (st.fill) c.fill = fill(st.fill);
            c.border = st.top ? { top: { style: st.medium ? 'medium' : 'thin', color: { argb: st.medium ? NAVY : 'FFC7CBE0' } }, bottom: thin } : { bottom: thin };
          }
        });
        (o.widths || []).forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
        wb.xlsx.writeBuffer().then(function (buf) {
          var a = document.createElement('a');
          a.href = URL.createObjectURL(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }));
          a.download = o.file + '.xlsx'; document.body.appendChild(a); a.click();
          setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
        });
      });
    }
  };
  var cfNum = function (s) { s = (s || '').trim(); if (s === '' || s === '–') return null; var neg = /^\(.*\)$/.test(s); var v = parseFloat(s.replace(/[(),]/g, '')); return isNaN(v) ? s : (neg ? -v : v); };

  function cfExcel() {
    var t = document.getElementById('cfTable'); if (!t) return;
    var rows = [];
    var lab = function (td) { var c = td.querySelector('.code'), x = td.innerText.trim(); return c ? x.replace(c.innerText.trim(), '').trim() + '  (' + c.innerText.trim() + ')' : x; };
    t.querySelectorAll('tbody tr').forEach(function (tr) {
      var c = tr.querySelectorAll('td');
      if (tr.classList.contains('sec')) { rows.push({ k: 'hd', v: [c[0].childNodes[0].textContent.trim()] }); return; }
      var k = tr.classList.contains('grand') ? 'grand' : tr.classList.contains('tot') ? 'tot' : tr.classList.contains('sub') ? 'sub' : tr.classList.contains('rev') ? 'rev' : 'ln';
      if (c.length === 1) { rows.push({ k: 'ln', v: [c[0].innerText.trim()], ind: 1 }); return; }
      rows.push({ k: k, v: [lab(c[0]), cfNum(c[1].innerText), cfNum(c[2].innerText), cfNum(c[3].innerText)], ind: k === 'ln' || k === 'rev' ? 1 : 0 });
    });
    // the cash and bank accounts below the statement
    var ct = document.querySelectorAll('.cf-tbl')[1];
    if (ct) {
      rows.push({ k: 'ln', v: [] });
      rows.push({ k: 'hd', v: ['Cash and bank accounts', 'At start', 'At end', 'Change'] });
      ct.querySelectorAll('tbody tr').forEach(function (tr) {
        var c = tr.querySelectorAll('td'); if (c.length < 4) return;
        rows.push({ k: tr.classList.contains('sub') ? 'sub' : 'ln', v: [lab(c[0]).replace(/\s+$/, ''), cfNum(c[1].innerText), cfNum(c[2].innerText), cfNum(c[3].innerText)], ind: tr.classList.contains('sub') ? 0 : 1 });
      });
    }
    CFX.save({ file: 'Cash_flow_' + @json($from) + '_to_' + @json($to), sheet: 'Cash flow', title: 'Cash flow statement',
      sub: @json(sys_date($from) . ' to ' . sys_date($to)) + (@json($hideRev ?? true) ? ' · cancelled & reversed entries shown as one net line' : ''),
      head: ['Account', 'Received', 'Paid', 'Net'], widths: [62, 17, 17, 17], num: 1, rows: rows });
  }
</script>
<script>
@if(empty($error))
MzSplit.create({
  el: document.getElementById('cfSplit'), key: 'cashflow', file: 'Cash_flow_comparison', dec: {{ (int) $dec }},
  title: 'Period comparison',
  sub: 'Cash received and paid per period, by section, and the cash at each period end. Click a period to open it.',
  url: function (split) { return @json(route('cash-flow-statement.split')) + '?' + new URLSearchParams({ from_date: @json($from), to_date: @json($to), split: split, rev: {{ ($hideRev ?? true) ? 1 : 0 }} }); },
  cols: [
    { k: 'open', label: 'Cash at start', total: 'first' },
    { k: 'in', label: 'Received', chart: 'bar', color: '#86c9a5', total: 'sum' },
    { k: 'out', label: 'Paid', chart: 'bar', color: '#ef9a9a', total: 'sum' },
    { k: 'operating', label: 'Operating', total: 'sum' },
    { k: 'investing', label: 'Investing', total: 'sum' },
    { k: 'financing', label: 'Financing', total: 'sum' },
    { k: 'unallocated', label: @json(($hideRev ?? true) ? 'Reversed / no group' : 'No journal group'), total: 'sum' },
    { k: 'net', label: 'Net cash flow', chart: 'line', color: '#4f46e5', total: 'sum' },
    { k: 'close', label: 'Cash at end', chart: 'line', color: '#0f2a4d', total: 'last', axis: 'right' },
  ],
  change: 'net',
  defaultView: 'chart',
  onPick: function (b) { location.href = @json(route('cash-flow-statement')) + '?' + new URLSearchParams({ from_date: b.start, to_date: b.end, rev: {{ ($hideRev ?? true) ? 1 : 0 }} }); },
  onStart: function () { document.getElementById('cfpT').innerHTML = '<tbody><tr><td class="cf-empty">Loading…</td></tr></tbody>'; },
  onLoad: function (j, split) { cfp.data = j; cfp.split = split; cfp.render(); },
  onError: function (e) { cfp.data = null; document.getElementById('cfpT').innerHTML = '<tbody><tr><td class="cf-empty" style="color:#b91c1c">' + String(e.message).replace(/</g, '&lt;') + '</td></tr></tbody>'; },
}).load();

// (2026-11-25) inflow / outflow by period (the statement with a column per period)
var cfp = (function () {
  var DEC = {{ (int) $dec }}, nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC });
  var eps = Math.pow(10, -DEC) / 2, SECS = ['Operating', 'Investing', 'Financing', ''];
  var SECL = { Operating: 'Operating activities', Investing: 'Investing activities', Financing: 'Financing activities', '': 'Other' };
  var esc = function (x) { return String(x == null ? '' : x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  var fm = function (v) { return Math.abs(v || 0) < eps ? '–' : nf.format(v); };
  var me = { data: null, split: 'month' };
  var pref = {};
  try { pref = JSON.parse(localStorage.getItem('cfp_prefs') || '{}'); } catch (e) {}
  var secEl = document.getElementById('cfpSec'), zeroEl = document.getElementById('cfpZero'), coaEl = document.getElementById('cfpCoa');
  secEl.checked = !!pref.sec; zeroEl.checked = !!pref.zero; coaEl.checked = pref.coa !== false;
  var open = {};   // group rows the user opened (key: dir|section|parent id)
  var save = function () { try { localStorage.setItem('cfp_prefs', JSON.stringify({ sec: secEl.checked, zero: zeroEl.checked, coa: coaEl.checked })); } catch (e) {} };
  secEl.addEventListener('change', function () { save(); me.render(); });
  zeroEl.addEventListener('change', function () { save(); me.render(); });
  coaEl.addEventListener('change', function () { save(); me.render(); });
  document.getElementById('cfpExp').addEventListener('click', function () {
    var keys = me.groupKeys(), allOpen = keys.length && keys.every(function (k) { return open[k]; });
    open = {}; if (!allOpen) keys.forEach(function (k) { open[k] = true; });
    me.render();
  });
  document.getElementById('cfpT').addEventListener('click', function (e) {
    var tr = e.target.closest('tr.grp'); if (!tr) return;
    open[tr.dataset.k] = !open[tr.dataset.k]; me.render();
  });

  // the rows of the table as data (also used for Excel): [kind, label, sub, cells[], total]
  me.model = function () {
    var B = me.data.buckets, L = me.data.lines || [], n = B.length, out = [];
    var zero = function () { var a = []; for (var i = 0; i < n; i++) a.push(0); return a; };
    var sumRows = function (rows) { var c = zero(), t = 0; rows.forEach(function (r) { r.c.forEach(function (v, i) { c[i] += v; }); t += r.t; }); return { c: c, t: t }; };
    var all = { 'in': 0, 'out': 0 }; L.forEach(function (r) { all[r.dir] += Math.abs(r.t); });
    var curDir = 'in';
    var small = function (it) { return zeroEl.checked && Math.abs(it.t) < 0.01 * Math.max(all[curDir], 1); };
    var tot = {};
    ['in', 'out'].forEach(function (dir) {
      var rows = L.filter(function (r) { return r.dir === dir; });
      curDir = dir;
      out.push(['hd', dir === 'in' ? 'Inflow of cash' : 'Outflow of cash']);
      // accounts, or (chart of accounts on) their parent groups with the accounts folded in; a group of one account shows the account
      var addRows = function (rs, sec) {
        var items = [];
        if (coaEl.checked) {
          var byP = {}, order = [];
          rs.forEach(function (r) { var k = r.pid || ('a' + r.id); if (!byP[k]) { byP[k] = []; order.push(k); } byP[k].push(r); });
          order.forEach(function (k) {
            var g = byP[k];
            if (g.length === 1 || !g[0].pid) { g.forEach(function (r) { items.push({ r: r, t: r.t }); }); return; }
            var st = sumRows(g);
            g.sort(function (a, b) { return b.t - a.t; });
            items.push({ g: g, name: g[0].pname, code: g[0].pcode, key: dir + '|' + sec + '|' + k, c: st.c, t: st.t });
          });
          items.sort(function (a, b) { return b.t - a.t; });
        } else rs.forEach(function (r) { items.push({ r: r, t: r.t }); });
        var shown = items.filter(function (it) { return !small(it); }), hidden = items.filter(small);
        shown.forEach(function (it) {
          if (it.r) { out.push(['ln', it.r.name, it.r.code, it.r.c, it.r.t]); return; }
          out.push(['grp', it.name, it.code, it.c, it.t, it.key, it.g.length]);
          it.g.forEach(function (r) { out.push(['ch', r.name, r.code, r.c, r.t, it.key]); });
        });
        if (hidden.length) {
          var hc = zero(), ht = 0;
          hidden.forEach(function (it) { (it.r ? it.r.c : it.c).forEach(function (v, i) { hc[i] += v; }); ht += it.t; });
          out.push(['ln', 'Other (' + hidden.length + ' small)', '', hc, ht]);
        }
      };
      if (secEl.checked) {
        SECS.forEach(function (sec) {
          var rs = rows.filter(function (r) { return (r.sec || '') === sec; });
          if (!rs.length) return;
          var st = sumRows(rs);
          out.push(['sh', SECL[sec], '', st.c, st.t]);
          addRows(rs, sec);
        });
      } else addRows(rows, '');
      tot[dir] = sumRows(rows);
      out.push(['tot', 'Total ' + (dir === 'in' ? 'inflow' : 'outflow'), '', tot[dir].c, tot[dir].t]);
    });
    var net = zero(); for (var i = 0; i < n; i++) net[i] = tot['in'].c[i] - tot.out.c[i];
    out.push(['net', 'Net cash flow (inflow − outflow)', '', net, tot['in'].t - tot.out.t]);
    out.push(['cash', 'Cash at start', '', B.map(function (b) { return b.v.open; }), B.length ? B[0].v.open : 0]);
    out.push(['cash', 'Cash at end', '', B.map(function (b) { return b.v.close; }), B.length ? B[n - 1].v.close : 0]);
    return out;
  };

  me.groupKeys = function () { return me.data ? me.model().filter(function (r) { return r[0] === 'grp'; }).map(function (r) { return r[5]; }) : []; };

  me.render = function () {
    if (!me.data) return;
    var B = me.data.buckets, h = '<thead><tr><th>' + esc(@json(sys_date($from)) + ' – ' + @json(sys_date($to))) + '</th>';
    B.forEach(function (b) { h += '<th title="' + esc(b.start + ' – ' + b.end) + '">' + esc(b.label) + (b.partial ? '*' : '') + '</th>'; });
    h += '<th>Total</th></tr></thead><tbody>';
    var span = B.length + 2;
    var model = me.model(), anyGrp = false;
    model.forEach(function (r) {
      if (r[0] === 'hd') { h += '<tr class="hd"><td colspan="' + span + '">' + esc(r[1]) + '</td></tr>'; return; }
      if (r[0] === 'ch' && !open[r[5]]) return;
      var last = r[0] === 'cash', lbl;
      if (r[0] === 'grp') {
        anyGrp = true;
        lbl = '<span class="tg"><i class="mdi mdi-chevron-right"></i></span>' + esc(r[1]) + (r[2] ? '<small>' + esc(r[2]) + '</small>' : '') + '<span class="ct">' + r[6] + ' accounts</span>';
        h += '<tr class="grp' + (open[r[5]] ? ' open' : '') + '" data-k="' + esc(r[5]) + '" title="Click to ' + (open[r[5]] ? 'close' : 'open') + ' the accounts"><td>' + lbl + '</td>';
      } else h += '<tr class="' + r[0] + '"><td>' + esc(r[1]) + (r[2] ? '<small>' + esc(r[2]) + '</small>' : '') + '</td>';
      h += ''
        + r[3].map(function (v) { return '<td class="' + (Math.abs(v) < eps ? 'z' : v < 0 ? 'neg' : '') + '">' + fm(v) + '</td>'; }).join('')
        + '<td class="tt' + (r[4] < -eps ? ' neg' : '') + '">' + (last && r[1] === 'Cash at start' ? fm(r[4]) : fm(r[4])) + '</td></tr>';
    });
    h += '</tbody>';
    document.getElementById('cfpT').innerHTML = h;
    var keys = model.filter(function (r) { return r[0] === 'grp'; }).map(function (r) { return r[5]; });
    var ex = document.getElementById('cfpExp');
    ex.style.display = anyGrp ? '' : 'none';
    var allOpen = keys.length && keys.every(function (k) { return open[k]; });
    ex.innerHTML = allOpen ? '<i class="mdi mdi-unfold-less-horizontal"></i><span>Collapse all</span>' : '<i class="mdi mdi-unfold-more-horizontal"></i><span>Expand all</span>';
  };

  document.getElementById('cfpXl').addEventListener('click', function () {
    if (!me.data) return;
    var B = me.data.buckets, round = function (v) { return Math.round((v || 0) * Math.pow(10, DEC)) / Math.pow(10, DEC); };
    var rows = [];
    me.model().forEach(function (r) {
      if (r[0] === 'hd') { rows.push({ k: 'hd', v: [r[1]] }); return; }
      var k = { ln: 'ln', grp: 'grp', ch: 'ch', sh: 'sh', tot: 'tot', net: 'net', cash: 'cash' }[r[0]] || 'ln';
      rows.push({ k: k, v: [r[1], r[2] || ''].concat(r[3].map(round), [round(r[4])]), ind: k === 'ch' ? 3 : (k === 'ln' || k === 'grp') ? 1 : 0 });
    });
    CFX.save({ file: 'Cash_flow_by_period_' + @json($from) + '_to_' + @json($to), sheet: 'By period', title: 'Cash flow by period',
      sub: @json(sys_date($from) . ' to ' . sys_date($to)), freeze: 2,
      head: ['Account', 'Code'].concat(B.map(function (b) { return b.label + (b.partial ? ' (part)' : ''); }), ['Total']),
      widths: [46, 10].concat(B.map(function () { return 15; }), [16]), num: 2, rows: rows });
  });
  return me;
})();
@endif
</script>
<script>
(function () {
  var DEC = {{ (int) $dec }}, FROM = @json($from), TO = @json($to);
  var detUrl = @json(route('cash-flow-statement.details')), vUrl = @json(route('ledger.voucher'));
  var M = document.getElementById('cfM'), B = document.getElementById('cfMB'), Q = document.getElementById('cfMQ'), SEC = document.getElementById('cfMSec');
  var V = document.getElementById('cfV'), VB = document.getElementById('cfVB');
  var data = null;
  if (!M) return;
  function f(v) { v = Number(v || 0); var s = Math.abs(v).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); return v < 0 ? '(' + s + ')' : s; }
  function e(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function open(m) { m.classList.add('on'); m.setAttribute('aria-hidden', 'false'); }
  function close(m) { m.classList.remove('on'); m.setAttribute('aria-hidden', 'true'); }
  [M, V].forEach(function (m) { m.addEventListener('click', function (ev) { if (ev.target === m || ev.target.closest('[data-close]')) close(m); }); });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') { if (V.classList.contains('on')) close(V); else close(M); } });
  function getJson(u) {
    return fetch(u, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { throw new Error('The server returned an error (' + r.status + ').'); }).then(function (j) { if (!r.ok && !j.error && !j.message) throw new Error('The server returned an error (' + r.status + ').'); return j; }); });
  }
  function filtered() {
    var q = (Q.value || '').trim().toLowerCase(), sc = SEC.value;
    return data.rows.filter(function (r) {
      if (sc && (sc === '-' ? r.section !== '' : r.section !== sc)) return false;
      return !q || (r.ref + ' ' + r.type + ' ' + r.desc + ' ' + r.account + ' ' + r.cash + ' ' + r.date).toLowerCase().indexOf(q) >= 0;
    });
  }
  function render() {
    if (!data.rows.length) { B.innerHTML = '<div class="cf-empty">No entries.</div>'; return; }
    var all = data.mode === 'all', list = filtered(), i = 0, o = 0;
    var h = '<table><thead><tr><th>Date</th><th>Reference</th><th>Type</th><th>Description</th>' + (all ? '<th>Account</th><th>Section</th>' : '') + '<th>Cash / bank</th><th class="n">Received</th><th class="n">Paid</th></tr></thead><tbody>';
    list.forEach(function (r) {
      if (r.amt > 0) i += r.amt; else o += r.amt;
      h += '<tr class="go" data-line="' + r.line + '" title="Show the voucher"><td style="white-space:nowrap">' + e(r.date) + '</td><td class="rf">' + e(r.ref || ('#' + (r.group || r.line))) + '</td><td>' + e(r.type) + '</td><td>' + e(r.desc) + (r.split ? ' <span class="sp">(' + r.split + '% of the entry)</span>' : '') + '</td>' +
        (all ? '<td>' + e(r.account || '—') + '</td><td>' + e(r.section || '—') + '</td>' : '') +
        '<td>' + e(r.cash) + '</td><td class="n pos">' + (r.amt > 0 ? f(r.amt) : '') + '</td><td class="n neg">' + (r.amt < 0 ? f(r.amt) : '') + '</td></tr>';
    });
    h += '</tbody><tfoot><tr><td colspan="' + (all ? 7 : 5) + '">' + list.length + (list.length !== data.rows.length ? ' of ' + data.rows.length : '') + ' entr' + (list.length === 1 ? 'y' : 'ies') + ' · net ' + f(i + o) + '</td><td class="n">' + f(i) + '</td><td class="n">' + f(o) + '</td></tr></tfoot></table>';
    B.innerHTML = h;
  }
  var tq; Q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(render, 120); });
  SEC.addEventListener('change', render);

  function load(acc) {
    document.getElementById('cfMT').textContent = 'Loading…'; document.getElementById('cfMS').textContent = '';
    Q.value = ''; SEC.value = ''; SEC.style.display = acc === 'all' ? '' : 'none';
    data = null; B.innerHTML = '<div class="cf-empty">Loading…</div>'; open(M);
    getJson(detUrl + '?' + new URLSearchParams({ from_date: FROM, to_date: TO, account: acc, rev: {{ ($hideRev ?? true) ? 1 : 0 }} }))
      .then(function (j) {
        if (!j.success) throw new Error(j.error || 'Could not load the entries.');
        data = j; data.mode = acc;
        document.getElementById('cfMT').textContent = j.title;
        document.getElementById('cfMS').textContent = @json(sys_date($from) . ' to ' . sys_date($to)) + ' · ' + j.count + ' entr' + (j.count === 1 ? 'y' : 'ies') + ' · received ' + f(j.in) + ' · paid ' + f(j.out) + ' · net ' + f(j.net);
        render(); Q.focus();
      })
      .catch(function (err) { document.getElementById('cfMT').textContent = 'Entries'; B.innerHTML = '<div class="cf-empty" style="color:#b91c1c">' + e(err.message) + '</div>'; });
  }
  document.querySelectorAll('#cfTable tr.dd').forEach(function (tr) { tr.addEventListener('click', function () { load(tr.getAttribute('data-acc')); }); });
  var allBtn = document.getElementById('cfAll'); if (allBtn) allBtn.addEventListener('click', function () { load('all'); });

  document.getElementById('cfMX').addEventListener('click', function () {
    if (!data) return;
    var all = data.mode === 'all', rows = [], ti = 0, to = 0;
    filtered().forEach(function (r) {
      if (r.amt > 0) ti += r.amt; else to += r.amt;
      rows.push({ k: 'ln', v: [r.date, r.ref, r.type, r.desc + (r.split ? ' (' + r.split + '% of the entry)' : '')].concat(all ? [r.account, r.section] : []).concat([r.cash, r.amt > 0 ? r.amt : null, r.amt < 0 ? r.amt : null]) });
    });
    var pad = all ? 7 : 5, tot = ['', '', '', 'Total (' + rows.length + ' entries) · net ' + f(ti + to)]; while (tot.length < pad) tot.push('');
    rows.push({ k: 'tot', v: tot.concat([ti, to]) });
    CFX.save({ file: 'Cash_flow_entries_' + FROM + '_to_' + TO, sheet: 'Entries', title: data.title,
      sub: @json(sys_date($from) . ' to ' . sys_date($to)),
      head: ['Date', 'Reference', 'Type', 'Description'].concat(all ? ['Account', 'Section'] : []).concat(['Cash / bank', 'Received', 'Paid']),
      widths: [12, 16, 18, 50].concat(all ? [30, 11] : []).concat([26, 15, 15]), num: pad, rows: rows });
  });

  B.addEventListener('click', function (ev) {
    var tr = ev.target.closest('tr.go'); if (!tr) return;
    document.getElementById('cfVT').textContent = 'Loading…'; document.getElementById('cfVS').textContent = '';
    VB.innerHTML = '<div class="cf-empty">Loading…</div>'; open(V);
    getJson(vUrl + '?line=' + tr.getAttribute('data-line'))
      .then(function (j) {
        if (j.error || !j.lines) throw new Error(j.message || 'Could not load the voucher.');
        document.getElementById('cfVT').textContent = j.reference || ('Voucher ' + (j.group_no || ''));
        document.getElementById('cfVS').textContent = (j.types || []).join(', ') + (j.dates && j.dates.length ? ' · ' + j.dates.join(', ') : '') + ' · ' + j.by;
        var h = '<table><thead><tr><th>Date</th><th>Account</th><th>Description</th><th class="n">Debit</th><th class="n">Credit</th></tr></thead><tbody>';
        j.lines.forEach(function (l) {
          h += '<tr><td style="white-space:nowrap">' + e(l.date) + '</td><td>' + e(l.account) + (l.path ? '<div class="sp">' + e(l.path) + '</div>' : '') + '</td><td>' + e(l.description) + '</td><td class="n">' + (l.dr ? f(l.dr) : '') + '</td><td class="n">' + (l.cr ? f(l.cr) : '') + '</td></tr>';
        });
        h += '</tbody><tfoot><tr><td colspan="3">' + (j.balanced ? 'Balanced' : '<span style="color:#b91c1c">Not balanced</span>') + '</td><td class="n">' + f(j.dr) + '</td><td class="n">' + f(j.cr) + '</td></tr></tfoot></table>';
        VB.innerHTML = h;
      })
      .catch(function (err) { document.getElementById('cfVT').textContent = 'Voucher'; VB.innerHTML = '<div class="cf-empty" style="color:#b91c1c">' + e(err.message) + '</div>'; });
  });
})();
</script>
@endsection
