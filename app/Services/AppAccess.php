<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-06) App access per user, like the web menu access: the icons ticked for the user (app_user_icons).
 * (2026-12-16) Programs only, no app role. Production and store staff use the same app as salesmen, so the role
 * cannot say what the app opens: the ticked programs do.
 *  - The programs are the app icons switched on for the company (store_app_icons -> app_icons). Where an icon shows
 *    is set once in erpadmin (app_icons.parameters): Customer = on the customer page, Management = the management
 *    dashboard / approvals, anything else (Home, Driver, Store) = the home screen. It is not chosen per user.
 *  - "Salesman dashboard" (url salesman_dashboard) is a program too: the sales figures at the top of the home screen.
 *    Without it the home screen shows only the programs, and nothing there asks for a van.
 *  - A user with no list has no programs (SQL 100 turned every old role into a list).
 * Icons the company switches off disappear for everyone.
 */
class AppAccess
{
    public const SCREENS = ['Home', 'Customer', 'Driver', 'Store', 'Management'];
    /** programs on the Management screen (SQL 27): their app_icons.url */
    public const MANAGEMENT_DASHBOARD = 'manager_dashboard';
    public const INVOICE_APPROVAL = 'invoice_approvals';
    /** (2026-12-16) the sales figures on the home screen (a program like the management dashboard) */
    public const SALESMAN_DASHBOARD = 'salesman_dashboard';
    /** (2026-12-16) production entry / labour allocation in the app (SQL 101) */
    public const PRODUCTION_ENTRY = 'production_entry';
    public const LABOUR_ALLOCATION = 'labour_allocation';
    /**
     * (2026-12-14) "no programs" saved on purpose: one app_user_icons row with this icon id (no real icon has id 0).
     * Without it an empty list meant "not set" (the app role's programs), so access could not be taken away.
     */
    public const NONE_ID = 0;

    public static function ready(): bool
    {
        static $r = null;
        return $r ??= Schema::hasTable('app_user_icons');
    }

    /** the screens an app role opens (from app_user_rol.screens; Home + Customer when not set) */
    public static function roleScreens(?int $roleId): array
    {
        $s = null;
        if ($roleId && Schema::hasColumn('app_user_rol', 'screens')) $s = DB::table('app_user_rol')->where('id', $roleId)->value('screens');
        $out = array_values(array_intersect(self::SCREENS, array_map('trim', explode(',', (string) ($s ?: 'Home,Customer')))));
        return $out ?: ['Home', 'Customer'];
    }

    /** every icon the company has switched on: [icon id => (object) id, name, url, icon, image, screen, link_id] */
    public static function companyIcons(int $storeId): array
    {
        $rows = DB::table('store_app_icons as s')->join('app_icons as a', 'a.id', '=', 's.app_icons_id')
            ->where('s.store_id', $storeId)->whereNull('a.deleted_at')
            ->when(Schema::hasColumn('store_app_icons', 'deleted_at'), fn ($q) => $q->whereNull('s.deleted_at'))
            ->orderBy('s.id')->get(['a.id', 'a.name', 'a.url', 'a.icon', 'a.image', 'a.parameters as screen', 's.id as link_id']);
        $out = [];
        foreach ($rows as $r) {
            $r->screen = ucfirst(strtolower(trim((string) $r->screen))) ?: 'Home';
            $out[$r->id] ??= $r;
        }
        return $out;
    }

    /**
     * (2026-12-14) may this user not use the app at all? Saved with no programs, or no list and no app role
     * (they could still log in and got an empty app). Cached a minute: the app checks it on every call.
     */
    public static function noAccess(object $user): bool
    {
        if (!self::ready() || empty($user->id)) return false;
        return (bool) \Illuminate\Support\Facades\Cache::remember('app_noaccess:' . (int) $user->id, 60, function () use ($user) {
            // (2026-12-16) no list, or "no programs" saved: no app (the app role no longer gives programs)
            $ticks = self::ticks((int) $user->id);
            return !$ticks || array_keys($ticks) === [self::NONE_ID];
        });
    }

    public static function forgetNoAccess(int $userId): void
    {
        \Illuminate\Support\Facades\Cache::forget('app_noaccess:' . $userId);
    }

    public const NO_ACCESS_MESSAGE = 'No app programs are given to this login. Ask your admin to give app access (User Access > App programs).';

    /** (2026-12-14) does the user have an app role (that still exists)? */
    public static function hasRole(object $user): bool
    {
        return !empty($user->app_rol_id) && DB::table('app_user_rol')->where('id', (int) $user->app_rol_id)->exists();
    }

    /** a user's saved ticks: [icon id => screen] (empty = not custom; [0 => 'None'] = no programs on purpose) */
    public static function ticks(int $userId): array
    {
        if (!self::ready()) return [];
        return DB::table('app_user_icons')->where('user_id', $userId)->pluck('show_on', 'app_icons_id')->map(fn ($s) => (string) $s)->all();
    }

    /** before app access: was the user a manager (web role is_management, or app role named like manager / admin)? */
    public static function legacyManagement(object $user): bool
    {
        try {
            $web = DB::table('users')->join('user_rol', 'user_rol.id', '=', 'users.rol_id')->where('users.id', (int) $user->id)
                ->where('user_rol.is_management', 1)->exists();
            if ($web) return true;
            $name = $user->app_rol_id ? strtolower((string) DB::table('app_user_rol')->where('id', (int) $user->app_rol_id)->value('name')) : '';
            return str_contains($name, 'manag') || str_contains($name, 'admin');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * may the user use this program (app_icons.url)? true / false from their list; null when they have no list yet
     * (the caller keeps its old rule)
     */
    public static function has(object $user, string $url): ?bool
    {
        if (!self::ready()) return null;
        if (!($ticks = self::ticks((int) $user->id))) return false;   // (2026-12-16) no list: no programs
        foreach (self::companyIcons((int) $user->store_id) as $id => $i) if (isset($ticks[$id]) && strcasecmp((string) $i->url, $url) === 0) return true;
        return false;
    }

    /** (2026-12-16) where an icon shows in the app: Customer, Management, or the home screen */
    public static function placeOf(object $icon): string
    {
        return in_array($icon->screen, ['Customer', 'Management'], true) ? $icon->screen : 'Home';
    }

    /**
     * what the app shows a user: ['custom' => bool, 'screens' => [...], 'icons' => [screen => [icon, ...]]]
     *  icons: Home (everything for the home screen), Customer, Management - and, for app versions before 3.4.164 that
     *         still open a screen by role, the Driver / Store icons again under their own key.
     *  screens: the screens those older app versions open (from the screen saved with each tick).
     */
    public static function forUser(object $user): array
    {
        $company = self::companyIcons((int) $user->store_id);
        $ticks = self::ticks((int) $user->id);
        $icons = array_fill_keys(self::SCREENS, []);
        $configured = [];
        foreach ($company as $id => $i) {
            if (!isset($ticks[$id])) continue;
            $icons[self::placeOf($i)][] = $i;
            // older app versions: the screen saved for the user before (show_on) decides their Driver / Store lists
            // and which screen they open
            $old = in_array($ticks[$id], self::SCREENS, true) ? $ticks[$id] : $i->screen;
            if (in_array($old, ['Driver', 'Store'], true)) $icons[$old][] = $i;
            $configured[$old] = true;
        }
        $open = array_values(array_filter(self::SCREENS, fn ($sc) => !empty($configured[$sc])));
        return ['custom' => (bool) $ticks, 'screens' => $open, 'icons' => $icons];
    }
}
