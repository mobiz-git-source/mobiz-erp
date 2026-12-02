@extends('admin::layouts.layout')
@section('content')
{{-- (2026-11-25) Companies: a dashboard for Mobiz to create companies and do their setup --}}
@php
  $today = \Carbon\Carbon::today();
  $byId = $store->keyBy('id');
  $rows = $store->map(function ($s) use ($today, $users, $groupOf, $membersOf, $lastLogin) {
      $end = null; try { $end = $s->suscription_end_date ? \Carbon\Carbon::parse($s->suscription_end_date) : null; } catch (\Throwable $e) {}
      $s->_days = $end ? $today->diffInDays($end, false) : null;
      $s->_end = $end;
      $s->_users = (int) ($users[$s->id] ?? 0);
      $s->_group = $groupOf[$s->id] ?? null;
      $s->_members = $membersOf[$s->id] ?? [];
      $s->_last = $lastLogin[$s->id] ?? null;
      return $s;
  });
  $kpi = [
    'active' => $rows->where('status', 1)->count(),
    'inactive' => $rows->where('status', '!=', 1)->count(),
    'expiring' => $rows->filter(fn ($s) => $s->status == 1 && $s->_days !== null && $s->_days >= 0 && $s->_days <= 30)->count(),
    'expired' => $rows->filter(fn ($s) => $s->status == 1 && $s->_days !== null && $s->_days < 0)->count(),
    'groups' => $rows->filter(fn ($s) => !empty($s->is_group))->count(),
  ];
