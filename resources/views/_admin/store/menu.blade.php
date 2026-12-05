@extends('admin::layouts.layout')
@section('content')
{{-- (2026-11-25) Company menus: sections as cards, search, tick a section at once; the Group section only for a group --}}
<style>
  .mx { --line:#e6e8f0; --muted:#6b7280; --accent:#4f46e5; }
  .mx-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:16px 22px; margin-bottom:12px; }
  .mx-hero h1 { margin:0; font-size:1.25rem; font-weight:800; color:#fff; } .mx-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .mx-hero a { color:#fff; text-decoration:underline; font-size:.85rem; }
  .mx-bar { position:sticky; top:60px; z-index:5; display:flex; gap:8px; align-items:center; flex-wrap:wrap; background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 12px; margin-bottom:12px; }
  .mx-bar input[type=search] { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 12px; min-width:260px; }
  .mx-btn { height:34px; border:1px solid #e3e7ef; background:#fff; border-radius:9px; padding:0 12px; font-size:.8rem; font-weight:600; color:#374151; cursor:pointer; }
  .mx-btn.pri { background:var(--accent); border-color:var(--accent); color:#fff; }
  .mx-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:12px; }
  .mx-sec { background:#fff; border:1px solid var(--line); border-radius:12px; overflow:hidden; }
  .mx-sec.grp { border-color:#c7d2fe; box-shadow:0 0 0 1px #e0e7ff inset; }
  .mx-sec h4 { margin:0; padding:9px 12px; font-size:.86rem; font-weight:800; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--line); background:#f8f9fc; }
  .mx-sec h4 label { margin:0; display:flex; gap:7px; align-items:center; cursor:pointer; }
  .mx-sec h4 small { color:var(--muted); font-weight:600; }
  .mx-sec ul { list-style:none; margin:0; padding:6px 12px 10px; }
  .mx-sec li label { display:flex; gap:7px; align-items:flex-start; margin:0; padding:3px 0; font-size:.84rem; cursor:pointer; }
  .mx-sec li small { color:var(--muted); font-size:.7rem; margin-left:auto; }
  .mx.only-group .mx-sec.other { display:none; }
</style>
@php $sections = $menus->groupBy('primary_id'); $on = $menus->where('checked', 1)->count(); @endphp
<div class="main-panel">
  <div class="content-wrapper mx {{ $isGroup ? 'only-group' : '' }}" id="mxWrap">
    <div class="mx-hero">
      <div><h1>Menus · {{ $store->name ?? ('#' . $id) }}</h1><p>What this company can open. Users then get their own selection in User Access.@if($isGroup) This company is a <b>group</b>: only the Group menus are shown.@endif</p></div>
      <a href="{{ route('admin.store.index') }}">← Companies</a>
    </div>
    @if($message = Session::get('success'))<div class="alert alert-success">{{ $message }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form action="{{ route('admin.menu.store') }}" method="POST">
      @csrf
      <input type="hidden" name="store_id" value="{{ $id }}">
      <div class="mx-bar">
        <input type="search" id="mxQ" placeholder="Search menus…">
        <span class="text-muted" style="font-size:.82rem"><b id="mxOn">{{ $on }}</b> of {{ $menus->count() }} ticked</span>
        @if($isGroup)<button type="button" class="mx-btn" id="mxOther">Show the other sections <span class="text-muted">({{ $menus->where('primary_name', '!=', 'Group')->where('checked', 1)->count() }} ticked)</span></button>@endif
        <button type="button" class="mx-btn" id="mxAll">Tick all</button>
        <button type="button" class="mx-btn" id="mxNone">Untick all</button>
        <button type="submit" class="mx-btn pri" style="margin-left:auto"><i class="mdi mdi-content-save"></i> Save</button>
      </div>
      <div class="mx-grid">
        @foreach($sections as $primaryId => $group)
          @php $name = $group->first()->primary_name ?? 'Other'; @endphp
          <div class="mx-sec {{ $name === 'Group' ? 'grp' : 'other' }}" data-sec>
            <h4><label><input type="checkbox" class="mx-secall" {{ $group->every(fn ($m) => $m->checked) ? 'checked' : '' }}> {{ $name }}</label><small><span data-c>{{ $group->where('checked', 1)->count() }}</span>/{{ $group->count() }}</small></h4>
            <ul>
              @foreach($group as $menu)
                <li data-text="{{ strtolower($name . ' ' . $menu->secondary . ' ' . $menu->url) }}">
                  <label><input type="checkbox" class="mx-cb" name="menu_details[]" value="{{ $menu->id }}" data-url="{{ $menu->url }}" {{ $menu->checked ? 'checked' : '' }}> {{ $menu->secondary }}<small>{{ $menu->url }}</small></label>
                  <input type="hidden" name="primary[{{ $menu->id }}]" value="{{ $menu->primary_id }}">
                </li>
              @endforeach
            </ul>
          </div>
        @endforeach
      </div>
    </form>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var cbs = Array.prototype.slice.call(document.querySelectorAll('.mx-cb'));
  function counts() {
    document.querySelectorAll('[data-sec]').forEach(function (s) {
      var c = s.querySelectorAll('.mx-cb'), n = s.querySelectorAll('.mx-cb:checked').length;
      s.querySelector('[data-c]').textContent = n; s.querySelector('.mx-secall').checked = n === c.length && n > 0;
    });
    document.getElementById('mxOn').textContent = cbs.filter(function (c) { return c.checked; }).length;
  }
  cbs.forEach(function (c) { c.addEventListener('change', counts); });
  document.querySelectorAll('.mx-secall').forEach(function (a) {
    a.addEventListener('change', function () { a.closest('[data-sec]').querySelectorAll('.mx-cb').forEach(function (c) { if (c.closest('li').style.display !== 'none') c.checked = a.checked; }); counts(); });
  });
  function vis(c) { return c.offsetParent !== null; }
  document.getElementById('mxAll').addEventListener('click', function () { cbs.forEach(function (c) { if (vis(c)) c.checked = true; }); counts(); });
  document.getElementById('mxNone').addEventListener('click', function () { cbs.forEach(function (c) { if (vis(c)) c.checked = false; }); counts(); });
  // a group sees only its Group section; the others stay in the form (their ticks are kept) and can be shown
  var ot = document.getElementById('mxOther');
  if (ot) ot.addEventListener('click', function () {
    var w = document.getElementById('mxWrap'), on = w.classList.toggle('only-group');
    ot.firstChild.textContent = on ? 'Show the other sections ' : 'Show the Group section only ';
  });
  document.getElementById('mxQ').addEventListener('input', function () {
    var t = this.value.toLowerCase();
    document.querySelectorAll('[data-sec]').forEach(function (s) {
      var shown = 0;
      s.querySelectorAll('li').forEach(function (li) { var ok = !t || li.dataset.text.indexOf(t) > -1; li.style.display = ok ? '' : 'none'; if (ok) shown++; });
      s.style.display = shown ? '' : 'none';
    });
  });
})();
</script>
@endsection
