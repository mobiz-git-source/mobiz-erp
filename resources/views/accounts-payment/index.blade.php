@extends('layouts.layout')
@section('content')
@include('partials.mz-style')
@include('accounts-payment._style')
<style>
  .pl-bar { display:flex; flex-wrap:wrap; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .pl-q { position:relative; flex:1 1 300px; max-width:440px; }
  .pl-q i { position:absolute; left:10px; top:50%; transform:translateY(-50%); color:var(--muted); pointer-events:none; }
  .pl-q input { width:100%; height:34px; border:1px solid #e3e7ef; border-radius:9px; padding:0 11px 0 32px; font-size:.82rem; outline:none; }
  .pl-q input:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .pl-cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .pl-fc { height:28px; border:1px solid #e3e7ef; border-radius:8px; padding:0 6px; font-size:.78rem; background:#fff; }
  .pl-tbl td { vertical-align:middle; }
  .pl-tbl .no a { color:var(--ink); font-weight:700; } .pl-tbl .no a:hover { color:var(--accent); }
  .pl-tbl tr.cx td { color:#9aa1ad; } .pl-tbl tr.cx td.n { text-decoration:line-through; }
  .pl-party { max-width:260px; white-space:normal !important; }
  .pl-act { display:inline-flex; gap:4px; justify-content:flex-end; width:100%; }
  .pl-act .mz-btn { height:26px; } .pl-act .ic { width:26px; padding:0; justify-content:center; font-size:.9rem; }
  .pl-pg { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:10px 14px; border-top:1px solid var(--line); font-size:.78rem; color:var(--muted); }
  .pl-pg .mz-btn[disabled] { opacity:.45; cursor:default; }
  .pl-load { position:relative; } .pl-load::after { content:''; position:absolute; inset:0; background:rgba(255,255,255,.55); }
  .pl-md { position:fixed; inset:0; z-index:1060; display:none; align-items:flex-start; justify-content:center; padding:7vh 12px 12px; background:rgba(17,24,39,.45); }
  .pl-md.show { display:flex; }
  .pl-md-c { width:min(820px,100%); max-height:82vh; display:flex; flex-direction:column; background:#fff; border-radius:14px; overflow:hidden; box-shadow:0 24px 60px -20px rgba(30,27,58,.45); }
  .pl-md-h { display:flex; align-items:center; justify-content:space-between; padding:13px 18px; color:#fff; background:linear-gradient(135deg,#3730a3,#4f46e5); font-weight:700; }
  .pl-md-h button { border:0; background:none; color:#fff; font-size:1.4rem; line-height:1; cursor:pointer; opacity:.85; }
  .pl-md-b { padding:12px 16px; overflow:auto; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz ap-form">
      <div class="mz-hero">
        <div><h1>Payments</h1><p>Supplier payments, customer refunds and expense payments</p></div>
        <div class="mz-right">
          <a href="{{ route('accounts.payment.report') }}" class="mz-hb"><i class="mdi mdi-file-chart"></i> Report</a>
          <a href="{{ route('accounts-payment.advance-allocation') }}" class="mz-hb"><i class="mdi mdi-swap-horizontal"></i> Allocate advance</a>
          <a href="{{ url('accounts-payment-cancel') }}" class="mz-hb"><i class="mdi mdi-close-circle-outline"></i> Cancel a payment</a>
          <a href="{{ url('accounts-payment/create') }}" class="mz-hb solid"><i class="mdi mdi-plus"></i> New payment</a>
        </div>
      </div>

      @if ($message = Session::get('success'))<div class="mz-alert ok">{{ $message }}</div>@endif
      @if ($message = Session::get('error'))<div class="mz-alert err">{{ $message }}</div>@endif

      <div class="mz-card" style="overflow:hidden">
        <div class="pl-bar">
          <div class="pl-q"><i class="mdi mdi-magnify"></i><input type="text" id="searchInput" placeholder="Search voucher, party, type, amount, date or status…" autocomplete="off"></div>
          <span class="pl-cnt" id="paginationInfo"></span>
        </div>
        <div class="mz-scroll" id="plWrap">
          <table class="mz-tbl pl-tbl" id="value-table">
            <thead>
              <tr><th>Date</th><th>Voucher</th><th>Paid to</th><th>Mode</th><th class="n">Amount</th><th class="n">VAT</th><th class="n">Round off</th><th class="n">Total</th><th>Status</th><th></th></tr>
            </thead>
            <tbody id="paymentTableBody"><tr><td colspan="10" class="mz-empty">Loading…</td></tr></tbody>
          </table>
        </div>
        <div class="pl-pg">
          <span>Show <select id="lengthSelect" class="pl-fc"><option value="10">10</option><option value="25" selected>25</option><option value="50">50</option><option value="100">100</option></select> per page</span>
          <span style="display:inline-flex;gap:6px;align-items:center">
            <button type="button" class="mz-btn" id="plPrev">‹ Prev</button><span id="plPage"></span><button type="button" class="mz-btn" id="plNext">Next ›</button>
          </span>
        </div>
      </div>

      <div class="pl-md" id="auditLogModal" aria-hidden="true">
        <div class="pl-md-c">
          <div class="pl-md-h"><span id="auditLogModalLabel">Audit log</span><button type="button" data-close aria-label="Close">×</button></div>
          <div class="pl-md-b">
            <table class="ap-mt"><thead><tr><th>Date</th><th>Time</th><th>User</th><th>Program</th><th>Reference</th><th>Remarks</th><th>Internal remarks</th></tr></thead>
              <tbody id="auditLogBody"></tbody></table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL_LIST = {!! json_encode(url('accounts-payment'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var URL_VIEW = {!! json_encode(url('payment-view'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var URL_PRINT = {!! json_encode(url('payment-print'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var URL_CHQ = {!! json_encode(url('cheque-print'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var URL_LOG = {!! json_encode(url('get-audit-logs'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var st = { page: 1, per: 25, q: '', last: 1, draw: 0 };
  try { st.per = +localStorage.getItem('ap_list_per') || 25; } catch (e) {}
  $('lengthSelect').value = String(st.per);

  function hl(t) {
    t = esc(t); if (!st.q) return t;
    var q = esc(st.q), i = t.toLowerCase().indexOf(q.toLowerCase());
    return i < 0 ? t : t.slice(0, i) + '<mark style="background:#fff1b8;padding:0 1px;border-radius:3px">' + t.slice(i, i + q.length) + '</mark>' + t.slice(i + q.length);
  }
  var typePill = { Supplier: 'warn', Customer: 'info', Employee: 'vio', Expense: 'mute', Bank: 'mute' };
  function row(p) {
    var cx = +p.status === 0;
    var adv = p.is_advance === 'Yes' ? ' <span class="ap-pill info">Advance</span>' : '';
    var who = '<b>' + hl(p.party) + '</b>' + (p.account_type ? ' <span class="ap-pill ' + (typePill[p.account_type] || 'mute') + '">' + esc(p.account_type === 'Customer' ? 'Refund' : p.account_type) + '</span>' : '') + adv
      + (p.narration ? '<span class="mz-note">' + hl(p.narration) + '</span>' : '');
    return '<tr class="' + (cx ? 'cx' : '') + '">'
      + '<td>' + hl(p.in_date) + '</td>'
      + '<td class="no"><a href="' + URL_VIEW + '/' + p.id + '">' + hl(p.voucher_no) + '</a></td>'
      + '<td class="pl-party">' + who + '</td>'
      + '<td>' + esc(p.payment_type) + '</td>'
      + '<td class="n">' + hl(p.local_amount) + '</td>'
      + '<td class="n">' + esc(p.vat_amount) + '</td>'
      + '<td class="n">' + esc(p.round_off) + '</td>'
      + '<td class="n"><b>' + hl(p.rounded_total) + '</b></td>'
      + '<td>' + (cx ? '<span class="ap-pill bad">Cancelled</span>' : '<span class="ap-pill ok">Confirmed</span>') + '</td>'
      + '<td><span class="pl-act">'
      + '<a class="mz-btn" href="' + URL_VIEW + '/' + p.id + '">View</a>'
      + (!cx ? '<a class="mz-btn ic" href="' + URL_PRINT + '/' + p.id + '" target="_blank" title="Print voucher"><i class="mdi mdi-printer"></i></a>' : '')
      + (!cx && p.payment_type === 'Cheque' ? '<a class="mz-btn ic" href="' + URL_CHQ + '/' + p.id + '" target="_blank" title="Print cheque"><i class="mdi mdi-credit-card"></i></a>' : '')
      + '<button type="button" class="mz-btn ic" data-log="' + p.id + '" data-no="' + esc(p.voucher_no) + '" data-inv="' + esc(p.invoice_no || '') + '" title="Audit log"><i class="mdi mdi-history"></i></button>'
      + '</span></td></tr>';
  }

  function load() {
    var draw = ++st.draw;
    $('plWrap').classList.add('pl-load');
    var qs = new URLSearchParams({ page: st.page, length: st.per, search: st.q });
    fetch(URL_LIST + '?' + qs, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) throw new Error('The list could not be loaded (' + r.status + ').'); return r.json(); })
      .then(function (d) {
        if (draw !== st.draw) return;
        st.last = d.last_page || 1;
        $('paymentTableBody').innerHTML = d.data && d.data.length ? d.data.map(row).join('')
          : '<tr><td colspan="10" class="mz-empty">' + (st.q ? 'No payment matches "' + esc(st.q) + '".' : 'No payments yet.') + '</td></tr>';
        var from = d.total ? (st.page - 1) * st.per + 1 : 0, to = Math.min(st.page * st.per, d.total);
        $('paginationInfo').textContent = from + '–' + to + ' of ' + d.total;
        $('plPage').textContent = 'Page ' + st.page + ' of ' + st.last;
        $('plPrev').disabled = st.page <= 1; $('plNext').disabled = st.page >= st.last;
      })
      .catch(function (e) { $('paymentTableBody').innerHTML = '<tr><td colspan="10" class="mz-empty" style="color:var(--bad)">' + esc(e.message) + '</td></tr>'; })
      .finally(function () { if (draw === st.draw) $('plWrap').classList.remove('pl-load'); });
  }

  var t = null;
  $('searchInput').addEventListener('input', function () { var v = this.value.trim(); clearTimeout(t); t = setTimeout(function () { st.q = v; st.page = 1; load(); }, 350); });
  $('lengthSelect').addEventListener('change', function () { st.per = +this.value || 25; try { localStorage.setItem('ap_list_per', st.per); } catch (e) {} st.page = 1; load(); });
  $('plPrev').addEventListener('click', function () { if (st.page > 1) { st.page--; load(); } });
  $('plNext').addEventListener('click', function () { if (st.page < st.last) { st.page++; load(); } });

  var md = $('auditLogModal');
  function closeMd() { md.classList.remove('show'); }
  md.addEventListener('click', function (e) { if (e.target === md || e.target.closest('[data-close]')) closeMd(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMd(); });
  $('paymentTableBody').addEventListener('click', function (e) {
    var b = e.target.closest('[data-log]'); if (!b) return;
    $('auditLogModalLabel').textContent = 'Audit log · ' + b.dataset.no;
    $('auditLogBody').innerHTML = '<tr><td colspan="7" class="ap-empty">Loading…</td></tr>';
    md.classList.add('show');
    fetch(URL_LOG + '/' + b.dataset.log + '?source=payment&invoice=' + encodeURIComponent(b.dataset.inv), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        $('auditLogBody').innerHTML = data && data.length ? data.map(function (i) {
          return '<tr><td>' + esc(i.date) + '</td><td>' + esc(i.time) + '</td><td>' + esc(i.user_name) + '</td><td>' + esc(i.program) + '</td><td>' + esc(i.reference_no) + '</td><td>' + esc(i.remarks) + '</td><td>' + esc(i.internal_remarks) + '</td></tr>';
        }).join('') : '<tr><td colspan="7" class="ap-empty">No logs for this payment.</td></tr>';
      })
      .catch(function () { $('auditLogBody').innerHTML = '<tr><td colspan="7" class="ap-empty" style="color:#dc2626">Error loading logs.</td></tr>'; });
  });

  load();
})();
</script>
@endsection
