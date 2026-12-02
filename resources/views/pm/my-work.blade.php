@extends('layouts.layout')
@section('content')
@include('pm._ui', ['users' => $users])
<style>
  .mw-grp { margin-bottom:16px; }
  .mw-grp h3 { font-size:.86rem; margin:0 0 8px; display:flex; gap:8px; align-items:center; }
  .mw-list { display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:10px; }
  .mw-list .pm-card .pm-cp { font-size:.74rem; color:var(--muted); margin-top:2px; }
</style>
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz pm">
      <div class="mz-hero">
        <div><h1>{{ (int) $uid === (int) Auth::id() ? 'My work' : 'Work · ' . optional($users->firstWhere('id', $uid))->name }}</h1>
          <p>Open deliverables assigned {{ (int) $uid === (int) Auth::id() ? 'to you' : '' }} · {{ number_format($minutesWeek / 60, 1) }} h logged this week</p></div>
        <div class="mz-right">
          <select class="fc" style="width:auto;height:34px" onchange="location.href='{{ route('pm.my-work') }}?user='+this.value">
            @foreach($users as $u)<option value="{{ $u->id }}" @selected((int) $u->id === (int) $uid)>{{ $u->name }}</option>@endforeach
          </select>
          @include('partials.back-link', ['url' => route('pm.dashboard')])
        </div>
      </div>
      @include('pm._nav')
      <div id="mwBody"></div>
    </div>
  </div>
</div>
<script>
(function () {
  const ROWS = {!! json_encode($rows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}, REVIEWS = {!! json_encode($reviews, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
  const esc = PM.esc, T = PM.TODAY;
  const week = (() => { const d = new Date(); d.setDate(d.getDate() + 7); return d.toISOString().slice(0, 10); })();
  const card = (r) => '<div class="pm-card" data-id="' + r.id + '" style="--c:' + esc(r.color) + '"><div class="pm-ct">' + esc(r.title) + '</div><div class="pm-cp">' + esc(r.code + ' · ' + r.project + ' · ' + r.type) + '</div><div class="pm-cm">' + PM.badges(r) + '</div></div>';
  function render() {
    const groups = [
      ['To review (your projects)', REVIEWS, 'pm-tag warn'],
      ['Overdue', ROWS.filter(r => r.overdue), 'pm-tag bad'],
      ['Due today', ROWS.filter(r => !r.overdue && r.due === T), 'pm-tag warn'],
      ['Next 7 days', ROWS.filter(r => r.due && r.due > T && r.due <= week), 'pm-tag'],
      ['Later', ROWS.filter(r => r.due && r.due > week), 'pm-tag'],
      ['No due date', ROWS.filter(r => !r.due), 'pm-tag'],
    ].filter(g => g[1].length);
    document.getElementById('mwBody').innerHTML = groups.length ? groups.map(g => '<div class="mw-grp"><h3>' + g[0] + ' <span class="' + g[2] + '">' + g[1].length + '</span></h3><div class="mw-list">' +
      g[1].sort((a, b) => String(a.due || '9').localeCompare(String(b.due || '9'))).map(card).join('') + '</div></div>').join('')
      : '<div class="mz-card"><div class="pm-empty">Nothing open — all clear.</div></div>';
  }
  const upsert = (row) => {
    [ROWS, REVIEWS].forEach(list => { const i = list.findIndex(r => r.id === row.id); if (i >= 0) list.splice(i, 1); });
    if (row.status === 'active' && String(row.assignee_id) === {!! json_encode((string) $uid, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}) ROWS.push(row);
    if (row.status === 'active' && row.kind === 'internal_review' && String(row.am_id) === {!! json_encode((string) $uid, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}) REVIEWS.push(row);
    render();
  };
  document.getElementById('mwBody').addEventListener('click', e => { const c = e.target.closest('[data-id]'); if (c) PM.open(c.dataset.id, upsert); });
  render();
})();
</script>
@endsection
