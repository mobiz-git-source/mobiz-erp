{{-- (2026-11-16) modern sidebar (styles: partials.mz-shell). Menu data and permission logic unchanged:
     admin-checked menus for the store; a shop admin sees all of them, other users only the ones ticked for them. --}}
<nav class="sidebar sidebar-offcanvas" id="sidebar" aria-label="Menu">
  <div class="search-container">
    <div class="mzs-search">
      <i class="mdi mdi-magnify"></i>
      <input type="text" id="menuSearch" class="form-control sidebar-search" placeholder="Search menu..." autocomplete="off" aria-label="Search menu">
      <span class="mzs-kbd" title="Press / to search the menu">/</span>
    </div>
  </div>

  <ul class="nav flex-column" id="sidebarMenu">
    @if(Auth::check())
      @php
        $storeId = Auth::user()->store_id;
        $userId = Auth::user()->id;
        $isShopAdmin = (Auth::user()->is_shop_admin == 1);

        // (2026-11-18) is_dashboard (the section's dashboard) -- 0 until the column is added
        $mzsDashCol = \Illuminate\Support\Facades\Cache::remember('menus_has_is_dashboard', 600, fn () => \Illuminate\Support\Facades\Schema::hasColumn('menus', 'is_dashboard')) ? 'm.is_dashboard as is_dashboard' : '0 as is_dashboard';

        // FIRST: all admin-checked menus for this store (same as the user menu page)
        $adminCheckedMenuIds = DB::table('menu_details')
            ->where('store_id', $storeId)
            ->where('is_admin', 1)
            ->where('checked', 1)
            ->pluck('secondary_id')
            ->toArray();

        if (empty($adminCheckedMenuIds)) {
            $menus = collect();
        } elseif ($isShopAdmin) {
            // Shop admin: all admin-checked menus
            $menus = DB::table('menus as m')
                ->leftJoin('menu_primary as p', 'm.primary_id', '=', 'p.id')
                ->where('m.status', 1)
                ->whereIn('m.id', $adminCheckedMenuIds)
                ->select('m.primary_id', 'm.secondary', 'm.url', 'p.name as primary_name', 'p.display_order as primary_order', 'm.id', DB::raw($mzsDashCol))
                ->orderBy('p.display_order', 'ASC')
                ->orderBy('m.Display_Order', 'ASC')
                ->get();
        } else {
            // Regular user: the user's ticked menus, limited to admin-checked ones
            $menus = DB::table('menu_details as md')
                ->leftJoin('menus as m', 'md.secondary_id', '=', 'm.id')
                ->leftJoin('menu_primary as p', 'm.primary_id', '=', 'p.id')
                ->where('md.checked', 1)
                ->where('m.status', 1)
                ->where('md.store_id', $storeId)
                ->where('md.user_id', $userId)
                ->where('md.is_admin', 0)
                ->whereIn('md.secondary_id', $adminCheckedMenuIds)
                ->select('m.primary_id', 'm.secondary', 'm.url', 'p.name as primary_name', 'p.display_order as primary_order', 'm.id', DB::raw($mzsDashCol))
                ->orderBy('p.display_order', 'ASC')
                ->orderBy('m.Display_Order', 'ASC')
                ->get();
        }

        $primaryMenus = $menus->sortBy('primary_order')->groupBy('primary_name');

        // current page path, e.g. "customer/8650/edit"
        $mzsHere = trim(request()->path(), '/');
        $mzsPath = function ($url) {
            $p = parse_url((string) $url, PHP_URL_PATH);
            return trim((string) $p, '/');
        };
        // a menu item is the current page when the path is the same, or the page is under it (customer -> customer/8650/edit)
        $mzsIsHere = function ($url) use ($mzsHere, $mzsPath) {
            $p = $mzsPath($url);
            return $p !== '' && ($mzsHere === $p || str_starts_with($mzsHere, $p . '/'));
        };
        // an icon for each section, from its name
        $mzsIcon = function ($name) {
            $n = strtolower((string) $name);
            $map = [
                'dashboard' => 'mdi-view-dashboard-outline', 'report' => 'mdi-chart-box-outline', 'analytic' => 'mdi-chart-line',
                'wms' => 'mdi-forklift', 'warehouse management' => 'mdi-forklift', 'freight' => 'mdi-ferry', 'forward' => 'mdi-ferry', 'shipping' => 'mdi-ferry',
                'van' => 'mdi-van-utility', 'route' => 'mdi-map-marker-path', 'delivery' => 'mdi-truck-fast-outline',
                'pos' => 'mdi-cash-register', 'sale' => 'mdi-cart-outline', 'customer' => 'mdi-account-multiple-outline', 'crm' => 'mdi-account-star-outline', 'lead' => 'mdi-account-star-outline',
                'quotation' => 'mdi-file-document-edit-outline', 'purchase' => 'mdi-truck-delivery-outline', 'supplier' => 'mdi-truck-delivery-outline', 'procure' => 'mdi-truck-delivery-outline',
                'account' => 'mdi-bank-outline', 'finance' => 'mdi-bank-outline', 'bank' => 'mdi-bank-outline', 'ledger' => 'mdi-book-open-variant', 'vat' => 'mdi-percent-outline', 'tax' => 'mdi-percent-outline',
                'cheque' => 'mdi-checkbook', 'pdc' => 'mdi-checkbook', 'expense' => 'mdi-receipt-text-outline', 'petty' => 'mdi-cash',
                'inventory' => 'mdi-package-variant-closed', 'stock' => 'mdi-package-variant-closed', 'warehouse' => 'mdi-warehouse', 'product' => 'mdi-cube-outline', 'item' => 'mdi-cube-outline',
                'production' => 'mdi-factory', 'manufactur' => 'mdi-factory', 'bom' => 'mdi-file-tree-outline', 'quality' => 'mdi-check-decagram-outline', 'qc' => 'mdi-check-decagram-outline',
                'payroll' => 'mdi-account-cash-outline', 'hr' => 'mdi-account-group-outline', 'employee' => 'mdi-account-group-outline', 'attendance' => 'mdi-calendar-clock-outline', 'leave' => 'mdi-calendar-remove-outline',
                'asset' => 'mdi-domain', 'project' => 'mdi-briefcase-outline', 'job' => 'mdi-briefcase-outline', 'pm' => 'mdi-briefcase-outline', 'task' => 'mdi-format-list-checks',
                'approv' => 'mdi-check-all', 'notification' => 'mdi-bell-outline', 'user' => 'mdi-account-key-outline', 'role' => 'mdi-account-key-outline',
                'setting' => 'mdi-cog-outline', 'setup' => 'mdi-cog-outline', 'config' => 'mdi-cog-outline', 'master' => 'mdi-database-outline', 'tool' => 'mdi-tools',
            ];
            foreach ($map as $k => $ic) {
                if (preg_match('/\b' . preg_quote($k, '/') . '/', $n)) return $ic;
            }
            return 'mdi-folder-outline';
        };
      @endphp

      @if((int) Auth::user()->rol_id !== 6)
        <li class="nav-item mzs-home">
          @php $mzsHome = \App\Http\Controllers\MobizErpController::homeUrl(); @endphp
          <a class="nav-link {{ $mzsIsHere($mzsHome) ? 'active' : '' }}" href="{{ $mzsHome }}">
            <i class="mdi mdi-home-outline mzs-ic"></i><span class="menu-title">Home</span>
          </a>
        </li>
      @endif

      @if($primaryMenus->isEmpty())
        <li class="nav-item"><div class="mzs-empty">No menus available</div></li>
      @else
        <li class="mzs-sec" aria-hidden="true">Menu</li>
        @foreach ($primaryMenus as $primaryName => $subMenus)
          @php
            $menuId = 'collapse_' . md5($primaryName);
            $isActive = $subMenus->contains(fn ($menu) => $mzsIsHere($menu->url));
            // the most specific matching item is the active one (customer/credit-approvals beats customer)
            $activeId = optional($subMenus->filter(fn ($menu) => $mzsIsHere($menu->url))->sortByDesc(fn ($menu) => strlen($mzsPath($menu->url)))->first())->id;
            // (2026-11-18) the section's dashboard: clicking the section opens it (the arrow only opens / closes the list)
            $mzsDash = $subMenus->first(fn ($menu) => (int) ($menu->is_dashboard ?? 0) === 1);
          @endphp

          <li class="nav-item primary-menu {{ $isActive ? 'mzs-cur' : '' }}" data-primary-name="{{ strtolower($primaryName) }}">
            @if($mzsDash)
            <a class="nav-link mzs-dashlink {{ $isActive ? '' : 'collapsed' }}"
               href="{{ url($mzsDash->url) }}"
               data-mzs-target="#{{ $menuId }}"
               aria-expanded="{{ $isActive ? 'true' : 'false' }}"
               title="Open {{ $mzsDash->secondary }}">
              <i class="mdi {{ $mzsIcon($primaryName) }} mzs-ic"></i>
              <span class="menu-title">{{ $primaryName }}</span>
              <span class="mzs-chev mzs-chevbtn" role="button" tabindex="0" aria-label="Show or hide {{ $primaryName }} menus" aria-controls="{{ $menuId }}"><i class="mdi mdi-chevron-right"></i></span>
            </a>
            @else
            <a class="nav-link {{ $isActive ? '' : 'collapsed' }}"
               data-bs-toggle="collapse"
               href="#{{ $menuId }}"
               role="button"
               aria-expanded="{{ $isActive ? 'true' : 'false' }}"
               aria-controls="{{ $menuId }}">
              <i class="mdi {{ $mzsIcon($primaryName) }} mzs-ic"></i>
              <span class="menu-title">{{ $primaryName }}</span>
              <i class="mdi mdi-chevron-right mzs-chev"></i>
            </a>
            @endif

            <div class="collapse {{ $isActive ? 'show' : '' }}" id="{{ $menuId }}" data-bs-parent="#sidebarMenu">
              <ul class="nav flex-column sub-menu">
                @foreach ($subMenus as $menu)
                  <li class="nav-item sub-menu-item" data-menu-name="{{ strtolower($menu->secondary) }}">
                    <a class="nav-link {{ $menu->id === $activeId ? 'active' : '' }}" href="{{ url($menu->url) }}"
                       @if($menu->id === $activeId) aria-current="page" @endif>
                      <span class="mzs-t">{{ $menu->secondary }}</span>@if((int) ($menu->is_dashboard ?? 0) === 1)<i class="mdi mdi-view-dashboard-outline mzs-dashic" title="Section dashboard"></i>@endif
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          </li>
        @endforeach
        <li class="nav-item mzs-nohit" style="display:none"><div class="mzs-empty">No menu matches</div></li>
      @endif
    @endif
  </ul>
