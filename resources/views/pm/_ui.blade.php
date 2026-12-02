{{-- Project management — shared styles, helpers and the deliverable drawer.
     Include once per page: @include('pm._ui', ['users' => $users ?? collect()]) --}}
@include('partials.mz-style')
<style>
  .pm { --pm-r:14px; }
  /* drawer, modals and toasts sit outside .mz — give them the same tokens */
  .pm-dr, .pm-md, .pm-toasts { --ink:#111827; --muted:var(--mz-muted); --line:#e8eaf0; --soft:#f6f7fb; --accent:var(--mz-accent);
        --good:#12805c; --good-soft:#e6f6ef; --bad:#c2362f; --bad-soft:#fdecec; --amber:#a86b0f; --amber-soft:#fff4dd; --pm-r:14px;
        font-variant-numeric:tabular-nums; }
  .pm-dr *, .pm-dr *::before, .pm-dr *::after, .pm-md *, .pm-md *::before, .pm-md *::after { box-sizing:border-box; }
  .pm-dr a, .pm-md a { text-decoration:none; color:var(--accent); }
  .pm-nav { display:flex; gap:4px; flex-wrap:wrap; margin:-4px 0 14px; }
  .pm-nav a { padding:8px 14px; border-radius:10px; font-weight:600; font-size:.84rem; color:#475569; text-decoration:none; border:1px solid transparent; }
  .pm-nav a:hover { background:#fff; border-color:var(--line); }
  .pm-nav a.on { background:#fff; color:var(--accent); border-color:#dcdff8; box-shadow:0 1px 2px rgba(15,23,42,.05); }
  .pm-chip { display:inline-flex; align-items:center; gap:5px; padding:2px 9px; border-radius:99px; font-size:.72rem; font-weight:700; white-space:nowrap;
             background:color-mix(in srgb, var(--c, #4f46e5) 13%, transparent); color:var(--c, #4f46e5); }
  .pm-chip.k-work { --c:#475569; } .pm-chip.k-internal_review { --c:#7c3aed; } .pm-chip.k-client_approval { --c:#d97706; }
  .pm-chip.k-shoot { --c:#e11d48; } .pm-chip.k-upload { --c:#0891b2; } .pm-chip.k-done { --c:#059669; }
  .pm-tag { display:inline-flex; align-items:center; gap:4px; font-size:.72rem; font-weight:600; padding:1px 8px; border-radius:99px; background:var(--soft); color:#64748b; white-space:nowrap; }
  .pm-tag.bad { background:var(--bad-soft); color:var(--bad); } .pm-tag.warn { background:var(--amber-soft); color:var(--amber); } .pm-tag.ok { background:var(--good-soft); color:var(--good); }
  .pm-av { width:24px; height:24px; border-radius:50%; display:inline-grid; place-items:center; font-size:.62rem; font-weight:700; color:#fff; flex:none; }
  .pm-bar { height:7px; border-radius:9px; background:var(--soft); overflow:hidden; }
  .pm-bar i { display:block; height:100%; border-radius:9px; background:var(--good); }
  .pm-btn { height:34px; padding:0 14px; border-radius:9px; font-weight:600; font-size:.82rem; display:inline-flex; align-items:center; gap:5px; cursor:pointer;
            border:1px solid #e3e7ef; background:#fff; color:#334155 !important; text-decoration:none; white-space:nowrap; }
  .pm-btn:hover { border-color:#c9cfe0; }
  .pm-btn.pri { border-color:var(--accent); background:var(--accent); color:#fff !important; }
  .pm-btn.ok { border-color:var(--good); background:var(--good); color:#fff !important; }
  .pm-btn.warn { border-color:#e3a33a; background:#fff; color:var(--amber) !important; }
  .pm-btn.bad { border-color:#f1c9c6; color:var(--bad) !important; }
  .pm-btn.sm { height:28px; padding:0 10px; font-size:.76rem; }
  .pm-btn:disabled { opacity:.55; cursor:wait; }
  .pm .fc, .pm-dr .fc, .pm-md .fc { width:100%; height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 10px; font-size:.84rem; background:#fff; color:var(--ink); }
  .pm textarea.fc, .pm-dr textarea.fc, .pm-md textarea.fc { height:auto; padding:8px 10px; resize:vertical; }
  .pm .fc:focus, .pm-dr .fc:focus, .pm-md .fc:focus { border-color:var(--accent); outline:none; box-shadow:var(--mz-focus-ring); }
  .pm-lbl { display:block; font-size:.64rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
  .pm-empty { color:var(--muted); text-align:center; padding:24px 10px; font-size:.86rem; }
  /* board */
  .pm-board { display:flex; gap:12px; overflow-x:auto; padding:4px 2px 10px; align-items:flex-start; }
  .pm-col { flex:0 0 264px; background:var(--soft); border-radius:var(--pm-r); padding:10px; max-height:72vh; display:flex; flex-direction:column; border:2px dashed transparent; }
  .pm-col.over { border-color:var(--accent); }
  /* (2026-11-19) a narrow column when it has nothing in it, and arrows when the board is wider than the screen
     (iPad / phone hide the scrollbar, so the columns on the right looked cut off) */
  .pm-col.empty { flex-basis:150px; }
  .pm-bwrap { position:relative; }
  .pm-bwrap .pm-arr { position:absolute; top:40%; z-index:3; width:38px; height:38px; border-radius:50%; border:1px solid var(--line); background:#fff;
    box-shadow:0 6px 18px rgba(15,23,42,.18); font-size:22px; line-height:1; color:var(--accent); cursor:pointer; display:none; align-items:center; justify-content:center; }
  .pm-bwrap .pm-arr.l { left:-6px; } .pm-bwrap .pm-arr.r { right:-6px; }
  .pm-bwrap.can-l .pm-arr.l, .pm-bwrap.can-r .pm-arr.r { display:inline-flex; }
  .pm-bwrap.can-r::after { content:''; position:absolute; top:0; right:0; bottom:10px; width:36px; pointer-events:none; background:linear-gradient(90deg, transparent, var(--pm-bg, #f4f5fa)); }
  .pm-board { scrollbar-width:thin; scroll-behavior:smooth; }
  .pm-board::-webkit-scrollbar { height:8px; } .pm-board::-webkit-scrollbar-thumb { background:#c7cbe0; border-radius:8px; }
  .pm-col-h { display:flex; justify-content:space-between; align-items:center; gap:6px; padding:2px 4px 10px; font-weight:700; font-size:.82rem; }
  .pm-col-b { display:flex; flex-direction:column; gap:8px; overflow:auto; min-height:50px; }
  .pm-card { background:#fff; border:1px solid var(--line); border-left:3px solid var(--c, #4f46e5); border-radius:11px; padding:9px 11px; cursor:pointer;
             box-shadow:0 1px 2px rgba(15,23,42,.04); transition:transform .12s, box-shadow .15s; }
  .pm-card:hover { transform:translateY(-1px); box-shadow:0 6px 16px rgba(15,23,42,.08); }
  .pm-card.drag { opacity:.45; }
  .pm-card .pm-ct { font-weight:650; font-size:.84rem; line-height:1.3; }
  .pm-card .pm-cm { display:flex; flex-wrap:wrap; gap:4px; align-items:center; margin-top:7px; }
  /* drawer */
  .pm-ov { position:fixed; inset:0; background:rgba(15,23,42,.38); backdrop-filter:blur(2px); z-index:1050; opacity:0; pointer-events:none; transition:opacity .2s; }
  .pm-ov.show { opacity:1; pointer-events:auto; }
  .pm-dr { position:fixed; top:0; right:0; height:100vh; width:min(620px, 100vw); background:#fff; z-index:1060; box-shadow:-20px 0 50px rgba(15,23,42,.18);
           transform:translateX(100%); transition:transform .25s ease; display:flex; flex-direction:column; color:var(--ink); font-size:.86rem; }
  .pm-dr.show { transform:none; }
  .pm-dr-h { padding:16px 20px 12px; border-bottom:1px solid var(--line); }
  .pm-dr-b { padding:14px 20px 20px; overflow:auto; flex:1; }
  .pm-x { border:0; background:var(--soft); border-radius:9px; width:32px; height:32px; cursor:pointer; font-size:1.1rem; color:#475569; }
  .pm-steps { display:flex; gap:3px; margin:12px 0 4px; }
  .pm-steps span { flex:1; height:6px; border-radius:9px; background:var(--soft); position:relative; }
  .pm-steps span.done { background:color-mix(in srgb, var(--good) 55%, transparent); }
  .pm-steps span.cur { background:var(--accent); }
  .pm-steps-l { display:flex; justify-content:space-between; font-size:.72rem; color:var(--muted); }
  .pm-act { background:var(--soft); border-radius:12px; padding:12px; margin:12px 0; }
  .pm-act .row1 { display:flex; flex-wrap:wrap; gap:6px; align-items:center; }
  .pm-grid2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
  @media (max-width:560px) { .pm-grid2 { grid-template-columns:1fr; } }
  .pm-tabs { display:flex; gap:2px; border-bottom:1px solid var(--line); margin:16px 0 10px; }
  .pm-tabs button { border:0; background:none; padding:8px 10px; font-weight:600; font-size:.8rem; color:var(--muted); border-bottom:2px solid transparent; margin-bottom:-1px; cursor:pointer; }
  .pm-tabs button.on { color:var(--accent); border-bottom-color:var(--accent); }
  .pm-feed { display:flex; flex-direction:column; gap:8px; }
  .pm-fi { border:1px solid var(--line); border-radius:10px; padding:8px 10px; }
  .pm-fi.client { border-color:#f3d9a8; background:#fffaf0; }
  .pm-fi .pm-fh { display:flex; justify-content:space-between; gap:8px; font-size:.74rem; color:var(--muted); }
  .pm-fi .pm-fb { margin-top:3px; white-space:pre-line; }
  .pm-copy { display:flex; gap:6px; } .pm-copy input { font-family:ui-monospace, monospace; font-size:.76rem; }
  /* modal */
  .pm-md { position:fixed; inset:0; z-index:1070; display:grid; place-items:center; padding:16px; opacity:0; pointer-events:none; transition:opacity .2s; }
  .pm-md.show { opacity:1; pointer-events:auto; }
  .pm-md-bg { position:absolute; inset:0; background:rgba(15,23,42,.38); }
  .pm-md-c { position:relative; background:#fff; border-radius:16px; width:min(560px, 100%); max-height:90vh; overflow:auto; box-shadow:0 30px 80px rgba(15,23,42,.3); }
  .pm-md-h { display:flex; justify-content:space-between; align-items:center; padding:14px 18px; border-bottom:1px solid var(--line); font-weight:700; }
  .pm-md-b { padding:16px 18px; display:grid; gap:12px; }
  .pm-md-f { display:flex; justify-content:flex-end; gap:8px; padding:12px 18px; border-top:1px solid var(--line); }
  .pm-toasts { position:fixed; bottom:20px; right:20px; z-index:1100; display:flex; flex-direction:column; gap:8px; }
  .pm-toast { background:#0f172a; color:#fff; padding:10px 14px; border-radius:11px; font-weight:500; font-size:.84rem; box-shadow:0 12px 30px rgba(0,0,0,.25); max-width:420px; }
  .pm-toast.bad { background:#7f1d1d; } .pm-toast.ok { background:#064e3b; }
</style>

<div class="pm-toasts" id="pmToasts"></div>
<div class="pm-ov" id="pmOv"></div>
<aside class="pm-dr" id="pmDr" aria-hidden="true"></aside>

<script>
window.PM = (function () {
  const CSRF = {!! json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const USERS = {!! json_encode(($users ?? collect())->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const R = {
    data: {!! json_encode(route('pm.deliverables.data', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, update: {!! json_encode(route('pm.deliverables.update', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    action: {!! json_encode(route('pm.deliverables.action', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, comment: {!! json_encode(route('pm.deliverables.comment', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
    time: {!! json_encode(route('pm.deliverables.time', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, project: {!! json_encode(route('pm.projects.show', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
  };
  const KIND = { work: 'Work', internal_review: 'Internal review', client_approval: 'Client approval', shoot: 'Shoot', upload: 'Upload', done: 'Done' };
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const z = (n) => String(n).padStart(2, '0');
  const ymd = (d) => d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
  const TODAY = ymd(new Date());
  const fdate = (s) => { if (!s) return ''; const d = new Date(String(s).slice(0, 10) + 'T00:00:00'); return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }); };
  const fdt = (s) => { if (!s) return ''; const d = new Date(String(s).replace(' ', 'T')); return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }) + ' ' + z(d.getHours()) + ':' + z(d.getMinutes()); };
  const days = (s) => Math.round((new Date(String(s).slice(0, 10) + 'T00:00:00') - new Date(TODAY + 'T00:00:00')) / 864e5);
  const hue = (s) => { let h = 0; for (const c of String(s || '')) h = (h * 31 + c.charCodeAt(0)) % 360; return 'hsl(' + h + ' 60% 50%)'; };
  const av = (n) => n ? '<span class="pm-av" style="background:' + hue(n) + '" title="' + esc(n) + '">' + esc(String(n).split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase()) + '</span>' : '<span class="pm-tag">Unassigned</span>';

  async function post(url, body) {
    const res = await fetch(url, { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(body || {}) });
    let d = {}; try { d = await res.json(); } catch (e) {}
    if (!res.ok || d.success === false) throw new Error(d.message || (d.errors ? Object.values(d.errors)[0][0] : (res.status === 419 ? 'Session expired — refresh the page.' : 'Request failed (' + res.status + ')')));
    return d;
  }
  async function get(url) {
    const res = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!res.ok) throw new Error('Request failed (' + res.status + ')');
    return res.json();
  }
  function toast(msg, kind) {
    const t = document.createElement('div'); t.className = 'pm-toast ' + (kind || '');
    t.textContent = msg; document.getElementById('pmToasts').appendChild(t);
    setTimeout(() => { t.style.transition = 'opacity .3s'; t.style.opacity = 0; setTimeout(() => t.remove(), 300); }, kind === 'bad' ? 6000 : 3200);
  }
  // small badge set used on cards and lists
  function badges(r) {
    let h = '<span class="pm-chip k-' + esc(r.kind) + '">' + esc(r.stage || '') + '</span>';
    if (r.overdue) h += '<span class="pm-tag bad">due ' + fdate(r.due) + '</span>';
    else if (r.due && r.status === 'active') h += '<span class="pm-tag">due ' + fdate(r.due) + '</span>';
    if (r.waiting_client_since) h += '<span class="pm-tag warn">client ' + Math.max(0, -days(r.waiting_client_since)) + 'd</span>';
    if (r.sla_late && !r.waiting_client_since) h += '<span class="pm-tag warn">' + r.days_in_stage + 'd in stage</span>';
    if (r.revisions) h += '<span class="pm-tag">rev ' + r.revisions + '</span>';
    if (r.priority === 'high') h += '<span class="pm-tag bad">high</span>';
    return h;
  }

  /* ---------------- drawer ---------------- */
  const S = { id: null, data: null, tab: 'comments', onChange: null };
  const dr = () => document.getElementById('pmDr');
  async function open(id, onChange) {
    S.id = id; S.onChange = onChange || S.onChange;
    document.getElementById('pmOv').classList.add('show'); dr().classList.add('show'); dr().setAttribute('aria-hidden', 'false');
    dr().innerHTML = '<div class="pm-dr-b pm-empty">Loading…</div>';
    try { S.data = await get(R.data.replace('__ID__', id)); render(); }
    catch (e) { dr().innerHTML = '<div class="pm-dr-b pm-empty">' + esc(e.message) + '</div>'; }
  }
  function close() {
    S.id = null; document.getElementById('pmOv').classList.remove('show'); dr().classList.remove('show'); dr().setAttribute('aria-hidden', 'true');
  }
  async function refresh(row) {
    if (row && S.onChange) S.onChange(row);
    if (S.id) { S.data = await get(R.data.replace('__ID__', S.id)); render(); }
  }

  function actionBox(r, D) {
    const next = D.stages.find(s => s.seq > r.seq);
    const k = r.kind, d = D.detail;
    if (r.status === 'cancelled') return '<div class="pm-act"><b>Cancelled.</b> <button class="pm-btn sm" data-pm="reopen">Reopen</button></div>';
    if (k === 'done') return '<div class="pm-act"><span class="pm-tag ok">Done' + (d.completed_at ? ' · ' + fdate(d.completed_at) : '') + '</span> <button class="pm-btn sm" data-pm="reopen">Reopen</button></div>';
    let h = '<div class="pm-act"><div class="row1">';
    if (k === 'internal_review') {
      h += '<button class="pm-btn ok" data-pm="approve">✓ Approve' + (next ? ' → ' + esc(next.name) : '') + '</button><button class="pm-btn warn" data-pm="reject-open">Request changes</button>';
    } else if (k === 'client_approval') {
      const ch = d.approval_channel || 'both';
      if (ch !== 'whatsapp') h += '<button class="pm-btn pri" data-pm="send" data-ch="link">Send link</button>';
      if (ch !== 'link') h += '<button class="pm-btn pri" data-pm="send" data-ch="whatsapp">Send by WhatsApp</button>';
      h += '<button class="pm-btn ok sm" data-pm="approve" title="Client approved by phone / in person">Client approved</button><button class="pm-btn warn sm" data-pm="reject-open">Client wants changes</button>';
    } else {
      h += next ? '<button class="pm-btn pri" data-pm="advance">Done → ' + esc(next.name) + '</button>' : '';
    }
    h += '<span style="flex:1"></span><select class="fc" data-pm="move" style="width:auto;height:30px;font-size:.76rem"><option value="">Move to…</option>' +
      D.stages.map(s => '<option value="' + s.id + '"' + (s.id === r.stage_id ? ' disabled' : '') + '>' + esc(s.name) + '</option>').join('') + '</select>';
    h += '</div><div id="pmReject" hidden style="margin-top:10px"><textarea class="fc" rows="2" id="pmRejectNote" placeholder="What needs to change?"></textarea>' +
      '<div style="margin-top:6px;text-align:right"><button class="pm-btn warn sm" data-pm="reject">Send back for changes</button></div></div>' +
      '<div id="pmSent"></div></div>';
    return h;
  }

  function socialBox(r, D) {
    const posts = D.social || [];
    if (!posts.length && r.kind !== 'done') return '';
    const ic = (p) => '<i class="mdi mdi-' + (p === 'instagram' ? 'instagram' : 'facebook') + '" style="color:' + (p === 'instagram' ? '#d62976' : '#1877f2') + '"></i>';
    return '<div class="pm-act" style="background:#fff;border:1px solid var(--line)"><div style="display:flex;justify-content:space-between;align-items:center;gap:8px"><b style="font-size:.82rem">Social posts</b>' +
      '<a class="pm-btn sm ' + (r.kind === 'done' && !posts.length ? 'pri' : '') + '" href="' + esc(D.social_url) + '"><i class="mdi mdi-share-variant-outline"></i> ' + (posts.length ? 'Post again' : 'Schedule post') + '</a></div>' +
      posts.map(p => '<div style="margin-top:8px;font-size:.8rem;display:flex;flex-wrap:wrap;gap:8px;align-items:center"><span class="pm-tag">' + esc(p.status) + (p.at ? ' · ' + fdt(p.at) : '') + '</span>' +
        (p.targets || []).map(t => '<span>' + ic(t.platform) + ' ' + (t.permalink ? '<a href="' + esc(t.permalink) + '" target="_blank" rel="noopener">' + esc(t.status) + ' ↗</a>' : esc(t.status)) + (t.likes != null ? ' · ' + t.likes + ' ♥' : '') + '</span>').join('') + '</div>').join('') + '</div>';
  }

  function render() {
    const D = S.data, r = D.row, d = D.detail;
    const idx = D.stages.findIndex(s => s.id === r.stage_id);
    const opt = (v, l, cur) => '<option value="' + esc(v) + '"' + (String(cur ?? '') === String(v) ? ' selected' : '') + '>' + esc(l) + '</option>';
    const tab = (k, l) => '<button class="' + (S.tab === k ? 'on' : '') + '" data-pm="tab" data-v="' + k + '">' + l + '</button>';
    let body = '';
    if (S.tab === 'comments') {
      body = '<div class="pm-feed">' + (D.comments.length ? D.comments.map(c => '<div class="pm-fi' + (c.internal ? '' : ' client') + '"><div class="pm-fh"><b>' + esc(c.by) + '</b><span>' + (c.internal ? '' : 'visible to client · ') + fdt(c.at) + '</span></div><div class="pm-fb">' + esc(c.body) + '</div></div>').join('') : '<div class="pm-empty">No comments yet.</div>') + '</div>' +
        '<div style="margin-top:10px"><textarea class="fc" rows="2" id="pmCmt" placeholder="Write a comment…"></textarea><div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px">' +
        '<label style="font-size:.78rem;display:flex;gap:6px;align-items:center"><input type="checkbox" id="pmCmtClient"> Visible to the client</label><button class="pm-btn sm pri" data-pm="comment">Add comment</button></div></div>';
    } else if (S.tab === 'history') {
      const lab = { posted: 'Posted on social media', create: 'Created', move: 'Moved', approve: 'Approved', reject: 'Sent back', client_approve: 'Client approved', client_changes: 'Client asked for changes', sent: 'Sent to client', assign: 'Assigned', cancel: 'Cancelled', reopen: 'Reopened' };
      body = '<div class="pm-feed">' + D.log.map(l => '<div class="pm-fi' + (/client/.test(l.action) ? ' client' : '') + '"><div class="pm-fh"><b>' + esc(lab[l.action] || l.action) + (l.to ? ' → ' + esc(l.to) : '') + '</b><span>' + esc(l.by) + ' · ' + fdt(l.at) + '</span></div>' + (l.note ? '<div class="pm-fb">' + esc(l.note) + '</div>' : '') + '</div>').join('') + '</div>';
    } else if (S.tab === 'approvals') {
      body = D.approvals.length ? '<div class="pm-feed">' + D.approvals.map(a => '<div class="pm-fi' + (a.status === 'changes' ? ' client' : '') + '"><div class="pm-fh"><b>' + esc(a.stage || '') + ' · ' + esc(a.status) + '</b><span>' + esc(a.channel) + ' · sent ' + fdt(a.sent) + '</span></div>' +
        (a.responded ? '<div class="pm-fb">' + esc(a.by || '') + ' · ' + fdt(a.responded) + (a.note ? '\n' + esc(a.note) : '') + '</div>' : '') +
        (a.status === 'pending' ? '<div class="pm-copy" style="margin-top:6px"><input class="fc" readonly value="' + esc(a.url) + '"><button class="pm-btn sm" data-pm="copy" data-v="' + esc(a.url) + '">Copy</button></div>' : '') + '</div>').join('') + '</div>' : '<div class="pm-empty">Nothing sent to the client yet.</div>';
    } else {
      body = '<div class="pm-feed">' + (D.time.length ? D.time.map(t => '<div class="pm-fi"><div class="pm-fh"><b>' + esc(t.by) + ' · ' + (t.minutes / 60).toFixed(2) + ' h</b><span>' + fdate(t.date) + '</span></div>' + (t.note ? '<div class="pm-fb">' + esc(t.note) + '</div>' : '') + '</div>').join('') : '<div class="pm-empty">No time logged.</div>') + '</div>' +
        '<div class="pm-grid2" style="margin-top:10px"><div><span class="pm-lbl">Hours</span><input class="fc" id="pmTh" type="number" min="0.1" step="0.25" placeholder="e.g. 1.5"></div><div><span class="pm-lbl">Date</span><input class="fc" id="pmTd" type="date" value="' + TODAY + '"></div></div>' +
        '<div style="display:flex;gap:6px;margin-top:6px"><input class="fc" id="pmTn" placeholder="What was done (optional)"><button class="pm-btn sm pri" data-pm="time">Log</button></div>';
    }
    const isUrl = (s) => /^https?:\/\//i.test(s || '');
    dr().innerHTML =
      '<div class="pm-dr-h"><div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start">' +
        '<div style="min-width:0"><div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap"><span class="pm-chip" style="--c:' + esc(r.color) + '">' + esc(r.type) + '</span>' +
        '<a href="' + R.project.replace('__ID__', r.project_id) + '" style="font-size:.78rem;color:var(--muted)">' + esc(r.code + ' · ' + r.project) + '</a></div>' +
        '<input class="fc" data-f="title" value="' + esc(r.title) + '" style="font-size:1.05rem;font-weight:700;border-color:transparent;padding:0;height:34px;margin-top:4px"></div>' +
        '<button class="pm-x" data-pm="close">×</button></div>' +
        '<div class="pm-steps">' + D.stages.map((s, i) => '<span class="' + (i < idx || r.kind === 'done' ? 'done' : i === idx ? 'cur' : '') + '" title="' + esc(s.name) + '"></span>').join('') + '</div>' +
        '<div class="pm-steps-l"><span>Stage ' + (idx + 1) + ' of ' + D.stages.length + ': <b style="color:var(--ink)">' + esc(r.stage) + '</b> · ' + esc(KIND[r.kind] || r.kind) + '</span><span>' + r.days_in_stage + ' day(s) in stage</span></div></div>' +
      '<div class="pm-dr-b">' + actionBox(r, D) + socialBox(r, D) +
        '<div class="pm-grid2">' +
          '<div><span class="pm-lbl">Assigned to</span><select class="fc" data-f="assignee_id">' + opt('', 'Unassigned', r.assignee_id) + USERS.map(u => opt(u.id, u.name, r.assignee_id)).join('') + '</select></div>' +
          '<div><span class="pm-lbl">Priority</span><select class="fc" data-f="priority">' + ['low', 'normal', 'high'].map(p => opt(p, p[0].toUpperCase() + p.slice(1), r.priority)).join('') + '</select></div>' +
          '<div><span class="pm-lbl">Due date</span><input class="fc" type="date" data-f="due_date" value="' + esc(r.due || '') + '"></div>' +
          '<div><span class="pm-lbl">Post date</span><input class="fc" type="date" data-f="post_date" value="' + esc(r.post_date || '') + '"></div>' +
          '<div><span class="pm-lbl">Platform</span><input class="fc" data-f="platform" value="' + esc(r.platform || '') + '" placeholder="Instagram, TikTok…" list="pmPlatforms"></div>' +
          '<div><span class="pm-lbl">Shoot</span><div style="padding-top:8px">' + (d.shoot ? esc(d.shoot.title) + ' · ' + fdate(d.shoot.date) + ' <span class="pm-tag">' + esc(d.shoot.status) + '</span>' : '<span class="pm-tag">not linked</span>') + '</div></div>' +
        '</div>' +
        '<div style="margin-top:10px"><span class="pm-lbl">Concept / script / caption</span><textarea class="fc" data-f="brief" rows="5" placeholder="The idea, the script or the caption — the client sees this on the approval page.">' + esc(d.brief || '') + '</textarea></div>' +
        '<div class="pm-grid2" style="margin-top:10px">' +
          '<div><span class="pm-lbl">Raw footage path</span><input class="fc" data-f="raw_path" value="' + esc(d.raw_path || '') + '" placeholder="' + esc(d.files_root || '\\\\server\\clients\\…') + '"></div>' +
          '<div><span class="pm-lbl">Final file path</span><input class="fc" data-f="final_path" value="' + esc(d.final_path || '') + '" placeholder="path on your server"></div>' +
        '</div>' +
        '<div style="margin-top:10px"><span class="pm-lbl">Review link for the client ' + (isUrl(d.preview_url) ? '<a href="' + esc(d.preview_url) + '" target="_blank" rel="noopener">open ↗</a>' : '') + '</span><input class="fc" data-f="preview_url" value="' + esc(d.preview_url || '') + '" placeholder="https://… (shared link from your server, Drive or unlisted YouTube)"></div>' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px"><span class="pm-tag">' + (r.revisions ? r.revisions + ' client revision(s) · ' : '') + (d.internal_rejects ? d.internal_rejects + ' internal · ' : '') + (D.time_total ? (D.time_total / 60).toFixed(1) + ' h logged' : 'no time logged') + '</span>' +
          '<span style="display:flex;gap:6px">' + (r.status === 'active' ? '<button class="pm-btn sm bad" data-pm="cancel">Cancel item</button>' : '') + '<button class="pm-btn sm pri" data-pm="save">Save details</button></span></div>' +
        '<div class="pm-tabs">' + tab('comments', 'Comments (' + D.comments.length + ')') + tab('history', 'History') + tab('approvals', 'Client approvals') + tab('time', 'Time') + '</div>' + body +
      '</div>' +
      '<datalist id="pmPlatforms"><option>Instagram</option><option>TikTok</option><option>Facebook</option><option>YouTube</option><option>LinkedIn</option><option>Snapchat</option><option>X</option></datalist>';
  }

  async function act(action, extra, btn) {
    if (btn) btn.disabled = true;
    try {
      const d = await post(R.action.replace('__ID__', S.id), Object.assign({ action }, extra || {}));
      await refresh(d.row);
      if (action === 'send') return d;
      toast('Saved', 'ok');
      return d;
    } catch (e) { toast(e.message, 'bad'); if (btn) btn.disabled = false; }
  }

  document.addEventListener('click', async (e) => {
    if (e.target.id === 'pmOv') return close();
    const t = e.target.closest('[data-pm]');
    if (!t || !dr().contains(t) || t.tagName === 'SELECT') return;
    const a = t.dataset.pm;
    if (a === 'close') return close();
    if (a === 'tab') { S.tab = t.dataset.v; return render(); }
    if (a === 'advance' || a === 'approve' || a === 'reopen') return act(a, {}, t);
    if (a === 'cancel') { if (confirm('Cancel this deliverable? It drops out of the month\'s count.')) return act('cancel', {}, t); return; }
    if (a === 'reject-open') { document.getElementById('pmReject').hidden = false; document.getElementById('pmRejectNote').focus(); return; }
    if (a === 'reject') return act('reject', { note: document.getElementById('pmRejectNote').value }, t);
    if (a === 'send') {
      t.disabled = true;
      try {
        const d = await post(R.action.replace('__ID__', S.id), { action: 'send_client', channel: t.dataset.ch });
        await refresh(d.row);
        const box = document.getElementById('pmSent');
        box.innerHTML = '<div style="margin-top:10px"><span class="pm-lbl">Approval link</span><div class="pm-copy"><input class="fc" readonly value="' + esc(d.url) + '"><button class="pm-btn sm" data-pm="copy" data-v="' + esc(d.url) + '">Copy</button></div>' +
          (t.dataset.ch === 'whatsapp' ? (d.sent ? '<div class="pm-tag ok" style="margin-top:6px">Sent on WhatsApp</div>' : (d.wa_link ? '<a class="pm-btn sm ok" style="margin-top:6px" target="_blank" rel="noopener" href="' + esc(d.wa_link) + '">Open WhatsApp with the message</a>' : '<div class="pm-tag bad" style="margin-top:6px">No client phone on the project</div>') + (d.wa_error && !d.sent ? '<div style="font-size:.74rem;color:var(--muted);margin-top:4px">' + esc(d.wa_error) + '</div>' : '')) : '') + '</div>';
        toast('Approval request created', 'ok');
      } catch (er) { toast(er.message, 'bad'); t.disabled = false; }
      return;
    }
    if (a === 'copy') { try { await navigator.clipboard.writeText(t.dataset.v); toast('Link copied', 'ok'); } catch (er) { prompt('Copy the link:', t.dataset.v); } return; }
    if (a === 'save') {
      const body = {}; dr().querySelectorAll('[data-f]').forEach(f => { body[f.dataset.f] = f.value === '' ? null : f.value; });
      if (!body.title) return toast('The title can\'t be empty.', 'bad');
      t.disabled = true;
      try { const d = await post(R.update.replace('__ID__', S.id), body); await refresh(d.row); toast('Details saved', 'ok'); } catch (er) { toast(er.message, 'bad'); t.disabled = false; }
      return;
    }
    if (a === 'comment') {
      const body = document.getElementById('pmCmt').value.trim(); if (!body) return;
      t.disabled = true;
      try { await post(R.comment.replace('__ID__', S.id), { body, internal: !document.getElementById('pmCmtClient').checked }); await refresh(); } catch (er) { toast(er.message, 'bad'); t.disabled = false; }
      return;
    }
    if (a === 'time') {
      const h = parseFloat(document.getElementById('pmTh').value); if (!(h > 0)) return toast('Enter the hours.', 'bad');
      t.disabled = true;
      try { await post(R.time.replace('__ID__', S.id), { minutes: Math.round(h * 60), log_date: document.getElementById('pmTd').value, note: document.getElementById('pmTn').value || null }); await refresh(); toast('Time logged', 'ok'); } catch (er) { toast(er.message, 'bad'); t.disabled = false; }
    }
  });
  document.addEventListener('change', (e) => {
    const t = e.target;
    if (t.dataset && t.dataset.pm === 'move' && t.value && dr().contains(t)) act('move', { stage_id: +t.value }, t);
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && S.id) close(); });

  return { post, get, toast, esc, fdate, fdt, days, av, badges, open, close, TODAY, KIND, USERS };
})();
</script>
