<?php

namespace App\Http\Controllers;

use App\Services\AppAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-06) User access: one page for what each user may use, on the web (menus, home page) and in the mobile app
 * (app programs). Replaces the old User Access list, the per-user Menu page (user/{id}/menu) and the App access page.
 *  - By user: pick a user, then the Web menus tab (saved by menu.store) or the App programs tab (AppAccessController).
 *  - By menu: pick one web menu and tick the users who have it.
 */
class UserAccessController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    /** menus the company has switched on (admin-checked for the store) */
    private function companyMenuIds(): array
    {
        return DB::table('menu_details')->where('store_id', $this->sid())->where('is_admin', 1)->where('checked', 1)
            ->pluck('secondary_id')->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    private function users()
    {
        return DB::table('users as u')
            ->leftJoin('app_user_rol as ar', 'ar.id', '=', 'u.app_rol_id')
            ->leftJoin('user_rol as wr', 'wr.id', '=', 'u.rol_id')
            ->where('u.store_id', $this->sid())
            ->when(Schema::hasColumn('users', 'deleted_at'), fn ($q) => $q->whereNull('u.deleted_at'))
            ->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.email', 'u.user_type', 'u.app_rol_id', 'u.is_shop_admin', 'ar.name as app_role', 'wr.name as web_role'])
            ->map(function ($u) {
                $t = strtolower((string) $u->user_type);
                $u->web = $t !== 'app';
                $u->app = in_array($t, ['app', 'both'], true);
                return $u;
            });
    }

    public function index(Request $request)
    {
        $sid = $this->sid();
        $menuIds = $this->companyMenuIds();
        $users = $this->users();
        $webCount = DB::table('menu_details')->where('store_id', $sid)->where('is_admin', 0)->where('checked', 1)
            ->whereIn('secondary_id', $menuIds ?: [0])->groupBy('user_id')->selectRaw('user_id, COUNT(DISTINCT secondary_id) n')->pluck('n', 'user_id');
        $appReady = AppAccess::ready();
        $appCount = $appReady ? DB::table('app_user_icons')->where('store_id', $sid)->groupBy('user_id')->selectRaw('user_id, SUM(app_icons_id <> ' . AppAccess::NONE_ID . ') n')->pluck('n', 'user_id') : collect();
        $mode = $request->get('mode') === 'menu' ? 'menu' : 'user';
        $data = compact('users', 'webCount', 'appCount', 'appReady', 'mode') + ['sel' => null, 'tab' => null, 'menu' => null];

        if ($mode === 'menu') {
            $data['menus'] = DB::table('menus as m')->join('menu_primary as p', 'p.id', '=', 'm.primary_id')
                ->whereIn('m.id', $menuIds ?: [0])->where('m.status', 1)
                ->orderBy('p.display_order')->orderBy('m.Display_Order')->orderBy('m.secondary')
                ->get(['m.id', 'm.primary_id', 'm.secondary', 'p.name as primary_name']);
            $menu = $data['menus']->firstWhere('id', (int) $request->get('menu'));
            if ($menu) {
                $data['menu'] = $menu;
                $data['holders'] = DB::table('menu_details')->where('store_id', $sid)->where('is_admin', 0)->where('checked', 1)
                    ->where('secondary_id', $menu->id)->pluck('user_id')->map(fn ($i) => (int) $i)->flip()->all();
            }
            return view('user.access', $data);
        }

        $sel = $users->firstWhere('id', (int) $request->get('user'));
        if (!$sel) return view('user.access', $data);
        $tab = $request->get('tab');
        if (!in_array($tab, ['web', 'app'], true) || ($tab === 'web' && !$sel->web) || ($tab === 'app' && !$sel->app)) $tab = $sel->web ? 'web' : 'app';
        $data['sel'] = $sel;
        $data['tab'] = $tab;

        if ($tab === 'web') {
            $dashSel = Schema::hasColumn('menus', 'is_dashboard') ? 'COALESCE(m.is_dashboard, 0) as is_dashboard' : '0 as is_dashboard';
            $mine = DB::table('menu_details')->where('store_id', $sid)->where('user_id', $sel->id)->where('is_admin', 0)
                ->groupBy('secondary_id')->selectRaw('secondary_id, MAX(checked) as checked');
            $data['webMenus'] = DB::table('menus as m')
                ->join('menu_primary as p', 'm.primary_id', '=', 'p.id')
                ->leftJoinSub($mine, 'md', 'md.secondary_id', '=', 'm.id')
                ->whereIn('m.id', $menuIds ?: [0])->where('m.status', 1)
                ->select('m.id', 'm.primary_id', 'm.secondary', 'm.url', 'p.name as primary_name',
                    DB::raw('COALESCE(md.checked, 0) as checked'), DB::raw($dashSel))
                ->orderBy('p.display_order')->orderBy('m.Display_Order')->orderBy('m.secondary')
                ->get();
            $data['hasHomeCol'] = Schema::hasColumn('users', 'home_menu_id');
            $data['homeMenuId'] = $data['hasHomeCol'] ? (int) DB::table('users')->where('id', $sel->id)->value('home_menu_id') : 0;
        } elseif ($appReady) {
            $data['company'] = AppAccess::companyIcons($sid);
            $data['companyName'] = (string) DB::table('store')->where('id', $sid)->value('name');
            $data['access'] = AppAccess::forUser((object) ['id' => $sel->id, 'store_id' => $sid, 'app_rol_id' => $sel->app_rol_id]);
            $on = [];
            foreach ($data['access']['icons'] as $screen => $list) foreach ($list as $i) $on[$i->id] ??= $screen;
            $data['on'] = $on;
            // (2026-12-07) the screens this user's app opens (app role), to warn about one left without programs
            $data['roleScreens'] = AppAccess::roleScreens($sel->app_rol_id ? (int) $sel->app_rol_id : null);
            $data['others'] = $users->filter(fn ($u) => $u->id !== $sel->id && isset($appCount[$u->id]))->values();
        }
        return view('user.access', $data);
    }

    /** By menu: the ticked users have the menu, the other web users of the company do not */
    public function saveMenuUsers(Request $request)
    {
        $sid = $this->sid();
        $menuId = (int) $request->input('menu');
        abort_unless(in_array($menuId, $this->companyMenuIds(), true), 404);
        $primary = (int) DB::table('menus')->where('id', $menuId)->value('primary_id');
        $webIds = $this->users()->where('web', true)->pluck('id')->map(fn ($i) => (int) $i)->all();
        $picked = array_values(array_intersect($webIds, array_map('intval', (array) $request->input('users', []))));
        $now = now();
        DB::transaction(function () use ($sid, $menuId, $primary, $webIds, $picked, $now) {
            $base = fn () => DB::table('menu_details')->where('store_id', $sid)->where('secondary_id', $menuId)->where('is_admin', 0);
            $have = $base()->whereIn('user_id', $webIds ?: [0])->pluck('user_id')->map(fn ($i) => (int) $i)->unique()->all();
            if ($picked) $base()->whereIn('user_id', $picked)->update(['checked' => 1, 'primary_id' => $primary, 'updated_at' => $now]);
            $off = array_values(array_diff($webIds, $picked));
            if ($off) $base()->whereIn('user_id', $off)->update(['checked' => 0, 'updated_at' => $now]);
            $new = array_map(fn ($u) => ['store_id' => $sid, 'secondary_id' => $menuId, 'user_id' => $u, 'is_admin' => 0,
                'primary_id' => $primary, 'checked' => 1, 'updated_at' => $now], array_values(array_diff($picked, $have)));
            foreach (array_chunk($new, 200) as $c) DB::table('menu_details')->insert($c);
        });
        foreach ($webIds as $u) Cache::forget('menu_access_user_' . $sid . '_' . $u);
        $name = DB::table('menus')->where('id', $menuId)->value('secondary');
        return redirect()->route('user.access', ['mode' => 'menu', 'menu' => $menuId])
            ->with('success', $name . ': ' . count($picked) . ' user(s) have it now.');
    }

    /** old addresses: the per-user Menu page and the App access page open here */
    public function legacyMenu($id)
    {
        session()->reflash();
        return redirect()->route('user.access', ['user' => (int) $id, 'tab' => 'web']);
    }

    public function legacyApp(Request $request)
    {
        session()->reflash();
        return redirect()->route('user.access', array_filter(['user' => (int) $request->get('user') ?: null, 'tab' => 'app']));
    }
}
