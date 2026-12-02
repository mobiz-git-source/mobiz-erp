{{-- (2026-11-25) Period split for report comparisons: weekly / monthly / quarterly / half-yearly / yearly, graph + table.
     Include once on a report page, then in its script:
       const split = MzSplit.create({
         el: document.getElementById('…'),          // an empty <div>
         key: 'ledger',                             // remembers the chosen split per report
         dec: 2, title: 'Period comparison', sub: '…',
         url: (split) => '…/split?…&split=' + split, // JSON {success, buckets:[{label,start,end,partial,v:{…}}]} or {success:false,error}
         cols: [ {k:'dr', label:'Debits', chart:'bar', color:'#8fb3e3', total:'sum'},
                 {k:'closing', label:'Balance', chart:'line', color:'#0f2a4d', total:'last', fmt:(v)=>…} ],
         change: 'net',                             // column compared with the previous period (change and %)
         onPick: (bucket) => {},                    // optional: click a period (graph bar or table row)
         onStart / onLoad(json, split) / onError(e)  // optional: a page can draw more from the same JSON (e.g. its own table)
       });
       split.load();                                // again whenever the report's filters change (same URL = no reload)
     Server side: MobizErpController periodSplit_buckets() / periodSplit_fill(). --}}
@once
<style>
  .mzsp { border:1px solid #e6e8f0; border-radius:14px; background:#fff; margin:0 0 14px; }
  .mzsp-h { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; padding:12px 16px; border-bottom:1px solid #eef0f5; }
  .mzsp-h b { display:block; font-size:.9rem; color:#1f2937; }
  .mzsp-h small { color:#6b7280; font-size:.74rem; }
  .mzsp-seg { display:inline-flex; border:1px solid #dfe3ee; border-radius:9px; overflow:hidden; }
  .mzsp-seg button { border:0; background:#fff; padding:6px 11px; font-size:.76rem; font-weight:700; color:#4b5563; cursor:pointer; border-right:1px solid #eef0f5; }
  .mzsp-seg button:last-child { border-right:0; }
  .mzsp-seg button.on { background:#4f46e5; color:#fff; }
  .mzsp-tools { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
  .mzsp-bt { height:30px; padding:0 10px; border:1px solid #dfe3ee; border-radius:8px; background:#fff; font-size:.74rem; font-weight:700; color:#374151; cursor:pointer; }
  .mzsp-bt.on { background:#eef2ff; border-color:#c7d2fe; color:#3730a3; }
  .mzsp-chart { position:relative; height:270px; padding:10px 14px 4px; }
  .mzsp-tw { overflow:auto; max-height:420px; border-top:1px solid #eef0f5; }
  .mzsp-t { width:100%; border-collapse:collapse; font-size:.8rem; }
  .mzsp-t th { position:sticky; top:0; z-index:1; background:#f8f9fc; color:#6b7280; font-size:.66rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:8px 10px; border-bottom:1px solid #e6e8f0; text-align:right; white-space:nowrap; }
  .mzsp-t th:first-child, .mzsp-t td:first-child { text-align:left; }
  .mzsp-t td { padding:6px 10px; border-bottom:1px solid #f2f3f7; text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; }
  .mzsp-t tbody tr.pk { cursor:pointer; } .mzsp-t tbody tr.pk:hover td { background:#fafbff; }
  .mzsp-t tfoot td { position:sticky; bottom:0; background:#f3f4ff; font-weight:800; border-top:1px solid #dfe3ee; }
  .mzsp-t .rng { display:block; font-size:.68rem; color:#9ca3af; }
  .mzsp-t .part { font-size:.62rem; font-weight:700; color:#b45309; background:#fff7e8; border-radius:5px; padding:0 5px; margin-left:5px; }
  .mzsp-t .up { color:#047857; } .mzsp-t .dn { color:#b91c1c; }
  .mzsp-t .hi td { background:#f5fff9; } .mzsp-t .lo td { background:#fff7f7; }
  .mzsp-msg { padding:26px 16px; text-align:center; color:#6b7280; font-size:.82rem; }
  .mzsp-msg.err { color:#b91c1c; background:#fef2f2; margin:12px 16px; border-radius:9px; padding:10px 12px; text-align:left; font-weight:600; }
  @media print { .mzsp-seg, .mzsp-tools, .mzsp-chart { display:none !important; } .mzsp-tw { max-height:none; overflow:visible; } }
</style>
<script>
window.MzSplit = (function () {
  'use strict';
  const SPLITS = [['week', 'Weekly'], ['month', 'Monthly'], ['quarter', 'Quarterly'], ['half', 'Half-yearly'], ['year', 'Yearly']];
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  // ISO date -> the company date format (as sys_date), from a sample the server formats
  const SYS = (function (x) {
    x = String(x).replace('2001', '{Y}').replace('February', '{MMMM}').replace('Feb', '{MMM}').replace('03', '{DD}').replace('02', '{MM}');
    return x.replace(/\b01\b/, '{YY}').replace(/\b3\b/, '{D}').replace(/\b2\b/, '{M}');
  })(@json(function_exists('sys_date') ? sys_date('2001-02-03') : '2001-02-03'));
  const ML = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
  const sysDate = (s) => {
    const p = String(s || '').slice(0, 10).split('-'); if (p.length !== 3) return String(s || '');
    const mi = +p[1] - 1;
    return SYS.replace('{Y}', p[0]).replace('{YY}', p[0].slice(2)).replace('{MMMM}', ML[mi] || '').replace('{MMM}', (ML[mi] || '').slice(0, 3))
      .replace('{DD}', p[2]).replace('{MM}', p[1]).replace('{D}', String(+p[2])).replace('{M}', String(+p[1]));
  };

  // Chart.js 4 (the layout has an old Chart.js 2 on window.Chart: keep that one for the pages that use it)
  let chartLib = null, chartWait = null;
  function withChart() {
    if (chartLib) return Promise.resolve(chartLib);
    if (window.Chart && /^4\./.test(window.Chart.version || '')) return Promise.resolve(chartLib = window.Chart);
    if (chartWait) return chartWait;
    chartWait = new Promise((ok, bad) => {
      const prev = window.Chart, sc = document.createElement('script');
      sc.src = 'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js';
      sc.onload = () => { chartLib = window.Chart; if (prev) window.Chart = prev; ok(chartLib); };
      sc.onerror = () => bad(new Error('The graph library could not be loaded (no internet?). The table below still works.'));
      document.head.appendChild(sc);
    });
    return chartWait;
  }

  function create(o) {
    const root = o.el, dec = o.dec ?? 2;
    const nf = new Intl.NumberFormat(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec });
    const eps = Math.pow(10, -dec) / 2;
    const fmt = (c, v) => c.fmt ? c.fmt(v) : (Math.abs(v || 0) < eps ? '–' : (c.k === 'count' ? Number(v).toLocaleString() : nf.format(v)));
    const compact = (v) => { const a = Math.abs(v); return (v < 0 ? '−' : '') + (a >= 1e9 ? (a / 1e9).toFixed(2) + 'B' : a >= 1e6 ? (a / 1e6).toFixed(2) + 'M' : a >= 1e4 ? (a / 1e3).toFixed(1) + 'K' : nf.format(a)); };
    const KEY = 'mzsplit_' + (o.key || 'x');
    let split = 'month', view = o.defaultView || 'both', data = null, chart = null, lastUrl = null, busy = 0;
    try { const p = JSON.parse(localStorage.getItem(KEY) || '{}'); if (p.split) split = p.split; if (p.view) view = p.view; } catch (e) {}
    const save = () => { try { localStorage.setItem(KEY, JSON.stringify({ split, view })); } catch (e) {} };
    const ch = o.cols.find((c) => c.k === o.change);

    root.className = 'mzsp';
    root.innerHTML = '<div class="mzsp-h"><div><b>' + esc(o.title || 'Period comparison') + '</b><small>' + esc(o.sub || '') + '</small></div>'
      + '<div class="mzsp-tools"><div class="mzsp-seg" data-r="split">' + SPLITS.map((s) => '<button type="button" data-v="' + s[0] + '">' + s[1] + '</button>').join('') + '</div>'
      + '<div class="mzsp-seg" data-r="view"><button type="button" data-v="both">Graph + table</button><button type="button" data-v="chart">Graph</button><button type="button" data-v="table">Table</button></div>'
      + '<button type="button" class="mzsp-bt" data-r="csv" title="Download the table (opens in Excel)">Excel</button></div></div>'
      + '<div data-r="body"></div>';
    const q = (r) => root.querySelector('[data-r="' + r + '"]');
    const body = q('body');
    const mark = () => {
      q('split').querySelectorAll('button').forEach((b) => b.classList.toggle('on', b.dataset.v === split));
      q('view').querySelectorAll('button').forEach((b) => b.classList.toggle('on', b.dataset.v === view));
    };
    mark();
    q('split').addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b || b.dataset.v === split) return; split = b.dataset.v; save(); mark(); load(true); });
    q('view').addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; view = b.dataset.v; save(); mark(); render(); });
    q('csv').addEventListener('click', csv);

    function load(force) {
      const url = o.url(split);
      if (!force && url === lastUrl && data) return;
      lastUrl = url;
      const my = ++busy;
      body.innerHTML = '<div class="mzsp-msg">Loading…</div>';
      if (o.onStart) o.onStart(split);
      fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then((r) => r.json().catch(() => { throw new Error('The server returned an error (' + r.status + ').'); }))
        .then((j) => {
          if (my !== busy) return;
          if (!j.success) throw new Error(j.error || j.message || 'The comparison could not be loaded.');
          data = j; render();
          if (o.onLoad) o.onLoad(j, split);
        })
        .catch((e) => { if (my !== busy) return; data = null; lastUrl = null; body.innerHTML = '<div class="mzsp-msg err">' + esc(e.message) + '</div>'; if (o.onError) o.onError(e); });
    }

    function changeOf(i) {
      if (!ch || i === 0) return null;
      const a = data.buckets[i - 1].v[ch.k], b = data.buckets[i].v[ch.k];
      return { d: b - a, p: Math.abs(a) > eps ? (b - a) / Math.abs(a) * 100 : null };
    }

    function render() {
      if (chart) { chart.destroy(); chart = null; }
      if (!data) return;
      const B = data.buckets;
      if (!B.length) { body.innerHTML = '<div class="mzsp-msg">No periods in this range.</div>'; return; }
      let h = '';
      if (view !== 'table') h += '<div class="mzsp-chart"><canvas></canvas></div>' + (B.length < 2 ? '<div class="mzsp-msg" style="padding:4px 16px 10px">Only one period in this date range: choose a longer range or a shorter split to compare.</div>' : '');
      if (view !== 'chart') {
        // best / worst period of the compared column (full periods only)
        let hi = -1, lo = -1;
        if (ch && B.length > 2) B.forEach((b, i) => { if (b.partial) return; if (hi < 0 || b.v[ch.k] > B[hi].v[ch.k]) hi = i; if (lo < 0 || b.v[ch.k] < B[lo].v[ch.k]) lo = i; });
        h += '<div class="mzsp-tw"><table class="mzsp-t"><thead><tr><th>Period</th>' + o.cols.map((c) => '<th>' + esc(c.label) + '</th>').join('')
          + (ch ? '<th title="' + esc(ch.label) + ' compared with the previous period">Change</th><th>%</th>' : '') + '</tr></thead><tbody>';
        B.forEach((b, i) => {
          const c = changeOf(i);
          h += '<tr class="' + (o.onPick ? 'pk' : '') + (i === hi ? ' hi' : i === lo ? ' lo' : '') + '" data-i="' + i + '"' + (o.onPick ? ' title="Open this period"' : '') + '><td><b>' + esc(b.label) + '</b>' + (b.partial ? '<span class="part" title="Not a full period: the date range starts or ends inside it">part</span>' : '')
            + (i === hi ? ' <span class="part" style="color:#047857;background:#ecfdf5">highest</span>' : i === lo ? ' <span class="part" style="color:#b91c1c;background:#fef2f2">lowest</span>' : '')
            + '<span class="rng">' + esc((o.date || sysDate)(b.start)) + ' – ' + esc((o.date || sysDate)(b.end)) + '</span></td>'
            + o.cols.map((col) => '<td>' + fmt(col, b.v[col.k]) + '</td>').join('')
            + (ch ? (c ? '<td class="' + (c.d > eps ? 'up' : c.d < -eps ? 'dn' : '') + '">' + (c.d > eps ? '▲ ' : c.d < -eps ? '▼ ' : '') + nf.format(Math.abs(c.d)) + '</td><td class="' + (c.d > eps ? 'up' : c.d < -eps ? 'dn' : '') + '">' + (c.p === null ? '–' : (c.p > 0 ? '+' : '') + c.p.toFixed(1) + '%') + '</td>' : '<td>–</td><td>–</td>') : '')
            + '</tr>';
        });
        h += '</tbody><tfoot><tr><td>Total · ' + B.length + ' period' + (B.length === 1 ? '' : 's') + '</td>' + o.cols.map((c) => {
          if (c.total === 'sum') return '<td>' + fmt(c, B.reduce((s, b) => s + (b.v[c.k] || 0), 0)) + '</td>';
          if (c.total === 'last') return '<td>' + fmt(c, B[B.length - 1].v[c.k]) + '</td>';
          if (c.total === 'first') return '<td>' + fmt(c, B[0].v[c.k]) + '</td>';
          if (c.total === 'avg') return '<td>' + fmt(c, B.reduce((s, b) => s + (b.v[c.k] || 0), 0) / B.length) + '</td>';
          return '<td></td>';
        }).join('') + (ch ? '<td></td><td></td>' : '') + '</tr></tfoot></table></div>';
      }
      body.innerHTML = h;
      if (o.onPick) body.querySelectorAll('tr.pk').forEach((tr) => tr.addEventListener('click', () => o.onPick(B[+tr.dataset.i])));
      if (view !== 'table') drawChart(B);
    }

    function drawChart(B) {
      const cv = body.querySelector('canvas');
      withChart().then((C) => {
        if (!cv.isConnected) return;
        const sets = o.cols.filter((c) => c.chart).map((c, i) => ({
          type: c.chart, label: c.label, data: B.map((b) => c.plot ? c.plot(b.v[c.k]) : b.v[c.k]),
          backgroundColor: c.color, borderColor: c.color, borderRadius: c.chart === 'bar' ? 4 : 0,
          tension: .3, pointRadius: c.chart === 'line' ? 3 : 0, order: c.chart === 'line' ? 1 : 2, yAxisID: c.axis === 'right' ? 'y1' : 'y',
        }));
        const right = o.cols.some((c) => c.chart && c.axis === 'right');
        chart = new C(cv, {
          data: { labels: B.map((b) => b.label + (b.partial ? ' *' : '')), datasets: sets },
          options: {
            responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: {
              legend: { position: 'bottom', labels: { boxWidth: 12 } },
              tooltip: { callbacks: {
                title: (it) => { const b = B[it[0].dataIndex]; return b.label + (b.partial ? ' (part)' : ''); },
                label: (c) => c.dataset.label + ': ' + nf.format(c.parsed.y),
                afterBody: (it) => { const c = changeOf(it[0].dataIndex); return c && ch ? ch.label + ' vs previous: ' + (c.d >= 0 ? '+' : '−') + nf.format(Math.abs(c.d)) + (c.p === null ? '' : ' (' + (c.p > 0 ? '+' : '') + c.p.toFixed(1) + '%)') : ''; },
              } },
            },
            scales: Object.assign({ y: { ticks: { callback: (v) => compact(v) }, grid: { color: '#eef1f5' } }, x: { grid: { display: false } } },
              right ? { y1: { position: 'right', ticks: { callback: (v) => compact(v) }, grid: { display: false } } } : {}),
            onClick: (e, els) => { if (o.onPick && els.length) o.onPick(B[els[0].index]); },
          },
        });
      }).catch((e) => { const w = body.querySelector('.mzsp-chart'); if (w) w.outerHTML = '<div class="mzsp-msg err">' + esc(e.message) + '</div>'; });
    }

    function csv() {
      if (!data || !data.buckets.length) return;
      const cell = (v) => { v = String(v ?? ''); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
      const raw = (c, v) => c.csv ? c.csv(v) : (Math.round((v || 0) * Math.pow(10, dec)) / Math.pow(10, dec));
      const rows = [[o.title || 'Period comparison', o.sub || ''], ['Period', 'From', 'To', 'Full period'].concat(o.cols.map((c) => c.label), ch ? [ch.label + ' vs previous', '%'] : [])];
      data.buckets.forEach((b, i) => {
        const c = changeOf(i);
        rows.push([b.label, b.start, b.end, b.partial ? 'No' : 'Yes'].concat(o.cols.map((col) => raw(col, b.v[col.k])),
          ch ? [c ? raw(ch, c.d) : '', c && c.p !== null ? c.p.toFixed(1) : ''] : []));
      });
      const blob = new Blob(['﻿' + rows.map((r) => r.map(cell).join(',')).join('\r\n')], { type: 'text/csv;charset=utf-8' });
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = (o.file || o.key || 'comparison') + '_' + split + '.csv';
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(() => URL.revokeObjectURL(a.href), 1000);
    }

    return { load: (force) => load(!!force), get split() { return split; } };
  }
  return { create };
})();
</script>
@endonce
