<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-18) Server-side menu access. The sidebar only showed the menus a user is given; typing the address
 * still opened any page. Now a request whose address belongs to a menu item (the item's path, or a page under it:
 * customer -> customer/8650/edit) needs that menu:
 *   - a shop admin: the menus the company has (admin-checked for the store);
 *   - other users: the menus ticked for them (and that the company has).
 * Addresses that belong to no menu item (lookups, prints, saves called from a page, the dashboard) are not
 * checked, so screens keep working. When several menu items match, the longest one decides; having any menu
 * with that same address is enough.
 *
 * MENU_ACCESS_MODE: off | log (default: allow, but record what would be refused in menu_access_log / laravel.log)
 *                   | enforce (refuse with 403 and record it).
 * Menus are cached 5 minutes, but a refusal is always checked again fresh first (2026-11-20): a menu ticked in
 * User Access works at once.
 */
class MenuAccess
{
    public function handle(Request $request, Closure $next)
    {
        $mode = strtolower((string) config('menu_access.mode', 'log'));
        if ($mode === 'off' || !Auth::check()) {
            return $next($request);
        }
        $user = Auth::user();
        if (!$user->store_id) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        if ($path === '' || $this->exempt($path)) {
            return $next($request);
        }

        try {
            [$best, $menuIds, $ok] = self::decide($user, $path);
            if ($best !== null && !$ok) {
                // (2026-11-20) never refuse on a remembered list: a menu ticked a moment ago (User Access, or the
                // company's menus in the admin site) must work at once, on every computer. Read it again, fresh.
                Cache::forget('menu_access_user_' . $user->store_id . '_' . $user->id);
                Cache::forget('menu_access_paths');
                [$best, $menuIds, $ok] = self::decide($user, $path);
            }
            if ($best === null || $ok) {
                return $next($request);
            }
            // home page of the user is always reachable (no redirect loop)
            $home = trim((string) parse_url(\App\Http\Controllers\MobizErpController::homeUrl($user), PHP_URL_PATH), '/');
            if ($home !== '' && ($path === $home || $best === $home)) {
                return $next($request);
            }
            $this->record($user, $request, $best, $menuIds, $mode);
        } catch (\Throwable $e) {
            // never lock everyone out because of the check itself: allow, and say why in the log
            Log::error('MenuAccess check failed (request allowed): ' . $e->getMessage(), ['path' => $path]);
            return $next($request);
        }

        if ($mode !== 'enforce') {
            return $next($request);
        }
        // (2026-11-20) say WHICH menu opens this page (and the other menus that also would), so it is quick to fix
        $names = [];
        try {
            $names = DB::table('menus as m')->leftJoin('menu_primary as p', 'p.id', '=', 'm.primary')
                ->whereIn('m.id', $menuIds)->where('m.status', 1)
                ->get(['m.secondary', 'p.primary as section'])
                ->map(fn ($r) => trim(($r->section ? $r->section . ' › ' : '') . $r->secondary))->unique()->values()->all();
        } catch (\Throwable $e) { /* the message below still works */ }
        $need = $names ? implode(', ', $names) : $best;
        $msg = 'You do not have access to this page. It needs the menu: ' . $need . '. Ask your administrator to give it to you'
            . ((int) $user->is_shop_admin === 1 ? ' (for the company: admin site › company › Menu).' : ' (User Access).');
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $msg], 403);
        }
        return response()->view('errors.menu-access', ['message' => $msg, 'menus' => $names, 'path' => $path], 403);
    }

    /**
     * [menu path that decides | null, its menu ids, allowed?] for an address (no leading slash).
     *  - 'shared' (config): an address used by several screens (e.g. pm/deliverables, the deliverable window on the
     *    dashboard, My Work, Shoots and the project page) is allowed with any one of those menus;
     *  - 'aliases': a page prefix whose menu item still has an old address;
     *  - otherwise the longest menu path the address starts with decides; an address under no menu is allowed.
     */
    public static function decide($user, string $path): array
    {
        $path = trim($path, '/');
        $menus = self::menus();
        $allowed = self::allowedIds($user);
        foreach ((array) config('menu_access.shared', []) as $prefix => $menuPaths) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                $ids = [];
                foreach ((array) $menuPaths as $mp) $ids = array_merge($ids, $menus[trim($mp, '/')] ?? []);
                if (!$ids) break;   // none of those menus exists yet: fall through to the normal rule
                return [$prefix, $ids, (bool) array_intersect($ids, $allowed)];
            }
        }
        foreach ((array) config('menu_access.aliases', []) as $prefix => $menuPath) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) { $path = trim($menuPath, '/'); break; }
        }
        $best = null;
        $bestLen = -1;
        foreach ($menus as $p => $ids) {
            if (($path === $p || str_starts_with($path, $p . '/')) && strlen($p) > $bestLen) { $best = $p; $bestLen = strlen($p); }
        }
        if ($best === null) return [null, [], true];
        return [$best, $menus[$best], (bool) array_intersect($menus[$best], $allowed)];
    }

    /** for screens that link to other screens (tabs, buttons): may the signed-in user open this address? */
    public static function can(string $path): bool
    {
        $user = Auth::user();
        if (!$user || !$user->store_id) return true;
        try {
            return self::decide($user, $path)[2];
        } catch (\Throwable $e) {
            Log::error('MenuAccess::can failed (shown): ' . $e->getMessage(), ['path' => $path]);
            return true;
        }
    }

    /**
     * (2026-11-22) The same rules, for the browser: links inside pages to a page the user may not open are hidden
     * (partials.menu-access-links). Only while the mode is "enforce"; null otherwise or when the check fails
     * (then nothing is hidden and the server still refuses the page).
     *   ['exempt' => [paths], 'home' => path, 'shared' => [[prefix, ok]], 'aliases' => [[prefix, menuPath]],
     *    'menus' => [[path, ok]]]
     */
    public static function clientRules(): ?array
    {
        if (strtolower((string) config('menu_access.mode', 'log')) !== 'enforce') return null;
        $user = Auth::user();
        if (!$user || !$user->store_id) return null;
        try {
            $menus = self::menus();
            $allowed = self::allowedIds($user);
            $shared = [];
            foreach ((array) config('menu_access.shared', []) as $prefix => $menuPaths) {
                $ids = [];
                foreach ((array) $menuPaths as $mp) $ids = array_merge($ids, $menus[trim($mp, '/')] ?? []);
                if ($ids) $shared[] = [trim($prefix, '/'), (bool) array_intersect($ids, $allowed)];
            }
            $aliases = [];
            foreach ((array) config('menu_access.aliases', []) as $prefix => $menuPath) $aliases[] = [trim($prefix, '/'), trim($menuPath, '/')];
            $list = [];
            foreach ($menus as $p => $ids) $list[] = [$p, (bool) array_intersect($ids, $allowed)];
            return [
                'exempt'  => array_values(array_map(fn ($x) => trim($x, '/'), (array) config('menu_access.exempt', []))),
                'home'    => trim((string) parse_url(\App\Http\Controllers\MobizErpController::homeUrl($user), PHP_URL_PATH), '/'),
                'shared'  => $shared,
                'aliases' => $aliases,
                'menus'   => $list,
            ];
        } catch (\Throwable $e) {
            Log::error('MenuAccess::clientRules failed (links not hidden): ' . $e->getMessage());
            return null;
        }
    }

    private function exempt(string $path): bool
    {
        foreach ((array) config('menu_access.exempt', []) as $x) {
            $x = trim($x, '/');
            if ($path === $x || str_starts_with($path, $x . '/')) return true;
        }
        return false;
    }

    /** [path => [menu ids]] of all active menu items */
    private static function menus(): array
    {
        return Cache::remember('menu_access_paths', 300, function () {
            $out = [];
            foreach (DB::table('menus')->where('status', 1)->get(['id', 'url']) as $m) {
                $p = trim((string) parse_url((string) $m->url, PHP_URL_PATH), '/');
                if ($p === '' || $p === '#' || str_contains($p, '{')) continue;
                $out[$p][] = (int) $m->id;
            }
            return $out;
        });
    }

    /** menu ids the user has, the same rule as the sidebar */
    private static function allowedIds($user): array
    {
        return Cache::remember('menu_access_user_' . $user->store_id . '_' . $user->id, 300, function () use ($user) {
            $company = DB::table('menu_details')->where('store_id', $user->store_id)->where('is_admin', 1)->where('checked', 1)
                ->pluck('secondary_id')->map(fn ($v) => (int) $v)->all();
            if ((int) $user->is_shop_admin === 1) return $company;
            $mine = DB::table('menu_details')->where('store_id', $user->store_id)->where('user_id', $user->id)->where('is_admin', 0)->where('checked', 1)
                ->pluck('secondary_id')->map(fn ($v) => (int) $v)->all();
            return array_values(array_intersect($mine, $company));
        });
    }

    private function record($user, Request $request, string $menuPath, array $menuIds, string $mode): void
    {
        $row = [
            'store_id' => $user->store_id, 'user_id' => $user->id, 'method' => $request->method(),
            'path' => mb_substr($request->path(), 0, 255), 'menu_path' => mb_substr($menuPath, 0, 255),
            'menu_ids' => implode(',', $menuIds), 'mode' => $mode, 'created_at' => now(),
        ];
        static $hasTable = null;
        $hasTable ??= Schema::hasTable('menu_access_log');
        if ($hasTable) {
            DB::table('menu_access_log')->insert($row);
        } else {
            Log::warning('MenuAccess ' . ($mode === 'enforce' ? 'refused' : 'would refuse'), $row);
        }
    }
}
