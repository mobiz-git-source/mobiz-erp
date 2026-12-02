@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => $users])
@php
    $m = \Carbon\Carbon::parse($month);
    $shootRows = $shoots->map(fn ($s) => [
        'id' => $s->id, 'project_id' => $s->project_id, 'title' => $s->title, 'date' => $s->shoot_date,
        'start' => $s->start_time ? substr($s->start_time, 0, 5) : '', 'end' => $s->end_time ? substr($s->end_time, 0, 5) : '',
        'location' => $s->location, 'status' => $s->status, 'notes' => $s->notes,
        'crew' => ($crew[$s->id] ?? collect())->pluck('user_id')->values(),
        'deliverables' => ($linked[$s->id] ?? collect())->map(fn ($d) => ['id' => $d->id, 'title' => $d->title, 'status' => $d->status])->values(),
    ])->values();
@endphp
<style>
  .sh-cal { display:grid; grid-template-columns:repeat(7, minmax(0,1fr)); gap:6px; }
  .sh-cal .sh-wd { font-size:.68rem; font-weight:700; text-transform:uppercase; color:var(--muted); text-align:center; }
  .sh-day { background:#fff; border:1px solid var(--line); border-radius:10px; min-height:104px; padding:6px; display:flex; flex-direction:column; gap:4px; cursor:pointer; }
  .sh-day:hover { border-color:#c9cfe0; }
  .sh-day.out { background:transparent; opacity:.5; }
  .sh-day.today { border-color:var(--accent); box-shadow:0 0 0 2px #e0e3ff; }
  .sh-day .sh-dn { font-size:.72rem; font-weight:700; color:var(--muted); }
  .sh-ev { font-size:.72rem; font-weight:600; padding:4px 6px; border-radius:6px; background:#ffe4ea; color:#be123c; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .sh-ev.done { background:var(--good-soft); color:var(--good); } .sh-ev.cancelled { background:var(--soft); color:var(--muted); text-decoration:line-through; }
  .sh-nav { display:flex; gap:8px; align-items:center; margin-bottom:12px; }
  .sh-checks { display:flex; flex-wrap:wrap; gap:6px; max-height:160px; overflow:auto; }
  .sh-checks label { display:flex; gap:6px; align-items:center; border:1px solid var(--line); border-radius:99px; padding:4px 10px; font-size:.78rem; cursor:pointer; }
  .sh-checks input { width:14px; height:14px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>Shoots · {{ $m->format('F Y') }}</h1><p>Book shoots with crew and the videos they cover. Marking a shoot done moves those videos to the next stage.</p></div>
        <div class="mz-right">
          <button class="mz-hb solid" type="button" id="shNew"><i class="mdi mdi-plus"></i> New shoot</button>
          @include('partials.back-link', ['url' => route('pm.dashboard')])
        </div>
      </div>
      @include('pm._nav')
      <div class="sh-nav">
        <a class="pm-btn sm" href="{{ route('pm.shoots', ['month' => $m->copy()->subMonth()->format('Y-m')]) }}">‹ {{ $m->copy()->subMonth()->format('M') }}</a>
        <a class="pm-btn sm" href="{{ route('pm.shoots') }}">This month</a>
        <a class="pm-btn sm" href="{{ route('pm.shoots', ['month' => $m->copy()->addMonth()->format('Y-m')]) }}">{{ $m->copy()->addMonth()->format('M') }} ›</a>
      </div>
      <div class="sh-cal" id="shCal"></div>
    </div>
  </div>
</div>

<div class="pm-md" id="shMd">
  <div class="pm-md-bg" data-close></div>
  <div class="pm-md-c" style="width:min(640px,100%)">
    <div class="pm-md-h"><span id="shT">Shoot</span><button class="pm-x" data-close>×</button></div>
    <div class="pm-md-b">
      <div class="pm-grid2">
        <div><span class="pm-lbl">Project</span><select class="fc" id="shProject">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->code }} · {{ $p->name }}</option>@endforeach</select></div>
        <div><span class="pm-lbl">Title</span><input class="fc" id="shTitle" maxlength="150" placeholder="e.g. Studio shoot — November reels"></div>
        <div><span class="pm-lbl">Date</span><input class="fc" type="date" id="shDate"></div>
        <div class="pm-grid2"><div><span class="pm-lbl">From</span><input class="fc" type="time" id="shStart"></div><div><span class="pm-lbl">To</span><input class="fc" type="time" id="shEnd"></div></div>
        <div><span class="pm-lbl">Location</span><input class="fc" id="shLoc" maxlength="255"></div>
        <div><span class="pm-lbl">Status</span><select class="fc" id="shStatus"><option value="planned">Planned</option><option value="done">Done</option><option value="cancelled">Cancelled</option></select></div>
      </div>
      <div><span class="pm-lbl">Crew</span><div class="sh-checks" id="shCrew">@foreach($users as $u)<label><input type="checkbox" value="{{ $u->id }}"> {{ $u->name }}</label>@endforeach</div></div>
      <div><span class="pm-lbl">Videos covered</span><div class="sh-checks" id="shDel"></div></div>
      <div><span class="pm-lbl">Notes</span><textarea class="fc" id="shNotes" rows="2"></textarea></div>
    </div>
    <div class="pm-md-f"><button class="pm-btn bad" id="shDelete" hidden>Delete</button><span style="flex:1"></span><button class="pm-btn" data-close>Cancel</button><button class="pm-btn pri" id="shSave">Save shoot</button></div>
  </div>
</div>
<script>
(function () {
  const SHOOTS = {!! json_encode($shootRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, CAND = {!! json_encode($candidates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, FROM = {!! json_encode($from, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, MONTH = {!! json_encode($month, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const R = { save: {!! json_encode(route('pm.shoots.save'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, del: {!! json_encode(route('pm.shoots.delete', '__ID__'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!} };
  const esc = PM.esc, $ = (id) => document.getElementById(id);
  let cur = null;

  function cal() {
    const base = new Date(MONTH + 'T00:00:00'), start = new Date(FROM + 'T00:00:00');
    const z = (n) => String(n).padStart(2, '0'), key = (d) => d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
    let h = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map(d => '<div class="sh-wd">' + d + '</div>').join('');
    for (let i = 0; i < 42; i++) {
      const d = new Date(start); d.setDate(start.getDate() + i);
      if (i >= 35 && i % 7 === 0 && d.getMonth() !== base.getMonth()) break;
      const k = key(d);
      h += '<div class="sh-day' + (d.getMonth() !== base.getMonth() ? ' out' : '') + (k === PM.TODAY ? ' today' : '') + '" data-day="' + k + '"><span class="sh-dn">' + d.getDate() + '</span>' +
        SHOOTS.filter(s => s.date === k).map(s => '<div class="sh-ev ' + s.status + '" data-shoot="' + s.id + '" title="' + esc(s.title + (s.location ? ' · ' + s.location : '')) + '">' + (s.start ? s.start + ' ' : '') + esc(s.title) + '</div>').join('') + '</div>';
    }
    $('shCal').innerHTML = h;
  }
  function delList(projectId, linked) {
    const ids = new Set((linked || []).map(d => d.id));
    const opts = CAND.filter(c => String(c.project_id) === String(projectId) && (!c.shoot_id || (cur && c.shoot_id === cur.id)));
    (linked || []).forEach(d => { if (!opts.find(o => o.id === d.id)) opts.push({ id: d.id, title: d.title }); });
    $('shDel').innerHTML = opts.length ? opts.map(o => '<label><input type="checkbox" value="' + o.id + '"' + (ids.has(o.id) ? ' checked' : '') + '> ' + esc(o.title) + '</label>').join('') : '<span class="mz-sub">No videos of this project are waiting for a shoot.</span>';
  }
  function open(s, day) {
    cur = s || null;
    $('shT').textContent = s ? 'Edit shoot' : 'New shoot';
    $('shProject').value = s ? s.project_id : ($('shProject').value || '');
    $('shTitle').value = s ? s.title : ''; $('shDate').value = s ? s.date : (day || PM.TODAY);
    $('shStart').value = s ? s.start : ''; $('shEnd').value = s ? s.end : ''; $('shLoc').value = s ? (s.location || '') : '';
    $('shStatus').value = s ? s.status : 'planned'; $('shNotes').value = s ? (s.notes || '') : '';
    $('shCrew').querySelectorAll('input').forEach(c => c.checked = !!(s && s.crew.map(String).includes(c.value)));
    delList($('shProject').value, s ? s.deliverables : []);
    $('shDelete').hidden = !s;
    $('shMd').classList.add('show');
  }
  $('shProject').addEventListener('change', () => delList($('shProject').value, cur && String(cur.project_id) === $('shProject').value ? cur.deliverables : []));
  $('shCal').addEventListener('click', e => {
    const ev = e.target.closest('[data-shoot]'); if (ev) return open(SHOOTS.find(s => String(s.id) === ev.dataset.shoot));
    const d = e.target.closest('[data-day]'); if (d) open(null, d.dataset.day);
  });
  $('shNew').addEventListener('click', () => open(null));
  $('shMd').addEventListener('click', e => { if (e.target.closest('[data-close]')) $('shMd').classList.remove('show'); });
  $('shSave').addEventListener('click', async function () {
    if (!$('shTitle').value.trim()) return PM.toast('Give the shoot a title.', 'bad');
    this.disabled = true;
    try {
      await PM.post(R.save, {
        id: cur ? cur.id : null, project_id: +$('shProject').value, title: $('shTitle').value.trim(), shoot_date: $('shDate').value,
        start_time: $('shStart').value || null, end_time: $('shEnd').value || null, location: $('shLoc').value || null,
        status: $('shStatus').value, notes: $('shNotes').value || null,
        crew: [...$('shCrew').querySelectorAll('input:checked')].map(c => +c.value),
        deliverables: [...$('shDel').querySelectorAll('input:checked')].map(c => +c.value),
      });
      PM.toast('Shoot saved', 'ok'); setTimeout(() => location.reload(), 500);
    } catch (er) { PM.toast(er.message, 'bad'); this.disabled = false; }
  });
  $('shDelete').addEventListener('click', async function () {
    if (!cur || !confirm('Delete this shoot? Linked videos are unlinked, nothing else changes.')) return;
    try { await PM.post(R.del.replace('__ID__', cur.id)); location.reload(); } catch (er) { PM.toast(er.message, 'bad'); }
  });
  cal();
})();
</script>
@endsection
