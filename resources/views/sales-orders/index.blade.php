@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Sales order desk: every order with where it stands (waiting for a pick list, on a pick list, delivered
     to invoice, part invoiced, invoiced, closed, cancelled). Replaces SO, Edit SO and Close SO. Rows load page by page. --}}
@include('partials.mz-style')
<style>
  .sd-kpis { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 1100px) { .sd-kpis { grid-template-columns:repeat(3, minmax(0, 1fr)); } }
  @media (max-width: 640px) { .sd-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .sd-kpis .mz-kpi { cursor:pointer; transition:border-color .15s, box-shadow .15s; }
  .sd-kpis .mz-kpi:hover { border-color:#c7cbf6; }
  .sd-kpis .mz-kpi.on { border-color:var(--accent); box-shadow:0 0 0 3px #e0e7ff; }
  .sd-tabs { display:flex; flex-wrap:wrap; gap:6px; padding:10px 14px; border-bottom:1px solid var(--line); align-items:center; }
  .sd-tab { border:1px solid #e3e7ef; background:#fff; border-radius:999px; padding:5px 12px; font-size:.78rem; font-weight:600; color:#334155; cursor:pointer; display:inline-flex; gap:6px; align-items:center; }
  .sd-tab i { font-style:normal; font-size:.7rem; background:#f1f5f9; color:#475569; border-radius:999px; padding:1px 7px; }
  .sd-tab:hover { border-color:#c7cbf6; color:var(--accent); }
  .sd-tab.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .sd-tab.on i { background:rgba(255,255,255,.22); color:#fff; }
  .sd-tab.late:not(.on) { color:#b91c1c; } .sd-tab.late:not(.on) i { background:#fee2e2; color:#b91c1c; }
  .sd-sep { width:1px; height:22px; background:var(--line); margin:0 4px; }
  .sd-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; padding:10px 14px; border-bottom:1px solid var(--line); }
  .sd-bar .sd-l, .sd-bar .sd-r { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .sd-in { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.78rem; background:#fff; color:#0f172a; }
  .sd-dates { display:flex; align-items:center; gap:4px; font-size:.75rem; color:var(--muted); }
  .sd-dates.dim { opacity:.5; }
  .sd-chips { display:inline-flex; gap:6px; flex-wrap:wrap; }
  .sd-chip { height:30px; border:1px solid #c7cbf6; background:#eef2ff; color:#3730a3; border-radius:999px; padding:0 10px; font-size:.75rem; font-weight:600; display:inline-flex; align-items:center; gap:5px; cursor:pointer; }
  .sd-chip:hover { background:#e0e7ff; }
  .sd-tbl td { vertical-align:middle; }
  .sd-tbl .so a { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .sd-tbl .so a:hover { text-decoration:underline; }
  .sd-tbl .so small, .sd-tbl .cu small { display:block; font-size:.7rem; color:var(--muted); font-weight:500; }
  .sd-tbl .cu b { font-weight:600; }
  .sd-tbl th.sortable { cursor:pointer; user-select:none; }
  .sd-tbl th.sortable:hover, .sd-tbl th.on { color:var(--accent); }
  .sd-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; }
  .sd-pill.amber { background:#fef3c7; color:#92400e; } .sd-pill.blue { background:#e0e7ff; color:#3730a3; }
  .sd-pill.violet { background:#ede9fe; color:#5b21b6; } .sd-pill.good { background:#dcfce7; color:#166534; }
  .sd-pill.mute { background:#f1f5f9; color:#475569; } .sd-pill.bad { background:#fee2e2; color:#b91c1c; }
  .sd-late { color:#b91c1c; font-weight:700; }
  .sd-prog { width:70px; height:6px; background:#eef0f6; border-radius:4px; overflow:hidden; display:inline-block; vertical-align:middle; }
  .sd-prog span { display:block; height:100%; background:var(--accent); }
  .sd-pct { font-size:.7rem; color:var(--muted); margin-left:5px; }
  .sd-act { display:flex; gap:4px; justify-content:flex-end; white-space:nowrap; }
  .sd-act a, .sd-act button { height:28px; min-width:28px; padding:0 8px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; color:#334155 !important;
    font-size:.74rem; font-weight:600; display:inline-flex; align-items:center; gap:4px; cursor:pointer; text-decoration:none !important; }
  .sd-act a:hover, .sd-act button:hover { border-color:#c7cbf6; color:var(--accent) !important; }
  .sd-act .danger:hover { border-color:#fecaca; color:#b91c1c !important; }
  .sd-menu { position:relative; }
  .sd-drop { --accent:var(--mz-accent, #4f46e5); display:none; position:fixed; z-index:1050; background:#fff; border:1px solid #e3e7ef; border-radius:10px; box-shadow:0 12px 30px rgba(15,23,42,.14); min-width:170px; padding:5px; }
  .sd-drop.open { display:block; } .sd-menu .sd-drop { display:none !important; }
  .sd-drop a, .sd-drop button { width:100%; justify-content:flex-start; border:0 !important; height:32px; padding:0 10px; background:#fff; color:#334155 !important; font-size:.78rem; font-weight:600; display:flex; align-items:center; gap:6px; cursor:pointer; text-decoration:none !important; border-radius:7px; }
  .sd-drop a:hover, .sd-drop button:hover { background:#f5f6ff; color:var(--accent) !important; }
  .sd-drop .danger:hover { background:#fef2f2; color:#b91c1c !important; }
  .sd-foot { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; font-size:.78rem; color:var(--muted); }
  .sd-pager { display:flex; gap:4px; flex-wrap:wrap; }
  .sd-pager button { min-width:30px; height:30px; padding:0 8px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; font-size:.76rem; font-weight:600; color:#334155; cursor:pointer; }
  .sd-pager button.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .sd-pager button[disabled] { opacity:.45; cursor:default; }
  .sd-empty td { text-align:center; color:var(--muted); padding:34px 10px !important; }
  dialog.sd-dlg { --accent:var(--mz-accent, #4f46e5); border:0; border-radius:14px; padding:0; width:min(440px, 94vw); box-shadow:0 30px 80px rgba(15,23,42,.35); }
  dialog.sd-dlg::backdrop { background:rgba(15,23,42,.45); }
  .sd-dlg .sd-dh { padding:14px 18px; background:var(--accent); color:#fff; font-weight:700; }
  .sd-dlg .sd-db { padding:16px 18px; font-size:.86rem; color:#334155; line-height:1.5; }
  .sd-dlg .sd-df { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Sales orders</h1>
          <p>Every order and where it stands &mdash; from new order to pick list, delivery and invoice</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('sales-order-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> Dashboard</a>
          <a class="mz-hb" href="{{ url('picklists') }}"><i class="mdi mdi-clipboard-list-outline"></i> Pick lists</a>
          <a class="mz-hb solid" href="{{ route('sales-order.create') }}"><i class="mdi mdi-plus"></i> New order</a>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert">{{ $m }}</div>@endif

      <div class="sd-kpis">
        <div class="mz-kpi" data-tab="open"><span>Open orders</span><b id="kOpen">&ndash;</b><small id="kOpenV">&nbsp;</small></div>
        <div class="mz-kpi amber" data-tab="new"><span>Waiting for pick list</span><b id="kNew">&ndash;</b><small id="kNewV">&nbsp;</small></div>
        <div class="mz-kpi" data-tab="to_invoice"><span>Delivered, to invoice</span><b id="kInv">&ndash;</b><small id="kInvV">&nbsp;</small></div>
        <div class="mz-kpi" data-tab="late"><span>Late deliveries</span><b id="kLate">&ndash;</b><small>delivery date passed, still open</small></div>
        <div class="mz-kpi good" data-tab="all"><span>Ordered in the period</span><b id="kPer">&ndash;</b><small id="kPerV">&nbsp;</small></div>
      </div>

      <div class="mz-card">
        <div class="sd-tabs" id="sdTabs">
          <button type="button" class="sd-tab" data-tab="open">Open <i data-c="open">&middot;</i></button>
          @foreach(['new', 'picking', 'to_invoice', 'part'] as $k)
            <button type="button" class="sd-tab" data-tab="{{ $k }}">{{ $stages[$k][0] }} <i data-c="{{ $k }}">&middot;</i></button>
          @endforeach
          <button type="button" class="sd-tab late" data-tab="late">Late <i data-c="late">&middot;</i></button>
          <span class="sd-sep"></span>
          @foreach(['done', 'closed', 'cancelled'] as $k)
            <button type="button" class="sd-tab" data-tab="{{ $k }}">{{ $stages[$k][0] }} <i data-c="{{ $k }}">&middot;</i></button>
          @endforeach
          <button type="button" class="sd-tab" data-tab="all">All in period</button>
        </div>
        <div class="sd-bar">
          <div class="sd-l">
            <input type="search" class="mz-search" id="sdQ" placeholder="Search SO no, customer, PO no…" autocomplete="off">
            <select class="sd-in" id="sdUser"><option value="">All sales executives</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
            <span class="sd-dates" id="sdDates" title="Invoiced, closed and cancelled orders, and the period figure. Open orders are listed whatever their date.">
              <input type="date" class="sd-in" id="sdFrom" value="{{ $from }}"> to <input type="date" class="sd-in" id="sdTo" value="{{ $to }}">
            </span>
          </div>
          <div class="sd-r">
            <span id="sdChips" class="sd-chips" hidden></span>
            <select class="sd-in" id="sdPer" title="Orders per page"><option>25</option><option>50</option><option>100</option></select>
            <button type="button" class="mz-btn" id="sdRefresh" title="Load again"><i class="mdi mdi-refresh"></i></button>
          </div>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl sd-tbl">
            <thead>
              <tr>
                <th class="sortable" data-k="no">SO no</th>
                <th class="sortable" data-k="date">Date</th>
                <th>Customer</th>
                <th>Sales executive</th>
                <th class="sortable" data-k="delivery">Delivery</th>
                <th class="n sortable" data-k="value">Value</th>
                <th class="n sortable" data-k="remaining">To invoice</th>
                <th>Invoiced</th>
                <th>Stage</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="sdBody"><tr class="sd-empty"><td colspan="10">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="sd-foot"><span id="sdShowing"></span><div class="sd-pager" id="sdPager"></div></div>
      </div>
    </div>
  </div>
</div>

<div class="sd-drop" id="sdDrop"></div>
<dialog class="sd-dlg" id="sdDlg">
  <form method="post" id="sdDlgForm">
    @csrf
    <div class="sd-dh" id="sdDlgT"></div>
    <div class="sd-db" id="sdDlgB"></div>
    <div class="sd-df">
      <button type="button" class="mz-btn" onclick="document.getElementById('sdDlg').close()">Keep it</button>
      <button type="submit" class="mz-btn pri" id="sdDlgGo"></button>
    </div>
  </form>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var URL_ROWS = @json(route('sales-orders.rows'));
  var BASE = @json(url('sales-orders')) + '/';
  var PRINT = @json(url('van-salesorder')) + '/';
  var PROFORMA = @json(route('sales-quotes.create', ['kind' => 'proforma'])) + '?order=';
  var STAGES = @json($stages);
  var DEC = {{ (int) $dec }};
  var st = { tab: @json($tab), page: 1, per: 25, q: '', user_id: '', from: @json($from), to: @json($to), sort: 'date', dir: 'desc' };
  // (2026-12-09) a link (the dashboard) brings its filters; otherwise the last filters of this tab are kept
  var INIT = @json((object) $init);
  st.customer_id = ''; st.customer = ''; st.aged = '';
  if (location.search) { st = Object.assign(st, INIT); }
  else { try { var saved = JSON.parse(sessionStorage.getItem('sdState') || 'null'); if (saved) { st = Object.assign(st, saved, { page: saved.page || 1 }); } } catch (e) {} }
  var seq = 0, timer = null, fresh = 0;
  var $ = function (s) { return document.querySelector(s); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var cnt = function (v) { return Number(v || 0).toLocaleString(); };

  $('#sdQ').value = st.q; $('#sdUser').value = st.user_id; $('#sdFrom').value = st.from; $('#sdTo').value = st.to; $('#sdPer').value = String(st.per);

  function paint() {
    document.querySelectorAll('.sd-tab').forEach(function (b) { b.classList.toggle('on', b.dataset.tab === st.tab); });
    document.querySelectorAll('.sd-kpis .mz-kpi').forEach(function (k) { k.classList.toggle('on', k.dataset.tab === st.tab); });
    document.querySelectorAll('.sd-tbl th.sortable').forEach(function (th) { th.classList.toggle('on', th.dataset.k === st.sort); });
    var openTab = ['open', 'new', 'picking', 'to_invoice', 'part', 'late'].indexOf(st.tab) >= 0;
    $('#sdDates').classList.toggle('dim', openTab);
    var chips = '';
    if (st.customer_id) chips += '<button type="button" class="sd-chip" data-clear="customer">Customer: ' + esc(st.customer || ('#' + st.customer_id)) + ' <i class="mdi mdi-close"></i></button>';
    if (st.aged) { var a = String(st.aged).split('-'); chips += '<button type="button" class="sd-chip" data-clear="aged">Open ' + (+a[1] >= 100000 ? 'over ' + (a[0] - 1) : a[0] + '–' + a[1]) + ' days <i class="mdi mdi-close"></i></button>'; }
    $('#sdChips').innerHTML = chips; $('#sdChips').hidden = !chips;
  }

  function load() {
    paint();
    try { sessionStorage.setItem('sdState', JSON.stringify(st)); } catch (e) {}
    var my = ++seq;
    var p = new URLSearchParams({ tab: st.tab === 'late' ? 'open' : st.tab, late: st.tab === 'late' ? 1 : 0, page: st.page, per: st.per, q: st.q,
      user_id: st.user_id, from: st.from, to: st.to, sort: st.sort, dir: st.dir, customer_id: st.customer_id || '', aged: st.aged || '' });
    if (st.tab === 'all') p.set('tab', 'all');
    if (fresh) { p.set('fresh', 1); fresh = 0; }
    fetch(URL_ROWS + '?' + p.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (my === seq) render(j); })
      .catch(function () { if (my === seq) $('#sdBody').innerHTML = '<tr class="sd-empty"><td colspan="10">Could not load the orders. Try again.</td></tr>'; });
  }

  function render(j) {
    var k = j.kpi || {}, c = j.counts || {};
    $('#kOpen').textContent = cnt(k.open_n); $('#kOpenV').textContent = money(k.open_v) + ' still to invoice';
    $('#kNew').textContent = cnt(k.new_n); $('#kNewV').textContent = money(k.new_v);
    $('#kInv').textContent = cnt(k.inv_n); $('#kInvV').textContent = money(k.inv_v);
    $('#kLate').textContent = cnt(k.late_n);
    $('#kPer').textContent = cnt(k.period_n); $('#kPerV').textContent = money(k.period_v);
    document.querySelectorAll('#sdTabs i[data-c]').forEach(function (i) { i.textContent = cnt(c[i.dataset.c]); });

    var rows = j.rows || [];
    if (!rows.length) {
      $('#sdBody').innerHTML = '<tr class="sd-empty"><td colspan="10">' + (st.q ? 'No order matches “' + esc(st.q) + '”.' : 'No orders here.') + '</td></tr>';
    } else {
      $('#sdBody').innerHTML = rows.map(function (r) {
        var s = STAGES[r.stage] || ['', 'mute'];
        var more = '';
        more += '<a href="' + @json(route('sales-order.create')) + '?copy=' + r.id + '"><i class="mdi mdi-content-copy"></i> Copy as new order</a>';
        more += '<a href="' + PROFORMA + r.id + '"><i class="mdi mdi-file-document-arrow-right-outline"></i> Make proforma</a>';
        if (r.can_close) more += '<button type="button" data-act="close" data-id="' + r.id + '" data-no="' + esc(r.no) + '"><i class="mdi mdi-lock-outline"></i> Close order</button>';
        if (r.can_cancel) more += '<button type="button" class="danger" data-act="cancel" data-id="' + r.id + '" data-no="' + esc(r.no) + '"><i class="mdi mdi-close-circle-outline"></i> Cancel order</button>';
        return '<tr>'
          + '<td class="so"><a href="' + BASE + r.id + '">' + esc(r.no) + '</a>' + (r.po ? '<small>PO ' + esc(r.po) + '</small>' : '') + '</td>'
          + '<td style="white-space:nowrap">' + esc(r.date) + '</td>'
          + '<td class="cu"><b>' + esc(r.customer) + '</b>' + (r.code ? '<small>' + esc(r.code) + '</small>' : '') + '</td>'
          + '<td>' + esc(r.user || '—') + '</td>'
          + '<td style="white-space:nowrap">' + (r.delivery ? '<span class="' + (r.late ? 'sd-late' : '') + '">' + esc(r.delivery) + (r.late ? ' · late' : '') + '</span>' : '<span style="color:var(--muted)">—</span>') + '</td>'
          + '<td class="n">' + (r.cur ? '<small style="color:var(--muted)">' + esc(r.cur) + '</small> ' : '') + money(r.value) + '<small style="display:block;color:var(--muted);font-size:.7rem">' + r.lines + ' line' + (r.lines === 1 ? '' : 's') + '</small></td>'
          + '<td class="n">' + (r.remaining > 0 ? '<b>' + money(r.remaining) + '</b>' : '<span style="color:var(--muted)">—</span>') + '</td>'
          + '<td style="white-space:nowrap"><span class="sd-prog"><span style="width:' + Math.min(100, r.fill) + '%"></span></span><span class="sd-pct">' + r.fill + '%</span></td>'
          + '<td><span class="sd-pill ' + s[1] + '">' + esc(s[0]) + '</span></td>'
          + '<td><div class="sd-act">'
          +   '<a href="' + BASE + r.id + '" title="Open the order"><i class="mdi mdi-eye-outline"></i></a>'
          +   (r.can_edit ? '<a href="' + BASE + r.id + '/edit" title="Change the order"><i class="mdi mdi-pencil-outline"></i></a>' : '')
          +   '<a href="' + PRINT + r.id + '/print" target="_blank" title="Print"><i class="mdi mdi-printer-outline"></i></a>'
          +   '<div class="sd-menu"><button type="button" class="sd-more" data-id="' + r.id + '" title="More"><i class="mdi mdi-dots-horizontal"></i></button><div class="sd-drop">' + more + '</div></div>'
          + '</div></td></tr>';
      }).join('');
    }
    var from = j.total ? (j.page - 1) * j.per + 1 : 0, to = Math.min(j.total, j.page * j.per);
    $('#sdShowing').textContent = j.total ? ('Showing ' + from + '–' + to + ' of ' + cnt(j.total) + ' orders') : '';
    pager(j.total, j.per, j.page);
  }

  function pager(total, per, page) {
    var n = Math.max(1, Math.ceil(total / per)), h = '';
    var btn = function (p, label, on, dis) { return '<button type="button" data-p="' + p + '"' + (on ? ' class="on"' : '') + (dis ? ' disabled' : '') + '>' + label + '</button>'; };
    h += btn(page - 1, '‹', false, page <= 1);
    var pages = [1, page - 1, page, page + 1, n].filter(function (p, i, a) { return p >= 1 && p <= n && a.indexOf(p) === i; }).sort(function (a, b) { return a - b; });
    var prev = 0;
    pages.forEach(function (p) { if (p - prev > 1) h += '<span>…</span>'; h += btn(p, p, p === page, false); prev = p; });
    h += btn(page + 1, '›', false, page >= n);
    $('#sdPager').innerHTML = n > 1 ? h : '';
  }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('.sd-tab, .sd-kpis .mz-kpi');
    if (t) { st.tab = t.dataset.tab; st.page = 1; load(); return; }
    var pg = e.target.closest('#sdPager button');
    if (pg && !pg.disabled) { st.page = +pg.dataset.p; load(); return; }
    var th = e.target.closest('.sd-tbl th.sortable');
    if (th) { if (st.sort === th.dataset.k) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = th.dataset.k; st.dir = th.dataset.k === 'delivery' ? 'asc' : 'desc'; } st.page = 1; load(); return; }
    var more = e.target.closest('.sd-more');
    var dd = document.getElementById('sdDrop');
    if (more) {
      // one menu on the page body, placed at the button (the table's scroll box would cut it off)
      var same = dd.classList.contains('open') && dd.dataset.for === more.dataset.id;
      dd.classList.remove('open');
      if (same) return;
      dd.innerHTML = more.parentNode.querySelector('.sd-drop').innerHTML; dd.dataset.for = more.dataset.id;
      var r = more.getBoundingClientRect();
      dd.classList.add('open');
      dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = Math.max(8, r.right - dd.offsetWidth) + 'px';
      if (r.bottom + 4 + dd.offsetHeight > window.innerHeight - 8) dd.style.top = Math.max(8, r.top - dd.offsetHeight - 4) + 'px';
      return;
    }
    if (!e.target.closest('#sdDrop')) dd.classList.remove('open');
    var act = e.target.closest('[data-act]');
    if (act) {
      document.getElementById('sdDrop').classList.remove('open');
      var close = act.dataset.act === 'close';
      $('#sdDlgForm').action = BASE + act.dataset.id + '/' + act.dataset.act;
      $('#sdDlgT').textContent = (close ? 'Close ' : 'Cancel ') + act.dataset.no + '?';
      $('#sdDlgB').textContent = close
        ? 'What has not been invoiced will not be delivered, and the order leaves the open lists and backorders. Invoices already made stay as they are.'
        : 'The order is cancelled and leaves every list. It has no pick list, delivery note or invoice yet, so nothing else changes.';
      $('#sdDlgGo').textContent = close ? 'Close the order' : 'Cancel the order';
      $('#sdDlg').showModal();
    }
  });
  $('#sdChips').addEventListener('click', function (e) {
    var b = e.target.closest('[data-clear]'); if (!b) return;
    if (b.dataset.clear === 'customer') { st.customer_id = ''; st.customer = ''; } else { st.aged = ''; }
    st.page = 1; if (location.search) history.replaceState(null, '', location.pathname); load();
  });
  $('#sdQ').addEventListener('input', function () { clearTimeout(timer); var v = this.value.trim(); timer = setTimeout(function () { st.q = v; st.page = 1; load(); }, 300); });
  $('#sdUser').addEventListener('change', function () { st.user_id = this.value; st.page = 1; load(); });
  $('#sdFrom').addEventListener('change', function () { st.from = this.value; st.page = 1; load(); });
  $('#sdTo').addEventListener('change', function () { st.to = this.value; st.page = 1; load(); });
  $('#sdPer').addEventListener('change', function () { st.per = +this.value; st.page = 1; load(); });
  $('#sdRefresh').addEventListener('click', function () { fresh = 1; load(); });
  window.addEventListener('scroll', function () { document.getElementById('sdDrop').classList.remove('open'); }, true);
  load();
})();
</script>
@endsection
