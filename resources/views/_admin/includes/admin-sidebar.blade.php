{{-- (2026-12-01) admin menu: Companies is the home page; the old Expired / Buffer / Active / Deactive lists are
     filters of it; config type / code / admin configuration and the unused dashboard are gone --}}
@php
  $is = fn (...$p) => collect($p)->contains(fn ($x) => request()->is($x));
  $f = request('f');
@endphp
<style>
  .sidebar .nav .nav-item.mx-h { padding:14px 20px 4px; font-size:.66rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:#9ca3af; }
  .sidebar .nav .mx-subs { list-style:none; display:flex; flex-direction:column; gap:1px; margin:2px 0 6px; padding:0 8px 0 0; }
  .sidebar .nav .mx-subs a { display:block; padding:6px 12px 6px 48px; border-radius:8px; font-size:.82rem; font-weight:500; color:#4b5563 !important; background:#fff !important; background-image:none !important; box-shadow:none !important; text-decoration:none; text-align:left; }
  .sidebar .nav .mx-subs a:hover { color:#4338ca !important; background:#f5f6ff !important; }
  .sidebar .nav .mx-subs a.on { color:#4338ca !important; background:#eef2ff !important; font-weight:700; }
  .sidebar-icon-only .sidebar .nav .mx-subs, .sidebar-icon-only .sidebar .nav .nav-item.mx-h { display:none !important; }
  .sidebar .nav .nav-item.mx-on > .nav-link { background:#eef2ff; border-radius:8px; }
  .sidebar .nav .nav-item.mx-on > .nav-link .menu-title, .sidebar .nav .nav-item.mx-on > .nav-link i { color:#4338ca; }
</style>
<nav class="sidebar sidebar-offcanvas" id="sidebar">
  <ul class="nav">
    <li class="nav-item {{ $is('store', 'store/*', 'store-vew/*', 'edit/settings/*', 'payroll/setup/*') && !$f ? 'mx-on' : '' }}">
      <a class="nav-link" href="{{ route('admin.store.index') }}"><i class="mdi mdi-domain menu-icon"></i><span class="menu-title">Companies</span></a>
    </li>
    {{-- shortcuts under Companies: own markup (not the template's nav-link, which paints its own background) --}}
    <li class="mx-subs">
      <a href="{{ route('admin.store.index') }}?f=expiring" class="{{ $f === 'expiring' ? 'on' : '' }}">Renewal in 30 days</a>
      <a href="{{ route('admin.store.index') }}?f=expired" class="{{ $f === 'expired' ? 'on' : '' }}">Subscription ended</a>
      <a href="{{ route('admin.store.index') }}?f=inactive" class="{{ $f === 'inactive' ? 'on' : '' }}">Inactive</a>
      <a href="{{ route('admin.store.create') }}" class="{{ $is('store/create') ? 'on' : '' }}">+ New company</a>
    </li>

    <li class="nav-item mx-h">ERP menus</li>
    <li class="nav-item {{ $is('menu-primary', 'menu-primary/*') ? 'mx-on' : '' }}">
      <a class="nav-link" href="{{ route('admin.menu-primary.index') }}"><i class="mdi mdi-view-list menu-icon"></i><span class="menu-title">Primary menus</span></a>
    </li>
    <li class="nav-item {{ $is('menus', 'menus/*') ? 'mx-on' : '' }}">
      <a class="nav-link" href="{{ route('admin.menus.index') }}"><i class="mdi mdi-menu menu-icon"></i><span class="menu-title">Menus</span></a>
    </li>

    <li class="nav-item mx-h">Masters</li>
    <li class="nav-item {{ $is('company-type', 'company-type/*') ? 'mx-on' : '' }}">
      <a class="nav-link" href="{{ route('admin.company-type.index') }}"><i class="mdi mdi-source-branch menu-icon"></i><span class="menu-title">Company types</span></a>
    </li>
    <li class="nav-item {{ $is('country', 'country/*') ? 'mx-on' : '' }}">
      <a class="nav-link" href="{{ route('admin.country.index') }}"><i class="mdi mdi-earth menu-icon"></i><span class="menu-title">Countries</span></a>
    </li>
    <li class="nav-item {{ $is('province', 'province/*') ? 'mx-on' : '' }}">
      <a class="nav-link" href="{{ route('admin.province.index') }}"><i class="mdi mdi-map-marker menu-icon"></i><span class="menu-title">Provinces</span></a>
    </li>
  </ul>
</nav>
