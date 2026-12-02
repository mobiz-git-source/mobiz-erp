@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
<style>
  .pc .pc-f { display:flex; flex-wrap:wrap; gap:12px 14px; align-items:flex-end; padding:14px 16px; }
  .pc .fld { display:flex; flex-direction:column; gap:4px; min-width:150px; }
  .pc .fld.w { flex:1 1 240px; max-width:340px; }
  .pc .fld label { line-height:14px; height:14px; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:0; }
  .pc .in { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; background:#fff; outline:none; width:100%; }
  .pc .in:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .pc .seg { display:inline-flex; background:#f1f3f9; border-radius:10px; padding:3px; gap:2px; height:36px; }
  .pc .seg button { border:0; background:none; height:30px; padding:0 12px; border-radius:8px; font-size:.78rem; font-weight:700; color:#475569; cursor:pointer; }
  .pc .seg button.on { background:#fff; color:var(--accent); box-shadow:0 1px 3px rgba(30,27,58,.12); }
  .pc .go { background:var(--accent); border-color:var(--accent); color:#fff !important; height:36px; }
  .pc .select2-container { width:100% !important; }
  .pc .select2-container--default .select2-selection--single { height:36px !important; border:1px solid #e3e7ef !important; border-radius:9px !important; display:flex !important; align-items:center; padding:0 !important; margin:0 !important; }
  .pc .select2-container--default .select2-selection--single .select2-selection__rendered { line-height:34px !important; padding:0 44px 0 10px !important; margin:0 !important; font-size:.84rem; color:var(--ink); width:100%; }
  .pc .select2-container--default .select2-selection--single .select2-selection__placeholder { color:#9aa1ad; }
  .pc .select2-container--default .select2-selection--single .select2-selection__arrow { height:34px !important; top:0 !important; right:6px !important; }
  .pc .select2-container--default .select2-selection--single .select2-selection__clear { position:absolute; right:26px; top:0; height:34px; line-height:34px; margin:0 !important; color:#9aa1ad; }

  .pc .pc-sum { display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:10px; margin-bottom:12px; }
  .pc .pc-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:11px 14px; min-width:0; }
  .pc .pc-card .pc-h { display:flex; justify-content:space-between; align-items:baseline; gap:8px; margin:0 0 6px; font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; }
  .pc .pc-card .pc-h em { font-style:normal; font-weight:600; color:var(--muted); text-transform:none; letter-spacing:0; }
  .pc .pc-card .pc-v { display:flex; align-items:baseline; gap:6px; margin:0; font-size:1.25rem; font-weight:800; line-height:1.2; font-variant-numeric:tabular-nums; color:var(--ink); }
  .pc .pc-card .pc-v small { font-size:.7rem; font-weight:600; color:var(--muted); white-space:nowrap; }
  .pc .pc-card .pc-m { display:flex; gap:6px 14px; flex-wrap:wrap; margin-top:5px; font-size:.75rem; color:var(--muted); line-height:1.35; }
  .pc .pc-card .pc-m b { color:var(--ink); font-variant-numeric:tabular-nums; }
  .pc .pc-card.s .pc-h { color:#047857; } .pc .pc-card.p .pc-h { color:#4f46e5; }
  .pc .pc-card.c { background:#fffaf0; border-color:#f3dfb5; } .pc .pc-card.c .pc-h { color:#b45309; }
  .pc .pc-card .pc-m.src { word-break:break-all; }

  .pc .bar { display:flex; align-items:center; gap:10px; padding:10px 14px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .pc .bar input { height:32px; flex:1 1 220px; max-width:320px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.8rem; outline:none; }
  .pc .bar .cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .pc .tbl td { white-space:nowrap; vertical-align:middle; }
  .pc .tbl td.w { white-space:normal; min-width:160px; }
  .pc .tbl a.doc { font-weight:700; color:var(--ink); } .pc .tbl a.doc:hover { color:var(--accent); }
  .pc .tp { display:inline-block; width:18px; height:18px; line-height:18px; text-align:center; border-radius:5px; font-size:.64rem; font-weight:800; margin-right:5px; }
  .pc .tp.s { background:#e7f8f1; color:#047857; } .pc .tp.p { background:#eef0ff; color:#4f46e5; }
  .pc .disc { font-size:.7rem; font-weight:700; color:#047857; }
  .pc .np { font-size:.66rem; font-weight:800; color:#b45309; background:#fff4e0; border-radius:5px; padding:0 5px; margin-left:4px; cursor:help; }
  .pc .pg { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  .pc .pg .mz-btn[disabled] { opacity:.45; cursor:default; }
  .pc .ld { position:relative; } .pc .ld::after { content:''; position:absolute; inset:0; background:rgba(255,255,255,.55); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pc">
      <div class="mz-hero">
        <div><h1>Price check</h1><p>What an item was sold and bought for — posted rates after discounts, confirmed documents only</p></div>
        <div class="mz-right"><button type="button" class="mz-hb" id="pcXls"><i class="mdi mdi-file-excel"></i> Excel</button></div>
      </div>

      <form class="mz-card pc-f" id="pcForm" autocomplete="off">
        <div class="fld w"><label for="pcProduct">Item</label>
          <select id="pcProduct" class="in"><option value="">Any item</option>
            @foreach($products as $p)<option value="{{ $p->id }}" {{ (string) $selectedProduct === (string) $p->id ? 'selected' : '' }}>{{ $p->name }}</option>@endforeach
          </select></div>
        <div class="fld" style="min-width:140px"><label for="pcBarcode">Barcode</label><input id="pcBarcode" class="in" value="{{ $selectedBarcode }}" placeholder="Scan or type"></div>
        <div class="fld w"><label for="pcParty">Customer / supplier</label>
          <select id="pcParty" class="in"><option value="">Anyone</option>
            @foreach($customers as $c)<option value="{{ $c->type }}_{{ $c->id }}" {{ (string) $selectedCustomer === $c->type . '_' . $c->id ? 'selected' : '' }}>{{ $c->name }} ({{ $c->type === 'customer' ? 'C' : 'S' }})</option>@endforeach
          </select></div>
        <div class="fld"><label>Show</label>
          <div class="seg" id="pcType">
            @foreach(['All' => 'All', 'Sales' => 'Sales', 'Purchase' => 'Purchases'] as $v => $l)
              <button type="button" data-v="{{ $v }}" class="{{ ($selectedReportType ?: 'All') === $v ? 'on' : '' }}">{{ $l }}</button>
            @endforeach
          </div></div>
        <div class="fld" style="min-width:140px"><label for="pcFrom">From</label><input type="date" id="pcFrom" class="in"></div>
        <div class="fld" style="min-width:140px"><label for="pcTo">To</label><input type="date" id="pcTo" class="in"></div>
        <button type="submit" class="mz-btn go"><i class="mdi mdi-magnify"></i> Check</button>
      </form>

      <div id="pcSum"></div>

      <div class="mz-card" style="overflow:hidden">
        <div class="bar"><input type="text" id="pcQ" placeholder="Search document, party or user…"><span class="cnt" id="pcCnt"></span></div>
        <div class="mz-scroll" id="pcWrap">
          <table class="mz-tbl tbl">
            <thead><tr><th>Date</th><th>Document</th><th>Party</th><th>Item</th><th>Unit</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Net rate</th><th class="n">VAT</th><th class="n">Total</th><th>User</th></tr></thead>
            <tbody id="pcBody"><tr><td colspan="11" class="mz-empty">Pick an item, a barcode or a customer / supplier, then Check.</td></tr></tbody>
          </table>
        </div>
        <div class="pg">
          <span>Show <select id="pcLen" class="in" style="width:auto;height:28px"><option>25</option><option selected>50</option><option>100</option></select> per page</span>
          <span style="display:inline-flex;gap:6px;align-items:center"><button type="button" class="mz-btn" id="pcPrev">‹ Prev</button><span id="pcPage"></span><button type="button" class="mz-btn" id="pcNext">Next ›</button></span>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
(function () {
  var URL = {!! json_encode(route('price-check.datatable')) !!};
  var $id = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var st = { start: 0, len: 50, total: 0, draw: 0, type: {!! json_encode($selectedReportType ?: 'All') !!}, q: '' };
  if (window.jQuery && $.fn.select2) {
    $('#pcProduct').select2({ placeholder: 'Any item', allowClear: true, width: '100%' });
    $('#pcParty').select2({ placeholder: 'Anyone', allowClear: true, width: '100%' });
  }
  function params(extra) {
    var p = { mz: 1, draw: st.draw, start: st.start, length: st.len, report_type: st.type, q: st.q,
      product_id: $id('pcProduct').value, barcode: $id('pcBarcode').value.trim(), customer_id: $id('pcParty').value,
      from: $id('pcFrom').value, to: $id('pcTo').value };
    Object.keys(extra || {}).forEach(function (k) { p[k] = extra[k]; });
    return new URLSearchParams(p);
  }
  function row(r) {
    var np = r.posted ? '' : '<span class="np" title="This line has no posted (after-discount) value; the line value is shown">not posted</span>';
    return '<tr>'
      + '<td>' + esc(r.date) + '</td>'
      + '<td><span class="tp ' + (r.type === 'Sales' ? 's' : 'p') + '" title="' + esc(r.type) + '">' + (r.type === 'Sales' ? 'S' : 'P') + '</span><a class="doc" href="' + esc(r.url) + '" target="_blank">' + esc(r.no) + '</a></td>'
      + '<td class="w">' + esc(r.party) + '</td>'
      + '<td class="w">' + esc(r.item) + '</td>'
      + '<td>' + esc(r.unit) + '</td>'
      + '<td class="n">' + esc(r.qty) + '</td>'
      + '<td class="n">' + esc(r.rate) + '</td>'
      + '<td class="n"><b>' + esc(r.net_rate) + '</b>' + np + (r.disc > 0.05 ? '<div class="disc">−' + r.disc + '%</div>' : '') + '</td>'
      + '<td class="n">' + esc(r.vat) + '</td>'
      + '<td class="n">' + esc(r.total) + '</td>'
      + '<td>' + esc(r.user || '') + '</td></tr>';
  }
  function summary(s) {
    if (!s || !s.groups) { $id('pcSum').innerHTML = ''; return; }
    var html = '<div class="pc-sum">';
    s.groups.forEach(function (g) {
      var sale = g.type === 'Sales';
      html += '<div class="pc-card ' + (sale ? 's' : 'p') + '">'
        + '<div class="pc-h"><span>' + (sale ? 'Sold' : 'Bought') + ' · ' + esc(g.unit) + '</span><em>' + g.lines + (g.lines == 1 ? ' line' : ' lines') + ' · qty ' + esc(g.qty) + '</em></div>'
        + '<div class="pc-v">' + esc(g.avg) + '<small>avg net rate</small></div>'
        + '<div class="pc-m"><span>Last <b>' + esc(g.last) + '</b> · ' + esc(g.last_no) + ', ' + esc(g.last_date) + '</span><span>Min <b>' + esc(g.min) + '</b></span><span>Max <b>' + esc(g.max) + '</b></span></div></div>';
    });
    (s.costs || []).forEach(function (c) {
      html += '<div class="pc-card c"><div class="pc-h"><span>Current cost · ' + esc(c.unit) + '</span></div>'
        + '<div class="pc-v">' + (c.cost ? esc(c.cost) : '<span style="color:#dc2626;font-size:.95rem">No cost found</span>') + '</div>'
        + '<div class="pc-m src">' + esc(c.source || 'Production, last purchase (net), VAS or manual cost') + '</div></div>';
    });
    $id('pcSum').innerHTML = html + '</div>';
  }
  function load() {
    var draw = ++st.draw; $id('pcWrap').classList.add('ld');
    fetch(URL + '?' + params(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error('Could not load (' + r.status + ').'); return r.json(); })
      .then(function (d) {
        if (draw !== st.draw) return;
        st.total = d.recordsFiltered;
        if (st.start === 0) summary(d.summary);
        $id('pcBody').innerHTML = d.data.length ? d.data.map(row).join('') : '<tr><td colspan="11" class="mz-empty">No confirmed sales or purchases match.</td></tr>';
        var from = d.recordsFiltered ? st.start + 1 : 0, to = Math.min(st.start + st.len, d.recordsFiltered);
        $id('pcCnt').textContent = from + '–' + to + ' of ' + d.recordsFiltered + ' lines';
        var pages = Math.max(1, Math.ceil(d.recordsFiltered / st.len)), page = Math.floor(st.start / st.len) + 1;
        $id('pcPage').textContent = 'Page ' + page + ' of ' + pages; $id('pcPrev').disabled = page <= 1; $id('pcNext').disabled = page >= pages;
      })
      .catch(function (e) { $id('pcBody').innerHTML = '<tr><td colspan="11" class="mz-empty" style="color:#dc2626">' + esc(e.message) + '</td></tr>'; })
      .finally(function () { if (draw === st.draw) $id('pcWrap').classList.remove('ld'); });
  }
  function run() { st.start = 0; load(); }
  $id('pcForm').addEventListener('submit', function (e) { e.preventDefault(); run(); });
  $id('pcBarcode').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); run(); } });
  document.querySelectorAll('#pcType button').forEach(function (b) {
    b.addEventListener('click', function () { st.type = b.dataset.v; document.querySelectorAll('#pcType button').forEach(function (x) { x.classList.toggle('on', x === b); }); run(); });
  });
  if (window.jQuery) { $('#pcProduct, #pcParty').on('change', run); } else { ['pcProduct', 'pcParty'].forEach(function (i) { $id(i).addEventListener('change', run); }); }
  var t = null;
  $id('pcQ').addEventListener('input', function () { var v = this.value.trim(); clearTimeout(t); t = setTimeout(function () { st.q = v; run(); }, 350); });
  $id('pcLen').addEventListener('change', function () { st.len = +this.value; run(); });
  $id('pcPrev').addEventListener('click', function () { st.start = Math.max(0, st.start - st.len); load(); });
  $id('pcNext').addEventListener('click', function () { if (st.start + st.len < st.total) { st.start += st.len; load(); } });
  $id('pcXls').addEventListener('click', function () {
    var b = this; b.disabled = true;
    fetch(URL + '?' + params({ all: 1, start: 0 }), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var aoa = [['Date', 'Type', 'Document', 'Party', 'Item', 'Unit', 'Qty', 'Rate', 'Discount %', 'Net rate', 'VAT', 'Total', 'Posted', 'User']].concat(d.data.map(function (r) {
        var n = function (v) { var c = String(v).replace(/,/g, ''); return c !== '' && !isNaN(c) ? +c : v; };
        return [r.date, r.type, r.no, r.party, r.item, r.unit, n(r.qty), n(r.rate), r.disc, n(r.net_rate), n(r.vat), n(r.total), r.posted ? 'Yes' : 'No', r.user];
      }));
      var ws = XLSX.utils.aoa_to_sheet(aoa); ws['!cols'] = aoa[0].map(function (h, i) { return { wch: [3, 4, 4].indexOf(i) >= 0 ? 32 : 13 }; });
      var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Price check');
      XLSX.writeFile(wb, 'Price_check_' + new Date().toISOString().slice(0, 10) + '.xlsx');
    }).finally(function () { b.disabled = false; });
  });
  if ($id('pcProduct').value || $id('pcParty').value || $id('pcBarcode').value) run();
})();
</script>
@endsection
