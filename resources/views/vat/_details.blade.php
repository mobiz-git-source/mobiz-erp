{{--
  (2026-11-15) Shared modern page for VAT sales details and VAT purchase details.
  Params: $mode = 'sales' | 'purchase'; plus the controller's $data, $from, $to, $summary, $currencyDecimals.
  Rows open a pop-up with the document lines (vat/doc-lines), the journal and the print.
--}}
@php
  $isSales  = $mode === 'sales';
  $dec      = (int) ($currencyDecimals ?? 2);
  $docWord  = $isSales ? 'Sale' : 'Purchase';
  $fmt      = fn ($v) => number_format((float) $v, $dec);
  $main     = $data->where('type', '!=', 'RETURN');
  $rets     = $data->where('type', 'RETURN');
  $pageUrl  = url($isSales ? '/vat/sales-details' : '/vat/purchase-details');
  $fromC    = \Carbon\Carbon::parse($from);
  $periods  = [
    'This month'   => [now()->startOfMonth(), now()],
    'Last month'   => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
    'This quarter' => [now()->firstOfQuarter(), now()],
    'Last quarter' => [now()->subQuarterNoOverflow()->firstOfQuarter(), now()->subQuarterNoOverflow()->lastOfQuarter()],
  ];
@endphp
@include('partials.mz-style')
<style>
  .vd .fc { width:100%; height:38px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; color:inherit; }
  .vd .fc:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .vd label.fl { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin-bottom:4px; }
  .vd-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:12px; margin-bottom:14px; }
  .vd-k { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 16px; }
  .vd-k span { display:block; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .vd-k b { display:block; font-size:1.3rem; font-weight:800; margin-top:2px; font-variant-numeric:tabular-nums; }
  .vd-k small { display:block; font-size:.72rem; color:var(--muted); margin-top:2px; font-variant-numeric:tabular-nums; }
  .vd-k.ok b { color:#047857; } .vd-k.bad b { color:#b91c1c; } .vd-k.acc b { color:var(--accent); }
  .vd-bar { display:flex; flex-wrap:wrap; gap:10px; padding:14px 16px; border-bottom:1px solid var(--line); align-items:flex-end; }
  .vd-bar > div { min-width:150px; }
  .vd-bar .vd-apply { height:38px; display:inline-flex; align-items:center; gap:4px; padding:0 16px; }
  .vd-bar .grow { flex:1; min-width:220px; }
  .vd-chips { display:flex; gap:6px; flex-wrap:wrap; }
  .vd-chip { border:1px solid var(--line); background:#fff; border-radius:999px; padding:6px 14px; font-size:.76rem; font-weight:800; color:var(--muted); cursor:pointer; }
  .vd-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .vd-chip.warn.on { background:#b45309; border-color:#b45309; }
  .vd-per { display:flex; gap:6px; flex-wrap:wrap; padding:0 16px 12px; border-bottom:1px solid var(--line); }
  .vd-per a { font-size:.74rem; font-weight:700; color:var(--muted); text-decoration:none; border:1px dashed var(--line); border-radius:8px; padding:4px 10px; }
  .vd-per a:hover { color:var(--accent); border-color:var(--accent); }
  .vd-tbl { width:100%; border-collapse:separate; border-spacing:0; font-size:.82rem; }
  .vd-tbl th { position:sticky; top:0; z-index:2; background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px; border-bottom:1px solid var(--line); text-align:left; white-space:nowrap; }
  .vd-tbl th.n, .vd-tbl td.n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .vd-tbl td { padding:9px 10px; border-bottom:1px solid #f1f3f8; vertical-align:top; }
  .vd-tbl tbody tr { cursor:pointer; }
  .vd-tbl tbody tr:hover td { background:#fafbff; }
  .vd-tbl tbody tr.ret td.n { color:#b91c1c; }
  .vd-tbl tbody tr.odd-vat td.pct { color:#b45309; font-weight:800; }
  .vd-tbl .no { font-weight:800; color:var(--accent); }
  .vd-tbl .sub { display:block; font-size:.72rem; color:var(--muted); }
  .vd-tbl .nar { min-width:180px; max-width:320px; white-space:normal; word-break:break-word; color:#374151; font-size:.78rem; }
  .vd-tbl .nar:empty::before { content:'–'; color:#cbd5e1; }
  .vd-tbl tfoot td { font-weight:800; background:#f8f9fc; border-top:1.5px solid var(--line); position:sticky; bottom:0; }
  .vd-pill { all:unset; display:inline-block; white-space:nowrap; padding:2px 10px; border-radius:999px; font-size:.68rem; font-weight:800; }
  .vd-pill.vd-sale { background:#ecfdf5; color:#047857; } .vd-pill.vd-ret { background:#fef2f2; color:#b91c1c; }
  .vd-eye { width:30px; height:30px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; color:#475569; background:#fff; }
  .vd-tbl tbody tr:hover .vd-eye { border-color:var(--accent); color:var(--accent); }
  .vd-foot { display:flex; gap:10px; align-items:center; padding:10px 16px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  /* pop-up */
  .vdd-back { display:none; position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:1060; }
  .vdd { background:#fff; width:min(1000px, 95vw); max-height:86vh; overflow:auto; margin:5vh auto; border-radius:14px; box-shadow:0 20px 50px rgba(15,23,42,.3); }
  .vdd-h { display:flex; align-items:center; gap:10px; padding:14px 18px; border-bottom:1px solid var(--line); position:sticky; top:0; background:#fff; z-index:1; }
  .vdd-h b { font-size:1rem; } .vdd-h .sub { color:var(--muted); font-size:.78rem; }
  .vdd-h .r { margin-left:auto; display:flex; gap:6px; }
  .vdd-nar { padding:10px 18px 0; font-size:.8rem; color:#374151; }
  .vdd-nar:empty { display:none; }
  .vdd-k { display:grid; grid-template-columns:repeat(3, 1fr); gap:10px; padding:12px 18px; }
  .vdd-k div { border:1px solid var(--line); border-radius:10px; padding:8px 12px; background:#f8fafc; }
  .vdd-k span { display:block; font-size:.62rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .vdd-k b { font-size:1rem; font-variant-numeric:tabular-nums; }
  .vdd-tabs { display:flex; gap:4px; padding:0 18px; border-bottom:1px solid var(--line); }
  .vdd-tabs button { border:0; background:none; padding:8px 12px; font-weight:800; font-size:.78rem; color:var(--muted); border-bottom:2px solid transparent; cursor:pointer; }
  .vdd-tabs button.on { color:var(--accent); border-bottom-color:var(--accent); }
  .vdd-b { padding:12px 18px 18px; font-size:.8rem; }
  .vdd-b table { width:100%; border-collapse:collapse; font-size:.78rem; }
  .vdd-b th { text-align:left; font-size:var(--mz-th-size); text-transform:uppercase; letter-spacing:.04em; color:var(--mz-th-color); padding:7px 6px; border-bottom:1.5px solid var(--line); background:#f8fafc; }
  .vdd-b td { padding:6px; border-bottom:1px solid #eef0f4; vertical-align:top; }
  .vdd-b .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  .vdd-b tfoot td { font-weight:800; border-top:1.5px solid var(--line); }
  .vdd-b .note { color:var(--muted); font-size:.72rem; }
  .vdd-b .err { color:#b91c1c; font-weight:700; }
  .vdd-chk { margin-top:8px; font-weight:700; }
  .vdd-chk.ok { color:#047857; } .vdd-chk.bad { color:#b91c1c; }
  @media (max-width: 1200px) { .vd-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz vd">
      <div class="mz-hero">
        <div>
          <h1>VAT {{ $isSales ? 'sales' : 'purchase' }} details</h1>
          <p>{{ sys_date($from) }} – {{ sys_date($to) }} · {{ $isSales ? 'output VAT on sales and sales returns' : 'input VAT on purchases and purchase returns' }} · click a row to check the invoice</p>
        </div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="vdXls"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
          @include('partials.back-link', ['url' => url('/vat/summary?from=' . $from . '&to=' . $to)])
        </div>
      </div>

      <div class="vd-kpis">
        <div class="vd-k acc"><span>{{ $isSales ? 'Sales' : 'Purchases' }} · {{ $main->count() }}</span><b>{{ $fmt($main->sum('vat')) }}</b><small>VAT on taxable {{ $fmt($main->sum('taxable')) }}</small></div>
        <div class="vd-k bad"><span>Returns · {{ $rets->count() }}</span><b>{{ $fmt($rets->sum('vat')) }}</b><small>VAT on taxable {{ $fmt($rets->sum('taxable')) }}</small></div>
        <div class="vd-k"><span>Net taxable</span><b>{{ $fmt($summary['total_taxable']) }}</b><small>Total incl. VAT {{ $fmt($summary['total_grand']) }}</small></div>
        <div class="vd-k ok"><span>Net {{ $isSales ? 'output' : 'input' }} VAT</span><b>{{ $fmt($summary['total_vat']) }}</b>
          @php $exp = round($summary['total_taxable'] * 0.05, $dec); @endphp
          <small>5% of taxable {{ $fmt($exp) }} · diff {{ $fmt($summary['total_vat'] - $exp) }}</small></div>
        <div class="vd-k"><span>Effective rate</span><b>{{ $summary['total_taxable'] != 0 ? number_format($summary['total_vat'] / $summary['total_taxable'] * 100, 2) : '0.00' }}%</b><small>Zero / non-5% docs: <b style="display:inline;font-size:inherit" id="kOdd">–</b></small></div>
      </div>

      <div class="mz-card" style="overflow:hidden">
        <form class="vd-bar" method="GET" action="{{ $pageUrl }}">
          <div><label class="fl">From</label><input type="date" class="fc" name="from" value="{{ $from }}" required></div>
          <div><label class="fl">To</label><input type="date" class="fc" name="to" value="{{ $to }}" required></div>
          <div style="min-width:0"><button class="mz-btn vd-apply" type="submit"><i class="mdi mdi-filter-outline"></i> Apply</button></div>
          <div class="grow"><label class="fl">Search</label><input class="fc" id="vdQ" placeholder="Invoice no., party, TRN, narration…"></div>
          <div style="min-width:0"><label class="fl">Show</label>
            <div class="vd-chips">
              <button type="button" class="vd-chip on" data-f="">All</button>
              <button type="button" class="vd-chip" data-f="main">{{ $isSales ? 'Sales' : 'Purchases' }}</button>
              <button type="button" class="vd-chip" data-f="ret">Returns</button>
              <button type="button" class="vd-chip warn" data-f="odd" title="VAT is not 5% of the taxable value">Not 5%</button>
            </div>
          </div>
        </form>
        <div class="vd-per">
          @foreach($periods as $lbl => [$pf, $pt])
            <a href="{{ $pageUrl }}?from={{ $pf->toDateString() }}&to={{ $pt->toDateString() }}">{{ $lbl }}</a>
          @endforeach
        </div>

        <div class="mz-scroll" style="max-height:calc(100vh - 360px); overflow:auto">
          <table class="vd-tbl" id="vdTbl">
            <thead><tr>
              <th>Date</th><th>Document</th><th>{{ $isSales ? 'Customer' : 'Supplier' }} / TRN</th><th>Narration</th><th>Type</th>
              <th class="n">Taxable</th><th class="n">VAT</th><th class="n">Total</th><th class="n">VAT %</th><th></th>
            </tr></thead>
            <tbody>
              @forelse($data as $row)
                @php
                  $ret  = $row->type === 'RETURN';
                  $pct  = (float) $row->taxable != 0 ? $row->vat / $row->taxable * 100 : 0;
                  $odd  = abs($pct - 5) > 0.05;
                  $kind = $isSales ? ($ret ? 'sale_return' : 'sale') : ($ret ? 'purchase_return' : 'purchase');
                @endphp
                <tr class="{{ $ret ? 'ret' : 'main' }} {{ $odd ? 'odd-vat' : '' }}"
                    data-kind="{{ $kind }}" data-id="{{ $row->doc_id }}" data-no="{{ $row->invoice_no }}"
                    data-label="{{ $ret ? $docWord . ' return' : ($isSales ? 'Sales invoice' : 'Purchase') }} · {{ $row->party }}"
                    data-taxable="{{ (float) $row->taxable }}" data-vat="{{ (float) $row->vat }}" data-total="{{ (float) $row->grand_total }}">
                  <td style="white-space:nowrap">{{ sys_date($row->in_date) }}</td>
                  <td><span class="no">{{ $row->invoice_no }}</span>
                    @if(!$isSales && !empty($row->supplier_ref))<span class="sub">Supp. inv {{ $row->supplier_ref }}</span>@endif</td>
                  <td>{{ $row->party ?? '–' }}<span class="sub">{{ $row->trn ? 'TRN ' . $row->trn : 'No TRN' }}</span></td>
                  <td class="nar">{{ trim((string) ($row->narration ?? '')) }}</td>
                  <td><span class="vd-pill {{ $ret ? 'vd-ret' : 'vd-sale' }}">{{ $ret ? 'Return' : $docWord }}</span></td>
                  <td class="n">{{ $fmt($row->taxable) }}</td>
                  <td class="n">{{ $fmt($row->vat) }}</td>
                  <td class="n">{{ $fmt($row->grand_total) }}</td>
                  <td class="n pct">{{ number_format($pct, 2) }}%</td>
                  <td><span class="vd-eye" title="Check the invoice"><i class="mdi mdi-eye-outline"></i></span></td>
                </tr>
              @empty
                <tr class="empty"><td colspan="10"><div class="mz-empty">No {{ $isSales ? 'sales' : 'purchases' }} or returns between {{ sys_date($from) }} and {{ sys_date($to) }}.</div></td></tr>
              @endforelse
            </tbody>
            <tfoot><tr>
              <td colspan="5">Total · <span id="fCnt">{{ $data->count() }}</span> documents</td>
              <td class="n" id="fTax">{{ $fmt($summary['total_taxable']) }}</td>
              <td class="n" id="fVat">{{ $fmt($summary['total_vat']) }}</td>
              <td class="n" id="fTot">{{ $fmt($summary['total_grand']) }}</td>
              <td class="n" id="fPct"></td><td></td>
            </tr></tfoot>
          </table>
        </div>
        <div class="vd-foot"><i class="mdi mdi-information-outline"></i> Taxable = total after invoice discount, less VAT and round off. Returns are shown negative. Rows in amber VAT % are not at 5%.</div>
      </div>
    </div>
  </div>
</div>

<div class="vdd-back" id="vddBack"><div class="vdd mz">
  <div class="vdd-h"><div><b id="vddNo"></b> <span class="sub" id="vddSub"></span></div>
    <div class="r"><a id="vddPrint" class="mz-hb solid" target="_blank" style="display:none"><i class="mdi mdi-printer-outline"></i> Print</a><button type="button" class="mz-hb" onclick="vddClose()">Close</button></div></div>
  <div class="vdd-nar" id="vddNar"></div>
  <div class="vdd-k"><div><span>Taxable</span><b id="vddTax">–</b></div><div><span>VAT</span><b id="vddVat">–</b></div><div><span>Total</span><b id="vddTot">–</b></div></div>
  <div class="vdd-tabs"><button type="button" class="on" data-t="lines">Lines</button><button type="button" data-t="journal">Journal</button></div>
  <div class="vdd-b" id="vddLines">Loading…</div>
  <div class="vdd-b" id="vddJournal" style="display:none">Loading…</div>
</div></div>

<script>
(function () {
  var DEC = {{ $dec }}, LINES = {!! json_encode(route('vat.doc-lines')) !!}, JOURNAL = {!! json_encode(url('soa-report/journal-reference')) !!}, JREP = {!! json_encode(url('journal-operation-report')) !!};
  var TITLE = {!! json_encode('VAT ' . ($isSales ? 'sales' : 'purchase') . ' details') !!}, PERIOD = {!! json_encode(sys_date($from) . ' to ' . sys_date($to)) !!};
  var $ = function (i) { return document.getElementById(i); };
  var f = function (v) { return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var q = function (v) { return Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 3 }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var rows = Array.prototype.slice.call(document.querySelectorAll('#vdTbl tbody tr:not(.empty)'));
  rows.forEach(function (r) { r._txt = r.textContent.toLowerCase(); });
  $('kOdd').textContent = rows.filter(function (r) { return r.classList.contains('odd-vat'); }).length;

  /* ---- filter: type chips + search, totals follow ---- */
  var chip = '';
  function apply() {
    var s = $('vdQ').value.trim().toLowerCase(), t = 0, v = 0, g = 0, n = 0;
    rows.forEach(function (r) {
      var ok = (!chip || r.classList.contains(chip === 'odd' ? 'odd-vat' : chip)) && (!s || r._txt.indexOf(s) >= 0);
      r.style.display = ok ? '' : 'none';
      if (ok) { n++; t += +r.dataset.taxable; v += +r.dataset.vat; g += +r.dataset.total; }
    });
    $('fCnt').textContent = n; $('fTax').textContent = f(t); $('fVat').textContent = f(v); $('fTot').textContent = f(g);
    $('fPct').textContent = t ? (v / t * 100).toFixed(2) + '%' : '';
  }
  document.querySelectorAll('.vd-chip').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.vd-chip').forEach(function (x) { x.classList.toggle('on', x === b); });
      chip = b.dataset.f; apply();
    });
  });
  $('vdQ').addEventListener('input', apply);
  apply();

  /* ---- Excel of the visible rows ---- */
  $('vdXls').addEventListener('click', function xls() {
    if (!window.ExcelJS) {
      var sc = document.createElement('script');
      sc.src = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js';
      sc.onload = xls; sc.onerror = function () { alert('The Excel library could not load. Check the internet connection and try again.'); };
      document.head.appendChild(sc); return;
    }
    var H = ['Date', 'Document', 'Party', 'TRN', 'Narration', 'Type', 'Taxable', 'VAT', 'Total', 'VAT %'];
    var nf = '#,##0' + (DEC ? '.' + '0'.repeat(DEC) : '') + ';[Red]-#,##0' + (DEC ? '.' + '0'.repeat(DEC) : '');
    var thin = { style: 'thin', color: { argb: 'FFD9DEEA' } }, box = { top: thin, left: thin, bottom: thin, right: thin };
    var wb = new ExcelJS.Workbook(), ws = wb.addWorksheet('VAT details', { views: [{ state: 'frozen', ySplit: 4 }], pageSetup: { orientation: 'landscape', paperSize: 9, fitToPage: true, fitToWidth: 1, fitToHeight: 0 } });
    ws.mergeCells(1, 1, 1, H.length); ws.getCell(1, 1).value = TITLE; ws.getCell(1, 1).font = { bold: true, size: 13, color: { argb: 'FF312E81' } };
    ws.mergeCells(2, 1, 2, H.length); ws.getCell(2, 1).value = PERIOD + (chip || $('vdQ').value ? '  (filtered)' : ''); ws.getCell(2, 1).font = { italic: true, size: 9, color: { argb: 'FF6B7280' } };
    var hr = ws.getRow(4); hr.values = H;
    hr.eachCell(function (c, i) { c.font = { bold: true, color: { argb: 'FFFFFFFF' } }; c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF312E81' } }; c.border = box; c.alignment = { horizontal: i > 6 ? 'right' : 'left' }; });
    ws.autoFilter = { from: { row: 4, column: 1 }, to: { row: 4, column: H.length } };
    var r = 5, st = 0, sv = 0, sg = 0;
    rows.forEach(function (tr) {
      if (tr.style.display === 'none') return;
      var td = tr.cells, sub = td[2].querySelector('.sub');
      var party = td[2].firstChild ? td[2].firstChild.textContent.trim() : '';
      var x = ws.getRow(r++);
      x.values = [td[0].textContent.trim(), td[1].querySelector('.no').textContent.trim() + (td[1].querySelector('.sub') ? ' / ' + td[1].querySelector('.sub').textContent.trim() : ''),
        party, sub ? sub.textContent.replace(/^TRN\s*/, '').replace('No TRN', '').trim() : '', td[3].textContent.trim(), td[4].textContent.trim(),
        +tr.dataset.taxable, +tr.dataset.vat, +tr.dataset.total, +tr.dataset.taxable ? +tr.dataset.vat / +tr.dataset.taxable : 0];
      st += +tr.dataset.taxable; sv += +tr.dataset.vat; sg += +tr.dataset.total;
      x.eachCell({ includeEmpty: true }, function (c, i) { c.border = box; c.alignment = { vertical: 'top', wrapText: i === 5, horizontal: i > 6 ? 'right' : 'left' }; if (i >= 7 && i <= 9) c.numFmt = nf; if (i === 10) c.numFmt = '0.00%'; });
    });
    var tot = ws.getRow(r); tot.values = ['Total', '', '', '', '', '', st, sv, sg, st ? sv / st : 0];
    tot.eachCell({ includeEmpty: true }, function (c, i) { c.font = { bold: true }; c.border = box; c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF3F4F6' } }; if (i >= 7 && i <= 9) c.numFmt = nf; if (i === 10) c.numFmt = '0.00%'; });
    [12, 18, 30, 18, 45, 10, 15, 13, 15, 9].forEach(function (w, i) { ws.getColumn(i + 1).width = w; });
    wb.xlsx.writeBuffer().then(function (buf) {
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }));
      a.download = TITLE.replace(/\s+/g, '_') + '_' + {!! json_encode($from . '_' . $to) !!} + '.xlsx'; a.click();
    });
  });

  /* ---- drill-down pop-up ---- */
  var get = function (u) {
    return fetch(u, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) {
      return r.json().catch(function () { throw new Error('HTTP ' + r.status); }).then(function (d) {
        if (!r.ok && !(d && d.error)) throw new Error((d && d.message) || 'HTTP ' + r.status);
        return d;
      });
    });
  };
  var fail = function (el, msg) { el.innerHTML = '<span class="err">' + esc(msg) + '</span>'; };
  window.vddClose = function () { $('vddBack').style.display = 'none'; };
  $('vddBack').addEventListener('click', function (e) { if (e.target === this) vddClose(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') vddClose(); });
  document.querySelectorAll('.vdd-tabs button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.vdd-tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
      $('vddLines').style.display = b.dataset.t === 'lines' ? '' : 'none'; $('vddJournal').style.display = b.dataset.t === 'journal' ? '' : 'none';
    });
  });
  $('vdTbl').addEventListener('click', function (e) {
    var tr = e.target.closest('tbody tr'); if (!tr || tr.classList.contains('empty')) return;
    var no = tr.dataset.no;
    $('vddNo').textContent = no; $('vddSub').textContent = tr.dataset.label || ''; $('vddNar').textContent = '';
    ['vddTax', 'vddVat', 'vddTot'].forEach(function (i) { $(i).textContent = '–'; });
    $('vddLines').textContent = 'Loading…'; $('vddJournal').textContent = 'Loading…'; $('vddPrint').style.display = 'none';
    document.querySelectorAll('.vdd-tabs button')[0].click();
    $('vddBack').style.display = 'block';
    get(LINES + '?kind=' + encodeURIComponent(tr.dataset.kind) + '&id=' + encodeURIComponent(tr.dataset.id)).then(function (d) {
      if (!d.success) { fail($('vddLines'), d.error || 'Could not load the document.'); return; }
      $('vddSub').textContent = (tr.dataset.label || '') + (d.date ? ' · ' + d.date : '');
      $('vddNar').textContent = d.narration ? 'Narration: ' + d.narration : '';
      $('vddTax').textContent = f(d.taxable); $('vddVat').textContent = f(d.vat); $('vddTot').textContent = f(d.total);
      if (d.print_url) { $('vddPrint').href = d.print_url; $('vddPrint').style.display = ''; }
      var st = 0, sv = 0, sa = 0;
      var body = d.lines.map(function (l, i) { st += l.taxable; sv += l.vat; sa += l.total;
        var pct = l.taxable ? (l.vat / l.taxable * 100) : 0;
        return '<tr><td style="color:#9ca3af">' + (i + 1) + '</td><td><b style="font-weight:700">' + esc(l.item) + '</b>' + (l.note ? '<div class="note">' + esc(l.note) + '</div>' : '') + '</td><td>' + esc(l.unit) + '</td>'
          + '<td class="n">' + q(l.qty) + '</td><td class="n">' + q(l.rate) + '</td><td class="n">' + f(l.taxable) + '</td><td class="n">' + f(l.vat) + '</td><td class="n"' + (Math.abs(pct - 5) > 0.05 ? ' style="color:#b45309;font-weight:800"' : '') + '>' + pct.toFixed(2) + '%</td><td class="n">' + f(l.total) + '</td></tr>'; }).join('');
      var tol = 0.5 / Math.pow(10, DEC) * Math.max(1, d.lines.length), diff = Math.abs(sv - d.vat);
      $('vddLines').innerHTML = '<table><thead><tr><th>#</th><th>Item</th><th>Unit</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Taxable</th><th class="n">VAT</th><th class="n">VAT %</th><th class="n">Total</th></tr></thead><tbody>'
        + (body || '<tr><td colspan="9">No lines.</td></tr>') + '</tbody><tfoot><tr><td colspan="5">Lines total</td><td class="n">' + f(st) + '</td><td class="n">' + f(sv) + '</td><td></td><td class="n">' + f(sa) + '</td></tr></tfoot></table>'
        + '<div class="vdd-chk ' + (diff <= tol ? 'ok' : 'bad') + '">' + (diff <= tol ? '✓ Line VAT matches the invoice VAT.' : '✗ Line VAT ' + f(sv) + ' differs from the invoice VAT ' + f(d.vat) + ' by ' + f(sv - d.vat) + '.') + '</div>';
    }).catch(function (err) { fail($('vddLines'), 'Error: ' + err.message); });
    get(JOURNAL + '?reference_no=' + encodeURIComponent(no)).then(function (d) {
      if (!d.success) { fail($('vddJournal'), d.error || 'Could not load the journal.'); return; }
      $('vddJournal').innerHTML = '<table><thead><tr><th>Date</th><th>Account</th><th>Narration</th><th class="n">Debit</th><th class="n">Credit</th></tr></thead><tbody>'
        + ((d.transactions || []).map(function (t) { return '<tr><td>' + esc(t.date) + '</td><td>' + esc(t.account_head_name) + ' <span class="note">' + esc(t.account_head_code) + '</span></td><td>' + esc(t.narration || t.description) + '</td><td class="n">' + f(t.dr) + '</td><td class="n">' + f(t.cr) + '</td></tr>'; }).join('') || '<tr><td colspan="5">No journal lines for this reference.</td></tr>')
        + '</tbody><tfoot><tr><td colspan="3">Total</td><td class="n">' + f(d.total_dr) + '</td><td class="n">' + f(d.total_cr) + '</td></tr></tfoot></table>'
        + '<p style="margin-top:10px"><a href="' + JREP + '?reference_no=' + encodeURIComponent(no) + '" target="_blank">Open full journal report</a></p>';
    }).catch(function (err) { fail($('vddJournal'), 'Error: ' + err.message); });
  });
})();
</script>
