{{-- (2026-11-21) Standard port / airport codes for any page (freight shipment, ASN, export invoice). A box gets it with
     data-std-loc:
       <input name="pol" data-std-loc>                                   sea ports and airports together
       <input name="pol" data-std-loc data-std-mode="#transport_mode">   follows another box / select: "air", "courier"
                                                                        -> airports, "sea" -> sea ports, "road" -> none
                                                                        (the box's own list, if any, is used for road)
     As you type: the best 20 matches (code, name, city or country). When you leave the box without picking: an exact code,
     an exact name or a single match is put in as the standard value, e.g. "Jebel Ali, AE (AEJEA)"; anything else is kept
     as typed and marked "not a standard code" (it may be an inland place). Rows added later (ASN containers) work too.
     Search: FreightForwardingController::locations (route std.locations). Include once per page. --}}
<datalist id="mzStdLoc"></datalist>
<style>
  .mz-std-hint { display:block; font-size:.72rem; color:var(--mz-muted, #64748b); margin-top:2px; min-height:1em; }
  .mz-std-hint.warn { color:var(--mz-amber, #a86b0f); }
  input.mz-std-warn { border-color:var(--mz-amber, #a86b0f) !important; background:var(--mz-amber-soft, #fff4dd) !important; }
</style>
<script>
(function () {
  var URL_ = @json(route('std.locations')), list = document.getElementById('mzStdLoc'), timer = null, seq = 0;
  var CHOSEN = /\([A-Z0-9]{3,5}\)$/;                               // "... (AEJEA)" / "... (DXB)": a standard value
  function esc(t) { return String(t || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }
  function modeOf(box) {
    var sel = box.getAttribute('data-std-mode'), src = sel ? document.querySelector(sel) : null;
    return src ? (src.value || 'any') : (box.getAttribute('data-std-loc') || 'any');
  }
  function isRoad(box) { return /road/i.test(modeOf(box)); }
  function hintOf(box) {
    var h = box.nextElementSibling;
    if (!h || !h.classList.contains('mz-std-hint')) { h = document.createElement('small'); h.className = 'mz-std-hint'; box.insertAdjacentElement('afterend', h); }
    return h;
  }
  function note(box, text, warn) {
    var h = hintOf(box); h.textContent = text || ''; h.classList.toggle('warn', !!warn); box.classList.toggle('mz-std-warn', !!warn);
  }
  function setList(box) {
    if (box.dataset.stdOrig === undefined) box.dataset.stdOrig = box.getAttribute('list') || '';
    if (isRoad(box)) { if (box.dataset.stdOrig) box.setAttribute('list', box.dataset.stdOrig); else box.removeAttribute('list'); note(box, ''); }
    else box.setAttribute('list', 'mzStdLoc');
  }
  function fetchRows(box, q) {
    return fetch(URL_ + '?mode=' + encodeURIComponent(modeOf(box)) + '&q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || ('Port search failed (' + r.status + ')')); return j; }); });
  }
  function suggest(box) {
    setList(box);
    var q = box.value.trim();
    if (isRoad(box) || q.length < 2 || CHOSEN.test(q)) return;
    var my = ++seq;
    fetchRows(box, q).then(function (rows) {
      if (my !== seq) return;
      list.innerHTML = rows.map(function (r) { return '<option value="' + esc(r.v) + '" label="' + esc(r.l) + '">'; }).join('');
    }).catch(function (e) { console.error(e); note(box, e.message, true); });
  }
  // leaving the box without picking: an exact code / name or a single match becomes the standard value
  function resolve(box) {
    var q = box.value.trim();
    if (isRoad(box) || !q || CHOSEN.test(q)) { note(box, ''); return; }
    if (q.length < 2) { note(box, 'Not a standard code: kept as typed.', true); return; }
    fetchRows(box, q).then(function (rows) {
      if (box.value.trim() !== q) return;                          // changed again meanwhile
      var Q = q.toUpperCase(), ql = q.toLowerCase();
      var pick = rows.find(function (r) { return r.c === Q; })
              || rows.find(function (r) { return (r.n || '').toLowerCase() === ql; })
              || (rows.length === 1 ? rows[0] : null);
      if (pick) {
        box.value = pick.v;
        box.dispatchEvent(new Event('input', { bubbles: true }));
        note(box, 'Set to the standard code ' + pick.c + '.');
      } else {
        note(box, rows.length ? '"' + q + '" is not a standard code: pick one from the list, or keep it if it is not a port.'
                              : 'No standard code matches "' + q + '": kept as typed.', true);
      }
    }).catch(function (e) { console.error(e); note(box, e.message, true); });
  }
  document.addEventListener('input', function (e) {
    var box = e.target;
    if (!box.matches || !box.matches('input[data-std-loc]')) return;
    if (CHOSEN.test(box.value.trim())) note(box, '');
    clearTimeout(timer); timer = setTimeout(function () { suggest(box); }, 200);
  });
  document.addEventListener('change', function (e) {
    var box = e.target;
    if (box.matches && box.matches('input[data-std-loc]')) resolve(box);
    // the box that decides the mode changed: lists follow it
    document.querySelectorAll('input[data-std-loc][data-std-mode]').forEach(function (b) {
      var sel = b.getAttribute('data-std-mode');
      if (sel && e.target.matches && e.target.matches(sel)) { setList(b); if (!isRoad(b)) b.placeholder = /air|courier/i.test(modeOf(b)) ? 'Airport: code, name or city' : 'Port: code, name or country'; else b.placeholder = ''; }
    });
  });
  document.addEventListener('focusin', function (e) {
    var box = e.target;
    if (!box.matches || !box.matches('input[data-std-loc]')) return;
    setList(box);
    if (!box.placeholder && !isRoad(box)) box.placeholder = /air|courier/i.test(modeOf(box)) ? 'Airport: code, name or city' : 'Code, port, city or country';
  });
})();
</script>
