{{-- (2026-11-22) Hide links inside pages that lead to a page the user may not open (menu access "enforce").
     Uses the same rules as App\Http\Middleware\MenuAccess::decide(); the server still refuses such a page if it is
     opened another way (bookmark, pasted link). Links added later (tables, popups), links whose address is set later and clickable rows (data-href) are
     checked too. --}}
@php $maRules = \App\Http\Middleware\MenuAccess::clientRules(); @endphp
@if($maRules)
<style>.ma-hidden{display:none !important}</style>
<script>
(function () {
  var R = @json($maRules);
  function starts(p, x) { return p === x || p.indexOf(x + '/') === 0; }
  function allowed(path) {
    path = path.replace(/^\/+|\/+$/g, '');
    if (path === '' || (R.home && path === R.home)) return true;
    var i;
    for (i = 0; i < R.exempt.length; i++) if (starts(path, R.exempt[i])) return true;
    for (i = 0; i < R.shared.length; i++) if (starts(path, R.shared[i][0])) return R.shared[i][1];
    for (i = 0; i < R.aliases.length; i++) if (starts(path, R.aliases[i][0])) { path = R.aliases[i][1]; break; }
    var best = null, len = -1;
    for (i = 0; i < R.menus.length; i++) {
      var m = R.menus[i];
      if (starts(path, m[0]) && m[0].length > len) { best = m; len = m[0].length; }
    }
    if (!best) return true;
    if (R.home && best[0] === R.home) return true;
    return best[1];
  }
  function denied(href) {
    if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return false;
    var u;
    try { u = new URL(href, location.href); } catch (e) { return false; }
    if (u.host !== location.host) return false;
    return !allowed(decodeURIComponent(u.pathname));
  }
  // links: checked again whenever their address changes (pages that set a link's address later, e.g. the
  // dashboard's drill-down "Open customer")
  function check(a) {
    if (a.classList.contains('mzs-logo')) return;   // (2026-11-24) the logo always stays (it points to the user's home)
    if (a.closest('#sidebar')) return;   // (2026-11-25) the sidebar is already built from the user's menus (fresh from the database)
    var href = a.getAttribute('href');
    if (a.dataset.maHref === href) return;
    a.dataset.maHref = href === null ? '' : href;
    var li = a.parentElement, whole = li && li.tagName === 'LI' && li.children.length === 1;
    if (denied(href)) { a.classList.add('ma-hidden'); if (whole) li.classList.add('ma-hidden'); }
    else { a.classList.remove('ma-hidden'); if (whole) li.classList.remove('ma-hidden'); }
  }
  // clickable rows / cards that open a page through data-href: no longer clickable
  function checkData(el) {
    if (denied(el.getAttribute('data-href'))) {
      el.removeAttribute('data-href');
      el.classList.remove('z-click', 'clickable-row');
      el.style.cursor = 'default';
    }
  }
  function scan(root) {
    if (root.tagName === 'A') check(root);
    if (root.hasAttribute && root.hasAttribute('data-href')) checkData(root);
    if (root.querySelectorAll) {
      root.querySelectorAll('a[href]').forEach(check);
      root.querySelectorAll('[data-href]').forEach(checkData);
    }
  }
  function start() {
    scan(document);
    new MutationObserver(function (list) {
      list.forEach(function (m) {
        if (m.type === 'attributes') {
          if (m.target.tagName === 'A' && m.attributeName === 'href') check(m.target);
          else if (m.attributeName === 'data-href' && m.target.hasAttribute('data-href')) checkData(m.target);
          return;
        }
        m.addedNodes.forEach(function (n) { if (n.nodeType === 1) scan(n); });
      });
    }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['href', 'data-href'] });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
</script>
@endif
