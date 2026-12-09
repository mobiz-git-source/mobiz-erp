{{-- Shared look + export for the ageing reports (customer / supplier / employee), 2026-11-11.
     Rows carry data-kind: row | inv | group | total | province ; tfoot row: grand. --}}
<style>
  .ag .ag-filters { display:flex; flex-wrap:wrap; gap:12px 14px; align-items:flex-end; padding:14px 16px; }
  .ag .ag-f { display:flex; flex-direction:column; gap:4px; min-width:150px; }
  .ag .ag-f.wide { min-width:230px; flex:1 1 230px; max-width:320px; }
  .ag .ag-f label { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); margin:0; }
  .ag .ag-in { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; background:#fff; outline:none; }
  .ag .ag-in:focus { border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ag input[type=number]::-webkit-outer-spin-button, .ag input[type=number]::-webkit-inner-spin-button { -webkit-appearance:none; margin:0; }
  .ag input[type=number] { -moz-appearance:textfield; }
  .ag .ag-seg { display:inline-flex; background:#f1f3f9; border-radius:10px; padding:3px; gap:2px; height:36px; }
  .ag .ag-seg label { margin:0; cursor:pointer; }
  .ag .ag-seg input { display:none; }
  .ag .ag-seg span { display:inline-flex; align-items:center; height:30px; padding:0 12px; border-radius:8px; font-size:.78rem; font-weight:700; color:#475569; text-transform:none; letter-spacing:0; }
  .ag .ag-seg input:checked + span { background:#fff; color:var(--accent); box-shadow:0 1px 3px rgba(30,27,58,.12); }
  .ag .ag-actions { display:flex; gap:8px; margin-left:auto; }
  .ag .ag-actions .mz-btn { height:36px; }
  .ag .ag-actions .go { background:var(--accent); border-color:var(--accent); color:#fff !important; }

  .ag .ag-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px; margin-bottom:12px; }
  .ag .ag-k { background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 13px; position:relative; overflow:hidden; }
  .ag .ag-k span { display:block; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .ag .ag-k b { display:block; font-size:1.12rem; font-weight:800; font-variant-numeric:tabular-nums; margin-top:2px; }
  .ag .ag-k small { font-size:.72rem; color:var(--muted); }
  .ag .ag-k i { position:absolute; left:0; bottom:0; height:3px; background:currentColor; opacity:.55; }
  .ag .ag-k.main { background:linear-gradient(135deg,#3730a3,#4f46e5); border:none; color:#fff; }
  .ag .ag-k.main span, .ag .ag-k.main small { color:rgba(255,255,255,.8); }
  .ag .ag-k[data-b] { cursor:pointer; transition:transform .12s ease, box-shadow .12s ease, border-color .12s ease; }
  .ag .ag-k[data-b]:hover { transform:translateY(-1px); box-shadow:0 6px 16px -8px rgba(30,27,58,.35); }
  .ag .ag-k.on { border-color:currentColor; box-shadow:0 0 0 2px currentColor inset; }
  .ag .ag-k.on::after { content:'\00d7'; position:absolute; top:7px; right:8px; width:18px; height:18px; border-radius:50%; border:1.5px solid currentColor; background:#fff; font-size:.85rem; font-weight:800; line-height:15px; text-align:center; box-sizing:border-box; }
  .ag .ag-k.on b, .ag .ag-k.on small { color:inherit; }
  .ag .ag-tbl th.ag-hl, .ag .ag-tbl td.ag-hl { background:#fff7e0 !important; }
  .ag .ag-tbl tfoot td.ag-hl { background:#4338ca !important; }
  .ag .h0 { color:#059669; } .ag .h1 { color:#0d9488; } .ag .h2 { color:#d97706; } .ag .h3 { color:#ea580c; } .ag .h4 { color:#dc2626; } .ag .hm { color:#4f46e5; }

  .ag .ag-bar { display:flex; align-items:center; gap:10px; padding:10px 14px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .ag .ag-bar input { height:32px; flex:1 1 220px; max-width:320px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.8rem; outline:none; }
  .ag .ag-bar .cnt { margin-left:auto; font-size:.76rem; color:var(--muted); }
  .ag .ag-tbl { min-width:760px; }
  .ag .ag-tbl thead th { position:sticky; top:0; z-index:2; }
  .ag .ag-tbl td, .ag .ag-tbl th { white-space:nowrap; }
  .ag .ag-tbl td.nm { white-space:normal; min-width:200px; }
  .ag .ag-tbl td.nm small { display:block; color:var(--muted); font-size:.72rem; }
  .ag .ag-tbl .z { color:#cbd5e1; }
  .ag .ag-tbl tr[data-kind=group] td { background:#f8f9fe; font-weight:800; border-top:2px solid #e4e6f5; }
  .ag .ag-tbl tr[data-kind=group] td small { font-weight:600; color:var(--muted); margin-left:8px; }
  .ag .ag-tbl tr[data-kind=total] td { background:#eef0ff; font-weight:800; }
  .ag .ag-tbl tr[data-kind=province] td { background:#1e1b4b; color:#fff; font-weight:800; text-transform:uppercase; letter-spacing:.04em; font-size:.78rem; }
  .ag .ag-tbl tfoot td { background:#312e81; color:#fff; font-weight:800; position:sticky; bottom:0; }
  .ag .ag-tbl tr[data-kind=inv] td:first-child { padding-left:22px; }
  .ag .ag-share { display:inline-flex; align-items:center; gap:3px; margin-left:8px; padding:1px 8px; border:1px solid #c7d2fe; border-radius:999px; background:#eef2ff; color:#4338ca !important; font-size:.7rem; font-weight:700; text-decoration:none !important; vertical-align:middle; white-space:nowrap; }
  .ag .ag-share:hover { background:#4f46e5; color:#fff !important; border-color:#4f46e5; }
  .ag .ag-share i { font-size:.85rem; }
  .ag .dd { display:inline-block; min-width:38px; text-align:center; padding:1px 7px; border-radius:6px; font-size:.72rem; font-weight:800; }
  .ag th.ag-od { color:#dc2626 !important; } .ag td.ag-od:not(.z) { color:#dc2626; font-weight:700; }   /* (2026-12-09) Overdue column */
  .ag .dd.h0 { background:#e7f8f1; } .ag .dd.h1 { background:#e6f7f5; } .ag .dd.h2 { background:#fff4e0; } .ag .dd.h3 { background:#ffede3; } .ag .dd.h4 { background:#fdecec; }
  .ag .neg { color:#dc2626; }
  .ag .ag-tbl small.ag-cr { display:inline-block; margin-left:10px; padding:1px 8px; border-radius:6px; background:#eef2ff; color:#4338ca; font-weight:700; }
  .ag .ag-tbl small.ag-cr.over, .ag .ag-tbl td.ag-over { color:#dc2626; }
  .ag .ag-tbl small.ag-cr.over { background:#fdecec; }
  .ag .ag-tbl td.ag-over { font-weight:800; }
  @media print { .ag .ag-noprint { display:none !important; } .ag .mz-scroll { max-height:none !important; overflow:visible !important; } }
</style>
<script>
window.agingKit = (function () {
  // (2026-11-19) data-t "n" / "s" / "d" is the page-wide number formatter's type mark, not this cell's text
  function cellText(td) { var t = td.dataset.t; if (t === 'n' || t === 's' || t === 'd' || t === 'b') t = null; return String(t != null ? t : (td.innerText || td.textContent || "")).replace(/[\u2013\u2014]/g, '-').replace(/\u00b7/g, '-').replace(/\s+/g, ' ').trim(); }
  function rowsOf(table) {
    var out = [];
    table.querySelectorAll('tbody tr, tfoot tr').forEach(function (tr) {
      if (tr.style.display === 'none' || tr.dataset.kind === 'empty') return;
      var r = [], first = tr.querySelector('td'), span0 = first ? parseInt(first.getAttribute('colspan') || 1, 10) : 1;
      tr.querySelectorAll('td').forEach(function (td) {
        var span = parseInt(td.getAttribute('colspan') || 1, 10);
        r.push(cellText(td)); for (var i = 1; i < span; i++) r.push('');
      });
      out.push({ kind: tr.dataset.kind || 'row', cells: r, span: span0 });
    });
    return out;
  }
  function clean(v) { return String(v).replace(/[\u2013\u2014]/g, '-').replace(/\u00b7/g, '-').replace(/\s+/g, ' ').trim(); }
  function heads(table) { return Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return clean(th.innerText || th.textContent || ""); }); }
  function numCols(table) { return Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.classList.contains('n'); }); }
  function num(v) { var c = String(v).replace(/,/g, ''); return c !== '' && !isNaN(c) ? parseFloat(c) : v; }

  return {
    pdf: function (tableId, title, company, asOn) {
      var t = document.getElementById(tableId), H = heads(t), R = rowsOf(t), N = numCols(t);
      var body = R.map(function (r) {
        // a row whose first cell spans the full width (customer / province heading) stays one merged cell
        if (r.span >= H.length) return [{ content: r.cells[0], colSpan: H.length }];
        if (r.span > 1) return [{ content: r.cells[0], colSpan: r.span }].concat(r.cells.slice(r.span, H.length));
        return r.cells.slice(0, H.length);
      });
      var cs = {}; N.forEach(function (n, i) { cs[i] = n ? { halign: 'right', cellWidth: 'auto' } : { halign: 'left' }; });
      cs[0] = { halign: 'left', cellWidth: H.length > 9 ? 48 : 60 };
      var doc = new window.jspdf.jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
      doc.setFont('helvetica', 'bold'); doc.setFontSize(14); doc.text(company, 14, 15);
      doc.setFontSize(11); doc.text(title, 14, 22);
      doc.setFont('helvetica', 'normal'); doc.setFontSize(9); doc.text('As on: ' + asOn, 14, 28);
      doc.text('Generated: ' + new Date().toLocaleString('en-GB'), 283, 28, { align: 'right' });
      doc.autoTable({
        head: [H], body: body, startY: 33, theme: 'grid', tableWidth: 'auto', margin: { left: 14, right: 14 },
        styles: { fontSize: 7.5, cellPadding: 1.8, overflow: 'linebreak', valign: 'middle', lineColor: [226, 230, 240], lineWidth: 0.1 },
        headStyles: { fillColor: [49, 46, 129], textColor: 255, fontStyle: 'bold' },
        columnStyles: cs,
        didParseCell: function (d) {
          if (d.section === 'head') { d.cell.styles.halign = N[d.column.index] && d.column.index > 0 ? 'right' : 'left'; return; }
          if (d.section !== 'body') return;
          var k = R[d.row.index].kind;
          d.cell.styles.halign = (N[d.column.index] && d.column.index > 0 && d.cell.colSpan === 1) ? 'right' : 'left';
          if (/OVER LIMIT/.test(String(d.cell.raw && d.cell.raw.content || d.cell.raw || ''))) d.cell.styles.textColor = [220, 38, 38];
          if (k === 'grand') { d.cell.styles.fontStyle = 'bold'; d.cell.styles.fillColor = [49, 46, 129]; d.cell.styles.textColor = 255; }
          else if (k === 'province') { d.cell.styles.fontStyle = 'bold'; d.cell.styles.fillColor = [30, 27, 75]; d.cell.styles.textColor = 255; }
          else if (k === 'total') { d.cell.styles.fontStyle = 'bold'; d.cell.styles.fillColor = [238, 240, 255]; }
          else if (k === 'group') { d.cell.styles.fontStyle = 'bold'; d.cell.styles.fillColor = [248, 249, 254]; }
        }
      });
      var pages = doc.internal.getNumberOfPages();
      for (var p = 1; p <= pages; p++) { doc.setPage(p); doc.setFontSize(7.5); doc.setTextColor(120); doc.text('Page ' + p + ' of ' + pages, 283, 203, { align: 'right' }); }
      doc.save(title.replace(/\s+/g, '_') + '_' + new Date().toISOString().slice(0, 10) + '.pdf');
    },
    /**
     * (2026-11-16) Excel for auditors: one flat table, no merged cells. Every line carries its own
     * province / party / salesman / credit columns, so a column can be selected, filtered, sorted or
     * pivoted. Invoices view: one row per invoice + a second sheet with one row per party.
     * Totals use SUBTOTAL(9, …) so they follow the Excel filter. Dates are real dates, amounts numbers.
     * party: column label - 'Customer' / 'Supplier' / 'Employee'.
     */
    xlsx: function (tableId, title, company, asOn, party) {
      var self = this;
      if (!window.ExcelJS) {
        if (self._xlLoading) return;
        self._xlLoading = true;
        var sc = document.createElement('script');
        sc.src = 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js';
        sc.onload = function () { self._xlLoading = false; self.xlsx(tableId, title, company, asOn, party); };
        sc.onerror = function () { self._xlLoading = false; alert('The Excel library could not load. Check the internet connection and try again.'); };
        document.head.appendChild(sc);
        return;
      }
      party = party || (/^(Customer|Supplier|Employee)\b/.exec(title) || [0, 'Party'])[1];
      var t = document.getElementById(tableId);
      var bThs = Array.prototype.filter.call(t.querySelectorAll('thead th'), function (th) { return th.dataset.b; });
      var bHeads = bThs.map(function (th) { return clean(th.innerText || th.textContent || ''); });   // Balance + buckets
      var nb = bHeads.length;
      var detail = !!t.querySelector('tbody tr[data-kind=inv]');
      var tv = function (td) { return td ? cellText(td) : ''; };
      var nv = function (td) { var x = tv(td).replace(/,/g, ''); var v = parseFloat(x); return isNaN(v) ? 0 : v; };
      var mon = { jan: 0, feb: 1, mar: 2, apr: 3, may: 4, jun: 5, jul: 6, aug: 7, sep: 8, oct: 9, nov: 10, dec: 11 };
      var dt = function (s) {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s); if (m) return new Date(Date.UTC(+m[1], +m[2] - 1, +m[3]));
        m = /^(\d{1,2})[-\/ ]([A-Za-z]{3})[A-Za-z]*[-\/ ](\d{4})$/.exec(s); if (m && mon[m[2].toLowerCase()] != null) return new Date(Date.UTC(+m[3], mon[m[2].toLowerCase()], +m[1]));
        m = /^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/.exec(s); if (m) return new Date(Date.UTC(+m[3], +m[2] - 1, +m[1]));
        return s || null;
      };
      var amounts = function (tr) { var tds = Array.prototype.slice.call(tr.children); return tds.slice(tds.length - nb).map(nv); };

      // ---- collect lines from the visible rows ----
      var prov = '', cur = null, lines = [], parties = [], byKey = {}, hasProv = false, hasSm = false, hasCr = false, seq = [], grp = null;
      Array.prototype.forEach.call(t.querySelectorAll('tbody tr'), function (tr) {
        var k = tr.dataset.kind;
        if (k === 'province') { prov = tv(tr.children[0]); hasProv = true; seq.push({ t: 'prov', text: prov }); grp = null; return; }
        if (tr.style.display === 'none' || k === 'empty' || k === 'total') return;
        var info = { prov: prov, name: tr.dataset.name ? clean(tr.dataset.pname || tr.dataset.name) : '', sm: tr.dataset.sm || '',
                     cl: parseFloat(tr.dataset.cl || 0) || 0, cd: parseInt(tr.dataset.cd || 0, 10) || 0 };
        if (info.sm) hasSm = true;
        if (info.cl || info.cd) hasCr = true;
        if (k === 'group') { cur = info; grp = { t: 'grp', text: tv(tr.children[0]), name: info.name, lines: [] }; seq.push(grp); return; }
        if (k === 'inv') {
          var p = cur || info, a = amounts(tr), key = p.prov + '|' + p.name;
          lines.push({ p: p, inv: tv(tr.children[0]), date: dt(tv(tr.children[1])), days: nv(tr.children[2]), a: a });
          if (grp) grp.lines.push(lines[lines.length - 1]);
          if (!byKey[key]) { byKey[key] = { p: p, n: 0, a: a.map(function () { return 0; }) }; parties.push(byKey[key]); }
          byKey[key].n++; a.forEach(function (v, i) { byKey[key].a[i] += v; });
          return;
        }
        if (k === 'row') parties.push({ p: info, n: null, a: amounts(tr) });
      });

      var dec = 2;
      Array.prototype.some.call(t.querySelectorAll('tbody td.n'), function (td) { var m = tv(td).replace(/,/g, '').match(/^-?\d+\.(\d+)$/); if (m) { dec = m[1].length; return true; } return false; });
      var z = dec ? '.' + '0'.repeat(dec) : '';
      var NF = '#,##0' + z + ';[Red]-#,##0' + z + ';"-"';
      var NAVY = 'FF312E81', thin = { style: 'thin', color: { argb: 'FFD9DEEA' } }, box = { top: thin, left: thin, bottom: thin, right: thin };
      var fill = function (c) { return { type: 'pattern', pattern: 'solid', fgColor: { argb: c } }; };
      var colL = function (n) { var s = ''; while (n > 0) { var m = (n - 1) % 26; s = String.fromCharCode(65 + m) + s; n = Math.floor((n - 1) / 26); } return s; };
      var wb = new ExcelJS.Workbook(); wb.creator = company; wb.created = new Date();

      /* one sheet: cols = [{h, w, kind: text|num|int|date|days}], rows = arrays */
      function sheet(name, subtitle, cols, rows, totalLabelCol) {
        var ws = wb.addWorksheet(name.slice(0, 31), {
          views: [{ state: 'frozen', ySplit: 5, xSplit: totalLabelCol + 1 }],   // header row + party column stay in view
          pageSetup: { orientation: 'landscape', paperSize: 9, fitToPage: true, fitToWidth: 1, fitToHeight: 0, margins: { left: 0.4, right: 0.4, top: 0.5, bottom: 0.5, header: 0.2, footer: 0.2 } },
          headerFooter: { oddFooter: '&L' + title + '&RPage &P of &N' }
        });
        ws.pageSetup.printTitlesRow = '5:5';
        // title lines in column A only (no merged cells anywhere)
        ws.getCell('A1').value = company; ws.getCell('A1').font = { bold: true, size: 14 };
        ws.getCell('A2').value = title + (subtitle ? ' - ' + subtitle : ''); ws.getCell('A2').font = { bold: true, size: 12, color: { argb: NAVY } };
        ws.getCell('A3').value = 'As on ' + asOn + '   |   Generated ' + new Date().toLocaleString('en-GB'); ws.getCell('A3').font = { italic: true, size: 9, color: { argb: 'FF6B7280' } };
        var hr = ws.getRow(5); hr.values = cols.map(function (c) { return c.h; }); hr.height = 30;
        hr.eachCell(function (c, i) {
          var k = cols[i - 1].kind;
          c.font = { bold: true, color: { argb: 'FFFFFFFF' } }; c.fill = fill(NAVY); c.border = box;
          c.alignment = { horizontal: k === 'num' || k === 'climit' || k === 'int' || k === 'days' ? 'right' : 'left', vertical: 'middle', wrapText: true };
        });
        rows.forEach(function (vals, ri) {
          var xr = ws.getRow(6 + ri); xr.values = vals;
          cols.forEach(function (c, i) {
            var cell = xr.getCell(i + 1); cell.border = box;
            if (c.kind === 'num' || c.kind === 'climit') cell.numFmt = NF;
            else if (c.kind === 'int' || c.kind === 'days') cell.numFmt = '0';
            else if (c.kind === 'date' && cell.value instanceof Date) cell.numFmt = 'dd-mmm-yyyy';
            cell.alignment = { horizontal: c.kind === 'num' || c.kind === 'climit' || c.kind === 'int' || c.kind === 'days' ? 'right' : (c.kind === 'date' ? 'center' : 'left'), vertical: 'top', indent: c.kind === 'text' ? 1 : 0 };
          });
        });
        var first = 6, last = 5 + rows.length;
        if (rows.length) {
          ws.autoFilter = { from: { row: 5, column: 1 }, to: { row: last, column: cols.length } };
          // total row (follows the filter), one blank row below the data
          var tr = ws.getRow(last + 2);
          cols.forEach(function (c, i) {
            var cell = tr.getCell(i + 1), L = colL(i + 1);
            if (i === totalLabelCol) cell.value = 'Total (visible rows)';
            if (c.kind === 'num') {
              var sum = rows.reduce(function (s, r) { return s + (typeof r[i] === 'number' ? r[i] : 0); }, 0);
              cell.value = { formula: 'SUBTOTAL(9,' + L + first + ':' + L + last + ')', result: Math.round(sum * Math.pow(10, dec)) / Math.pow(10, dec) };
              cell.numFmt = NF; cell.alignment = { horizontal: 'right' };
            }
            cell.font = { bold: true }; cell.fill = fill('FFEEF0FF'); cell.border = { top: { style: 'medium', color: { argb: NAVY } }, bottom: { style: 'medium', color: { argb: NAVY } }, left: thin, right: thin };
          });
        }
        cols.forEach(function (c, i) { ws.getColumn(i + 1).width = c.w; });
        return ws;
      }

      var pre = [];
      if (hasProv) pre.push({ h: 'Province', w: 18, kind: 'text', f: function (p) { return p.prov; } });
      pre.push({ h: party, w: 38, kind: 'text', f: function (p) { return p.name; } });
      if (hasSm) pre.push({ h: 'Salesman', w: 22, kind: 'text', f: function (p) { return p.sm; } });
      if (hasCr) {
        pre.push({ h: 'Credit limit', w: 15, kind: 'num', nosum: true, f: function (p) { return p.cl || null; } });
        pre.push({ h: 'Credit days', w: 12, kind: 'int', f: function (p) { return p.cd || null; } });
      }
      var labelCol = hasProv ? 1 : 0;
      var amtCols = bHeads.map(function (h) { return { h: h, w: 15, kind: 'num' }; });
      // credit limit is a property of the party, not an amount to add up
      var preCols = pre.map(function (c) { return c.nosum ? { h: c.h, w: c.w, kind: 'climit' } : c; });
      var overCol = hasCr ? [{ h: 'Over limit', w: 10, kind: 'text' }] : [];
      var over = function (p, bal) { return p.cl > 0 && bal > p.cl ? 'Yes' : ''; };

      /* (2026-11-29) invoices view, first sheet: laid out like the PDF - each party's heading row (name, salesman,
         credit), its invoices, and its total; province headings when filtered by province; grand total at the end.
         Invoice rows are an Excel outline level, so the [-] / [1] [2] buttons fold the sheet to party totals.
         Totals are SUM formulas over the rows above them. */
      function groupedSheet() {
        var name = 'By ' + party.toLowerCase();
        var ws = wb.addWorksheet(name.slice(0, 31), {
          views: [{ state: 'frozen', ySplit: 5 }],
          properties: { outlineLevelRow: 1 },
          pageSetup: { orientation: 'landscape', paperSize: 9, fitToPage: true, fitToWidth: 1, fitToHeight: 0, margins: { left: 0.4, right: 0.4, top: 0.5, bottom: 0.5, header: 0.2, footer: 0.2 } },
          headerFooter: { oddFooter: '&L' + title + '&RPage &P of &N' }
        });
        // (no outlineProperties: ExcelJS writes <outlinePr> after <pageSetUpPr>, which Excel rejects; totals below is Excel's default anyway)
        ws.pageSetup.printTitlesRow = '5:5';
        var cols = [{ h: 'Invoice', w: 40, kind: 'text' }, { h: 'Invoice date', w: 13, kind: 'date' }, { h: 'Days', w: 8, kind: 'days' }].concat(amtCols);
        var n = cols.length, A0 = 4;   // first amount column (D)
        ws.getCell('A1').value = company; ws.getCell('A1').font = { bold: true, size: 14 };
        ws.getCell('A2').value = title + ' - by ' + party.toLowerCase(); ws.getCell('A2').font = { bold: true, size: 12, color: { argb: NAVY } };
        ws.getCell('A3').value = 'As on ' + asOn + '   |   Generated ' + new Date().toLocaleString('en-GB'); ws.getCell('A3').font = { italic: true, size: 9, color: { argb: 'FF6B7280' } };
        var hr = ws.getRow(5); hr.values = cols.map(function (c) { return c.h; }); hr.height = 24;
        hr.eachCell(function (c, i) {
          var k = cols[i - 1].kind;
          c.font = { bold: true, color: { argb: 'FFFFFFFF' } }; c.fill = fill(NAVY); c.border = box;
          c.alignment = { horizontal: k === 'num' || k === 'days' ? 'right' : 'left', vertical: 'middle' };
        });
        var r = 6, totalRows = [], grand = amtCols.map(function () { return 0; });
        function paint(row, bg, font) { for (var i = 1; i <= n; i++) { var c = row.getCell(i); c.border = box; if (bg) c.fill = fill(bg); if (font) c.font = font; } }
        seq.forEach(function (b) {
          if (b.t === 'prov') {
            var pr = ws.getRow(r++); pr.getCell(1).value = b.text.toUpperCase();
            paint(pr, 'FF1E1B4B', { bold: true, color: { argb: 'FFFFFFFF' } });
            return;
          }
          if (!b.lines.length) return;
          var gr = ws.getRow(r++); gr.getCell(1).value = b.text;
          paint(gr, 'FFF4F5FD', { bold: true, color: { argb: /OVER LIMIT/.test(b.text) ? 'FFDC2626' : 'FF1F2937' } });
          var first = r;
          b.lines.forEach(function (l) {
            var ir = ws.getRow(r++); ir.values = [l.inv, l.date, l.days].concat(l.a.map(function (v) { return v === 0 ? null : v; }));
            ir.outlineLevel = 1;
            for (var i = 1; i <= n; i++) {
              var c = ir.getCell(i), k = cols[i - 1].kind; c.border = box;
              if (k === 'num') { c.numFmt = NF; c.alignment = { horizontal: 'right' }; }
              else if (k === 'days') { c.numFmt = '0'; c.alignment = { horizontal: 'right' }; }
              else if (k === 'date') { if (c.value instanceof Date) c.numFmt = 'dd-mmm-yyyy'; c.alignment = { horizontal: 'center' }; }
              else c.alignment = { horizontal: 'left', indent: 2 };
            }
          });
          var last = r - 1, tr = ws.getRow(r++);
          tr.getCell(1).value = 'Total ' + b.name;
          amtCols.forEach(function (c, j) {
            var sum = b.lines.reduce(function (s, l) { return s + (l.a[j] || 0); }, 0), L = colL(A0 + j);
            grand[j] += sum;
            var cell = tr.getCell(A0 + j);
            cell.value = { formula: 'SUM(' + L + first + ':' + L + last + ')', result: Math.round(sum * Math.pow(10, dec)) / Math.pow(10, dec) };
            cell.numFmt = NF; cell.alignment = { horizontal: 'right' };
          });
          paint(tr, 'FFEEF0FF', { bold: true });
          totalRows.push(tr.number);
          r++;   // one blank row between parties
        });
        if (totalRows.length) {
          var g = ws.getRow(r); g.getCell(1).value = 'Grand total';
          amtCols.forEach(function (c, j) {
            var L = colL(A0 + j), cell = g.getCell(A0 + j);
            cell.value = { formula: totalRows.map(function (x) { return L + x; }).join('+'), result: Math.round(grand[j] * Math.pow(10, dec)) / Math.pow(10, dec) };
            if (totalRows.length > 200) cell.value = { formula: 'SUMIF(A6:A' + (r - 1) + ',"Total *",' + L + '6:' + L + (r - 1) + ')', result: cell.value.result };
            cell.numFmt = NF; cell.alignment = { horizontal: 'right' };
          });
          paint(g, NAVY, { bold: true, color: { argb: 'FFFFFFFF' } });
        }
        cols.forEach(function (c, i) { ws.getColumn(i + 1).width = c.w; });
      }

      if (detail) {
        groupedSheet();
        var c1 = preCols.concat([{ h: 'Invoice', w: 16, kind: 'text' }, { h: 'Invoice date', w: 13, kind: 'date' }, { h: 'Days', w: 8, kind: 'days' }]).concat(amtCols);
        var r1 = lines.map(function (l) { return pre.map(function (c) { return c.f(l.p); }).concat([l.inv, l.date, l.days]).concat(l.a); });
        sheet('Invoice list', 'invoice list (filter / pivot)', c1, r1, labelCol);
        var c2 = preCols.concat([{ h: 'Invoices', w: 10, kind: 'int' }]).concat(amtCols).concat(overCol);
        var r2 = parties.map(function (g) { return pre.map(function (c) { return c.f(g.p); }).concat([g.n]).concat(g.a).concat(hasCr ? [over(g.p, g.a[0])] : []); });
        sheet('Summary by ' + party.toLowerCase(), 'summary by ' + party.toLowerCase(), c2, r2, labelCol);
      } else {
        var c3 = preCols.concat(amtCols).concat(overCol);
        var r3 = parties.map(function (g) { return pre.map(function (c) { return c.f(g.p); }).concat(g.a).concat(hasCr ? [over(g.p, g.a[0])] : []); });
        sheet('Summary', 'summary', c3, r3, labelCol);
      }

      wb.xlsx.writeBuffer().then(function (buf) {
        var blob = new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
        a.download = title.replace(/\s+/g, '_') + '_' + new Date().toISOString().slice(0, 10) + '.xlsx';
        document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
      }).catch(function (e) { console.error(e); alert('The Excel file could not be created.'); });
    },
    /**
     * Quick filter + clickable bucket cards. A card (.ag-k[data-b]) picks a
     * bucket: only parties with a non-zero amount in it stay (in the invoice
     * view only that bucket's invoices), its column is highlighted, and the
     * summary view is sorted by it, largest first. Click it again, or the
     * Outstanding card, to clear.
     */
    filter: function (inputId, tableId, cntId, noun) {
      var q = document.getElementById(inputId), t = document.getElementById(tableId), c = document.getElementById(cntId);
      if (!t) return;
      var ths = Array.prototype.slice.call(t.querySelectorAll('thead th'));
      var tbody = t.querySelector('tbody'), groups = {}, order = [];
      t.querySelectorAll('tbody tr[data-cust]').forEach(function (tr) {
        var k = tr.dataset.cust; if (!groups[k]) { groups[k] = []; order.push(k); } groups[k].push(tr);
      });
      var original = Array.prototype.slice.call(tbody.children), bucket = '';
      var canSort = !t.querySelector('tr[data-kind=province]') && !t.querySelector('tr[data-kind=group]');
      function colOf(b) { for (var i = 0; i < ths.length; i++) if (ths[i].dataset.b === b) return i; return -1; }
      function cell(tr, idx) {
        var pos = 0, tds = tr.children;
        for (var i = 0; i < tds.length; i++) { var sp = parseInt(tds[i].getAttribute('colspan') || 1, 10); if (idx < pos + sp) return pos === idx ? tds[i] : null; pos += sp; }
        return null;
      }
      function val(tr, idx) { var td = cell(tr, idx); if (!td) return 0; var v = parseFloat(cellText(td).replace(/,/g, '')); return isNaN(v) ? 0 : v; }
      function apply() {
        var v = q ? q.value.trim().toLowerCase() : '', idx = bucket ? colOf(bucket) : -1, shown = 0;
        order.forEach(function (k) {
          var rows = groups[k], name = (rows[0].dataset.name || '').toLowerCase(), ok = !v || name.indexOf(v) !== -1;
          if (ok && idx >= 0) {
            var head = rows.filter(function (r) { return r.dataset.kind === 'total' || r.dataset.kind === 'row'; })[0];
            ok = head ? Math.abs(val(head, idx)) > 0.0000001 : false;
          }
          rows.forEach(function (tr) {
            var vis = ok;
            if (ok && idx >= 0 && tr.dataset.kind === 'inv') vis = Math.abs(val(tr, idx)) > 0.0000001;
            tr.style.display = vis ? '' : 'none';
          });
          if (ok) shown++;
        });
        ths.forEach(function (th, i) { th.classList.toggle('ag-hl', i === idx && idx > 0); });
        t.querySelectorAll('tbody tr, tfoot tr').forEach(function (tr) {
          Array.prototype.forEach.call(tr.children, function (td) { td.classList.remove('ag-hl'); });
          var td = idx > 0 ? cell(tr, idx) : null; if (td) td.classList.add('ag-hl');
        });
        if (canSort) {
          var rows = original.slice();
          if (idx > 0) rows.sort(function (a, b) { return (b.dataset.cust ? val(b, idx) : -Infinity) - (a.dataset.cust ? val(a, idx) : -Infinity); });
          rows.forEach(function (r) { tbody.appendChild(r); });
        }
        document.querySelectorAll('.ag-k[data-b]').forEach(function (k) {
          var on = !!bucket && k.dataset.b === bucket; k.classList.toggle('on', on);
          k.title = on ? 'Click to show all' : (k.dataset.b === 'balance' ? 'Show all' : 'Show only this bucket');
        });
        if (c) c.textContent = shown + ' ' + noun + (bucket ? ' · ' + (ths[idx] ? (ths[idx].innerText || ths[idx].textContent || "").trim() : '') : '');
      }
      document.querySelectorAll('.ag-k[data-b]').forEach(function (k) {
        k.addEventListener('click', function () { bucket = (k.dataset.b === 'balance' || bucket === k.dataset.b) ? '' : k.dataset.b; apply(); });
      });
      if (q) { q.addEventListener('input', apply); q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); }); }
      apply();
    }
  };
})();
</script>
