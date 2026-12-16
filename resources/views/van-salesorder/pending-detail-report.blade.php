@extends('layouts.layout')
@section('content')
{{-- (2026-12-16) also lines delivered on a delivery note not invoiced yet (e.g. direct delivery, invoiced when complete);
     pending = ordered - invoiced - delivered not invoiced. --}}
{{-- (2026-12-04) Sales Backorders: order lines already invoiced but not delivered in full, so a pick list can be made for
     the rest. Rows load page by page (sales-backorders/rows); search, sort and paging do not reload the page, and the
     ticked lines are kept across pages. Customer code column removed. --}}
@include('partials.mz-style')
<style>
  .bo-kpis { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 700px) { .bo-kpis { grid-template-columns:minmax(0, 1fr); } }
  .bo-kpis .mz-kpi.sel { background:#eef2ff; border-color:#e0e7ff; } .bo-kpis .mz-kpi.sel b { color:#3730a3; }
  .bo-bar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; padding:10px 14px; border-bottom:1px solid var(--line); }
  .bo-left, .bo-right { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
  .bo-acts { white-space:nowrap; } .bo-acts .mz-btn { margin-left:4px; }
  .bo-bar .mz-btn { height:32px; padding:0 12px; font-size:.78rem; }
  .bo-bar .mz-btn[disabled] { opacity:.5; cursor:not-allowed; filter:none; }
  .bo-selinfo { font-size:.78rem; color:var(--muted); }
  .bo-selinfo b { color:#3730a3; }
  .bo-per { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 8px; font-size:.78rem; background:#fff; }
  .bo-tbl th.sortable { cursor:pointer; user-select:none; }
  .bo-tbl th.sortable:hover { color:var(--accent); }
  .bo-tbl th .bo-ar { font-size:.7rem; margin-left:3px; opacity:.35; }
  .bo-tbl th.on .bo-ar { opacity:1; color:var(--accent); }
  .bo-tbl td.ck, .bo-tbl th.ck { width:34px; text-align:center; }
  .bo-tbl input[type=checkbox] { width:15px; height:15px; cursor:pointer; accent-color:var(--accent); vertical-align:middle; }
  .bo-tbl tr.picked td { background:#f5f6ff; }
  .bo-tbl .so { font-weight:700; white-space:nowrap; }
  .bo-tbl .so a { color:#3730a3 !important; }
  .bo-tbl .so a:hover { text-decoration:underline; }
  .bo-tbl td.dt { white-space:nowrap; }
  .bo-tbl td.pend b { color:var(--amber); }
  .bo-foot { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; font-size:.78rem; color:var(--muted); }
  .bo-pager { display:flex; gap:4px; flex-wrap:wrap; }
  .bo-pager button { min-width:30px; height:30px; padding:0 8px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; font-size:.76rem; font-weight:600; color:#334155; cursor:pointer; }
  .bo-pager button:hover:not([disabled]) { border-color:#c9cdf8; color:var(--accent); }
  .bo-pager button.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .bo-pager button[disabled] { opacity:.45; cursor:default; }
  .bo-pager span { padding:0 4px; line-height:30px; }
  .bo-loading td { color:var(--muted); text-align:center; padding:26px 10px !important; }
  .bo-as { font-size:.72rem; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Sales Backorders</h1>
          <p>Sales order lines delivered in part (invoiced, or on a delivery note not invoiced yet) &mdash; tick lines to make a pick list for the rest, or use <b>Direct delivery</b> when the supplier delivers it to the customer</p>
        </div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="boExcel"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      <div class="bo-kpis">
        <div class="mz-kpi"><span>Backorder lines</span><b id="kLines">&ndash;</b><small id="kLinesNote">&nbsp;</small></div>
        <div class="mz-kpi"><span>Sales orders</span><b id="kOrders">&ndash;</b><small>with at least one backorder line</small></div>
        <div class="mz-kpi sel"><span>Selected for pick list</span><b id="kSel">0</b><small>lines ticked, on any page</small></div>
      </div>

      <div class="mz-card">
        <form id="boForm" action="{{ url('sale-to-detail-picklist.store') }}" method="post" style="margin:0">
          @csrf
          <div id="boHidden"></div>
          <div class="bo-bar">
            <div class="bo-left">
              <button type="submit" class="mz-btn pri" id="boCreate" disabled><i class="mdi mdi-clipboard-list-outline"></i> Create pick list</button>
              <button type="button" class="mz-btn" id="boClear" style="display:none">Clear selection</button>
              <span class="bo-selinfo" id="boSelInfo">Tick the lines to pick</span>
            </div>
            <div class="bo-right">
              <input type="search" class="mz-search" id="boQ" placeholder="Search SO, customer, product, user…" autocomplete="off">
              <select class="bo-per" id="boPer" title="Lines per page"><option>25</option><option>50</option><option>100</option></select>
              <button type="button" class="mz-btn" id="boRefresh" title="Load again"><i class="mdi mdi-refresh"></i></button>
            </div>
          </div>
        </form>

        <div class="mz-scroll">
          <table class="mz-tbl bo-tbl">
            <thead>
              <tr>
                <th class="ck"><input type="checkbox" id="boAll" title="Tick all on this page"></th>
                <th class="sortable" data-k="so_no">SO no<span class="bo-ar">&#8597;</span></th>
                <th class="sortable" data-k="date">Date<span class="bo-ar">&#8597;</span></th>
                <th class="sortable" data-k="customer">Customer<span class="bo-ar">&#8597;</span></th>
                <th class="sortable" data-k="user">User<span class="bo-ar">&#8597;</span></th>
                <th class="sortable" data-k="product">Product<span class="bo-ar">&#8597;</span></th>
                <th class="sortable" data-k="unit">Unit<span class="bo-ar">&#8597;</span></th>
                <th class="sortable n" data-k="ordered">Ordered<span class="bo-ar">&#8597;</span></th>
                <th class="sortable n" data-k="invoiced">Invoiced<span class="bo-ar">&#8597;</span></th>
                <th class="sortable n" data-k="open" title="Delivered on a delivery note, not invoiced yet">Delivered, not invoiced<span class="bo-ar">&#8597;</span></th>
                <th class="sortable n" data-k="pending">Pending<span class="bo-ar">&#8597;</span></th>
                <th></th>
              </tr>
            </thead>
            <tbody id="boBody"><tr class="bo-loading"><td colspan="12">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="bo-foot">
          <span id="boShowing"></span>
          <span class="bo-as" id="boAs"></span>
          <div class="bo-pager" id="boPager"></div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL_ROWS = @json(route('sales-backorders.rows'));
  var URL_CLOSE = @json(url('close')) + '/';
  var URL_SO = @json(url('van-salesorder')) + '/';
  var URL_DD = @json(\Illuminate\Support\Facades\Route::has('direct-delivery.create') ? route('direct-delivery.create') : null);   // (2026-12-16)
  var st = { page: 1, per: 25, q: '', sort: '', dir: 'desc' };
  var sel = {};                       // ticked line id -> 1 (kept across pages and searches)
  var last = null, timer = null, seq = 0;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  var qty = function (v) { v = Number(v) || 0; return (Math.round(v * 1000) / 1000).toLocaleString(undefined, { maximumFractionDigits: 3 }); };
  var nf = function (v) { return Number(v || 0).toLocaleString(); };

  function load(fresh) {
    var my = ++seq;
    var p = new URLSearchParams({ page: st.page, per: st.per, q: st.q, sort: st.sort, dir: st.dir });
    if (fresh) p.set('fresh', 1);
    $('boBody').style.opacity = last ? '.55' : '1';
    fetch(URL_ROWS + '?' + p.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (my !== seq) return;
        $('boBody').style.opacity = '1';
        if (d.error) { $('boBody').innerHTML = '<tr class="bo-loading"><td colspan="12">' + esc(d.error) + '</td></tr>'; return; }
        last = d; st.page = d.page; render(d);
      })
      .catch(function () {
        if (my !== seq) return;
        $('boBody').style.opacity = '1';
        $('boBody').innerHTML = '<tr class="bo-loading"><td colspan="12">Could not load the backorders. Check the connection and press refresh.</td></tr>';
      });
  }

  function render(d) {
    $('kLines').textContent = nf(d.total);
    $('kOrders').textContent = nf(d.orders);
    $('kLinesNote').textContent = d.filtered !== d.total ? nf(d.filtered) + ' match the search' : 'delivered in part';
    $('boAs').textContent = 'as of ' + d.at;
    if (!d.rows.length) {
      $('boBody').innerHTML = '<tr><td colspan="12" class="mz-empty">' + (st.q ? 'No backorder line matches "' + esc(st.q) + '".' : 'No backorders: every order line with a delivery is delivered in full.') + '</td></tr>';
    } else {
      $('boBody').innerHTML = d.rows.map(function (r) {
        var on = !!sel[r.id], pend = r.pending != null ? r.pending : r.ordered - r.invoiced;
        return '<tr class="' + (on ? 'picked' : '') + '" data-id="' + r.id + '">'
          + '<td class="ck"><input type="checkbox" class="boCk" value="' + r.id + '"' + (on ? ' checked' : '') + ' aria-label="Select line"></td>'
          + '<td class="so"><a href="' + URL_SO + r.so_id + '/view" target="_blank" rel="noopener" title="Open the sales order">' + esc(r.so_no) + '</a></td>'
          + '<td class="dt">' + esc(r.date_txt) + '</td>'
          + '<td>' + esc(r.customer) + '</td>'
          + '<td>' + esc(r.user) + '</td>'
          + '<td>' + esc(r.product) + '</td>'
          + '<td>' + esc(r.unit) + '</td>'
          + '<td class="n">' + qty(r.ordered) + '</td>'
          + '<td class="n">' + qty(r.invoiced) + '</td>'
          + '<td class="n">' + (r.open ? qty(r.open) : '&ndash;') + '</td>'
          + '<td class="n pend"><b>' + qty(pend) + '</b></td>'
          + '<td class="n bo-acts">'
          + (URL_DD ? '<a class="mz-btn" href="' + URL_DD + '?so_id=' + r.so_id + '" title="The supplier delivers the rest straight to the customer">Direct delivery</a> ' : '')
          + '<a class="mz-btn warn boClose" href="' + URL_CLOSE + r.id + '/so" data-so="' + esc(r.so_no) + '">Close SO</a></td>'
          + '</tr>';
      }).join('');
    }
    var a = (d.page - 1) * d.per + 1, b = Math.min(d.page * d.per, d.filtered);
    $('boShowing').textContent = d.filtered ? ('Showing ' + nf(a) + '–' + nf(b) + ' of ' + nf(d.filtered) + ' lines') : '';
    pager(d);
    syncAll(); syncSel();
    document.querySelectorAll('.bo-tbl th.sortable').forEach(function (th) {
      var on = th.dataset.k === st.sort;
      th.classList.toggle('on', on);
      th.querySelector('.bo-ar').innerHTML = on ? (st.dir === 'asc' ? '&#9650;' : '&#9660;') : '&#8597;';
    });
  }

  function pager(d) {
    var h = [], p = d.page, n = d.pages;
    var btn = function (label, page, opts) { opts = opts || {}; h.push('<button type="button" data-p="' + page + '"' + (opts.on ? ' class="on"' : '') + (opts.dis ? ' disabled' : '') + '>' + label + '</button>'); };
    btn('&lsaquo;', p - 1, { dis: p <= 1 });
    var pages = [1, n, p - 1, p, p + 1].filter(function (x, i, arr) { return x >= 1 && x <= n && arr.indexOf(x) === i; }).sort(function (x, y) { return x - y; });
    var prev = 0;
    pages.forEach(function (x) { if (x - prev > 1) h.push('<span>…</span>'); btn(x, x, { on: x === p }); prev = x; });
    btn('&rsaquo;', p + 1, { dis: p >= n });
    $('boPager').innerHTML = n > 1 ? h.join('') : '';
  }

  function syncSel() {
    var ids = Object.keys(sel), n = ids.length;
    $('kSel').textContent = nf(n);
    $('boCreate').disabled = n === 0;
    $('boClear').style.display = n ? '' : 'none';
    $('boSelInfo').innerHTML = n ? '<b>' + nf(n) + '</b> line' + (n === 1 ? '' : 's') + ' selected' : 'Tick the lines to pick';
  }
  function syncAll() {
    var cks = document.querySelectorAll('.boCk'), all = cks.length > 0, any = false;
    cks.forEach(function (c) { if (c.checked) any = true; else all = false; });
    $('boAll').checked = all; $('boAll').indeterminate = any && !all;
  }
  function tick(c) {
    var id = c.value;
    if (c.checked) sel[id] = 1; else delete sel[id];
    c.closest('tr').classList.toggle('picked', c.checked);
  }

  $('boBody').addEventListener('change', function (e) {
    if (!e.target.classList.contains('boCk')) return;
    tick(e.target); syncAll(); syncSel();
  });
  $('boBody').addEventListener('click', function (e) {
    var a = e.target.closest('.boClose');
    if (a && !confirm('Close sales order ' + a.dataset.so + '?\nAll its lines leave the backorder list.')) e.preventDefault();
  });
  $('boAll').addEventListener('change', function () {
    var on = this.checked;
    document.querySelectorAll('.boCk').forEach(function (c) { c.checked = on; tick(c); });
    syncSel();
  });
  $('boClear').addEventListener('click', function () {
    sel = {};
    document.querySelectorAll('.boCk').forEach(function (c) { c.checked = false; c.closest('tr').classList.remove('picked'); });
    syncAll(); syncSel();
  });
  $('boPager').addEventListener('click', function (e) {
    var b = e.target.closest('button[data-p]');
    if (!b || b.disabled) return;
    st.page = +b.dataset.p; load();
  });
  document.querySelectorAll('.bo-tbl th.sortable').forEach(function (th) {
    th.addEventListener('click', function () {
      var k = th.dataset.k;
      if (st.sort === k) st.dir = st.dir === 'asc' ? 'desc' : 'asc';
      else { st.sort = k; st.dir = ['so_no', 'customer', 'user', 'product', 'unit'].indexOf(k) >= 0 ? 'asc' : 'desc'; }
      st.page = 1; load();
    });
  });
  $('boQ').addEventListener('input', function () {
    clearTimeout(timer);
    var v = this.value.trim();
    timer = setTimeout(function () { st.q = v; st.page = 1; load(); }, 300);
  });
  $('boPer').addEventListener('change', function () { st.per = +this.value; st.page = 1; load(); });
  $('boRefresh').addEventListener('click', function () { load(true); });

  $('boForm').addEventListener('submit', function (e) {
    var ids = Object.keys(sel);
    if (!ids.length) { e.preventDefault(); return; }
    $('boHidden').innerHTML = ids.map(function (id) { return '<input type="hidden" name="order_id[' + Number(id) + ']" value="on">'; }).join('');
    $('boCreate').disabled = true;
    $('boCreate').innerHTML = 'Creating…';
  });

  // Excel: every line that matches the search, in the current order
  $('boExcel').addEventListener('click', function () {
    var btn = this; btn.disabled = true;
    var p = new URLSearchParams({ all: 1, q: st.q, sort: st.sort, dir: st.dir });
    fetch(URL_ROWS + '?' + p.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var head = ['SO No', 'Date', 'Customer', 'User', 'Product', 'Unit', 'Ordered Qty', 'Invoiced Qty', 'Delivered Not Invoiced', 'Pending Qty'];
        var data = (d.rows || []).map(function (r) { return [r.so_no, r.date_txt, r.customer, r.user, r.product, r.unit, r.ordered, r.invoiced, r.open || 0, Math.round((r.pending != null ? r.pending : r.ordered - r.invoiced) * 1000) / 1000]; });
        if (window.XLSX) {
          var ws = XLSX.utils.aoa_to_sheet([head].concat(data));
          var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Backorders');
          XLSX.writeFile(wb, 'Sales Backorders.xlsx');
        } else {
          var csv = [head].concat(data).map(function (row) { return row.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
          var a = document.createElement('a');
          a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' }));
          a.download = 'Sales Backorders.csv'; a.click();
        }
      })
      .catch(function () { alert('Could not export the backorders.'); })
      .finally(function () { btn.disabled = false; });
  });

  load();
})();
</script>
@endsection
