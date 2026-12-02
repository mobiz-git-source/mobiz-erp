{{-- (2026-11-16) Global display rule for every page that uses layouts.layout:
     * a table cell that holds only an ISO date / date-time (2025-01-22, 2025-01-22 10:30:00) is shown in the
       system date format (sys_date) - plus the time if there is one
     * money columns (header says amount, balance, total, debit, credit, rate, price, value, cost, VAT, paid …)
       are right aligned and shown with the currency decimals and thousands separators
     * quantity columns (qty, quantity, weight …) are right aligned; their decimals are kept, separators added
     Only plain-text cells are touched (no inputs, links or buttons), so codes such as invoice "1.2" stay as they are.
     Rows added later (DataTables, ajax, filters) are handled too. Excel export still gets real numbers (data-t / data-v).
     Opt out: class="mz-noformat" on a table (or any parent). --}}
@php
  $mzfDec = (int) (\App\Models\Currancy::where('store_id', auth()->user()->store_id ?? 0)->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
  $mzfSample = sys_date('2001-02-03');
@endphp
<style>
  td.mzf-n, th.mzf-n { text-align:right !important; font-variant-numeric:tabular-nums; white-space:nowrap; }
  input.mzf-in { text-align:right !important; font-variant-numeric:tabular-nums; }
</style>
<script>
(function () {
  var DEC = {{ $mzfDec }}, SAMPLE = {!! json_encode($mzfSample) !!};
  var MON = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  var MONF = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  // build the date pattern from how sys_date shows 3 Feb 2001
  var TPL = SAMPLE.replace('2001', '{Y}').replace('February', '{F}').replace('Feb', '{M}').replace('02', '{m}').replace('03', '{d}');
  if (TPL.indexOf('{Y}') < 0) TPL = TPL.replace('01', '{y}');
  if (TPL.indexOf('{d}') < 0 || (TPL.indexOf('{Y}') < 0 && TPL.indexOf('{y}') < 0)) TPL = '{d}-{M}-{Y}';
  function fmtDate(y, m, d) {
    return TPL.replace('{Y}', y).replace('{y}', String(y).slice(2)).replace('{F}', MONF[m - 1]).replace('{M}', MON[m - 1])
      .replace('{m}', ('0' + m).slice(-2)).replace('{d}', ('0' + d).slice(-2)).replace('{j}', String(d)).replace('{n}', String(m));
  }
  var ISO = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::\d{2}(?:\.\d+)?)?)?(?:Z|[+-]\d{2}:?\d{2})?$/;
  var RAWNUM = /^\(?-?\d+(?:\.\d+)?\)?$/;
  var MONEY = /amount|balance|total|debit|credit(?!\s*days)|\bdr\b|\bcr\b|rate|price|value|cost|vat|tax|paid|due|outstanding|discount|\bnet\b|gross|payable|receivable|opening|closing|limit|salary|commission|charge|fee|advance|allowance|deduction|\bmrp\b|selling|purchase\s*price|aed|usd|inr|sar/i;
  var QTY = /\bqty\b|quantity|weight|\bkg\b|\bpcs\b|stock|\bno\.? of units\b/i;
  var NOTNUM = /\bno\b|number|code|ref|invoice\s*(no|#)?$|date|days|phone|mobile|trn|vat\s*(no|reg)|account\s*no|iban|batch|%|percent|year|month/i;

  function colKinds(table) {
    var head = table.tHead && table.tHead.rows.length ? table.tHead.rows[table.tHead.rows.length - 1] : null;
    var kinds = [];
    kinds.ths = []; kinds.free = [];
    if (!head) return kinds;
    var idx = 0;
    Array.prototype.forEach.call(head.cells, function (th) {
      var t = (th.textContent || '').replace(/\s+/g, ' ').trim();
      var k = '';
      if (t && !NOTNUM.test(t)) k = MONEY.test(t) ? 'money' : (QTY.test(t) ? 'qty' : '');
      if (/credit\s*days|days/i.test(t)) k = 'int';
      var span = th.colSpan || 1;
      for (var s = 0; s < span; s++) { kinds[idx + s] = k; kinds.ths[idx + s] = th; kinds.free[idx + s] = !k && !!t && !NOTNUM.test(t) && span === 1; }
      if (k) th.classList.add('mzf-n');
      idx += span;
    });
    return kinds;
  }
  // a column whose header says nothing (e.g. "Recorded", "Difference") but whose cells are all plain numbers:
  // right aligned, value left exactly as printed
  var PLAINNUM = /^\(?-?[\d,]+(?:\.\d+)?\)?$/;
  function autoCols(table, kinds) {
    if (!kinds.free) return;
    var rows = [];
    Array.prototype.forEach.call(table.tBodies, function (tb) { Array.prototype.push.apply(rows, Array.prototype.slice.call(tb.rows, 0, 300)); });
    kinds.free.forEach(function (free, col) {
      if (!free || kinds[col]) return;
      var nums = 0, other = 0;
      rows.forEach(function (tr) {
        var idx = 0;
        for (var i = 0; i < tr.cells.length; i++) {
          var td = tr.cells[i];
          if (idx === col && (td.colSpan || 1) === 1) {
            var x = (td.textContent || '').replace(/\u00a0/g, ' ').trim();
            if (x && x !== '-' && x !== '—') { if (plain(td) && PLAINNUM.test(x)) nums++; else other++; }
            break;
          }
          idx += td.colSpan || 1;
          if (idx > col) break;
        }
      });
      if (nums && !other) {
        kinds.ths[col].classList.add('mzf-n');
        rows.forEach(function (tr) {
          var idx = 0;
          for (var i = 0; i < tr.cells.length; i++) {
            if (idx === col && (tr.cells[i].colSpan || 1) === 1) { tr.cells[i].classList.add('mzf-n'); break; }
            idx += tr.cells[i].colSpan || 1;
            if (idx > col) break;
          }
        });
      }
    });
  }
  function plain(td) {
    // only cells whose content is text (a <span>/<b> wrapper is fine); never inputs, links, buttons, selects
    return !td.querySelector('input,select,textarea,button,a,form,img,table,i.mdi,svg');
  }
  function num(v, dec) { return Number(v).toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec }); }
  function fixCell(td, kind) {
    if (td.dataset.mzf || !plain(td)) return;
    var txt = (td.textContent || '').replace(/ /g, ' ').trim();
    if (!txt) return;
    var m = ISO.exec(txt);
    if (m) {
      var out = fmtDate(+m[1], +m[2], +m[3]) + (m[4] && !(m[4] === '00' && m[5] === '00') ? ' ' + m[4] + ':' + m[5] : '');
      setText(td, out); td.dataset.mzf = 'd'; td.style.whiteSpace = 'nowrap';
      return;
    }
    // a date already shown in display form (16-Nov-2026, 16/11/2026, 16 Nov 2026 10:30) never breaks onto two lines
    if (/^\d{1,2}[-\/. ]([A-Za-z]{3,9}|\d{1,2})[-\/. ]\d{2,4}( \d{1,2}:\d{2}(:\d{2})?( ?[AP]M)?)?$/i.test(txt)) { td.style.whiteSpace = 'nowrap'; td.dataset.mzf = 'd'; return; }
    if (!kind) return;
    var neg = /^\(.*\)$/.test(txt), raw = txt.replace(/[(),]/g, '');
    if (kind === 'money' || kind === 'qty' || kind === 'int') td.classList.add('mzf-n');
    if (!RAWNUM.test(txt.replace(/,/g, '')) ) return;
    var v = parseFloat(raw) * (neg ? -1 : 1);
    if (isNaN(v)) return;
    var dec = kind === 'money' ? DEC : (kind === 'int' ? 0 : ((raw.split('.')[1] || '').replace(/0+$/, '').length));
    if (kind === 'qty' && dec > 3) dec = 3;
    setText(td, num(v, dec));
    // SheetJS export keeps the number. (2026-11-19) not over a data-t the page set itself: the ageing reports keep the
    // cell's text there for their PDF / Excel, which then printed "n" for Days and Balance
    if (!td.hasAttribute('data-t')) { td.setAttribute('data-t', 'n'); td.setAttribute('data-v', String(v)); }
    td.dataset.mzf = 'n';
  }
  function setText(td, s) {
    // keep a single wrapper element (e.g. <b>) if the cell had one
    var only = td.children.length === 1 && td.childNodes.length <= 3 ? td.children[0] : null;
    (only && only.children.length === 0 ? only : td).textContent = s;
  }
  function run(root) {
    (root || document).querySelectorAll('.content-wrapper table, .main-panel table').forEach(function (table) {
      if (table.closest('.mz-noformat')) return;
      var kinds = table._mzfKinds || (table._mzfKinds = colKinds(table));
      autoCols(table, kinds);
      Array.prototype.forEach.call(table.tBodies, function (tb) {
        Array.prototype.forEach.call(tb.rows, function (tr) {
          var idx = 0;
          Array.prototype.forEach.call(tr.cells, function (td) {
            fixCell(td, kinds[idx]);
            idx += td.colSpan || 1;
          });
        });
      });
      if (table.tFoot) Array.prototype.forEach.call(table.tFoot.rows, function (tr) {
        var idx = 0; Array.prototype.forEach.call(tr.cells, function (td) { fixCell(td, kinds[idx]); idx += td.colSpan || 1; });
      });
    });
  }
  // number inputs (qty, rate, price, amount, total, VAT, discount ...) are right aligned like the table cells.
  // Found by the input's name / id / class, or because it sits in a money / qty column of a table.
  var NUMIN = /(^|[_\-\[\]. ])(qty|quantity|rate|price|amount|amt|total|subtotal|sub_total|grand|net|gross|vat|tax|tax_amt|discount|disc|value|cost|paid|debit|credit|balance|round_off|roundoff|round|charge|fee|salary|allowance|deduction|weight|limit)s?($|[_\-\[\]. ])/i;
  // (2026-11-27) narration / reason / comment are text even inside a deduction / allowance / amount row (deduction[0][narration] was right aligned)
  var NOTIN = /date|no$|_no\b|number|code|ref|term|desc|remark|note|name|phone|mobile|email|trn|percent_label|type|mode|search|barcode|narration|reason|comment|address|detail/i;
  function fixInputs(root) {
    (root || document).querySelectorAll('.content-wrapper input, .main-panel input').forEach(function (inp) {
      if (inp.classList.contains('mzf-in') || inp.closest('.mz-noformat')) return;
      var ty = (inp.type || 'text').toLowerCase();
      if (ty !== 'text' && ty !== 'number' && ty !== 'tel') return;
      var key = (inp.name || '') + ' ' + (inp.id || '') + ' ' + (inp.className || '').replace(/form-control\S*/g, '');
      var num = NUMIN.test(key) && !NOTIN.test((inp.name || '') + ' ' + (inp.id || ''));
      if (!num) {
        var td = inp.closest('td'), table = td && td.closest('table');
        if (td && table && table._mzfKinds) {
          var idx = 0, tr = td.parentNode;
          for (var i = 0; i < tr.cells.length && tr.cells[i] !== td; i++) idx += tr.cells[i].colSpan || 1;
          var k = table._mzfKinds[idx];
          num = k === 'money' || k === 'qty' || k === 'int';
        }
      }
      if (num) inp.classList.add('mzf-in');
    });
  }
  // field labels in the modern shell are small caps headings: drop a trailing ":" ("SELECT SUPPLIER:" -> "SELECT SUPPLIER")
  function fixLabels() {
    document.querySelectorAll('.mz-skin label').forEach(function (l) {
      if (l._mzl) return; l._mzl = 1;
      for (var n = l.lastChild; n; n = n.previousSibling) {
        if (n.nodeType === 3) { if (/\S/.test(n.nodeValue)) { n.nodeValue = n.nodeValue.replace(/\s*:\s*$/, ''); break; } }
        else if (n.nodeType === 1 && /\S/.test(n.textContent)) break;
      }
    });
  }
  var tmr = null;
  function later() { clearTimeout(tmr); tmr = setTimeout(function () { run(); fixInputs(); fixLabels(); }, 60); }
  function start() {
    run(); fixInputs(); fixLabels();
    var host = document.querySelector('.main-panel') || document.body;
    try { new MutationObserver(function (ms) {
      for (var i = 0; i < ms.length; i++) if (ms[i].addedNodes.length) { later(); return; }
    }).observe(host, { childList: true, subtree: true }); } catch (e) {}
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
  window.mzFormat = run;   // pages can call mzFormat() after building a table by hand
})();
</script>
