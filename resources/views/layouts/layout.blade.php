<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Mobiz ERP</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

  <!-- Plugin CSS -->
  <link rel="stylesheet" href="{{ url('admin/vendors/feather/feather.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/vendors/ti-icons/css/themify-icons.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/vendors/css/vendor.bundle.base.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/vendors/datatables.net-bs4/dataTables.bootstrap4.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/vendors/mdi/css/materialdesignicons.min.css?v=7.4.47') }}" />
  <link rel="stylesheet" href="{{ url('admin/vendors/select2/select2.min.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/vendors/select2-bootstrap-theme/select2-bootstrap.min.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/css/select2.min.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/css/vertical-layout-light/style.css') }}" />
  <link rel="stylesheet" href="{{ url('admin/css/vertical-layout-light/mystyle.css') }}" />
  <link rel="icon" type="image/svg+xml" href="{{ url('admin/images/logo/mobiz-mark.svg') }}" />
  <link rel="alternate icon" href="{{ url('admin/images/favicon.png') }}" />



  
  <style>
    *, *::before, *::after {
      box-sizing: border-box;
    }
 .newicon  {
    font-size: 37px;
}
.backicon {
    display: block;
    text-align: right;
}
.custom-modal-width {
    max-width: 800px; /* change as needed */
}
    .page-body-wrapper h1,
    .page-body-wrapper h2,
    .page-body-wrapper h3,
    .content-wrapper h1,
    .content-wrapper h2,
    .content-wrapper h3,
    .card-title,
    .card-title > h4,
    .card-title > h5 {
      color: black !important;
    }
    /* Notification Styles */
.notification-dropdown {
    margin-right: 10px;
}

.notification-dropdown .nav-link {
    position: relative;
    padding: 0.5rem !important;
}

.notification-badge {
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
}

.notification-menu {
    padding: 0;
}

.notification-item {
    padding: 12px 16px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background-color 0.2s;
}

.notification-item:hover {
    background-color: #f8f9fa;
}

.notification-item.unread {
    background-color: #f0f7ff;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-title {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 2px;
    color: #333;
}

.notification-message {
    font-size: 0.85rem;
    color: #666;
    margin-bottom: 4px;
    line-height: 1.3;
}

.notification-time {
    font-size: 0.75rem;
    color: #999;
}

.notification-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 4px;
}

.notification-mark-read {
    font-size: 0.75rem;
    color: #4B49AC;
    text-decoration: none;
    cursor: pointer;
}

.notification-mark-read:hover {
    text-decoration: underline;
}

.notification-empty {
    text-align: center;
    padding: 20px;
    color: #999;
}

/* Animation for new notifications */
@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

.notification-pulse {
    animation: pulse 0.5s ease-in-out;
}
.notification-buttons {
    display: flex;
    gap: 8px;
    align-items: center;
}

.notification-delete {
    font-size: 0.75rem;
    color: #dc3545 !important;
    text-decoration: none;
    cursor: pointer;
    opacity: 0.7;
    transition: opacity 0.2s;
}

.notification-delete:hover {
    opacity: 1;
    text-decoration: none;
}

.clear-all-btn {
    color: #dc3545 !important;
}

.clear-all-btn:hover {
    text-decoration: underline !important;
}

  </style>
  @include('partials.mz-shell')
</head>
<body>
<script>try{if(localStorage.getItem('mzs_sb_off')==='1'&&window.innerWidth>768)document.body.classList.add('mzs-sb-off');}catch(e){}</script>
@php
    use App\Models\Store;
    use App\Models\StoreSettings;
    use App\Models\Branch;
    use Illuminate\Support\Facades\Auth;
    use App\Models\UserBranchLink;
    
    $user = Auth::user();
    $storeId = optional(Auth::user())->store_id;
    $storeName = $storeId ? Store::where('id', $storeId)->value('display_store_name') : 'Default Store';
    $storeSettings = $storeId ? StoreSettings::where('store_id', $storeId)->first() : null;
 
    $userBranchIds = UserBranchLink::where('user_id', optional($user)->id)
                        ->pluck('branch_id')
                        ->toArray();
    
    // Get default branch based on priority
    $defaultBranchId = session('selected_branch') ?? 
                       UserBranchLink::where('user_id', optional($user)->id)
                       ->where('is_default', 1)
                       ->value('branch_id');

    // Get branches based on multibranch setting
    if ($storeSettings && $storeSettings->multibranch === 'Yes') {
        // If multibranch is Yes, show only branches the user has access to
        $branches = Branch::where('store_id', $storeId)
                        ->whereIn('id', $userBranchIds)
                        ->get();
        $totalBranchCount = $branches->count();
        $hasAllBranchAccess = ($totalBranchCount > 0); // Show "All" option if user has at least one branch
    } else {
        // If multibranch is No, show all store branches
        $branches = Branch::where('store_id', $storeId)->get();
        $totalBranchCount = $branches->count();
        $hasAllBranchAccess = false; // No "All" option for multibranch No case
        
        // If no default branch is set, try to find the default branch from the store's branches
        if (!$defaultBranchId && $branches->isNotEmpty()) {
            $defaultBranch = $branches->where('is_default', 1)->first();
            if ($defaultBranch) {
                $defaultBranchId = $defaultBranch->id;
            } else {
                // If no branch marked as default, use the first branch
                $defaultBranchId = $branches->first()->id;
            }
        }
    }

    // Fetch the store login logo so we can persist it to LocalStorage
    // on every authenticated page load (covers the post-login redirect to dashboard).
    $storeLoginLogo = null;
    if ($storeId) {
        $storeRecord = Store::find($storeId);
        $storeLoginLogo = ($storeRecord && $storeRecord->login_page_logo)
            ? config('app.asset_base_url') . '/uploads/store/' . $storeRecord->login_page_logo
            : null;
    }
