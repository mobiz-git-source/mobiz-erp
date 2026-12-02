@extends('layouts.layout')
@section('content')
{{-- (2026-12-02) fund flow statement (working capital basis), worked out automatically (FundFlowController@index).
     Funds = current assets and current liabilities, as on the balance sheet; nothing to set up. --}}
@include('partials.mz-style')
@php
  $dec = $currencyDecimals ?? 2;
  $eps = 0.5 / (10 ** max($dec, 2));
  $m = fn ($v) => abs((float) $v) < $eps ? '–' : (($v < 0 ? '(' : '') . number_format(abs((float) $v), $dec) . ($v < 0 ? ')' : ''));
  $acc = fn ($r) => ($r['code'] ? '<span class="code">' . e($r['code']) . '</span>' : '') . e($r['name']);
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
  .cf-pre { display:flex; gap:6px; flex-wrap:wrap; align-items:flex-end; }
  .cf-pre a { height:34px; display:inline-flex; align-items:center; padding:0 10px; border:1px solid var(--line); border-radius:8px; font-size:.76rem; font-weight:600; color:#374151; text-decoration:none; background:#fff; }
  .cf-pre a:hover { border-color:#c7d2fe; color:#3730a3; }
  .ff-two { display:grid; grid-template-columns:1fr; gap:0; }
  .cf-tbl .grp td { font-weight:700; color:#1f2937; }
  .cf-tbl .grp td:first-child { padding-left:16px; }
  .cf-tbl .acc2 td:first-child { padding-left:34px; color:#4b5563; }
  .cf-tbl .acc2 td { color:#4b5563; font-size:.8rem; }
  .cf-tbl a.go-ffo { color:inherit; text-decoration:none; border-bottom:1px dashed #a5b4fc; }
  .cf-tbl .inc { color:#047857; } .cf-tbl .dec { color:#b91c1c; }
  .ff-sec { margin:4px 16px 14px; border:1px solid var(--line); border-radius:12px; overflow:hidden; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Fund flow statement</h1><p>{{ sys_date($from) }} to {{ sys_date($to) }} · where working capital came from and where it went</p></div>
      </div>

      <div class="mz-card">
        <form method="GET" action="{{ route('fund-flow-statement') }}" class="cf-bar">
          <div><label for="from_date">From</label><input type="date" id="from_date" name="from_date" value="{{ $from }}" required></div>
          <div><label for="to_date">To</label><input type="date" id="to_date" name="to_date" value="{{ $to }}" required></div>
          <button type="submit" class="go">Show</button>
          <input type="hidden" name="rev" id="cfRev" value="{{ $hideRev ? 1 : 0 }}">
          <label class="cf-sw" title="A cancelled document posts an entry and its reversal. Hidden, they are shown as one net line instead (zero when both are in the period).">
            <input type="checkbox" id="cfRevCb" {{ $hideRev ? 'checked' : '' }} onchange="document.getElementById('cfRev').value = this.checked ? 1 : 0; this.form.submit();">
            <span class="tr"></span> Hide cancelled &amp; reversed
          </label>
          @php
            $pr = fn ($f, $t) => route('fund-flow-statement') . '?' . http_build_query(['from_date' => $f, 'to_date' => $t, 'rev' => $hideRev ? 1 : 0]);
            $today = \Carbon\Carbon::today();
          @endphp
          <div class="cf-pre">
            <a href="{{ $pr($today->copy()->startOfMonth()->toDateString(), $today->toDateString()) }}">This month</a>
            <a href="{{ $pr($today->copy()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(), $today->toDateString()) }}">Last 3 months</a>
            <a href="{{ $pr($today->copy()->subMonthsNoOverflow(5)->startOfMonth()->toDateString(), $today->toDateString()) }}">Last 6 months</a>
            <a href="{{ $pr($today->copy()->subMonthsNoOverflow(11)->startOfMonth()->toDateString(), $today->toDateString()) }}">Last 12 months</a>
            <a href="{{ $pr($today->copy()->startOfYear()->toDateString(), $today->toDateString()) }}">This year</a>
          </div>
          <span style="margin-left:auto;display:inline-flex;gap:8px;align-self:center">
            @if(\App\Http\Middleware\MenuAccess::can('cash-flow-statement'))
              <a class="cf-chip" href="{{ route('cash-flow-statement', ['from_date' => $from, 'to_date' => $to, 'rev' => $hideRev ? 1 : 0]) }}" style="text-decoration:none"><i class="mdi mdi-cash-multiple"></i> Cash flow</a>
            @endif
            @if(empty($error))<button type="button" class="cf-chip" id="cfAll"><i class="mdi mdi-format-list-bulleted"></i> All entries</button><button type="button" class="cf-chip" onclick="ffExcel()"><i class="mdi mdi-file-excel-outline"></i> Excel</button>@endif
          </span>
        </form>

        @if(!empty($error))
          <div class="cf-diff">{{ $error }}</div>
        @else
          <div class="cf-tiles">
            <div class="cf-tile"><span>Working capital at start</span><b>{{ $m($wcOpen) }}</b></div>
            <div class="cf-tile"><span>{{ $ffo < 0 ? 'Funds lost in operations' : 'Funds from operations' }}</span><b>{{ $m($ffo) }}</b></div>
            <div class="cf-tile"><span>Total sources</span><b>{{ $m($totSrc) }}</b></div>
            <div class="cf-tile"><span>Total applications</span><b>{{ $m($totApp) }}</b></div>
            <div class="cf-tile hi"><span>Working capital at end</span><b>{{ $m($wcClose) }}</b></div>
          </div>

          {{-- (2026-12-02) weekly / monthly / quarterly / half-yearly / yearly comparison --}}
          @include('partials.period-split')
          <div style="padding:0 16px"><div id="ffSplit"></div></div>

          @if(abs($difference) >= $eps)
            <div class="cf-diff">Working capital at start + net increase does not equal working capital at end: difference {{ $m($difference) }}. Some entries may be dated in a format the report cannot read, or an account changed between current and non-current during the period.</div>
          @endif

          <div class="cf-h">Sources and applications of funds</div>
          <div class="table-responsive">
            <table class="cf-tbl" id="ffMain">
              <thead><tr><th>Particulars</th><th class="n">Amount</th></tr></thead>
              <tbody>
                @foreach([['Sources of funds', $src, 'Total sources', $totSrc], ['Applications of funds', $app, 'Total applications', $totApp]] as [$head, $list, $tl, $tv])
                  <tr class="sec"><td colspan="2">{{ $head }}</td></tr>
                  @forelse($list as $g)
                    @if($g['key'] === 'ffo')
                      <tr class="grp"><td><a class="go-ffo" href="#ffOps">{{ $g['title'] }}</a></td><td class="n">{{ $m($g['total']) }}</td></tr>
                    @elseif(!$g['rows'])
                      <tr class="grp dd{{ $g['key'] === 'reversed' ? ' rev' : '' }}" data-acc="{{ $g['key'] }}" title="Show the entries"><td>{{ $g['title'] }}</td><td class="n">{{ $m($g['total']) }}</td></tr>
                    @else
                      <tr class="grp"><td>{{ $g['title'] }}</td><td class="n">{{ $m($g['total']) }}</td></tr>
                      @foreach($g['rows'] as $r)
                        <tr class="acc2 dd" data-acc="{{ $r['id'] }}" title="Show the entries"><td>{!! $acc($r) !!}</td><td class="n">{{ $m($r['amount']) }}</td></tr>
                      @endforeach
                    @endif
                  @empty
                    <tr class="acc"><td colspan="2" style="color:var(--muted)">None in this period.</td></tr>
                  @endforelse
                  <tr class="sub"><td>{{ $tl }}</td><td class="n">{{ $m($tv) }}</td></tr>
                @endforeach
                <tr class="grand"><td>Net {{ $netIncrease < 0 ? 'decrease' : 'increase' }} in working capital</td><td class="n">{{ $m($netIncrease) }}</td></tr>
              </tbody>
            </table>
          </div>

          <div class="cf-h" id="ffOps">Funds from operations</div>
          <div class="table-responsive">
            <table class="cf-tbl" id="ffOpsT">
              <thead><tr><th>Particulars</th><th class="n">Amount</th></tr></thead>
              <tbody>
                <tr class="grp"><td>Net profit for the period (as on the profit and loss)</td><td class="n">{{ $m($netProfit) }}</td></tr>
                <tr class="sec"><td colspan="2">Items not involving working capital<small>added back (+) or taken out (–): depreciation, write-offs, provisions on long-term accounts, gains / losses on assets</small></td></tr>
                @forelse($adjust as $a)
                  <tr class="acc2"><td><a class="cf-lg" href="{{ route('ledger.index', ['account' => $a['id'], 'from' => $from, 'to' => $to]) }}" target="_blank" title="Open the ledger">{!! $acc($a) !!} <i class="mdi mdi-open-in-new"></i></a> <small style="color:var(--muted)">{{ $a['section'] }}</small></td><td class="n">{{ $m($a['amount']) }}</td></tr>
                @empty
                  <tr class="acc2"><td colspan="2" style="color:var(--muted)">None: every income and expense in the period moved working capital.</td></tr>
                @endforelse
                <tr class="sub"><td>{{ $ffo < 0 ? 'Funds lost in operations' : 'Funds from operations' }}</td><td class="n">{{ $m($ffo) }}</td></tr>
                <tr class="sec"><td colspan="2">By section of the profit and loss<small>the income and expenses that moved working capital; click a line for its entries</small></td></tr>
                @foreach($opsBy as $lbl => $o)
                  <tr class="grp"><td>{{ $lbl }}</td><td class="n">{{ $m($o['net']) }}</td></tr>
                  @foreach($o['rows'] as $r)
                    <tr class="acc2 dd" data-acc="{{ $r['id'] }}" title="Show the entries"><td>{!! $acc($r) !!}</td><td class="n">{{ $m($r['net']) }}</td></tr>
                  @endforeach
                @endforeach
                <tr class="tot"><td>{{ $ffo < 0 ? 'Funds lost in operations' : 'Funds from operations' }}</td><td class="n">{{ $m($ffo) }}</td></tr>
              </tbody>
            </table>
          </div>

          <div class="cf-h">Schedule of changes in working capital</div>
          <div class="table-responsive">
            <table class="cf-tbl" id="ffWc">
              <thead><tr><th>Account</th><th class="n">At start</th><th class="n">At end</th><th class="n">Increase in WC</th><th class="n">Decrease in WC</th></tr></thead>
              <tbody>
                @foreach(['current_assets' => 'Current assets', 'current_liabilities' => 'Current liabilities'] as $st => $lbl)
                  @php $L = $wc[$st]; $o = array_sum(array_column($L, 'open')); $c = array_sum(array_column($L, 'close')); $inc = array_sum(array_map(fn ($r) => max($r['effect'], 0), $L)); $decr = array_sum(array_map(fn ($r) => -min($r['effect'], 0), $L)); @endphp
                  <tr class="sec"><td colspan="5">{{ $lbl }}<small>{{ $st === 'current_liabilities' ? 'credit balances; a rise lowers working capital' : 'debit balances; a rise adds to working capital' }}</small></td></tr>
                  @forelse($L as $r)
                    <tr class="acc"><td><a class="cf-lg" href="{{ route('ledger.index', ['account' => $r['id'], 'from' => $from, 'to' => $to]) }}" target="_blank" title="Open the ledger">{!! $acc($r) !!} <i class="mdi mdi-open-in-new"></i></a></td>
                      <td class="n">{{ $m($r['open']) }}</td><td class="n">{{ $m($r['close']) }}</td>
                      <td class="n inc">{{ $r['effect'] > 0 ? $m($r['effect']) : '' }}</td><td class="n dec">{{ $r['effect'] < 0 ? $m(-$r['effect']) : '' }}</td></tr>
                  @empty
                    <tr class="acc"><td colspan="5" style="color:var(--muted)">No balances.</td></tr>
                  @endforelse
                  <tr class="sub"><td>Total {{ strtolower($lbl) }}</td><td class="n">{{ $m($o) }}</td><td class="n">{{ $m($c) }}</td><td class="n">{{ $m($inc) }}</td><td class="n">{{ $m($decr) }}</td></tr>
                @endforeach
                <tr class="tot"><td>Working capital (current assets – current liabilities)</td><td class="n">{{ $m($wcOpen) }}</td><td class="n">{{ $m($wcClose) }}</td><td class="n">{{ $wcChange > 0 ? $m($wcChange) : '' }}</td><td class="n">{{ $wcChange < 0 ? $m(-$wcChange) : '' }}</td></tr>
                <tr class="grand"><td>Net {{ $wcChange < 0 ? 'decrease' : 'increase' }} in working capital</td><td class="n"></td><td class="n"></td><td class="n" colspan="2">{{ $m($wcChange) }}</td></tr>
              </tbody>
            </table>
          </div>

          <div class="cf-note">
            How it is worked out: working capital is every Current asset and Current liability on the balance sheet ({{ number_format($wcCount) }} accounts, cash and bank included).
            Every entry that changes it is split over the accounts on its other side: income and expenses make the funds from operations; non-current assets,
            long-term liabilities and equity are the other sources and applications. Entries only between working capital accounts (a customer paying, stock bought on credit,
            cash to bank) do not change it and are left out; entries with no working capital account at all (depreciation, write-offs) are the items not involving working capital.
            {{ number_format($journals) }} entries changed working capital in this period; {{ number_format($transfers) }} moved money only between working capital accounts.
            Accounts are filed as on the balance sheet: change an account's section there (or its group in the chart of accounts) to move it.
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
        <select id="cfMSec" style="display:none"><option value="">All sections</option><option>Operations</option><option>Non-current assets</option><option>Long-term loans</option><option>Capital</option><option>Other</option><option value="-">No journal group</option></select>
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
@if(empty($error))
<script>
MzSplit.create({
  el: document.getElementById('ffSplit'), key: 'fundflow', file: 'Fund_flow_comparison', dec: {{ (int) $dec }},
  title: 'Period comparison',
  sub: 'Where working capital came from and went, per period, and the working capital at each period end. Click a period to open it.',
  url: function (split) { return @json(route('fund-flow-statement.split')) + '?' + new URLSearchParams({ from_date: @json($from), to_date: @json($to), split: split, rev: {{ $hideRev ? 1 : 0 }} }); },
  cols: [
    { k: 'open', label: 'Working capital at start', total: 'first' },
    { k: 'ffo', label: 'From operations', chart: 'bar', color: '#86c9a5', total: 'sum' },
    { k: 'assets', label: 'Non-current assets', total: 'sum' },
    { k: 'loans', label: 'Long-term loans', total: 'sum' },
    { k: 'capital', label: 'Capital', total: 'sum' },
    { k: 'other', label: @json($hideRev ? 'Other / reversed' : 'Other'), total: 'sum' },
    { k: 'net', label: 'Net increase', chart: 'line', color: '#4f46e5', total: 'sum' },
    { k: 'close', label: 'Working capital at end', chart: 'line', color: '#0f2a4d', total: 'last', axis: 'right' },
  ],
  change: 'net',
  defaultView: 'chart',
  onPick: function (b) { location.href = @json(route('fund-flow-statement')) + '?' + new URLSearchParams({ from_date: b.start, to_date: b.end, rev: {{ $hideRev ? 1 : 0 }} }); },
}).load();
</script>
@endif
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


  // the three tables, one after the other, in one sheet
  function ffExcel() {
    var rows = [];
    var lab = function (td) { var c = td.querySelector('.code'), x = td.innerText.replace(/\s+$/, '').trim(); return c ? x.replace(c.innerText.trim(), '').trim() + '  (' + c.innerText.trim() + ')' : x; };
    var take = function (id, title, cols) {
      var t = document.getElementById(id); if (!t) return;
      if (rows.length) rows.push({ k: 'ln', v: [] });
      rows.push({ k: 'hd', v: [title].concat(cols) });
      t.querySelectorAll('tbody tr').forEach(function (tr) {
        var c = tr.querySelectorAll('td');
        if (tr.classList.contains('sec')) { rows.push({ k: 'sh', v: [c[0].childNodes[0].textContent.trim()] }); return; }
        if (c.length === 1) { rows.push({ k: 'ln', v: [c[0].innerText.trim()], ind: 1 }); return; }
        var k = tr.classList.contains('grand') ? 'grand' : tr.classList.contains('tot') ? 'tot' : tr.classList.contains('sub') ? 'sub' : tr.classList.contains('grp') ? 'grp' : tr.classList.contains('rev') ? 'rev' : 'ln';
        var v = [lab(c[0])];
        for (var i = 1; i < c.length; i++) { v.push(cfNum(c[i].innerText)); var cs = +(c[i].getAttribute('colspan') || 1); for (var j = 1; j < cs; j++) v.push(null); }
        rows.push({ k: k, v: v, ind: k === 'ln' || k === 'rev' ? 2 : (k === 'grp' ? 1 : 0) });
      });
    };
    take('ffMain', 'Sources and applications of funds', ['Amount']);
    take('ffOpsT', 'Funds from operations', ['Amount']);
    take('ffWc', 'Schedule of changes in working capital', ['At start', 'At end', 'Increase in WC', 'Decrease in WC']);
    CFX.save({ file: 'Fund_flow_' + @json($from) + '_to_' + @json($to), sheet: 'Fund flow', title: 'Fund flow statement',
      sub: @json(sys_date($from) . ' to ' . sys_date($to)) + (@json($hideRev) ? ' · cancelled & reversed entries shown as one net line' : ''),
      head: ['Particulars', 'Amount', '', '', ''], widths: [62, 17, 17, 17, 17], num: 1, rows: rows });
  }
</script>
<script>
(function () {
  var DEC = {{ (int) $dec }}, FROM = @json($from), TO = @json($to);
  var detUrl = @json(route('fund-flow-statement.details')), vUrl = @json(route('ledger.voucher'));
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
      return !q || (r.ref + ' ' + r.type + ' ' + r.desc + ' ' + r.account + ' ' + r.fund + ' ' + r.date).toLowerCase().indexOf(q) >= 0;
    });
  }
  function render() {
    if (!data.rows.length) { B.innerHTML = '<div class="cf-empty">No entries.</div>'; return; }
    var all = data.mode === 'all', list = filtered(), i = 0, o = 0;
    var h = '<table><thead><tr><th>Date</th><th>Reference</th><th>Type</th><th>Description</th>' + (all ? '<th>Account</th><th>Section</th>' : '') + '<th>Working capital accounts</th><th class="n">Funds in</th><th class="n">Funds out</th></tr></thead><tbody>';
    list.forEach(function (r) {
      if (r.amt > 0) i += r.amt; else o += r.amt;
      h += '<tr class="go" data-line="' + r.line + '" title="Show the voucher"><td style="white-space:nowrap">' + e(r.date) + '</td><td class="rf">' + e(r.ref || ('#' + (r.group || r.line))) + '</td><td>' + e(r.type) + '</td><td>' + e(r.desc) + (r.split ? ' <span class="sp">(' + r.split + '% of the entry)</span>' : '') + '</td>' +
        (all ? '<td>' + e(r.account || '—') + '</td><td>' + e(r.section || '—') + '</td>' : '') +
        '<td>' + e(r.fund) + '</td><td class="n pos">' + (r.amt > 0 ? f(r.amt) : '') + '</td><td class="n neg">' + (r.amt < 0 ? f(r.amt) : '') + '</td></tr>';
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
        document.getElementById('cfMS').textContent = @json(sys_date($from) . ' to ' . sys_date($to)) + ' · ' + j.count + ' entr' + (j.count === 1 ? 'y' : 'ies') + ' · funds in ' + f(j.in) + ' · funds out ' + f(j.out) + ' · net ' + f(j.net);
        render(); Q.focus();
      })
      .catch(function (err) { document.getElementById('cfMT').textContent = 'Entries'; B.innerHTML = '<div class="cf-empty" style="color:#b91c1c">' + e(err.message) + '</div>'; });
  }
  document.querySelectorAll('.cf-tbl tr.dd').forEach(function (tr) { tr.addEventListener('click', function () { load(tr.getAttribute('data-acc')); }); });
  var allBtn = document.getElementById('cfAll'); if (allBtn) allBtn.addEventListener('click', function () { load('all'); });

  document.getElementById('cfMX').addEventListener('click', function () {
    if (!data) return;
    var all = data.mode === 'all', rows = [], ti = 0, to = 0;
    filtered().forEach(function (r) {
      if (r.amt > 0) ti += r.amt; else to += r.amt;
      rows.push({ k: 'ln', v: [r.date, r.ref, r.type, r.desc + (r.split ? ' (' + r.split + '% of the entry)' : '')].concat(all ? [r.account, r.section] : []).concat([r.fund, r.amt > 0 ? r.amt : null, r.amt < 0 ? r.amt : null]) });
    });
    var pad = all ? 7 : 5, tot = ['', '', '', 'Total (' + rows.length + ' entries) · net ' + f(ti + to)]; while (tot.length < pad) tot.push('');
    rows.push({ k: 'tot', v: tot.concat([ti, to]) });
    CFX.save({ file: 'Fund_flow_entries_' + FROM + '_to_' + TO, sheet: 'Entries', title: data.title,
      sub: @json(sys_date($from) . ' to ' . sys_date($to)),
      head: ['Date', 'Reference', 'Type', 'Description'].concat(all ? ['Account', 'Section'] : []).concat(['Working capital accounts', 'Funds in', 'Funds out']),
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
