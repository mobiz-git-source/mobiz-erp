@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Deliveries board: the steps from a confirmed order to its invoice, one tab each. Ticked rows (kept
     across pages) go to the same saves as before: pick list, schedule, invoice confirmation; a delivery note is made
     on its own page from the pick list. Replaces Create PickList, Delivery Note, Delivery Schedule / Reschedule,
     Invoice Confirmation and DN Cancel. --}}
@include('partials.mz-style')
<style>
  .dv-flow { display:grid; grid-template-columns:repeat(5, minmax(0, 1fr)); gap:8px; margin-bottom:10px; }
  @media (max-width: 1000px) { .dv-flow { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .dv-step { position:relative; background:#fff; border:1px solid var(--line); border-radius:14px; padding:12px 14px 11px; cursor:pointer; transition:border-color .15s, box-shadow .15s; text-align:left; }
  .dv-step:hover { border-color:#c7cbf6; }
  .dv-step.on { border-color:var(--accent); box-shadow:0 0 0 3px #e0e7ff; }
  .dv-step .dv-n { font-size:.66rem; font-weight:800; letter-spacing:.08em; color:var(--muted); text-transform:uppercase; }
  .dv-step b { display:block; font-size:1.5rem; font-weight:800; color:#0f172a; line-height:1.15; margin-top:2px; }
  .dv-step small { display:block; font-size:.72rem; color:var(--muted); min-height:1em; }
  .dv-step small.warn { color:#b45309; font-weight:700; } .dv-step small.bad { color:#b91c1c; font-weight:700; }
  .dv-step:not(:last-child):after { content:"›"; position:absolute; right:-9px; top:50%; transform:translateY(-50%); width:16px; height:16px; line-height:14px; text-align:center; border-radius:50%; background:#fff; border:1px solid var(--line); color:#94a3b8; font-weight:800; z-index:1; font-size:.8rem; }
  @media (max-width: 1000px) { .dv-step:after { display:none; } }
  .dv-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; padding:10px 14px; border-bottom:1px solid var(--line); }
  .dv-bar .dv-l, .dv-bar .dv-r { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .dv-in { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.78rem; background:#fff; color:#0f172a; }
  .dv-act { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; background:#f8f9ff; border-bottom:1px solid var(--line); }
  .dv-act .dv-sel { font-size:.78rem; color:var(--muted); } .dv-act .dv-sel b { color:#3730a3; }
  .dv-act .mz-btn[disabled] { opacity:.5; cursor:not-allowed; filter:none; }
  .dv-act .dv-help { font-size:.76rem; color:var(--muted); margin-left:auto; }
  .dv-tbl td { vertical-align:middle; }
  .dv-tbl td.ck, .dv-tbl th.ck { width:34px; text-align:center; }
  .dv-tbl input[type=checkbox] { width:15px; height:15px; accent-color:var(--accent); cursor:pointer; vertical-align:middle; }
  .dv-tbl tr.picked td { background:#f5f6ff; }
  .dv-tbl .lk { font-weight:700; color:#3730a3 !important; white-space:nowrap; }
  .dv-tbl .lk:hover { text-decoration:underline; }
  .dv-tbl small { display:block; font-size:.7rem; color:var(--muted); }
  .dv-tbl th.sortable { cursor:pointer; user-select:none; } .dv-tbl th.sortable:hover, .dv-tbl th.on { color:var(--accent); }
  .dv-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; }
  .dv-pill.good { background:#dcfce7; color:#166534; } .dv-pill.amber { background:#fef3c7; color:#92400e; } .dv-pill.blue { background:#e0e7ff; color:#3730a3; }
  .dv-pill.bad { background:#fee2e2; color:#b91c1c; } .dv-pill.mute { background:#f1f5f9; color:#475569; }
  .dv-late { color:#b91c1c; font-weight:700; } .dv-today { color:#3730a3; font-weight:700; }
  .dv-rb { display:flex; gap:4px; justify-content:flex-end; white-space:nowrap; }
  .dv-rb a, .dv-rb button { height:28px; padding:0 9px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; color:#334155 !important; font-size:.74rem; font-weight:600;
    display:inline-flex; align-items:center; gap:4px; cursor:pointer; text-decoration:none !important; }
  .dv-rb a:hover, .dv-rb button:hover { border-color:#c7cbf6; color:var(--accent) !important; }
  .dv-rb .pri { background:var(--accent); border-color:var(--accent); color:#fff !important; }
  .dv-rb .pri:hover { color:#fff !important; filter:brightness(1.07); }
  .dv-rb .danger:hover { border-color:#fecaca; color:#b91c1c !important; }
  .dv-foot { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; font-size:.78rem; color:var(--muted); }
  .dv-pager { display:flex; gap:4px; flex-wrap:wrap; }
  .dv-pager button { min-width:30px; height:30px; padding:0 8px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; font-size:.76rem; font-weight:600; color:#334155; cursor:pointer; }
  .dv-pager button.on { background:var(--accent); border-color:var(--accent); color:#fff; } .dv-pager button[disabled] { opacity:.45; cursor:default; }
  .dv-empty td { text-align:center; color:var(--muted); padding:34px 10px !important; }
  dialog.dv-dlg { --accent:var(--mz-accent, #4f46e5); border:0; border-radius:14px; padding:0; width:min(440px, 94vw); box-shadow:0 30px 80px rgba(15,23,42,.35); }
  dialog.dv-dlg::backdrop { background:rgba(15,23,42,.45); }
  .dv-dlg .dv-dh { padding:14px 18px; background:var(--accent); color:#fff; font-weight:700; }
  .dv-dlg .dv-db { padding:16px 18px; font-size:.86rem; color:#334155; line-height:1.5; }
  .dv-dlg .dv-df { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Deliveries</h1>
          <p>From confirmed order to invoice: pick, deliver, schedule, invoice &mdash; tick the rows and move them on</p>
        </div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ url('picklists') }}"><i class="mdi mdi-clipboard-list-outline"></i> Pick lists</a>
          <a class="mz-hb" href="{{ url('delivery-report') }}"><i class="mdi mdi-truck-delivery-outline"></i> Delivery report</a>
          <a class="mz-hb" href="{{ url('sales-order-dashboard') }}"><i class="mdi mdi-view-dashboard-outline"></i> SO dashboard</a>
        </div>
      </div>

      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert">{{ $m }}</div>@endif

      <div class="dv-flow" id="dvFlow">
        @foreach($tabs as $k => $label)
          <button type="button" class="dv-step" data-tab="{{ $k }}">
            <span class="dv-n">{{ $loop->iteration }} · {{ $label }}</span>
            <b data-c="{{ $k }}">&ndash;</b>
            <small data-s="{{ $k }}">&nbsp;</small>
          </button>
        @endforeach
      </div>

      <div class="mz-card">
        <div class="dv-bar">
          <div class="dv-l">
            <input type="search" class="mz-search" id="dvQ" placeholder="Search SO, pick list, DN, customer…" autocomplete="off">
            <select class="dv-in" id="dvUser"><option value="">All sales executives</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
            <select class="dv-in" id="dvDriver" style="display:none"><option value="">All drivers</option>@foreach($drivers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
            <select class="dv-in" id="dvWhen"><option value="">Any date</option><option value="today">Due today</option><option value="late">Late</option></select>
          </div>
          <div class="dv-r">
            <select class="dv-in" id="dvPer" title="Rows per page"><option>25</option><option selected>50</option><option>100</option></select>
            <button type="button" class="mz-btn" id="dvRefresh" title="Load again"><i class="mdi mdi-refresh"></i></button>
          </div>
        </div>

        {{-- the step's button: the same saves as the old screens --}}
        <form method="post" id="dvPickForm" action="{{ url('sale-to-picklist.store') }}" class="dv-act" data-for="pick">
          @csrf<div class="dv-hidden"></div>
          <button type="submit" class="mz-btn pri" disabled><i class="mdi mdi-clipboard-list-outline"></i> Create pick list</button>
          <span class="dv-sel">Tick the orders to pick together</span>
          <span class="dv-help">One pick list for all ticked orders</span>
        </form>
        <div class="dv-act" data-for="deliver">
          <span class="dv-sel">Make the delivery note of each pick list (it reads what was picked in the app).</span>
          <span class="dv-help"><span class="dv-pill good">picked</span> = picking done in the app</span>
        </div>
        <form method="post" id="dvSchedForm" action="{{ url('sale-to-schedule.store') }}" class="dv-act" data-for="schedule out">
          @csrf<div class="dv-hidden"></div>
          <select class="dv-in" name="driver_id" required><option value="">Driver…</option>@foreach($drivers as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
          <input type="date" class="dv-in" name="schedule_date" required value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}">
          <button type="submit" class="mz-btn pri" disabled><i class="mdi mdi-calendar-check-outline"></i> <span class="dv-verb">Schedule</span></button>
          <span class="dv-sel">Tick the delivery notes</span>
        </form>
        <form method="get" id="dvInvForm" action="{{ url('sale-to-confirm') }}" class="dv-act" data-for="invoice">
          <div class="dv-hidden"></div>
          <button type="submit" class="mz-btn pri" disabled><i class="mdi mdi-receipt-text-check-outline"></i> Confirm invoice</button>
          <span class="dv-sel">Tick the delivery notes to invoice</span>
          <span class="dv-help">Credit checks and approvals work as before</span>
        </form>

        <div class="mz-scroll">
          <table class="mz-tbl dv-tbl">
            <thead id="dvHead"></thead>
            <tbody id="dvBody"><tr class="dv-empty"><td>Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="dv-foot"><span id="dvShowing"></span><div class="dv-pager" id="dvPager"></div></div>
      </div>
    </div>
  </div>
</div>

<dialog class="dv-dlg" id="dvDlg">
  <form method="post" id="dvDlgForm">
    @csrf
    <div class="dv-dh" id="dvDlgT"></div>
    <div class="dv-db">The delivered quantities go back to the order and its pick list waits for a new delivery note under <b>To deliver</b>. Stock and accounts are not touched (a delivery note posts neither).</div>
    <div class="dv-df">
      <button type="button" class="mz-btn" onclick="document.getElementById('dvDlg').close()">Keep it</button>
      <button type="submit" class="mz-btn pri">Cancel the delivery note</button>
    </div>
  </form>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var URL_ROWS = @json(route('deliveries.rows'));
  var SO = @json(url('van-salesorder')) + '/';
  var PL = @json(url('picklist')) + '/';
  var DN_NEW = @json(url('delivery-note')) + '/';
  var DN_CANCEL = @json(url('deliveries/dn')) + '/';
  var DEC = {{ (int) $dec }};
  var st = { tab: @json($tab), page: 1, per: 50, q: '', user_id: '', driver_id: '', when: '', sort: 'id', dir: 'desc' };
  var sel = {}, seq = 0, timer = null, fresh = 0;
  var $ = function (s) { return document.querySelector(s); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var qty = function (v) { return String(Math.round((+v || 0) * 1000) / 1000); };
  var fmtD = function (d) { if (!d) return ''; var p = d.split('-'); return p[2] + '-' + ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][+p[1] - 1] + '-' + p[0]; };
  var due = function (r) { return r.due ? '<span class="' + (r.late ? 'dv-late' : (r.today ? 'dv-today' : '')) + '">' + fmtD(r.due) + (r.late ? ' · late' : (r.today ? ' · today' : '')) + '</span>' : '<span style="color:var(--muted)">—</span>'; };
  var cust = function (r) { return '<b>' + esc(r.customer) + '</b>' + (r.code ? '<small>' + esc(r.code) + '</small>' : ''); };
  var soLink = function (r) { return '<a class="lk" href="' + SO + r.so_id + '/view" target="_blank">' + esc(r.so) + '</a>'; };
  var ck = function (r) { return '<td class="ck"><input type="checkbox" class="dv-ck" data-id="' + esc(r.id) + '" data-v="' + esc(r.key || r.id) + '"' + (sel[r.id] ? ' checked' : '') + '></td>'; };
  // (2026-12-16) + Edit (date / note before it is invoiced)
  var cancelBtn = function (r) { return '<a href="' + DN_EDIT + r.id + '/details" title="Edit the date / note"><i class="mdi mdi-pencil-outline"></i></a>'
    + '<button type="button" class="danger" data-cancel="' + r.id + '" data-no="' + esc(r.dn) + '" title="Cancel this delivery note"><i class="mdi mdi-close-circle-outline"></i></button>'; };
  var DN_EDIT = @json(url('delivery-note')) + '/';

  var COLS = {
    pick: { head: ['<th class="ck"><input type="checkbox" id="dvAll"></th>', '<th class="sortable" data-k="date">SO</th>', '<th class="sortable" data-k="customer">Customer</th>', '<th>Sales executive</th>', '<th class="sortable" data-k="due">Delivery date</th>', '<th class="n">Lines / qty</th>', '<th class="n">Value</th>'],
      row: function (r) { return ck(r) + '<td>' + soLink(r) + '<small>' + fmtD(r.date) + '</small></td><td>' + cust(r) + '</td><td>' + esc(r.user || '—') + '</td><td>' + due(r) + '</td><td class="n">' + r.lines + '<small>qty ' + qty(r.qty) + '</small></td><td class="n">' + money(r.value) + '</td>'; } },
    deliver: { head: ['<th class="sortable" data-k="date">Pick list</th>', '<th>SO</th>', '<th class="sortable" data-k="customer">Customer</th>', '<th>Sales executive</th>', '<th class="sortable" data-k="due">Delivery date</th>', '<th class="n">Lines / qty</th>', '<th>Picking</th>', '<th></th>'],
      row: function (r) { return '<td><a class="lk" href="' + PL + r.pl_id + '/view" target="_blank">' + esc(r.pl) + '</a><small>' + fmtD(r.date) + '</small></td><td>' + soLink(r) + '</td><td>' + cust(r) + '</td><td>' + esc(r.user || '—') + '</td><td>' + due(r) + '</td><td class="n">' + r.lines + '<small>qty ' + qty(r.qty) + '</small></td>'
        + '<td>' + (r.picked ? '<span class="dv-pill good">picked</span>' : '<span class="dv-pill mute">not picked in app</span>') + '</td>'
        + '<td><div class="dv-rb"><a href="' + PL + r.pl_id + '/print" target="_blank" title="Print the pick list"><i class="mdi mdi-printer-outline"></i></a><a class="pri" href="' + DN_NEW + r.pl_id + '/edit"><i class="mdi mdi-truck-check-outline"></i> Create DN</a></div></td>'; } },
    schedule: { head: ['<th class="ck"><input type="checkbox" id="dvAll"></th>', '<th class="sortable" data-k="date">Delivery note</th>', '<th>SO / pick list</th>', '<th class="sortable" data-k="customer">Customer</th>', '<th>Sales executive</th>', '<th></th>'],
      row: function (r) { return ck(r) + '<td><b>' + esc(r.dn) + '</b><small>' + fmtD(r.date) + '</small></td><td>' + soLink(r) + '<small>' + esc(r.pl || '') + '</small></td><td>' + cust(r) + '</td><td>' + esc(r.user || '—') + '</td><td><div class="dv-rb">' + cancelBtn(r) + '</div></td>'; } },
    out: { head: ['<th class="ck"><input type="checkbox" id="dvAll"></th>', '<th class="sortable" data-k="due">Delivery</th>', '<th>Driver</th>', '<th class="sortable" data-k="date">Delivery note</th>', '<th>SO</th>', '<th class="sortable" data-k="customer">Customer</th>', '<th></th>'],
      row: function (r) { return ck(r) + '<td>' + due(r) + '</td><td>' + esc(r.driver || '—') + '</td><td><b>' + esc(r.dn) + '</b><small>' + fmtD(r.date) + '</small></td><td>' + soLink(r) + '</td><td>' + cust(r) + '</td><td><div class="dv-rb">' + cancelBtn(r) + '</div></td>'; } },
    invoice: { head: ['<th class="ck"><input type="checkbox" id="dvAll"></th>', '<th class="sortable" data-k="date">Delivery note</th>', '<th>SO</th>', '<th class="sortable" data-k="customer">Customer</th>', '<th>Delivery</th>', '<th class="n">Delivery value</th>', '<th></th>'],
      row: function (r) {
        var dl = r.delivered ? '<span class="dv-pill good">delivered</span>' : (r.due ? '<span class="dv-pill blue">' + fmtD(r.due) + (r.driver ? ' · ' + esc(r.driver) : '') + '</span>' : '<span class="dv-pill amber">not scheduled</span>');
        return ck(r) + '<td><b>' + esc(r.dn) + '</b><small>' + fmtD(r.date) + '</small></td><td>' + soLink(r) + '</td><td>' + cust(r) + '</td><td>' + dl + '</td><td class="n">' + money(r.value) + (r.order_value && Math.abs(r.order_value - r.value) > 0.01 ? '<small>of order ' + money(r.order_value) + '</small>' : '') + '</td><td><div class="dv-rb">' + cancelBtn(r) + '</div></td>';
      } }
  };

  try { var saved = JSON.parse(sessionStorage.getItem('dvState') || 'null'); if (saved && !/[?&]tab=/.test(location.search)) st = Object.assign(st, saved, { page: 1 }); } catch (e) {}
  $('#dvQ').value = st.q; $('#dvUser').value = st.user_id; $('#dvDriver').value = st.driver_id; $('#dvWhen').value = st.when; $('#dvPer').value = String(st.per);

  // (2026-12-07) the filters in force on this tab (kept from earlier in the session, so they are easy to miss)
  function filtered() {
    var f = [];
    if (st.q) f.push('search "' + esc(st.q) + '"');
    if (st.user_id) f.push('sales executive');
    if (st.driver_id && (st.tab === 'out' || st.tab === 'invoice')) f.push('driver');
    if (st.when && st.tab !== 'invoice') f.push(st.when === 'late' ? 'late only' : 'today only');
    return f.join(', ');
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.dv-clearf')) return;
    e.preventDefault(); st.q = ''; st.user_id = ''; st.driver_id = ''; st.when = ''; st.page = 1;
    $('#dvQ').value = ''; $('#dvUser').value = ''; $('#dvDriver').value = ''; $('#dvWhen').value = ''; load();
  });
  function paint() {
    document.querySelectorAll('.dv-step').forEach(function (b) { b.classList.toggle('on', b.dataset.tab === st.tab); });
    document.querySelectorAll('.dv-act').forEach(function (a) { a.style.display = a.dataset.for.split(' ').indexOf(st.tab) >= 0 ? '' : 'none'; });
    $('#dvDriver').style.display = (st.tab === 'out' || st.tab === 'invoice') ? '' : 'none';
    $('#dvWhen').style.display = (st.tab === 'invoice') ? 'none' : '';
    var v = $('#dvSchedForm .dv-verb'); if (v) v.textContent = st.tab === 'out' ? 'Reschedule' : 'Schedule';
    $('#dvHead').innerHTML = '<tr>' + COLS[st.tab].head.join('') + '</tr>';
    document.querySelectorAll('.dv-tbl th.sortable').forEach(function (th) { th.classList.toggle('on', th.dataset.k === st.sort); });
    selInfo();
  }
  function selInfo() {
    var n = Object.keys(sel).length;
    document.querySelectorAll('.dv-act').forEach(function (f) {
      var b = f.querySelector('button[type=submit]'); if (b) b.disabled = n === 0;
      var s = f.querySelector('.dv-sel');
      if (s && f.tagName === 'FORM') s.innerHTML = n ? '<b>' + n + '</b> ticked (on any page) · <a href="#" class="dv-clear">clear</a>' : (f.dataset.for === 'pick' ? 'Tick the orders to pick together' : 'Tick the delivery notes' + (f.dataset.for === 'invoice' ? ' to invoice' : ''));
    });
  }

  function load() {
    paint();
    try { sessionStorage.setItem('dvState', JSON.stringify(st)); } catch (e) {}
    var my = ++seq, p = new URLSearchParams(st);
    if (fresh) { p.set('fresh', 1); fresh = 0; }
    fetch(URL_ROWS + '?' + p.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (j) { if (my === seq) render(j); })
      .catch(function () { if (my === seq) $('#dvBody').innerHTML = '<tr class="dv-empty"><td colspan="9">Could not load. Try again.</td></tr>'; });
  }
  function render(j) {
    var c = j.counts || {}, k = j.kpi || {};
    document.querySelectorAll('[data-c]').forEach(function (b) { b.textContent = Number(c[b.dataset.c] || 0).toLocaleString(); });
    var s = { pick: 'confirmed orders', deliver: k.unpicked ? k.unpicked + ' not picked in the app yet' : 'pick lists waiting for a DN',
      schedule: 'delivery notes without a date', out: (k.late ? k.late + ' late · ' : '') + (k.today || 0) + ' due today', invoice: money(k.inv_v) + ' to invoice' };
    document.querySelectorAll('[data-s]').forEach(function (b) { b.textContent = s[b.dataset.s]; b.className = (b.dataset.s === 'out' && k.late) ? 'bad' : ((b.dataset.s === 'deliver' && k.unpicked) ? 'warn' : ''); });
    var rows = j.rows || [], n = COLS[st.tab].head.length;
    $('#dvBody').innerHTML = rows.length ? rows.map(function (r) { return '<tr' + (sel[r.id] ? ' class="picked"' : '') + '>' + COLS[st.tab].row(r) + '</tr>'; }).join('')
      : '<tr class="dv-empty"><td colspan="' + n + '">' + (filtered() && (c[st.tab] || 0) > 0
          ? 'None of the ' + c[st.tab] + ' match the filters (' + filtered() + '). <a href="#" class="dv-clearf">Clear filters</a>'
          : 'Nothing waiting here.') + '</td></tr>';
    var all = $('#dvAll'); if (all) all.checked = rows.length > 0 && rows.every(function (r) { return sel[r.id]; });
    var from = j.total ? (j.page - 1) * j.per + 1 : 0, to = Math.min(j.total, j.page * j.per);
    $('#dvShowing').textContent = j.total ? 'Showing ' + from + '–' + to + ' of ' + j.total : '';
    var pages = Math.max(1, Math.ceil(j.total / j.per)), h = '';
    if (pages > 1) {
      h += '<button type="button" data-p="' + (j.page - 1) + '"' + (j.page <= 1 ? ' disabled' : '') + '>‹</button>';
      [1, j.page - 1, j.page, j.page + 1, pages].filter(function (p, i, a) { return p >= 1 && p <= pages && a.indexOf(p) === i; }).sort(function (a, b) { return a - b; })
        .forEach(function (p, i, a) { if (i && p - a[i - 1] > 1) h += '<span>…</span>'; h += '<button type="button" data-p="' + p + '"' + (p === j.page ? ' class="on"' : '') + '>' + p + '</button>'; });
      h += '<button type="button" data-p="' + (j.page + 1) + '"' + (j.page >= pages ? ' disabled' : '') + '>›</button>';
    }
    $('#dvPager').innerHTML = h;
    selInfo();
  }

  // the ticked rows go into the step's form as the fields the old screens posted
  function fill(form) {
    var box = form.querySelector('.dv-hidden'); box.innerHTML = '';
    Object.keys(sel).forEach(function (id) {
      var i = document.createElement('input'); i.type = 'hidden';
      if (form.id === 'dvPickForm') { i.name = 'order_id[' + id + ']'; i.value = 'on'; }
      else if (form.id === 'dvSchedForm') { i.name = 'sales_id[' + id + ']'; i.value = 'on'; }
      else { i.name = 'orders[]'; i.value = sel[id]; }
      box.appendChild(i);
    });
  }
  ['#dvPickForm', '#dvSchedForm', '#dvInvForm'].forEach(function (f) {
    $(f).addEventListener('submit', function (e) {
      if (!Object.keys(sel).length) { e.preventDefault(); return; }
      fill(this);
      var b = this.querySelector('button[type=submit]'); setTimeout(function () { b.disabled = true; }, 0);
      try { sessionStorage.removeItem('dvState'); } catch (x) {}
    });
  });

  document.addEventListener('change', function (e) {
    if (e.target.classList.contains('dv-ck')) {
      var id = e.target.dataset.id;
      if (e.target.checked) sel[id] = e.target.dataset.v; else delete sel[id];
      e.target.closest('tr').classList.toggle('picked', e.target.checked); selInfo();
    } else if (e.target.id === 'dvAll') {
      document.querySelectorAll('.dv-ck').forEach(function (c) { c.checked = e.target.checked; if (c.checked) sel[c.dataset.id] = c.dataset.v; else delete sel[c.dataset.id]; c.closest('tr').classList.toggle('picked', c.checked); });
      selInfo();
    }
  });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('.dv-step');
    if (t) { if (st.tab !== t.dataset.tab) sel = {}; st.tab = t.dataset.tab; st.page = 1; st.sort = 'id'; st.dir = 'desc'; load(); return; }   // (2026-12-07) newest first
    var pg = e.target.closest('#dvPager button'); if (pg && !pg.disabled) { st.page = +pg.dataset.p; load(); return; }
    var th = e.target.closest('.dv-tbl th.sortable'); if (th) { if (st.sort === th.dataset.k) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = th.dataset.k; st.dir = 'asc'; } load(); return; }
    if (e.target.closest('.dv-clear')) { e.preventDefault(); sel = {}; document.querySelectorAll('.dv-ck').forEach(function (c) { c.checked = false; c.closest('tr').classList.remove('picked'); }); selInfo(); return; }
    var cx = e.target.closest('[data-cancel]');
    if (cx) { $('#dvDlgForm').action = DN_CANCEL + cx.dataset.cancel + '/cancel'; $('#dvDlgT').textContent = 'Cancel delivery note ' + cx.dataset.no + '?'; $('#dvDlg').showModal(); }
  });
  $('#dvQ').addEventListener('input', function () { clearTimeout(timer); var v = this.value.trim(); timer = setTimeout(function () { st.q = v; st.page = 1; load(); }, 250); });
  [['#dvUser', 'user_id'], ['#dvDriver', 'driver_id'], ['#dvWhen', 'when'], ['#dvPer', 'per']].forEach(function (x) {
    $(x[0]).addEventListener('change', function () { st[x[1]] = x[1] === 'per' ? +this.value : this.value; st.page = 1; load(); });
  });
  $('#dvRefresh').addEventListener('click', function () { fresh = 1; load(); });
  load();
})();
</script>
@endsection
