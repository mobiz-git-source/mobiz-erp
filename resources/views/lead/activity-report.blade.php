@extends('layouts.layout')
@section('content')
{{-- (2026-12-16) Lead activity: calls, meetings, WhatsApp ... per lead owner (or per person who logged them) for a week,
     a month or any dates (MobizErpController@lead_activityReport / lead_activityReportData). --}}
@include('partials.mz-style')
<style>
  .la-bar { display:flex; flex-wrap:wrap; align-items:center; gap:10px; margin-bottom:12px; }
  .la-seg { display:inline-flex; background:#fff; border:1px solid var(--line); border-radius:10px; padding:3px; gap:2px; }
  .la-seg button { border:0; background:none; height:30px; padding:0 12px; border-radius:7px; font-size:.8rem; font-weight:600; color:#475569; cursor:pointer; }
  .la-seg button.on { background:var(--accent); color:#fff; }
  .la-dates { display:none; align-items:center; gap:6px; }
  .la-dates.on { display:inline-flex; }
  .la-dates input { height:36px; border:1px solid var(--line); border-radius:8px; padding:0 8px; font-size:.82rem; }
  .la-lbl { font-size:.7rem; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; }
  .la-period { margin-left:auto; font-weight:700; color:var(--ink); font-size:.9rem; }
  .la-tbl { width:100%; border-collapse:collapse; font-size:.84rem; }
  .la-tbl th { background:#f8f9fc; color:var(--mz-th-color); font-size:var(--mz-th-size); font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:9px 10px; border-bottom:1px solid var(--line); text-align:right; white-space:nowrap; }
  .la-tbl th:first-child, .la-tbl td:first-child { text-align:left; }
  .la-tbl td { padding:8px 10px; border-bottom:1px solid #f1f3f8; text-align:right; font-variant-numeric:tabular-nums; }
  .la-tbl tr.sel td { background:#f5f6ff; }
  .la-tbl td.z { color:#cbd5e1; }
  .la-tbl button.n { border:0; background:none; font:inherit; font-weight:700; color:var(--ink); cursor:pointer; padding:2px 6px; border-radius:6px; }
  .la-tbl button.n:hover { background:#eef0ff; color:var(--accent); }
  .la-tbl tfoot td { font-weight:800; border-top:2px solid var(--line); background:#fcfcfe; }
  .la-who { display:flex; align-items:center; gap:9px; }
  .la-av { width:28px; height:28px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:800; color:#fff; flex:none; }
  .la-stack { display:flex; height:8px; border-radius:4px; overflow:hidden; background:#f1f5f9; min-width:90px; margin-top:4px; }
  .la-stack i { display:block; height:100%; }
  .la-legend { display:flex; flex-wrap:wrap; gap:12px; font-size:.75rem; color:#475569; }
  .la-legend i { display:inline-block; width:10px; height:10px; border-radius:3px; margin-right:5px; vertical-align:-1px; }
  .la-chart { padding:14px 14px 6px; overflow-x:auto; }
  .la-chart svg { display:block; }
  .la-grid2 { display:grid; grid-template-columns:minmax(0, 1fr); gap:12px; }
  .la-feed { max-height:560px; overflow:auto; }
  .la-it { display:grid; grid-template-columns:92px 120px minmax(0, 1fr); gap:10px; padding:9px 14px; border-bottom:1px solid #f1f3f8; font-size:.82rem; }
  @media (max-width: 760px) { .la-it { grid-template-columns:1fr; gap:2px; } }
  .la-it .t { font-weight:700; }
  .la-it .d { color:var(--muted); font-size:.76rem; }
  .la-it a { font-weight:700; color:#3730a3 !important; }
  .la-it p { margin:2px 0 0; color:#475569; }
  .la-chip { display:inline-flex; align-items:center; gap:6px; height:26px; padding:0 10px; border-radius:99px; background:#eef0ff; color:#3730a3; font-size:.76rem; font-weight:700; }
  .la-chip button { border:0; background:none; color:inherit; cursor:pointer; font-size:.9rem; padding:0; }
  .la-empty { padding:28px; text-align:center; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Lead activity</h1><p>Calls, meetings and messages per salesperson, for a week, a month or any dates</p></div>
        <div class="mz-right">
          <button type="button" class="mz-hb" id="laExcel"><i class="mdi mdi-file-excel-outline"></i> Excel</button>
          <a class="mz-hb" href="{{ route('leads.index') }}"><i class="mdi mdi-arrow-left"></i> Leads</a>
        </div>
      </div>

      <div class="la-bar">
        <div class="la-seg" id="laPeriod">
          <button type="button" data-p="today">Today</button>
          <button type="button" data-p="week" class="on">This week</button>
          <button type="button" data-p="last_week">Last week</button>
          <button type="button" data-p="month">This month</button>
          <button type="button" data-p="last_month">Last month</button>
          <button type="button" data-p="custom">Dates</button>
        </div>
        <div class="la-dates" id="laDates">
          <input type="date" id="laFrom" value="{{ now()->startOfWeek()->toDateString() }}" max="{{ date('Y-m-d') }}" aria-label="From">
          <span class="la-lbl">to</span>
          <input type="date" id="laTo" value="{{ date('Y-m-d') }}" aria-label="To">
        </div>
        <span class="la-lbl" style="margin-left:6px">Count by</span>
        <div class="la-seg" id="laBy">
          <button type="button" data-b="owner" class="on" title="The lead's owner">Lead owner</button>
          <button type="button" data-b="done_by" title="Who logged the activity">Logged by</button>
        </div>
        <span class="la-period" id="laLabel"></span>
      </div>

      <div class="mz-kpis" id="laKpis"></div>

      <div class="mz-card" style="margin-bottom:12px">
        <div class="mz-card-h"><h3>By salesperson</h3><small>click a number to see those activities</small></div>
        <div class="mz-scroll"><table class="la-tbl" id="laTbl"></table></div>
      </div>

      <div class="mz-card" style="margin-bottom:12px">
        <div class="mz-card-h"><h3 id="laTrendT">Trend</h3><div class="la-legend" id="laLegend"></div></div>
        <div class="la-chart" id="laChart"></div>
      </div>

      <div class="mz-card">
        <div class="mz-card-h"><h3>Activities</h3><div id="laFilter" style="display:flex;gap:6px;flex-wrap:wrap"></div></div>
        <div class="la-feed" id="laFeed"></div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var URL_DATA = @json(route('leads.activity-report.data'));
  var URL_LEAD = @json(url('leads')) + '/';
  var COLORS = { 'Call': '#4f46e5', 'Meeting': '#0e7c6b', 'WhatsApp': '#22a55b', 'Email': '#0284c7', 'Follow-up': '#d97706', 'Note': '#94a3b8', 'Other': '#cbd5e1' };
  var AV = ['#4f46e5', '#0e7c6b', '#b45309', '#be185d', '#0369a1', '#7c3aed', '#15803d', '#c2410c'];
  var st = { period: 'week', by: 'owner', from: '', to: '', person: null, type: null };
  try { var saved = JSON.parse(localStorage.getItem('leadActivity') || '{}'); if (saved.period) st.period = saved.period; if (saved.by) st.by = saved.by; } catch (e) {}
  var data = null, seq = 0;
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  var nf = function (n) { return Number(n || 0).toLocaleString(); };
  var initials = function (n) { return String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase(); };

  function seg(id, attr, val) { document.querySelectorAll('#' + id + ' button').forEach(function (b) { b.classList.toggle('on', b.dataset[attr] === val); }); }

  function load() {
    var my = ++seq;
    seg('laPeriod', 'p', st.period); seg('laBy', 'b', st.by);
    $('laDates').classList.toggle('on', st.period === 'custom');
    try { localStorage.setItem('leadActivity', JSON.stringify({ period: st.period, by: st.by })); } catch (e) {}
    var p = new URLSearchParams({ period: st.period, by: st.by });
    if (st.period === 'custom') { p.set('from', $('laFrom').value); p.set('to', $('laTo').value); }
    $('laTbl').style.opacity = '.5';
    fetch(URL_DATA + '?' + p.toString(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (my !== seq) return;
        $('laTbl').style.opacity = '1';
        if (d.error) { $('laTbl').innerHTML = '<tr><td class="la-empty">' + esc(d.error) + '</td></tr>'; return; }
        data = d; render();
      })
      .catch(function () { if (my === seq) { $('laTbl').style.opacity = '1'; $('laTbl').innerHTML = '<tr><td class="la-empty">Could not load the report. Check the connection and try again.</td></tr>'; } });
  }

  function render() {
    var d = data;
    $('laLabel').textContent = d.label;
    var k = function (label, val, note, cls) { return '<div class="mz-kpi' + (cls ? ' ' + cls : '') + '"><span>' + label + '</span><b>' + nf(val) + '</b><small>' + note + '</small></div>'; };
    $('laKpis').innerHTML = k('Activities', d.total, 'logged in the period')
      + k('Calls', d.totals['Call'], 'phone calls')
      + k('Meetings', d.totals['Meeting'], 'meetings and visits', 'good')
      + k('WhatsApp', d.totals['WhatsApp'], 'messages logged')
      + k('Leads worked on', d.leads_touched, 'with at least one activity')
      + k('New leads', d.new_leads, 'added in the period', 'amber');

    // per person
    var types = d.types.filter(function (t) { return t !== 'Other' || d.totals['Other'] > 0; });
    var rows = d.rows.filter(function (r) { return r.total > 0 || r.new_leads > 0 || r.id > 0; });
    var maxT = Math.max.apply(null, rows.map(function (r) { return r.total; }).concat([1]));
    var h = '<thead><tr><th>' + (d.by === 'owner' ? 'Lead owner' : 'Logged by') + '</th>' + types.map(function (t) { return '<th>' + esc(t) + '</th>'; }).join('')
      + '<th>Total</th><th title="Different leads with an activity">Leads</th><th title="Leads added in the period">New leads</th></tr></thead><tbody>';
    if (!rows.length) h += '<tr><td colspan="' + (types.length + 4) + '" class="la-empty">No activities in this period.</td></tr>';
    rows.forEach(function (r, i) {
      var bar = types.map(function (t) { return r.types[t] ? '<i style="width:' + (r.types[t] / maxT * 100) + '%;background:' + COLORS[t] + '" title="' + esc(t) + ': ' + r.types[t] + '"></i>' : ''; }).join('');
      h += '<tr' + (st.person === r.id ? ' class="sel"' : '') + '><td><div class="la-who"><span class="la-av" style="background:' + AV[(r.id || 0) % AV.length] + '">' + esc(initials(r.name)) + '</span><div style="min-width:0"><b>' + esc(r.name) + '</b><div class="la-stack">' + bar + '</div></div></div></td>'
        + types.map(function (t) { return r.types[t] ? '<td><button type="button" class="n" data-p="' + r.id + '" data-t="' + esc(t) + '">' + nf(r.types[t]) + '</button></td>' : '<td class="z">0</td>'; }).join('')
        + '<td>' + (r.total ? '<button type="button" class="n" data-p="' + r.id + '">' + nf(r.total) + '</button>' : '<span style="color:#cbd5e1">0</span>') + '</td>'
        + '<td>' + nf(r.leads) + '</td><td>' + nf(r.new_leads) + '</td></tr>';
    });
    h += '</tbody><tfoot><tr><td>Total</td>' + types.map(function (t) { return '<td>' + nf(d.totals[t]) + '</td>'; }).join('') + '<td>' + nf(d.total) + '</td><td>' + nf(d.leads_touched) + '</td><td>' + nf(d.new_leads) + '</td></tr></tfoot>';
    $('laTbl').innerHTML = h;

    chart(d, types);
    feed();
  }

  // stacked columns per day / week / month
  function chart(d, types) {
    $('laTrendT').textContent = 'Trend by ' + d.bucket;
    $('laLegend').innerHTML = types.map(function (t) { return '<span><i style="background:' + COLORS[t] + '"></i>' + esc(t) + '</span>'; }).join('');
    var b = d.trend, n = b.length;
    if (!n) { $('laChart').innerHTML = ''; return; }
    var totals = b.map(function (x) { return types.reduce(function (s, t) { return s + (x.types[t] || 0); }, 0); });
    var max = Math.max.apply(null, totals.concat([1]));
    var colW = Math.max(18, Math.min(56, Math.floor(900 / n) - 8)), gap = 8, H = 170, top = 16, W = n * (colW + gap) + 36;
    var s = '<svg width="' + W + '" height="' + (H + top + 34) + '" role="img" aria-label="Activities per ' + d.bucket + '">';
    for (var g = 0; g <= 4; g++) { var y = top + H - H * g / 4; s += '<line x1="30" x2="' + W + '" y1="' + y + '" y2="' + y + '" stroke="#eef0f5"/><text x="24" y="' + (y + 4) + '" font-size="10" fill="#94a3b8" text-anchor="end">' + Math.round(max * g / 4) + '</text>'; }
    b.forEach(function (x, i) {
      var cx = 36 + i * (colW + gap), y = top + H;
      types.forEach(function (t) {
        var v = x.types[t] || 0; if (!v) return;
        var hh = H * v / max; y -= hh;
        s += '<rect x="' + cx + '" y="' + y + '" width="' + colW + '" height="' + hh + '" fill="' + COLORS[t] + '"><title>' + esc(x.label) + ' · ' + esc(t) + ': ' + v + '</title></rect>';
      });
      if (totals[i]) s += '<text x="' + (cx + colW / 2) + '" y="' + (y - 4) + '" font-size="10" font-weight="700" fill="#334155" text-anchor="middle">' + totals[i] + '</text>';
      if (n <= 16 || i % Math.ceil(n / 16) === 0) s += '<text x="' + (cx + colW / 2) + '" y="' + (top + H + 16) + '" font-size="10" fill="#64748b" text-anchor="middle">' + esc(x.label) + '</text>';
    });
    $('laChart').innerHTML = s + '</svg>';
  }

  function feed() {
    var d = data;
    var list = d.list.filter(function (a) { return (st.person === null || a.p === st.person) && (!st.type || a.type === st.type); });
    var who = st.person === null ? null : (d.rows.find(function (r) { return r.id === st.person; }) || {}).name;
    $('laFilter').innerHTML = (who ? '<span class="la-chip">' + esc(who) + '<button type="button" data-clear="person" aria-label="Show everyone">&times;</button></span>' : '')
      + (st.type ? '<span class="la-chip">' + esc(st.type) + '<button type="button" data-clear="type" aria-label="Show every type">&times;</button></span>' : '')
      + '<small style="color:var(--muted);align-self:center">' + nf(list.length) + ' shown' + (d.more ? ' (the newest 2,000)' : '') + '</small>';
    if (!list.length) { $('laFeed').innerHTML = '<div class="la-empty">No activities' + (who || st.type ? ' for this choice' : ' in this period') + '.</div>'; return; }
    $('laFeed').innerHTML = list.slice(0, 600).map(function (a) {
      return '<div class="la-it"><div><span class="t" style="color:' + COLORS[a.type] + '">' + esc(a.raw || a.type) + '</span><div class="d">' + esc(a.date) + '</div></div>'
        + '<div class="d">' + (a.owner ? 'Owner: ' + esc(a.owner) + '<br>' : '') + (a.by ? 'By: ' + esc(a.by) : '') + '</div>'
        + '<div><a href="' + URL_LEAD + a.lead_id + '" target="_blank" rel="noopener">' + esc(a.lead) + '</a>'
        + (a.text ? '<p>' + esc(a.text) + '</p>' : '') + (a.follow_up ? '<p class="d">Follow-up ' + esc(a.follow_up) + '</p>' : '') + '</div></div>';
    }).join('') + (list.length > 600 ? '<div class="la-empty">Showing the first 600 — use Excel for all.</div>' : '');
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('#laPeriod button'); if (b) { st.period = b.dataset.p; st.person = null; st.type = null; load(); return; }
    b = e.target.closest('#laBy button'); if (b) { st.by = b.dataset.b; st.person = null; st.type = null; load(); return; }
    b = e.target.closest('button.n'); if (b && data) { st.person = Number(b.dataset.p); st.type = b.dataset.t || null; render(); document.getElementById('laFeed').scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    b = e.target.closest('[data-clear]'); if (b && data) { st[b.dataset.clear] = null; render(); }
  });
  ['laFrom', 'laTo'].forEach(function (id) { $(id).addEventListener('change', function () { if (st.period === 'custom') load(); }); });

  // Excel: one sheet per person totals, one with the activities
  $('laExcel').addEventListener('click', function () {
    if (!data) return;
    var d = data, types = d.types;
    var t1 = [[(d.by === 'owner' ? 'Lead owner' : 'Logged by')].concat(types, ['Total', 'Leads', 'New leads'])].concat(
      d.rows.map(function (r) { return [r.name].concat(types.map(function (t) { return r.types[t] || 0; }), [r.total, r.leads, r.new_leads]); }));
    var t2 = [['Date', 'Type', 'Lead', 'Lead owner', 'Logged by', 'Description', 'Follow-up']].concat(
      d.list.map(function (a) { return [a.date, a.raw || a.type, a.lead, a.owner || '', a.by || '', a.text || '', a.follow_up || '']; }));
    var name = 'Lead activity ' + d.from + (d.from !== d.to ? ' to ' + d.to : '');
    if (window.XLSX) {
      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(t1), 'By salesperson');
      XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(t2), 'Activities');
      XLSX.writeFile(wb, name + '.xlsx');
    } else {
      var csv = t1.concat([[]], t2).map(function (row) { return row.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(','); }).join('\r\n');
      var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv' })); a.download = name + '.csv'; a.click();
    }
  });

  load();
})();
</script>
@endsection
