{{--
  (2026-11-27) Purchase payroll deductions kept in step with the lines.
  - Changing a line's quantity or rate changes its employee's deduction: the n-th line of a product goes with the n-th
    deduction of that product (as entered). When the counts differ the amounts are left alone and flagged.
  - Click a deduction's amount to type it (part of the fine, for example).
  - "×" removes one deduction; a note shows any product whose deductions do not add up to its lines, and saving asks first.
  - window.pdSetup(row): add a deduction for a line (used by the edit page's Payroll Deduction button).
  Works on #deductionTable (amount = 7th cell) and the hidden #purchase_payroll_deductions (JSON), as the pages build them.
--}}
<style>
  #deductionTable td.pd-amt { cursor:pointer; text-align:right; white-space:nowrap; }
  #deductionTable td.pd-amt:hover { background:#eef2ff; }
  #deductionTable td.pd-amt::after { content:' ✎'; color:#a5b4fc; font-size:.8em; }
  #deductionTable td.pd-amt input { width:110px; text-align:right; border:1px solid #6366f1; border-radius:6px; padding:2px 6px; }
  #deductionTable .pd-x { border:0; background:none; color:#b91c1c; font-weight:800; cursor:pointer; padding:0 4px; }
  #pdSyncNote { margin-top:8px; font-size:.85rem; }
  #pdSyncNote .bad { color:#b91c1c; } #pdSyncNote .ok { color:#047857; }
  /* (2026-12-18) which line a deduction belongs to; narration editable in place */
  #deductionTable .pd-line { display:inline-block; margin-left:6px; padding:0 7px; border-radius:999px; background:#eef2ff; color:#4338ca; font-size:.72rem; font-weight:800; white-space:nowrap; }
  #deductionTable .pd-line.none { background:#fef3c7; color:#92400e; }
  #deductionTable td.pd-nar { cursor:pointer; max-width:340px; }
  #deductionTable td.pd-nar .pd-nt { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  #deductionTable td.pd-nar:hover .pd-nt { color:#4338ca; }
  #deductionTable td.pd-nar input { width:100%; border:1px solid #6366f1; border-radius:6px; padding:2px 6px; }
  #deductionTable tr.pd-hl > td, #stocks-container tr.pd-hl > td { background:#eef2ff !important; }
  #stocks-container .pd-cnt { display:inline-flex; align-items:center; justify-content:center; min-width:18px; height:18px; margin-left:4px; border-radius:9px; background:#fff; color:#b45309; font-size:.7rem; font-weight:800; padding:0 4px; }
  .pd-list { text-align:left; font-size:.85rem; } .pd-list .it { display:flex; gap:8px; align-items:center; border:1px solid #e5e7eb; border-radius:8px; padding:7px 9px; margin-bottom:6px; }
  .pd-list .it div { flex:1; min-width:0; } .pd-list .it small { display:block; color:#6b7280; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .pd-list button { border:1px solid #c7d2fe; background:#eef2ff; color:#3730a3; border-radius:7px; font-weight:700; font-size:.78rem; padding:4px 10px; }
</style>
<script>
(function () {
  if (!document.getElementById('deductionTable')) return;
  var DEC = (typeof currencyDecimals !== 'undefined' ? +currencyDecimals : null);
  if (DEC === null || isNaN(DEC)) DEC = 2;
  var $hidden = $('#purchase_payroll_deductions');
  function r(n) { var f = Math.pow(10, DEC); return Math.round((+n || 0) * f) / f; }
  function fmt(n) { return r(n).toFixed(DEC); }
  function getJ() { try { var a = JSON.parse($hidden.val() || '[]'); return Array.isArray(a) ? a : []; } catch (e) { return []; } }
  function setJ(a) { $hidden.val(JSON.stringify(a)); }
  function txt(s) { return String(s || '').replace(/\s+/g, ' ').trim().toLowerCase(); }

  // table row <-> JSON item: same product, same employee, same occurrence
  function pairs() {
    var j = getJ(), used = {}, out = [];
    $('#deductionTable tbody tr').each(function () {
      var tr = $(this), pid = String(tr.attr('data-product') || ''), emp = txt(tr.find('td').eq(4).text());
      var idx = -1, rid = tr.attr('data-row-id');
      if (rid) for (var q = 0; q < j.length; q++) if (!used[q] && String(j[q].row_id || '') === String(rid)) { idx = q; break; }
      if (idx < 0) for (var i = 0; i < j.length; i++) {
        if (used[i]) continue;
        if (String(j[i].product_id) === pid && (txt(j[i].employee_name) === emp || !emp)) { idx = i; break; }
      }
      if (idx < 0) for (var k = 0; k < j.length; k++) if (!used[k] && String(j[k].product_id) === pid) { idx = k; break; }
      if (idx >= 0) used[idx] = true;
      out.push({ tr: tr, i: idx });
    });
    return { j: j, list: out };
  }
  // (2026-12-18) purchase lines: each has a key (its data-row-id); a deduction keeps the key of its line (line_key),
  // saved as the line's position (line_no, SQL 119)
  function lineRows() { return $('#stocks-container > tr').filter(function () { return $(this).find('.product-select').length > 0; }); }
  function lineKey(row) {
    if (!row.attr('data-row-id')) row.attr('data-row-id', 'row_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7));
    return row.attr('data-row-id');
  }
  function lineByKey(k) { return k ? lineRows().filter(function () { return $(this).attr('data-row-id') === String(k); }).first() : $(); }
  function lineNo(k) { var n = 0; lineRows().each(function (i) { if ($(this).attr('data-row-id') === String(k)) n = i + 1; }); return n; }
  function lineTotal(row) { return r((parseFloat(row.find('.quantity').val()) || 0) * (parseFloat(row.find('.rate').val()) || 0)); }
  // links deductions to lines: line_no from the server, else the line of the product when it has one line, else n-th
  // deduction of the product = n-th line when the counts match
  function link() {
    var j = getJ(), changed = false, rows = lineRows();
    rows.each(function () { lineKey($(this)); });
    j.forEach(function (x) {
      if (x.line_key && lineByKey(x.line_key).length) return;
      var n = parseInt(x.line_no, 10);
      if (n > 0 && rows.eq(n - 1).length && String(rows.eq(n - 1).find('.product-select').val()) === String(x.product_id)) { x.line_key = lineKey(rows.eq(n - 1)); changed = true; }
    });
    var byP = {};
    j.forEach(function (x, i) { if (!x.line_key || !lineByKey(x.line_key).length) (byP[x.product_id] = byP[x.product_id] || []).push(i); });
    Object.keys(byP).forEach(function (pid) {
      var L = lines(pid), D = byP[pid];
      if (L.length === 1) D.forEach(function (i) { j[i].line_key = lineKey(L[0].row); changed = true; });
      else if (L.length === D.length) D.forEach(function (i, n) { j[i].line_key = lineKey(L[n].row); changed = true; });
    });
    if (changed) setJ(j);
    return j;
  }
  function lines(pid) {
    var out = [];
    $('#stocks-container tr').each(function () {
      var row = $(this), sel = row.find('.product-select');
      if (!sel.length || String(sel.val()) !== String(pid)) return;
      out.push({ row: row, total: r((parseFloat(row.find('.quantity').val()) || 0) * (parseFloat(row.find('.rate').val()) || 0)) });
    });
    return out;
  }
  function setAmount(p, j, amount) {
    p.tr.find('td').eq(6).text(fmt(amount));
    if (p.i >= 0) j[p.i].amount = r(amount);
  }
  function grand() {
    var s = 0;
    $('#deductionTable tbody tr').each(function () { s += parseFloat($(this).find('td').eq(6).text().replace(/,/g, '')) || 0; });
    $('#deductionGrandTotal').text(fmt(s));
    $('#deductionTable tbody tr').each(function (n) { $(this).find('td').eq(0).text(n + 1); });
  }
  function narText(td) { return td.find('.pd-nt').length ? td.find('.pd-nt').text() : td.clone().children('.pd-x').remove().end().text().trim(); }
  function badges(P) {
    var cnt = {};
    P.list.forEach(function (p) {
      var x = p.i >= 0 ? P.j[p.i] : null, k = x && x.line_key, n = k ? lineNo(k) : 0, td = p.tr.find('td').eq(2);
      td.find('.pd-line').remove();
      td.append(n ? '<span class="pd-line" title="Purchase line ' + n + '">Line ' + n + '</span>' : '<span class="pd-line none" title="Not linked to a line">no line</span>');
      p.tr.attr('data-line-key', k || '');
      if (k) cnt[k] = (cnt[k] || 0) + 1;
    });
    lineRows().each(function () {
      var b = $(this).find('.accrual-btn'), k = $(this).attr('data-row-id');
      b.find('.pd-cnt').remove();
      if (cnt[k] && b.text().indexOf('Payroll Deduction') >= 0) b.append('<span class="pd-cnt" title="Deductions of this line">' + cnt[k] + '</span>');
    });
  }
  function decorate() {
    $('#deductionTable tbody tr').each(function () {
      var nt = $(this).find('td').eq(7);
      if (nt.length && !nt.hasClass('pd-nar')) {
        var t = narText(nt);
        nt.addClass('pd-nar').attr('title', t + '\n(click to change)');
        nt.contents().filter(function () { return this.nodeType === 3; }).remove();
        nt.prepend($('<span class="pd-nt"></span>').text(t));
      }
      var td = $(this).find('td').eq(6);
      if (!td.hasClass('pd-amt')) { td.addClass('pd-amt').attr('title', 'Click to change the amount'); td.text(fmt(td.text().replace(/,/g, ''))); }
      var last = $(this).find('td').last();
      if (!last.find('.pd-x').length) last.append(' <button type="button" class="pd-x" title="Remove this deduction">×</button>');
    });
  }
  function check() {
    var P = pairs(), by = {};
    P.list.forEach(function (p) {
      var pid = String(p.tr.attr('data-product') || '');
      by[pid] = by[pid] || { name: p.tr.find('td').eq(2).clone().children('.pd-line').remove().end().text().trim(), d: 0 };
      by[pid].d += parseFloat(p.tr.find('td').eq(6).text().replace(/,/g, '')) || 0;
    });
    var bad = [], over = [];
    Object.keys(by).forEach(function (pid) {
      var l = lines(pid).reduce(function (s, x) { return s + x.total; }, 0);
      var m = by[pid].name + ': lines ' + fmt(l) + ', deductions ' + fmt(by[pid].d);
      if (Math.abs(r(l) - r(by[pid].d)) > 0.0001) bad.push(m);
      if (r(by[pid].d) > r(l) + 0.0001) over.push(m);
    });
    bad.over = over;
    var note = $('#pdSyncNote');
    if (!note.length) note = $('<div id="pdSyncNote"></div>').insertAfter('#deductionTable');
    note.html(bad.length ? '<span class="bad">⚠ Deductions differ from the lines — ' + $('<div>').text(bad.join(' · ')).html() + '. Click an amount to correct it.</span>'
      : (P.list.length ? '<span class="ok">✓ Deductions match the lines.</span>' : ''));
    return bad;
  }
  // (2026-12-18) every table row and its JSON entry share a row_id: identical fines (same employee, amount, date) stay
  // separate deductions, and the server drops only a row sent twice
  function stamp() {
    var P = pairs(), changed = false;
    P.list.forEach(function (p, n) {
      if (p.i < 0) return;
      var rid = P.j[p.i].row_id || p.tr.attr('data-row-id') || ('pd_' + Date.now().toString(36) + '_' + n + '_' + Math.random().toString(36).slice(2, 7));
      if (P.j[p.i].row_id !== rid) { P.j[p.i].row_id = rid; changed = true; }
      p.tr.attr('data-row-id', rid);
    });
    if (changed) setJ(P.j);
    return P;
  }
  function refresh() { decorate(); link(); var P = stamp(); badges(P); grand(); check(); }

  // a line's qty / rate changed: its deduction follows (n-th line of the product = n-th deduction of the product)
  $(document).on('input change', '#stocks-container .quantity, #stocks-container .rate', function () {
    var row = $(this).closest('tr'), pid = row.find('.product-select').val();
    if (!pid) return;
    link();
    var L = lines(pid), P = pairs(), D = P.list.filter(function (p) { return String(p.tr.attr('data-product')) === String(pid); });
    // linked: the line's only deduction follows it (several on one line are left to be split by hand)
    var mine = D.filter(function (p) { return p.i >= 0 && P.j[p.i].line_key === row.attr('data-row-id'); });
    if (mine.length) {
      if (mine.length === 1) { setAmount(mine[0], P.j, lineTotal(row)); setJ(P.j); }
    } else if (D.length && D.length === L.length && !D.some(function (p) { return p.i >= 0 && P.j[p.i].line_key; })) {
      var n = L.findIndex(function (x) { return x.row[0] === row[0]; });
      if (n >= 0) { setAmount(D[n], P.j, L[n].total); setJ(P.j); }
    }
    refresh();
  });

  // click an amount to type it
  $(document).on('click', '#deductionTable td.pd-amt', function () {
    var td = $(this); if (td.find('input').length) return;
    var old = td.text().replace(/,/g, '');
    var inp = $('<input type="number" step="any" min="0">').val(parseFloat(old) || 0);
    td.empty().append(inp); inp.focus().select();
    function done(save) {
      var v = save ? parseFloat(inp.val()) : parseFloat(old);
      if (isNaN(v) || v < 0) v = parseFloat(old) || 0;
      var P = pairs(), me = P.list.find(function (p) { return p.tr[0] === td.closest('tr')[0]; });
      td.text(fmt(v));
      if (me) { setAmount(me, P.j, v); setJ(P.j); }
      refresh();
    }
    inp.on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); inp.off('blur'); done(true); } if (e.key === 'Escape') { inp.off('blur'); done(false); } });
    inp.on('blur', function () { done(true); });
  });

  // remove one deduction
  $(document).on('click', '#deductionTable .pd-x', function (e) {
    e.stopPropagation();
    var tr = $(this).closest('tr'), P = pairs(), me = P.list.find(function (p) { return p.tr[0] === tr[0]; });
    if (me && me.i >= 0) { P.j.splice(me.i, 1); setJ(P.j); }
    tr.remove();
    if (!$('#deductionTable tbody tr').length) $('#deductionSection').hide();
    refresh();
  });

  // saving with deductions that differ from the lines asks first
  $hidden.closest('form').on('submit', function (e) {
    var P = stamp();
    // the table is what is saved: each row once, with the amount shown; a row without its details cannot be saved
    var lost = P.list.filter(function (p) { return p.i < 0; }).length;
    if (lost) { window.alert(lost + ' deduction row' + (lost > 1 ? 's have' : ' has') + ' lost its details. Remove ' + (lost > 1 ? 'them' : 'it') + ' (×) and add again.'); e.preventDefault(); e.stopImmediatePropagation(); return false; }
    var keep = P.list.map(function (p) { var x = P.j[p.i]; x.amount = r(parseFloat(p.tr.find('td').eq(6).text().replace(/,/g, '')) || 0);
      x.line_no = x.line_key ? (lineNo(x.line_key) || null) : null; return x; });
    setJ(keep);
    var bad = check();
    // more deducted than the lines: not allowed (the server refuses it too); less: allowed after asking
    if (bad.over && bad.over.length) { window.alert('Payroll deductions are more than the lines:\n' + bad.over.join('\n') + '\n\nCorrect the amounts first.'); e.preventDefault(); e.stopImmediatePropagation(); return false; }
    if (bad.length && !window.confirm('Payroll deductions differ from the lines:\n' + bad.join('\n') + '\n\nSave anyway?')) { e.preventDefault(); e.stopImmediatePropagation(); return false; }
  });

  // narration: click to change
  $(document).on('click', '#deductionTable td.pd-nar', function (e) {
    if ($(e.target).closest('.pd-x').length) return;
    var td = $(this); if (td.find('input').length) return;
    var old = narText(td), inp = $('<input type="text" maxlength="250">').val(old);
    td.find('.pd-nt').hide().after(inp); inp.focus();
    function done(save) {
      var v = save ? String(inp.val()).trim() : old;
      if (!v) v = old;
      inp.remove(); td.find('.pd-nt').text(v).show(); td.attr('title', v + '\n(click to change)');
      var P = pairs(), me = P.list.find(function (p) { return p.tr[0] === td.closest('tr')[0]; });
      if (me && me.i >= 0) { P.j[me.i].narration = v; setJ(P.j); }
    }
    inp.on('keydown', function (ev) { if (ev.key === 'Enter') { ev.preventDefault(); inp.off('blur'); done(true); } if (ev.key === 'Escape') { inp.off('blur'); done(false); } });
    inp.on('blur', function () { done(true); });
  });
  // a deduction row and its line light up together
  $(document).on('mouseenter', '#deductionTable tbody tr', function () { var k = $(this).attr('data-line-key'); $(this).addClass('pd-hl'); if (k) lineByKey(k).addClass('pd-hl'); });
  $(document).on('mouseleave', '#deductionTable tbody tr', function () { $('.pd-hl').removeClass('pd-hl'); });
  $(document).on('mouseenter', '#stocks-container > tr', function () { var k = $(this).attr('data-row-id'); if (k) $('#deductionTable tbody tr').filter(function () { return $(this).attr('data-line-key') === k; }).addClass('pd-hl'); });
  $(document).on('mouseleave', '#stocks-container > tr', function () { $('#deductionTable tr.pd-hl').removeClass('pd-hl'); });
  // the line whose button was clicked last: a deduction the page's own code adds next belongs to it
  var pendingLine = null;
  $(document).on('click', '#stocks-container .accrual-btn', function () { pendingLine = lineKey($(this).closest('tr')); });

  // the line's deductions: change one, or add another (edit page)
  window.pdSetup = function (row) {
    link();
    var key = lineKey(row), P = pairs();
    var mine = P.list.filter(function (p) { return p.i >= 0 && P.j[p.i].line_key === key; });
    if (!mine.length) return pdForm(row, null);
    var esc = function (t) { return $('<div>').text(t == null ? '' : String(t)).html(); };
    Swal.fire({
      title: 'Payroll deductions of line ' + lineNo(key), width: 600, showConfirmButton: false, showCloseButton: true,
      html: '<div class="pd-list">' + mine.map(function (p, n) {
        var x = P.j[p.i];
        return '<div class="it"><div><b>' + esc(x.employee_name) + '</b> · ' + fmt(p.tr.find('td').eq(6).text().replace(/,/g, '')) + ' · ' + esc(x.date)
          + '<small title="' + esc(x.narration) + '">' + esc(x.narration) + '</small></div><button type="button" data-n="' + n + '">Change</button></div>';
      }).join('') + '<div style="text-align:right;margin-top:8px"><button type="button" id="pdAddMore"><i class="mdi mdi-plus"></i> Add another deduction</button></div></div>',
      didOpen: function () {
        $('.pd-list [data-n]').on('click', function () { var p = mine[+$(this).data('n')]; Swal.close(); setTimeout(function () { pdForm(row, p); }, 150); });
        $('#pdAddMore').on('click', function () { Swal.close(); setTimeout(function () { pdForm(row, null); }, 150); });
      }
    });
  };
  // add (edit = null) or change a deduction of a line
  function pdForm(row, edit) {
    var pid = row.find('.product-select').val(), opt = row.find('.product-select option:selected');
    var code = row.data('deduction-code') || opt.data('deduction-code'), dname = row.data('deduction-name') || opt.data('deduction-name') || '';
    var name = (opt.text() || '').trim(), key = lineKey(row);
    // a new deduction proposes what is left of the line after its other deductions
    var Pq = pairs(), used = 0;
    Pq.list.forEach(function (p) { if (p.i >= 0 && Pq.j[p.i].line_key === key && (!edit || p.tr[0] !== edit.tr[0])) used += parseFloat(p.tr.find('td').eq(6).text().replace(/,/g, '')) || 0; });
    var total = r(Math.max(0, lineTotal(row) - used));
    if (!pid) { Swal.fire('Please select a product first.'); return; }
    if (!code) { Swal.fire('This product does not have a deduction code configured.'); return; }
    $.get({!! json_encode(route('get-active-employees')) !!}, { store_id: {{ (int) auth()->user()->store_id }} }).done(function (res) {
      var emps = (res && res.employees) || [];
      if (!emps.length) { Swal.fire('No active employees found'); return; }
      var base = name + ' - Purchase Invoice Payroll Deduction';
      var ex = edit ? pairs().j[edit.i] : null;
      Swal.fire({
        title: ex ? 'Change payroll deduction' : 'Payroll Deduction', width: 560, showCancelButton: true, confirmButtonText: ex ? 'Save' : 'Add',
        html: '<div style="text-align:left">'
          + '<label style="font-size:12px;font-weight:700">Employee</label><select id="pdEmp" style="width:100%"><option value=""></option>'
          + emps.map(function (e) { return '<option value="' + e.id + '">' + $('<div>').text(e.name).html() + '</option>'; }).join('') + '</select>'
          + '<div style="display:flex;gap:10px;margin-top:10px"><div style="flex:1"><label style="font-size:12px;font-weight:700">Date</label><input type="date" id="pdDate" class="swal2-input" style="margin:0;width:100%" value="' + ($('#in_date').val() || new Date().toISOString().slice(0, 10)) + '"></div>'
          + '<div style="flex:1"><label style="font-size:12px;font-weight:700">Amount</label><input type="number" step="any" id="pdAmt" class="swal2-input" style="margin:0;width:100%" value="' + fmt(ex ? ex.amount : total) + '"></div></div>'
          + (ex ? '<label style="font-size:12px;font-weight:700;margin-top:10px;display:block">Narration</label><input type="text" id="pdNar" maxlength="250" class="swal2-input" style="margin:0;width:100%">'
                : '<label style="font-size:12px;font-weight:700;margin-top:10px;display:block">Remarks (optional)</label><input type="text" id="pdRem" class="swal2-input" style="margin:0;width:100%">')
          + '<div style="font-size:12px;color:#6b7280;margin-top:6px">Deduction type: ' + $('<div>').text(dname || '—').html() + '</div></div>',
        didOpen: function () {
          if (ex) { $('#pdEmp').val(String(ex.employee_id)); $('#pdDate').val(ex.date); $('#pdNar').val(ex.narration || ''); }
          if ($.fn.select2) $('#pdEmp').select2({ dropdownParent: $('.swal2-container'), width: '100%', placeholder: 'Search employee…' });
        },
        preConfirm: function () {
          var e = $('#pdEmp').val(), d = $('#pdDate').val(), a = parseFloat($('#pdAmt').val());
          if (!e) { Swal.showValidationMessage('Choose the employee'); return false; }
          if (!d) { Swal.showValidationMessage('Choose the date'); return false; }
          if (!(a > 0)) { Swal.showValidationMessage('Enter the amount'); return false; }
          if (ex) { var nar = ($('#pdNar').val() || '').trim(); return { e: e, en: $('#pdEmp option:selected').text(), d: d, a: a, n: nar || base }; }
          var rem = ($('#pdRem').val() || '').trim();
          return { e: e, en: $('#pdEmp option:selected').text(), d: d, a: a, n: rem ? base + ' - ' + rem : base };
        }
      }).then(function (res) {
        if (!res.isConfirmed) return;
        var v = res.value;
        if (ex) {   // change in place
          var P2 = pairs(), me = P2.list.find(function (p) { return p.tr[0] === edit.tr[0]; });
          if (me && me.i >= 0) {
            Object.assign(P2.j[me.i], { employee_id: v.e, employee_name: v.en, date: v.d, amount: r(v.a), narration: v.n });
            setJ(P2.j);
            var tds = edit.tr.find('td');
            tds.eq(1).text(v.d); tds.eq(4).text(v.en); tds.eq(6).text(fmt(v.a));
            tds.eq(7).find('.pd-nt').text(v.n); tds.eq(7).attr('title', v.n + '\n(click to change)');
          }
          refresh();
          return;
        }
        $('#deductionSection').show();
        $('#deductionTable tbody').append($('<tr>').attr('data-product', pid).append(
          $('<td>'), $('<td>').text(v.d), $('<td>').text(name), $('<td>').text('Service'), $('<td>').text(v.en),
          $('<td>').text(dname || 'N/A'), $('<td>').text(fmt(v.a)), $('<td>').text(v.n)));
        var j = getJ();
        var rid = 'pd_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);
        $('#deductionTable tbody tr').last().attr('data-row-id', rid);
        pendingLine = null;
        j.push({ line_key: key, product_id: pid, product_name: name, employee_id: v.e, employee_name: v.en, allowance_id: code, allowance_name: dname,
                 date: v.d, amount: r(v.a), narration: v.n, product_type: 'Service', expense_type: 'Employee', row_id: rid });
        setJ(j);
        refresh();
      });
    }).fail(function () { Swal.fire('Could not load the employees. Please try again.'); });
  }

  // rows added by the page's own code get the same treatment
  new MutationObserver(function (muts) {
    if (pendingLine) {
      muts.forEach(function (m) { $(m.addedNodes).filter('tr').each(function () { if (!$(this).attr('data-line-key')) $(this).attr('data-line-key', pendingLine); }); });
      // give the JSON entry of each new row its line
      var P = pairs(), ch = false;
      P.list.forEach(function (p) { var k = p.tr.attr('data-line-key'); if (p.i >= 0 && k && !P.j[p.i].line_key) { P.j[p.i].line_key = k; ch = true; } });
      if (ch) setJ(P.j);
    }
    decorate();
    setTimeout(refresh, 0);
  }).observe(document.querySelector('#deductionTable tbody'), { childList: true });
  $(function () { refresh(); });
})();
</script>