@endphp
<style>
  .cx { --line:#e6e8f0; --muted:#6b7280; --ink:#111827; --accent:#4f46e5; font-size:14px; }
  .cx-hero { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; background:linear-gradient(120deg,#3730a3,#6366f1); color:#fff; border-radius:16px; padding:18px 22px; margin-bottom:14px; }
  .cx-hero h1 { margin:0; font-size:1.35rem; font-weight:800; color:#fff; } .cx-hero p { margin:2px 0 0; opacity:.85; font-size:.85rem; }
  .cx-hero a { background:#fff; color:#3730a3; border-radius:10px; padding:8px 14px; font-weight:700; text-decoration:none; }
  .cx-kpis { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:10px; margin-bottom:14px; }
  .cx-kpi { background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px 14px; cursor:pointer; }
  .cx-kpi.on { border-color:var(--accent); box-shadow:0 0 0 2px #e0e7ff; }
  .cx-kpi span { display:block; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); }
  .cx-kpi b { font-size:1.3rem; }
  .cx-kpi.warn b { color:#b45309; } .cx-kpi.bad b { color:#b91c1c; }
  @media (max-width:900px) { .cx-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .cx-card { background:#fff; border:1px solid var(--line); border-radius:14px; overflow:hidden; }
  .cx-bar { display:flex; gap:8px; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
  .cx-bar input { height:36px; border:1px solid #e3e7ef; border-radius:9px; padding:0 12px; min-width:280px; }
  .cx-t { width:100%; border-collapse:collapse; }
  .cx-t th { background:#f8f9fc; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.05em; color:var(--muted); padding:9px 12px; border-bottom:1px solid var(--line); white-space:nowrap; }
  .cx-t td { padding:9px 12px; border-bottom:1px solid #f2f3f7; vertical-align:middle; }
  .cx-t tr:hover td { background:#fafbff; }
  .cx-name { font-weight:700; color:var(--ink); } .cx-sub { font-size:.74rem; color:var(--muted); }
  .cx-pill { display:inline-block; border-radius:20px; padding:1px 9px; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.03em; background:#eef0f6; color:#475569; margin-right:4px; }
  .cx-pill.ok { background:#e7f8ef; color:#047857; } .cx-pill.bad { background:#fdecec; color:#b91c1c; } .cx-pill.warn { background:#fff4e0; color:#b45309; } .cx-pill.grp { background:#eef2ff; color:#3730a3; }
  .cx-act { display:flex; gap:4px; flex-wrap:wrap; }
  .cx-act a, .cx-act button { border:1px solid #e3e7ef; background:#fff; border-radius:8px; height:28px; padding:0 9px; font-size:.74rem; font-weight:600; color:#374151; display:inline-flex; align-items:center; gap:4px; text-decoration:none; cursor:pointer; }
  .cx-act a:hover { border-color:#c7d2fe; color:var(--accent); }
  .cx-act .del { color:#b91c1c; } .cx-act .pri { background:var(--accent); border-color:var(--accent); color:#fff; }
</style>
<div class="main-panel">
  <div class="content-wrapper cx">
    <div class="cx-hero">
      <div><h1>Companies</h1><p>{{ $store->count() }} companies · create a company, then its Menu, Setup and (for a group) its members</p></div>
      <a href="{{ route('admin.store.create') }}"><i class="mdi mdi-plus"></i> New company</a>
    </div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <div class="cx-kpis" id="cxKpis">
      <div class="cx-kpi" data-f="active"><span>Active</span><b>{{ $kpi['active'] }}</b></div>
      <div class="cx-kpi warn" data-f="expiring"><span>Renewal in 30 days</span><b>{{ $kpi['expiring'] }}</b></div>
      <div class="cx-kpi bad" data-f="expired"><span>Subscription ended</span><b>{{ $kpi['expired'] }}</b></div>
      <div class="cx-kpi" data-f="inactive"><span>Inactive</span><b>{{ $kpi['inactive'] }}</b></div>
      <div class="cx-kpi" data-f="group"><span>Groups</span><b>{{ $kpi['groups'] }}</b></div>
    </div>

    <div class="cx-card">
      <div class="cx-bar"><input type="search" id="cxQ" placeholder="Search name, code, username, type…"><span class="cx-sub" id="cxCount"></span></div>
      <div class="table-responsive">
        <table class="cx-t" id="cxT">
          <thead><tr><th>Company</th><th>Type</th><th>Status</th><th>Subscription</th><th>Users</th><th>Last login</th><th>Actions</th></tr></thead>
          <tbody>
          @forelse($rows as $s)
            @php
              $f = [];
              $f[] = $s->status == 1 ? 'active' : 'inactive';
              if ($s->status == 1 && $s->_days !== null && $s->_days >= 0 && $s->_days <= 30) $f[] = 'expiring';
              if ($s->status == 1 && $s->_days !== null && $s->_days < 0) $f[] = 'expired';
              if (!empty($s->is_group)) $f[] = 'group';
            @endphp
            <tr data-f="{{ implode(' ', $f) }}">
              <td><span class="cx-name">{{ $s->name }}</span><div class="cx-sub">#{{ $s->id }} · {{ $s->code }} · {{ $s->username }}</div></td>
              <td>
                @foreach($s->companyType as $type)<span class="cx-pill">{{ $type->name }}</span>@endforeach
                @if(!empty($s->is_group))<span class="cx-pill grp" title="{{ collect($s->_members)->map(fn ($m) => $byId[$m]->name ?? $m)->implode(', ') }}">Group · {{ count($s->_members) }} members</span>@endif
                @if($s->_group)<div class="cx-sub">member of <b>{{ $byId[$s->_group]->name ?? '#' . $s->_group }}</b></div>@endif
              </td>
              <td>@if($s->status == 1)<span class="cx-pill ok">Active</span>@else<span class="cx-pill bad">Inactive</span>@endif</td>
              <td>
                @if($s->_end)
                  {{ $s->_end->format('d-M-Y') }}
                  <div class="cx-sub">@if($s->_days < 0)<span class="cx-pill bad">ended {{ abs($s->_days) }} d ago</span>@elseif($s->_days <= 30)<span class="cx-pill warn">{{ $s->_days }} days left</span>@else{{ $s->_days }} days left @endif</div>
                @else<span class="cx-sub">not set</span>@endif
              </td>
              <td>{{ $s->_users }}<span class="cx-sub"> / {{ $s->no_of_users }}</span></td>
              <td class="cx-sub">{{ $s->_last ? \Carbon\Carbon::parse($s->_last)->format('d-M-Y H:i') : '—' }}</td>
              <td>
                <div class="cx-act">
                  <a class="pri" href="{{ route('admin.store.edit', $s->id) }}"><i class="mdi mdi-pencil"></i> Edit</a>
                  <a href="{{ route('admin.store.view', $s->id) }}">View</a>
                  <a href="{{ route('admin.store.menu', $s->id) }}">Menu</a>
                  <a href="{{ route('admin.store.setup', $s->id) }}" title="Company settings and system setup keys">Setup</a>
                  <a href="{{ route('admin.store.branch', $s->id) }}">Branch</a>
                  <a href="{{ route('admin.store.group', $s->id) }}">{{ !empty($s->is_group) ? 'Group ✓' : 'Group' }}</a>
                  <a href="{{ route('admin.edit.settings.icon', $s->id) }}" title="Mobile app icons">App icons</a>
                  <a href="{{ route('admin.payroll.setup', $s->id) }}">Payroll</a>
                  <form action="{{ route('admin.store.destroy', $s->id) }}" method="post" style="display:inline" onsubmit="return confirm('Delete {{ addslashes($s->name) }}? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="del"><i class="mdi mdi-delete"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted p-4">No companies yet.</td></tr>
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
  var q = document.getElementById('cxQ'), rows = Array.prototype.slice.call(document.querySelectorAll('#cxT tbody tr[data-f]')), f = '';
  function run() {
    var t = (q.value || '').toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = (!t || r.textContent.toLowerCase().indexOf(t) > -1) && (!f || (' ' + r.dataset.f + ' ').indexOf(' ' + f + ' ') > -1); r.style.display = ok ? '' : 'none'; if (ok) n++; });
    document.getElementById('cxCount').textContent = n + ' of ' + rows.length;
  }
  q.addEventListener('input', run);
  // (2026-12-01) ?f=expired / expiring / inactive / active (menu links, old list addresses) opens with that filter
  var pf = new URLSearchParams(location.search).get('f');
  if (pf && document.querySelector('#cxKpis .cx-kpi[data-f="' + pf + '"]')) { f = pf; document.querySelectorAll('#cxKpis .cx-kpi').forEach(function (x) { x.classList.toggle('on', x.dataset.f === f); }); }
  document.querySelectorAll('#cxKpis .cx-kpi').forEach(function (k) {
    k.addEventListener('click', function () {
      f = f === k.dataset.f ? '' : k.dataset.f;
      document.querySelectorAll('#cxKpis .cx-kpi').forEach(function (x) { x.classList.toggle('on', x.dataset.f === f); });
      run();
    });
  });
  run();
})();
</script>
@endsection
