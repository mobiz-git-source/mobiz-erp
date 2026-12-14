@extends('layouts.layout')
@section('content')
{{-- (2026-12-06) User access: web menus and app programs per user, or the users of one web menu. Replaces the old
     User Access list, the per-user Menu page and the App access page. --}}
@include('partials.mz-style')
<style>
  .ua-mode { display:inline-flex; border:1px solid var(--line); border-radius:10px; overflow:hidden; background:#fff; }
  .ua-mode a { padding:7px 14px; font-size:.8rem; font-weight:700; color:#475569 !important; text-decoration:none !important; }
  .ua-mode a.on { background:var(--accent); color:#fff !important; }
  .ua-wrap { display:grid; grid-template-columns:300px minmax(0, 1fr); gap:12px; align-items:start; }
  @media (max-width: 1000px) { .ua-wrap { grid-template-columns:1fr; } }
  .ua-find { padding:10px 14px; border-bottom:1px solid var(--line); display:flex; flex-direction:column; gap:8px; }
  .ua-find input, .ua-find select { width:100%; }
  .ua-list { max-height:calc(100vh - 260px); overflow:auto; }
  .ua-list a { display:flex; justify-content:space-between; align-items:center; gap:8px; padding:9px 14px; border-bottom:1px solid #f1f2f6; color:#0f172a !important; text-decoration:none !important; }
  .ua-list a:hover { background:#f8f9ff; } .ua-list a.on { background:#eef2ff; box-shadow:inset 3px 0 0 var(--accent); }
  .ua-list strong { display:block; font-size:.84rem; } .ua-list small { display:block; font-size:.72rem; color:var(--muted); }
  .ua-list .ua-sec { padding:6px 14px; font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); background:#f8fafc; border-bottom:1px solid var(--line); }
  .ua-pills { display:flex; flex-direction:column; align-items:flex-end; gap:3px; }
  .ua-pill { font-size:.66rem; font-weight:700; padding:2px 8px; border-radius:999px; white-space:nowrap; }
  .ua-pill.web { background:#e0f2fe; color:#075985; } .ua-pill.app { background:#ede9fe; color:#5b21b6; }
  .ua-pill.none { background:#f1f5f9; color:#64748b; } .ua-pill.adm { background:#dcfce7; color:#166534; }
  .ua-head { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:10px; padding:12px 14px 0; border-bottom:1px solid var(--line); }
  .ua-head h3 { margin:0; font-size:1rem; font-weight:800; } .ua-head p { margin:2px 0 8px; font-size:.78rem; color:var(--muted); }
  .ua-tabs { display:flex; gap:4px; }
  .ua-tabs a { padding:8px 14px; font-size:.82rem; font-weight:700; color:#64748b !important; text-decoration:none !important; border-bottom:2px solid transparent; }
  .ua-tabs a.on { color:var(--accent) !important; border-bottom-color:var(--accent); }
  .ua-empty { padding:40px 20px; text-align:center; color:var(--muted); font-size:.86rem; }
  /* web menus */
  .ma-bar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:12px 14px; border-bottom:1px solid var(--line); }
  .ma-bar input[type=search] { height:34px; width:260px; max-width:100%; border:1px solid var(--line) !important; background:#fff; border-radius:8px; padding:0 12px; font-size:.82rem; }
  .ma-bar .lnk { border:1px solid var(--line) !important; background:#fff; border-radius:8px; height:32px; padding:0 12px; font-size:.76rem; font-weight:700; color:#374151; cursor:pointer; }
  .ma-bar .lnk:hover { border-color:#c7cbf5; color:#4338ca; }
  .ma-bar .cnt { margin-left:auto; font-size:.78rem; font-weight:800; color:#4338ca; background:#eef2ff; border-radius:999px; padding:4px 12px; }
  .ma-home { margin:12px 14px 0; padding:10px 12px; border-radius:12px; background:#f5f6ff; border:1px solid #e0e7ff; display:flex; gap:14px; align-items:center; flex-wrap:wrap; font-size:.82rem; }
  .ma-home .ttl { color:#3730a3; font-weight:800; } .ma-home .now { font-weight:800; color:#111827; }
  .ma-home label { display:inline-flex; align-items:center; gap:6px; cursor:pointer; font-weight:600; color:#4b5563; margin:0; }
  .ma-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:12px; padding:12px 14px; }
  .ma-sec { border:1px solid var(--line); border-radius:12px; overflow:hidden; background:#fff; }
  .ma-sec-h { display:flex; align-items:center; gap:10px; padding:9px 12px; background:#f8f9fc; border-bottom:1px solid var(--line); cursor:pointer; user-select:none; }
  .ma-sec-h strong { flex:1; font-size:.85rem; }
  .ma-sec-h small { font-size:.7rem; font-weight:800; color:#6b7280; background:#fff; border:1px solid var(--line); border-radius:999px; padding:1px 8px; }
  .ma-sec ul { list-style:none; margin:0; padding:6px 0; }
  .ma-sec li { display:flex; align-items:center; gap:10px; padding:5px 12px; font-size:.82rem; }
  .ma-sec li:hover { background:#fafbff; }
  .ma-sec li label { flex:1; cursor:pointer; margin:0; color:#1f2937; }
  .ma-sec li.off label { color:#9ca3af; }
  .ma-sec input[type=checkbox] { width:16px; height:16px; accent-color:var(--accent); cursor:pointer; flex:none; }
  .ma-dash { font-size:.64rem; font-weight:800; color:#4338ca; background:#eef2ff; border-radius:999px; padding:1px 7px; white-space:nowrap; }
  .ma-homeopt { display:inline-flex; align-items:center; gap:4px; font-size:.7rem; font-weight:700; color:#6b7280; cursor:pointer; white-space:nowrap; margin:0; }
  .ma-homeopt input { accent-color:#16a34a; } .ma-homeopt.is { color:#15803d; }
  li.off .ma-homeopt { opacity:.35; pointer-events:none; }
  .ma-note { margin:12px 14px 0; padding:10px 12px; border-radius:10px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; font-size:.8rem; }
  /* app programs */
  .aa-tools { display:flex; gap:6px; flex-wrap:wrap; align-items:center; padding:10px 14px; border-bottom:1px solid var(--line); }
  .aa-tools p { margin:0; flex:1; font-size:.78rem; color:var(--muted); }
  .aa-in { height:32px; border:1px solid #e3e7ef; border-radius:9px; padding:0 9px; font-size:.78rem; background:#fff; }
  .aa-src { margin:10px 14px 0; font-size:.76rem; color:var(--muted); }
  .aa-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px; padding:12px 14px; }
  @media (max-width: 1200px) { .aa-grid { grid-template-columns:1fr; } }
  .aa-scr { border:1px solid var(--line); border-radius:12px; overflow:hidden; }
  .aa-scr h4 { margin:0; padding:9px 12px; background:#f8fafc; border-bottom:1px solid var(--line); font-size:.8rem; font-weight:800; display:flex; justify-content:space-between; align-items:center; }
  .aa-scr h4 button { border:0; background:transparent; color:var(--accent); font-size:.72rem; font-weight:700; cursor:pointer; }
  .aa-row { display:grid; grid-template-columns:22px 1fr 120px; gap:8px; align-items:center; padding:7px 12px; border-bottom:1px solid #f4f5f8; }
  .aa-row:last-child { border-bottom:0; }
  .aa-row input[type=checkbox] { width:16px; height:16px; accent-color:var(--accent); cursor:pointer; }
  .aa-row label { margin:0; font-size:.82rem; font-weight:600; cursor:pointer; } .aa-row label small { display:block; font-size:.7rem; color:var(--muted); font-weight:500; }
  .aa-row select { height:28px; border:1px solid #e3e7ef; border-radius:7px; font-size:.74rem; padding:0 6px; background:#fff; }
  .aa-row select:disabled { opacity:.35; }
  .aa-row.moved label small { color:#b45309; font-weight:700; }
  .aa-warn { margin:10px 14px 0; padding:9px 12px; border-radius:10px; background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; font-size:.8rem; }
  .aa-warn ul { margin:4px 0 0; padding-left:18px; } .aa-warn:empty { display:none; }
  /* by menu */
  .um-row { display:grid; grid-template-columns:22px 1fr auto; gap:10px; align-items:center; padding:8px 14px; border-bottom:1px solid #f4f5f8; cursor:pointer; margin:0; }
  .um-row:hover { background:#fafbff; }
  .um-row input { width:16px; height:16px; accent-color:var(--accent); }
  .um-row strong { font-size:.84rem; } .um-row small { display:block; font-size:.72rem; color:var(--muted); }
  .ua-foot { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border-top:1px solid var(--line); position:sticky; bottom:0; background:#fff; border-radius:0 0 14px 14px; z-index:4; }
  .ua-foot .sum { font-size:.8rem; color:var(--muted); }
</style>
@php $qs = fn (array $p) => route('user.access', array_filter($p, fn ($x) => $x !== null && $x !== '')); @endphp

<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz">
      <div class="mz-hero">
        <div><h1>User access</h1><p>What each user can open on the web (menus, home page) and in the mobile app (programs)</p></div>
        <div class="mz-right" style="display:flex;gap:8px;align-items:center">
          <span class="ua-mode">
            <a href="{{ $qs([]) }}" class="{{ $mode === 'user' ? 'on' : '' }}"><i class="mdi mdi-account-outline"></i> By user</a>
            <a href="{{ $qs(['mode' => 'menu']) }}" class="{{ $mode === 'menu' ? 'on' : '' }}"><i class="mdi mdi-view-list-outline"></i> By menu</a>
          </span>
          <a class="mz-hb" href="{{ route('user.index') }}"><i class="mdi mdi-account-multiple-outline"></i> Users</a>
        </div>
      </div>
      @if ($m = session('success'))<div class="mz-alert ok">{{ $m }}</div>@endif
      @if ($m = session('error'))<div class="mz-alert err">{{ $m }}</div>@endif

      @if($mode === 'menu')
      {{-- ============ BY MENU ============ --}}
      <div class="ua-wrap">
        <div class="mz-card">
          <div class="ua-find"><input type="search" class="mz-search" id="uaFind" placeholder="Find a menu…" autocomplete="off"></div>
          <div class="ua-list" id="uaList">
            @php $lastSec = null; @endphp
            @forelse($menus as $mn)
              @if($mn->primary_name !== $lastSec)<div class="ua-sec" data-sec>{{ $lastSec = $mn->primary_name }}</div>@endif
              <a href="{{ $qs(['mode' => 'menu', 'menu' => $mn->id]) }}" class="{{ $menu && $menu->id === $mn->id ? 'on' : '' }}" data-q="{{ strtolower($mn->secondary . ' ' . $mn->primary_name) }}">
                <span><strong>{{ $mn->secondary }}</strong></span>
              </a>
            @empty
              <div class="ua-empty">No menus are switched on for this company yet.</div>
            @endforelse
          </div>
        </div>
        <div class="mz-card" style="overflow:visible">
          @if(!$menu)
            <div class="ua-empty">Pick a menu on the left, then tick the users who may open it.</div>
          @else
            @php $webUsers = $users->where('web', true); @endphp
            <form method="post" action="{{ route('user.access.store') }}" id="umForm">
              @csrf
              <input type="hidden" name="menu" value="{{ $menu->id }}">
              <div class="ua-head" style="padding-bottom:10px">
                <div><h3>{{ $menu->primary_name }} › {{ $menu->secondary }}</h3><p style="margin-bottom:0">Tick the users who may open it. Shop admins see every menu anyway.</p></div>
                <span style="display:flex;gap:6px">
                  <button type="button" class="mz-btn" data-um="1">Tick all</button>
                  <button type="button" class="mz-btn" data-um="0">Untick all</button>
                </span>
              </div>
              @forelse($webUsers as $u)
                <label class="um-row">
                  <input type="checkbox" name="users[]" value="{{ $u->id }}" {{ isset($holders[$u->id]) ? 'checked' : '' }}>
                  <span><strong>{{ $u->name }}</strong><small>{{ $u->email }}{{ $u->web_role ? ' · ' . $u->web_role : '' }}</small></span>
                  @if((int) $u->is_shop_admin === 1)<span class="ua-pill adm">shop admin</span>@endif
                </label>
              @empty
                <div class="ua-empty">No web users.</div>
              @endforelse
              <div class="ua-foot">
                <span class="sum"><b id="umN">{{ count($holders) }}</b> user(s) ticked</span>
                <button type="submit" class="mz-btn pri"><i class="mdi mdi-content-save-outline"></i> Save</button>
              </div>
            </form>
          @endif
        </div>
      </div>

      @else
      {{-- ============ BY USER ============ --}}
      <div class="ua-wrap">
        <div class="mz-card">
          <div class="ua-find">
            <input type="search" class="mz-search" id="uaFind" placeholder="Find a user…" autocomplete="off">
          </div>
          <div class="ua-list" id="uaList">
            @forelse($users as $u)
              <a href="{{ $qs(['user' => $u->id, 'tab' => $tab]) }}" class="{{ $sel && $sel->id === $u->id ? 'on' : '' }}" data-q="{{ strtolower($u->name . ' ' . $u->email . ' ' . $u->web_role . ' ' . $u->app_role) }}">
                <span><strong>{{ $u->name }}</strong><small>{{ $u->email }}</small></span>
                <span class="ua-pills">
                  @if($u->web)
                    @if((int) $u->is_shop_admin === 1)<span class="ua-pill adm">web: admin</span>
                    @else<span class="ua-pill {{ ($webCount[$u->id] ?? 0) ? 'web' : 'none' }}">web: {{ $webCount[$u->id] ?? 0 }}</span>@endif
                  @endif
                  @if($u->app)<span class="ua-pill {{ isset($appCount[$u->id]) ? 'app' : 'none' }}">app: {{ isset($appCount[$u->id]) ? ((int) $appCount[$u->id] ?: 'none') : 'not set' }}</span>@endif
                </span>
              </a>
            @empty
              <div class="ua-empty">No users.</div>
            @endforelse
          </div>
        </div>

        <div class="mz-card" style="overflow:visible">
          @if(!$sel)
            <div class="ua-empty">Pick a user on the left.<br><br><b>web</b>: menus ticked on the web · <b>app</b>: programs in the mobile app (<b>not set</b>: the app still shows what their old app role showed).</div>
          @else
            <div class="ua-head">
              <div>
                <h3>{{ $sel->name }}</h3>
                <p>{{ $sel->email }}{{ $sel->web_role ? ' · web role ' . $sel->web_role : '' }}{{ $sel->app && $sel->app_role ? ' · app role ' . $sel->app_role : '' }}
                  · <a href="{{ route('user.edit', $sel->id) }}">edit user</a></p>
              </div>
              <div class="ua-tabs">
                @if($sel->web)<a href="{{ $qs(['user' => $sel->id, 'tab' => 'web']) }}" class="{{ $tab === 'web' ? 'on' : '' }}"><i class="mdi mdi-monitor"></i> Web menus</a>@endif
                @if($sel->app)<a href="{{ $qs(['user' => $sel->id, 'tab' => 'app']) }}" class="{{ $tab === 'app' ? 'on' : '' }}"><i class="mdi mdi-cellphone"></i> App programs</a>@endif
              </div>
            </div>

            @if($tab === 'web')
              {{-- ---- web menus (saved by menu.store) ---- --}}
              @php $groups = $webMenus->groupBy('primary_name'); $total = $webMenus->count(); $ticked = $webMenus->where('checked', 1)->count(); @endphp
              @if(!$total)
                <div class="ua-empty">No menus are switched on for this company yet. Please contact Mobiz support.</div>
              @else
              <form action="{{ route('menu.store', ['id' => $sel->id]) }}" method="POST" id="maForm">
                @csrf
                <input type="hidden" name="user_id" value="{{ $sel->id }}">
                <div class="ma-bar">
                  <input type="search" id="maQ" placeholder="Search a screen or section…" autocomplete="off">
                  <button type="button" class="lnk" data-ma="1">Tick all</button>
                  <button type="button" class="lnk" data-ma="0">Untick all</button>
                  <button type="button" class="lnk" id="maOnly">Only ticked</button>
                  <span class="cnt"><span id="maTicked">{{ $ticked }}</span> of {{ $total }} screens</span>
                </div>
                @if((int) $sel->is_shop_admin === 1)
                  <div class="ma-note">This user is a shop admin: they see every menu switched on for the company, whatever is ticked here. The home page below still applies.</div>
                @endif
                @if($hasHomeCol)
                <div class="ma-home">
                  <span><span class="ttl">Home page</span> · opens after sign-in and from "Home":</span>
                  <span class="now" id="maHomeNow"></span>
                  <label><input type="radio" name="home_menu_id" value="" {{ $homeMenuId ? '' : 'checked' }}> Main dashboard</label>
                  <span style="color:#6b7280;font-size:.76rem">or pick <b>Home</b> on a ticked dashboard below</span>
                </div>
                @endif
                <div class="ma-grid" id="maGrid">
                  @foreach($groups as $section => $items)
                    <div class="ma-sec" data-sec="{{ strtolower($section) }}">
                      <div class="ma-sec-h">
                        <input type="checkbox" class="ma-all" aria-label="All of {{ $section }}">
                        <strong>{{ $section }}</strong>
                        <small><span class="ma-n">{{ $items->where('checked', 1)->count() }}</span>/{{ $items->count() }}</small>
                      </div>
                      <ul>
                        @foreach($items as $m)
                          <li class="{{ $m->checked ? '' : 'off' }}" data-name="{{ strtolower($m->secondary) }}">
                            <input type="checkbox" class="ma-item" name="menu_details[]" id="menu_{{ $m->id }}" value="{{ $m->id }}" {{ $m->checked ? 'checked' : '' }}>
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
                <div class="ua-foot">
                  <span class="sum">Applies within 5 minutes (or when the user signs in again).</span>
                  <button type="submit" class="mz-btn pri" id="maSave"><i class="mdi mdi-content-save-outline"></i> Save web menus</button>
                </div>
              </form>
              @endif

            @elseif(!$appReady)
              <div class="ua-empty">Run SQL 26 first (it adds the app access table).</div>
            @elseif(!count($company))
              <div class="ua-empty">No app programs are switched on for this company yet.</div>
            @else
              {{-- ---- app programs (AppAccessController) ---- --}}
              @php $screensOf = $access['screens']; $nOn = count($on); @endphp
              <form method="post" action="{{ route('app-access.save', $sel->id) }}" id="aaForm">
                @csrf
                <div class="aa-tools">
                  <p>{!! $access['custom']
                    ? ($nOn ? 'Screens with programs: <b>' . e(implode(', ', $screensOf)) . '</b>' : '<b>No app programs</b>: the app shows no icons to this user.')
                    : ($sel->app_role
                        ? '<b>Not set yet</b>: ticked below is what the old app role (' . e($sel->app_role) . ') shows. Save to make it this user\'s list.'
                        : '<b>No app access</b>: no programs and no app role, so the app shows nothing. Tick programs and save to give access.') !!}</p>
                  @if($others->count())
                    <select class="aa-in" id="aaCopyFrom"><option value="">Copy from…</option>@foreach($others as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach</select>
                  @endif
                </div>
                <div class="aa-warn" id="aaWarn" data-screens='@json(array_values(array_diff($roleScreens ?? [], ['Management'])))' data-role="{{ $sel->app_role ?: 'none' }}"></div>
                <p class="aa-src">Listed: the {{ count($company) }} program(s) switched on for <b>{{ $companyName ?: 'this company' }}</b> (company #{{ auth()->user()->store_id }}) in the erpadmin icon settings. A program set to No there is not listed and no user gets it.</p>
                <div class="aa-grid">
                  @foreach(\App\Services\AppAccess::SCREENS as $scr)
                    @php $list = collect($company)->filter(fn ($i) => $i->screen === $scr); @endphp
                    @continue(!$list->count())
                    <div class="aa-scr">
                      <h4><span>{{ $scr }}{{ $scr === 'Management' ? ' (dashboard, approvals)' : '' }} screen</span>
                        <button type="button" data-scrall="{{ $scr }}">tick all</button></h4>
                      @foreach($list as $i)
                        @php $isOn = isset($on[$i->id]); $showOn = $on[$i->id] ?? (in_array($scr, $screensOf, true) ? $scr : ($screensOf[0] ?? $scr)); @endphp
                        <div class="aa-row {{ $isOn && $showOn !== $scr ? 'moved' : '' }}">
                          <input type="checkbox" id="aa{{ $i->id }}" data-scr="{{ $scr }}" data-code="#{{ $i->id }}{{ $i->url ? ' · ' . $i->url : '' }}" {{ $isOn ? 'checked' : '' }}>
                          <label for="aa{{ $i->id }}">{{ $i->name }}<small>{{ $isOn && $showOn !== $scr ? 'shown on ' . $showOn . ' · ' : '' }}#{{ $i->id }}{{ $i->url ? ' · ' . $i->url : '' }}</small></label>
                          <select name="icons[{{ $i->id }}]" {{ $isOn ? '' : 'disabled' }} title="The screen it shows on">
                            @foreach(\App\Services\AppAccess::SCREENS as $s2)<option value="{{ $s2 }}" {{ $showOn === $s2 ? 'selected' : '' }}>on {{ $s2 }}</option>@endforeach
                          </select>
                        </div>
                      @endforeach
                    </div>
                  @endforeach
                </div>
                <div class="ua-foot">
                  <span class="sum"><b id="aaN">{{ $nOn }}</b> program(s) ticked. Until the app update, an icon shows only on a screen the user's old app role opens.</span>
                  <span style="display:flex;gap:6px">
                    @if($access['custom'])<button type="submit" class="mz-btn" form="aaReset" title="Remove this user's list (the old app role applies again)">Clear list</button>@endif
                    <button type="submit" class="mz-btn pri"><i class="mdi mdi-content-save-outline"></i> Save app programs</button>
                  </span>
                </div>
              </form>
              <form method="post" action="{{ route('app-access.reset', $sel->id) }}" id="aaReset" onsubmit="return confirm('Remove the list of {{ addslashes($sel->name) }}? The old app role applies again.')">@csrf</form>
              <form method="post" action="{{ route('app-access.copy', $sel->id) }}" id="aaCopy">@csrf<input type="hidden" name="from" id="aaCopyId"></form>
            @endif
          @endif
        </div>
      </div>
      @endif
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
(function () {
  // left list search (users or menus); a section label hides when none of its menus match
  var f = document.getElementById('uaFind');
  if (f) f.addEventListener('input', function () {
    var q = this.value.toLowerCase().trim(), sec = null, any = false;
    document.querySelectorAll('#uaList > *').forEach(function (el) {
      if (el.hasAttribute('data-sec')) { if (sec) sec.style.display = any ? '' : 'none'; sec = el; any = false; return; }
      if (!el.dataset.q) return;
      var ok = !q || el.dataset.q.indexOf(q) >= 0; el.style.display = ok ? '' : 'none'; if (ok) any = true;
    });
    if (sec) sec.style.display = any ? '' : 'none';
  });
  var on = document.querySelector('#uaList a.on'); if (on) on.scrollIntoView({ block: 'center' });

  // ---- by menu ----
  var um = document.getElementById('umForm');
  if (um) {
    var n = function () { document.getElementById('umN').textContent = um.querySelectorAll('input[name="users[]"]:checked').length; };
    um.addEventListener('change', n);
    um.querySelectorAll('[data-um]').forEach(function (b) { b.onclick = function () { var v = b.dataset.um === '1'; um.querySelectorAll('input[name="users[]"]').forEach(function (c) { c.checked = v; }); n(); }; });
  }

  // ---- web menus ----
  var grid = document.getElementById('maGrid');
  if (grid) {
    var items = [].slice.call(grid.querySelectorAll('.ma-item')), onlyTicked = false;
    var filter = function () {
      var q = (document.getElementById('maQ').value || '').trim().toLowerCase();
      grid.querySelectorAll('.ma-sec').forEach(function (sec) {
        var secHit = q && sec.dataset.sec.indexOf(q) >= 0, shown = 0;
        sec.querySelectorAll('li').forEach(function (li) {
          var ok = (!q || secHit || li.dataset.name.indexOf(q) >= 0) && (!onlyTicked || li.querySelector('.ma-item').checked);
          li.style.display = ok ? '' : 'none'; if (ok) shown++;
        });
        sec.style.display = shown ? '' : 'none';
      });
    };
    var sync = function () {
      grid.querySelectorAll('.ma-sec').forEach(function (sec) {
        var boxes = [].slice.call(sec.querySelectorAll('.ma-item')), c = boxes.filter(function (b) { return b.checked; }).length, all = sec.querySelector('.ma-all');
        all.checked = c === boxes.length && c > 0; all.indeterminate = c > 0 && c < boxes.length; sec.querySelector('.ma-n').textContent = c;
      });
      items.forEach(function (b) {
        var li = b.closest('li'); li.classList.toggle('off', !b.checked);
        var r = li.querySelector('input[name=home_menu_id]');
        if (r && !b.checked && r.checked) { r.checked = false; var none = document.querySelector('input[name=home_menu_id][value=""]'); if (none) none.checked = true; }
      });
      document.getElementById('maTicked').textContent = items.filter(function (b) { return b.checked; }).length;
      var cur = document.querySelector('input[name=home_menu_id]:checked'), now = document.getElementById('maHomeNow');
      document.querySelectorAll('.ma-homeopt').forEach(function (l) { l.classList.toggle('is', !!l.querySelector('input:checked')); });
      if (now) now.textContent = cur && cur.value ? cur.dataset.label : 'Main dashboard';
      filter();
    };
    grid.addEventListener('change', function (e) {
      if (e.target.classList.contains('ma-all')) e.target.closest('.ma-sec').querySelectorAll('.ma-item').forEach(function (b) { if (b.closest('li').style.display !== 'none') b.checked = e.target.checked; });
      sync();
    });
    grid.addEventListener('click', function (e) {
      var h = e.target.closest('.ma-sec-h');
      if (h && e.target.tagName !== 'INPUT') { var a = h.querySelector('.ma-all'); a.checked = !a.checked; a.dispatchEvent(new Event('change', { bubbles: true })); }
    });
    document.querySelectorAll('[data-ma]').forEach(function (b) { b.onclick = function () { var v = b.dataset.ma === '1'; items.forEach(function (x) { if (x.closest('li').style.display !== 'none') x.checked = v; }); sync(); }; });
    document.getElementById('maOnly').onclick = function () { onlyTicked = !onlyTicked; this.textContent = onlyTicked ? 'Show all' : 'Only ticked'; filter(); };
    var t; document.getElementById('maQ').addEventListener('input', function () { clearTimeout(t); t = setTimeout(filter, 120); });
    document.addEventListener('change', function (e) { if (e.target.name === 'home_menu_id') sync(); });
    document.getElementById('maForm').addEventListener('submit', function () { var s = document.getElementById('maSave'); s.disabled = true; s.textContent = 'Saving…'; });
    sync();
  }

  // ---- app programs ----
  var form = document.getElementById('aaForm');
  if (form) {
    var aaSync = function (cb) {
      var row = cb.closest('.aa-row'), sel = row.querySelector('select'), moved = cb.checked && sel.value !== cb.dataset.scr;
      sel.disabled = !cb.checked; row.classList.toggle('moved', moved);
      row.querySelector('label small').textContent = (moved ? 'shown on ' + sel.value + ' · ' : '') + cb.dataset.code;
      document.getElementById('aaN').textContent = form.querySelectorAll('.aa-row input[type=checkbox]:checked').length;
    };
    // (2026-12-07) warn when a screen this user's app opens gets no programs (user 80: the Customer programs were
    // all set to show on another screen, so the app's Customer screen was empty), or programs sit on a screen
    // their app does not open yet
    var warnBox = document.getElementById('aaWarn'), opens = JSON.parse(warnBox.dataset.screens || '[]');
    var esc = function (t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; };
    var aaWarn = function () {
      var per = {}, msgs = [];
      form.querySelectorAll('.aa-row input[type=checkbox]:checked').forEach(function (c) { var s = c.closest('.aa-row').querySelector('select').value; per[s] = (per[s] || 0) + 1; });
      opens.forEach(function (s) { if (!per[s]) msgs.push('<b>' + esc(s) + ' screen</b>: no programs. This user\'s app opens it, so it will be empty. Tick programs for it, or set their "on" to ' + esc(s) + '.'); });
      Object.keys(per).forEach(function (s) { if (s !== 'Management' && opens.indexOf(s) < 0) msgs.push('<b>' + per[s] + ' program(s) on ' + esc(s) + '</b>: this user\'s app does not open that screen yet (app role ' + esc(warnBox.dataset.role) + '), so they will not show until the app update.'); });
      warnBox.innerHTML = msgs.length ? 'Check before saving:<ul><li>' + msgs.join('</li><li>') + '</li></ul>' : '';
      return msgs.length;
    };
    form.addEventListener('change', function (e) {
      if (e.target.matches('.aa-row input[type=checkbox]')) aaSync(e.target);
      if (e.target.matches('.aa-row select')) aaSync(e.target.closest('.aa-row').querySelector('input[type=checkbox]'));
      aaWarn();
    });
    form.addEventListener('submit', function (e) {
      // (2026-12-14) nothing ticked is allowed: the user gets no programs
      if (!form.querySelector('.aa-row input[type=checkbox]:checked')) {
        if (!confirm('Save with no programs? The app will show no icons to this user.')) e.preventDefault();
        return;
      }
      if (aaWarn() && !confirm('Some screens of this user\'s app will be empty or miss programs (see the note at the top). Save anyway?')) e.preventDefault();
    });
    aaWarn();
    form.addEventListener('click', function (e) {
      var b = e.target.closest('[data-scrall]'); if (!b) return;
      var boxes = form.querySelectorAll('.aa-row input[data-scr="' + b.dataset.scrall + '"]'), all = Array.prototype.every.call(boxes, function (c) { return c.checked; });
      boxes.forEach(function (c) { c.checked = !all; aaSync(c); }); b.textContent = all ? 'tick all' : 'untick all'; aaWarn();
    });
    var cp = document.getElementById('aaCopyFrom');
    if (cp) cp.addEventListener('change', function () { if (!this.value) return; if (confirm('Give this user the same programs as ' + this.options[this.selectedIndex].text + '?')) { document.getElementById('aaCopyId').value = this.value; document.getElementById('aaCopy').submit(); } else this.value = ''; });
  }
})();
</script>
@endsection
