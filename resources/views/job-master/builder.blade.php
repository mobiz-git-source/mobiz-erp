@extends('layouts.layout')
@section('content')
{{-- (2026-12-05) Job type builder (JobSetupController@builder / save): the service with its stages in order, each stage's
     documents and tasks, each task's sub-tasks, checklist, form fields and reports. Saved in one go as JSON. --}}
@include('partials.mz-style')
@php
    $boot = ['tree' => $tree, 'services' => $services->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'vat' => (float) ($p->taxx->percentage ?? 0), 'price' => (float) $p->price])->values(),
             'groups' => $groups->values(), 'departments' => $departments->values(), 'reports' => $reports->values(), 'dec' => $dec,
             'url' => $job ? route('job-master.save', $job->id) : route('job-master.store')];
@endphp
<style>
  .jb { --soft:#f7f7ff; }
  .jb-card { background:#fff; border:1px solid var(--line); border-radius:16px; margin-bottom:12px; }
  .jb-body { padding:14px 16px; }
  .jb-f { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); gap:12px; }
  @media (max-width: 860px) { .jb-f { grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); } .jb-f > * { grid-column:auto !important; } }
  .jb-l { display:block; font-size:.66rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:#64748b; margin-bottom:4px; }
  .jb input[type=text], .jb input[type=number], .jb select, .jb textarea { width:100%; height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font:inherit; font-size:.82rem; background:#fff; color:var(--ink); }
  .jb textarea { height:auto; padding:7px 9px; }
  .jb input:focus, .jb select:focus, .jb textarea:focus { outline:0; border-color:#a5a8f5; box-shadow:0 0 0 3px rgba(99,102,241,.14); }
  .jb-tg { display:inline-flex; align-items:center; gap:6px; height:30px; padding:0 11px; border-radius:999px; border:1px solid #e3e7ef; background:#fff; font-size:.72rem; font-weight:700; color:#64748b; cursor:pointer; user-select:none; }
  .jb-tg input { display:none; } .jb-tg:has(input:checked) { background:#eef0ff; border-color:#c7cbf5; color:#3730a3; }
  .jb-tg.pay:has(input:checked) { background:#fff4dd; border-color:#f1d39b; color:#a86b0f; } .jb-tg.off:has(input:checked) { background:#fdecec; border-color:#f3c9c9; color:#c2362f; }
  .jb-st { border:1px solid var(--line); border-radius:16px; background:#fff; margin-bottom:12px; overflow:hidden; }
  .jb-sh { display:flex; align-items:center; gap:10px; padding:12px 14px; background:linear-gradient(90deg, var(--soft), #fff); border-bottom:1px solid #f0f1f6; }
  .jb-no { flex:none; width:32px; height:32px; border-radius:10px; display:grid; place-items:center; font-weight:800; color:#fff; background:linear-gradient(135deg, #4f46e5, #7c3aed); }
  .jb-sh select { max-width:360px; font-weight:700; height:38px; }
  .jb-sh .sp { flex:1; } .jb-sh .meta { font-size:.72rem; color:var(--muted); white-space:nowrap; }
  .jb-ib { width:30px; height:30px; border-radius:8px; border:1px solid #e3e7ef; background:#fff; color:#475569; cursor:pointer; display:inline-grid; place-items:center; }
  .jb-ib:hover { border-color:#c7cbf5; color:#4338ca; } .jb-ib.del:hover { border-color:#f3c9c9; color:#c2362f; } .jb-ib[disabled] { opacity:.35; cursor:not-allowed; }
  .jb-flags { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
  .jb-sec { border-top:1px solid #f0f1f6; padding:12px 16px; }
  .jb-sec h4 { margin:0 0 8px; font-size:.64rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; display:flex; align-items:center; gap:8px; }
  .jb-doc { display:inline-flex; align-items:center; gap:6px; margin:0 6px 6px 0; padding:3px 4px 3px 10px; border:1px solid #e3e7ef; border-radius:9px; font-size:.78rem; background:#fff; }
  .jb-doc.req { border-color:#f3c9c9; background:#fff7f7; } .jb-doc button { border:0; background:none; color:#94a3b8; cursor:pointer; font-size:.8rem; padding:2px 4px; }
  .jb-add { display:inline-flex; align-items:center; gap:4px; border:1px dashed #c9cdf8; background:#fafaff; color:#4338ca; border-radius:9px; padding:5px 10px; font-size:.76rem; font-weight:700; cursor:pointer; }
  .jb-task { border:1px solid #eceef4; border-radius:12px; margin-bottom:8px; background:#fcfcfe; }
  .jb-tr { display:flex; align-items:center; gap:8px; padding:8px 10px; flex-wrap:wrap; }
  .jb-tr .n { flex:none; width:22px; height:22px; border-radius:7px; background:#eef0f6; display:grid; place-items:center; font-size:.64rem; font-weight:800; color:#64748b; }
  .jb-tr input[type=text] { flex:2; min-width:200px; } .jb-tr select { flex:1; min-width:150px; max-width:220px; }
  .jb-tr .more { font-size:.72rem; font-weight:700; color:#4338ca; cursor:pointer; white-space:nowrap; background:none; border:0; }
  .jb-td { display:grid; grid-template-columns:repeat(auto-fit, minmax(250px, 1fr)); gap:10px; padding:0 10px 10px 40px; }
  .jb-box { border:1px solid #eceef4; border-radius:10px; padding:8px 10px; background:#fff; }
  .jb-box h5 { margin:0 0 6px; font-size:.62rem; letter-spacing:.06em; text-transform:uppercase; color:#94a3b8; }
  .jb-row { display:flex; gap:6px; align-items:center; margin-bottom:6px; } .jb-row input[type=text] { flex:1; min-width:0; height:32px; } .jb-row select { height:32px; width:auto; flex:none; min-width:96px; } .jb-row select.grow { flex:1; }
  .jb-row label { font-size:.7rem; color:#64748b; display:flex; gap:4px; align-items:center; white-space:nowrap; }
  .jb-fld { border:1px dashed #e3e7ef; border-radius:9px; padding:6px; margin-bottom:6px; }
  .jb-bar { position:sticky; bottom:0; z-index:20; display:flex; align-items:center; gap:14px; flex-wrap:wrap; padding:12px 16px; background:rgba(255,255,255,.96); backdrop-filter:blur(6px); border:1px solid var(--line); border-radius:16px; box-shadow:0 -10px 30px -24px rgba(30,27,58,.5); }
  .jb-bar .k { font-size:.74rem; color:var(--muted); } .jb-bar .k b { display:block; font-size:1rem; color:var(--ink); }
  .jb-bar .sp { flex:1; } .jb-bar .mz-btn { height:40px; padding:0 18px; }
  .jb-empty { text-align:center; padding:26px; color:var(--muted); font-size:.84rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz jb">
      <div class="mz-hero">
        <div><h1>{{ $job ? $job->name : 'New job type' }}</h1><p>The service's stages in order, with their fee, tasks, checklists, form fields and documents</p></div>
        <div class="mz-right">
          <a class="mz-hb" href="{{ route('job-master.index') }}"><i class="mdi mdi-arrow-left"></i> Job types</a>
          @if($job)<a class="mz-hb" href="{{ route('job-master.show', $job->id) }}"><i class="mdi mdi-eye-outline"></i> Workflow</a>@endif
        </div>
      </div>
      <div class="mz-alert err" id="jbErr" style="display:none"></div>

      <div class="jb-card"><div class="jb-body jb-f">
        <div style="grid-column:span 3"><span class="jb-l">Name *</span><input type="text" id="jbName" maxlength="255" placeholder="e.g. UAE trademark registration"></div>
        <div style="grid-column:span 2"><span class="jb-l">Description</span><input type="text" id="jbDesc" maxlength="2000" placeholder="One line on what the service covers"></div>
        <div><span class="jb-l">Offered on quotations</span><label class="jb-tg" style="height:36px"><input type="checkbox" id="jbActive"> <span>On</span></label></div>
      </div></div>

      <div id="jbStages"></div>
      <button type="button" class="jb-add" id="jbAddStage" style="width:100%;justify-content:center;padding:14px;border-radius:14px;font-size:.86rem;margin-bottom:12px"><i class="mdi mdi-plus"></i> Add a stage</button>

      <div class="jb-bar">
        <div class="k">Stages<b id="kSt">0</b></div><div class="k">Tasks<b id="kTk">0</b></div><div class="k">Days<b id="kDy">0</b></div><div class="k">Fee<b id="kFe">0</b></div>
        <span class="sp"></span>
        <span class="k" id="jbDirty" style="display:none;color:#a86b0f;font-weight:700">Unsaved changes</span>
        <button type="button" class="mz-btn pri" id="jbSave"><i class="mdi mdi-content-save-outline"></i> Save job type</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var B = @json($boot), T = B.tree, dirty = false;
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var fmt = function (v) { return (+v || 0).toLocaleString('en-US', { maximumFractionDigits: B.dec }); };
  var opts = function (list, val, empty, label) { return (empty !== null ? '<option value="">' + esc(empty) + '</option>' : '') + list.map(function (x) { return '<option value="' + x.id + '"' + (+val === +x.id ? ' selected' : '') + '>' + esc(label ? label(x) : x.name) + '</option>'; }).join(''); };
  var tg = function (path, on, label, cls) { return '<label class="jb-tg ' + (cls || '') + '"><input type="checkbox" data-b="' + path + '"' + (on ? ' checked' : '') + '> ' + label + '</label>'; };
  var open = {};
  function mark() { dirty = true; document.getElementById('jbDirty').style.display = ''; }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  document.getElementById('jbName').value = T.name || ''; document.getElementById('jbDesc').value = T.description || ''; document.getElementById('jbActive').checked = !!T.active;
  ['jbName', 'jbDesc', 'jbActive'].forEach(function (id) { document.getElementById(id).addEventListener('input', mark); document.getElementById(id).addEventListener('change', mark); });

  function newStage() { return { id: null, product_id: '', group_id: '', cost: 0, days: 0, requires_approval: false, payment_required: false, is_skippable: false, include_in_quotation: true, active: true, prerequisites: '', used: 0, docs: [], tasks: [] }; }
  function newTask() { return { id: null, name: '', department_id: '', is_skippable: false, allow_without_complete: false, active: true, subtasks: [], checklists: [], forms: [], reports: [] }; }

  function taskHtml(si, ti, t) {
    var p = si + '.tasks.' + ti, key = si + ':' + ti, n = t.subtasks.length + t.checklists.length + t.forms.length + t.reports.length;
    var h = '<div class="jb-task"><div class="jb-tr"><span class="n">' + (ti + 1) + '</span>' +
      '<input type="text" data-v="' + p + '.name" value="' + esc(t.name) + '" placeholder="Task name">' +
      '<select data-v="' + p + '.department_id">' + opts(B.departments, t.department_id, 'Any department') + '</select>' +
      tg(p + '.is_skippable', t.is_skippable, 'Optional') + tg(p + '.allow_without_complete', t.allow_without_complete, 'Can skip ahead') +
      '<button type="button" class="more" data-more="' + key + '">' + (open[key] ? 'Hide' : 'Details') + (n ? ' (' + n + ')' : '') + '</button>' +
      '<button type="button" class="jb-ib" data-mv="' + p + '" data-d="-1" title="Up"' + (ti ? '' : ' disabled') + '><i class="mdi mdi-arrow-up"></i></button>' +
      '<button type="button" class="jb-ib" data-mv="' + p + '" data-d="1" title="Down"' + (ti < T.stages[si].tasks.length - 1 ? '' : ' disabled') + '><i class="mdi mdi-arrow-down"></i></button>' +
      '<button type="button" class="jb-ib del" data-rm="' + p + '" title="Remove"><i class="mdi mdi-trash-can-outline"></i></button></div>';
    if (open[key]) {
      h += '<div class="jb-td">' +
        '<div class="jb-box"><h5>Sub-tasks</h5>' + t.subtasks.map(function (x, k) { return '<div class="jb-row"><input type="text" data-v="' + p + '.subtasks.' + k + '.name" value="' + esc(x.name) + '" placeholder="Sub-task"><button type="button" class="jb-ib del" data-rm="' + p + '.subtasks.' + k + '"><i class="mdi mdi-close"></i></button></div>'; }).join('') + '<button type="button" class="jb-add" data-add="' + p + '.subtasks">+ Sub-task</button></div>' +
        '<div class="jb-box"><h5>Checklist</h5>' + t.checklists.map(function (x, k) { return '<div class="jb-row"><input type="text" data-v="' + p + '.checklists.' + k + '.name" value="' + esc(x.name) + '" placeholder="Item to check"><label><input type="checkbox" data-b="' + p + '.checklists.' + k + '.validity_required"' + (x.validity_required ? ' checked' : '') + '> valid-until date</label><button type="button" class="jb-ib del" data-rm="' + p + '.checklists.' + k + '"><i class="mdi mdi-close"></i></button></div>'; }).join('') + '<button type="button" class="jb-add" data-add="' + p + '.checklists">+ Checklist item</button></div>' +
        '<div class="jb-box"><h5>Form fields</h5>' + t.forms.map(function (x, k) { var q = p + '.forms.' + k; return '<div class="jb-fld"><div class="jb-row"><input type="text" data-v="' + q + '.field_name" value="' + esc(x.field_name) + '" placeholder="Field name"><select data-v="' + q + '.field_type">' + ['text', 'number', 'date', 'select', 'textarea'].map(function (o) { return '<option' + (x.field_type === o ? ' selected' : '') + '>' + o + '</option>'; }).join('') + '</select><button type="button" class="jb-ib del" data-rm="' + q + '"><i class="mdi mdi-close"></i></button></div>' +
            (x.field_type === 'select' ? '<div class="jb-row"><input type="text" data-v="' + q + '.options" value="' + esc(x.options) + '" placeholder="Choices, separated by commas"></div>' : '') +
            '<div class="jb-row"><label><input type="checkbox" data-b="' + q + '.required"' + (x.required ? ' checked' : '') + '> required</label><label><input type="checkbox" data-b="' + q + '.alert_required"' + (x.alert_required ? ' checked' : '') + '> alert when</label>' + (x.alert_required ? '<input type="text" data-v="' + q + '.alert_value" value="' + esc(x.alert_value) + '" placeholder="value">' : '') + '</div></div>'; }).join('') + '<button type="button" class="jb-add" data-add="' + p + '.forms">+ Field</button></div>' +
        '<div class="jb-box"><h5>Reports</h5>' + t.reports.map(function (x, k) { return '<div class="jb-row"><select class="grow" data-v="' + p + '.reports.' + k + '.report_id">' + opts(B.reports, x.report_id, 'Choose a report') + '</select><button type="button" class="jb-ib del" data-rm="' + p + '.reports.' + k + '"><i class="mdi mdi-close"></i></button></div>'; }).join('') + (B.reports.length ? '<button type="button" class="jb-add" data-add="' + p + '.reports">+ Report</button>' : '<small style="color:#94a3b8">No report templates set up.</small>') + '</div>' +
        '</div>';
    }
    return h + '</div>';
  }
  function render() {
    var box = document.getElementById('jbStages');
    box.innerHTML = T.stages.length ? T.stages.map(function (s, i) {
      var sv = B.services.find(function (x) { return +x.id === +s.product_id; });
      return '<div class="jb-st" id="jbs' + i + '"><div class="jb-sh"><span class="jb-no">' + (i + 1) + '</span>' +
        '<select data-v="' + i + '.product_id">' + opts(B.services, s.product_id, 'Choose the service of this stage') + '</select>' +
        (sv && sv.vat ? '<span class="meta">VAT ' + sv.vat + '%</span>' : '') + '<span class="sp"></span>' +
        (s.used ? '<span class="meta" title="Quotation lines and job stages using it">used ' + s.used + '×</span>' : '') +
        '<button type="button" class="jb-ib" data-mv="' + i + '" data-d="-1" title="Move up"' + (i ? '' : ' disabled') + '><i class="mdi mdi-arrow-up"></i></button>' +
        '<button type="button" class="jb-ib" data-mv="' + i + '" data-d="1" title="Move down"' + (i < T.stages.length - 1 ? '' : ' disabled') + '><i class="mdi mdi-arrow-down"></i></button>' +
        '<button type="button" class="jb-ib" data-dup="' + i + '" title="Duplicate"><i class="mdi mdi-content-copy"></i></button>' +
        '<button type="button" class="jb-ib del" data-rm="' + i + '" title="' + (s.used ? 'Used by quotations or jobs: switch it off instead' : 'Remove') + '"' + (s.used ? ' disabled' : '') + '><i class="mdi mdi-trash-can-outline"></i></button></div>' +
        '<div class="jb-body"><div class="jb-f">' +
          '<div style="grid-column:span 2"><span class="jb-l">Group</span><select data-v="' + i + '.group_id">' + opts(B.groups, s.group_id, 'No group') + '</select></div>' +
          '<div><span class="jb-l">Standard fee</span><input type="number" step="0.01" min="0" data-v="' + i + '.cost" value="' + (+s.cost || 0) + '"></div>' +
          '<div><span class="jb-l">Days</span><input type="number" min="0" data-v="' + i + '.days" value="' + (+s.days || 0) + '"></div>' +
          '<div style="grid-column:span 2"><span class="jb-l">Starts after</span><input type="text" data-v="' + i + '.prerequisites" value="' + esc(s.prerequisites) + '" placeholder="e.g. publication in the gazette"></div>' +
        '</div><div class="jb-flags">' + tg(i + '.requires_approval', s.requires_approval, 'Client approves before it starts') + tg(i + '.payment_required', s.payment_required, 'Payment required', 'pay') +
          tg(i + '.is_skippable', s.is_skippable, 'Can be skipped') + tg(i + '.include_in_quotation', s.include_in_quotation, 'Shown on the quotation') + tg(i + '.active', !s.active, 'Switched off', 'off') + '</div></div>' +
        '<div class="jb-sec"><h4>Documents to collect</h4>' + s.docs.map(function (d, k) { return '<span class="jb-doc ' + (d.mandatory ? 'req' : '') + '"><input type="text" data-v="' + i + '.docs.' + k + '.name" value="' + esc(d.name) + '" placeholder="Document" style="height:26px;width:170px;border:0;padding:0;background:transparent"><label style="font-size:.68rem;color:#64748b;display:flex;gap:3px;align-items:center"><input type="checkbox" data-b="' + i + '.docs.' + k + '.mandatory"' + (d.mandatory ? ' checked' : '') + '> required</label><button type="button" data-rm="' + i + '.docs.' + k + '"><i class="mdi mdi-close"></i></button></span>'; }).join('') + '<button type="button" class="jb-add" data-add="' + i + '.docs">+ Document</button></div>' +
        '<div class="jb-sec"><h4>Tasks, in order</h4>' + (s.tasks.length ? s.tasks.map(function (t, k) { return taskHtml(i, k, t); }).join('') : '<div class="jb-empty" style="padding:10px">No tasks yet.</div>') + '<button type="button" class="jb-add" data-add="' + i + '.tasks">+ Task</button></div>' +
      '</div>';
    }).join('') : '<div class="jb-card"><div class="jb-empty">No stages yet. Add the first stage: e.g. Trademark search, then Filing, Publication, Registration.</div></div>';
    totals();
  }
  function totals() {
    var t = 0, d = 0, f = 0; T.stages.forEach(function (s) { t += s.tasks.length; d += +s.days || 0; f += +s.cost || 0; });
    document.getElementById('kSt').textContent = T.stages.length; document.getElementById('kTk').textContent = t; document.getElementById('kDy').textContent = d; document.getElementById('kFe').textContent = fmt(f);
  }
  // path helpers: "0.tasks.2.name" relative to T.stages
  function walk(path) { var parts = path.split('.'), o = T.stages; for (var i = 0; i < parts.length - 1; i++) o = o[isNaN(parts[i]) ? parts[i] : +parts[i]]; return [o, isNaN(parts[parts.length - 1]) ? parts[parts.length - 1] : +parts[parts.length - 1]]; }
  var box = document.getElementById('jbStages');
  box.addEventListener('input', function (e) {
    var el = e.target, p = el.dataset.v; if (!p) return; var w = walk(p); w[0][w[1]] = el.value; mark();
    if (/\.cost$|\.days$/.test(p) && p.split('.').length === 2) totals();
  });
  box.addEventListener('change', function (e) {
    var el = e.target;
    if (el.dataset.b) { var w = walk(el.dataset.b); w[0][w[1]] = /\.active$/.test(el.dataset.b) && el.dataset.b.split('.').length === 2 ? !el.checked : el.checked; mark(); if (/alert_required$/.test(el.dataset.b)) render(); return; }
    if (el.dataset.v && /\.product_id$/.test(el.dataset.v)) {
      var s = T.stages[+el.dataset.v.split('.')[0]], sv = B.services.find(function (x) { return +x.id === +el.value; });
      if (sv && !(+s.cost) && sv.price) s.cost = sv.price; render();
    }
    if (el.dataset.v && /field_type$/.test(el.dataset.v)) render();
  });
  box.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.dataset.more) { open[b.dataset.more] = !open[b.dataset.more]; render(); return; }
    if (b.dataset.add) {
      var w = walk(b.dataset.add + '.x'), list = w[0], kind = b.dataset.add.split('.').pop();
      list.push(kind === 'tasks' ? newTask() : kind === 'docs' ? { id: null, name: '', mandatory: false } : kind === 'forms' ? { id: null, field_name: '', field_type: 'text', options: '', required: false, alert_required: false, alert_value: '' } :
        kind === 'reports' ? { id: null, report_id: '' } : kind === 'checklists' ? { id: null, name: '', validity_required: false } : { id: null, name: '' });
      if (kind === 'tasks') open[b.dataset.add.split('.')[0] + ':' + (list.length - 1)] = false;
      mark(); render();
      var ins = box.querySelectorAll('[data-v^="' + b.dataset.add + '.' + (list.length - 1) + '."]'); if (ins.length) { var f = Array.prototype.find.call(ins, function (x) { return x.tagName === 'INPUT'; }); if (f) f.focus(); }
      return;
    }
    if (b.dataset.rm) {
      var w2 = walk(b.dataset.rm); var item = w2[0][w2[1]];
      if (b.dataset.rm.indexOf('.') < 0 && !confirm('Remove this stage with its tasks?')) return;
      if (/\.tasks\.\d+$/.test(b.dataset.rm) && item.name && !confirm('Remove the task "' + item.name + '"?')) return;
      w2[0].splice(w2[1], 1); open = {}; mark(); render(); return;
    }
    if (b.dataset.mv) { var w3 = walk(b.dataset.mv), j = w3[1] + +b.dataset.d, a = w3[0]; if (j < 0 || j >= a.length) return; var tmp = a[w3[1]]; a[w3[1]] = a[j]; a[j] = tmp; open = {}; mark(); render(); return; }
    if (b.dataset.dup) {
      var src = T.stages[+b.dataset.dup], c = JSON.parse(JSON.stringify(src));
      (function strip(o) { if (Array.isArray(o)) o.forEach(strip); else if (o && typeof o === 'object') { if ('id' in o) o.id = null; Object.keys(o).forEach(function (k) { strip(o[k]); }); } })(c); c.used = 0;
      T.stages.splice(+b.dataset.dup + 1, 0, c); mark(); render();
    }
  });
  document.getElementById('jbAddStage').addEventListener('click', function () { T.stages.push(newStage()); mark(); render(); var l = document.getElementById('jbs' + (T.stages.length - 1)); if (l) l.scrollIntoView({ behavior: 'smooth', block: 'center' }); });

  document.getElementById('jbSave').addEventListener('click', function () {
    var err = document.getElementById('jbErr'), btn = this; err.style.display = 'none';
    var payload = { name: document.getElementById('jbName').value.trim(), description: document.getElementById('jbDesc').value.trim(), active: document.getElementById('jbActive').checked, stages: T.stages };
    var problems = [];
    if (!payload.name) problems.push('Give the job type a name.');
    if (!T.stages.length) problems.push('Add at least one stage.');
    T.stages.forEach(function (s, i) { if (!s.product_id) problems.push('Stage ' + (i + 1) + ': choose its service.'); s.tasks.forEach(function (t, k) { if (!String(t.name || '').trim()) problems.push('Stage ' + (i + 1) + ', task ' + (k + 1) + ': give it a name.'); }); });
    if (problems.length) { err.innerHTML = problems.map(esc).join('<br>'); err.style.display = ''; window.scrollTo({ top: 0, behavior: 'smooth' }); return; }
    btn.disabled = true;
    fetch(B.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify(payload) })
      .then(function (r) { return r.json().then(function (j) { return [r.ok, j]; }); })
      .then(function (x) {
        if (x[0] && x[1].ok) { dirty = false; location.href = x[1].url; return; }
        var m = esc(x[1].message || 'Could not save.'); if (x[1].errors) m = Object.values(x[1].errors).flat().map(esc).join('<br>');
        err.innerHTML = m; err.style.display = ''; window.scrollTo({ top: 0, behavior: 'smooth' }); btn.disabled = false;
      }).catch(function () { err.textContent = 'Could not save. Check the connection and try again.'; err.style.display = ''; btn.disabled = false; });
  });
  render();
})();
</script>
@endsection
