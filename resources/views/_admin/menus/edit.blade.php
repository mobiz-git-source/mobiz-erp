@extends('admin::layouts.layout')
@section('content')
{{-- (2026-11-26) Edit menu: negative order allowed, and a live preview of where it sits in its section --}}
@php
  $sib = $siblings->map(fn ($g) => $g->map(fn ($m) => ['id' => $m->id, 'name' => $m->secondary, 'order' => (float) $m->Display_Order, 'on' => (int) $m->status])->values());
@endphp
<style>
  .me { --ln:#e6e8f0; --mu:#6b7280; --ac:#4f46e5; font-size:14px; }
  .me-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:16px 22px; margin-bottom:12px; }
  .me-hero h1 { margin:0; font-size:1.25rem; font-weight:800; color:#fff; } .me-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .me-hero a { color:#fff; text-decoration:underline; font-size:.85rem; }
  .me-grid { display:grid; grid-template-columns:3fr 2fr; gap:12px; align-items:start; }
  @media (max-width:900px) { .me-grid { grid-template-columns:1fr; } }
  .me-c { background:#fff; border:1px solid var(--ln); border-radius:14px; overflow:hidden; }
  .me-h { padding:10px 14px; border-bottom:1px solid var(--ln); font-weight:800; display:flex; justify-content:space-between; align-items:center; }
  .me-b { padding:14px; }
  .me label.f { font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--mu); margin-bottom:4px; display:block; }
  .me .fc { width:100%; height:38px; border:1px solid #e3e7ef; border-radius:9px; padding:0 12px; }
  .me .row2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px; }
  @media (max-width:600px) { .me .row2 { grid-template-columns:1fr; } }
  .me .ord { display:flex; gap:6px; }
  .me .ord .fc { width:120px; }
  .me .ob { height:38px; border:1px solid #e3e7ef; background:#fff; border-radius:9px; padding:0 10px; font-size:.78rem; font-weight:700; cursor:pointer; white-space:nowrap; }
  .me .ob:hover { border-color:#c7d2fe; color:var(--ac); }
  .me .hint { font-size:.75rem; color:var(--mu); margin-top:4px; }
  .me-list { list-style:none; margin:0; padding:4px 0; max-height:60vh; overflow:auto; }
  .me-list li { display:flex; justify-content:space-between; gap:8px; padding:6px 14px; border-bottom:1px solid #f4f5f9; font-size:.84rem; }
  .me-list li.me-this { background:#eef2ff; font-weight:800; color:#3730a3; }
  .me-list li.off { color:#9ca3af; text-decoration:line-through; }
  .me-list li span:last-child { color:var(--mu); font-variant-numeric:tabular-nums; }
  .me-list li.me-this span:last-child { color:#3730a3; }
  .me-act { display:flex; gap:8px; margin-top:6px; }
  .me-act .btn-p { background:var(--ac); color:#fff; border:0; border-radius:9px; height:38px; padding:0 18px; font-weight:700; }
  .me-act a { height:38px; display:inline-flex; align-items:center; padding:0 14px; border:1px solid #e3e7ef; border-radius:9px; color:#374151; text-decoration:none; }
</style>
<div class="main-panel">
  <div class="content-wrapper me">
    <div class="me-hero"><div><h1>Edit menu · {{ $menu->secondary }}</h1><p>#{{ $menu->id }} · {{ $menu->url ?: 'no URL' }}</p></div><a href="{{ route('admin.menus.index') }}">← All menus</a></div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="me-grid">
      <form class="me-c" action="{{ route('admin.menus.update', $menu->id) }}" method="POST" id="menuForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="idempotency_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <div class="me-h">Menu</div>
        <div class="me-b">
          <div class="row2">
            <div><label class="f" for="primary_menu_id">Section *</label>
              <select name="primary" id="primary_menu_id" class="fc" required>
                <option value=""></option>
                @foreach($primaryMenus as $pm)<option value="{{ $pm->id }}" {{ old('primary', $menu->primary) == $pm->id ? 'selected' : '' }}>{{ $pm->primary }}</option>@endforeach
              </select></div>
            <div><label class="f" for="menu_name">Name in the sidebar *</label>
              <input type="text" name="secondary" id="menu_name" class="fc" value="{{ old('secondary', $menu->secondary) }}" required></div>
          </div>
          <div class="row2">
            <div><label class="f" for="menu_url">URL</label>
              <input type="text" name="menu_url" id="menu_url" class="fc" value="{{ old('menu_url', $menu->url) }}" placeholder="e.g. sales-order-dashboard">
              <div class="hint">Without the domain. Access to every page under it follows this menu.</div></div>
            <div><label class="f" for="display_order">Display order</label>
              <div class="ord">
                <input type="number" name="display_order" id="display_order" class="fc" value="{{ old('display_order', (float) $menu->Display_Order) }}" step="0.01" min="-9999" max="9999" inputmode="decimal">
                <button type="button" class="ob" id="meFirst" title="One less than the first menu of the section">Put first</button>
                <button type="button" class="ob" id="meLast" title="One more than the last menu of the section">Put last</button>
              </div>
              <div class="hint">Lower comes first; negative numbers are fine (-1 goes before 0). Or drag it on the Menus page.</div></div>
          </div>
          <div class="row2">
            <div><label class="f" for="status">Status *</label>
              <select name="status" id="status" class="fc" required>
                {{-- (2026-11-18) an inactive menu showed "Active" here (0 from the database is not === 0), so saving switched it back on --}}
                <option value="1" {{ (string) old('status', $menu->status) === '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ (string) old('status', $menu->status) === '0' ? 'selected' : '' }}>Inactive (hidden everywhere)</option>
              </select></div>
            @if(\Illuminate\Support\Facades\Schema::hasColumn('menus', 'is_dashboard'))
            <div><label class="f">Section dashboard</label>
              <label style="font-weight:normal;font-size:.84rem"><input type="checkbox" name="is_dashboard" value="1" {{ old('is_dashboard', $menu->is_dashboard ?? 0) ? 'checked' : '' }}>
                This menu is its section's dashboard (clicking the section in the ERP sidebar opens it; users can pick it as their home page)</label></div>
            @endif
          </div>
          <div class="me-act"><button type="submit" class="btn-p">Save</button><a href="{{ route('admin.menus.index') }}">Cancel</a></div>
        </div>
      </form>

      <div class="me-c">
        <div class="me-h">Where it will sit <small class="text-muted" id="meSec"></small></div>
        <ul class="me-list" id="meList"></ul>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var SIB = {!! json_encode($sib) !!}, ID = {{ (int) $menu->id }};
  var sec = document.getElementById('primary_menu_id'), ord = document.getElementById('display_order'), name = document.getElementById('menu_name');
  function others() { return (SIB[sec.value] || []).filter(function (m) { return m.id !== ID; }); }
  function fmt(n) { return (Math.round(n * 100) / 100).toString(); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function draw() {
    var me = { id: ID, name: name.value || '(this menu)', order: parseFloat(ord.value) || 0, on: +document.getElementById('status').value, me: true };
    var all = others().concat([me]).sort(function (a, b) { return a.order - b.order || (a.me ? -1 : b.me ? 1 : a.id - b.id); });
    document.getElementById('meSec').textContent = sec.options[sec.selectedIndex] ? sec.options[sec.selectedIndex].text : '';
    document.getElementById('meList').innerHTML = all.map(function (m) {
      return '<li class="' + (m.me ? 'me-this' : '') + (m.on ? '' : ' off') + '"><span>' + esc(m.name) + '</span><span>' + fmt(m.order) + '</span></li>';
    }).join('');
    var t = document.querySelector('#meList .me-this'); if (t) t.scrollIntoView({ block: 'nearest' });
  }
  document.getElementById('meFirst').addEventListener('click', function () {
    var o = others(); ord.value = fmt(o.length ? Math.min.apply(null, o.map(function (m) { return m.order; })) - 1 : 0); draw();
  });
  document.getElementById('meLast').addEventListener('click', function () {
    var o = others(); ord.value = fmt(o.length ? Math.max.apply(null, o.map(function (m) { return m.order; })) + 1 : 0); draw();
  });
  [sec, ord, name, document.getElementById('status')].forEach(function (e) { e.addEventListener('input', draw); e.addEventListener('change', draw); });
  draw();
})();
</script>
@endsection
