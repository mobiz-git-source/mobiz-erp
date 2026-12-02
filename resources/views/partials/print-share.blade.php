{{-- (2026-11-17) Email / WhatsApp buttons for a print page's top bar.
     Use inside the bar: @include('partials.print-share', ['shareDoc' => 'credit-note', 'shareId' => $record->id])
     The document types are listed in MobizErpController::printShare_docs().
     (2026-11-18) a report (e.g. statement of account): pass shareInfoUrl, shareMailUrl and shareParams (the report's
     inputs); both are then POSTed with those inputs. --}}
<button class="c" type="button" id="psMailBtn"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" style="vertical-align:-2px;margin-right:5px"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Email</button>
<span class="ps-wa"><button class="c" type="button" id="psWaBtn"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="vertical-align:-2px;margin-right:5px"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>WhatsApp <span style="opacity:.7">&#9662;</span></button>
  <span class="ps-wamenu" id="psWaMenu">
    <button type="button" data-wa="app"><b>WhatsApp app</b><small>Opens the WhatsApp installed on this computer</small></button>
    <button type="button" data-wa="copy"><b>Copy message</b><small>Then paste it in the WhatsApp Web tab you already have open</small></button>
    <button type="button" data-wa="web"><b>WhatsApp Web (new tab)</b><small>Opens WhatsApp Web with the message ready</small></button>
  </span>
</span>

