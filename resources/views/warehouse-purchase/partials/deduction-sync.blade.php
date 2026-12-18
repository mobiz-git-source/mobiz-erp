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
  function decorate() {
    $('#deductionTable tbody tr').each(function () {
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
      by[pid] = by[pid] || { name: p.tr.find('td').eq(2).text().trim(), d: 0 };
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
  function refresh() { decorate(); stamp(); grand(); check(); }

  // a line's qty / rate changed: its deduction follows (n-th line of the product = n-th deduction of the product)
  $(document).on('input change', '#stocks-container .quantity, #stocks-container .rate', function () {
    var row = $(this).closest('tr'), pid = row.find('.product-select').val();
    if (!pid) return;
    var L = lines(pid), P = pairs(), D = P.list.filter(function (p) { return String(p.tr.attr('data-product')) === String(pid); });
    if (D.length && D.length === L.length) {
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
    var keep = P.list.map(function (p) { var x = P.j[p.i]; x.amount = r(parseFloat(p.tr.find('td').eq(6).text().replace(/,/g, '')) || 0); return x; });
    setJ(keep);
    var bad = check();
    // more deducted than the lines: not allowed (the server refuses it too); less: allowed after asking
    if (bad.over && bad.over.length) { window.alert('Payroll deductions are more than the lines:\n' + bad.over.join('\n') + '\n\nCorrect the amounts first.'); e.preventDefault(); e.stopImmediatePropagation(); return false; }
    if (bad.length && !window.confirm('Payroll deductions differ from the lines:\n' + bad.join('\n') + '\n\nSave anyway?')) { e.preventDefault(); e.stopImmediatePropagation(); return false; }
  });

  // add a deduction for a line (edit page)
  window.pdSetup = function (row) {
    var pid = row.find('.product-select').val(), opt = row.find('.product-select option:selected');
    var code = row.data('deduction-code') || opt.data('deduction-code'), dname = row.data('deduction-name') || opt.data('deduction-name') || '';
    var name = (opt.text() || '').trim(), total = r((parseFloat(row.find('.quantity').val()) || 0) * (parseFloat(row.find('.rate').val()) || 0));
    if (!pid) { Swal.fire('Please select a product first.'); return; }
    if (!code) { Swal.fire('This product does not have a deduction code configured.'); return; }
    $.get({!! json_encode(route('get-active-employees')) !!}, { store_id: {{ (int) auth()->user()->store_id }} }).done(function (res) {
      var emps = (res && res.employees) || [];
      if (!emps.length) { Swal.fire('No active employees found'); return; }
      var base = name + ' - Purchase Invoice Payroll Deduction';
      Swal.fire({
        title: 'Payroll Deduction', width: 560, showCancelButton: true, confirmButtonText: 'Add',
        html: '<div style="text-align:left">'
          + '<label style="font-size:12px;font-weight:700">Employee</label><select id="pdEmp" style="width:100%"><option value=""></option>'
          + emps.map(function (e) { return '<option value="' + e.id + '">' + $('<div>').text(e.name).html() + '</option>'; }).join('') + '</select>'
          + '<div style="display:flex;gap:10px;margin-top:10px"><div style="flex:1"><label style="font-size:12px;font-weight:700">Date</label><input type="date" id="pdDate" class="swal2-input" style="margin:0;width:100%" value="' + ($('#in_date').val() || new Date().toISOString().slice(0, 10)) + '"></div>'
          + '<div style="flex:1"><label style="font-size:12px;font-weight:700">Amount</label><input type="number" step="any" id="pdAmt" class="swal2-input" style="margin:0;width:100%" value="' + fmt(total) + '"></div></div>'
          + '<label style="font-size:12px;font-weight:700;margin-top:10px;display:block">Remarks (optional)</label><input type="text" id="pdRem" class="swal2-input" style="margin:0;width:100%">'
          + '<div style="font-size:12px;color:#6b7280;margin-top:6px">Deduction type: ' + $('<div>').text(dname || '—').html() + '</div></div>',
        didOpen: function () { if ($.fn.select2) $('#pdEmp').select2({ dropdownParent: $('.swal2-container'), width: '100%', placeholder: 'Search employee…' }); },
        preConfirm: function () {
          var e = $('#pdEmp').val(), d = $('#pdDate').val(), a = parseFloat($('#pdAmt').val());
          if (!e) { Swal.showValidationMessage('Choose the employee'); return false; }
          if (!d) { Swal.showValidationMessage('Choose the date'); return false; }
          if (!(a > 0)) { Swal.showValidationMessage('Enter the amount'); return false; }
          var rem = ($('#pdRem').val() || '').trim();
          return { e: e, en: $('#pdEmp option:selected').text(), d: d, a: a, n: rem ? base + ' - ' + rem : base };
        }
      }).then(function (res) {
        if (!res.isConfirmed) return;
        var v = res.value;
        $('#deductionSection').show();
        $('#deductionTable tbody').append($('<tr>').attr('data-product', pid).append(
          $('<td>'), $('<td>').text(v.d), $('<td>').text(name), $('<td>').text('Service'), $('<td>').text(v.en),
          $('<td>').text(dname || 'N/A'), $('<td>').text(fmt(v.a)), $('<td>').text(v.n)));
        var j = getJ();
        var rid = 'pd_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);
        $('#deductionTable tbody tr').last().attr('data-row-id', rid);
        j.push({ product_id: pid, product_name: name, employee_id: v.e, employee_name: v.en, allowance_id: code, allowance_name: dname,
                 date: v.d, amount: r(v.a), narration: v.n, product_type: 'Service', expense_type: 'Employee', row_id: rid });
        setJ(j);
        refresh();
      });
    }).fail(function () { Swal.fire('Could not load the employees. Please try again.'); });
  };

  // rows added by the page's own code get the same treatment
  new MutationObserver(function () { decorate(); }).observe(document.querySelector('#deductionTable tbody'), { childList: true });
  $(function () { refresh(); });
})();
</script>
