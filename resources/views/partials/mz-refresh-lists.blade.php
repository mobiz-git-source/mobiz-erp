{{-- (2026-11-16) Drop-down lists pick up items added in another tab (a product, supplier, customer ... created while
     this form was open), without reloading the page and without losing what was typed.
     When the user comes back to this tab (it was hidden for 5 s or more) the page is fetched again in the background
     and any option that is in the fresh page but not in a drop-down here is added to that drop-down.
     Nothing is ever removed or re-selected. Only drop-downs that still hold the list the server sent are touched:
     lists that a script has filled or narrowed (units of a product, provinces of a country ...) are left alone.
     Row drop-downs (stocks[0][product_id], stocks[1][product_id] ...) are matched by name without the row number. --}}
<script>
(function () {
  if (!document.querySelector('.content-wrapper form select, .main-panel form select')) return;
  if (!/\/(create|edit)(\/|$|\?)|\/\d+\/edit/.test(location.pathname + '/') && !document.querySelector('form[method="post"] select, form[method="POST"] select')) return;

  function key(sel) {
    var n = sel.getAttribute('name');
    return n ? 'n:' + n.replace(/\[\d+\]/g, '[]') : (sel.id ? 'i:' + sel.id : null);
  }
  function vals(sel) {
    var a = []; for (var i = 0; i < sel.options.length; i++) if (sel.options[i].value !== '') a.push(sel.options[i].value);
    return a;
  }
  function same(a, b) { if (a.length !== b.length) return false; var s = {}; a.forEach(function (v) { s[v] = 1; }); return b.every(function (v) { return s[v]; }); }

  // what the server sent, taken before the page's own scripts change anything
  var snap = {};
  document.querySelectorAll('.content-wrapper select, .main-panel select').forEach(function (sel) {
    var k = key(sel); if (k && !(k in snap)) snap[k] = vals(sel);
  });

  var hiddenAt = 0, busy = false, last = 0;
  function note(text) {
    var box = document.getElementById('mzsToasts');
    if (!box) return;
    var el = document.createElement('div');
    el.className = 'mzs-toast';
    el.style.cursor = 'default';
    el.innerHTML = '<span class="t-ic"><i class="mdi mdi-refresh"></i></span><span class="t-b"><span class="t-k"><span>Lists updated</span></span><span class="t-m" style="display:block"></span></span>';
    el.querySelector('.t-m').textContent = text;
    box.insertBefore(el, box.firstChild);
    setTimeout(function () { el.classList.add('out'); setTimeout(function () { el.remove(); }, 250); }, 6000);
  }
  function refresh() {
    if (busy || Date.now() - last < 15000) return;
    busy = true; last = Date.now();
    fetch(location.href, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'text/html' } })
      .then(function (r) {
        if (!r.ok || /\/login(\?|$)/.test(r.url)) return null;
        return r.text();
      })
      .then(function (html) {
        if (!html) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = {};
        doc.querySelectorAll('select').forEach(function (sel) {
          var k = key(sel); if (k && !(k in fresh)) fresh[k] = sel;
        });
        var added = [], seenNames = {};
        Object.keys(fresh).forEach(function (k) {
          if (!(k in snap)) return;
          var fsel = fresh[k], before = snap[k];
          var have = {}; before.forEach(function (v) { have[v] = 1; });
          var newOpts = [];
          for (var i = 0; i < fsel.options.length; i++) {
            var o = fsel.options[i];
            if (o.value !== '' && !have[o.value]) newOpts.push({ v: o.value, t: o.textContent, attrs: o.attributes });
          }
          if (!newOpts.length) return;
          var touched = 0;
          document.querySelectorAll('.content-wrapper select, .main-panel select').forEach(function (sel) {
            if (key(sel) !== k || !same(vals(sel), before)) return;   // a script changed this list: leave it
            newOpts.forEach(function (n) {
              var opt = document.createElement('option');
              for (var a = 0; a < n.attrs.length; a++) if (n.attrs[a].name !== 'selected') opt.setAttribute(n.attrs[a].name, n.attrs[a].value);
              opt.value = n.v; opt.textContent = n.t;
              sel.appendChild(opt);
            });
            touched++;
          });
          if (touched) {
            snap[k] = before.concat(newOpts.map(function (n) { return n.v; }));
            newOpts.forEach(function (n) { var t = n.t.trim(); if (t && !seenNames[t]) { seenNames[t] = 1; added.push(t); } });
          }
        });
        if (added.length) note(added.length === 1 ? added[0] + ' is now in the list.' : added.length + ' new items are now in the lists: ' + added.slice(0, 3).join(', ') + (added.length > 3 ? ' ...' : ''));
      })
      .catch(function () {})
      .then(function () { busy = false; });
  }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') { hiddenAt = Date.now(); return; }
    if (hiddenAt && Date.now() - hiddenAt >= 5000) refresh();
  });
  window.addEventListener('focus', function () { if (hiddenAt && Date.now() - hiddenAt >= 5000) refresh(); });
  window.addEventListener('blur', function () { hiddenAt = Date.now(); });
  window.mzRefreshLists = function () { last = 0; refresh(); };   // pages can call this after a quick-add
})();
</script>
