@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Sales returns: drafts, confirmed, reversed and cancelled returns on one page. New, edit / confirm and
     reverse use the same pages and saves as before; cancelling a draft is a POST here. Replaces SO Return and
     SO Return Cancel. --}}
@include('partials.mz-style')
<style>
  .sr-kpis { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:10px; margin-bottom:10px; }
  @media (max-width: 900px) { .sr-kpis { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
  .sr-kpis .mz-kpi { cursor:pointer; } .sr-kpis .mz-kpi.on { border-color:var(--accent); box-shadow:0 0 0 3px #e0e7ff; }
  .sr-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; padding:10px 14px; border-bottom:1px solid var(--line); }
  .sr-bar > div { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
  .sr-in { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.78rem; background:#fff; }
  .sr-tab { border:1px solid #e3e7ef; background:#fff; border-radius:999px; padding:5px 12px; font-size:.78rem; font-weight:600; color:#334155; cursor:pointer; display:inline-flex; gap:6px; }
  .sr-tab i { font-style:normal; font-size:.7rem; background:#f1f5f9; color:#475569; border-radius:999px; padding:1px 7px; }
  .sr-tab.on { background:var(--accent); border-color:var(--accent); color:#fff; } .sr-tab.on i { background:rgba(255,255,255,.22); color:#fff; }
  .sr-tbl td { vertical-align:middle; } .sr-tbl small { display:block; font-size:.7rem; color:var(--muted); }
  .sr-tbl .lk { font-weight:700; color:#3730a3 !important; } .sr-tbl .lk:hover { text-decoration:underline; }
  .sr-tbl th.sortable { cursor:pointer; } .sr-tbl th.on, .sr-tbl th.sortable:hover { color:var(--accent); }
  .sr-pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:.7rem; font-weight:700; }
  .sr-pill.draft { background:#fef3c7; color:#92400e; } .sr-pill.confirmed { background:#dcfce7; color:#166534; }
  .sr-pill.reversed { background:#ede9fe; color:#5b21b6; } .sr-pill.cancelled { background:#f1f5f9; color:#475569; }
  .sr-act { display:flex; gap:4px; justify-content:flex-end; white-space:nowrap; }
  .sr-act a, .sr-act button { height:28px; min-width:28px; padding:0 9px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; color:#334155 !important; font-size:.74rem; font-weight:600; display:inline-flex; align-items:center; gap:4px; cursor:pointer; text-decoration:none !important; }
  .sr-act a:hover, .sr-act button:hover { border-color:#c7cbf6; color:var(--accent) !important; }
  .sr-act .pri { background:var(--accent); border-color:var(--accent); color:#fff !important; } .sr-act .pri:hover { color:#fff !important; filter:brightness(1.07); }
  .sr-act .danger:hover { border-color:#fecaca; color:#b91c1c !important; }
  .sr-foot { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 14px; font-size:.78rem; color:var(--muted); }
  .sr-pager { display:flex; gap:4px; } .sr-pager button { min-width:30px; height:30px; border:1px solid #e3e7ef; border-radius:8px; background:#fff; font-size:.76rem; font-weight:600; cursor:pointer; }
  .sr-pager button.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .sr-empty td { text-align:center; color:var(--muted); padding:34px 10px !important; }
  dialog.sr-dlg { --accent:var(--mz-accent, #4f46e5); border:0; border-radius:14px; padding:0; width:min(460px, 94vw); box-shadow:0 30px 80px rgba(15,23,42,.35); }
  dialog.sr-dlg::backdrop { background:rgba(15,23,42,.45); }
  .sr-dlg .sr-dh { padding:14px 18px; background:var(--accent); color:#fff; font-weight:700; }
  .sr-dlg .sr-db { padding:16px 18px; font-size:.86rem; color:#334155; line-height:1.5; }
  .sr-dlg textarea { width:100%; min-height:80px; border:1px solid #e3e7ef; border-radius:9px; padding:8px 10px; font-size:.84rem; margin-top:8px; }
  .sr-dlg .sr-df { display:flex; justify-content:flex-end; gap:8px; padding:0 18px 16px; }
  .sr-dlg .sr-err { color:#b91c1c; font-weight:600; }
  .sr-log { list-style:none; margin:8px 0 0; padding:0; max-height:300px; overflow:auto; }
  .sr-log li { padding:7px 0; border-bottom:1px solid #f1f2f6; font-size:.82rem; } .sr-log small { display:block; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Sales returns</h1><p>Goods customers send back: draft, confirm (posts stock, VAT and the customer's credit), reverse if needed</p></div>
        <div class="mz-right"><a class="mz-hb solid" href="{{ url('so-return/create') }}"><i class="mdi mdi-plus"></i> New return</a></div>
      </div>
      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif
      @if ($m = session('info'))<div class="mz-alert">{{ $m }}</div>@endif

      <div class="sr-kpis">
        <div class="mz-kpi amber" data-state="draft"><span>Drafts waiting</span><b id="kD">&ndash;</b><small id="kDV">not posted yet (any date)</small></div>
        <div class="mz-kpi good" data-state="confirmed"><span>Confirmed</span><b id="kC">&ndash;</b><small id="kCV">&nbsp;</small></div>
        <div class="mz-kpi" data-state="reversed"><span>Reversed</span><b id="kR">&ndash;</b><small id="kRV">&nbsp;</small></div>
        <div class="mz-kpi" data-state="all"><span>Customers who returned</span><b id="kCu">&ndash;</b><small>confirmed returns, in the period</small></div>
      </div>

      <div class="mz-card">
        <div class="sr-bar">
          <div id="srTabs">
            <button type="button" class="sr-tab" data-state="all">All <i data-c="all">·</i></button>
            <button type="button" class="sr-tab" data-state="draft">Drafts <i data-c="draft">·</i></button>
            <button type="button" class="sr-tab" data-state="confirmed">Confirmed <i data-c="confirmed">·</i></button>
            <button type="button" class="sr-tab" data-state="reversed">Reversed <i data-c="reversed">·</i></button>
            <button type="button" class="sr-tab" data-state="cancelled">Cancelled <i data-c="cancelled">·</i></button>
          </div>
          <div>
            <input type="search" class="mz-search" id="srQ" placeholder="Search return no or customer…" autocomplete="off">
            <select class="sr-in" id="srUser"><option value="">Everyone</option>@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
            <input type="date" class="sr-in" id="srFrom" value="{{ $from }}"> <span style="font-size:.75rem;color:var(--muted)">to</span> <input type="date" class="sr-in" id="srTo" value="{{ $to }}">
          </div>
        </div>
        <div class="mz-scroll">
          <table class="mz-tbl sr-tbl">
            <thead><tr><th class="sortable" data-k="no">Return</th><th class="sortable" data-k="date">Date</th><th class="sortable" data-k="customer">Customer</th><th>By</th>
              <th class="n">VAT</th><th class="n sortable" data-k="value">Value</th><th>Status</th><th></th></tr></thead>
            <tbody id="srBody"><tr class="sr-empty"><td colspan="8">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="sr-foot"><span id="srShowing"></span><div class="sr-pager" id="srPager"></div></div>
      </div>
    </div>
  </div>
</div>

{{-- reverse a confirmed return: the same check and save as the old SO Return Cancel page --}}
<dialog class="sr-dlg" id="srRev">
  <form method="post" id="srRevForm">@csrf
    <input type="hidden" name="cancel_id" id="srRevId"><input type="hidden" name="invoice_no" id="srRevNo"><input type="hidden" name="in_date" id="srRevDate">
    <div class="sr-dh" id="srRevT"></div>
    <div class="sr-db">The return is posted back on its own date: stock goes out again, and the VAT and the customer's credit are reversed. It keeps its number, marked Reversed.
      <textarea name="cancel_reason" required placeholder="Reason (required)"></textarea></div>
    <div class="sr-df"><button type="button" class="mz-btn" onclick="document.getElementById('srRev').close()">Keep it</button><button type="submit" class="mz-btn pri">Reverse the return</button></div>
  </form>
</dialog>
<dialog class="sr-dlg" id="srCan">
  <form method="post" id="srCanForm">@csrf
    <div class="sr-dh" id="srCanT"></div>
    <div class="sr-db">The draft is cancelled. Nothing was posted for it, so nothing else changes.</div>
    <div class="sr-df"><button type="button" class="mz-btn" onclick="document.getElementById('srCan').close()">Keep it</button><button type="submit" class="mz-btn pri">Cancel the draft</button></div>
  </form>
</dialog>
<dialog class="sr-dlg" id="srInfo">
  <div class="sr-dh" id="srInfoT"></div>
  <div class="sr-db" id="srInfoB"></div>
  <div class="sr-df"><button type="button" class="mz-btn pri" onclick="document.getElementById('srInfo').close()">OK</button></div>
</dialog>
@endsection

@section('script')
<script>
(function () {
  var URL_ROWS = @json(route('sales-returns.rows'));
  var ROOT = @json(rtrim(url('/'), '/'));
  var DEC = {{ (int) $dec }};
  var st = { state: @json($state), page: 1, per: 25, q: '', user_id: '', from: @json($from), to: @json($to), sort: 'no', dir: 'desc' };
  var seq = 0, timer = null;
  var $ = function (s) { return document.querySelector(s); };
  var esc = function (v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var money = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: DEC, maximumFractionDigits: DEC }); };
  var LBL = { draft: 'Draft', confirmed: 'Confirmed', reversed: 'Reversed', cancelled: 'Cancelled' };

  function load() {
    document.querySelectorAll('.sr-tab').forEach(function (b) { b.classList.toggle('on', b.dataset.state === st.state); });
    document.querySelectorAll('.sr-kpis .mz-kpi').forEach(function (b) { b.classList.toggle('on', b.dataset.state === st.state); });
    document.querySelectorAll('.sr-tbl th.sortable').forEach(function (th) { th.classList.toggle('on', th.dataset.k === st.sort); });
    var my = ++seq;
    fetch(URL_ROWS + '?' + new URLSearchParams(st).toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(function (j) { if (my === seq) render(j); })
      .catch(function () { if (my === seq) $('#srBody').innerHTML = '<tr class="sr-empty"><td colspan="8">Could not load. Try again.</td></tr>'; });
  }
  function render(j) {
    var c = j.counts || {}, k = j.kpi || {};
    $('#kD').textContent = c.draft; $('#kDV').textContent = money(k.draft_v) + ' · not posted yet';
    $('#kC').textContent = c.confirmed; $('#kCV').textContent = money(k.confirmed_v);
    $('#kR').textContent = c.reversed; $('#kRV').textContent = money(k.reversed_v);
    $('#kCu').textContent = k.customers;
    document.querySelectorAll('#srTabs i[data-c]').forEach(function (i) { i.textContent = c[i.dataset.c] || 0; });
    var rows = j.rows || [];
    $('#srBody').innerHTML = rows.length ? rows.map(function (r) {
      var a = '<a href="' + ROOT + '/so-return/' + r.id + '/view" title="Open"><i class="mdi mdi-eye-outline"></i></a>'
        + '<a href="' + ROOT + '/so-return/' + r.id + '/print" target="_blank" title="Print"><i class="mdi mdi-printer-outline"></i></a>';
      if (r.state === 'draft') a = '<a class="pri" href="' + ROOT + '/so-return/edit/' + r.id + '" title="Check the lines and confirm"><i class="mdi mdi-check-circle-outline"></i> Open &amp; confirm</a>' + a
        + '<button type="button" class="danger" data-can="' + r.id + '" data-no="' + esc(r.no) + '" title="Cancel the draft"><i class="mdi mdi-close-circle-outline"></i></button>';
      if (r.state === 'confirmed') a += '<button type="button" class="danger" data-rev="' + r.id + '" data-no="' + esc(r.no) + '" data-date="' + esc(r.in_date) + '" title="Reverse the return"><i class="mdi mdi-undo-variant"></i> Reverse</button>';
      if (r.state === 'reversed') a += '<button type="button" data-log="' + r.id + '" data-no="' + esc(r.no) + '" title="Reversal history"><i class="mdi mdi-history"></i></button>';
      return '<tr><td><a class="lk" href="' + ROOT + '/so-return/' + r.id + '/view">' + esc(r.no) + '</a><small>' + r.lines + ' line' + (r.lines === 1 ? '' : 's') + '</small></td>'
        + '<td style="white-space:nowrap">' + esc(r.date) + '</td><td><b>' + esc(r.customer) + '</b>' + (r.code ? '<small>' + esc(r.code) + '</small>' : '') + '</td><td>' + esc(r.user || '—') + '</td>'
        + '<td class="n">' + money(r.vat) + '</td><td class="n"><b>' + money(r.value) + '</b></td>'
        + '<td><span class="sr-pill ' + r.state + '">' + LBL[r.state] + '</span>' + (r.reversal ? '<small>' + esc(r.reversal) + (r.reason ? ' · ' + esc(r.reason) : '') + '</small>' : '') + '</td>'
        + '<td><div class="sr-act">' + a + '</div></td></tr>';
    }).join('') : '<tr class="sr-empty"><td colspan="8">No returns here for these dates.</td></tr>';
    var from = j.total ? (j.page - 1) * j.per + 1 : 0, to = Math.min(j.total, j.page * j.per);
    $('#srShowing').textContent = j.total ? 'Showing ' + from + '–' + to + ' of ' + j.total : '';
    var pages = Math.max(1, Math.ceil(j.total / j.per)), h = '';
    if (pages > 1) for (var p = Math.max(1, j.page - 2); p <= Math.min(pages, j.page + 2); p++) h += '<button type="button" data-p="' + p + '"' + (p === j.page ? ' class="on"' : '') + '>' + p + '</button>';
    $('#srPager').innerHTML = h;
  }
  function info(t, html) { $('#srInfoT').textContent = t; $('#srInfoB').innerHTML = html; $('#srInfo').showModal(); }

  document.addEventListener('click', function (e) {
    var t = e.target.closest('.sr-tab, .sr-kpis .mz-kpi'); if (t) { st.state = t.dataset.state; st.page = 1; load(); return; }
    var pg = e.target.closest('#srPager button'); if (pg) { st.page = +pg.dataset.p; load(); return; }
    var th = e.target.closest('.sr-tbl th.sortable'); if (th) { if (st.sort === th.dataset.k) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = th.dataset.k; st.dir = 'desc'; } load(); return; }
    var cn = e.target.closest('[data-can]');
    if (cn) { $('#srCanForm').action = ROOT + '/sales-returns/' + cn.dataset.can + '/cancel'; $('#srCanT').textContent = 'Cancel draft ' + cn.dataset.no + '?'; $('#srCan').showModal(); return; }
    var rv = e.target.closest('[data-rev]');
    if (rv) {
      // the same check as before: a return used in a credit allocation, or with incomplete posting, cannot be reversed
      rv.disabled = true;
      fetch(ROOT + '/check-sales-return-cancellable/' + rv.dataset.rev, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          rv.disabled = false;
          if (!d.cancellable) { info('Cannot reverse ' + rv.dataset.no, '<span class="sr-err">' + esc(d.message || 'This return cannot be reversed.') + '</span>'); return; }
          $('#srRevForm').action = ROOT + '/so-return/reversal/' + rv.dataset.rev;
          $('#srRevId').value = rv.dataset.rev; $('#srRevNo').value = rv.dataset.no; $('#srRevDate').value = rv.dataset.date;
          $('#srRevT').textContent = 'Reverse return ' + rv.dataset.no + '?'; $('#srRev').showModal();
        })
        .catch(function () { rv.disabled = false; info('Error', 'Could not check the return. Try again.'); });
      return;
    }
    var lg = e.target.closest('[data-log]');
    if (lg) {
      fetch(ROOT + '/so-return/audit-log/' + lg.dataset.log, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); })
        .then(function (d) { var l = (d.logs || []); info('History of ' + lg.dataset.no, l.length ? '<ul class="sr-log">' + l.map(function (x) { return '<li><b>' + esc(x.reference_no || '') + '</b> ' + esc(x.remarks || '') + '<small>' + esc([x.user, x.date, x.time].filter(Boolean).join(' · ')) + '</small></li>'; }).join('') + '</ul>' : 'No history recorded.'); });
    }
  });
  $('#srQ').addEventListener('input', function () { clearTimeout(timer); var v = this.value.trim(); timer = setTimeout(function () { st.q = v; st.page = 1; load(); }, 300); });
  [['#srUser', 'user_id'], ['#srFrom', 'from'], ['#srTo', 'to']].forEach(function (x) { $(x[0]).addEventListener('change', function () { st[x[1]] = this.value; st.page = 1; load(); }); });
  load();
})();
</script>
@endsection
