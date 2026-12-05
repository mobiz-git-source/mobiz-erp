@extends('layouts.layout')
@section('content')
{{-- (2026-11-18) modern menu access page: sections as cards with tick-all, search, counts, and the user's
     home page (one of their dashboards). Same form fields as before: menu_details[], primary[id], user_id. --}}
@include('partials.mz-style')
@php
  $groups = $menus->groupBy('primary_name');
  $total = $menus->count();
  $ticked = $menus->where('checked', 1)->count();
  $isAdminUser = (int) ($targetUser->is_shop_admin ?? 0) === 1;
@endphp
<style>
  .ma-bar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:14px 16px; border-bottom:1px solid var(--line); position:sticky; top:0; background:#fff; z-index:5; border-radius:14px 14px 0 0; }
  .ma-bar input[type=search] { height:36px; width:280px; max-width:100%; border:1px solid var(--line); border-radius:8px; padding:0 12px; font-size:.84rem; }
  .ma-bar input[type=search]:focus { outline:none; border-color:var(--accent); box-shadow:var(--mz-focus-ring); }
  .ma-bar .lnk { border:1px solid var(--line); background:#fff; border-radius:8px; height:34px; padding:0 12px; font-size:.78rem; font-weight:700; color:#374151; cursor:pointer; }
  .ma-bar .lnk:hover { border-color:#c7cbf5; color:#4338ca; }
  .ma-bar .cnt { margin-left:auto; font-size:.8rem; font-weight:800; color:#4338ca; background:#eef2ff; border-radius:999px; padding:4px 12px; }
  .ma-home { margin:14px 16px 0; padding:12px 14px; border-radius:12px; background:#f5f6ff; border:1px solid #e0e7ff; display:flex; gap:14px; align-items:center; flex-wrap:wrap; font-size:.84rem; }
  .ma-home b { color:#3730a3; }
  .ma-home .now { font-weight:800; color:#111827; }
  .ma-home label { display:inline-flex; align-items:center; gap:6px; cursor:pointer; font-weight:600; color:#4b5563; }
  .ma-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(290px, 1fr)); gap:14px; padding:16px; }
  .ma-sec { border:1px solid var(--line); border-radius:12px; overflow:hidden; background:#fff; }
  .ma-sec-h { display:flex; align-items:center; gap:10px; padding:10px 12px; background:#f8f9fc; border-bottom:1px solid var(--line); cursor:pointer; user-select:none; }
  .ma-sec-h b { flex:1; font-size:.88rem; }
  .ma-sec-h small { font-size:.72rem; font-weight:800; color:#6b7280; background:#fff; border:1px solid var(--line); border-radius:999px; padding:1px 8px; }
  .ma-sec ul { list-style:none; margin:0; padding:6px 0; }
  .ma-sec li { display:flex; align-items:center; gap:10px; padding:5px 12px; font-size:.84rem; }
  .ma-sec li:hover { background:#fafbff; }
  .ma-sec li label { flex:1; cursor:pointer; margin:0; color:#1f2937; }
  .ma-sec li.off label { color:#9ca3af; }
  .ma-sec input[type=checkbox] { width:16px; height:16px; accent-color:#4f46e5; cursor:pointer; flex:none; }
  .ma-dash { font-size:.66rem; font-weight:800; color:#4338ca; background:#eef2ff; border-radius:999px; padding:1px 7px; white-space:nowrap; }
  .ma-homeopt { display:inline-flex; align-items:center; gap:4px; font-size:.72rem; font-weight:700; color:#6b7280; cursor:pointer; white-space:nowrap; }
  .ma-homeopt input { accent-color:#16a34a; }
  .ma-homeopt.is { color:#15803d; }
  li.off .ma-homeopt { opacity:.35; pointer-events:none; }
  .ma-foot { display:flex; gap:10px; justify-content:flex-end; padding:12px 16px; border-top:1px solid var(--line); position:sticky; bottom:0; background:#fff; border-radius:0 0 14px 14px; }
  .ma-foot .sv { height:38px; padding:0 22px; border:0; border-radius:9px; background:var(--accent); color:#fff; font-weight:800; font-size:.85rem; cursor:pointer; }
  .ma-foot .cn { height:38px; padding:0 18px; border:1px solid var(--line); border-radius:9px; background:#fff; color:#374151; font-weight:700; font-size:.85rem; display:inline-flex; align-items:center; text-decoration:none; }
  .ma-note { margin:14px 16px 0; padding:10px 12px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:.82rem; }
  .ma-none { padding:30px; text-align:center; color:var(--muted); }
</style>

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>Menu access · {{ $targetUser->name }}</h1><p>Tick the screens this user can open, and choose their home page</p></div>
        <div class="mz-right"><a class="mz-hb" href="{{ route('user.index') }}"><i class="mdi mdi-arrow-left"></i> Users</a></div>
      </div>

      @if(session('success'))<div class="mz-alert ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="mz-alert err">{{ session('error') }}</div>@endif

      <div class="mz-card" style="overflow:visible">
        @if($menus->isEmpty())
          <div class="ma-none">No menus are switched on for this company yet. Please contact Mobiz support.</div>
        @else
        <form action="{{ route('menu.store', ['id' => $id]) }}" method="POST" id="maForm">
          @csrf
          <input type="hidden" name="user_id" value="{{ $id }}">
          <input type="hidden" name="store_id" value="{{ Auth::user()->store_id }}">

          <div class="ma-bar">
            <input type="search" id="maQ" placeholder="Search a screen or section..." autocomplete="off">
            <button type="button" class="lnk" data-all="1">Tick all</button>
            <button type="button" class="lnk" data-all="0">Untick all</button>
            <button type="button" class="lnk" id="maExpand">Only ticked</button>
            <span class="cnt"><span id="maTicked">{{ $ticked }}</span> of {{ $total }} screens</span>
          </div>

          @if($isAdminUser)
            <div class="ma-note">This user is a shop admin: they see every menu switched on for the company, whatever is ticked here. The home page below still applies.</div>
          @endif

          @if($hasHomeCol)
          <div class="ma-home">
            <span><b>Home page</b> · opens after sign-in and from "Home":</span>
            <span class="now" id="maHomeNow"></span>
            <label><input type="radio" name="home_menu_id" value="" {{ $homeMenuId ? '' : 'checked' }}> Main dashboard</label>
            <span style="color:#6b7280;font-size:.78rem">or pick <b>Home</b> on a ticked dashboard below</span>
          </div>
          @endif

          <div class="ma-grid" id="maGrid">
            @foreach($groups as $section => $items)
              @php $slug = \Illuminate\Support\Str::slug($section); @endphp
              <div class="ma-sec" data-sec="{{ strtolower($section) }}">
                <div class="ma-sec-h">
                  <input type="checkbox" class="ma-all" data-sec="{{ $slug }}" aria-label="All of {{ $section }}">
                  <b>{{ $section }}</b>
                  <small><span class="ma-n">{{ $items->where('checked', 1)->count() }}</span>/{{ $items->count() }}</small>
                </div>
                <ul>
                  @foreach($items as $m)
                    <li class="{{ $m->checked ? '' : 'off' }}" data-name="{{ strtolower($m->secondary) }}">
                      <input type="checkbox" class="ma-item" data-sec="{{ $slug }}" name="menu_details[]" id="menu_{{ $m->id }}" value="{{ $m->id }}" {{ $m->checked ? 'checked' : '' }}>
                      <input type="hidden" name="primary[{{ $m->id }}]" value="{{ $m->primary_id }}">
                      <label for="menu_{{ $m->id }}">{{ $m->secondary }}</label>
                      @if((int) $m->is_dashboard === 1)
                        <span class="ma-dash">Dashboard</span>
                        @if($hasHomeCol)
                          <label class="ma-homeopt {{ $homeMenuId === (int) $m->id ? 'is' : '' }}" title="Make this the user's home page">
                            <input type="radio" name="home_menu_id" value="{{ $m->id }}" data-label="{{ $section }} › {{ $m->secondary }}" {{ $homeMenuId === (int) $m->id ? 'checked' : '' }}> Home
                          </label>
                        @endif
                      @endif
                    </li>
                  @endforeach
                </ul>
              </div>
            @endforeach
          </div>

          <div class="ma-foot">
            <a class="cn" href="{{ route('user.index') }}">Cancel</a>
            <button type="submit" class="sv">Save access</button>
          </div>
        </form>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  var grid = document.getElementById('maGrid'); if (!grid) return;
  var items = [].slice.call(grid.querySelectorAll('.ma-item'));
  var onlyTicked = false;

  function sync() {
    grid.querySelectorAll('.ma-sec').forEach(function (sec) {
      var boxes = [].slice.call(sec.querySelectorAll('.ma-item')), on = boxes.filter(function (b) { return b.checked; }).length;
      var all = sec.querySelector('.ma-all');
      all.checked = on === boxes.length && on > 0; all.indeterminate = on > 0 && on < boxes.length;
      sec.querySelector('.ma-n').textContent = on;
    });
    items.forEach(function (b) {
      var li = b.closest('li'); li.classList.toggle('off', !b.checked);
      var r = li.querySelector('input[name=home_menu_id]');
      if (r && !b.checked && r.checked) { r.checked = false; var none = document.querySelector('input[name=home_menu_id][value=""]'); if (none) none.checked = true; }
    });
    document.getElementById('maTicked').textContent = items.filter(function (b) { return b.checked; }).length;
    var cur = document.querySelector('input[name=home_menu_id]:checked'), now = document.getElementById('maHomeNow');
    document.querySelectorAll('.ma-homeopt').forEach(function (l) { l.classList.toggle('is', !!l.querySelector('input:checked')); });
    if (now) now.textContent = cur && cur.value ? cur.getAttribute('data-label') : 'Main dashboard';
    filter();
  }
  function filter() {
    var q = (document.getElementById('maQ').value || '').trim().toLowerCase();
    grid.querySelectorAll('.ma-sec').forEach(function (sec) {
      var secHit = q && sec.getAttribute('data-sec').indexOf(q) >= 0, shown = 0;
      sec.querySelectorAll('li').forEach(function (li) {
        var ok = (!q || secHit || li.getAttribute('data-name').indexOf(q) >= 0) && (!onlyTicked || li.querySelector('.ma-item').checked);
        li.style.display = ok ? '' : 'none'; if (ok) shown++;
      });
      sec.style.display = shown ? '' : 'none';
    });
  }
  grid.addEventListener('change', function (e) {
    if (e.target.classList.contains('ma-all')) {
      e.target.closest('.ma-sec').querySelectorAll('.ma-item').forEach(function (b) { b.checked = e.target.checked; });
    }
    sync();
  });
  grid.addEventListener('click', function (e) {
    var h = e.target.closest('.ma-sec-h');
    if (h && e.target.tagName !== 'INPUT') { var a = h.querySelector('.ma-all'); a.checked = !a.checked; a.dispatchEvent(new Event('change', { bubbles: true })); }
  });
  document.querySelectorAll('[data-all]').forEach(function (b) {
    b.onclick = function () { var v = b.getAttribute('data-all') === '1'; items.forEach(function (x) { if (x.closest('li').style.display !== 'none') x.checked = v; }); sync(); };
  });
  document.getElementById('maExpand').onclick = function () { onlyTicked = !onlyTicked; this.textContent = onlyTicked ? 'Show all' : 'Only ticked'; filter(); };
  var t; document.getElementById('maQ').addEventListener('input', function () { clearTimeout(t); t = setTimeout(filter, 120); });
  document.addEventListener('change', function (e) { if (e.target.name === 'home_menu_id') sync(); });
  document.getElementById('maForm').addEventListener('submit', function () { var s = this.querySelector('.sv'); s.disabled = true; s.textContent = 'Saving…'; });
  sync();
})();
</script>
@endsection
