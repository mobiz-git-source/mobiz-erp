{{-- (2026-12-17) Every page shows the result of a save: the flash message (error / warning / info / success) and
     validation errors. Many pages never printed them, so a refused save just reloaded the form with no reason
     (expense type tax). A message the page already shows itself (same text on the page) is not repeated. --}}
@php
    $mzFlash = [];
    foreach (['error' => 'error', 'danger' => 'error', 'warning' => 'warning', 'info' => 'info', 'success' => 'success', 'status' => 'success', 'message' => 'info'] as $k => $kind) {
        $v = session($k);
        if (is_string($v) && trim($v) !== '') $mzFlash[] = ['k' => $kind, 't' => trim($v)];
        elseif (is_array($v)) foreach ($v as $x) if (is_string($x) && trim($x) !== '') $mzFlash[] = ['k' => $kind, 't' => trim($x)];
    }
    if (isset($errors) && $errors->any()) foreach ($errors->all() as $e) $mzFlash[] = ['k' => 'error', 't' => $e];
@endphp
@if($mzFlash)
<style>
#mzFlash{position:fixed;top:14px;right:14px;z-index:20000;display:flex;flex-direction:column;gap:8px;max-width:min(440px,calc(100vw - 28px))}
#mzFlash .f{display:flex;gap:10px;align-items:flex-start;background:#fff;border:1px solid #e2e8f0;border-left:4px solid #64748b;border-radius:8px;padding:10px 12px;box-shadow:0 6px 20px rgba(15,23,42,.12);font-size:13.5px;line-height:1.45;color:#1e293b}
#mzFlash .f.error{border-left-color:#dc2626}#mzFlash .f.warning{border-left-color:#d97706}#mzFlash .f.success{border-left-color:#16a34a}#mzFlash .f.info{border-left-color:#1e3a8a}
#mzFlash .f b{display:block;font-size:12px;margin-bottom:1px}
#mzFlash .f.error b{color:#dc2626}#mzFlash .f.warning b{color:#b45309}#mzFlash .f.success b{color:#15803d}#mzFlash .f.info b{color:#1e3a8a}
#mzFlash .f span{flex:1;white-space:pre-line;word-break:break-word}
#mzFlash .f button{border:0;background:none;font-size:18px;line-height:1;color:#94a3b8;cursor:pointer;padding:0 2px}
#mzFlash .f button:hover{color:#1e293b}
</style>
<script>
(function () {
    var items = @json($mzFlash);
    var titles = { error: 'Error', warning: 'Warning', info: 'Note', success: 'Done' };
    function norm(s) { return String(s).replace(/\s+/g, ' ').trim().toLowerCase(); }
    function run() {
        var page = norm(document.body ? document.body.innerText : '');
        var seen = {}, box = null;
        items.forEach(function (m) {
            var key = norm(m.t);
            if (!key || seen[key]) return;
            seen[key] = 1;
            if (page.indexOf(key) !== -1) return;   // the page shows it already
            if (!box) { box = document.createElement('div'); box.id = 'mzFlash'; box.setAttribute('role', 'status'); document.body.appendChild(box); }
            var f = document.createElement('div'); f.className = 'f ' + m.k;
            if (m.k === 'error') f.setAttribute('role', 'alert');
            var sp = document.createElement('span'), b = document.createElement('b');
            b.textContent = titles[m.k] || ''; sp.appendChild(b); sp.appendChild(document.createTextNode(m.t));
            var x = document.createElement('button'); x.type = 'button'; x.setAttribute('aria-label', 'Close'); x.textContent = '×';
            x.onclick = function () { f.remove(); };
            f.appendChild(sp); f.appendChild(x); box.appendChild(f);
            if (m.k === 'success' || m.k === 'info') setTimeout(function () { f.remove(); }, 7000);
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { setTimeout(run, 250); });
    else setTimeout(run, 250);
})();
</script>
@endif