<style>
  .ps-back { position:fixed; inset:0; background:rgba(17,24,39,.45); display:none; align-items:flex-start; justify-content:center; z-index:50; padding:60px 14px; }
  .ps-back.on { display:flex; }
  .ps-box { width:min(560px,100%); background:#fff; border-radius:14px; box-shadow:0 24px 60px rgba(17,24,39,.3); overflow:hidden; font:13px/1.45 'Segoe UI',Arial,sans-serif; color:#1f2937; text-align:left; }
  .ps-box h3 { margin:0; padding:14px 18px; background:#4f46e5; color:#fff; font-size:15px; font-weight:800; display:flex; justify-content:space-between; align-items:center; }
  .ps-box h3 button { background:none; border:0; color:#fff; font-size:20px; cursor:pointer; padding:0 4px; }
  .ps-body { padding:16px 18px; }
  .ps-body label { display:block; font-size:10.5px; font-weight:800; color:#6b7280; text-transform:uppercase; letter-spacing:.05em; margin:10px 0 4px; }
  .ps-body label:first-child { margin-top:0; }
  .ps-body input, .ps-body textarea { width:100%; border:1px solid #d9dce8; border-radius:8px; padding:8px 10px; font:13px 'Segoe UI',Arial,sans-serif; }
  .ps-body textarea { min-height:150px; resize:vertical; }
  .ps-body input:focus, .ps-body textarea:focus { outline:none; border-color:#4f46e5; box-shadow:var(--mz-focus-ring); }
  .ps-hint { font-size:11px; color:#6b7280; margin-top:4px; }
  .ps-msg { display:none; margin-top:12px; padding:9px 12px; border-radius:8px; font-weight:600; }
  .ps-msg.ok { display:block; background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }
  .ps-msg.bad { display:block; background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
  .ps-foot { display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; border-top:1px solid #eef0f5; background:#fafbfd; }
  .ps-foot button { border:0; border-radius:8px; padding:8px 18px; font:700 13px 'Segoe UI',Arial,sans-serif; cursor:pointer; }
  .ps-foot .go { background:#4f46e5; color:#fff; } .ps-foot .go:disabled { opacity:.6; cursor:default; }
  .ps-foot .no { background:#fff; color:#374151; border:1px solid #d9dce8; }
  .ps-wa { position:relative; display:inline-block; }
  .ps-wamenu { display:none; position:absolute; top:calc(100% + 6px); left:50%; transform:translateX(-50%); z-index:60; width:270px; background:#fff; border-radius:12px; box-shadow:0 18px 44px rgba(17,24,39,.28); padding:6px; text-align:left; }
  .ps-wamenu.on { display:block; }
  .ps-wamenu button { display:block; width:100%; text-align:left; background:#fff !important; color:#111827 !important; border-radius:8px !important; padding:9px 12px !important; }
  .ps-wamenu button:hover, .ps-wamenu button.last { background:#ecfdf5 !important; }
  .ps-wamenu b { display:block; font-size:13px; } .ps-wamenu small { display:block; font-weight:500; color:#6b7280; font-size:11px; margin-top:1px; }
  @media print { .ps-back, .ps-wamenu { display:none !important; } }
</style>

<div class="ps-back" id="psMail">
  <form class="ps-box" id="psMailForm">
    <h3>Email this document <button type="button" data-ps-close>&times;</button></h3>
    <div class="ps-body">
      <label for="psTo">To</label>
      <input id="psTo" name="to" placeholder="name@company.com" autocomplete="email">
      <div class="ps-hint" id="psToHint"></div>
      <label for="psCc">Cc</label>
      <input id="psCc" name="cc" placeholder="optional, separate several with commas">
      <label for="psSubject">Subject</label>
      <input id="psSubject" name="subject">
      <label for="psMessage">Message</label>
      <textarea id="psMessage" name="message"></textarea>
      <div class="ps-hint">The email has a "View / print" button that opens the document (the link works for 30 days).</div>
      <div class="ps-msg" id="psMailMsg"></div>
    </div>
    <div class="ps-foot"><button type="button" class="no" data-ps-close>Close</button><button type="submit" class="go" id="psSend">Send email</button></div>
  </form>
</div>

<script>
(function () {
  var INFO = @json($shareInfoUrl ?? route('print-share.info', [$shareDoc, $shareId]));
  var MAIL = @json($shareMailUrl ?? route('print-share.mail', [$shareDoc, $shareId]));
  var PARAMS = @json($shareParams ?? null);   // report inputs (POSTed), or null for a single document
  var TOKEN = @json(csrf_token());
  var info = null;
  function load() {
    if (info) return Promise.resolve(info);
    var opt = { credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
    if (PARAMS) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.headers['X-CSRF-TOKEN'] = TOKEN; opt.body = JSON.stringify(PARAMS); }
    return fetch(INFO, opt)
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || ('Error ' + r.status)); return j; }); })
      .then(function (j) { info = j; return j; });
  }
  var box = document.getElementById('psMail'), msg = document.getElementById('psMailMsg');
  function say(t, ok) { msg.className = 'ps-msg ' + (ok ? 'ok' : 'bad'); msg.textContent = t; }
  document.querySelectorAll('[data-ps-close]').forEach(function (b) { b.onclick = function () { box.classList.remove('on'); }; });

  document.getElementById('psMailBtn').onclick = function () {
    var btn = this; btn.disabled = true;
    load().then(function (j) {
      document.getElementById('psTo').value = j.email || '';
      document.getElementById('psToHint').textContent = j.email ? '' : 'No email saved for ' + (j.party || 'this party') + '. Type the address.';
      document.getElementById('psCc').value = '';
      document.getElementById('psSubject').value = j.subject;
      document.getElementById('psMessage').value = j.mailText;
      msg.className = 'ps-msg'; document.getElementById('psSend').disabled = false;
      box.classList.add('on');
      setTimeout(function () { document.getElementById(j.email ? 'psSubject' : 'psTo').focus(); }, 30);
    }).catch(function (e) { alert(e.message); }).then(function () { btn.disabled = false; });
  };

  document.getElementById('psMailForm').onsubmit = function (e) {
    e.preventDefault();
    var send = document.getElementById('psSend'); send.disabled = true; send.textContent = 'Sending...';
    var fd = new FormData(this);
    if (PARAMS) Object.keys(PARAMS).forEach(function (k) { var v = PARAMS[k]; if (v !== null && typeof v !== 'object') fd.append(k, v); });
    fetch(MAIL, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': TOKEN }, body: fd })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (x) {
        if (x.ok) { say(x.j.message, true); setTimeout(function () { box.classList.remove('on'); }, 1800); }
        else {
          var t = x.j.message || 'The email was not sent.';
          if (x.j.errors) t = Object.keys(x.j.errors).map(function (k) { return x.j.errors[k][0]; }).join(' ');
          say(t, false); send.disabled = false;
        }
      })
      .catch(function (e) { say('The email was not sent: ' + e.message, false); send.disabled = false; })
      .then(function () { send.textContent = 'Send email'; });
  };

  // WhatsApp: the app (whatsapp:// opens the installed WhatsApp, no new page) or WhatsApp Web in ONE named tab
  // that is reused for every send. The link is fetched when the page opens, so the click opens WhatsApp at once.
  var waMenu = document.getElementById('psWaMenu');
  // a web page cannot switch to or type into a tab the user opened, so "Copy message" puts the text and link
  // on the clipboard: open the chat in your WhatsApp Web tab and paste (Ctrl+V)
  function flash(t) {
    var n = document.createElement('div');
    n.textContent = t;
    n.style.cssText = 'position:fixed;left:50%;top:64px;transform:translateX(-50%);z-index:70;background:#064e3b;color:#fff;padding:10px 16px;border-radius:10px;font:600 13px Segoe UI,Arial,sans-serif;box-shadow:0 12px 30px rgba(0,0,0,.25)';
    document.body.appendChild(n); setTimeout(function () { n.remove(); }, 3500);
  }
  function copyText(t) {
    var done = function () { flash('Message copied. Open the chat in WhatsApp and press Ctrl+V.'); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(t).then(done, function () { fallback(); }); }
    else fallback();
    function fallback() {
      var ta = document.createElement('textarea'); ta.value = t; ta.style.position = 'fixed'; ta.style.opacity = '0';
      document.body.appendChild(ta); ta.select();
      try { document.execCommand('copy'); done(); } catch (e) { alert('Could not copy. Select and copy this text:\n\n' + t); }
      ta.remove();
    }
  }
  try { var lastWa = localStorage.getItem('mz_wa_mode'); if (lastWa) { var lb = waMenu.querySelector('[data-wa="' + lastWa + '"]'); if (lb) lb.classList.add('last'); } } catch (e) {}
  load().catch(function () {});
  document.getElementById('psWaBtn').onclick = function (e) { e.stopPropagation(); waMenu.classList.toggle('on'); };
  document.addEventListener('click', function () { waMenu.classList.remove('on'); });
  waMenu.querySelectorAll('[data-wa]').forEach(function (b) {
    b.onclick = function (e) {
      e.stopPropagation(); waMenu.classList.remove('on');
      var mode = b.getAttribute('data-wa');
      try { localStorage.setItem('mz_wa_mode', mode); } catch (x) {}
      waMenu.querySelectorAll('[data-wa]').forEach(function (o) { o.classList.toggle('last', o === b); });
      var go = function (j) {
        var q = (j.phone ? 'phone=' + j.phone + '&' : '') + 'text=' + encodeURIComponent(j.text);
        if (mode === 'app') location.href = 'whatsapp://send?' + q;
        else if (mode === 'copy') copyText(j.text);
        else window.open('https://web.whatsapp.com/send?' + q, 'mzWhatsAppWeb');
      };
      if (info) go(info); else load().then(go).catch(function (x) { alert(x.message); });
    };
  });
})();
</script>
