@extends('admin::layouts.layout')
@section('content')
{{-- (2026-11-26) Menus in sidebar order, by section: drag to reorder (menus inside a section, and the sections), search, usage --}}
@php
  $bySec = $menus->groupBy('primary_id');
  $secs = $primaries->map(fn ($p) => (object) ['id' => $p->id, 'name' => $p->name, 'order' => $p->display_order, 'menus' => $bySec[$p->id] ?? collect()]);
  $orphans = $menus->filter(fn ($m) => !$primaries->contains('id', $m->primary_id));
@endphp
<style>
  .mn { --ln:#e6e8f0; --mu:#6b7280; --ac:#4f46e5; font-size:14px; }
  .mn-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:16px 22px; margin-bottom:12px; }
  .mn-hero h1 { margin:0; font-size:1.3rem; font-weight:800; color:#fff; } .mn-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .mn-hero a { background:#fff; color:#3730a3; border-radius:10px; padding:8px 14px; font-weight:700; text-decoration:none; margin-left:6px; }
  .mn-hero a.ghost { background:transparent; color:#fff; border:1px solid rgba(255,255,255,.5); }
  .mn-bar { position:sticky; top:60px; z-index:5; display:flex; gap:8px; align-items:center; flex-wrap:wrap; background:#fff; border:1px solid var(--ln); border-radius:12px; padding:10px 12px; margin-bottom:12px; }
  .mn-bar input, .mn-bar select { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 12px; }
  .mn-bar input { min-width:260px; }
  .mn-msg { font-size:.82rem; font-weight:700; }
  .mn-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(330px,1fr)); gap:12px; align-items:start; }
  .mn-sec { background:#fff; border:1px solid var(--ln); border-radius:12px; overflow:hidden; }
  .mn-sec.drag-over { box-shadow:0 0 0 2px var(--ac); }
  .mn-sec h4 { margin:0; padding:9px 12px; font-size:.88rem; font-weight:800; display:flex; gap:8px; align-items:center; background:#f8f9fc; border-bottom:1px solid var(--ln); }
  .mn-sec h4 .grip { cursor:grab; color:#9ca3af; }
  .mn-sec h4 small { margin-left:auto; color:var(--mu); font-weight:600; }
  .mn-sec h4 a { color:var(--mu); font-size:.75rem; }
  .mn-list { list-style:none; margin:0; padding:4px 0; min-height:10px; }
  .mn-item { display:grid; grid-template-columns:18px 1fr auto; gap:8px; align-items:center; padding:6px 12px; border-bottom:1px solid #f4f5f9; background:#fff; }
  .mn-item:last-child { border-bottom:0; }
  .mn-item.dragging, .mn-sec.dragging { opacity:.45; }
  .mn-item .grip { cursor:grab; color:#c0c4cf; font-size:1rem; line-height:1; user-select:none; }
  .mn-item .nm { font-weight:700; color:#111827; font-size:.85rem; }
  .mn-item .url { display:block; color:var(--mu); font-size:.72rem; word-break:break-all; }
  .mn-item .meta { display:flex; gap:4px; align-items:center; }
  .mn-pill { border-radius:999px; padding:1px 7px; font-size:.66rem; font-weight:800; background:#eef0f6; color:#475569; white-space:nowrap; }
  .mn-pill.off { background:#fdecec; color:#b91c1c; } .mn-pill.dash { background:#eef2ff; color:#3730a3; } .mn-pill.ord { background:#fff; border:1px solid #e3e7ef; }
  .mn-item a.ed { border:1px solid #e3e7ef; border-radius:7px; padding:2px 8px; font-size:.72rem; font-weight:700; color:#374151; text-decoration:none; }
  .mn-item a.ed:hover { color:var(--ac); border-color:#c7d2fe; }
  .mn-item.inactive .nm { color:#9ca3af; text-decoration:line-through; }
</style>
<div class="main-panel">
  <div class="content-wrapper mn">
    <div class="mn-hero">
      <div><h1>Menus</h1><p>{{ $menus->count() }} menus in {{ $primaries->count() }} sections, in sidebar order. Drag ⠿ to reorder a section's menus, or drag a section by its title.</p></div>
      <div><a class="ghost" href="{{ route('admin.menu-primary.index') }}">Sections</a><a href="{{ route('admin.menus.create') }}">+ New menu</a></div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if(session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif

    <div class="mn-bar">
      <input type="search" id="mnQ" placeholder="Search name, URL, section…">
      <select id="mnSt"><option value="">Active and inactive</option><option value="1">Active only</option><option value="0">Inactive only</option></select>
      <span class="mn-msg text-muted" id="mnMsg">Order saves as soon as you drop.</span>
    </div>

    <div class="mn-grid" id="mnGrid">
      @foreach($secs as $sec)
        <div class="mn-sec" data-sec="{{ $sec->id }}">
          <h4><span class="grip" draggable="true" title="Drag to move the section">⠿</span> {{ $sec->name }}
            <small>{{ $sec->menus->count() }}</small>
            <a href="{{ route('admin.menu-primary.edit', $sec->id) }}" title="Edit section">edit</a></h4>
          <ul class="mn-list" data-sec="{{ $sec->id }}">
            @foreach($sec->menus as $m)
              <li class="mn-item {{ $m->status ? '' : 'inactive' }}" data-id="{{ $m->id }}" data-st="{{ $m->status ? 1 : 0 }}" data-text="{{ strtolower($sec->name . ' ' . $m->secondary . ' ' . $m->url) }}">
                <span class="grip" draggable="true" title="Drag to reorder">⠿</span>
                <span><span class="nm">{{ $m->secondary }}</span><span class="url">{{ $m->url ?: '—' }}</span></span>
                <span class="meta">
                  @if(!empty($m->is_dashboard))<span class="mn-pill dash" title="Section dashboard">dash</span>@endif
                  @if(!$m->status)<span class="mn-pill off">off</span>@endif
                  <span class="mn-pill" title="Companies that have it ticked">{{ (int) ($usage[$m->id] ?? 0) }} co.</span>
                  <span class="mn-pill ord" title="Display order" data-ord>{{ rtrim(rtrim(number_format((float) $m->Display_Order, 2, '.', ''), '0'), '.') }}</span>
                  <a class="ed" href="{{ route('admin.menus.edit', $m->id) }}">Edit</a>
                </span>
              </li>
            @endforeach
          </ul>
        </div>
      @endforeach
      @if($orphans->count())
        <div class="mn-sec"><h4>No section <small>{{ $orphans->count() }}</small></h4><ul class="mn-list">
          @foreach($orphans as $m)<li class="mn-item" data-st="{{ $m->status ? 1 : 0 }}" data-text="{{ strtolower($m->secondary . ' ' . $m->url) }}"><span></span><span><span class="nm">{{ $m->secondary }}</span><span class="url">{{ $m->url }}</span></span><span class="meta"><a class="ed" href="{{ route('admin.menus.edit', $m->id) }}">Edit</a></span></li>@endforeach
        </ul></div>
      @endif
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var URL = {!! json_encode(route('admin.menus.reorder')) !!}, TOKEN = {!! json_encode(csrf_token()) !!};
  var msg = document.getElementById('mnMsg');
  function say(t, ok) { msg.textContent = t; msg.className = 'mn-msg ' + (ok === false ? 'text-danger' : ok ? 'text-success' : 'text-muted'); }
  function save(kind, ids, after) {
    say('Saving…');
    fetch(URL, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': TOKEN, 'Accept': 'application/json' }, body: JSON.stringify({ kind: kind, ids: ids }) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || j.message || ('HTTP ' + r.status)); return j; }); })
      .then(function () { say('Order saved ✓', true); if (after) after(); })
      .catch(function (e) { console.error(e); say('Order NOT saved: ' + e.message + ' — reload the page', false); });
  }
  var dragItem = null, dragSec = null;
  // menus inside a section
  document.querySelectorAll('.mn-item .grip[draggable]').forEach(function (g) {
    g.addEventListener('dragstart', function (e) { dragItem = g.closest('.mn-item'); dragItem.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', 'm'); });
    g.addEventListener('dragend', function () {
      if (!dragItem) return;
      var list = dragItem.closest('.mn-list'); dragItem.classList.remove('dragging'); dragItem = null;
      var items = Array.prototype.slice.call(list.querySelectorAll('.mn-item[data-id]'));
      save('menu', items.map(function (li) { return +li.dataset.id; }), function () {
        items.forEach(function (li, i) { li.querySelector('[data-ord]').textContent = (i + 1) * 10; });
      });
    });
  });
  document.querySelectorAll('.mn-list[data-sec]').forEach(function (list) {
    list.addEventListener('dragover', function (e) {
      if (!dragItem || dragItem.closest('.mn-list') !== list) return;   // only within its own section
      e.preventDefault();
      var after = Array.prototype.slice.call(list.querySelectorAll('.mn-item:not(.dragging)')).find(function (li) {
        var b = li.getBoundingClientRect(); return e.clientY < b.top + b.height / 2;
      });
      if (after) list.insertBefore(dragItem, after); else list.appendChild(dragItem);
    });
  });
  // sections
  var grid = document.getElementById('mnGrid');
  document.querySelectorAll('.mn-sec h4 .grip[draggable]').forEach(function (g) {
    g.addEventListener('dragstart', function (e) { dragSec = g.closest('.mn-sec'); dragSec.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', 's'); });
    g.addEventListener('dragend', function () {
      if (!dragSec) return;
      dragSec.classList.remove('dragging'); dragSec = null;
      save('primary', Array.prototype.slice.call(grid.querySelectorAll('.mn-sec[data-sec]')).map(function (s) { return +s.dataset.sec; }));
    });
  });
  grid.addEventListener('dragover', function (e) {
    if (!dragSec) return;
    e.preventDefault();
    var over = e.target.closest('.mn-sec[data-sec]');
    if (!over || over === dragSec) return;
    var b = over.getBoundingClientRect();
    var before = (e.clientY - b.top) < b.height / 2 && (e.clientX - b.left) < b.width * 0.75;
    grid.insertBefore(dragSec, before ? over : over.nextSibling);
  });
  // search / status
  function run() {
    var t = document.getElementById('mnQ').value.toLowerCase(), st = document.getElementById('mnSt').value;
    document.querySelectorAll('.mn-sec').forEach(function (s) {
      var shown = 0;
      s.querySelectorAll('.mn-item').forEach(function (li) {
        var ok = (!t || li.dataset.text.indexOf(t) > -1) && (st === '' || li.dataset.st === st);
        li.style.display = ok ? '' : 'none'; if (ok) shown++;
      });
      s.style.display = shown || (!t && st === '') ? '' : 'none';
    });
  }
  document.getElementById('mnQ').addEventListener('input', run);
  document.getElementById('mnSt').addEventListener('change', run);
})();
</script>
@endsection
