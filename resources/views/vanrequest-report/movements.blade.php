@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) Van stock movements: every item on van loads, offloads and van-to-van transfers in a period
     (MobizErpController@vanMove_report). Lines, by item and by van; search; Excel; print. --}}
@include('partials.mz-style')
<style>
  .vm-bar { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--line); }
  .vm-bar label { display:block; font-size:.66rem; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
  .vm-bar input, .vm-bar select { height:36px; border:1px solid var(--line); border-radius:8px; padding:0 10px; font-size:.84rem; background:#fff; }
  .vm-bar .go { height:36px; padding:0 18px; border:0; border-radius:8px; background:var(--accent); color:#fff; font-weight:800; font-size:.82rem; cursor:pointer; }
  .vm-tiles { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; padding:14px 16px 4px; }
  @media (max-width: 1000px) { .vm-tiles { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .vm-tile { border:1px solid var(--line); border-radius:12px; padding:10px 13px; }
  .vm-tile span { display:block; font-size:.64rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .vm-tile b { display:block; font-size:1.08rem; margin-top:2px; font-variant-numeric:tabular-nums; }
  .vm-tools { display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:12px 16px; }
  .vm-tabs { display:inline-flex; background:#f3f4f8; border-radius:10px; padding:3px; }
  .vm-tabs button { border:0; background:none; height:32px; padding:0 14px; border-radius:8px; font-size:.8rem; font-weight:700; color:#4b5563; cursor:pointer; }
  .vm-tabs button.on { background:#fff; color:#3730a3; box-shadow:0 1px 3px rgba(0,0,0,.1); }
  .vm-tools input[type=search] { height:34px; width:260px; max-width:100%; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.82rem; margin-left:auto; }
  .vm-tools .bt { height:34px; padding:0 12px; border:1px solid var(--line); border-radius:8px; background:#fff; font-size:.78rem; font-weight:700; cursor:pointer; }
  .vm-wrap { overflow:auto; max-height:70vh; margin:0 16px 16px; border:1px solid var(--line); border-radius:10px; }
  .vm-tbl { width:100%; border-collapse:collapse; font-size:.8rem; }
  .vm-tbl th { position:sticky; top:0; z-index:1; background:#f8f9fc; text-align:left; font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--mz-th-color); padding:9px 8px; border-bottom:1px solid var(--line); white-space:nowrap; }
  .vm-tbl td { padding:6px 8px; border-bottom:1px solid #f1f2f6; }
  .vm-tbl .n { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .vm-tbl tfoot td { position:sticky; bottom:0; background:#f6f6ff; font-weight:800; }
  .vm-tbl tr.doc td { border-top:2px solid #e5e7f0; }
  .vm-tbl a { color:var(--accent); font-weight:600; text-decoration:none; }
  .vm-k { display:inline-block; font-size:.66rem; font-weight:800; border-radius:999px; padding:1px 8px; white-space:nowrap; }
  .vm-k.load { background:#ecfdf5; color:#047857; } .vm-k.offload { background:#fef3c7; color:#92400e; } .vm-k.transfer { background:#eef2ff; color:#3730a3; }
  .vm-s { font-size:.7rem; color:var(--muted); }
  .vm-s.Cancelled { color:#b91c1c; } .vm-s.Pending { color:#b45309; }
  .vm-code { color:var(--muted); font-size:.72rem; margin-right:5px; }
  .vm-empty { padding:30px; text-align:center; color:var(--muted); }
  .vm-err { margin:14px 16px; padding:10px 12px; border-radius:9px; background:#fef2f2; border:1px solid #fecaca; color:#b91c1c; font-weight:600; font-size:.82rem; }
  @media print {
    .vm-bar, .vm-tools .bt, .vm-tools input, .vm-tabs, .sidebar, .navbar, #mzVatAlert { display:none !important; }
    .vm-wrap { max-height:none; overflow:visible; border:0; margin:0; }
    .vm-tbl th, .vm-tbl tfoot td { position:static; }
  }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Van stock movements</h1><p>{{ sys_date($from) }} to {{ sys_date($to) }} · every item loaded, offloaded and moved between vans</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ url('vanstock-request-report') }}"><i class="mdi mdi-format-list-bulleted"></i> Request list</a></div>
      </div>

      <div class="mz-card">
        <form method="GET" action="{{ route('vanstock-movement-report') }}" class="vm-bar" id="vmForm">
          <div><label for="vmMonth">Month</label><input type="month" id="vmMonth" value="{{ substr($from, 0, 7) }}"></div>
          <div><label for="from_date">From</label><input type="date" id="from_date" name="from_date" value="{{ $from }}" required></div>
          <div><label for="to_date">To</label><input type="date" id="to_date" name="to_date" value="{{ $to }}" required></div>
          <div><label for="van_id">Van</label>
            <select id="van_id" name="van_id">
              <option value="0">All vans</option>
              @foreach($vans as $v)<option value="{{ $v->id }}" {{ $vanId === (int) $v->id ? 'selected' : '' }}>{{ $v->name }}</option>@endforeach
            </select></div>
          <div><label for="type">Movement</label>
            <select id="type" name="type">
              @foreach(['all' => 'All movements', 'load' => 'Loads (warehouse → van)', 'offload' => 'Offloads (van → warehouse)', 'transfer' => 'Van to van'] as $k => $l)
                <option value="{{ $k }}" {{ $type === $k ? 'selected' : '' }}>{{ $l }}</option>
              @endforeach
            </select></div>
          <div><label for="status">Status</label>
            <select id="status" name="status">
              @foreach(['done' => 'Approved and confirmed', 'confirmed' => 'Confirmed only', 'approved' => 'Approved, not confirmed', 'pending' => 'Pending', 'cancelled' => 'Cancelled', 'all' => 'All'] as $k => $l)
                <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $l }}</option>
              @endforeach
            </select></div>
          <button type="submit" class="go">Show</button>
        </form>

        @if($error)
          <div class="vm-err">{{ $error }}</div>
        @else
          <div class="vm-tiles" id="vmTiles"></div>
          <div class="vm-tools">
            <div class="vm-tabs" role="tablist">
              <button type="button" class="on" data-tab="lines">Item lines</button>
              <button type="button" data-tab="item">By item</button>
              <button type="button" data-tab="van">By van</button>
            </div>
            <input type="search" id="vmQ" placeholder="Search item, van, document..." autocomplete="off">
            <button type="button" class="bt" id="vmXl"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
            <button type="button" class="bt" onclick="window.print()"><i class="mdi mdi-printer"></i> Print</button>
          </div>
          <div class="vm-wrap"><div id="vmBody"></div></div>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.3/xlsx.full.min.js"></script>
<script>
(function () {
  // month picker fills From / To
  var mon = document.getElementById('vmMonth');
  if (mon) mon.addEventListener('change', function () {
    if (!mon.value) return;
    var p = mon.value.split('-'), y = +p[0], m = +p[1], last = new Date(y, m, 0).getDate();
    document.getElementById('from_date').value = mon.value + '-01';
    document.getElementById('to_date').value = mon.value + '-' + String(last).padStart(2, '0');
  });

  var body = document.getElementById('vmBody'); if (!body) return;
  var ROWS = {!! json_encode($rows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!};
  var VIEW = @json(url('vanstock-request-report')), OFF = @json(url('offload-request-report')), TRF = @json(url('van-transfar-report'));
  var PERIOD = @json(sys_date($from) . ' to ' . sys_date($to));
  var tab = 'lines', Q = document.getElementById('vmQ');

  function e(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function q(v) { v = Number(v || 0); return v.toLocaleString(undefined, { maximumFractionDigits: 3 }); }
  function link(r) {
    var u = r.kind === 'load' ? VIEW + '/' + r.doc + '/view' : (r.kind === 'offload' ? OFF + '/' + r.doc + '/view' : TRF + '/' + r.doc + '/view');
    return '<a href="' + u + '" target="_blank">' + e(r.no || ('#' + r.doc)) + '</a>';
  }
  function list() {
    var s = (Q.value || '').trim().toLowerCase();
    return !s ? ROWS : ROWS.filter(function (r) { return (r.no + ' ' + r.item + ' ' + r.code + ' ' + r.van + ' ' + r.from + ' ' + r.to + ' ' + r.kindName + ' ' + r.date + ' ' + r.status + ' ' + r.note).toLowerCase().indexOf(s) >= 0; });
  }
  // ---- builders: each returns { head:[], rows:[[...]], foot:[] } with display HTML and plain values for Excel
  function lines(L) {
    var head = ['Date', 'Document', 'Movement', 'From', 'To', 'Item', 'Unit', 'Requested', 'Approved', 'Moved', 'Status'], rows = [], last = null, t = 0;
    L.forEach(function (r) {
      t += r.qty;
      rows.push({ cls: last !== r.kind + r.doc ? 'doc' : '', html: [e(r.date), link(r), '<span class="vm-k ' + r.kind + '">' + e(r.kindName) + '</span>', e(r.from), e(r.to),
          (r.code ? '<span class="vm-code">' + e(r.code) + '</span>' : '') + e(r.item) + (r.note ? ' <span class="vm-s">(' + e(r.note) + ')</span>' : ''), e(r.unit),
          '<span class="n">' + q(r.req) + '</span>', r.appr === null ? '' : q(r.appr), '<b>' + q(r.qty) + '</b>', '<span class="vm-s ' + e(r.status) + '">' + e(r.status) + '</span>'],
        x: [r.date, r.no, r.kindName, r.from, r.to, (r.code ? r.code + ' ' : '') + r.item + (r.note ? ' (' + r.note + ')' : ''), r.unit, r.req, r.appr, r.qty, r.status] });
      last = r.kind + r.doc;
    });
    var docs = {}; L.forEach(function (r) { docs[r.kind + r.doc] = 1; });
    return { head: head, num: [7, 8, 9], rows: rows, foot: [Object.keys(docs).length + ' documents · ' + L.length + ' lines', '', '', '', '', '', '', '', '', '', ''] };
  }
  function byItem(L) {
    var m = {};
    L.forEach(function (r) {
      var k = r.item + '|' + r.unit, o = m[k] || (m[k] = { code: r.code, item: r.item, unit: r.unit, load: 0, off: 0, tr: 0, n: 0 });
      if (r.kind === 'load') o.load += r.qty; else if (r.kind === 'offload') o.off += r.qty; else o.tr += r.qty; o.n++;
    });
    var a = Object.keys(m).map(function (k) { return m[k]; }).sort(function (x, y) { return x.item.localeCompare(y.item) || x.unit.localeCompare(y.unit); });
    return { head: ['Item', 'Unit', 'Loaded to vans', 'Offloaded', 'Net to vans', 'Van to van', 'Lines'], num: [2, 3, 4, 5, 6],
      rows: a.map(function (o) { return { html: [(o.code ? '<span class="vm-code">' + e(o.code) + '</span>' : '') + e(o.item), e(o.unit), q(o.load), q(o.off), '<b>' + q(o.load - o.off) + '</b>', q(o.tr), o.n],
                                          x: [(o.code ? o.code + ' ' : '') + o.item, o.unit, o.load, o.off, o.load - o.off, o.tr, o.n] }; }),
      foot: [a.length + ' items', '', '', '', '', '', ''] };
  }
  function byVan(L) {
    var m = {};
    function g(v) { return m[v] || (m[v] = { van: v, loads: {}, offs: {}, tin: {}, tout: {}, lines: 0 }); }
    L.forEach(function (r) {
      if (r.kind === 'load') { g(r.to).loads[r.doc] = 1; g(r.to).lines++; }
      else if (r.kind === 'offload') { g(r.from).offs[r.doc] = 1; g(r.from).lines++; }
      else { g(r.from).tout[r.doc] = 1; g(r.to).tin[r.doc] = 1; g(r.from).lines++; }
    });
    var c = function (o) { return Object.keys(o).length; };
    var a = Object.keys(m).sort().map(function (k) { return m[k]; });
    return { head: ['Van', 'Loads', 'Offloads', 'Transfers out', 'Transfers in', 'Item lines'], num: [1, 2, 3, 4, 5],
      rows: a.map(function (o) { var v = [o.van || '—', c(o.loads), c(o.offs), c(o.tout), c(o.tin), o.lines]; return { html: v.map(function (x, i) { return i ? x : e(x); }), x: v }; }),
      foot: [a.length + ' vans', '', '', '', '', ''] };
  }
  var B = { lines: lines, item: byItem, van: byVan };

  function tiles() {
    var d = { load: {}, offload: {}, transfer: {} }, vans = {};
    ROWS.forEach(function (r) { d[r.kind][r.doc] = 1; if (r.kind !== 'transfer') vans[r.kind === 'load' ? r.to : r.from] = 1; });
    var c = function (o) { return Object.keys(o).length; };
    document.getElementById('vmTiles').innerHTML =
      '<div class="vm-tile"><span>Loads</span><b>' + c(d.load) + '</b></div><div class="vm-tile"><span>Offloads</span><b>' + c(d.offload) + '</b></div>' +
      '<div class="vm-tile"><span>Van to van</span><b>' + c(d.transfer) + '</b></div><div class="vm-tile"><span>Vans</span><b>' + c(vans) + '</b></div>' +
      '<div class="vm-tile"><span>Item lines</span><b>' + ROWS.length.toLocaleString() + '</b></div>';
  }
  function render() {
    if (!ROWS.length) { body.innerHTML = '<div class="vm-empty">No van stock movements for these filters.</div>'; return; }
    var t = B[tab](list()), h = '<table class="vm-tbl"><thead><tr>';
    t.head.forEach(function (x, i) { h += '<th' + (t.num.indexOf(i) >= 0 ? ' class="n"' : '') + '>' + e(x) + '</th>'; });
    h += '</tr></thead><tbody>';
    if (!t.rows.length) h += '<tr><td colspan="' + t.head.length + '" class="vm-empty">Nothing matches the search.</td></tr>';
    t.rows.forEach(function (r) {
      h += '<tr' + (r.cls ? ' class="' + r.cls + '"' : '') + '>';
      r.html.forEach(function (x, i) { h += '<td' + (t.num.indexOf(i) >= 0 ? ' class="n"' : '') + '>' + x + '</td>'; });
      h += '</tr>';
    });
    h += '</tbody><tfoot><tr><td colspan="' + t.head.length + '">' + e(t.foot[0]) + '</td></tr></tfoot></table>';
    body.innerHTML = h;
  }
  document.querySelectorAll('.vm-tabs button').forEach(function (b) {
    b.addEventListener('click', function () {
      document.querySelectorAll('.vm-tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
      tab = b.getAttribute('data-tab'); render();
    });
  });
  var tq; Q.addEventListener('input', function () { clearTimeout(tq); tq = setTimeout(render, 150); });
  document.getElementById('vmXl').addEventListener('click', function () {
    if (typeof XLSX === 'undefined') { alert('The Excel library did not load. Check the internet connection and try again.'); return; }
    var wb = XLSX.utils.book_new(), L = list();
    [['lines', 'Item lines'], ['item', 'By item'], ['van', 'By van']].forEach(function (s) {
      var t = B[s[0]](L), aoa = [['Van stock movements', PERIOD], [], t.head];
      t.rows.forEach(function (r) { aoa.push(r.x); });
      var ws = XLSX.utils.aoa_to_sheet(aoa);
      ws['!cols'] = t.head.map(function (h, i) { return { wch: i === 0 && s[0] !== 'lines' ? 40 : (h === 'Item' ? 40 : (h === 'From' || h === 'To' ? 22 : 14)) }; });
      XLSX.utils.book_append_sheet(wb, ws, s[1]);
    });
    XLSX.writeFile(wb, 'Van_stock_movements_' + @json($from) + '_to_' + @json($to) + '.xlsx');
  });
  tiles(); render();
})();
</script>
@endsection
