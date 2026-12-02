{{-- (2026-11-18) each tab is a menu (User Access): a tab shows only when the user has that menu --}}
@php
  $pmTabs = [
    ['pm', 'pm.dashboard', 'pm.dashboard', 'mdi-view-dashboard-outline', 'Dashboard'],
    ['pm/projects', 'pm.projects', 'pm.projects*', 'mdi-briefcase-outline', 'Projects'],
    ['pm/my-work', 'pm.my-work', 'pm.my-work', 'mdi-account-check-outline', 'My work'],
    ['pm/shoots', 'pm.shoots', 'pm.shoots', 'mdi-video-outline', 'Shoots'],
    ['pm/billing', 'pm.billing', 'pm.billing', 'mdi-receipt-text-outline', 'Billing'],
    ['pm/social', 'pm.social', 'pm.social*', 'mdi-share-variant-outline', 'Social'],
    ['pm/settings', 'pm.settings', 'pm.settings', 'mdi-cog-outline', 'Settings'],
  ];
@endphp
<nav class="pm-nav">
  @foreach($pmTabs as [$path, $route, $on, $icon, $label])
    @if(\App\Http\Middleware\MenuAccess::can($path))
      <a href="{{ route($route) }}" class="{{ request()->routeIs($on) ? 'on' : '' }}"><i class="mdi {{ $icon }}"></i> {{ $label }}</a>
    @endif
  @endforeach
</nav>