@endphp

  @if($storeLoginLogo)
  <script>
    (function () {
      try {
        localStorage.setItem('mobiz_store_logo', <?php echo json_encode($storeLoginLogo); ?>);
      } catch (e) {
        // LocalStorage unavailable — fail silently
      }
    })();
  </script>
  @endif

  <div class="container-scroller">
    {{-- (2026-11-16) modern top bar (partials.mz-shell). Ids used by the scripts below are unchanged:
         #branchSelector, #branchSelectorMobile, #notificationDropdown, #notificationCount, #notificationList,
         .mark-all-read-btn, .clear-all-btn, #mobileLogoDropdownToggle, #mobileLogoDropdown --}}
    @php
      $mzsInitials = collect(preg_split('/\s+/', trim(Auth::user()->name ?? 'G')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    @endphp
    <nav class="navbar mzs-top" role="navigation" aria-label="Main navigation">
      <div class="mzs-brand">
        {{-- (2026-11-24) to the user's own home page: a user without the main dashboard (e.g. Rentbiz only) had the logo
             hidden by the menu-access link check (it showed, then vanished) --}}
        <a href="{{ \App\Http\Controllers\MobizErpController::homeUrl() }}" class="mzs-logo" aria-label="Home">
          <img src="{{ url('admin/images/logo/mobizerp.svg') }}" alt="MobizERP" />
        </a>
      </div>

      <div class="navbar-left">
        <button class="navbar-toggler mzs-icon-btn" type="button" aria-label="Toggle menu" title="Show / hide menu">
          <i class="mdi mdi-menu"></i>
        </button>
        <div id="store-name-text" title="{{ $storeName }}">{{ $storeName }}</div>
      </div>

      <div class="navbar-right">
        @if($storeSettings && $storeSettings->multibranch === 'Yes')
          <label class="mzs-branch" title="Branch">
            <i class="mdi mdi-source-branch"></i>
            <select id="branchSelector" aria-label="Select Branch">
              @if($hasAllBranchAccess)
                <option value="all" {{ empty($defaultBranchId) ? 'selected' : '' }}>All branches</option>
              @endif
              @foreach($branches as $branch)
                <option value="{{ $branch->id }}" {{ $defaultBranchId == $branch->id ? 'selected' : '' }}>{{ $branch->branch_name }}</option>
              @endforeach
            </select>
            <i class="mdi mdi-chevron-down"></i>
          </label>
        @else
          {{-- If multibranch is No, only store branch ID as hidden --}}
          @if($branches->isNotEmpty() && $defaultBranchId)
            <input type="hidden" id="defaultBranchId" value="{{ $defaultBranchId }}">
          @endif
        @endif

        <div class="nav-item dropdown notification-dropdown">
          <a class="nav-link dropdown-toggle mzs-icon-btn" href="#" data-toggle="dropdown" id="notificationDropdown"
             aria-haspopup="true" aria-expanded="false" aria-label="Notifications" title="Notifications">
            <i class="mdi mdi-bell-outline"></i>
            <span class="notification-badge" id="notificationCount" style="display:none;">0</span>
          </a>
          <div class="dropdown-menu dropdown-menu-right notification-menu mzs-menu" aria-labelledby="notificationDropdown">
            <div class="mzs-menu-head">
              <b>Notifications</b>
              <span>
                <button class="mark-all-read-btn" type="button">Mark all read</button>
                <button class="clear-all-btn" type="button">Clear all</button>
              </span>
            </div>
            <div id="notificationList">
              <div class="text-center py-3 text-muted"><small>Loading notifications...</small></div>
            </div>
            <div class="dropdown-footer text-center">
              <a href="#" class="text-decoration-none view-all-notifications"></a>
            </div>
          </div>
        </div>

        <ul class="navbar-nav-right">
          <li class="nav-item nav-profile dropdown">
            <a class="nav-link dropdown-toggle mzs-user" href="#" data-toggle="dropdown" id="profileDropdown" aria-haspopup="true" aria-expanded="false" aria-label="User menu">
              <span class="mzs-avatar">{{ $mzsInitials }}</span>
              <span class="username-text">{{ Auth::user()->name ?? 'Guest' }}</span>
              <i class="mdi mdi-chevron-down"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown mzs-menu mzs-usermenu" aria-labelledby="profileDropdown">
              <div class="mzs-menu-who">
                <span class="mzs-avatar lg">{{ $mzsInitials }}</span>
                <span><b>{{ Auth::user()->name ?? 'Guest' }}</b><small>{{ $storeName }}</small></span>
              </div>
              <a class="dropdown-item" href="{{ url('dashboard') }}"><i class="mdi mdi-home-outline"></i> Home</a>
              <a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="mdi mdi-account-cog-outline"></i> My profile &amp; password</a>
              @if(optional(optional(Auth::user())->role)->is_admin == 1)<a class="dropdown-item" href="{{ route('store-email.edit') }}"><i class="mdi mdi-email-outline"></i> Store email settings</a>@endif
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item mzs-out"><i class="mdi mdi-logout"></i> Sign out</button>
              </form>
            </div>
          </li>
        </ul>
      </div>

      {{-- phone: tap the user button for branch / sign out --}}
      <button type="button" class="mzs-icon-btn mzs-mobile-only" id="mobileLogoDropdownToggle" aria-haspopup="true" aria-expanded="false" aria-controls="mobileLogoDropdown">
        <span class="mzs-avatar">{{ $mzsInitials }}</span>
      </button>
      <div id="mobileLogoDropdown" class="mobile-logo-dropdown mzs-menu" role="menu" aria-labelledby="mobileLogoDropdownToggle" hidden>
        <div class="mzs-menu-who">
          <span class="mzs-avatar lg">{{ $mzsInitials }}</span>
          <span><b class="username-text-mobile">{{ Auth::user()->name ?? 'Guest' }}</b><small>{{ $storeName }}</small></span>
        </div>
        @if($storeSettings && $storeSettings->multibranch === 'Yes')
          <label class="mzs-branch block">
            <i class="mdi mdi-source-branch"></i>
            <select id="branchSelectorMobile" aria-label="Select Branch">
              @if($hasAllBranchAccess)
                <option value="all" {{ empty($defaultBranchId) ? 'selected' : '' }}>All branches</option>
              @endif
              @foreach($branches as $branch)
                <option value="{{ $branch->id }}" {{ $defaultBranchId == $branch->id ? 'selected' : '' }}>{{ $branch->branch_name }}</option>
              @endforeach
            </select>
            <i class="mdi mdi-chevron-down"></i>
          </label>
        @endif
        <a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="mdi mdi-account-cog-outline"></i> My profile &amp; password</a>
              @if(optional(optional(Auth::user())->role)->is_admin == 1)<a class="dropdown-item" href="{{ route('store-email.edit') }}"><i class="mdi mdi-email-outline"></i> Store email settings</a>@endif
        <div class="logout-mobile" role="none">
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dropdown-item mzs-out"><i class="mdi mdi-logout"></i> Sign out</button>
          </form>
        </div>
      </div>
    </nav>

    <div class="container-fluid page-body-wrapper">
      @include('includes.admin-sidebar')
      @yield('content')
    </div>
  </div>


    <!-- <script src="{{URL::to('/')}}/assets/js/tableToExcel.js"></script> -->
  <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.15.6/xlsx.full.min.js"></script> -->
  <script src="https://cdn.jsdelivr.net/npm/table-to-excel@1.0.1/dist/tableToExcel.min.js"></script>
  <!-- Scripts -->
  <script src="{{ url('admin/vendors/js/vendor.bundle.base.js') }}"></script>
  <script src="{{ url('admin/vendors/chart.js/Chart.min.js') }}"></script>
  <script src="{{ url('admin/vendors/datatables.net/jquery.dataTables.js') }}"></script>
  <script src="{{ url('admin/vendors/datatables.net-bs4/dataTables.bootstrap4.js') }}"></script>
  <script src="{{ url('admin/js/dataTables.select.min.js') }}"></script>
  <script>
    // (2026-12-12) every server-side table searches once typing stops (was one request per key, each a full search)
    if (window.jQuery && $.fn.dataTable) { $.extend(true, $.fn.dataTable.defaults, { searchDelay: 500 }); }
  </script>
  <script>
    // (2026-11-16) tables size to the page, not to fixed pixel widths measured when the table was built
    if (window.jQuery && jQuery.fn.dataTable) jQuery.extend(true, jQuery.fn.dataTable.defaults, { autoWidth: false });
  </script>
  <script src="{{ url('admin/js/scriptfont.js') }}"></script>
  <!-- <script src="{{ url('admin/js/off-canvas.js') }}"></script>
  <script src="{{ url('admin/js/hoverable-collapse.js') }}"></script>
  <script src="{{ url('admin/js/template.js') }}"></script> -->
  <script src="{{ url('admin/js/settings.js') }}"></script>
  <script src="{{ url('admin/js/todolist.js') }}"></script>
  <script src="{{ url('admin/js/select2.min.js') }}"></script>
  <script src="{{ url('admin/js/dashboard.js') }}"></script>
  <script src="{{ url('admin/js/Chart.roundedBarCharts.js') }}"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


  <script>
    // (2026-11-16) shell: menu toggle (desktop: hide/show, remembered; phone: slide in), phone user menu, "/" = menu search
    document.addEventListener('DOMContentLoaded', function () {
      var toggler = document.querySelector('.navbar-toggler');
      var sidebar = document.getElementById('sidebar');
      if (toggler && sidebar) {
        toggler.addEventListener('click', function (e) {
          e.stopPropagation();
          if (window.innerWidth <= 768) { sidebar.classList.toggle('active'); return; }
          var off = document.body.classList.toggle('mzs-sb-off');
          try { localStorage.setItem('mzs_sb_off', off ? '1' : '0'); } catch (err) {}
          window.dispatchEvent(new Event('resize'));   // charts / DataTables re-measure
        });
        document.addEventListener('click', function (e) {
          if (window.innerWidth <= 768 && sidebar.classList.contains('active') && !sidebar.contains(e.target)) sidebar.classList.remove('active');
        });
      }

      var mobileLogoToggle = document.getElementById('mobileLogoDropdownToggle');
      var mobileDropdown = document.getElementById('mobileLogoDropdown');
      if (mobileLogoToggle && mobileDropdown) {
        mobileLogoToggle.addEventListener('click', function (e) {
          e.preventDefault(); e.stopPropagation();
          var hidden = mobileDropdown.hasAttribute('hidden');
          if (hidden) mobileDropdown.removeAttribute('hidden'); else mobileDropdown.setAttribute('hidden', '');
          mobileLogoToggle.setAttribute('aria-expanded', hidden ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
          if (!mobileDropdown.contains(e.target) && !mobileLogoToggle.contains(e.target)) {
            mobileDropdown.setAttribute('hidden', '');
            mobileLogoToggle.setAttribute('aria-expanded', 'false');
          }
        });
      }

      document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        var el = document.activeElement, tag = el && el.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (el && el.isContentEditable)) return;
        var s = document.getElementById('menuSearch');
        if (!s) return;
        e.preventDefault();
        if (window.innerWidth <= 768 && sidebar) sidebar.classList.add('active');
        if (document.body.classList.contains('mzs-sb-off')) { document.body.classList.remove('mzs-sb-off'); try { localStorage.setItem('mzs_sb_off', '0'); } catch (err) {} }
        s.focus(); s.select();
      });
    });
  </script>
  <script>
// Helper function to get CSRF token
function getCsrfToken() {
    // Try multiple methods to get CSRF token
    const metaTag = document.querySelector('meta[name="csrf-token"]');
    if (metaTag && metaTag.content) {
        return metaTag.content;
    }
    
    const csrfInput = document.querySelector('input[name="_token"]');
    if (csrfInput && csrfInput.value) {
        return csrfInput.value;
    }
    
    if (window.csrfToken) {
        return window.csrfToken;
    }
    
    if (document.body.dataset.csrfToken) {
        return document.body.dataset.csrfToken;
    }
    
    console.warn('CSRF token not found');
    return null;
}
</script>
<script>
$(document).ready(function() {
    console.log('Notification system initializing...');
    
    // Define base URL
    const BASE_URL = '{{ url('/') }}';
    
    // Define route mappings
  window.routes = {
    'jobs.edit-details': '{{ route("jobs.edit-details", ["id" => ":id"]) }}',
    'leads.edit': '{{ route("leads.edit", ["lead" => ":lead"]) }}',
    'quotations.edit': '{{ route("quotations.edit", ["quotation" => ":quotation"]) }}', // ✅ ADD THIS
};
    
    // Generate URL from route name and parameters
    function generateUrl(route, params) {
        if (!window.routes[route]) {
            console.error('Route not found:', route);
            return null;
        }
        
        let url = window.routes[route];
        console.log('Original URL template:', url);
        console.log('Params to replace:', params);
        
        // Replace parameters
        for (const [key, value] of Object.entries(params)) {
            const placeholder = `:${key}`;
            if (url.includes(placeholder)) {
                url = url.replace(placeholder, value);
                console.log(`Replaced ${placeholder} with ${value}:`, url);
            }
        }
        
        // Remove any remaining placeholders
        url = url.replace(/:[^\/]+/g, '');
        
        console.log('Final URL:', url);
        return url;
    }
    
// Navigation handler - Add task handling
function navigateToNotification(navigationData) {
    if (!navigationData) {
        console.error('No navigation data provided');
        showToast('Cannot open: Missing navigation data', 'error');
        return;
    }
    
    console.log('=== NAVIGATING ===');
    console.log('Full navigation data:', navigationData);

    // (2026-11-19) the server gives the page address (e.g. invoice approval): open it as it is
    if (navigationData.url) { window.location.href = navigationData.url; return; }
    
    // Try to get ID from various possible locations
    let id = navigationData.id || navigationData.quotation_id || navigationData.related_id || navigationData.task_id;
    const type = navigationData.type || navigationData.notification_type;
    const action = navigationData.action || 'view';
    const route = navigationData.route;
    
    console.log('Extracted - Type:', type);
    console.log('Extracted - ID:', id);
    console.log('Extracted - Action:', action);
    console.log('Extracted - Route:', route);
    
    // ✅ Handle task navigation
    if ((type === 'task' || route === 'jobs.edit-details') && id) {
        console.log('Navigating to task/job edit page');
        // Your job edit route uses 'id' parameter
        const editUrl = BASE_URL + '/view/edit/job/' + navigationData.job_id + '/?task_id=' + id;
        console.log('Redirecting to:', editUrl);
        window.location.href = editUrl;
        return;
    }
    
    // Handle quotation navigation specifically
    if ((type === 'quotation' || route === 'quotations.edit' || type?.includes('quotation')) && id) {
        console.log('Navigating to quotation edit page for ID:', id);
        const editUrl = BASE_URL + '/quotations/' + id + '/edit';
        console.log('Redirecting to:', editUrl);
        window.location.href = editUrl;
        return;
    }
    
    // Handle regular navigation with action view
    if (action === 'view' && id) {
        let params = {};
        let url = null;
        
        // Check for quotation route
        if (route === 'quotations.edit') {
            params = { quotation: id };
            url = generateUrl(route, params);
        }
        // Handle jobs
        else if (route === 'jobs.edit-details') {
            params = { id: navigationData.job_id || id };
            url = generateUrl(route, params);
            // Add task_id as query parameter if needed
            if (navigationData.task_id && url) {
                url = url + '?task_id=' + navigationData.task_id;
            }
        }
        // Handle leads
        else if (route === 'leads.edit') {
            params = { lead: id };
            url = generateUrl(route, params);
        }
        // Try to generate URL from route if available
        else if (route && window.routes[route]) {
            params = { id: id };
            url = generateUrl(route, params);
        }
        
        console.log('Generated URL:', url);
        
        if (url && url !== '#' && !url.includes('::')) {
            console.log('SUCCESS: Navigating to:', url);
            window.location.href = url;
        } else {
            console.error('FAILED: Could not generate valid URL');
            showToast('Unable to open notification: Invalid URL', 'error');
        }
    } else if (id && !action) {
        // Fallback: try to navigate based on type
        if (type === 'quotation' || (navigationData.quotation_id)) {
            const editUrl = BASE_URL + '/quotations/' + id + '/edit';
            console.log('Fallback navigation to:', editUrl);
            window.location.href = editUrl;
        } else if (type === 'task' && navigationData.job_id) {
            const editUrl = BASE_URL + '/view/edit/job/' + navigationData.job_id + '/?task_id=' + id;
            console.log('Fallback task navigation to:', editUrl);
            window.location.href = editUrl;
        } else {
            showToast('Unable to determine navigation destination', 'error');
        }
    } else {
        console.warn('Unknown or missing navigation action:', { action, id });
        showToast('Unable to open notification', 'error');
    }
}
// Add this function to debug notification data
function debugNotificationData() {
    $.ajax({
        url: BASE_URL + '/notifications',
        type: 'GET',
        data: { limit: 5 },
        dataType: 'json',
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            console.log('=== DEBUG: First 5 notifications ===');
            if (response.notifications && response.notifications.length > 0) {
                response.notifications.forEach(function(notification, index) {
                    console.log(`Notification ${index + 1}:`, {
                        id: notification.id,
                        type: notification.type,
                        title: notification.title,
                        data: notification.data,
                        has_navigation: notification.data && notification.data.navigation ? 'YES' : 'NO',
                        navigation: notification.data?.navigation
                    });
                });
            } else {
                console.log('No notifications found');
            }
        },
        error: function(xhr) {
            console.error('Failed to fetch notifications for debug:', xhr.status);
        }
    });
}

// Call this from browser console to debug: debugNotificationData()
    
    // Load notifications
    function loadNotifications() {
        $.ajax({
            url: BASE_URL + '/notifications',
            type: 'GET',
            data: { limit: 15 },
            dataType: 'json',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                console.log('Notifications loaded:', response);
                updateNotificationDropdown(response);
            },
            error: function(xhr, status, error) {
                console.error('Error loading notifications:', error);
                $('#notificationList').html(`
                    <div class="text-center py-4 text-muted">
                        <i class="ti-bell" style="font-size: 2rem; opacity: 0.3;"></i>
                        <p class="mt-2 mb-0"><small>Unable to load notifications</small></p>
                    </div>
                `);
            }
        });
    }
    
    // Update notification dropdown
  // Update notification dropdown - REPLACE the entire function
function updateNotificationDropdown(data) {
    console.log('Updating dropdown with data:', data);
    
    // Update notification count badge
    const count = data.unread_count || 0;
    const $badge = $('#notificationCount');
    
    if (count > 0) {
        $badge.text(count > 99 ? '99+' : count).show();
    } else {
        $badge.hide();
    }
    
    // Update notification list
    let html = '';
    
    if (!data.notifications || data.notifications.length === 0) {
        html = '<div class="text-center py-4 text-muted">' +
               '<i class="ti-bell" style="font-size: 2rem; opacity: 0.3;"></i>' +
               '<p class="mt-2 mb-0"><small>No notifications</small></p>' +
               '</div>';
    } else {
        data.notifications.forEach(function(item) {
            const isRead = item.is_read;
            const timeAgo = getTimeAgo(item.created_at);
            
            // ✅ FIX: Get navigation from item.data.navigation (not item.navigation)
            const navigation = item.data?.navigation || null;
            
            console.log(`Notification ${item.id}:`, {
                type: item.type,
                notification_type: item.notification_type,
                has_navigation: !!navigation,
                navigation: navigation,
                full_data: item.data  // Debug: see full data structure
            });
            
            // Determine priority class and icon
            let priorityClass = 'info';
            let typeIcon = 'ti-bell';
            
            if (item.priority === 'Urgent') {
                priorityClass = 'danger';
                typeIcon = 'ti-alert';
            } else if (item.priority === 'Important') {
                priorityClass = 'warning';
                typeIcon = 'ti-star';
            }
            
            // Override icon based on notification type
            if (item.notification_type) {
                switch(item.notification_type) {
                    case 'job_update_confirmation':
                    case 'job_assigned':
                    case 'job_updated':
                    case 'job_completed':
                        typeIcon = 'ti-briefcase';
                        break;
                    case 'subtask_status_updated':
                        typeIcon = 'ti-check-box';
                        break;
                    case 'activity_assigned':
                        typeIcon = 'ti-panel';
                        break;
                    case 'quotation_approval_required':
                    case 'quotation_rejected':
                    case 'quotation_approved':
                        typeIcon = 'ti-file';
                        break;
                    default:
                        typeIcon = 'ti-bell';
                }
            }
            
            // ✅ FIX: Store navigation data correctly
            const navigationData = navigation ? encodeURIComponent(JSON.stringify(navigation)) : '';
            const hasNavigation = navigation ? 'true' : 'false';
             const attachmentHtml = item.has_attachment ? 
                `<a href="${BASE_URL}/notifications/${item.id}/download-attachment?type=${item.type}" 
                    target="_blank" 
                    class="attachment-link" 
                    style="margin-left: 5px; text-decoration: none;"
                    onclick="event.stopPropagation()">
                    <i class="ti-file text-secondary"></i> 
                    <small class="text-secondary">Download</small>
                </a>` : '';
            // Create notification HTML
            html += `
                <div class="dropdown-item notification-item ${!isRead ? 'unread' : ''}" 
                     data-id="${item.id}"
                     data-type="${item.type}"
                     data-navigation='${navigationData}'
                     data-has-navigation="${hasNavigation}"
                     style="cursor: pointer; white-space: normal; ${!isRead ? 'background-color: #f0f7ff;' : ''}">
                    <div class="d-flex align-items-start">
                        <div class="mr-2">
                            <i class="${typeIcon} text-${priorityClass}" style="font-size: 1.1rem;"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="text-${priorityClass}" style="font-size: 0.85rem;">
                                    ${escapeHtml(item.priority || 'Normal')}
                                </strong>
                                <small class="text-muted" style="font-size: 0.7rem;">
                                    ${timeAgo}
                                </small>
                            </div>
                            <div class="notification-title font-weight-bold" style="font-size: 0.9rem;">
                                ${escapeHtml(item.title)}
                            </div>
                            <div class="notification-message text-muted small" style="font-size: 0.8rem;">
                                ${truncateText(escapeHtml(item.message), 60)}
                            </div>
                              <div class="d-flex justify-content-between align-items-center mt-1">
                                <small class="text-primary">${item.attachment_name || ''}</small>
                                ${attachmentHtml}
                            </div>
                            <div class="mt-1">
                                <small class="text-primary">${escapeHtml(item.notification_type || 'General')}</small>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
    }
    
    $('#notificationList').html(html);
    if (window.mzsToastNew) window.mzsToastNew(data.notifications || []);
}
    
    // Escape HTML to prevent XSS
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // Mark as read
    function markAsRead(notificationId, type, callback) {
        $.ajax({
            url: BASE_URL + '/notifications/' + notificationId + '/read',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                type: type
            },
            success: function(response) {
                if (response.success) {
                    const $item = $(`.notification-item[data-id="${notificationId}"]`);
                    $item.removeClass('unread').css('background-color', '');
                    loadNotifications();
                    
                    if (callback && typeof callback === 'function') {
                        callback();
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Error marking notification as read:', error);
                if (callback && typeof callback === 'function') {
                    callback();
                }
            }
        });
    }
    
    // Mark all as read
    function markAllAsRead() {
        $.ajax({
            url: BASE_URL + '/notifications/mark-all-read',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    loadNotifications();
                    showToast('All notifications marked as read', 'success');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error marking all as read:', error);
            }
        });
    }
    
    // Clear all notifications
    function clearAllNotifications() {
        if (confirm('Are you sure you want to clear all notifications?')) {
            $.ajax({
                url: BASE_URL + '/notifications/clear-all',
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        loadNotifications();
                        showToast('All notifications cleared', 'success');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error clearing notifications:', error);
                }
            });
        }
    }
    
    // Get time ago
    function getTimeAgo(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const seconds = Math.floor((now - date) / 1000);
        
        if (seconds < 60) return 'just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
        if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
        return date.toLocaleDateString();
    }
    
    // Truncate text
    function truncateText(text, length) {
        if (!text) return '';
        return text.length > length ? text.substr(0, length) + '...' : text;
    }
    
    // Show toast message
    function showToast(message, type) {
        console.log(message);
        // You can implement a proper toast notification here
        if (typeof toastr !== 'undefined') {
            toastr[type](message);
        }
    }
    
// Click handler for notifications - Enhanced for tasks
$(document).on('click', '.notification-item', function(e) {
    e.preventDefault();
    e.stopPropagation();
    
    const notificationId = $(this).data('id');
    const notificationType = $(this).data('type');
    const hasNavigation = $(this).data('has-navigation');
    
    let navigationData = null;
    
    console.log('=== NOTIFICATION CLICKED ===');
    console.log('Notification ID:', notificationId);
    console.log('Notification Type:', notificationType);
    console.log('Has Navigation:', hasNavigation);
    
    if (hasNavigation === 'true' || hasNavigation === true) {
        try {
            const navData = $(this).attr('data-navigation');
            console.log('Raw navigation data:', navData);
            
            if (navData && navData !== '') {
                navigationData = JSON.parse(decodeURIComponent(navData));
                console.log('Parsed navigation data:', navigationData);
            }
        } catch (e) {
            console.error('Error parsing navigation data:', e);
            navigationData = null;
        }
    }
    
    // If still no navigation data, try to get from the item's data attribute
    if (!navigationData) {
        const dataNav = $(this).data('navigation');
        if (dataNav && typeof dataNav === 'object') {
            navigationData = dataNav;
            console.log('Got navigation from data-navigation object:', navigationData);
        }
    }
    
    markAsRead(notificationId, notificationType, function() {
        if (navigationData && navigationData.id) {
            // Direct navigation for tasks
            if (navigationData.type === 'task' && navigationData.job_id) {
                const editUrl = BASE_URL + '/view/edit/job/' + navigationData.job_id + '/?task_id=' + navigationData.id;
                console.log('Redirecting to task:', editUrl);
                window.location.href = editUrl;
            }
            // Direct navigation for quotations
            else if (navigationData.type === 'quotation' || navigationData.route === 'quotations.edit') {
                const editUrl = BASE_URL + '/quotations/' + navigationData.id + '/edit';
                console.log('Redirecting to quotation edit:', editUrl);
                window.location.href = editUrl;
            } 
            else {
                navigateToNotification(navigationData);
            }
        } else {
            console.warn('No navigation data available for notification:', notificationId);
            showToast('This notification does not have a link', 'info');
        }
    });
});
    
    // Event handlers
    $(document).on('click', '.mark-all-read-btn', function(e) {
        e.preventDefault();
        markAllAsRead();
    });
    
    $(document).on('click', '.clear-all-btn', function(e) {
        e.preventDefault();
        clearAllNotifications();
    });
    
    $('#notificationDropdown').on('click', function() {
        loadNotifications();
    });
    
    // Initial load
    loadNotifications();
    
    // (2026-12-12) refresh every 60 seconds, only while this tab is on screen (tabs left open in the
    // background used to ask every 30 s each and kept the server busy); a tab that comes back refreshes at once
    var notifLast = Date.now();
    setInterval(function () {
        if (document.hidden) return;
        notifLast = Date.now();
        loadNotifications();
    }, 60000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && Date.now() - notifLast > 60000) {
            notifLast = Date.now();
            loadNotifications();
        }
    });
});



</script>
<script>
    $.fn.dataTable.defaults.pageLength = 25;
    $.fn.dataTable.defaults.lengthMenu = [25, 50, 100, 500, 1000];
</script>
  @yield('script')

{{-- ═══════════════════════════════════════════════════════════════
     IDLE TIMEOUT HANDLER
     - Watches for inactivity
     - Shows warning modal 2 min before session expires
     - Auto-redirects to login with message if no response
     - "Stay Signed In" pings server to refresh session
     - Session lifetime synced from Laravel config automatically
════════════════════════════════════════════════════════════════ --}}
<style>
  #idleOverlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(0,0,0,0.50);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
    align-items: center;
    justify-content: center;
    font-family: 'Nunito', 'DM Sans', sans-serif;
  }
  #idleOverlay.show { display: flex; }
  #idleBox {
    background: #fff;
    border-radius: 20px;
    padding: 40px 44px;
    max-width: 400px;
    width: 90vw;
    text-align: center;
    box-shadow: 0 24px 64px rgba(0,0,0,0.22);
    animation: idlePopIn 0.25s ease;
  }
  @keyframes idlePopIn {
    from { opacity:0; transform: scale(0.92) translateY(12px); }
    to   { opacity:1; transform: scale(1)    translateY(0);    }
  }
  #idleBox .idle-icon { font-size: 52px; margin-bottom: 14px; line-height:1; }
  #idleBox h3 {
    font-size: 20px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 10px;
  }
  #idleBox p {
    font-size: 14px;
    color: #6b7280;
    margin-bottom: 28px;
    line-height: 1.65;
  }
  #idleCountdown {
    display: inline-block;
    font-weight: 800;
    font-size: 16px;
    color: #dc2626;
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 6px;
    padding: 1px 8px;
    letter-spacing: 0.04em;
  }
  .idle-actions {
    display: flex;
    gap: 12px;
    justify-content: center;
  }
  .btn-idle-stay {
    flex: 1;
    padding: 12px 0;
    background: #1a56db;
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s, transform 0.1s;
  }
  .btn-idle-stay:hover    { background: #1340a8; transform: translateY(-1px); }
  .btn-idle-stay:active   { transform: translateY(0); }
  .btn-idle-logout {
    flex: 1;
    padding: 12px 0;
    background: #f3f4f6;
    color: #374151;
    border: none;
    border-radius: 10px;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.2s;
  }
  .btn-idle-logout:hover { background: #e5e7eb; }
</style>

<div id="idleOverlay" role="dialog" aria-modal="true" aria-labelledby="idleTitle">
  <div id="idleBox">
    <div class="idle-icon">⏱️</div>
    <h3 id="idleTitle">Still there?</h3>
    <p>
      Your session will expire in <span id="idleCountdown">2:00</span>
      due to inactivity.<br>
      Click <strong>Stay Signed In</strong> to continue working.
    </p>
    <div class="idle-actions">
      <button class="btn-idle-stay"   id="btnIdleStay">Stay Signed In</button>
      <button class="btn-idle-logout" id="btnIdleLogout">Sign Out</button>
    </div>
  </div>
</div>

<script>
(function () {

  /* ── Config ─────────────────────────────────────────────────── */
  var SESSION_MINUTES  = {{ config('session.lifetime') }};  // from .env SESSION_LIFETIME
  var SESSION_MS       = SESSION_MINUTES * 60 * 1000;
  var WARN_BEFORE_MS   = 2 * 60 * 1000;  // show warning 2 min before expiry
  var LOGIN_URL        = "{{ route('login') }}";
  var LOGOUT_URL       = "{{ route('logout') }}";
  var CSRF             = "{{ csrf_token() }}";

  /* ── DOM refs ───────────────────────────────────────────────── */
  var overlay    = document.getElementById('idleOverlay');
  var countdownEl= document.getElementById('idleCountdown');
  var btnStay    = document.getElementById('btnIdleStay');
  var btnLogout  = document.getElementById('btnIdleLogout');

  /* ── Timers ─────────────────────────────────────────────────── */
  var idleTimer, countdownInterval, secsLeft;

  function resetIdle() {
    clearTimeout(idleTimer);
    clearInterval(countdownInterval);
    hideModal();
    // Fire warning when (session_lifetime - 2 min) of inactivity passes
    var delay = Math.max(SESSION_MS - WARN_BEFORE_MS, 30000); // minimum 30s for testing
    idleTimer = setTimeout(showWarning, delay);
  }

  /* ── Warning modal ──────────────────────────────────────────── */
  function showWarning() {
    secsLeft = Math.floor(WARN_BEFORE_MS / 1000);
    renderCountdown();
    overlay.classList.add('show');

    countdownInterval = setInterval(function () {
      secsLeft--;
      renderCountdown();
      if (secsLeft <= 0) {
        clearInterval(countdownInterval);
        doExpire();
      }
    }, 1000);
  }

  function hideModal() {
    overlay.classList.remove('show');
    clearInterval(countdownInterval);
  }

  function renderCountdown() {
    var m = Math.floor(secsLeft / 60);
    var s = secsLeft % 60;
    countdownEl.textContent = m + ':' + (s < 10 ? '0' : '') + s;
  }

  /* ── Actions ────────────────────────────────────────────────── */
  function doExpire() {
    try { sessionStorage.setItem('idle_msg', 'Your session expired due to inactivity. Please sign in again.'); } catch(e) {}
    window.location.href = LOGIN_URL;
  }

  function doLogout() {
    var form   = document.createElement('form');
    form.method = 'POST';
    form.action = LOGOUT_URL;
    var t       = document.createElement('input');
    t.type = 'hidden'; t.name = '_token'; t.value = CSRF;
    form.appendChild(t);
    document.body.appendChild(form);
    form.submit();
  }

  /* Stay: HEAD ping refreshes session cookie server-side */
  btnStay.addEventListener('click', function () {
    fetch(window.location.href, {
      method: 'HEAD',
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).catch(function(){});
    resetIdle();
  });

  btnLogout.addEventListener('click', doLogout);

  /* ── Activity listeners ─────────────────────────────────────── */
  ['mousemove','mousedown','keydown','touchstart','scroll','click']
    .forEach(function (e) {
      document.addEventListener(e, resetIdle, { passive: true });
    });

  /* ── Kick off ───────────────────────────────────────────────── */
  resetIdle();

})();
</script>
<script>
$(document).ready(function() {

    var $branchSelector = $('#branchSelector');
    var $branchMobile = $('#branchSelectorMobile');

    // Desktop Branch Change
    $branchSelector.on('change', function() {

        var newBranch = $(this).val();

        $.ajax({
            url: "{{ url('/change-branch') }}",
            type: "POST",
            data: {
                branch_id: newBranch,
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                location.reload();
            },
            error: function(xhr) {
                console.log(xhr.responseText);
            }
        });

    });

    // Mobile Branch Change
    $branchMobile.on('change', function() {

        var newBranch = $(this).val();

        $branchSelector.val(newBranch);

        $.ajax({
            url: "{{ url('/change-branch') }}",
            type: "POST",
            data: {
                branch_id: newBranch,
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                location.reload();
            },
            error: function(xhr) {
                console.log(xhr.responseText);
            }
        });

    });

}); 
</script>

@stack('scripts')
@include('partials.menu-access-links')
@auth @include('partials.mz-format') @include('partials.mz-toast') @include('partials.mz-refresh-lists') @endauth
{{-- (2026-11-20) date boxes in the company's date format --}}
{{-- (2026-11-20) company-format date picker switched off at the users' request: the browser's own date box is used.
     To bring it back: DATE_PICKER=company in .env, then php artisan optimize:clear --}}
@auth @if(config('app.date_picker') === 'company') @include('partials.mz-dates') @endif @endauth
{{-- (2026-11-17) help assistant, only for companies that have it on (Store settings > AI assistant) --}}
@auth @if(\App\Http\Controllers\MobizErpController::assistantEnabled()) @include('partials.mz-assistant') @endif @endauth
{{-- (2026-11-18) VAT filing reminder (admin / management) --}}
@auth @include('partials.vat-alert') @endauth
@include('partials.select-search')
@include('partials.mz-flash')
</body>
</html>
