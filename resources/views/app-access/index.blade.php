@extends('layouts.layout')
@section('content')
{{-- (2026-12-06) App access: the app icons each app user gets, like the web menu access. --}}
@include('partials.mz-style')
<style>
  .aa-wrap { display:grid; grid-template-columns:300px minmax(0, 1fr); gap:12px; align-items:start; }
  @media (max-width: 1000px) { .aa-wrap { grid-template-columns:1fr; } }
  .aa-users { max-height:calc(100vh - 230px); overflow:auto; }
  .aa-users a { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:9px 14px; border-bottom:1px solid #f1f2f6; color:#0f172a !important; text-decoration:none !important; }
  .aa-users a:hover { background:#f8f9ff; } .aa-users a.on { background:#eef2ff; box-shadow:inset 3px 0 0 var(--accent); }
  .aa-users b { display:block; font-size:.84rem; } .aa-users small { display:block; font-size:.72rem; color:var(--muted); }
  .aa-pill { font-size:.68rem; font-weight:700; padding:2px 8px; border-radius:999px; white-space:nowrap; }
  .aa-pill.own { background:#ede9fe; color:#5b21b6; } .aa-pill.role { background:#f1f5f9; color:#475569; }
  .aa-find { padding:10px 14px; border-bottom:1px solid var(--line); }
  .aa-find input { width:100%; }
  .aa-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border-bottom:1px solid var(--line); }
  .aa-head h3 { margin:0; font-size:1rem; font-weight:800; } .aa-head p { margin:2px 0 0; font-size:.78rem; color:var(--muted); }
  .aa-head .aa-tools { display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
  .aa-in { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.78rem; background:#fff; }
  .aa-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; padding:12px 14px; }
  @media (max-width: 1200px) { .aa-grid { grid-template-columns:1fr; } }
  .aa-scr { border:1px solid var(--line); border-radius:12px; overflow:hidden; }
  .aa-scr h4 { margin:0; padding:9px 12px; background:#f8fafc; border-bottom:1px solid var(--line); font-size:.8rem; font-weight:800; display:flex; justify-content:space-between; align-items:center; }
  .aa-scr h4 small { font-weight:600; color:var(--muted); } .aa-scr h4 .aa-role { color:#3730a3; }
  .aa-scr h4 button { border:0; background:transparent; color:var(--accent); font-size:.72rem; font-weight:700; cursor:pointer; }
  .aa-row { display:grid; grid-template-columns:22px 1fr 120px; gap:8px; align-items:center; padding:7px 12px; border-bottom:1px solid #f4f5f8; }
  .aa-row:last-child { border-bottom:0; }
  .aa-row input[type=checkbox] { width:16px; height:16px; accent-color:var(--accent); cursor:pointer; }
  .aa-row label { margin:0; font-size:.82rem; font-weight:600; cursor:pointer; } .aa-row label small { display:block; font-size:.7rem; color:var(--muted); font-weight:500; }
  .aa-row select { height:28px; border:1px solid #e3e7ef; border-radius:7px; font-size:.74rem; padding:0 6px; background:#fff; }
  .aa-row select:disabled { opacity:.35; }
  .aa-row.moved label small { color:#b45309; font-weight:700; }
  .aa-foot { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border-top:1px solid var(--line); position:sticky; bottom:0; background:#fff; border-radius:0 0 14px 14px; }
  .aa-src { margin:0 0 10px; font-size:.78rem; color:var(--muted); }
  .aa-foot .aa-sum { font-size:.8rem; color:var(--muted); }
  .aa-empty { padding:40px 20px; text-align:center; color:var(--muted); font-size:.86rem; }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>App access</h1><p>Which programs each user has in the mobile app: tick the icons, screen by screen. Access follows the ticks, not the role.</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('user.index') }}"><i class="mdi mdi-account-multiple-outline"></i> Users</a></div>
      </div>
      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      @if(!$ready)
        <div class="mz-card"><div class="aa-empty">Run SQL 26 first (it adds the app access table).</div></div>
      @else
      <div class="aa-wrap">
        <div class="mz-card">
          <div class="aa-find"><input type="search" class="mz-search" id="aaFind" placeholder="Find a user…" autocomplete="off"></div>
          <div class="aa-users" id="aaUsers">
            @forelse($users as $u)
              <a href="{{ route('app-access', ['user' => $u->id]) }}" class="{{ $sel && $sel->id === $u->id ? 'on' : '' }}" data-q="{{ strtolower($u->name . ' ' . $u->email . ' ' . $u->role) }}">
                <span><b>{{ $u->name }}</b><small>{{ $u->email }}</small></span>
                @if(isset($custom[$u->id]))<span class="aa-pill own">{{ $custom[$u->id] }} icons</span>@else<span class="aa-pill role">not set</span>@endif
              </a>
            @empty
              <div class="aa-empty">No app users. Set a user's type to App or Both on Users.</div>
            @endforelse
          </div>
        </div>

        <div class="mz-card">
          @if(!$sel)
            <div class="aa-empty">Pick a user on the left and tick the programs they may use.<br><br>
              <b>not set</b>: the user has no list yet and the app still shows what their old app role showed.</div>
          @elseif(!count($company))
            <div class="aa-empty">No app icons are switched on for this company yet.</div>
          @else
            @php $screensOf = $access['screens']; $nOn = count($on); @endphp
            <form method="post" action="{{ route('app-access.save', $sel->id) }}" id="aaForm">
              @csrf
              <div class="aa-head">
                <div>
                  <h3>{{ $sel->name }}</h3>
                  <p>{!! $access['custom'] ? 'Screens with programs: <b>' . e(implode(', ', $screensOf) ?: 'none') . '</b>'
                    : '<b>Not set yet</b>: ticked below is what the old app role (' . e($sel->role ?: 'none') . ') shows. Save to make it this user\'s list.' !!}</p>
                </div>
                <div class="aa-tools">
                  @if($others->count())
                    <select class="aa-in" id="aaCopyFrom"><option value="">Copy from…</option>@foreach($others as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                  @endif
                </div>
              </div>
              <p class="aa-src">Listed: the {{ count($company) }} program(s) switched on for <b>{{ $companyName ?: 'this company' }}</b> (company #{{ auth()->user()->store_id }}) in the erpadmin icon settings. A program set to No there is not listed and no user gets it.</p>
              <div class="aa-grid">
                @foreach(\App\Services\AppAccess::SCREENS as $scr)
                  @php $list = collect($company)->filter(fn ($i) => $i->screen === $scr); @endphp
                  @continue(!$list->count())
                  <div class="aa-scr">
                    <h4><span>{{ $scr }}{{ $scr === 'Management' ? ' (dashboard, approvals)' : '' }} screen</span>
                      <button type="button" data-all="{{ $scr }}">tick all</button></h4>
                    @foreach($list as $i)
                      @php $isOn = isset($on[$i->id]); $showOn = $on[$i->id] ?? (in_array($scr, $screensOf, true) ? $scr : ($screensOf[0] ?? $scr)); @endphp
                      <div class="aa-row {{ $isOn && $showOn !== $scr ? 'moved' : '' }}">
                        <input type="checkbox" id="aa{{ $i->id }}" data-id="{{ $i->id }}" data-scr="{{ $scr }}" {{ $isOn ? 'checked' : '' }}>
                        <label for="aa{{ $i->id }}">{{ $i->name }}<small>{{ $isOn && $showOn !== $scr ? 'shown on ' . $showOn . ' · ' : '' }}#{{ $i->id }}{{ $i->url ? ' · ' . $i->url : '' }}</small></label>
                        <select name="icons[{{ $i->id }}]" {{ $isOn ? '' : 'disabled' }} title="The screen it shows on">
                          @foreach(\App\Services\AppAccess::SCREENS as $s2)<option value="{{ $s2 }}" {{ $showOn === $s2 ? 'selected' : '' }}>on {{ $s2 }}</option>@endforeach
                        </select>
                      </div>
                    @endforeach
                  </div>
                @endforeach
              </div>
              <div class="aa-foot">
                <span class="aa-sum"><b id="aaN">{{ $nOn }}</b> program(s) ticked. Until the app update, an icon shows only on a screen the user's old app role opens.</span>
                <span style="display:flex;gap:6px">
                  @if($access['custom'])<button type="submit" class="mz-btn" form="aaReset" title="Remove this user's list (the old app role applies again)">Clear list</button>@endif
                  <button type="submit" class="mz-btn pri"><i class="mdi mdi-content-save-outline"></i> Save for {{ $sel->name }}</button>
                </span>
              </div>
            </form>
            <form method="post" action="{{ route('app-access.reset', $sel->id) }}" id="aaReset" onsubmit="return confirm('Remove the list of {{ addslashes($sel->name) }}? The old app role applies again.')">@csrf</form>
            <form method="post" action="{{ route('app-access.copy', $sel->id) }}" id="aaCopy">@csrf<input type="hidden" name="from" id="aaCopyId"></form>
          @endif
        </div>
      </div>
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var f = document.getElementById('aaFind');
  if (f) f.addEventListener('input', function () { var q = this.value.toLowerCase().trim(); document.querySelectorAll('#aaUsers a').forEach(function (a) { a.style.display = !q || a.dataset.q.indexOf(q) >= 0 ? '' : 'none'; }); });
  var form = document.getElementById('aaForm');
  if (!form) return;
  function sync(cb) {
    var row = cb.closest('.aa-row'), sel = row.querySelector('select');
    sel.disabled = !cb.checked;
    row.classList.toggle('moved', cb.checked && sel.value !== cb.dataset.scr);
    row.querySelector('label small').textContent = cb.checked && sel.value !== cb.dataset.scr ? 'shown on ' + sel.value : '';
    document.getElementById('aaN').textContent = form.querySelectorAll('.aa-row input[type=checkbox]:checked').length;
  }
  form.addEventListener('change', function (e) {
    if (e.target.matches('.aa-row input[type=checkbox]')) sync(e.target);
    if (e.target.matches('.aa-row select')) sync(e.target.closest('.aa-row').querySelector('input[type=checkbox]'));
  });
  form.addEventListener('click', function (e) {
    var b = e.target.closest('[data-all]'); if (!b) return;
    var boxes = form.querySelectorAll('.aa-row input[data-scr="' + b.dataset.all + '"]'), all = Array.prototype.every.call(boxes, function (c) { return c.checked; });
    boxes.forEach(function (c) { c.checked = !all; sync(c); }); b.textContent = all ? 'tick all' : 'untick all';
  });
  var cp = document.getElementById('aaCopyFrom');
  if (cp) cp.addEventListener('change', function () { if (!this.value) return; if (confirm('Give this user the same icons as ' + this.options[this.selectedIndex].text + '?')) { document.getElementById('aaCopyId').value = this.value; document.getElementById('aaCopy').submit(); } else this.value = ''; });
})();
</script>
@endsection
