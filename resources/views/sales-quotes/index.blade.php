@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Quotations & proformas: both lists on one desk, Open / Ordered / Cancelled, with the way on to a
     proforma or a sales order. Replaces the Quotation and Proforma Invoice lists. --}}
@include('partials.mz-style')
<style>
  .sq-kinds { display:inline-flex; background:#eef0f6; border-radius:11px; padding:3px; gap:2px; }
  .sq-kinds button { border:0; background:transparent; border-radius:9px; padding:7px 16px; font-size:.82rem; font-weight:700; color:#475569; cursor:pointer; }
  .sq-kinds button.on { background:#fff; color:#3730a3; box-shadow:0 1px 3px rgba(15,23,42,.12); }
  .sq-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin:10px 0; }
  @media (max-width: 900px) { .sq-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .sq-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; padding:10px 14px; border-bottom:1px solid var(--line); }
  .sq-bar > div { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .sq-in { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.78rem; background:#fff; color:#0f172a; }
  .sq-tab { border:1px solid #e3e7ef; background:#fff; border-radius:999px; padding:5px 12px; font-size:.78rem; font-weight:600; color:#334155; cursor:pointer; display:inline-flex; gap:6px; }
  .sq-tab i { font-style:normal; font-size:.7rem; background:#f1f5f9; color:#475569; border-radius:999px; padding:1px 7px; }
  .sq-tab.on { background:var(--accent); border-color:var(--accent); color:#fff; } .sq-tab.on i { background:rgba(255,255,255,.22); color:#fff; }
  .sq-tbl td { vertical-align:middle; }
  .sq-tbl .lk { font-weight:700; color:#3730a3 !important; white-space:nowrap; } .sq-tbl .lk:hover { text-decoration:underline; }
  .sq-tbl small { display:block; font-size:.7rem; color:var(--muted); }
  .sq-tbl th.sortable { cursor:pointer; } .sq-tbl th.on, .sq-tbl th.sortable:hover { color:var(--accent); }
  .sq-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; }
  .sq-pill.open { background:#fef3c7; color:#92400e; } .sq-pill.ordered { background:#dcfce7; color:#166534; } .sq-pill.cancelled { background:#fee2e2; color:#b91c1c; }
  .sq-act { display:flex; gap:4px; justify-content:flex-end; white-space:nowrap; }
  .sq-act a, .sq-act button { height:28px; min-width:28px; padding:0 8px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; color:#334155 !important; font-size:.74rem; font-weight:600; display:inline-flex; align-items:center; gap:4px; cursor:pointer; text-decoration:none !important; }
  .sq-act a:hover, .sq-act button:hover { border-color:#c7cbf6; color:var(--accent) !important; }
  .sq-act .pri { background:var(--accent); border-color:var(--accent); color:#fff !important; } .sq-act .pri:hover { color:#fff !important; filter:brightness(1.07); }
  .sq-drop { --accent:var(--mz-accent, #4f46e5); display:none; position:fixed; z-index:1050; background:#fff; border:1px solid #e3e7ef; border-radius:10px; box-shadow:0 12px 30px rgba(15,23,42,.14); min-width:190px; padding:5px; }
  .sq-drop.open { display:block; }
  .sq-drop a, .sq-drop button { width:100%; display:flex; align-items:center; gap:6px; height:32px; padding:0 10px; border:0; background:#fff; color:#334155 !important; font-size:.78rem; font-weight:600; cursor:pointer; text-decoration:none !important; border-radius:7px; text-align:left; }
  .sq-drop a:hover, .sq-drop button:hover { background:#f5f6ff; color:var(--accent) !important; } .sq-drop .danger:hover { background:#fef2f2; color:#b91c1c !important; }
  .sq-foot { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; font-size:.78rem; color:var(--muted); }
  .sq-pager { display:flex; gap:4px; } .sq-pager button { min-width:30px; height:30px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; font-size:.76rem; font-weight:600; cursor:pointer; }
  .sq-pager button.on { background:var(--accent); border-color:var(--accent); color:#fff; } .sq-pager button[disabled] { opacity:.45; }
  .sq-empty td { text-align:center; color:var(--muted); padding:34px 10px !important; }
  .sq-note { font-size:.76rem; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:8px 12px; margin-bottom:10px; }
  dialog.sq-dlg { --accent:var(--mz-accent, #4f46e5); border:0; border-radius:14px; padding:0; width:min(420px, 94vw); box-shadow:0 30px 80px rgba(15,23,42,.35); }
  dialog.sq-dlg::backdrop { background:rgba(15,23,42,.45); }
  .sq-dlg .sq-dh { padding:14px 18px; background:var(--accent); color:#fff; font-weight:700; } .sq-dlg .sq-db { padding:16px 18px; font-size:.86rem; color:#334155; }
  .sq-dlg .sq-df { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Quotations &amp; proformas</h1><p>Offers to customers, and the way on to a proforma or a sales order</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('sales-orders') }}"><i class="mdi mdi-cart-outline"></i> Sales orders</a>
          <a class="mz-hb solid" id="sqNew" href="{{ route('sales-quotes.create', ['kind' => 'quotation']) }}"><i class="mdi mdi-plus"></i> <span>New quotation</span></a>
        </div>
      </div>
      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert">{{ $m }}</div>@endif
      @unless($linked)<div class="sq-note">Run SQL 24 so that quotations turned into sales orders show as <b>Ordered</b> (until then every live one is Open).</div>@endunless

      <div class="sq-kinds" id="sqKinds"><button type="button" data-kind="quotation">Quotations</button><button type="button" data-kind="proforma">Proformas</button></div>
      <div class="sq-kpis">
        <div class="mz-kpi amber"><span>Open</span><b id="kOpen">&ndash;</b><small id="kOpenV">&nbsp;</small></div>
        <div class="mz-kpi good"><span>Ordered</span><b id="kOrd">&ndash;</b><small id="kOrdV">&nbsp;</small></div>
        <div class="mz-kpi"><span>Won rate</span><b id="kWon">&ndash;</b><small>ordered of open + ordered, in the period</small></div>
        <div class="mz-kpi"><span>In the period</span><b id="kN">&ndash;</b><small id="kV">&nbsp;</small></div>
      </div>

      <div class="mz-card">
        <div class="sq-bar">
          <div id="sqTabs">
            <button type="button" class="sq-tab" data-st="open">Open <i data-c="open">·</i></button>
            <button type="button" class="sq-tab" data-st="ordered">Ordered <i data-c="ordered">·</i></button>
            <button type="button" class="sq-tab" data-st="cancelled">Cancelled <i data-c="cancelled">·</i></button>
            <button type="button" class="sq-tab" data-st="all">All <i data-c="all">·</i></button>
          </div>
          <div>
            <input type="search" class="mz-search" id="sqQ" placeholder="Search number or customer…" autocomplete="off">
            <select class="sq-in" id="sqUser"><option value="">Everyone</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
            <input type="date" class="sq-in" id="sqFrom" value="{{ $from }}"> <span style="font-size:.75rem;color:var(--muted)">to</span> <input type="date" class="sq-in" id="sqTo" value="{{ $to }}">
          </div>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl sq-tbl">
            <thead><tr>
              <th class="sortable" data-k="no">Number</th><th class="sortable" data-k="date">Date</th><th class="sortable" data-k="customer">Customer</th><th>By</th>
              <th class="n sortable" data-k="value">Value</th><th>Status</th><th></th>
            </tr></thead>
            <tbody id="sqBody"><tr class="sq-empty"><td colspan="7">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="sq-foot"><span id="sqShowing"></span><div class="sq-pager" id="sqPager"></div></div>
      </div>
    </div>
  </div>
</div>
<div class="sq-drop" id="sqDrop"></div>
<dialog class="sq-dlg" id="sqDlg">
  <form method="post" id="sqDlgForm">@csrf
    <div class="sq-dh" id="sqDlgT"></div>
    <div class="sq-db">It leaves the open list. Nothing else changes (a quotation or proforma posts nothing).</div>
    <div class="sq-df"><button type="button" class="mz-btn" onclick="document.getElementById('sqDlg').close()">Keep it</button><button type="submit" class="mz-btn pri">Cancel it</button></div>
  </form>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var URL_ROWS = @json(route('sales-quotes.rows'));
  var BASE = @json(url('sales-quotes')) + '/';
  var SO_NEW = @json(route('sales-order.create'));
  var SO = @json(url('sales-orders')) + '/';
  var VIEW = { quotation: @json(url('sales-quotation.view')) + '/', proforma: @json(url('proforma-invoice.view')) + '/' };
  var PRINT = { quotation: @json(url('sales-quotation')) + '/', proforma: @json(url('proforma-invoice')) + '/' };
  var DEC = {{ (int) $dec }};
  var st = { kind: @json($kind), status: 'open', page: 1, per: 25, q: '', user_id: '', from: @json($from), to: @json($to), sort: 'no', dir: 'desc' };
  var seq = 0, timer = null;
  var $ = function (s) { return document.querySelector(s); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var LABEL = { open: 'Open', ordered: 'Ordered', cancelled: 'Cancelled' };

  function paint() {
    document.querySelectorAll('#sqKinds button').forEach(function (b) { b.classList.toggle('on', b.dataset.kind === st.kind); });
    document.querySelectorAll('.sq-tab').forEach(function (b) { b.classList.toggle('on', b.dataset.st === st.status); });
    document.querySelectorAll('.sq-tbl th.sortable').forEach(function (th) { th.classList.toggle('on', th.dataset.k === st.sort); });
    $('#sqNew').href = BASE + st.kind + '/new'; $('#sqNew span').textContent = st.kind === 'quotation' ? 'New quotation' : 'New proforma';
  }
  function load() {
    paint();
    var my = ++seq;
    fetch(URL_ROWS + '?' + new URLSearchParams(st).toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (j) { if (my === seq) render(j); })
      .catch(function () { if (my === seq) $('#sqBody').innerHTML = '<tr class="sq-empty"><td colspan="7">Could not load. Try again.</td></tr>'; });
  }
  function more(r) {
    var h = '';
    if (r.state === 'open') {
      h += '<a href="' + SO_NEW + '?' + (st.kind === 'quotation' ? 'quote' : 'proforma') + '=' + r.id + '"><i class="mdi mdi-cart-arrow-right"></i> Make sales order</a>';
      if (st.kind === 'quotation') h += '<a href="' + BASE + 'proforma/new?quote=' + r.id + '"><i class="mdi mdi-file-document-arrow-right-outline"></i> Make proforma</a>';
      h += '<a href="' + BASE + st.kind + '/' + r.id + '/edit"><i class="mdi mdi-pencil-outline"></i> Change</a>';
    }
    h += '<a href="' + BASE + st.kind + '/new?copy=' + r.id + '"><i class="mdi mdi-content-copy"></i> Copy as new</a>';
    h += '<a href="' + PRINT[st.kind] + r.id + '/print_without_logo" target="_blank"><i class="mdi mdi-printer-outline"></i> Print without logo</a>';
    if (r.state === 'open') h += '<button type="button" class="danger" data-cancel="' + r.id + '" data-no="' + esc(r.no) + '"><i class="mdi mdi-close-circle-outline"></i> Cancel</button>';
    return h;
  }
  function render(j) {
    var k = j.kpi || {}, c = j.counts || {};
    $('#kOpen').textContent = k.open_n; $('#kOpenV').textContent = money(k.open_v);
    $('#kOrd').textContent = k.ord_n; $('#kOrdV').textContent = money(k.ord_v);
    $('#kWon').textContent = k.won + '%'; $('#kN').textContent = k.n; $('#kV').textContent = money(k.v);
    document.querySelectorAll('#sqTabs i[data-c]').forEach(function (i) { i.textContent = c[i.dataset.c] || 0; });
    var rows = j.rows || [];
    $('#sqBody').innerHTML = rows.length ? rows.map(function (r) {
      var sub = r.so ? '<small>→ <a href="' + SO + r.so_id + '">' + esc(r.so) + '</a></small>' : (r.proforma ? '<small>→ proforma ' + esc(r.proforma) + '</small>' : (r.from_quote ? '<small>from ' + esc(r.from_quote) + '</small>' : ''));
      return '<tr><td><a class="lk" href="' + VIEW[st.kind] + r.id + '" target="_blank">' + esc(r.no) + '</a><small>' + r.lines + ' line' + (r.lines === 1 ? '' : 's') + '</small></td>'
        + '<td style="white-space:nowrap">' + esc(r.date) + '</td><td><b>' + esc(r.customer) + '</b>' + (r.code ? '<small>' + esc(r.code) + '</small>' : '') + '</td>'
        + '<td>' + esc(r.user || '—') + '</td><td class="n">' + (r.cur ? '<small style="display:inline;color:var(--muted)">' + esc(r.cur) + '</small> ' : '') + money(r.value) + '</td>'
        + '<td><span class="sq-pill ' + r.state + '">' + LABEL[r.state] + '</span>' + sub + '</td>'
        + '<td><div class="sq-act">' + (r.state === 'open' ? '<a class="pri" href="' + SO_NEW + '?' + (st.kind === 'quotation' ? 'quote' : 'proforma') + '=' + r.id + '" title="Make a sales order from it"><i class="mdi mdi-cart-arrow-right"></i> Order</a>' : '')
        + '<a href="' + PRINT[st.kind] + r.id + '/print_logo" target="_blank" title="Print"><i class="mdi mdi-printer-outline"></i></a>'
        + '<button type="button" class="sq-more" data-id="' + r.id + '" title="More"><i class="mdi mdi-dots-horizontal"></i></button><template>' + more(r) + '</template></div></td></tr>';
    }).join('') : '<tr class="sq-empty"><td colspan="7">Nothing here for these dates.</td></tr>';
    var from = j.total ? (j.page - 1) * j.per + 1 : 0, to = Math.min(j.total, j.page * j.per);
    $('#sqShowing').textContent = j.total ? 'Showing ' + from + '–' + to + ' of ' + j.total : '';
    var pages = Math.max(1, Math.ceil(j.total / j.per)), h = '';
    if (pages > 1) for (var p = Math.max(1, j.page - 2); p <= Math.min(pages, j.page + 2); p++) h += '<button type="button" data-p="' + p + '"' + (p === j.page ? ' class="on"' : '') + '>' + p + '</button>';
    $('#sqPager').innerHTML = h;
  }
  document.addEventListener('click', function (e) {
    var dd = $('#sqDrop'), m = e.target.closest('.sq-more');
    if (m) { var same = dd.classList.contains('open') && dd.dataset.for === m.dataset.id; dd.classList.remove('open'); if (same) return;
      dd.innerHTML = m.nextElementSibling.innerHTML; dd.dataset.for = m.dataset.id; dd.classList.add('open');
      var r = m.getBoundingClientRect(); dd.style.top = (r.bottom + 4) + 'px'; dd.style.left = Math.max(8, r.right - dd.offsetWidth) + 'px';
      if (r.bottom + dd.offsetHeight > window.innerHeight - 8) dd.style.top = Math.max(8, r.top - dd.offsetHeight - 4) + 'px'; return; }
    if (!e.target.closest('#sqDrop')) dd.classList.remove('open');
    var cx = e.target.closest('[data-cancel]');
    if (cx) { dd.classList.remove('open'); $('#sqDlgForm').action = BASE + st.kind + '/' + cx.dataset.cancel + '/cancel'; $('#sqDlgT').textContent = 'Cancel ' + cx.dataset.no + '?'; $('#sqDlg').showModal(); return; }
    var kb = e.target.closest('#sqKinds button'); if (kb) { st.kind = kb.dataset.kind; st.page = 1; load(); return; }
    var tb = e.target.closest('.sq-tab'); if (tb) { st.status = tb.dataset.st; st.page = 1; load(); return; }
    var pg = e.target.closest('#sqPager button'); if (pg) { st.page = +pg.dataset.p; load(); return; }
    var th = e.target.closest('.sq-tbl th.sortable'); if (th) { if (st.sort === th.dataset.k) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = th.dataset.k; st.dir = 'desc'; } load(); }
  });
  window.addEventListener('scroll', function () { $('#sqDrop').classList.remove('open'); }, true);
  $('#sqQ').addEventListener('input', function () { clearTimeout(timer); var v = this.value.trim(); timer = setTimeout(function () { st.q = v; st.page = 1; load(); }, 300); });
  [['#sqUser', 'user_id'], ['#sqFrom', 'from'], ['#sqTo', 'to']].forEach(function (x) { $(x[0]).addEventListener('change', function () { st[x[1]] = this.value; st.page = 1; load(); }); });
  load();
})();
</script>
@endsection
