<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-06) App access per user, like the web menu access.
 *  - The programs are the app icons switched on for the company (store_app_icons -> app_icons), each on a screen
 *    (app_icons.parameters: Home, Customer, Driver, Store).
 *  - Default (a user with no rows in app_user_icons): the screens of the user's app role (app_user_rol.screens) with
 *    every company icon of those screens - what the app showed before, by role.
 *  - Custom (rows saved on the App access page): exactly the ticked icons, each on the screen chosen for it (show_on),
 *    so a driver can also get e.g. Sales order on the Driver screen, or a salesman lose Expense.
 * Icons the company switches off disappear for everyone, custom or not.
 */
class AppAccess
{
    public const SCREENS = ['Home', 'Customer', 'Driver', 'Store'];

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

    /** a user's saved ticks: [icon id => screen] (empty = not custom) */
    public static function ticks(int $userId): array
    {
        if (!self::ready()) return [];
        return DB::table('app_user_icons')->where('user_id', $userId)->pluck('show_on', 'app_icons_id')->map(fn ($s) => (string) $s)->all();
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
        } else {
            foreach ($company as $i) if (in_array($i->screen, $screens, true)) $icons[$i->screen][] = $i;
            // as before: a driver's screen also has the company's Expense (a Home icon)
            if (in_array('Driver', $screens, true)) foreach ($company as $i) if ($i->screen === 'Home' && strcasecmp($i->name, 'Expense') === 0) $icons['Driver'][] = $i;
        }
        return ['custom' => (bool) $ticks, 'screens' => $screens, 'icons' => $icons];
    }
}
