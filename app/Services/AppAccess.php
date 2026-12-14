<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-06) App access per user, like the web menu access. Access is the icons ticked for the user (app_user_icons),
 * not a role: SQL 27 gave every existing app user the list they had by role, and the Management screen (management
 * dashboard, invoice approval) is programs too. A user with no list yet falls back to the old app role.
 *  - The programs are the app icons switched on for the company (store_app_icons -> app_icons), each on a screen
 *    (app_icons.parameters: Home, Customer, Driver, Store, Management).
 *  - Default (a user with no rows in app_user_icons): the screens of the user's app role (app_user_rol.screens) with
 *    every company icon of those screens - what the app showed before, by role.
 *  - Custom (rows saved on the App access page): exactly the ticked icons, each on the screen chosen for it (show_on),
 *    so a driver can also get e.g. Sales order on the Driver screen, or a salesman lose Expense.
 * Icons the company switches off disappear for everyone, custom or not.
 */
class AppAccess
{
    public const SCREENS = ['Home', 'Customer', 'Driver', 'Store', 'Management'];
    /** programs on the Management screen (SQL 27): their app_icons.url */
    public const MANAGEMENT_DASHBOARD = 'manager_dashboard';
    public const INVOICE_APPROVAL = 'invoice_approvals';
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
            $ticks = self::ticks((int) $user->id);
            if ($ticks) return array_keys($ticks) === [self::NONE_ID];
            return !self::hasRole($user);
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
        if (!($ticks = self::ticks((int) $user->id))) return self::hasRole($user) ? null : false;   // no list: by role; no role: none
        foreach (self::companyIcons((int) $user->store_id) as $id => $i) if (isset($ticks[$id]) && strcasecmp((string) $i->url, $url) === 0) return true;
        return false;
    }

    /** what the app shows a user: ['custom' => bool, 'screens' => [...], 'icons' => [screen => [icon, ...]]] */
    public static function forUser(object $user): array
    {
        $company = self::companyIcons((int) $user->store_id);
        $ticks = self::ticks((int) $user->id);
        $screens = self::roleScreens($user->app_rol_id ? (int) $user->app_rol_id : null);
        $icons = array_fill_keys(self::SCREENS, []);
        if ($ticks) {
            foreach ($company as $id => $i) if (isset($ticks[$id])) $icons[in_array($ticks[$id], self::SCREENS, true) ? $ticks[$id] : $i->screen][] = $i;
        } elseif (!self::hasRole($user)) {
            // (2026-12-14) not set and no app role: no programs (it fell back to Home + Customer, so a user never given
            // app access still listed programs - user 97)
            $screens = [];
        } else {
            foreach ($company as $i) if (in_array($i->screen, $screens, true)) $icons[$i->screen][] = $i;
            // as before: a driver's screen also has the company's Expense (a Home icon)
            if (in_array('Driver', $screens, true)) foreach ($company as $i) if ($i->screen === 'Home' && strcasecmp($i->name, 'Expense') === 0) $icons['Driver'][] = $i;
            // management users (as decided before: web role "management", or an app role named manager / admin) get the
            // Management screen, so saving their list on App access keeps the dashboard and invoice approval
            if (self::legacyManagement($user)) foreach ($company as $i) if ($i->screen === 'Management') $icons['Management'][] = $i;
        }
        // with a list, the screens to open are the ones that have icons (no role); without one, the old app role's
        $open = array_values(array_filter(self::SCREENS, fn ($sc) => !empty($icons[$sc])));
        if (!$ticks && !empty($icons['Management']) && !in_array('Management', $screens, true)) $screens[] = 'Management';
        return ['custom' => (bool) $ticks, 'screens' => $ticks ? $open : $screens, 'icons' => $icons];
    }
}
