@extends('layouts.layout')
@section('content')
{{-- (2026-12-01) success / error messages are shown once, under the header (a second copy here sat outside the page and pushed it right) --}}
@include('partials.mz-style')
@include('accounts-payment._style')
<style>
  .rl-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .rl-q { position:relative; flex:1 1 280px; max-width:420px; }
  .rl-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); pointer-events:none; }
  .rl-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .rl-q input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .rl-chip { height:30px; padding:0 12px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.76rem; font-weight:600; color:#475569; cursor:pointer; }
  .rl-chip.on { background:var(--accent); border-color:var(--accent); color:#fff; }
  .rl-sep { width:1px; height:22px; background:var(--line); }
  .rl-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .rl-fc { height:28px; border:1px solid #e3e7ef; border-radius:8px; padding:0 6px; font-size:.78rem; background:#fff; }
  .rl-tbl td { vertical-align:middle; }
  .rl-tbl tr.cx td { color:#9aa1ad; } .rl-tbl tr.cx td.n { text-decoration:line-through; }
  .rl-tbl .no a { color:var(--ink); font-weight:700; } .rl-tbl .no a:hover { color:var(--accent); }
  .rl-party { max-width:280px; white-space:normal !important; }
  .rl-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .rl-act .mz-btn { height:26px; } .rl-act .ic { width:26px; padding:0; justify-content:center; font-size:.9rem; }
  .rl-act .go { background:var(--amber-soft); border-color:#f3dfb5; color:var(--amber) !important; }
  .rl-pg { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  .rl-pg .mz-btn[disabled] { opacity:.45; cursor:default; }
  .rl-load { position:relative; } .rl-load::after { content:''; position:absolute; inset:0; background:rgba(255,255,255,.55); }
  .rl-md { position:fixed; inset:0; z-index:1060; display:none; align-items:flex-start; justify-content:center; padding:7vh 12px 12px; background:rgba(17,24,39,.45); }
  .rl-md.show { display:flex; }
  .rl-md-c { width:min(820px,100%); max-height:82vh; display:flex; flex-direction:column; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .rl-md-h { display:flex; align-items:center; justify-content:space-between; padding:13px 18px; color:#fff; background:linear-gradient(135deg,#3730a3,#4f46e5); font-weight:700; }
  .rl-md-h button { border:0; background:none; color:#fff; font-size:1.4rem; line-height:1; cursor:pointer; opacity:.85; }
  .rl-md-b { padding:12px 16px; overflow:auto; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div><h1>Receipts</h1><p>Customer and group collections, cheques and supplier refunds</p></div>
        <div class="mz-right">
          <a href="{{ route('cheque-collection-report') }}" class="mz-hb"><i class="mdi mdi-file-chart"></i> Cheque report</a>
          <a href="{{ url('advance-receipt-allocation') . '?back=' . urlencode(request()->getRequestUri()) }}" class="mz-hb"><i class="mdi mdi-swap-horizontal"></i> Allocate advance</a>
          <a href="{{ route('payment-collection-new') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New receipt</a>
        </div>
      </div>

      @if($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="rl-bar">
          <div class="rl-q"><i class="mdi mdi-magnify"></i><input type="text" id="rlQ" placeholder="Search receipt, customer, cheque no, date or amount…" autocomplete="off"></div>
          <button type="button" class="rl-chip on" data-st="">All</button>
          <button type="button" class="rl-chip" data-st="1" title="Received but not yet allocated to invoices">To allocate</button>
          <button type="button" class="rl-chip" data-st="2">Complete</button>
          <button type="button" class="rl-chip" data-st="0">Cancelled</button>
          <span class="rl-sep"></span>
          <button type="button" class="rl-chip on" data-kind="">All types</button>
          <button type="button" class="rl-chip" data-kind="receipt">Receipts</button>
          <button type="button" class="rl-chip" data-kind="refund">Supplier refunds</button>
          <span class="rl-cnt" id="rlCnt"></span>
        </div>
        <div class="mz-scroll" id="rlWrap">
          <table class="mz-tbl rl-tbl" id="value-table">
            <thead><tr><th>Date</th><th>Receipt</th><th>From</th><th>Mode</th><th class="n">Amount</th><th class="n">Round off</th><th class="n">Total</th><th>Status</th><th></th></tr></thead>
            <tbody id="rlBody"><tr><td colspan="9" class="mz-empty">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="rl-pg">
          <span>Show <select id="rlLen" class="rl-fc"><option>10</option><option selected>25</option><option>50</option><option>100</option></select> per page</span>
          <span style="display:inline-flex;gap:6px;align-items:center"><button type="button" class="mz-btn" id="rlPrev">‹ Prev</button><span id="rlPage"></span><button type="button" class="mz-btn" id="rlNext">Next ›</button></span>
        </div>
      </div>

      <div class="rl-md" id="rlMd" aria-hidden="true">
        <div class="rl-md-c">
          <div class="rl-md-h"><span id="rlMdT">Audit log</span><button type="button" data-close aria-label="Close">×</button></div>
          <div class="rl-md-b"><table class="ap-mt"><thead><tr><th>Date</th><th>Time</th><th>User</th><th>Program</th><th>Reference</th><th>Remarks</th><th>Internal remarks</th></tr></thead><tbody id="auditLogBody"></tbody></table></div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL = {!! json_encode(url('group-cheque-collection'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var st = { start: 0, len: 25, q: '', status: '', kind: '', total: 0, draw: 0 };
  try { var p = JSON.parse(localStorage.getItem('rcpt_list') || 'null'); if (p) { st.len = p.len || 25; st.status = p.status || ''; st.kind = p.kind || ''; } } catch (e) {}
  $('rlLen').value = String(st.len);
  function save() { try { localStorage.setItem('rcpt_list', JSON.stringify({ len: st.len, status: st.status, kind: st.kind })); } catch (e) {} }

  function hl(t) {
    t = esc(t); if (!st.q) return t;
    var q = esc(st.q), i = t.toLowerCase().indexOf(q.toLowerCase());
    return i < 0 ? t : t.slice(0, i) + '<mark style="background:#fff1b8;padding:0 1px;border-radius:3px">' + t.slice(i, i + q.length) + '</mark>' + t.slice(i + q.length);
  }
  function amt(v) { var n = st.q.replace(/[,\s]/g, ''); return /^\d*\.?\d+$/.test(n) && String(v).replace(/,/g, '').indexOf(n) !== -1 ? '<span style="background:#fff1b8;border-radius:3px;padding:0 1px">' + esc(v) + '</span>' : esc(v); }
  var stPill = { 0: '<span class="ap-pill bad">Cancelled</span>', 1: '<span class="ap-pill warn">To allocate</span>', 2: '<span class="ap-pill ok">Complete</span>' };
  var typePill = { Customer: 'info', Group: 'vio', 'Supplier refund': 'warn' };
  function row(r) {
    var u = r.urls, cx = r.status === 0, link = u.view || u.allocate;
    return '<tr class="' + (cx ? 'cx' : '') + '">'
      + '<td>' + hl(r.date) + '</td>'
      + '<td class="no">' + (link ? '<a href="' + esc(link) + '">' + hl(r.no) + '</a>' : '<b>' + hl(r.no) + '</b>') + (r.cheque_no && r.cheque_no !== '-' ? '<span class="mz-note">Chq ' + hl(r.cheque_no) + '</span>' : '') + '</td>'
      + '<td class="rl-party"><b>' + hl(r.party) + '</b> <span class="ap-pill ' + (typePill[r.party_type] || 'mute') + '">' + esc(r.party_type) + '</span></td>'
      + '<td>' + hl(r.mode) + '</td>'
      + '<td class="n">' + amt(r.amount) + '</td>'
      + '<td class="n">' + esc(r.round_off) + '</td>'
      + '<td class="n"><b>' + amt(r.total) + '</b></td>'
      + '<td>' + (stPill[r.status] || '') + '</td>'
      + '<td><span class="rl-act">'
      + (u.allocate ? '<a class="mz-btn go" href="' + esc(u.allocate) + '"><i class="mdi mdi-format-list-checks"></i> Allocate</a>' : '')
      + (u.view ? '<a class="mz-btn" href="' + esc(u.view) + '">View</a>' : '')
      + (u.print ? '<a class="mz-btn ic" href="' + esc(u.print) + '" target="_blank" title="Print"><i class="mdi mdi-printer"></i></a>' : '')
      + (u.log ? '<button type="button" class="mz-btn ic" data-log="' + esc(u.log) + '" data-no="' + esc(r.no) + '" title="Audit log"><i class="mdi mdi-history"></i></button>' : '')
      + '</span></td></tr>';
  }
  function sync() {
    document.querySelectorAll('[data-st]').forEach(function (c) { c.classList.toggle('on', c.dataset.st === st.status); });
    document.querySelectorAll('[data-kind]').forEach(function (c) { c.classList.toggle('on', c.dataset.kind === st.kind); });
  }
  function load() {
    sync(); save();
    var draw = ++st.draw;
    $('rlWrap').classList.add('rl-load');
    var qs = new URLSearchParams({ mz: 1, draw: draw, start: st.start, length: st.len, 'search[value]': st.q, status: st.status, kind: st.kind });
    fetch(URL + '?' + qs, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error('The list could not be loaded (' + r.status + ').'); return r.json(); })
      .then(function (d) {
        if (draw !== st.draw) return;
        st.total = d.recordsFiltered;
        $('rlBody').innerHTML = d.data.length ? d.data.map(row).join('') : '<tr><td colspan="9" class="mz-empty">No receipt matches.</td></tr>';
        var from = d.recordsFiltered ? st.start + 1 : 0, to = Math.min(st.start + st.len, d.recordsFiltered);
        $('rlCnt').textContent = from + '–' + to + ' of ' + d.recordsFiltered;
        var pages = Math.max(1, Math.ceil(d.recordsFiltered / st.len)), page = Math.floor(st.start / st.len) + 1;
        $('rlPage').textContent = 'Page ' + page + ' of ' + pages; $('rlPrev').disabled = page <= 1; $('rlNext').disabled = page >= pages;
      })
      .catch(function (e) { $('rlBody').innerHTML = '<tr><td colspan="9" class="mz-empty" style="color:var(--bad)">' + esc(e.message) + '</td></tr>'; })
      .finally(function () { if (draw === st.draw) $('rlWrap').classList.remove('rl-load'); });
  }
  var t = null;
  $('rlQ').addEventListener('input', function () { var v = this.value.trim(); clearTimeout(t); t = setTimeout(function () { st.q = v; st.start = 0; load(); }, 350); });
  document.querySelectorAll('[data-st]').forEach(function (c) { c.addEventListener('click', function () { st.status = c.dataset.st; st.start = 0; load(); }); });
  document.querySelectorAll('[data-kind]').forEach(function (c) { c.addEventListener('click', function () { st.kind = c.dataset.kind; st.start = 0; load(); }); });
  $('rlLen').addEventListener('change', function () { st.len = +this.value; st.start = 0; load(); });
  $('rlPrev').addEventListener('click', function () { st.start = Math.max(0, st.start - st.len); load(); });
  $('rlNext').addEventListener('click', function () { if (st.start + st.len < st.total) { st.start += st.len; load(); } });

  var md = $('rlMd');
  md.addEventListener('click', function (e) { if (e.target === md || e.target.closest('[data-close]')) md.classList.remove('show'); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') md.classList.remove('show'); });
  $('rlBody').addEventListener('click', function (e) {
    var b = e.target.closest('[data-log]'); if (!b) return;
    $('rlMdT').textContent = 'Audit log · ' + b.dataset.no;
    $('auditLogBody').innerHTML = '<tr><td colspan="7" class="ap-empty">Loading…</td></tr>';
    md.classList.add('show');
    fetch(b.dataset.log, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      $('auditLogBody').innerHTML = d.success && d.logs.length ? d.logs.map(function (i) {
        return '<tr><td>' + esc(i.date) + '</td><td>' + esc(i.time) + '</td><td>' + esc(i.user) + '</td><td>' + esc(i.program) + '</td><td>' + esc(i.reference_no) + '</td><td>' + esc(i.remarks) + '</td><td>' + esc(i.internal_remarks) + '</td></tr>';
      }).join('') : '<tr><td colspan="7" class="ap-empty">No audit logs for this receipt.</td></tr>';
    }).catch(function () { $('auditLogBody').innerHTML = '<tr><td colspan="7" class="ap-empty" style="color:#dc2626">Error loading logs.</td></tr>'; });
  });
  load();
})();
</script>

<script>
  // (2026-11-20) coming back to this list with the browser's Back button showed it as it was before (e.g. a credit
  // still open after it was allocated): reload it when the browser restores it from memory
  window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
</script>
@endsection
