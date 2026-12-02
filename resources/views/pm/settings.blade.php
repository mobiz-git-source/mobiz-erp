@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => collect()])
<style>
  .st-wrap { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.3fr); gap:16px; }
  @media (max-width:1100px) { .st-wrap { grid-template-columns:1fr; } }
  .st-row { display:grid; grid-template-columns:22px minmax(0,1fr) 150px 70px 30px; gap:6px; align-items:center; margin-bottom:6px; }
  .st-row .mv { display:flex; flex-direction:column; } .st-row .mv button { border:0; background:none; padding:0; line-height:1; color:var(--muted); font-size:10px; cursor:pointer; }
  .ty-row { display:grid; grid-template-columns:42px minmax(0,1fr) 150px 70px; gap:6px; align-items:center; margin-bottom:6px; }
  .ty-row input[type=color] { width:42px; height:34px; padding:2px; border:1px solid #e3e7ef; border-radius:8px; }
  .st-pad { padding:12px 16px; }
  .st-wfs { display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px; }
  .st-wfs button { border:1px solid var(--line); background:#fff; border-radius:99px; padding:5px 12px; font-weight:600; font-size:.8rem; cursor:pointer; }
  .st-wfs button.on { background:var(--accent); color:#fff; border-color:var(--accent); }
  .st-hint { font-size:.76rem; color:var(--muted); margin:4px 0 10px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>Project settings</h1><p>Deliverable types, their workflows and how approvals go out</p></div>
        <div class="mz-right">@include('partials.back-link', ['url' => route('pm.dashboard')])</div>
      </div>
      @include('pm._nav')

      <div class="st-wrap">
        <div>
          <div class="mz-card" style="overflow:hidden;margin-bottom:16px">
            <div class="mz-card-h"><h3>Deliverable types</h3><button class="pm-btn sm" id="tyAdd">+ Type</button></div>
            <div class="st-pad"><div class="st-hint">Each type follows one workflow. Changing a type's workflow applies to new items; running items keep theirs.</div><div id="tyList"></div>
              <div style="text-align:right"><button class="pm-btn pri sm" id="tySave">Save types</button></div></div>
          </div>
          <div class="mz-card" style="overflow:hidden">
            <div class="mz-card-h"><h3>WhatsApp approvals &amp; Facebook Login</h3></div>
            <div class="st-pad">
              <div class="st-hint">To send approval requests straight from Mobiz, create a WhatsApp message template in Meta (category Utility) with two body variables: <b>{{ '{' }}{1}}</b> = item, <b>{{ '{' }}{2}}</b> = link. The number and token come from CRM → Settings → Meta &amp; WhatsApp. Without a template, staff use the “Open WhatsApp” button (message pre-filled).</div>
              <div class="pm-grid2">
                <div><span class="pm-lbl">Template name</span><input class="fc" id="waTpl" value="{{ optional($crm)->wa_approval_template }}" placeholder="approval_request"></div>
                <div><span class="pm-lbl">Language code</span><input class="fc" id="waLang" value="{{ optional($crm)->wa_template_lang ?: 'en' }}" placeholder="en"></div>
              </div>
              <div class="st-hint" style="margin-top:14px"><b>Social publishing — Facebook Login.</b> Enter your Meta app's App ID (the secret is in CRM settings). In the app, add the product “Facebook Login for Business” and this Valid OAuth Redirect URI:</div>
              <div class="pm-copy"><input class="fc" readonly value="{{ route('pm.social.callback') }}"><button class="pm-btn sm" type="button" onclick="navigator.clipboard.writeText('{{ route('pm.social.callback') }}');PM.toast('Copied','ok')">Copy</button></div>
              <div style="margin-top:8px"><span class="pm-lbl">Meta App ID</span><input class="fc" id="metaApp" value="{{ optional($crm)->meta_app_id }}" placeholder="e.g. 1234567890123456"></div>
              <div style="text-align:right;margin-top:10px"><button class="pm-btn pri sm" id="waSave">Save</button></div>
            </div>
          </div>
        </div>
        <div class="mz-card" style="overflow:hidden">
          <div class="mz-card-h"><h3>Workflows</h3><button class="pm-btn sm" id="wfNew">+ Workflow</button></div>
          <div class="st-pad">
            <div class="st-wfs" id="wfTabs"></div>
            <div><span class="pm-lbl">Workflow name</span><input class="fc" id="wfName" maxlength="100"></div>
            <div class="st-hint" style="margin-top:10px"><b>Kinds:</b> Work · Internal review (approve / send back) · Client approval (sent by link or WhatsApp) · Shoot (moves on when the shoot is marked done) · Upload · Done (must be last). Target days flag items that sit too long.</div>
            <div id="wfStages"></div>
            <div style="display:flex;justify-content:space-between;margin-top:8px"><button class="pm-btn sm" id="stAdd">+ Stage</button><button class="pm-btn pri sm" id="wfSave">Save workflow</button></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
(function () {
  const TYPES = {!! json_encode($types->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'color' => $t->color, 'workflow_id' => $t->workflow_id, 'is_active' => (bool) $t->is_active])->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const WFS = {!! json_encode($workflows->map(fn ($w) => ['id' => $w->id, 'name' => $w->name, 'stages' => ($stages[$w->id] ?? collect())->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'kind' => $s->kind, 'sla_days' => $s->sla_days])->values()])->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const INUSE = {!! json_encode($inUse, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const R = { types: {!! json_encode(route('pm.settings.types'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, wf: {!! json_encode(route('pm.settings.workflow'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, gen: {!! json_encode(route('pm.settings.general'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!} };
  const KINDS = { work: 'Work', internal_review: 'Internal review', client_approval: 'Client approval', shoot: 'Shoot', upload: 'Upload', done: 'Done' };
  const esc = PM.esc, $ = (id) => document.getElementById(id);
  let wf = WFS[0] ? JSON.parse(JSON.stringify(WFS[0])) : { id: null, name: '', stages: [] };

  function types() {
    $('tyList').innerHTML = TYPES.map((t, i) => '<div class="ty-row"><input type="color" value="' + esc(t.color) + '" data-i="' + i + '" data-k="color"><input class="fc" value="' + esc(t.name) + '" data-i="' + i + '" data-k="name" maxlength="60">' +
      '<select class="fc" data-i="' + i + '" data-k="workflow_id">' + WFS.map(w => '<option value="' + w.id + '"' + (w.id === t.workflow_id ? ' selected' : '') + '>' + esc(w.name) + '</option>').join('') + '</select>' +
      '<label style="font-size:.76rem;display:flex;gap:4px;align-items:center"><input type="checkbox" data-i="' + i + '" data-k="is_active"' + (t.is_active ? ' checked' : '') + '> on</label></div>').join('');
  }
  $('tyList').addEventListener('input', e => { const i = e.target.dataset.i; if (i === undefined) return; const k = e.target.dataset.k; TYPES[i][k] = k === 'is_active' ? e.target.checked : k === 'workflow_id' ? +e.target.value : e.target.value; });
  $('tyList').addEventListener('change', e => { const i = e.target.dataset.i; if (i === undefined) return; const k = e.target.dataset.k; TYPES[i][k] = k === 'is_active' ? e.target.checked : k === 'workflow_id' ? +e.target.value : e.target.value; });
  $('tyAdd').addEventListener('click', () => { if (!WFS.length) return PM.toast('Create a workflow first.', 'bad'); TYPES.push({ id: null, name: '', color: '#64748b', workflow_id: WFS[0].id, is_active: true }); types(); });
  $('tySave').addEventListener('click', async function () {
    if (TYPES.some(t => !t.name.trim())) return PM.toast('Every type needs a name.', 'bad');
    this.disabled = true;
    try { await PM.post(R.types, { types: TYPES }); PM.toast('Types saved', 'ok'); setTimeout(() => location.reload(), 500); } catch (er) { PM.toast(er.message, 'bad'); this.disabled = false; }
  });

  function stages() {
    $('wfTabs').innerHTML = WFS.map(w => '<button data-wf="' + w.id + '" class="' + (wf.id === w.id ? 'on' : '') + '">' + esc(w.name) + '</button>').join('') + (wf.id ? '' : '<button class="on">New workflow</button>');
    $('wfName').value = wf.name;
    $('wfStages').innerHTML = wf.stages.map((s, i) => '<div class="st-row"><span class="mv"><button data-mv="' + i + '" data-d="-1">▲</button><button data-mv="' + i + '" data-d="1">▼</button></span>' +
      '<input class="fc" value="' + esc(s.name) + '" data-i="' + i + '" data-k="name" maxlength="100" placeholder="Stage name">' +
      '<select class="fc" data-i="' + i + '" data-k="kind">' + Object.keys(KINDS).map(k => '<option value="' + k + '"' + (s.kind === k ? ' selected' : '') + '>' + KINDS[k] + '</option>').join('') + '</select>' +
      '<input class="fc" type="number" min="0" max="365" value="' + (s.sla_days ?? '') + '" data-i="' + i + '" data-k="sla_days" placeholder="days" title="Target days in this stage">' +
      (s.id && INUSE[s.id] ? '<span class="pm-tag" title="' + INUSE[s.id] + ' open item(s)">' + INUSE[s.id] + '</span>' : '<button class="pm-x" data-rm="' + i + '" style="width:28px;height:28px">×</button>') + '</div>').join('');
  }
  const grab = (e) => { const i = e.target.dataset.i; if (i === undefined) return; const k = e.target.dataset.k; wf.stages[i][k] = k === 'sla_days' ? (e.target.value === '' ? null : +e.target.value) : e.target.value; };
  $('wfStages').addEventListener('input', grab); $('wfStages').addEventListener('change', grab);
  $('wfStages').addEventListener('click', e => {
    const mv = e.target.closest('[data-mv]'), rm = e.target.closest('[data-rm]');
    if (mv) { const i = +mv.dataset.mv, j = i + (+mv.dataset.d); if (j < 0 || j >= wf.stages.length) return; [wf.stages[i], wf.stages[j]] = [wf.stages[j], wf.stages[i]]; stages(); }
    if (rm) { wf.stages.splice(+rm.dataset.rm, 1); stages(); }
  });
  $('wfTabs').addEventListener('click', e => { const b = e.target.closest('[data-wf]'); if (!b) return; wf = JSON.parse(JSON.stringify(WFS.find(w => String(w.id) === b.dataset.wf))); stages(); });
  $('wfName').addEventListener('input', e => wf.name = e.target.value);
  $('stAdd').addEventListener('click', () => { const done = wf.stages.length && wf.stages[wf.stages.length - 1].kind === 'done'; wf.stages.splice(done ? wf.stages.length - 1 : wf.stages.length, 0, { id: null, name: '', kind: 'work', sla_days: null }); stages(); });
  $('wfNew').addEventListener('click', () => { wf = { id: null, name: 'New workflow', stages: [{ id: null, name: 'Work', kind: 'work', sla_days: 3 }, { id: null, name: 'Client approval', kind: 'client_approval', sla_days: 3 }, { id: null, name: 'Done', kind: 'done', sla_days: null }] }; stages(); });
  $('wfSave').addEventListener('click', async function () {
    if (!wf.name.trim() || wf.stages.some(s => !String(s.name).trim())) return PM.toast('Name the workflow and every stage.', 'bad');
    this.disabled = true;
    try { await PM.post(R.wf, wf); PM.toast('Workflow saved', 'ok'); setTimeout(() => location.reload(), 500); } catch (er) { PM.toast(er.message, 'bad'); this.disabled = false; }
  });
  $('waSave').addEventListener('click', async function () {
    this.disabled = true;
    try { await PM.post(R.gen, { wa_approval_template: $('waTpl').value.trim() || null, wa_template_lang: $('waLang').value.trim() || null, meta_app_id: $('metaApp').value.trim() || null }); PM.toast('Saved', 'ok'); } catch (er) { PM.toast(er.message, 'bad'); }
    this.disabled = false;
  });
  types(); stages();
})();
</script>
@endsection
