{{-- (2026-11-16) New-notification pop-up (bottom right). The bell keeps the full list; this only shows
     notifications that arrived since the user last saw them (checked on every refresh of the bell, every 30 s).
     A pop-up uses the same data as a bell row (class notification-item), so clicking it marks it read and opens it
     exactly like the bell does. Seen ids are remembered per browser, so the same one never pops up twice. --}}
<style>
  #mzsToasts { position:fixed; right:18px; bottom:18px; z-index:1080; display:flex; flex-direction:column-reverse; gap:10px; width:min(360px, calc(100vw - 24px)); pointer-events:none; }
  .mzs-toast { pointer-events:auto; position:relative; display:flex; gap:12px; align-items:flex-start; padding:13px 38px 13px 14px; background:#fff; border:1px solid #e8eaf0;
    border-radius:14px; box-shadow:0 14px 36px rgba(17,24,39,.18); cursor:pointer; font-family:inherit; animation:mzsIn .28s ease; overflow:hidden; }
  .mzs-toast::before { content:''; position:absolute; left:0; top:0; bottom:0; width:4px; background:#4f46e5; }
  .mzs-toast.p-warning::before { background:#d97706; } .mzs-toast.p-danger::before { background:#dc2626; }
  .mzs-toast .t-ic { flex:0 0 34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#eef0ff; color:#4f46e5; font-size:1.15rem; }
  .mzs-toast.p-warning .t-ic { background:#fff4dd; color:#a86b0f; } .mzs-toast.p-danger .t-ic { background:#fdecec; color:#c2362f; }
  .mzs-toast .t-b { min-width:0; flex:1; }
  .mzs-toast .t-k { font-size:.66rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#8a93a3; display:flex; justify-content:space-between; gap:8px; }
  .mzs-toast .t-h { font-size:.88rem; font-weight:800; color:#111827; margin-top:2px; line-height:1.3; }
  .mzs-toast .t-m { font-size:.8rem; color:#4b5563; margin-top:2px; line-height:1.4; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
  .mzs-toast .t-x { position:absolute; top:8px; right:8px; width:24px; height:24px; border:0; border-radius:7px; background:transparent; color:#9ca3af; font-size:1rem; line-height:1; cursor:pointer; }
  .mzs-toast .t-x:hover { background:#f3f4f8; color:#111827; }
  .mzs-toast .t-bar { position:absolute; left:0; bottom:0; height:3px; background:rgba(79,70,229,.25); animation:mzsBar linear forwards; }
  .mzs-toast:hover .t-bar { animation-play-state:paused; }
  .mzs-toast.out { animation:mzsOut .22s ease forwards; }
  .mzs-more { pointer-events:auto; align-self:flex-end; font-size:.76rem; font-weight:800; color:#3730a3; background:#fff; border:1px solid #e8eaf0; border-radius:999px; padding:5px 12px; box-shadow:0 6px 18px rgba(17,24,39,.12); cursor:pointer; }
  @keyframes mzsIn { from { opacity:0; transform:translateY(14px) scale(.98); } to { opacity:1; transform:none; } }
  @keyframes mzsOut { to { opacity:0; transform:translateX(30px); } }
  @keyframes mzsBar { from { width:100%; } to { width:0; } }
  @media print { #mzsToasts { display:none !important; } }
</style>
<div id="mzsToasts" aria-live="polite" aria-atomic="false"></div>
<script>
(function () {
  var KEY = 'mzs_seen_notif_{{ (int) auth()->id() }}', SHOW_MS = 9000, MAX = 3;
  var box = document.getElementById('mzsToasts');
  var seen = null;
  try { seen = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) {}
  var first = !Array.isArray(seen);
  seen = first ? [] : seen;
  function save() { try { localStorage.setItem(KEY, JSON.stringify(seen.slice(-400))); } catch (e) {} }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function ago(ts) {
    var s = Math.floor((Date.now() - new Date(ts).getTime()) / 1000);
    if (!(s >= 0)) return ''; if (s < 60) return 'just now'; if (s < 3600) return Math.floor(s / 60) + 'm ago'; if (s < 86400) return Math.floor(s / 3600) + 'h ago';
    return Math.floor(s / 86400) + 'd ago';
  }
  function dismiss(el) { if (!el || el.classList.contains('out')) return; el.classList.add('out'); setTimeout(function () { el.remove(); more(); }, 230); }
  var queue = [];
  function more() {
    var m = box.querySelector('.mzs-more');
    if (queue.length) {
      if (!m) { m = document.createElement('button'); m.type = 'button'; m.className = 'mzs-more'; m.addEventListener('click', function () { var b = document.getElementById('notificationDropdown'); if (b) b.click(); }); box.appendChild(m); }
      m.textContent = '+' + queue.length + ' more in notifications';
    } else if (m) m.remove();
    while (queue.length && box.querySelectorAll('.mzs-toast:not(.out)').length < MAX) show(queue.shift());
    if (!queue.length && m) m.remove();
  }
  function show(n) {
    var pr = n.priority === 'Urgent' ? 'danger' : (n.priority === 'Important' ? 'warning' : '');
    var nav = n.data && n.data.navigation ? n.data.navigation : null;
    var el = document.createElement('div');
    el.className = 'mzs-toast notification-item' + (pr ? ' p-' + pr : '');   // .notification-item: the bell's own click handler opens it
    el.setAttribute('role', 'status');
    el.setAttribute('data-id', n.id);
    el.setAttribute('data-type', n.type || '');
    el.setAttribute('data-navigation', nav ? encodeURIComponent(JSON.stringify(nav)) : '');
    el.setAttribute('data-has-navigation', nav ? 'true' : 'false');
    el.innerHTML = '<span class="t-ic"><i class="mdi ' + (pr === 'danger' ? 'mdi-alert-outline' : (pr === 'warning' ? 'mdi-star-outline' : 'mdi-bell-ring-outline')) + '"></i></span>'
      + '<span class="t-b"><span class="t-k"><span>' + esc(n.notification_type ? String(n.notification_type).replace(/_/g, ' ') : (n.priority || 'Notification')) + '</span><span>' + esc(ago(n.created_at)) + '</span></span>'
      + '<span class="t-h" style="display:block">' + esc(n.title) + '</span>'
      + (n.message ? '<span class="t-m">' + esc(n.message) + '</span>' : '') + '</span>'
      + '<button type="button" class="t-x" aria-label="Close">&times;</button><span class="t-bar" style="animation-duration:' + SHOW_MS + 'ms"></span>';
    el.querySelector('.t-x').addEventListener('click', function (e) { e.stopPropagation(); e.preventDefault(); dismiss(el); });
    el.addEventListener('click', function () { setTimeout(function () { dismiss(el); }, 50); });
    var timer = setTimeout(function () { dismiss(el); }, SHOW_MS);
    el.addEventListener('mouseenter', function () { clearTimeout(timer); });
    el.addEventListener('mouseleave', function () { timer = setTimeout(function () { dismiss(el); }, 3000); });
    box.insertBefore(el, box.firstChild);
  }
  window.mzsToastNew = function (list) {
    var fresh = [];
    (list || []).forEach(function (n) {
      var k = (n.type || '') + ':' + n.id;
      if (seen.indexOf(k) >= 0) return;
      seen.push(k);
      if (!first && !n.is_read) fresh.push(n);
    });
    first = false;   // the first ever check only remembers what is already there
    save();
    fresh.reverse().forEach(function (n) { queue.push(n); });
    more();
  };
})();
</script>
