@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@php
    $dec = (int) ($currencyDecimals ?? 2);
    $m = fn ($v) => number_format((float) $v, $dec);
    $J = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
    $pend = $tiles['pending']; $conf = $tiles['confirmed_month']; $canc = $tiles['cancelled_month'];
    $monthFrom = now()->startOfMonth()->toDateString(); $today = now()->toDateString();
@endphp
<style>
  .wp-tiles { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:10px; margin-bottom:10px; }
  .wp-tile { text-align:left; background:#fff; border:1px solid var(--line); border-radius:12px; padding:11px 13px; cursor:pointer; font:inherit; color:inherit;
             display:flex; flex-direction:column; gap:2px; transition:border-color .15s, box-shadow .15s, transform .15s; }
  .wp-tile:hover { border-color:#c9cdf8; box-shadow:0 6px 18px -10px rgba(79,70,229,.45); transform:translateY(-1px); }
  .wp-tile span { font-size:.66rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); }
  .wp-tile span i { font-size:.9rem; vertical-align:-1px; color:var(--accent); }
  .wp-tile b { font-size:1.15rem; } .wp-tile small { color:var(--muted); font-size:.74rem; }
  .wp-tile.amber b, .wp-tile.amber span i { color:var(--amber); }
  .wp-tile.good b, .wp-tile.good span i { color:var(--good); }
  .wp-tile.bad b, .wp-tile.bad span i { color:var(--bad); }

  .wp-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .wp-q { position:relative; flex:1 1 300px; max-width:440px; }
  .wp-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); font-size:1rem; pointer-events:none; }
  .wp-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 30px 0 32px; font-size:.82rem; outline:none; background:#fff; }
  .wp-q input:focus, .wp-fc:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); outline:none; }
  .wp-q .wp-x { position:absolute; right:6px; top:50%; transform:translateY(-50%); border:0; background:none; color:var(--muted); font-size:1.1rem; cursor:pointer; display:none; padding:0 4px; }
  .wp-fc { height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.8rem; background:#fff; color:var(--ink); }
  .wp-dates { display:inline-flex; align-items:center; gap:4px; font-size:.74rem; color:var(--muted); }
  .wp-chips { display:inline-flex; gap:4px; flex-wrap:wrap; }
  .wp-chip { height:30px; padding:0 11px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.76rem; font-weight:600; color:#475569; cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
  .wp-chip em { font-style:normal; font-size:.68rem; background:#eef0f5; color:#475569; border-radius:999px; padding:0 7px; line-height:1.6; }
  .wp-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; } .wp-chip.on em { background:rgba(255,255,255,.22); color:#fff; }
  .wp-link { border:0; background:none; color:var(--accent); font-size:.76rem; font-weight:600; cursor:pointer; padding:0 4px; }
  .wp-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); white-space:nowrap; }

  .wp-tbl th.wp-sort { background:var(--soft) !important; color:var(--mz-th-color) !important; cursor:pointer; user-select:none; } .wp-tbl th.wp-sort:hover { color:var(--accent); }
  .wp-tbl th.wp-sort::after { content:'↕'; margin-left:4px; opacity:.35; font-size:.7rem; }
  .wp-tbl th.wp-sort.asc::after { content:'↑'; opacity:1; color:var(--accent); } .wp-tbl th.wp-sort.desc::after { content:'↓'; opacity:1; color:var(--accent); }
  .wp-tbl td.amt { font-variant-numeric:tabular-nums; }
  .wp-tbl .no a { color:var(--ink); font-weight:700; } .wp-tbl .no a:hover { color:var(--accent); }
  .wp-tbl tr.cx td { color:#9aa1ad; } .wp-tbl tr.cx td.amt { text-decoration:line-through; }
  .wp-tbl mark, .wp-tbl .hit { background:#fff1b8; color:inherit; padding:0 1px; border-radius:3px; }
  .wp-sup { max-width:280px; white-space:normal; }
  .wp-tbl td.no .mz-note { white-space:nowrap; }
  .pill.act { background:var(--amber-soft); color:var(--amber); } .pill.cx { background:var(--bad-soft); color:var(--bad); }
  .pill.rc { background:#e8f1ff; color:#1d4ed8; margin-left:4px; } .pill.rcbad { background:#eceef2; color:#374151; margin-left:4px; }
  .wp-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .wp-act .mz-btn { height:26px; } .wp-act .ok { background:var(--good-soft); border-color:#bfe6d3; color:var(--good) !important; }
  .wp-act .ic { width:26px; padding:0; justify-content:center; font-size:.9rem; }
  .wp-pg { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  .wp-pg .mz-btn[disabled] { opacity:.45; cursor:default; }
  .wp-load { position:relative; } .wp-load::after { content:''; position:absolute; inset:0; background:rgba(255,255,255,.55); }

  .wp-md { position:fixed; inset:0; z-index:1060; display:none; align-items:flex-start; justify-content:center; padding:7vh 12px 12px; background:rgba(17,24,39,.45); }
  .wp-md.show { display:flex; }
  .wp-md-c { width:min(720px,100%); max-height:82vh; display:flex; flex-direction:column; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .wp-md-h { display:flex; align-items:center; justify-content:space-between; padding:13px 18px; color:#fff; background:linear-gradient(135deg,#3730a3,#4f46e5); font-weight:700; }
  .wp-md-h button { border:0; background:none; color:#fff; font-size:1.4rem; line-height:1; cursor:pointer; opacity:.85; }
  .wp-md-b { padding:14px 18px; overflow:auto; font-size:.84rem; }
  .wp-log { border-left:2px solid var(--line); margin-left:6px; padding-left:14px; }
  .wp-log div { position:relative; padding:0 0 12px; }
  .wp-log div::before { content:''; position:absolute; left:-20px; top:4px; width:10px; height:10px; border-radius:50%; background:var(--accent); box-shadow:0 0 0 3px #eef0ff; }
  .wp-log b { font-size:.82rem; } .wp-log small { display:block; color:var(--muted); font-size:.72rem; }
  .wp-log p { margin:3px 0 0; white-space:pre-line; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div>
          <h1>Purchase invoices</h1>
          <p>Supplier invoices: active drafts are confirmed to post stock and the GL</p>
        </div>
        <div class="mz-right">
          <a href="{{ url('warehouse-purchase/confirm-list') }}" class="mz-hb"><i class="mdi mdi-file-chart"></i> Purchase report</a>
          <a href="{{ url('warehouse-purchase-return/list') }}" class="mz-hb"><i class="mdi mdi-keyboard-return"></i> Returns</a>
          <a href="{{ route('warehouse-purchase.create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New purchase</a>
        </div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      @if($pend->cnt || $conf->cnt || $canc->cnt)
      <div class="wp-tiles">
        @if($pend->cnt)
          <button type="button" class="wp-tile amber" data-tile='{"status":"1","from":"","to":""}'>
            <span><i class="mdi mdi-timer-sand"></i> Waiting for confirmation</span><b>{{ $pend->cnt }}</b>
            <small>{{ $m($pend->amt) }} · not yet in stock or GL</small>
          </button>
        @endif
        @if($conf->cnt)
          <button type="button" class="wp-tile good" data-tile='{"status":"2","from":"{{ $monthFrom }}","to":"{{ $today }}"}'>
            <span><i class="mdi mdi-check-circle-outline"></i> Confirmed this month</span><b>{{ $m($conf->amt) }}</b>
            <small>{{ $conf->cnt }} invoice(s) · {{ now()->format('M Y') }}</small>
          </button>
        @endif
        @if($canc->cnt)
          <button type="button" class="wp-tile bad" data-tile='{"status":"0","from":"{{ $monthFrom }}","to":"{{ $today }}"}'>
            <span><i class="mdi mdi-close-circle-outline"></i> Cancelled this month</span><b>{{ $canc->cnt }}</b>
            <small>{{ $m($canc->amt) }}</small>
          </button>
        @endif
      </div>
      @endif

      <div class="mz-card" style="overflow:hidden">
        <div class="wp-bar">
          <div class="wp-q">
            <i class="mdi mdi-magnify"></i>
            <input type="text" id="wpQ" placeholder="Search no, ref, supplier, product, amount or date…" autocomplete="off">
            <button type="button" class="wp-x" id="wpQx" title="Clear">×</button>
          </div>
          <div class="wp-chips" id="wpChips">
            <button type="button" class="wp-chip" data-st="all">All <em data-c="all">0</em></button>
            <button type="button" class="wp-chip" data-st="1">Active <em data-c="1">0</em></button>
            <button type="button" class="wp-chip" data-st="2">Confirmed <em data-c="2">0</em></button>
            <button type="button" class="wp-chip" data-st="0">Cancelled <em data-c="0">0</em></button>
          </div>
          <span class="wp-dates"><input type="date" class="wp-fc" id="wpFrom" title="From date"> – <input type="date" class="wp-fc" id="wpTo" title="To date">
            <button type="button" class="wp-link" id="wpClear" style="display:none">Clear dates</button></span>
          <span class="wp-cnt" id="wpCnt"></span>
        </div>

        <div class="mz-scroll" id="wpWrap">
          <table class="mz-tbl wp-tbl">
            <thead>
              <tr>
                <th class="wp-sort" data-sort="in_date">Date</th>
                <th class="wp-sort" data-sort="invoice_no">Purchase no</th>
                <th>Supplier</th>
                <th class="n wp-sort" data-sort="total">Taxable</th>
                <th class="n wp-sort" data-sort="total_tax">VAT</th>
                <th class="n wp-sort" data-sort="grand_total">Grand total</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="wpBody"><tr><td colspan="8" class="mz-empty">Loading…</td></tr></tbody>
            <tfoot id="wpFoot" style="display:none">
              <tr><td colspan="3" id="wpFootL"></td><td class="n" id="wpSumT"></td><td class="n" id="wpSumV"></td><td class="n" id="wpSumG"></td><td colspan="2"></td></tr>
            </tfoot>
          </table>
        </div>

        <div class="wp-pg">
          <span>Show <select class="wp-fc" id="wpLen" style="height:28px"><option>25</option><option>50</option><option>100</option><option>200</option></select> per page</span>
          <span style="display:inline-flex;gap:6px;align-items:center">
            <button type="button" class="mz-btn" id="wpPrev">‹ Prev</button>
            <span id="wpPage"></span>
            <button type="button" class="mz-btn" id="wpNext">Next ›</button>
          </span>
        </div>
      </div>

      <div class="wp-md" id="wpMd" aria-hidden="true">
        <div class="wp-md-c">
          <div class="wp-md-h"><span id="wpMdT">Audit log</span><button type="button" data-close aria-label="Close">×</button></div>
          <div class="wp-md-b" id="wpMdB"></div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  'use strict';
  var URL_DATA = {!! json_encode(url('warehouse-purchase/data'), $J) !!};
  var KEY = 'wp_list_prefs_v1';
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var st = { q: '', status: 'all', from: '', to: '', start: 0, length: 25, sort: 'id', dir: 'desc', draw: 0, total: 0 };

  try { var p = JSON.parse(localStorage.getItem(KEY) || 'null'); if (p) { st.status = p.status || 'all'; st.length = +p.length || 25; st.from = p.from || ''; st.to = p.to || ''; st.sort = p.sort || 'id'; st.dir = p.dir || 'desc'; } } catch (e) {}
  var qp = new URLSearchParams(location.search); if (qp.get('q')) st.q = qp.get('q'); if (qp.get('status')) st.status = qp.get('status');
  function save() { try { localStorage.setItem(KEY, JSON.stringify({ status: st.status, length: st.length, from: st.from, to: st.to, sort: st.sort, dir: st.dir })); } catch (e) {} }

  // highlight the search in text; amounts match ignoring thousand separators
  function hl(text) {
    var t = esc(text); if (!st.q) return t;
    var q = esc(st.q), i = t.toLowerCase().indexOf(q.toLowerCase());
    return i < 0 ? t : t.slice(0, i) + '<mark>' + t.slice(i, i + q.length) + '</mark>' + t.slice(i + q.length);
  }
  var numQ = function () { var n = st.q.replace(/[,\s]/g, ''); return /^-?\d*\.?\d+$/.test(n) ? n : ''; };
  function amt(v) { var n = numQ(); return n && String(v).replace(/,/g, '').indexOf(n) !== -1 ? '<span class="hit">' + esc(v) + '</span>' : esc(v); }

  function sync() {
    $('wpQ').value = st.q; $('wpQx').style.display = st.q ? 'block' : 'none';
    $('wpFrom').value = st.from; $('wpTo').value = st.to; $('wpLen').value = String(st.length);
    $('wpClear').style.display = (st.from || st.to) ? '' : 'none';
    document.querySelectorAll('.wp-chip').forEach(function (c) { c.classList.toggle('on', c.dataset.st === st.status); });
    document.querySelectorAll('th.wp-sort').forEach(function (th) { th.classList.toggle('asc', th.dataset.sort === st.sort && st.dir === 'asc'); th.classList.toggle('desc', th.dataset.sort === st.sort && st.dir === 'desc'); });
  }

  function row(r) {
    var u = r.urls, cx = r.status_code === 0;
    var pill = r.status_code === 0 ? '<span class="pill cx">Cancelled</span>' : r.status_code === 1 ? '<span class="pill act">Active</span>' : '<span class="pill ok">Confirmed</span>';
    if (r.recalc === 'running') pill += '<span class="pill rc" title="Productions and sales COGS are being re-costed without this purchase\'s cost"><i class="mdi mdi-autorenew"></i> Re-costing</span>';
    else if (r.recalc === 'failed') pill += '<span class="pill rcbad" title="See the audit log; run cogs:fix-wrong-amounts">Re-cost failed</span>';
    else if (r.recalc === 'warning') pill += '<span class="pill rcbad" title="Some productions could not be costed and kept their old cost">Re-cost warnings</span>';
    var sub = [];
    if (r.ref_no) sub.push('<span title="' + esc(r.ref_date ? 'Supplier invoice date ' + r.ref_date : '') + '">Ref ' + hl(r.ref_no) + '</span>');
    if (r.reversal_no) sub.push('Reversal ' + hl(r.reversal_no));
    return '<tr class="' + (cx ? 'cx' : '') + '">'
      + '<td>' + hl(r.in_date) + '</td>'
      + '<td class="no"><a href="' + esc(u.view) + '">' + hl(r.invoice_no) + '</a>' + (sub.length ? '<span class="mz-note">' + sub.join(' · ') + '</span>' : '') + '</td>'
      + '<td class="wp-sup">' + hl(r.supplier) + (r.narration ? '<span class="mz-note">' + hl(r.narration) + '</span>' : '') + '</td>'
      + '<td class="n amt">' + amt(r.total) + (r.discount ? '<span class="mz-note">disc. ' + amt(r.discount) + '</span>' : '') + '</td>'
      + '<td class="n amt">' + amt(r.total_tax) + '</td>'
      + '<td class="n amt"><b>' + amt(r.grand_total) + '</b></td>'
      + '<td>' + pill + '</td>'
      + '<td><span class="wp-act">'
      + (u.confirm ? '<a class="mz-btn ok" href="' + esc(u.confirm) + '" title="Review and confirm"><i class="mdi mdi-check"></i> Confirm</a>' : '')
      + '<a class="mz-btn" href="' + esc(u.view) + '">View</a>'
      + (u.edit ? '<a class="mz-btn" href="' + esc(u.edit) + '">Edit</a>' : '')
      + (!cx ? '<a class="mz-btn ic" href="' + esc(u.print) + '" target="_blank" title="Print"><i class="mdi mdi-printer"></i></a>' : '')
      + '<button type="button" class="mz-btn ic" data-log="' + esc(u.log) + '" data-no="' + esc(r.invoice_no) + '" title="Audit log"><i class="mdi mdi-history"></i></button>'
      + '</span></td></tr>';
  }

  var ctrl = null;
  function load() {
    sync(); save();
    var draw = ++st.draw;
    if (ctrl) ctrl.abort(); ctrl = ('AbortController' in window) ? new AbortController() : null;
    var myCtrl = ctrl, timedOut = false;
    var timer = myCtrl ? setTimeout(function () { timedOut = true; myCtrl.abort(); }, 30000) : null;
    $('wpWrap').classList.add('wp-load');
    var params = new URLSearchParams({ draw: draw, start: st.start, length: st.length, 'search[value]': st.q, status: st.status, from: st.from, to: st.to, order_column: st.sort, order_dir: st.dir });
    // (2026-11-25) never from the browser's cache: a purchase just saved / confirmed was missing until a page refresh
    params.set('_', Date.now());
    fetch(URL_DATA + '?' + params, { cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: ctrl ? ctrl.signal : undefined })
      .then(function (r) { if (!r.ok) throw new Error('The list could not be loaded (' + r.status + ').'); return r.json(); })
      .then(function (d) {
        if (draw !== st.draw) return;
        st.total = d.recordsFiltered;
        Object.keys(d.counts || {}).forEach(function (k) { var e = document.querySelector('[data-c="' + k + '"]'); if (e) e.textContent = d.counts[k]; });
        document.querySelectorAll('.wp-chip').forEach(function (c) { c.style.display = (c.dataset.st === 'all' || c.dataset.st === st.status || (d.counts[c.dataset.st] || 0) > 0) ? '' : 'none'; });
        $('wpBody').innerHTML = d.data.length ? d.data.map(row).join('')
          : '<tr><td colspan="8" class="mz-empty">' + (st.q || st.from || st.to || st.status !== 'all' ? 'No purchase invoice matches the search or filters.' : 'No purchase invoices yet.') + '</td></tr>';
        var hasSum = d.recordsFiltered > 0 && !(st.status === '0');
        $('wpFoot').style.display = hasSum ? '' : 'none';
        if (hasSum) {
          $('wpFootL').textContent = 'Total · ' + d.recordsFiltered + ' invoice' + (d.recordsFiltered === 1 ? '' : 's') + (st.status === 'all' && d.counts['0'] ? ' (cancelled not counted)' : '');
          $('wpSumT').textContent = d.sums.total; $('wpSumV').textContent = d.sums.tax; $('wpSumG').textContent = d.sums.grand;
        }
        var from = d.recordsFiltered ? st.start + 1 : 0, to = Math.min(st.start + st.length, d.recordsFiltered);
        $('wpCnt').textContent = from + '–' + to + ' of ' + d.recordsFiltered + (d.recordsFiltered !== d.recordsTotal ? ' (filtered from ' + d.recordsTotal + ')' : '');
        var pages = Math.max(1, Math.ceil(d.recordsFiltered / st.length)), page = Math.floor(st.start / st.length) + 1;
        $('wpPage').textContent = 'Page ' + page + ' of ' + pages;
        $('wpPrev').disabled = page <= 1; $('wpNext').disabled = page >= pages;
      })
      .catch(function (e) {
        if (e.name === 'AbortError' && timedOut) e = new Error('The search took too long. Narrow it with a date range or a longer search text.');
        if (e.name !== 'AbortError') $('wpBody').innerHTML = '<tr><td colspan="8" class="mz-empty" style="color:var(--bad)">' + esc(e.message) + '</td></tr>'; })
      .finally(function () { if (timer) clearTimeout(timer); if (draw === st.draw) $('wpWrap').classList.remove('wp-load'); });
  }
  var reload = function () { st.start = 0; load(); };

  var t = null;
  $('wpQ').addEventListener('input', function () { clearTimeout(t); var v = this.value.trim(); t = setTimeout(function () { st.q = v; reload(); }, 300); });
  $('wpQ').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(t); st.q = this.value.trim(); reload(); } });
  $('wpQx').addEventListener('click', function () { st.q = ''; reload(); $('wpQ').focus(); });
  $('wpChips').addEventListener('click', function (e) { var c = e.target.closest('.wp-chip'); if (c) { st.status = c.dataset.st; reload(); } });
  $('wpFrom').addEventListener('change', function () { st.from = this.value; reload(); });
  $('wpTo').addEventListener('change', function () { st.to = this.value; reload(); });
  $('wpClear').addEventListener('click', function () { st.from = st.to = ''; reload(); });
  $('wpLen').addEventListener('change', function () { st.length = +this.value; reload(); });
  $('wpPrev').addEventListener('click', function () { st.start = Math.max(0, st.start - st.length); load(); });
  $('wpNext').addEventListener('click', function () { if (st.start + st.length < st.total) { st.start += st.length; load(); } });
  document.querySelectorAll('th.wp-sort').forEach(function (th) {
    th.addEventListener('click', function () {
      if (st.sort === th.dataset.sort) st.dir = st.dir === 'asc' ? 'desc' : 'asc'; else { st.sort = th.dataset.sort; st.dir = th.dataset.sort === 'invoice_no' ? 'asc' : 'desc'; }
      reload();
    });
  });
  document.querySelectorAll('[data-tile]').forEach(function (b) {
    b.addEventListener('click', function () { var f = JSON.parse(b.dataset.tile); st.status = f.status; st.from = f.from; st.to = f.to; st.q = ''; reload(); });
  });

  // audit log
  var md = $('wpMd');
  function closeMd() { md.classList.remove('show'); md.setAttribute('aria-hidden', 'true'); }
  md.addEventListener('click', function (e) { if (e.target === md || e.target.closest('[data-close]')) closeMd(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && md.classList.contains('show')) closeMd(); });
  $('wpBody').addEventListener('click', function (e) {
    var b = e.target.closest('[data-log]'); if (!b) return;
    $('wpMdT').textContent = 'Audit log · ' + b.dataset.no;
    $('wpMdB').innerHTML = '<div class="mz-empty">Loading…</div>';
    md.classList.add('show'); md.setAttribute('aria-hidden', 'false');
    fetch(b.dataset.log, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('The audit log could not be loaded.'); return r.json(); })
      .then(function (d) {
        var logs = d.logs || [];
        $('wpMdB').innerHTML = logs.length ? '<div class="wp-log">' + logs.map(function (l) {
          return '<div><b>' + esc(l.internal_remarks || 'Change') + '</b>' + (l.reference_no ? ' · ' + esc(l.reference_no) : '')
            + '<small>' + esc(l.user) + ' · ' + esc(l.date || l.created_at) + (l.time ? ' ' + esc(l.time) : '') + '</small>'
            + (l.remarks ? '<p>' + esc(l.remarks) + '</p>' : '') + '</div>';
        }).join('') + '</div>' : '<div class="mz-empty">No cancellations or cost recalculations recorded for this invoice.</div>';
      })
      .catch(function (er) { $('wpMdB').innerHTML = '<div class="mz-alert err">' + esc(er.message) + '</div>'; });
  });

  load();
  // (2026-11-25) back / forward to this page shows the browser's saved copy of it: load the rows again
  window.addEventListener('pageshow', function (e) { if (e.persisted) load(); });
})();
</script>
@endsection