</nav>

<script>
// (2026-11-18) a section with a dashboard: the name opens the dashboard, the arrow only opens / closes its menus
document.addEventListener('click', function (e) {
    var btn = e.target.closest('#sidebar .mzs-chevbtn');
    if (!btn) return;
    e.preventDefault(); e.stopPropagation();
    var a = btn.closest('.mzs-dashlink'), c = a && document.querySelector(a.getAttribute('data-mzs-target'));
    if (!c) return;
    var open = !c.classList.contains('show');
    if (open) document.querySelectorAll('#sidebarMenu > .primary-menu > .collapse.show').forEach(function (o) {
        if (o !== c) { o.classList.remove('show'); var l = o.parentNode.querySelector(':scope > .nav-link'); if (l) { l.setAttribute('aria-expanded', 'false'); l.classList.add('collapsed'); } }
    });
    c.classList.toggle('show', open);
    a.setAttribute('aria-expanded', open ? 'true' : 'false');
    a.classList.toggle('collapsed', !open);
}, true);
document.addEventListener('keydown', function (e) {
    if ((e.key === 'Enter' || e.key === ' ') && e.target.closest && e.target.closest('#sidebar .mzs-chevbtn')) { e.preventDefault(); e.target.click(); }
});

document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('menuSearch');
    if (!searchInput) return;
    var primaryMenus = document.querySelectorAll('#sidebar .primary-menu');
    var noHit = document.querySelector('#sidebar .mzs-nohit');
    var home = document.querySelector('#sidebar .mzs-home');

    function esc(s) { return s.replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function mark(span, term) {
        var txt = span.getAttribute('data-t') || span.textContent;
        span.setAttribute('data-t', txt);
        if (!term) { span.textContent = txt; return; }
        var i = txt.toLowerCase().indexOf(term);
        span.innerHTML = i < 0 ? esc(txt) : esc(txt.slice(0, i)) + '<mark>' + esc(txt.slice(i, i + term.length)) + '</mark>' + esc(txt.slice(i + term.length));
    }
    function setOpen(menu, open) {
        var c = menu.querySelector('.collapse'), b = menu.querySelector('[data-bs-toggle="collapse"], .mzs-dashlink');
        if (!c || !b) return;
        c.classList.toggle('show', open);
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
        b.classList.toggle('collapsed', !open);
    }

    searchInput.addEventListener('input', function () {
        var term = this.value.toLowerCase().trim();
        var any = false;
        if (home) home.style.display = term ? 'none' : '';
        primaryMenus.forEach(function (menu) {
            var primaryName = menu.dataset.primaryName || '';
            var sectionHit = term && primaryName.indexOf(term) >= 0;
            var visible = 0;
            menu.querySelectorAll('.sub-menu-item').forEach(function (item) {
                var span = item.querySelector('.mzs-t');
                var name = item.dataset.menuName || '';
                var hit = !term || sectionHit || name.indexOf(term) >= 0;
                item.style.display = hit ? '' : 'none';
                if (span) mark(span, term && name.indexOf(term) >= 0 ? term : '');
                if (hit) visible++;
            });
            menu.style.display = (!term || visible) ? '' : 'none';
            if (term) { setOpen(menu, visible > 0); if (visible) any = true; }
            else setOpen(menu, !!menu.querySelector('.sub-menu-item .nav-link.active'));
        });
        if (noHit) noHit.style.display = term && !any ? '' : 'none';
    });

    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { this.value = ''; this.dispatchEvent(new Event('input')); this.blur(); }
        if (e.key === 'Enter') {   // open the first match
            var first = Array.prototype.find.call(document.querySelectorAll('#sidebar .sub-menu-item'), function (li) { return li.style.display !== 'none' && li.offsetParent !== null; });
            if (first && this.value.trim()) { e.preventDefault(); window.location.href = first.querySelector('a').href; }
        }
    });

    // keep the current page's item in view
    var sb = document.getElementById('sidebar'), act = document.querySelector('#sidebar .sub-menu-item .nav-link.active');
    if (sb && act) {
        var y = act.getBoundingClientRect().top - sb.getBoundingClientRect().top;
        if (y > sb.clientHeight - 60) sb.scrollTop = y - sb.clientHeight / 2;
    }
});
</script>
