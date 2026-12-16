{{-- Statement document shell (A4, letterhead, print / Excel / close, journal pop-up). Sections: body. Needs $store, $soaMeta, $currencyDecimals. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="format-detection" content="telephone=no, date=no, email=no, address=no">{{-- (2026-11-18) iPhone: numbers are not turned into phone links --}}
@php $shared = $shared ?? false; @endphp
<title>@yield('title', 'Statement of account')</title>
<style>
  :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --line2:#d1d5db; --soft:#f8fafc; --brand:#1e3a8a; --brand-soft:#eef2ff; --red:#b91c1c; --green:#047857; }
  * { margin:0; padding:0; box-sizing:border-box; }
  html, body { background:#e9edf3; }
  /* (2026-11-18) iPhone Safari enlarges the text of wide cells (the opening / closing balance rows) on its own: keep sizes as set */
  html { -webkit-text-size-adjust:100%; text-size-adjust:100%; }
  body { font-family:"Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size:11px; color:var(--ink); -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  .fab { position:fixed; top:16px; right:20px; z-index:10; display:flex; gap:8px; }
  .fab button, .fab a { display:inline-flex; align-items:center; gap:6px; padding:9px 16px; border:0; border-radius:7px; background:var(--brand); color:#fff; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; box-shadow:0 4px 14px rgba(30,58,138,.3); }
  .fab .light { background:#fff; color:var(--ink); box-shadow:0 2px 8px rgba(15,23,42,.15); }
  .paper { width:210mm; margin:28px auto; padding:13mm 12mm; background:#fff; border-radius:4px; box-shadow:0 4px 24px rgba(15,23,42,.12); }
  /* (2026-11-18) phones: the page keeps its A4 layout and is scaled down to the screen (JS sets zoom), instead of being squeezed */
  @media screen and (max-width: 820px) {
    .fab { position:sticky; top:0; right:auto; justify-content:center; flex-wrap:wrap; padding:8px; background:rgba(233,237,243,.96); backdrop-filter:blur(4px); }
    .fab button, .fab a { padding:8px 12px; font-size:12.5px; }
    .paper { margin:10px auto; }
  }
  /* while the PDF is drawn: the page exactly as printed */
  body.pdfing .paper { zoom:1 !important; margin:0 auto; box-shadow:none; border-radius:0; }
  body.pdfing .fab { display:none; }
  .busy { position:fixed; inset:0; z-index:30; display:none; align-items:center; justify-content:center; background:rgba(15,23,42,.35); color:#fff; font-size:14px; font-weight:600; }
  .busy.on { display:flex; }
  .paper + .paper { margin-top:18px; }
  .lh { display:flex; justify-content:space-between; align-items:flex-start; gap:20px; padding-bottom:10px; }
  .lh h2 { font-size:17px; color:var(--brand); }
  .lh .meta { font-style:normal; color:var(--muted); font-size:10px; line-height:1.55; margin-top:3px; white-space:pre-line; }
  .lh img { width:4.6cm; height:1.8cm; object-fit:contain; }
  .strip { display:flex; justify-content:space-between; align-items:center; padding:9px 0; border-top:3px solid var(--brand); border-bottom:1px solid var(--line); }
  .strip h1 { font-size:15px; letter-spacing:.6px; text-transform:uppercase; }
  .strip .pill { padding:3px 12px; border-radius:999px; background:var(--brand-soft); color:var(--brand); font-weight:700; font-size:10.5px; }
  .info { display:grid; grid-template-columns:1.6fr 1fr 1fr; margin:12px 0; border:1px solid var(--line); border-radius:8px; overflow:hidden; }
  .info div { padding:7px 11px; border-right:1px solid var(--line); border-bottom:1px solid var(--line); }
  .info div:nth-child(3n) { border-right:0; }
  .info span { display:block; font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); font-weight:600; }
  .info b { display:block; font-size:11px; margin-top:2px; word-break:break-word; }
  .tiles { display:grid; grid-template-columns:repeat(4, 1fr); gap:9px; margin-bottom:12px; }
  .tile { border:1px solid var(--line); border-radius:8px; padding:7px 11px; background:var(--soft); }
  .tile span { display:block; font-size:8.5px; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); font-weight:600; }
  .tile b { display:block; font-size:13.5px; margin-top:2px; font-variant-numeric:tabular-nums; }
  .tile.main { background:var(--brand-soft); border-color:#c7d2fe; } .tile.main b { color:var(--brand); }
  table.st { width:100%; border-collapse:collapse; font-size:10px; }
  table.st thead { display:table-header-group; }
  table.st th { text-align:left; font-size:8.5px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:var(--muted); padding:7px 6px; border-bottom:1.5px solid var(--line2); background:var(--soft); white-space:nowrap; }
  table.st td { padding:5px 6px; border-bottom:1px solid var(--line); vertical-align:top; }
  table.st tr { break-inside:avoid; }
  table.st .n { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
  table.st .nar { overflow-wrap:anywhere; word-break:break-word; color:#374151; }
  table.st tr.ob td, table.st tr.cb td { background:var(--soft); font-weight:700; }
  table.st tr.cb td { border-top:1.5px solid var(--line2); border-bottom:0; background:var(--brand-soft); color:var(--brand); }
  table.st .neg { color:var(--red); }
  .ref { color:var(--brand); cursor:pointer; font-weight:600; }
  .ref:hover { text-decoration:underline; }
  .foot { display:flex; justify-content:space-between; margin-top:14px; color:var(--muted); font-size:9px; }
  .sign { display:grid; grid-template-columns:1fr 1fr; gap:40px; margin-top:34px; break-inside:avoid; }
  .sign div { border-top:1px solid var(--line2); padding-top:5px; text-align:center; color:var(--muted); font-size:10px; }
  .empty { text-align:center; color:var(--muted); padding:16px; }
  .sum h3 { font-size:13px; margin:4px 0 8px; }
  /* (2026-12-16) customer: credit tiles, ageing, totals */
  .tiles.cr { grid-template-columns:repeat(5, 1fr); }
  .tile small { display:block; font-size:8.5px; color:var(--muted); margin-top:1px; }
  .tile .neg, .tile small.neg { color:var(--red); }
  .ag { margin-top:14px; break-inside:avoid; }
  .ag h3 { font-size:11.5px; margin:0 0 6px; } .ag h3 small { font-weight:400; color:var(--muted); font-size:9px; }
  .ag td.od { color:var(--red); font-weight:600; }
  table.tot { margin:10px 0 0 auto; border-collapse:collapse; font-size:10.5px; min-width:300px; }
  table.tot td { padding:4px 8px; border-bottom:1px solid var(--line); } table.tot .n { text-align:right; font-variant-numeric:tabular-nums; }
  table.tot tr.sub td { font-weight:700; }
  table.tot tr.fin td { font-weight:800; color:var(--brand); background:var(--brand-soft); border-bottom:0; font-size:11.5px; }
  /* journal pop-up */
  .jm { display:none; position:fixed; inset:0; background:rgba(15,23,42,.45); z-index:20; }
  .jm .box { background:#fff; width:min(860px, 94vw); max-height:84vh; overflow:auto; margin:6vh auto; border-radius:10px; padding:16px 18px; }
  .jm .hd { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
  .jm .hd b { font-size:14px; } .jm .x { border:0; background:none; font-size:22px; cursor:pointer; color:var(--muted); }
  .jm table { width:100%; border-collapse:collapse; font-size:11px; } .jm th, .jm td { border-bottom:1px solid var(--line); padding:6px; text-align:left; } .jm .n { text-align:right; }
  @page { size:A4 portrait; margin:10mm 9mm 12mm; }
  @media print {
    html, body { background:#fff; } .fab, .jm { display:none !important; }
    .paper { width:auto; max-width:none; margin:0; padding:0; box-shadow:none; border-radius:0; }
    .paper + .paper { margin-top:0; page-break-before:always; }
    .ref { color:inherit; font-weight:400; }
  }
</style>
@if($shared)<style>.ref { color:inherit; cursor:default; font-weight:400; } .ref:hover { text-decoration:none; }</style>@endif
</head>
<body>
<div class="fab">
  <button type="button" onclick="window.print()">Print</button>
  <button type="button" id="soaPdf" title="Save as a PDF file (works on phones too)">PDF</button>
  @unless($shared)
    @if(!empty($soaMeta['key']) && Route::has('soa-share.info'))
      {{-- (2026-11-18) Email / WhatsApp: the link opens this statement as it is now --}}
      @include('partials.print-share', [
        'shareDoc' => 'soa', 'shareId' => 0,
        'shareInfoUrl' => route('soa-share.info', $soaMeta['key']), 'shareMailUrl' => route('soa-share.mail', $soaMeta['key']),
        'shareParams' => request()->only(['from_date', 'to_date', 'report_type', 'group_id', 'select_by', $soaMeta['id_input'] ?? 'customer_id']),
      ])
    @endif
    @yield('excel')
    <button type="button" class="light" onclick="window.close()">Close</button>
  @endunless
</div>
@yield('body')

<div class="busy" id="soaBusy">Making the PDF…</div>
<div class="jm" id="jm"><div class="box">
  <div class="hd"><b>Journal — <span id="jmRef"></span></b><button type="button" class="x" onclick="jmClose()">&times;</button></div>
  <div id="jmBody">Loading…</div>
</div></div>
<script>
var SOA_BASE = @json(url('/')), SOA_DEC = {{ (int) ($currencyDecimals ?? 2) }}, SOA_SHARED = {{ $shared ? 'true' : 'false' }};
function jmClose() { document.getElementById('jm').style.display = 'none'; }
function soaEsc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
document.addEventListener('click', function (e) {
  if (e.target.id === 'jm') return jmClose();
  var r = e.target.closest('.ref'); if (!r || SOA_SHARED) return;   // shared copy: no journal (needs a login)
  var ref = r.dataset.ref, body = document.getElementById('jmBody');
  document.getElementById('jmRef').textContent = ref; body.textContent = 'Loading…'; document.getElementById('jm').style.display = 'block';
  fetch(SOA_BASE + '/soa-report/journal-reference?reference_no=' + encodeURIComponent(ref), { headers: { Accept: 'application/json' } })
    .then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
    .then(function (d) {
      if (!d.success) { body.textContent = d.error || 'Could not load the journal.'; return; }
      var f = function (v) { return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: SOA_DEC, maximumFractionDigits: SOA_DEC }); };
      body.innerHTML = '<table><thead><tr><th>Date</th><th>Account</th><th>Narration</th><th class="n">Debit</th><th class="n">Credit</th></tr></thead><tbody>'
        + (d.transactions.map(function (t) { return '<tr><td>' + soaEsc(t.date) + '</td><td>' + soaEsc(t.account_head_name) + ' <span style="color:#94a3b8">' + soaEsc(t.account_head_code) + '</span></td><td>' + soaEsc(t.narration || t.description) + '</td><td class="n">' + f(t.dr) + '</td><td class="n">' + f(t.cr) + '</td></tr>'; }).join('') || '<tr><td colspan="5">No journal lines for this reference.</td></tr>')
        + '</tbody><tfoot><tr><th colspan="3">Total</th><th class="n">' + f(d.total_dr) + '</th><th class="n">' + f(d.total_cr) + '</th></tr></tfoot></table>'
        + '<p style="margin-top:10px"><a href="' + @json(route('journal.operation.report')) + '?reference_no=' + encodeURIComponent(ref) + '" target="_blank">Open full journal report</a></p>';
    })
    .catch(function (err) { body.textContent = 'Error: ' + err.message; });
});
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') jmClose(); });

/* (2026-11-18) phones: scale the A4 page to the screen width (same layout as the PDF / print) */
function soaFit() {
  var mm = 96 / 25.4, pageW = 210 * mm, avail = document.documentElement.clientWidth - 12;
  var z = avail < pageW ? Math.max(0.3, avail / pageW) : 1;
  document.querySelectorAll('.paper').forEach(function (p) { p.style.zoom = z === 1 ? '' : z; });
}
window.addEventListener('resize', soaFit); window.addEventListener('orientationchange', function () { setTimeout(soaFit, 200); });
soaFit();

/* (2026-11-19) PDF file made in the browser, page by page. The statement is first laid out into A4 pages here
   (rows that do not fit move to the next page, with the column headings repeated), then each page is drawn on its
   own. Before, the whole statement was drawn as one tall picture and cut into pages: long statements went past
   the browser's picture size limit (phones first) and the last lines were lost. */
(function () {
  var btn = document.getElementById('soaPdf'), busy = document.getElementById('soaBusy');
  var LIBS = ['https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js',
              'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'];
  function load(i, cb) {
    if (i >= LIBS.length) return cb();
    if ((i === 0 && window.html2canvas) || (i === 1 && window.jspdf)) return load(i + 1, cb);
    var s = document.createElement('script'); s.src = LIBS[i];
    s.onload = function () { load(i + 1, cb); };
    s.onerror = function () { done(); alert('The PDF tool could not be loaded. Check the internet connection, or use Print.'); };
    document.head.appendChild(s);
  }
  function done() { document.body.classList.remove('pdfing'); busy.classList.remove('on'); btn.disabled = false; var h = document.getElementById('soaPdfHost'); if (h) h.remove(); soaFit(); }

  var MM = 96 / 25.4, M = { t: 9, r: 12, b: 13, l: 12 };        // page margins (mm)
  var W = Math.round((210 - M.l - M.r) * MM), H = Math.floor((297 - M.t - M.b) * MM);

  // one statement block (.paper) -> A4 pages (divs in the hidden host)
  function paginate(paper, host) {
    var pages = [], page;
    function newPage() {
      page = document.createElement('div'); page.className = paper.className;
      page.style.cssText = 'width:' + W + 'px;padding:0;margin:0 0 24px;box-shadow:none;border-radius:0;zoom:1;display:flow-root;background:#fff';
      host.appendChild(page); pages.push(page);
    }
    function over() { return page.offsetHeight > H; }
    newPage();
    Array.prototype.forEach.call(paper.children, function (el) {
      if (el.tagName === 'TABLE') {
        var head = el.tHead, rows = el.querySelectorAll('tbody > tr, tfoot > tr');
        var tbl, body;
        var start = function () {
          tbl = el.cloneNode(false); if (page.children.length) { /* keep spacing */ } else tbl.style.marginTop = '0';
          if (head) tbl.appendChild(head.cloneNode(true));
          body = document.createElement('tbody'); tbl.appendChild(body); page.appendChild(tbl);
        };
        start();
        Array.prototype.forEach.call(rows, function (tr) {
          var c = tr.cloneNode(true); body.appendChild(c);
          if (over() && body.children.length > 1) {        // this row starts the next page
            body.removeChild(c); newPage(); start(); body.appendChild(c);
          } else if (over() && page.children.length > 1) { // first row does not fit under the blocks above
            tbl.remove(); newPage(); start(); body.appendChild(c);
          }
        });
        return;
      }
      var c = el.cloneNode(true); page.appendChild(c);
      if (over() && page.children.length > 1) { page.removeChild(c); newPage(); c.style.marginTop = '0'; page.appendChild(c); }
    });
    return pages;
  }

  btn.addEventListener('click', function () {
    busy.classList.add('on'); btn.disabled = true;
    load(0, function () {
      document.body.classList.add('pdfing');
      document.querySelectorAll('.paper').forEach(function (p) { p.style.zoom = ''; });
      var host = document.createElement('div'); host.id = 'soaPdfHost';
      host.style.cssText = 'position:absolute;left:-10000px;top:0;width:' + W + 'px';
      document.body.appendChild(host);
      var pages = [];
      try {
        document.querySelectorAll('body > .paper').forEach(function (p) { pages = pages.concat(paginate(p, host)); });
      } catch (e) { done(); alert('Could not lay out the PDF: ' + e.message); return; }
      var doc = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait' });
      var name = (document.title || 'Statement').replace(/[\\/:*?"<>|]+/g, '-').trim() + '.pdf';
      var i = 0;
      (function next() {
        if (i >= pages.length) {
          var n = doc.internal.getNumberOfPages();
          for (var k = 1; k <= n; k++) { doc.setPage(k); doc.setFontSize(7.5); doc.setTextColor(140); doc.text('Page ' + k + ' of ' + n, 210 - M.r, 297 - 5, { align: 'right' }); }
          try { doc.save(name); } catch (e) { alert('Could not save the PDF: ' + e.message); }
          return done();
        }
        var pg = pages[i];
        window.html2canvas(pg, { scale: 2, useCORS: true, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0, windowWidth: W + 40 })
          .then(function (cv) {
            if (i > 0) doc.addPage();
            var wmm = 210 - M.l - M.r, hmm = cv.height / cv.width * wmm, maxH = 297 - M.t - M.b;
            if (hmm > maxH) { wmm = wmm * maxH / hmm; hmm = maxH; }   // a single block taller than a page: shrink it
            doc.addImage(cv.toDataURL('image/jpeg', 0.95), 'JPEG', M.l, M.t, wmm, hmm);
            i++; next();
          })
          .catch(function (err) { done(); alert('Could not make the PDF: ' + (err && err.message ? err.message : err)); });
      })();
    });
  });
})();
</script>
</body>
</html>
