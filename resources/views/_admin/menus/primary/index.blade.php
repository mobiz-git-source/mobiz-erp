@extends('admin::layouts.layout')
@section('content')
{{-- (2026-12-01) sections of the ERP sidebar: order, status, how many menus; a section with no menus can be deleted --}}
<style>
  .pm { --ln:#e6e8f0; --mu:#6b7280; --ac:#4f46e5; font-size:14px; }
  .pm-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:16px 22px; margin-bottom:12px; }
  .pm-hero h1 { margin:0; font-size:1.3rem; font-weight:800; color:#fff; } .pm-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .pm-hero a { background:#fff; color:#3730a3; border-radius:10px; padding:8px 14px; font-weight:700; text-decoration:none; margin-left:6px; }
  .pm-hero a.ghost { background:transparent; color:#fff; border:1px solid rgba(255,255,255,.5); }
  .pm-card { background:#fff; border:1px solid var(--ln); border-radius:14px; overflow:hidden; }
  .pm-bar { display:flex; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--ln); }
  .pm-bar input { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 12px; min-width:260px; }
  .pm-t { width:100%; border-collapse:collapse; }
  .pm-t th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--mu); padding:9px 14px; border-bottom:1px solid var(--ln); text-align:left; }
  .pm-t td { padding:10px 14px; border-bottom:1px solid #f2f3f7; vertical-align:middle; }
  .pm-t tr:hover td { background:#fafbff; }
  .pm-t .n { text-align:right; }
  .pm-name { font-weight:700; color:#111827; }
  .pm-pill { display:inline-block; border-radius:20px; padding:1px 9px; font-size:.68rem; font-weight:800; text-transform:uppercase; }
  .pm-pill.on { background:#e7f8ef; color:#047857; } .pm-pill.off { background:#f1f5f9; color:#64748b; }
  .pm-zero { color:#b45309; font-weight:700; }
  .pm-act { display:flex; gap:4px; justify-content:flex-end; }
  .pm-act a, .pm-act button { border:1px solid #e3e7ef; background:#fff; border-radius:8px; height:28px; padding:0 10px; font-size:.75rem; font-weight:700; color:#374151; display:inline-flex; align-items:center; gap:4px; text-decoration:none; cursor:pointer; }
  .pm-act a:hover { color:var(--ac); border-color:#c7d2fe; }
  .pm-act .del { color:#b91c1c; } .pm-act .del[disabled] { color:#cbd5e1; cursor:not-allowed; }
</style>
<div class="main-panel">
  <div class="content-wrapper pm">
    <div class="pm-hero">
      <div><h1>Primary menus</h1><p>The sections of the ERP sidebar · {{ $primaryMenus->count() }} sections · order and names here, the menus inside them under Menus</p></div>
      <div><a class="ghost" href="{{ route('admin.menus.index') }}">Menus</a><a href="{{ route('admin.menu-primary.create') }}"><i class="mdi mdi-plus"></i> New primary menu</a></div>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    <div class="pm-card">
      <div class="pm-bar"><input type="search" id="pmQ" placeholder="Search section…"><span style="color:var(--mu);font-size:.8rem" id="pmCnt"></span></div>
      <div class="table-responsive">
        <table class="pm-t" id="pmT">
          <thead><tr><th style="width:80px">Order</th><th>Section</th><th>Status</th><th class="n">Menus</th><th class="n">Active menus</th><th></th></tr></thead>
          <tbody>
          @forelse($primaryMenus as $pm)
            @php $n = (int) ($menuCount[$pm->id] ?? 0); $a = (int) ($activeCount[$pm->id] ?? 0); @endphp
            <tr>
              <td>{{ $pm->display_order }}</td>
              <td><span class="pm-name">{{ $pm->primary }}</span> <span style="color:#9ca3af;font-size:.75rem">#{{ $pm->id }}</span></td>
              <td>@if($pm->status)<span class="pm-pill on">Active</span>@else<span class="pm-pill off">Inactive</span>@endif</td>
              <td class="n">@if($n)<a href="{{ route('admin.menus.index') }}">{{ $n }}</a>@else<span class="pm-zero">0</span>@endif</td>
              <td class="n">{{ $a }}</td>
              <td>
                <div class="pm-act">
                  <a href="{{ route('admin.menu-primary.edit', $pm->id) }}"><i class="mdi mdi-pencil"></i> Edit</a>
                  <form method="POST" action="{{ route('admin.menu-primary.destroy', $pm->id) }}" onsubmit="return confirm('Delete the section {{ addslashes($pm->primary) }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="del" @if($n) disabled title="It has {{ $n }} menu(s): move or delete them first" @else title="No menus in it: can be deleted" @endif><i class="mdi mdi-delete"></i> Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted p-4">No primary menus yet.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
@section('script')
<script>
(function () {
  var q = document.getElementById('pmQ'), rows = [].slice.call(document.querySelectorAll('#pmT tbody tr'));
  function run() { var t = q.value.toLowerCase(), n = 0; rows.forEach(function (r) { var ok = !t || r.textContent.toLowerCase().indexOf(t) > -1; r.style.display = ok ? '' : 'none'; if (ok) n++; }); document.getElementById('pmCnt').textContent = n + ' of ' + rows.length; }
  q.addEventListener('input', run); run();
})();
</script>
@endsection
