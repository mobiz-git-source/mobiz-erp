{{-- (2026-11-17) Mobiz ERP help assistant: a round button at the bottom right that opens a chat panel.
     Shown only when the store has it on (Store settings > AI assistant). Answers come from MobizErpController@assistant_ask. --}}
@php $mzaStore = optional(DB::table('store')->where('id', Auth::user()->store_id)->first(['name', 'invoice_company_name'])); @endphp
<style>
  #mzsToasts { bottom:88px !important; }
  /* (2026-12-09) the round button sat over amounts at the bottom right (totals, last column). It is now a slim tab
     docked on the right edge: it opens out on hover / focus, can be dragged up or down (position remembered), and
     fades while the page scrolls. */
  #mzaBtn { position:fixed; right:0; bottom:var(--mza-y, 120px); z-index:1079; width:30px; height:52px; border-radius:14px 0 0 14px; border:0;
    cursor:pointer; padding:0 0 0 6px; touch-action:none;
    background:linear-gradient(135deg, #4f46e5, #7c3aed); color:#fff; box-shadow:-4px 6px 18px rgba(79,70,229,.35);
    display:flex; align-items:center; justify-content:flex-start; overflow:hidden; opacity:.85;
    transition:width .18s ease, opacity .18s ease; }
  #mzaBtn:hover, #mzaBtn:focus-visible, #mzaBtn.open { width:52px; opacity:1; }
  #mzaBtn.scrolling:not(:hover):not(.open) { opacity:.25; }
  #mzaBtn.dragging { cursor:grabbing; transition:none; }
  #mzaBtn svg { width:22px; height:22px; flex:none; }
  #mzaPanel { position:fixed; right:18px; bottom:86px; z-index:1081; width:min(400px, calc(100vw - 24px)); height:min(600px, calc(100vh - 120px));
    background:#fff; border-radius:18px; box-shadow:0 24px 60px rgba(17,24,39,.28); display:none; flex-direction:column; overflow:hidden;
    font:13.5px/1.5 'Nunito', 'Segoe UI', Arial, sans-serif; color:#1f2937; }
  #mzaPanel.on { display:flex; }
  .mza-h { display:flex; align-items:center; gap:10px; padding:13px 14px; background:linear-gradient(135deg, #4f46e5, #6d28d9); color:#fff; }
  .mza-h .ic { width:34px; height:34px; border-radius:50%; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; flex:none; }
  .mza-h b { display:block; font-size:14px; } .mza-h small { display:block; opacity:.85; font-size:11.5px; }
  .mza-h button { margin-left:auto; background:none; border:0; color:#fff; font-size:22px; cursor:pointer; line-height:1; padding:0 4px; }
  .mza-h .clr { font-size:11px; font-weight:700; border:1px solid rgba(255,255,255,.4); border-radius:999px; padding:3px 9px; margin-left:auto; }
  .mza-h .clr + button { margin-left:4px; }
  #mzaLog { flex:1; overflow-y:auto; padding:14px; background:#f7f8fc; display:flex; flex-direction:column; gap:10px; }
  .mza-m { max-width:88%; padding:9px 12px; border-radius:14px; white-space:normal; word-wrap:break-word; }
  .mza-m.u { align-self:flex-end; background:#4f46e5; color:#fff; border-bottom-right-radius:4px; }
  .mza-m.a { align-self:flex-start; background:#fff; border:1px solid #e6e8f0; border-bottom-left-radius:4px; }
  .mza-m.a a { color:#4338ca; font-weight:700; }
  .mza-m.a ol, .mza-m.a ul { margin:4px 0; padding-left:20px; } .mza-m.a li { margin:2px 0; }
  .mza-m.a p { margin:0 0 6px; } .mza-m.a p:last-child { margin:0; }
  .mza-m.err { background:#fef2f2; border-color:#fecaca; color:#b91c1c; }
  .mza-src { font-size:10.5px; color:#9ca3af; margin-top:4px; }
  .mza-links { display:flex; flex-wrap:wrap; gap:6px; margin-top:7px; }
  .mza-links a { font-size:11.5px; font-weight:700; text-decoration:none; color:#4338ca; background:#eef2ff; border-radius:999px; padding:3px 10px; }
  .mza-sup { display:inline-flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; font-weight:800; color:#fff !important; background:#16a34a; border-radius:999px; padding:6px 12px; text-decoration:none; }
  .mza-typing { align-self:flex-start; color:#9ca3af; font-size:12px; padding:2px 4px; }
  .mza-sugg { display:flex; flex-wrap:wrap; gap:6px; }
  .mza-sugg button { border:1px solid #e0e3f0; background:#fff; border-radius:999px; padding:5px 11px; font:600 12px 'Nunito', 'Segoe UI', Arial, sans-serif; color:#374151; cursor:pointer; }
  .mza-sugg button:hover { border-color:#c7cbf5; color:#4338ca; }
  .mza-f { display:flex; gap:8px; padding:10px; border-top:1px solid #eef0f5; background:#fff; }
  .mza-f textarea { flex:1; resize:none; height:40px; max-height:110px; border:1px solid #d9dce8; border-radius:12px; padding:9px 12px; font:13.5px 'Nunito', 'Segoe UI', Arial, sans-serif; }
  .mza-f textarea:focus { outline:none; border-color:#4f46e5; box-shadow:var(--mz-focus-ring); }
  .mza-f button { width:40px; height:40px; border:0; border-radius:12px; background:#4f46e5; color:#fff; cursor:pointer; flex:none; }
  .mza-f button:disabled { opacity:.5; cursor:default; }
  .mza-note { padding:0 12px 9px; font-size:10.5px; color:#9ca3af; background:#fff; text-align:center; }
  @media print { #mzaBtn, #mzaPanel { display:none !important; } }
</style>

<button type="button" id="mzaBtn" title="Ask the Mobiz ERP assistant" aria-label="Open the help assistant">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8Z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9Z"/></svg>
</button>

<div id="mzaPanel" role="dialog" aria-label="Mobiz ERP assistant">
  <div class="mza-h">
    <span class="ic"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8Z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9Z"/></svg></span>
    <span><b>Mobiz ERP assistant</b><small>{{ $mzaStore->invoice_company_name ?: $mzaStore->name }} · how to use the ERP</small></span>
    <button type="button" class="clr" id="mzaClear" title="Start a new conversation">New</button>
    <button type="button" id="mzaClose" aria-label="Close">&times;</button>
  </div>
  <div id="mzaLog"></div>
  <form class="mza-f" id="mzaForm">
    <textarea id="mzaQ" placeholder="Ask how to do something in the ERP..." maxlength="500" rows="1"></textarea>
    <button type="submit" id="mzaSend" aria-label="Send"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4Z"/></svg></button>
  </form>
  <div class="mza-note">Answers come from the Mobiz ERP guide. It cannot see or change your data.</div>
</div>

<script>
(function () {
  var URL_ASK = @json(route('assistant.ask')), TOKEN = @json(csrf_token());
  var KEY = 'mza_chat_' + @json(Auth::id());
  var btn = document.getElementById('mzaBtn'), panel = document.getElementById('mzaPanel'), log = document.getElementById('mzaLog');
  var form = document.getElementById('mzaForm'), q = document.getElementById('mzaQ'), send = document.getElementById('mzaSend');
  var chat = [];
  try { chat = JSON.parse(sessionStorage.getItem(KEY) || '[]') || []; } catch (e) { chat = []; }
  function save() { try { sessionStorage.setItem(KEY, JSON.stringify(chat.slice(-20))); } catch (e) {} }

  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  // small markdown: **bold**, [text](/link), numbered and bulleted lines, paragraphs
  function md(t) {
    var safeUrl = function (u) { return /^\/(?!\/)/.test(u) || u.indexOf(location.origin + '/') === 0 || /^https:\/\/wa\.me\//.test(u) ? u : null; };
    var inline = function (s) {
      s = esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>');
      return s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, function (m, txt, u) {
        var ok = safeUrl(u.replace(/&amp;/g, '&')); return ok ? '<a href="' + esc(ok) + '">' + txt + '</a>' : txt;
      });
    };
    var out = [], list = null;
    String(t || '').split(/\r?\n/).forEach(function (line) {
      var ol = line.match(/^\s*\d+[.)]\s+(.*)$/), ul = line.match(/^\s*[-*•]\s+(.*)$/);
      if (ol || ul) {
        var tag = ol ? 'ol' : 'ul';
        if (!list || list.tag !== tag) { if (list) out.push('</' + list.tag + '>'); out.push('<' + tag + '>'); list = { tag: tag }; }
        out.push('<li>' + inline((ol || ul)[1]) + '</li>');
      } else {
        if (list) { out.push('</' + list.tag + '>'); list = null; }
        if (line.trim()) out.push('<p>' + inline(line) + '</p>');
      }
    });
    if (list) out.push('</' + list.tag + '>');
    return out.join('');
  }

  function add(role, html, cls) {
    var d = document.createElement('div'); d.className = 'mza-m ' + role + (cls ? ' ' + cls : ''); d.innerHTML = html;
    log.appendChild(d); log.scrollTop = log.scrollHeight; return d;
  }
  function renderAnswer(m) {
    var h = md(m.a);
    if (m.links && m.links.length) h += '<div class="mza-links">' + m.links.map(function (l) { return '<a href="' + esc(l.url) + '">' + esc(l.title) + '</a>'; }).join('') + '</div>';
    if (m.support && m.support_url) h += '<a class="mza-sup" target="_blank" rel="noopener" href="' + esc(m.support_url) + '">Ask Mobiz support on WhatsApp</a>';
    else if (m.support) h += '<div class="mza-src">Please contact Mobiz support for this.</div>';
    if (m.source === 'guide') h += '<div class="mza-src">From the help guide</div>';
    add('a', h);
  }
  function welcome() {
    log.innerHTML = '';
    add('a', md('Hi ' + @json(Auth::user()->name ?? '') + '! Ask me how to do something in Mobiz ERP, for example:'));
    var s = document.createElement('div'); s.className = 'mza-sugg';
    ['How do I create a user?', 'After adding a project, how do I create the schedule?', 'How do I record a customer receipt?', 'How do I clear a post-dated cheque?']
      .forEach(function (t) { var b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.onclick = function () { ask(t); }; s.appendChild(b); });
    log.appendChild(s);
  }
  function redraw() {
    if (!chat.length) { welcome(); return; }
    log.innerHTML = '';
    chat.forEach(function (m) { add('u', esc(m.q)); renderAnswer(m); });
  }

  var busy = false;
  function ask(text) {
    text = (text || '').trim(); if (!text || busy) return;
    busy = true; send.disabled = true; q.value = ''; autosize();
    var sug = log.querySelector('.mza-sugg'); if (sug) sug.remove();
    add('u', esc(text));
    var typing = document.createElement('div'); typing.className = 'mza-typing'; typing.textContent = 'Looking it up...'; log.appendChild(typing); log.scrollTop = log.scrollHeight;
    fetch(URL_ASK, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN },
      body: JSON.stringify({ q: text, page: location.pathname, history: chat.slice(-3).map(function (m) { return { q: m.q, a: m.a }; }) })
    }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, j: j, status: r.status }; }); })
      .then(function (x) {
        typing.remove();
        if (!x.ok) {
          var msg = x.j.message || (x.j.errors ? Object.values(x.j.errors)[0][0] : 'The assistant could not answer (error ' + x.status + ').');
          add('a', esc(msg), 'err'); return;
        }
        var m = { q: text, a: x.j.answer, links: x.j.links || [], support: !!x.j.support, support_url: x.j.support_url, source: x.j.source };
        chat.push(m); save(); renderAnswer(m);
      })
      .catch(function (e) { typing.remove(); add('a', esc('The assistant could not be reached: ' + e.message), 'err'); })
      .then(function () { busy = false; send.disabled = false; q.focus(); });
  }

  function autosize() { q.style.height = '40px'; q.style.height = Math.min(q.scrollHeight, 110) + 'px'; }
  q.addEventListener('input', autosize);
  q.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ask(q.value); } });
  form.addEventListener('submit', function (e) { e.preventDefault(); ask(q.value); });
  // (2026-12-09) docked tab: drag up / down (remembered), faded while the page scrolls
  var POS = 'mza_btn_y';
  function setY(y) { y = Math.max(16, Math.min(window.innerHeight - 70, y)); document.documentElement.style.setProperty('--mza-y', y + 'px'); return y; }
  try { var sy = parseInt(localStorage.getItem(POS), 10); if (sy) setY(sy); } catch (e) {}
  var drag = null, moved = false;
  btn.addEventListener('pointerdown', function (e) { drag = { y0: e.clientY, b0: parseInt(getComputedStyle(btn).bottom, 10) || 120 }; moved = false; });
  window.addEventListener('pointermove', function (e) {
    if (!drag) return;
    var dy = e.clientY - drag.y0;
    if (!moved && Math.abs(dy) < 6) return;
    if (!moved) { moved = true; btn.classList.add('dragging'); try { btn.setPointerCapture(e.pointerId); } catch (x) {} }
    setY(drag.b0 - dy);
  });
  window.addEventListener('pointerup', function () {
    if (drag && moved) { try { localStorage.setItem(POS, String(parseInt(getComputedStyle(btn).bottom, 10))); } catch (e) {} }
    drag = null; btn.classList.remove('dragging');
  });
  var st = null;
  window.addEventListener('scroll', function () { btn.classList.add('scrolling'); clearTimeout(st); st = setTimeout(function () { btn.classList.remove('scrolling'); }, 600); }, { passive: true });
  btn.addEventListener('click', function (e) {
    if (moved) { moved = false; e.preventDefault(); return; }   // it was a drag, not a click
    var on = panel.classList.toggle('on');
    btn.classList.toggle('open', on);
    if (on) { if (!log.children.length) redraw(); setTimeout(function () { q.focus(); }, 50); }
  });
  document.getElementById('mzaClose').onclick = function () { panel.classList.remove('on'); btn.classList.remove('open'); };
  document.getElementById('mzaClear').onclick = function () { chat = []; save(); welcome(); q.focus(); };
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { panel.classList.remove('on'); btn.classList.remove('open'); } });
})();
</script>
