{{-- (2026-11-20) Date boxes in the company's date format (store_settings.date_format, e.g. 20-Nov-2026) on every page.
     The browser's own date box always shows the computer's regional format (11/20/2026) and cannot be changed, so each
     <input type="date"> gets a small date picker (flatpickr): it SHOWS and ACCEPTS the company format, while the box itself
     keeps the value the pages and the server already use (2026-11-20). Nothing else changes for the pages:
       - code that sets the date (Today / This month buttons, $('#from_date').val(...)) still works: the shown date follows;
       - change / input events still fire on the original box; required, min and max are kept;
       - rows added later (GRN lines ...) get it too.
     A box that must stay the browser's own: add data-native-date. Included once from layouts.layout. --}}
@php
  $mzFmt = function_exists('sys_date_format') ? sys_date_format() : 'd-M-Y';
  // flatpickr uses the same letters as PHP for these; anything else falls back to d-M-Y
  if (!preg_match('/^[dDjlNwzFmMnYy\/\-\.\s,]+$/', $mzFmt)) $mzFmt = 'd-M-Y';
@endphp
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">
<style>
  .flatpickr-calendar { font-family:inherit; border-radius:12px; box-shadow:0 14px 40px rgba(15,23,42,.18); }
  .flatpickr-day.selected, .flatpickr-day.selected:hover, .flatpickr-day.startRange, .flatpickr-day.endRange { background:var(--mz-accent); border-color:var(--mz-accent); }
  .flatpickr-day.today { border-color:var(--mz-accent); }
  input.mz-date-alt { background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2'%3E%3Crect x='3' y='4' width='18' height='18' rx='2'/%3E%3Cpath d='M16 2v4M8 2v4M3 10h18'/%3E%3C/svg%3E");
    background-repeat:no-repeat; background-position:right 10px center; padding-right:32px !important; cursor:pointer; }
  input.mz-date-alt[readonly] { background-color:#fff; }
  input.mz-date-alt:disabled { background-color:#e9ecef; cursor:not-allowed; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>
<script>
(function () {
  if (!window.flatpickr) { console.warn('Date picker not loaded: date boxes keep the browser format.'); return; }
  var FMT = @json($mzFmt);
  // (2026-12-16) a page that starts its own flatpickr on a box this file already handles got a second picker that
  // removed the visible box (Material expense: no date could be picked). Such a call now returns the existing picker.
  (function () {
    var orig = window.flatpickr;
    var guarded = function (sel, cfg) {
      var els = typeof sel === 'string' ? document.querySelectorAll(sel) : (sel && sel.length !== undefined && !sel.nodeType ? sel : [sel]);
      if (els && els.length === 1 && els[0] && els[0].__mzDate && els[0]._flatpickr) return els[0]._flatpickr;
      return orig.apply(this, arguments);
    };
    for (var k in orig) { try { guarded[k] = orig[k]; } catch (e) {} }
    ['l10ns', 'localize', 'setDefaults', 'parseDate', 'formatDate', 'defaultConfig'].forEach(function (k) { if (orig[k] !== undefined) guarded[k] = orig[k]; });
    window.flatpickr = guarded;
  })();
  // (2026-11-27) the calendar that opens is the browser's own one (as users had before), only the box shows the company
  // format. DATE_CALENDAR=company in .env brings back the picker's own calendar.
  var NATIVE_CAL = @json(config('app.date_calendar', 'browser') !== 'company');
  var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  var MON = ['jan','feb','mar','apr','may','jun','jul','aug','sep','oct','nov','dec'];

  // a typed date -> Date, or null. Day first (as the company format); a missing month / year = the current one.
  function mzParse(v, fp) {
    v = String(v || '').trim().toLowerCase();
    if (!v) return null;
    var now = new Date(), d, m, y, p;
    var make = function (d, m, y) {
      d = +d; m = +m; y = +y;
      if (y < 100) y += 2000;
      var r = new Date(y, m - 1, d);
      return (r.getFullYear() === y && r.getMonth() === m - 1 && r.getDate() === d) ? r : null;   // no 31-Feb rolling over
    };
    if ((p = v.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) return make(p[3], p[2], p[1]);          // 2026-11-20
    if (/^\d+$/.test(v)) {
      if (v.length <= 2) return make(v, now.getMonth() + 1, now.getFullYear());                  // 20
      if (v.length === 4) return make(v.slice(0, 2), v.slice(2), now.getFullYear());              // 2011
      if (v.length === 6) return make(v.slice(0, 2), v.slice(2, 4), v.slice(4));                  // 201126
      if (v.length === 8) return make(v.slice(0, 2), v.slice(2, 4), v.slice(4));                  // 20112026
      return null;
    }
    p = v.split(/[\/\-\.\s,]+/).filter(Boolean);
    if (p.length >= 2 && p.length <= 3 && /^\d{1,2}$/.test(p[0])) {
      m = /^\d{1,2}$/.test(p[1]) ? +p[1] : MON.indexOf(p[1].slice(0, 3)) + 1;
      y = p[2] !== undefined ? p[2] : now.getFullYear();
      if (m >= 1 && /^\d{2}(\d{2})?$/.test(String(y))) return make(p[0], m, y);
      return null;
    }
    d = fp.parseDate(v, FMT);                                                                     // the company format itself
    return d && !isNaN(d) ? d : null;
  }

  // (2026-11-27) the browser's own calendar under the company-format box: clicking the calendar icon (or Alt+Down / F4)
  // opens it; clicking the text just places the cursor for typing, exactly like the browser's own date box.
  // (2026-11-27 v4) Safari: its own calendar did not close after a pick, and closing it from code made Safari reload the
  // page ("a problem repeatedly occurred"), so Safari keeps the picker's own calendar (opens under the box, closes on a pick)
  var SAFARI = /^((?!chrome|chromium|crios|fxios|edg|android).)*safari/i.test(navigator.userAgent);
  function useBrowserCalendar(inp, alt, fp) {
    if (SAFARI) return;
    fp.set('clickOpens', false);
    var nat = document.createElement('input');
    nat.type = 'date'; nat.tabIndex = -1; nat.setAttribute('data-native-date', '1'); nat.setAttribute('aria-hidden', 'true');
    // (2026-11-27 v2) the hidden calendar box sits right on top of the visible box, so the browser opens its calendar
    // under the date box (it was placed at the page edge and the calendar opened in a corner)
    nat.style.cssText = 'position:absolute;opacity:0;pointer-events:none;border:0;padding:0;margin:0;min-width:0;box-sizing:border-box;';
    alt.parentNode.insertBefore(nat, alt.nextSibling);
    var open = function () {
      if (alt.disabled || alt.readOnly || inp.disabled) return;
      nat.style.left = alt.offsetLeft + 'px'; nat.style.top = alt.offsetTop + 'px';
      nat.style.width = alt.offsetWidth + 'px'; nat.style.height = alt.offsetHeight + 'px';
      void nat.offsetWidth;                                        // the new position is laid out before the calendar opens
      nat.min = inp.min || ''; nat.max = inp.max || '';
      desc.set.call(nat, inp.value || '');
      try { if (typeof nat.showPicker === 'function') { nat.showPicker(); return; } } catch (e) {}
      fp.open();                                                   // very old browser: the picker's own calendar
    };
    nat.addEventListener('change', function () {
      var v = desc.get.call(nat);
      if (v && v !== inp.value) fp.setDate(v, true, 'Y-m-d'); else if (!v && inp.value && !inp.hasAttribute('required') && !alt.required) fp.clear();
      alt.focus(); try { alt.select(); } catch (e) {}
    });
    alt.addEventListener('mousedown', function (e) {
      var r = alt.getBoundingClientRect();
      if (e.clientX >= r.right - 36) { e.preventDefault(); alt.focus(); open(); }   // the calendar icon
    });
    alt.addEventListener('mousemove', function (e) {
      var r = alt.getBoundingClientRect();
      alt.style.cursor = e.clientX >= r.right - 36 ? 'pointer' : 'text';
    });
    alt.addEventListener('keydown', function (e) {
      if ((e.altKey && e.key === 'ArrowDown') || e.key === 'F4') { e.preventDefault(); open(); }
    });
  }

  function enhance(inp) {
    if (inp.__mzDate || inp.hasAttribute('data-native-date') || inp.type !== 'date' || inp._flatpickr) return;
    inp.__mzDate = true;
    var syncing = false;
    var fp = flatpickr(inp, {
      dateFormat: 'Y-m-d', altInput: true, altFormat: FMT, altInputClass: (inp.className || 'form-control') + ' mz-date-alt',
      allowInput: true, disableMobile: true,
      minDate: inp.min || null, maxDate: inp.max || null,
      onChange: function () { /* flatpickr fires change / input on the original box itself */ }
    });
    if (!fp || !fp.altInput) return;
    var alt = fp.altInput;
    // the original stays a (hidden) date box: pages that look for input[type=date] still find it
    inp.type = 'date'; inp.style.display = 'none';
    // "required" moves to the visible box (a hidden required box would block the form with "not focusable")
    var reqDesc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'required');
    alt.required = inp.hasAttribute('required');
    var dropping = false;
    if (inp.hasAttribute('required')) { dropping = true; inp.removeAttribute('required'); }
    Object.defineProperty(inp, 'required', { configurable: true,
      get: function () { return alt.required; }, set: function (v) { alt.required = !!v; } });
    alt.disabled = inp.disabled; alt.placeholder = inp.placeholder || FMT.replace('d', 'dd').replace('M', 'Mon').replace('Y', 'yyyy');
    if (inp.title) alt.title = inp.title;
    if (inp.readOnly) { alt.readOnly = true; fp.set('clickOpens', false); }
    if (NATIVE_CAL) useBrowserCalendar(inp, alt, fp);
    // (2026-11-20) keyboard, like the browser's own box: type the date any common way and press Enter / Tab
    //   20 -> the 20th of this month · 2011 -> 20-Nov this year · 201126 / 20112026 -> 20-Nov-2026
    //   20/11, 20-11-26, 20.11.2026, 20 nov, 20-Nov-2026, 2026-11-20 · arrow up / down: next / previous day
    // The typed text is turned into the company format BEFORE the picker reads it (capture phase), so the picker
    // never sees an unknown format; anything that is not a date puts the last good date back.
    // the whole date is selected when the box is entered, so typing replaces it (the click that focused it keeps the selection)
    var justFocused = false;
    alt.addEventListener('focus', function () { justFocused = true; setTimeout(function () { try { alt.select(); } catch (e) {} }, 0); });
    alt.addEventListener('mouseup', function (e) { if (justFocused) { e.preventDefault(); try { alt.select(); } catch (x) {} } justFocused = false; });
    alt.addEventListener('keydown', function () { justFocused = false; });
    // a short message under the box (why a typed date was not taken)
    var tip = null, tipTimer = null;
    var tell = function (msg) {
      if (!tip) {
        tip = document.createElement('div');
        tip.setAttribute('role', 'alert');
        tip.style.cssText = 'position:absolute;z-index:1060;margin-top:4px;padding:6px 10px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:12px;font-weight:600;max-width:280px;box-shadow:0 6px 18px rgba(15,23,42,.12)';
        alt.parentNode.insertBefore(tip, alt.nextSibling);
      }
      tip.textContent = msg;
      tip.style.left = alt.offsetLeft + 'px'; tip.style.top = (alt.offsetTop + alt.offsetHeight) + 'px'; tip.style.display = 'block';
      clearTimeout(tipTimer); tipTimer = setTimeout(function () { tip.style.display = 'none'; }, 4000);
    };
    var normalise = function () {
      var v = alt.value.trim();
      if (!v) return;
      var d = mzParse(v, fp), ymd = d ? fp.formatDate(d, 'Y-m-d') : '';
      if (d && !(inp.min && ymd < inp.min) && !(inp.max && ymd > inp.max)) { alt.value = fp.formatDate(d, FMT); return; }
      // not a date, or outside the allowed range: the last good date comes back (nothing is cleared or guessed)
      // (2026-12-16) and says why (it went back without a word: "the date cannot be changed")
      var show = function (x) { return fp.formatDate(fp.parseDate(x, 'Y-m-d'), FMT); };
      tell(!d ? 'Not a date: type it like ' + fp.formatDate(new Date(), FMT) + '.'
        : (inp.min && ymd < inp.min ? 'The date cannot be before ' + show(inp.min) + '.' : 'The date cannot be after ' + show(inp.max) + '.'));
      alt.value = inp.value ? fp.formatDate(fp.parseDate(inp.value, 'Y-m-d'), FMT) : '';
    };
    alt.addEventListener('blur', normalise, true);
    alt.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { normalise(); return; }               // the picker then takes the date from the box
      if (e.key === 'Tab') { normalise(); fp.close(); return; }      // on to the next box, calendar closed
      if ((e.key === 'ArrowUp' || e.key === 'ArrowDown') && !e.altKey) {
        e.preventDefault(); e.stopPropagation();
        var cur = mzParse(alt.value.trim(), fp) || (inp.value ? fp.parseDate(inp.value, 'Y-m-d') : new Date());
        var d = new Date(cur.getFullYear(), cur.getMonth(), cur.getDate() + (e.key === 'ArrowUp' ? 1 : -1));
        if ((inp.min && fp.formatDate(d, 'Y-m-d') < inp.min) || (inp.max && fp.formatDate(d, 'Y-m-d') > inp.max)) return;
        fp.setDate(d, true); alt.select();
      }
    }, true);
    // after the picker: the box always shows the date actually kept (or nothing)
    alt.addEventListener('blur', function () {
      var v = alt.value.trim();
      if (!v) { if (inp.value) fp.clear(); return; }
      var d = mzParse(v, fp);
      if (d) { if (fp.formatDate(d, 'Y-m-d') !== inp.value) fp.setDate(d, true); else alt.value = fp.formatDate(d, FMT); }
      else alt.value = inp.value ? fp.formatDate(fp.parseDate(inp.value, 'Y-m-d'), FMT) : '';
    });
    // code that sets the original box (val(), .value =): the shown date follows
    Object.defineProperty(inp, 'value', {
      configurable: true,
      get: function () { return desc.get.call(this); },
      set: function (v) {
        desc.set.call(this, v);
        if (syncing) return;
        syncing = true;
        try { if (v) fp.setDate(v, false, 'Y-m-d'); else fp.clear(false); } finally { syncing = false; }
        desc.set.call(this, v);
      }
    });
    // disabled / required / min / max changed later by the page (attribute or property)
    var lastMin = inp.min, lastMax = inp.max;
    new MutationObserver(function (list) {
      list.forEach(function (m) {
        if (m.attributeName === 'required') {
          if (dropping) { dropping = false; return; }                 // our own removal
          if (inp.hasAttribute('required')) { alt.required = true; dropping = true; inp.removeAttribute('required'); }
          else alt.required = false;
        }
      });
      alt.disabled = inp.disabled;
      if (inp.min !== lastMin) { lastMin = inp.min; fp.set('minDate', inp.min || null); }
      if (inp.max !== lastMax) { lastMax = inp.max; fp.set('maxDate', inp.max || null); }
    }).observe(inp, { attributes: true, attributeFilter: ['disabled', 'required', 'min', 'max'] });
  }

  function scan(root) { (root.querySelectorAll ? root.querySelectorAll('input[type=date]') : []).forEach(enhance); }
  function start() {
    scan(document);
    new MutationObserver(function (list) {
      list.forEach(function (m) { m.addedNodes.forEach(function (n) {
        if (n.nodeType !== 1) return;
        if (n.matches && n.matches('input[type=date]')) enhance(n); else scan(n);
      }); });
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
</script>
