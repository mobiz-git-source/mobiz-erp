{{-- (2026-12-01) Search in every long drop-down list.
     Any single-choice <select> with 12 or more options opens a small searchable list when clicked (desktop):
     type to filter (every word must match), arrow keys + Enter to pick, Esc to close.
     The real <select> stays on the page and keeps its value, so page code (jQuery or plain JS) works unchanged:
     picking an option sets select.value and fires a normal "change" event, once.
     Options are read when the list opens, so lists filled or changed by the page are always current.
     Skipped: multiple selects, disabled ones, select2 / selectpicker ones, touch screens (their own picker is used),
     and any <select data-no-search>. --}}
<style>
  .mzss { position: fixed; z-index: 3000; box-sizing: border-box; background: #fff; border: 1px solid #d6d9e6; border-radius: 10px;
          box-shadow: 0 14px 36px rgba(17,24,39,.18); display: flex; flex-direction: column; overflow: hidden;
          font: 13px/1.35 'Segoe UI', Arial, sans-serif; color: #1f2937; }
  div.mzss input { margin: 8px; padding: 7px 10px 7px 30px; border: 1px solid #d6d9e6; border-radius: 8px; outline: none; font: inherit;
                background: #f8f9fc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%239ca3af' stroke-width='2.5'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M20 20l-3.5-3.5'/%3E%3C/svg%3E") no-repeat 10px 50%; }
  div.mzss input:focus { border-color: #6366f1; background-color: #fff; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }
  .mzss ul { list-style: none; margin: 0; padding: 0 4px 6px; overflow-y: auto; }
  .mzss li { padding: 7px 10px; border-radius: 6px; cursor: pointer; white-space: normal; }
  .mzss li.on { background: #eef0ff; color: #3730a3; }
  .mzss li.sel { font-weight: 700; }
  .mzss li.dis { color: #b6bac6; cursor: default; }
  .mzss li.grp { font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #6b7280; cursor: default; padding-top: 10px; }
  .mzss .none { padding: 10px 12px; color: #9ca3af; }
  .mzss mark { background: #fef08a; color: inherit; padding: 0; border-radius: 2px; }
  .mzss .cnt { padding: 4px 12px 7px; font-size: 11px; color: #9ca3af; border-top: 1px solid #f0f1f5; }
</style>
<script>
(function () {
  if (window.__mzss) return; window.__mzss = 1;
  var MIN = 12, pop = null, cur = null;
  var touch = window.matchMedia && window.matchMedia('(hover: none) and (pointer: coarse)').matches;
  if (touch) return;

  function eligible(s) {
    return s && s.tagName === 'SELECT' && !s.multiple && !s.disabled && !s.hasAttribute('data-no-search')
      && !s.classList.contains('select2-hidden-accessible') && !s.classList.contains('selectpicker')
      && s.options.length >= MIN && (!s.size || s.size <= 1);
  }
  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function hi(t, words) {   // one pass over the plain text, so a word never matches inside an earlier <mark>
    if (!words.length) return esc(t);
    var re = new RegExp('(' + words.map(function (w) { return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'ig');
    return String(t).split(re).map(function (part, k) { return k % 2 ? '<mark>' + esc(part) + '</mark>' : esc(part); }).join('');
  }
  function close() { if (pop) { pop.remove(); pop = null; } if (cur) { try { cur.focus(); } catch (e) {} } cur = null; }

  function open(s) {
    close(); cur = s;
    var r = s.getBoundingClientRect();
    pop = document.createElement('div'); pop.className = 'mzss';
    pop.innerHTML = '<input type="text" placeholder="Search…" autocomplete="off"><ul></ul><div class="cnt"></div>';
    (s.closest('dialog[open]') || s.closest('.modal') || document.body).appendChild(pop);   // inside a <dialog> popup, else it shows behind it
    var inp = pop.querySelector('input'), ul = pop.querySelector('ul'), cnt = pop.querySelector('.cnt');
    var w = Math.min(Math.max(r.width, 300), window.innerWidth - 16);
    var left = Math.min(Math.max(8, r.left), window.innerWidth - w - 8);
    var below = window.innerHeight - r.bottom - 10, above = r.top - 10;
    var up = below < 260 && above > below;
    var maxH = Math.min(380, Math.max(160, up ? above : below));
    pop.style.width = w + 'px'; pop.style.left = left + 'px'; pop.style.maxHeight = maxH + 'px';
    if (up) pop.style.bottom = (window.innerHeight - r.top + 4) + 'px'; else pop.style.top = (r.bottom + 4) + 'px';

    var items = [], act = -1;
    function render() {
      var words = inp.value.trim().toLowerCase().split(/\s+/).filter(Boolean), html = '', n = 0, lastGrp = null;
      items = [];
      Array.prototype.forEach.call(s.options, function (o, i) {
        var t = o.text, lt = t.toLowerCase();
        if (words.length && !words.every(function (w) { return lt.indexOf(w) >= 0; })) return;
        if (!words.length && o.value === '' && i === 0 && !t.trim()) return;
        var g = o.parentNode && o.parentNode.tagName === 'OPTGROUP' ? o.parentNode.label : null;
        if (g && g !== lastGrp) { html += '<li class="grp">' + esc(g) + '</li>'; }
        lastGrp = g;
        html += '<li data-i="' + i + '" class="' + (o.disabled ? 'dis' : '') + (i === s.selectedIndex ? ' sel' : '') + '">' + hi(t, words) + '</li>';
        if (!o.disabled) n++;
      });
      ul.innerHTML = html || '<div class="none">No match</div>';
      items = Array.prototype.slice.call(ul.querySelectorAll('li[data-i]:not(.dis)'));
      cnt.textContent = words.length ? n + ' of ' + s.options.length + ' shown' : s.options.length + ' options — type to search';
      act = -1;
      var selLi = !words.length && ul.querySelector('li.sel');
      setAct(selLi ? items.indexOf(selLi) : (items.length ? 0 : -1), true);
    }
    function setAct(k, center) {
      if (act >= 0 && items[act]) items[act].classList.remove('on');
      act = k;
      if (act >= 0 && items[act]) {
        items[act].classList.add('on');
        var li = items[act], top = li.offsetTop, h = li.offsetHeight;
        if (center) ul.scrollTop = top - ul.clientHeight / 2 + h / 2;
        else if (top < ul.scrollTop) ul.scrollTop = top;
        else if (top + h > ul.scrollTop + ul.clientHeight) ul.scrollTop = top + h - ul.clientHeight;
      }
    }
    function pick(li) {
      var i = +li.getAttribute('data-i'), sel = s;
      close();
      if (sel.selectedIndex !== i) {
        sel.selectedIndex = i;
        sel.dispatchEvent(new Event('input', { bubbles: true }));
        sel.dispatchEvent(new Event('change', { bubbles: true }));   // one event: jQuery and plain handlers both run once
      }
    }
    inp.addEventListener('input', render);
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); setAct(Math.min(items.length - 1, act + 1)); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); setAct(Math.max(0, act - 1)); }
      else if (e.key === 'Enter') { e.preventDefault(); if (items[act]) pick(items[act]); }
      else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); }
      else if (e.key === 'Tab') { close(); }
    });
    ul.addEventListener('mousedown', function (e) { e.preventDefault(); });
    ul.addEventListener('click', function (e) { var li = e.target.closest('li[data-i]'); if (li && !li.classList.contains('dis')) pick(li); });
    ul.addEventListener('mousemove', function (e) { var li = e.target.closest('li[data-i]'); if (li) { var k = items.indexOf(li); if (k >= 0 && k !== act) setAct(k); } });
    render();
    inp.focus();
  }

  // clicking a long list opens the searchable list instead of the browser's own
  document.addEventListener('mousedown', function (e) {
    var s = e.target.closest && e.target.closest('select');
    if (pop && !pop.contains(e.target) && s !== cur) close();
    if (!eligible(s) || e.button !== 0) return;
    e.preventDefault();
    if (cur === s && pop) { close(); return; }
    s.focus();
    open(s);
  }, true);
  // keyboard: Alt+Down / F4 / Space on a focused long list opens it too (typing a letter still jumps, as before)
  document.addEventListener('keydown', function (e) {
    var s = document.activeElement;
    if (!eligible(s) || pop) return;
    if ((e.altKey && e.key === 'ArrowDown') || e.key === 'F4' || e.key === ' ') { e.preventDefault(); open(s); }
  }, true);
  window.addEventListener('resize', close);
  document.addEventListener('scroll', function (e) { if (pop && !pop.contains(e.target)) close(); }, true);
})();
</script>
