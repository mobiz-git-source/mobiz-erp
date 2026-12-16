<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\AppAccess;

/**
 * (2026-12-06) GET /api/app-access (login token needed): every icon the logged-in user may use, by screen, decided on
 * the server (role + the user's own access from the ERP's App access page). The app builds its screens from this
 * instead of choosing them by role.
 */
class AppAccessApiController extends Controller
{
    public function show()
    {
        $user = auth('api')->user();
        if (!$user) return response()->json(['success' => false, 'messages' => ['Please log in again.']], 401);
        $a = AppAccess::forUser($user);
        $screens = [];
        foreach (AppAccess::SCREENS as $s) {
            $screens[$s] = array_map(fn ($i) => ['id' => (int) $i->id, 'name' => $i->name, 'url' => $i->url, 'icon' => $i->icon, 'image' => $i->image,
                'screen' => $s, 'home_screen' => $i->screen], $a['icons'][$s]);
        }
        $all = array_merge(...array_values($screens));
        return response()->json([
            'success' => true,
            'custom' => $a['custom'],
            'programs_only' => true,                     // (2026-12-16) no app role: the app opens by these programs
            'role_screens' => $a['screens'],             // the screens of the user's app role
            'screens' => $screens,                       // Home / Customer / Driver / Store => icons to show there
            'allowed' => array_values(array_unique(array_map(fn ($i) => $i['url'] ?: $i['name'], $all))),   // quick "may I open X?" list
            'messages' => [],
        ]);
    }
}
