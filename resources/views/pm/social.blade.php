@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => collect()])
@php $m = \Carbon\Carbon::parse($month); $J = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT; @endphp
<style>
  .so-tabs { display:inline-flex; background:#fff; border:1px solid var(--line); border-radius:11px; padding:3px; margin-bottom:12px; }
  .so-tabs button { border:0; background:none; padding:6px 14px; border-radius:8px; font-weight:600; font-size:.82rem; color:var(--muted); cursor:pointer; }
  .so-tabs button.on { background:var(--accent); color:#fff; }
  .so-cal { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); gap:6px; }
  .so-wd { font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--muted); text-align:center; }
  .so-day { background:#fff; border:1px solid var(--line); border-radius:10px; min-height:108px; padding:6px; display:flex; flex-direction:column; gap:4px; }
  .so-day.out { background:transparent; opacity:.5; } .so-day.today { border-color:var(--accent); box-shadow:0 0 0 2px #e0e3ff; }
  .so-dn { font-size:.72rem; font-weight:700; color:var(--muted); display:flex; justify-content:space-between; }
  .so-dn button { border:0; background:none; color:var(--muted); cursor:pointer; padding:0 2px; font-size:.9rem; line-height:1; opacity:0; }
  .so-day:hover .so-dn button { opacity:1; }
  .so-ev { display:flex; gap:5px; align-items:center; font-size:.72rem; font-weight:600; padding:4px 6px; border-radius:7px; cursor:pointer; overflow:hidden;
           background:var(--soft); color:#334155; border-left:3px solid var(--sc, #94a3b8); }
  .so-ev span.c { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .st-scheduled { --sc:#4f46e5; } .st-published { --sc:#059669; } .st-failed { --sc:#dc2626; } .st-partly { --sc:#d97706; }
  .st-publishing { --sc:#0891b2; } .st-draft { --sc:#94a3b8; } .st-cancelled { --sc:#cbd5e1; }
  .so-pi { font-size:.95rem; line-height:1; } .so-pi.facebook { color:#1877f2; } .so-pi.instagram { color:#d62976; }
  .so-st { display:inline-flex; align-items:center; gap:4px; font-size:.72rem; font-weight:700; padding:2px 8px; border-radius:99px; background:color-mix(in srgb, var(--sc) 13%, transparent); color:var(--sc); white-space:nowrap; }
  .so-acc { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:10px; padding:12px 16px; }
  .so-ac { display:flex; gap:10px; align-items:center; border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:#fff; }
  .so-ac img, .so-ac .ph { width:38px; height:38px; border-radius:50%; object-fit:cover; background:var(--soft); display:grid; place-items:center; flex:none; }
  .so-ac .nm { font-weight:650; font-size:.84rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .so-ac .sb { font-size:.74rem; color:var(--muted); }
  .so-pick { display:flex; flex-wrap:wrap; gap:6px; }
  .so-pick label { display:flex; gap:6px; align-items:center; border:1px solid var(--line); border-radius:99px; padding:5px 11px; font-size:.8rem; cursor:pointer; background:#fff; }
  .so-pick label.on { border-color:var(--accent); background:#eef0ff; }
  .so-pick input { width:14px; height:14px; }
  .so-types { display:flex; flex-wrap:wrap; gap:4px; }
  .so-types button { border:1px solid var(--line); background:#fff; border-radius:9px; padding:6px 12px; font-size:.8rem; font-weight:600; cursor:pointer; color:#475569; }
  .so-types button.on { background:var(--accent); color:#fff; border-color:var(--accent); }
  .so-drop { display:block; border:2px dashed #c9cfe0; border-radius:12px; padding:16px; text-align:center; color:var(--muted); font-size:.82rem; cursor:pointer; }
  .so-drop.over { border-color:var(--accent); background:#eef0ff; }
  .so-thumbs { display:flex; flex-wrap:wrap; gap:8px; margin-top:8px; }
  .so-th { position:relative; width:92px; height:92px; border-radius:10px; overflow:hidden; background:var(--soft); display:grid; place-items:center; font-size:.68rem; color:var(--muted); text-align:center; padding:4px; }
  .so-th img, .so-th video { width:100%; height:100%; object-fit:cover; position:absolute; inset:0; }
  .so-th button { position:absolute; top:3px; right:3px; width:22px; height:22px; border-radius:50%; border:0; background:rgba(15,23,42,.7); color:#fff; cursor:pointer; z-index:2; }
  .so-cnt { font-size:.72rem; color:var(--muted); text-align:right; } .so-cnt.bad { color:var(--bad); font-weight:700; }
  .so-tg { display:flex; gap:10px; align-items:flex-start; border:1px solid var(--line); border-radius:12px; padding:10px 12px; }
  .so-prog { height:6px; border-radius:9px; background:var(--soft); overflow:hidden; } .so-prog i { display:block; height:100%; background:var(--accent); width:0; transition:width .2s; }
  .mz-kpi.bad b { color:var(--bad); }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>Social publishing · {{ $m->format('F Y') }}</h1><p>Schedule and publish to clients' Facebook Pages and Instagram accounts, and track what went out</p></div>
        <div class="mz-right">
          <button class="mz-hb solid" type="button" id="soNew"><i class="mdi mdi-plus"></i> New post</button>
          @include('partials.back-link', ['url' => route('pm.dashboard')])
        </div>
      </div>
      @include('pm._nav')
      @if($msg = Session::get('success'))<div class="mz-alert ok">{{ $msg }}</div>@endif
      @if($msg = Session::get('error'))<div class="mz-alert err">{{ $msg }}</div>@endif

      <div class="mz-kpis">
        <div class="mz-kpi"><span>Scheduled</span><b>{{ $kpi['scheduled'] }}</b><small>posts waiting to go out</small></div>
        <div class="mz-kpi good"><span>Published this month</span><b>{{ $kpi['published'] }}</b><small>across all accounts</small></div>
        @if($kpi['failed'])<div class="mz-kpi bad"><span>Failed</span><b>{{ $kpi['failed'] }}</b><small>need a retry or a fix</small></div>@endif
        @if($kpi['engagement'])<div class="mz-kpi"><span>Engagement</span><b>{{ number_format($kpi['engagement']) }}</b><small>likes + comments + shares this month</small></div>@endif
        <div class="mz-kpi {{ $kpi['account_errors'] ? 'bad' : '' }}"><span>Connected accounts</span><b>{{ $kpi['accounts'] }}</b><small>{{ $kpi['account_errors'] ? $kpi['account_errors'] . ' need reconnecting' : 'Facebook + Instagram' }}</small></div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between">
        <div class="so-tabs" id="soTabs"><button data-v="calendar">Calendar</button><button data-v="list">List</button><button data-v="accounts">Accounts</button></div>
        <div style="display:flex;gap:6px" id="soMonthNav">
          <a class="pm-btn sm" href="{{ route('pm.social', ['month' => $m->copy()->subMonth()->format('Y-m')]) }}">‹ {{ $m->copy()->subMonth()->format('M') }}</a>
          <a class="pm-btn sm" href="{{ route('pm.social') }}">This month</a>
          <a class="pm-btn sm" href="{{ route('pm.social', ['month' => $m->copy()->addMonth()->format('Y-m')]) }}">{{ $m->copy()->addMonth()->format('M') }} ›</a>
        </div>
      </div>
      <div id="soBody"></div>
    </div>
  </div>
</div>

{{-- composer --}}
<div class="pm-md" id="soMdPost">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c" style="width:min(720px,100%)">
    <div class="pm-md-h"><span id="soPostT">New post</span><button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <div class="pm-grid2">
        <div><span class="pm-lbl">Client project</span><select class="fc" id="soProject">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</option>@endforeach</select></div>
        <div><span class="pm-lbl">Publish</span><input class="fc" type="datetime-local" id="soAt"></div>
      </div>
      <div><span class="pm-lbl">Post to</span><div class="so-pick" id="soAccounts"></div></div>
      <div><span class="pm-lbl">Format</span><div class="so-types" id="soType">
        <button data-v="feed">Post</button><button data-v="reel">Reel / video</button><button data-v="carousel">Carousel</button><button data-v="story">Story</button><button data-v="text">Text / link (Facebook)</button></div></div>
      <div><span class="pm-lbl">Caption</span><textarea class="fc" id="soCaption" rows="5" placeholder="Caption, hashtags, mentions…"></textarea><div class="so-cnt" id="soCnt"></div></div>
      <div id="soLinkBox"><span class="pm-lbl">Link (Facebook only)</span><input class="fc" id="soLink" placeholder="https://…"></div>
      <div id="soMediaBox">
        <span class="pm-lbl">Media</span>
        <label class="so-drop" id="soDrop"><input type="file" id="soFiles" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime" hidden>
          Drop the final images / video here or click to choose · JPG, PNG, MP4, MOV<br><small>Uploaded files are kept only until the post is out, then removed.</small></label>
        <div style="display:flex;gap:6px;margin-top:8px"><input class="fc" id="soUrl" placeholder="…or paste a direct public link to the file (https://…/video.mp4)"><button class="pm-btn sm" type="button" id="soUrlAdd">Add link</button></div>
        <div class="so-thumbs" id="soThumbs"></div>
      </div>
      <div class="so-prog" id="soProg" hidden><i></i></div>
    </div>
    <div class="pm-md-f">
      <button class="pm-btn" data-mode="draft">Save draft</button><span style="flex:1"></span>
      <button class="pm-btn pri" data-mode="schedule"><i class="mdi mdi-calendar-clock"></i> Schedule</button>
      <button class="pm-btn ok" data-mode="now"><i class="mdi mdi-send"></i> Publish now</button>
    </div>
  </div>
</div>

{{-- post detail --}}
<div class="pm-md" id="soMdView">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c" style="width:min(680px,100%)">
    <div class="pm-md-h"><span id="soViewT">Post</span><button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b" id="soViewB"></div>
    <div class="pm-md-f" id="soViewF"></div>
  </div>
</div>

{{-- connect accounts --}}
<div class="pm-md" id="soMdConnect">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c">
    <div class="pm-md-h">Connect a client's accounts<button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <div><span class="pm-lbl">Client project</span><select class="fc" id="cnProject">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</option>@endforeach</select></div>
      <div style="background:var(--soft);border-radius:12px;padding:12px">
        <b>Sign in with Facebook</b>
        <div class="mz-sub" style="margin:4px 0 10px">Someone with admin access to the client's Facebook Page signs in and ticks the Page. The Instagram business account linked to that Page comes with it.</div>
        <button class="pm-btn pri" type="button" id="cnGo" {{ optional($crm)->meta_app_id ? '' : 'disabled' }}><i class="mdi mdi-facebook"></i> Continue with Facebook</button>
        @unless(optional($crm)->meta_app_id)<div class="mz-sub" style="color:var(--bad);margin-top:6px">Add the Meta App ID in Projects → Settings first.</div>@endunless
      </div>
      <details><summary style="cursor:pointer;font-weight:600;font-size:.84rem">…or paste a Page access token</summary>
        <div class="pm-grid2" style="margin-top:8px"><div><span class="pm-lbl">Facebook Page ID</span><input class="fc" id="cnPage"></div><div><span class="pm-lbl">Page access token</span><input class="fc" id="cnToken" autocomplete="off"></div></div>
        <div style="text-align:right;margin-top:8px"><button class="pm-btn sm pri" type="button" id="cnManual">Connect</button></div>
      </details>
    </div>
  </div>
</div>

@if($choose)
<div class="pm-md show" id="soMdChoose">
  <div class="pm-md-bg"></div>
  <form class="pm-md-c" method="POST" action="{{ route('pm.social.link') }}">
    @csrf
    <div class="pm-md-h">Pick the client's accounts</div>
    <div class="pm-md-b">
      <div class="mz-sub">Tick only this client's Page and Instagram account.</div>
      @foreach($choose as $pg)
        <div class="so-ac">
          @if($pg['picture'])<img src="{{ $pg['picture'] }}" alt="">@else<span class="ph"><i class="mdi mdi-facebook so-pi facebook"></i></span>@endif
          <div style="flex:1;min-width:0"><div class="nm">{{ $pg['name'] }}</div>
            <label style="display:flex;gap:6px;align-items:center;font-size:.8rem;margin-top:4px"><input type="checkbox" name="pages[]" value="{{ $pg['id'] }}"> <i class="mdi mdi-facebook so-pi facebook"></i> Facebook Page</label>
            @if($pg['ig'])<label style="display:flex;gap:6px;align-items:center;font-size:.8rem;margin-top:2px"><input type="checkbox" name="ig[]" value="{{ $pg['id'] }}"> <i class="mdi mdi-instagram so-pi instagram"></i> Instagram {{ $pg['ig']['username'] ? '@' . $pg['ig']['username'] : '' }}</label>
            @else<div class="sb">No Instagram business account linked to this Page</div>@endif
          </div>
        </div>
      @endforeach
    </div>
    <div class="pm-md-f"><a class="pm-btn" href="{{ route('pm.social', ['tab' => 'accounts']) }}">Cancel</a><button class="pm-btn pri" type="submit">Connect selected</button></div>
  </form>
</div>
@endif

<script>
(function () {
  const ROWS = {!! json_encode($rows, $J) !!};
  const ACC = {!! json_encode($acctRows, $J) !!};
  const PREFILL = {!! json_encode($prefill, $J) !!};
  const MONTH = {!! json_encode($month, $J) !!}, FROM = {!! json_encode($from, $J) !!};
  const R = {
    store: {!! json_encode(route('pm.social.store'), $J) !!}, data: {!! json_encode(route('pm.social.data', '__ID__'), $J) !!},
    action: {!! json_encode(route('pm.social.action', '__ID__'), $J) !!}, connect: {!! json_encode(route('pm.social.connect'), $J) !!},
    manual: {!! json_encode(route('pm.social.manual'), $J) !!}, disconnect: {!! json_encode(route('pm.social.disconnect', '__ID__'), $J) !!},
    deliverable: {!! json_encode(route('pm.projects.show', '__ID__'), $J) !!},
  };
  const CSRF = {!! json_encode(csrf_token(), $J) !!};
  const esc = PM.esc, $ = (id) => document.getElementById(id);
  const STL = { draft: 'Draft', scheduled: 'Scheduled', publishing: 'Publishing', published: 'Published', partly: 'Partly published', failed: 'Failed', cancelled: 'Cancelled', pending: 'Waiting', processing: 'Processing' };
  const pic = (p) => '<i class="mdi mdi-' + (p === 'instagram' ? 'instagram' : 'facebook') + ' so-pi ' + esc(p) + '"></i>';
  const st = (s) => '<span class="so-st st-' + (s === 'pending' ? 'scheduled' : s === 'processing' ? 'publishing' : s) + '">' + esc(STL[s] || s) + '</span>';
  const tm = (s) => s ? String(s).slice(11, 16) : '';
  let tab = new URLSearchParams(location.search).get('tab') || 'calendar';

  /* ---------- views ---------- */
  function calendar() {
    const base = new Date(MONTH + 'T00:00:00'), start = new Date(FROM + 'T00:00:00');
    const z = (n) => String(n).padStart(2, '0'), key = (d) => d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    let h = '<div class="so-cal">' + ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(d => '<div class="so-wd">' + d + '</div>').join('');
    for (let i = 0; i < 42; i++) {
      const d = new Date(start); d.setDate(start.getDate() + i);
      if (i >= 35 && i % 7 === 0 && d.getMonth() !== base.getMonth()) break;
      const k = key(d);
      h += '<div class="so-day' + (d.getMonth() !== base.getMonth() ? ' out' : '') + (k === PM.TODAY ? ' today' : '') + '"><span class="so-dn">' + d.getDate() + (k >= PM.TODAY ? '<button data-newday="' + k + '" title="New post">+</button>' : '') + '</span>' +
        ROWS.filter(r => r.at && r.at.slice(0, 10) === k).map(r => '<div class="so-ev st-' + r.status + '" data-post="' + r.id + '" title="' + esc((r.project || '') + ' · ' + (STL[r.status] || r.status)) + '">' +
          [...new Set(r.targets.map(t => t.platform))].map(pic).join('') + '<span class="c">' + tm(r.at) + ' ' + esc(r.project) + '</span></div>').join('') + '</div>';
    }
    const drafts = ROWS.filter(r => r.status === 'draft');
    $('soBody').innerHTML = h + '</div>' + (drafts.length ? '<div class="mz-card" style="margin-top:12px;overflow:hidden"><div class="mz-card-h"><h3>Drafts (' + drafts.length + ')</h3></div><div style="display:flex;flex-wrap:wrap;gap:6px;padding:10px 14px">' +
      drafts.map(r => '<div class="so-ev st-draft" data-post="' + r.id + '" style="max-width:260px">' + esc(r.project + ' · ' + (r.caption || 'no caption').slice(0, 40)) + '</div>').join('') + '</div></div>' : '');
  }
  function list() {
    const rows = ROWS.slice().sort((a, b) => String(b.at || '').localeCompare(String(a.at || '')));
    $('soBody').innerHTML = '<div class="mz-card" style="overflow:hidden"><div class="mz-scroll"><table class="mz-tbl"><thead><tr><th>When</th><th>Client</th><th>Format</th><th>Caption</th><th>Accounts</th><th class="n">Likes</th><th class="n">Comments</th><th>Status</th></tr></thead><tbody>' +
      (rows.map(r => {
        const sum = (k) => r.targets.reduce((t, x) => t + (x[k] || 0), 0);
        return '<tr data-post="' + r.id + '" style="cursor:pointer"><td style="white-space:nowrap">' + (r.at ? PM.fdate(r.at) + ' ' + tm(r.at) : '—') + '</td><td>' + esc(r.project) + '</td><td>' + esc(r.type) + '</td>' +
          '<td style="max-width:320px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(r.caption || '—') + '</td>' +
          '<td style="white-space:nowrap">' + r.targets.map(t => '<span title="' + esc(t.account + ': ' + (STL[t.status] || t.status) + (t.error ? ' — ' + t.error : '')) + '" style="margin-right:6px">' + pic(t.platform) + (t.status === 'published' ? '✓' : t.status === 'failed' ? '<b style="color:var(--bad)">!</b>' : '') + '</span>').join('') + '</td>' +
          '<td class="n">' + (sum('likes') || '—') + '</td><td class="n">' + (sum('comments') || '—') + '</td><td>' + st(r.status) + '</td></tr>';
      }).join('') || '<tr><td colspan="8" class="mz-empty">No posts this month.</td></tr>') + '</tbody></table></div></div>';
  }
  function accounts() {
    const byP = {}; ACC.forEach(a => (byP[a.project_id] = byP[a.project_id] || { name: a.project, list: [] }).list.push(a));
    $('soBody').innerHTML = '<div style="margin-bottom:10px"><button class="pm-btn pri" id="soConnect"><i class="mdi mdi-link-variant"></i> Connect accounts</button></div>' +
      (Object.keys(byP).length ? Object.values(byP).map(g => '<div class="mz-card" style="overflow:hidden;margin-bottom:12px"><div class="mz-card-h"><h3>' + esc(g.name) + '</h3></div><div class="so-acc">' +
        g.list.map(a => '<div class="so-ac">' + (a.picture ? '<img src="' + esc(a.picture) + '" alt="">' : '<span class="ph">' + pic(a.platform) + '</span>') +
          '<div style="flex:1;min-width:0"><div class="nm">' + pic(a.platform) + ' ' + esc(a.username ? '@' + a.username : a.name) + '</div><div class="sb">' + (a.status === 'error' ? '<b style="color:var(--bad)">Needs reconnecting</b> — ' + esc((a.error || '').slice(0, 80)) : (a.platform === 'instagram' ? 'via ' + esc(a.name) : 'Facebook Page')) + '</div></div>' +
          '<button class="pm-btn sm bad" data-disc="' + a.id + '" title="Disconnect">×</button></div>').join('') + '</div></div>').join('')
        : '<div class="mz-card"><div class="pm-empty">No accounts connected yet. Connect a client\'s Facebook Page and Instagram account to start publishing.</div></div>');
  }
  function render() {
    document.querySelectorAll('#soTabs button').forEach(b => b.classList.toggle('on', b.dataset.v === tab));
    $('soMonthNav').style.visibility = tab === 'accounts' ? 'hidden' : 'visible';
    tab === 'list' ? list() : tab === 'accounts' ? accounts() : calendar();
  }
  $('soTabs').addEventListener('click', e => { const b = e.target.closest('button'); if (b) { tab = b.dataset.v; render(); } });

  /* ---------- composer ---------- */
  const C = { id: null, files: [], urls: [], keep: [], type: 'feed', deliverable: null };
  const md = (id, on) => $(id).classList.toggle('show', on);
  document.querySelectorAll('.pm-md').forEach(m => m.addEventListener('click', e => { if (e.target.closest('[data-close]')) md(m.id, false); }));

  function accPick(selected) {
    const list = ACC.filter(a => String(a.project_id) === $('soProject').value && a.status !== 'disconnected');
    $('soAccounts').innerHTML = list.length ? list.map(a => '<label class="' + (selected.includes(a.id) ? 'on' : '') + '"><input type="checkbox" value="' + a.id + '"' + (selected.includes(a.id) ? ' checked' : '') + '>' + pic(a.platform) + ' ' + esc(a.username ? '@' + a.username : a.name) + (a.status === 'error' ? ' <b style="color:var(--bad)">!</b>' : '') + '</label>').join('')
      : '<span class="mz-sub">No accounts connected for this client — use the Accounts tab.</span>';
    syncUi();
  }
  const chosen = () => [...$('soAccounts').querySelectorAll('input:checked')].map(c => +c.value);
  const hasIg = () => chosen().some(id => (ACC.find(a => a.id === id) || {}).platform === 'instagram');
  function syncUi() {
    $('soAccounts').querySelectorAll('label').forEach(l => l.classList.toggle('on', l.querySelector('input').checked));
    document.querySelectorAll('#soType button').forEach(b => b.classList.toggle('on', b.dataset.v === C.type));
    $('soMediaBox').style.display = C.type === 'text' ? 'none' : '';
    $('soLinkBox').style.display = C.type === 'text' ? '' : 'none';
    const n = $('soCaption').value.length, lim = hasIg() ? 2200 : 63206;
    $('soCnt').textContent = n + ' / ' + lim.toLocaleString(); $('soCnt').classList.toggle('bad', n > lim);
    thumbs();
  }
  function thumbs() {
    const items = C.keep.map((m, i) => ({ k: 'keep', i, label: m.type, url: m.url, video: m.type === 'video' }))
      .concat(C.urls.map((u, i) => ({ k: 'urls', i, label: 'link', url: u, video: /\.(mp4|mov|m4v)(\?|$)/i.test(u) })))
      .concat(C.files.map((f, i) => ({ k: 'files', i, label: f.name, url: f._u || (f._u = URL.createObjectURL(f)), video: f.type.startsWith('video/') })));
    $('soThumbs').innerHTML = items.map(x => '<div class="so-th" title="' + esc(x.label) + '">' + (x.url ? (x.video ? '<video src="' + esc(x.url) + '" muted></video>' : '<img src="' + esc(x.url) + '" alt="">') : '') +
      '<span style="position:relative;z-index:1;background:rgba(255,255,255,.8);border-radius:4px;padding:0 3px">' + (x.video ? '▶ ' : '') + esc(String(x.label).slice(0, 14)) + '</span><button type="button" data-rm="' + x.k + ':' + x.i + '">×</button></div>').join('');
  }
  function openComposer(post, pre) {
    C.id = post ? post.id : null; C.files = []; C.urls = []; C.keep = post ? post.media.filter(m => !m.external) : [];
    C.urls = post ? post.media.filter(m => m.external).map(m => m.url) : (pre && pre.media_url ? [pre.media_url] : []);
    C.type = post ? post.type : (pre && pre.is_video ? 'reel' : 'feed'); C.deliverable = post ? post.deliverable_id : (pre ? pre.deliverable_id : null);
    $('soPostT').textContent = post ? 'Edit post' : (pre && pre.title ? 'Post · ' + pre.title : 'New post');
    if (post || pre) $('soProject').value = (post || pre).project_id;
    $('soCaption').value = post ? (post.caption || '') : (pre && pre.caption ? pre.caption : '');
    $('soLink').value = post ? (post.link || '') : '';
    $('soAt').value = post && post.at ? post.at.slice(0, 16).replace(' ', 'T') : (pre && pre.at ? pre.at : (pre && pre.scheduled_at ? pre.scheduled_at : ''));
    accPick(post ? post.targets.map(t => t.account_id) : ACC.filter(a => String(a.project_id) === $('soProject').value && a.status === 'active').map(a => a.id));
    $('soProg').hidden = true;
    md('soMdPost', true);
  }
  $('soNew').addEventListener('click', () => openComposer(null, null));
  $('soProject').addEventListener('change', () => accPick([]));
  $('soAccounts').addEventListener('change', syncUi);
  $('soCaption').addEventListener('input', syncUi);
  $('soType').addEventListener('click', e => { const b = e.target.closest('button'); if (b) { C.type = b.dataset.v; syncUi(); } });
  $('soFiles').addEventListener('change', e => { C.files.push(...e.target.files); e.target.value = ''; syncUi(); });
  const drop = $('soDrop');
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', e => { C.files.push(...e.dataTransfer.files); syncUi(); });
  $('soUrlAdd').addEventListener('click', () => { const u = $('soUrl').value.trim(); if (!/^https:\/\//i.test(u)) return PM.toast('Paste a full https:// link to the file.', 'bad'); C.urls.push(u); $('soUrl').value = ''; syncUi(); });
  $('soThumbs').addEventListener('click', e => { const b = e.target.closest('[data-rm]'); if (!b) return; const [k, i] = b.dataset.rm.split(':'); C[k].splice(+i, 1); syncUi(); });

  document.querySelectorAll('#soMdPost [data-mode]').forEach(btn => btn.addEventListener('click', () => {
    const mode = btn.dataset.mode;
    if (!chosen().length) return PM.toast('Pick at least one account.', 'bad');
    if (mode === 'now' && !confirm('Publish now to the selected accounts?')) return;
    const fd = new FormData();
    if (C.id) fd.append('id', C.id);
    fd.append('project_id', $('soProject').value); if (C.deliverable) fd.append('deliverable_id', C.deliverable);
    chosen().forEach(a => fd.append('accounts[]', a));
    fd.append('post_type', C.type); fd.append('caption', $('soCaption').value); if ($('soLink').value.trim()) fd.append('link_url', $('soLink').value.trim());
    if ($('soAt').value) fd.append('scheduled_at', $('soAt').value.replace('T', ' '));
    fd.append('mode', mode);
    C.files.forEach(f => fd.append('files[]', f)); C.urls.forEach(u => fd.append('urls[]', u)); C.keep.forEach(m => fd.append('keep[]', m.name));
    const btns = document.querySelectorAll('#soMdPost [data-mode]'); btns.forEach(b => b.disabled = true);
    const prog = $('soProg'); prog.hidden = false;
    const x = new XMLHttpRequest(); x.open('POST', R.store); x.setRequestHeader('X-CSRF-TOKEN', CSRF); x.setRequestHeader('Accept', 'application/json');
    x.upload.onprogress = (e) => { if (e.lengthComputable) prog.firstElementChild.style.width = Math.round(e.loaded / e.total * 100) + '%'; };
    x.onload = () => {
      let d = {}; try { d = JSON.parse(x.responseText); } catch (er) {}
      if (x.status >= 200 && x.status < 300 && d.success !== false) {
        PM.toast(mode === 'draft' ? 'Draft saved' : mode === 'now' ? (d.status === 'published' ? 'Published' : 'Sent — status: ' + (STL[d.status] || d.status)) : 'Scheduled', d.status === 'failed' ? 'bad' : 'ok');
        setTimeout(() => location.href = location.pathname + '?month=' + MONTH.slice(0, 7) + '&tab=' + tab, 700);
      } else {
        const msg = d.message || (d.errors ? Object.values(d.errors)[0][0] : (x.status === 413 ? 'The files are larger than the server allows (upload limit).' : 'Could not save (' + x.status + ')'));
        PM.toast(msg, 'bad'); btns.forEach(b => b.disabled = false); prog.hidden = true;
      }
    };
    x.onerror = () => { PM.toast('Upload failed — check the connection.', 'bad'); btns.forEach(b => b.disabled = false); };
    x.send(fd);
  }));

  /* ---------- post detail ---------- */
  async function openPost(id) {
    md('soMdView', true); $('soViewB').innerHTML = '<div class="pm-empty">Loading…</div>'; $('soViewF').innerHTML = '';
    let p; try { p = await PM.get(R.data.replace('__ID__', id)); } catch (e) { $('soViewB').innerHTML = '<div class="pm-empty">' + esc(e.message) + '</div>'; return; }
    $('soViewT').innerHTML = esc(p.project) + ' · ' + st(p.status);
    $('soViewB').innerHTML =
      '<div class="mz-sub">' + esc(p.type) + ' · ' + (p.at ? PM.fdt(p.at) : 'not scheduled') + (p.deliverable_id ? ' · from a project deliverable' : '') + '</div>' +
      (p.media.length ? '<div class="so-thumbs">' + p.media.map(m => '<div class="so-th">' + (m.url ? (m.type === 'video' ? '<video src="' + esc(m.url) + '" controls></video>' : '<a href="' + esc(m.url) + '" target="_blank" rel="noopener"><img src="' + esc(m.url) + '" alt=""></a>') : esc(m.type)) + '</div>').join('') + '</div>'
        : (p.purged ? '<div class="mz-sub">Uploaded files were removed after publishing.</div>' : '')) +
      '<div style="white-space:pre-line;background:var(--soft);border-radius:10px;padding:10px 12px">' + esc(p.caption || '(no caption)') + (p.link ? '\n' + esc(p.link) : '') + '</div>' +
      p.targets.map(t => '<div class="so-tg">' + pic(t.platform) + '<div style="flex:1;min-width:0"><div style="display:flex;justify-content:space-between;gap:8px"><b>' + esc(t.account) + '</b>' + st(t.status) + '</div>' +
        (t.error ? '<div style="color:var(--bad);font-size:.8rem;margin-top:3px">' + esc(t.error) + '</div>' : '') +
        (t.status === 'published' ? '<div class="mz-sub" style="margin-top:3px">' + (t.published_at ? PM.fdt(t.published_at) + ' · ' : '') + (t.likes != null ? t.likes + ' likes · ' + (t.comments || 0) + ' comments' + (t.shares ? ' · ' + t.shares + ' shares' : '') : 'stats in a few minutes') +
          (t.permalink ? ' · <a href="' + esc(t.permalink) + '" target="_blank" rel="noopener">open post ↗</a>' : '') + '</div>' : '') + '</div></div>').join('');
    const can = (s) => s.includes(p.status);
    $('soViewF').innerHTML =
      (can(['draft', 'scheduled', 'failed']) && !p.targets.some(t => t.status === 'published') ? '<button class="pm-btn bad" data-act="delete">Delete</button>' : '') +
      (can(['scheduled', 'publishing', 'failed', 'partly']) && p.targets.some(t => ['pending', 'processing', 'failed'].includes(t.status)) ? '<button class="pm-btn" data-act="cancel">Cancel</button>' : '') +
      '<span style="flex:1"></span>' +
      (can(['draft', 'scheduled', 'failed']) ? '<button class="pm-btn" data-act="edit">Edit</button>' : '') +
      (p.targets.some(t => t.status === 'failed') ? '<button class="pm-btn warn" data-act="retry">Retry failed</button>' : '') +
      (can(['draft', 'scheduled']) ? '<button class="pm-btn ok" data-act="publish_now">Publish now</button>' : '');
    $('soViewF').onclick = async (e) => {
      const b = e.target.closest('[data-act]'); if (!b) return;
      const a = b.dataset.act;
      if (a === 'edit') { md('soMdView', false); return openComposer(p, null); }
      if (a === 'delete' && !confirm('Delete this post?')) return;
      if (a === 'publish_now' && !confirm('Publish now?')) return;
      b.disabled = true;
      try { const d = await PM.post(R.action.replace('__ID__', p.id), { action: a }); PM.toast(d.deleted ? 'Deleted' : 'Status: ' + (STL[d.status] || d.status), 'ok'); setTimeout(() => location.reload(), 600); }
      catch (er) { PM.toast(er.message, 'bad'); b.disabled = false; }
    };
  }

  /* ---------- clicks in the views ---------- */
  $('soBody').addEventListener('click', async (e) => {
    const p = e.target.closest('[data-post]'); if (p) return openPost(p.dataset.post);
    const nd = e.target.closest('[data-newday]'); if (nd) return openComposer(null, { at: nd.dataset.newday + 'T10:00' });
    if (e.target.closest('#soConnect')) return md('soMdConnect', true);
    const dc = e.target.closest('[data-disc]');
    if (dc && confirm('Disconnect this account? Scheduled posts to it will fail.')) {
      try { await PM.post(R.disconnect.replace('__ID__', dc.dataset.disc)); location.reload(); } catch (er) { PM.toast(er.message, 'bad'); }
    }
  });
  $('cnGo').addEventListener('click', () => { location.href = R.connect + '?project_id=' + $('cnProject').value; });
  $('cnManual').addEventListener('click', async function () {
    this.disabled = true;
    try { const d = await PM.post(R.manual, { project_id: +$('cnProject').value, page_id: $('cnPage').value.trim(), token: $('cnToken').value.trim() });
      PM.toast('Connected' + (d.instagram ? ' (with Instagram)' : ''), 'ok'); setTimeout(() => location.href = location.pathname + '?tab=accounts', 600); }
    catch (er) { PM.toast(er.message, 'bad'); this.disabled = false; }
  });

  render();
  if (PREFILL) openComposer(null, PREFILL);
})();
</script>
@endsection
