<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\StoreAppicon;
use App\Mobile\Models\AppIcon;
class StoreAppiconController extends Controller
{
    /**
     * (2026-12-06) App access per user: a user given their own icons on the ERP's App access page gets exactly those
     * on each screen (same reply shape as before); everyone else gets the company's icons of the screen, as before.
     * Returns null when the user has no own icons (or is not logged in).
     */
    private function custom(Request $request, string $screen)
    {
        try {
            $user = auth('api')->user();
            if (!$user || !\App\Services\AppAccess::ready()) return null;
            $ticks = \App\Services\AppAccess::ticks((int) $user->id);
            // (2026-12-14) not set and no app role: no programs (same as the App access page)
            if (!$ticks && !\App\Services\AppAccess::hasRole($user)) return response()->json(['success' => false, 'messages' => ['No data found']]);
            if (!$ticks) return null;
            $ids = array_keys(array_filter($ticks, fn ($on) => $on === $screen));
            // (2026-12-06) same reply shape as the company list below: that list is filtered WITHOUT re-indexing, so
            // a screen whose icons are not the first rows of the company replies with an object keyed by position
            // ({"5": {...}, "6": {...}}), and the current app reads the Customer / Driver / Store screens that way. A
            // re-indexed array (as this first did) showed no icons there. So: the company's rows in the same order,
            // filtered to the user's icons for this screen, keys kept.
            $wanted = array_flip($ids);
            $rows = StoreAppicon::with('icon')->Store($user->store_id)->get()
                ->filter(fn ($item) => isset($wanted[(int) $item->app_icons_id]) && $item->icon->isNotEmpty())
                ->unique('app_icons_id')
                ->map(function ($item) use ($screen) {
                    $item->icon->transform(function ($icon) use ($screen) { $icon->parameters = $screen; return $icon; });
                    return $item;
                });
            return $rows->isNotEmpty() ? response()->json(['success' => $rows, 'messages' => []])
                : response()->json(['success' => false, 'messages' => ['No data found']]);
        } catch (\Throwable $e) {
            return null;   // fall back to the company's icons
        }
    }

    public function icons(Request $request)
{
    if ($r = $this->custom($request, 'Home')) return $r;
    try {
        // Fetch the data with the relationship filtered by 'parameters = Home'
        $storeAppIcons = StoreAppicon::with(['icon' => function ($query) {
            $query->where('parameters', 'Home');
        }])
        ->Store($request->store_id)
        ->get()
        ->filter(function ($item) {
            return $item->icon->isNotEmpty(); // Exclude items where 'icon' relationship is empty
        });

        if ($storeAppIcons->isNotEmpty()) {
            return response()->json(['success' => $storeAppIcons, 'messages' => []]);
        } else {
            return response()->json(['success' => false, 'messages' => ['No data found']]);
        }
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'messages' => [$e->getMessage()]]);
    }
}
public function icons_customer(Request $request)
{
    if ($r = $this->custom($request, 'Customer')) return $r;
    try {
        $storeAppIcons = StoreAppicon::with(['icon' => function ($query) {
            $query->where('parameters', 'Customer');
        }])
        ->Store($request->store_id)
        ->get()
        ->filter(function ($item) {
            return $item->icon->isNotEmpty(); // Exclude items where 'icon' relationship is empty
        });

        if ($storeAppIcons->isNotEmpty()) {
            return response()->json(['success' => $storeAppIcons, 'messages' => []]);
        } else {
            return response()->json(['success' => false, 'messages' => ['No data found']]);
        }
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'messages' => [$e->getMessage()]]);
    }
}
public function icons_driver(Request $request)
{
    if ($r = $this->custom($request, 'Driver')) return $r;
    try {
        $storeAppIcons = StoreAppicon::with(['icon' => function ($query) {
            $query->where('parameters', 'Driver')
                  ->orWhere(function ($q) {
                      $q->where('parameters', 'Home')
                        ->where('name', 'Expense'); // Only include Expense
                  });
        }])
        ->Store($request->store_id)
        ->get()
        ->filter(function ($item) {
            return $item->icon->isNotEmpty();
        })
        ->map(function ($item) {
            // Change Expense icon parameter to Driver
            $item->icon->transform(function ($icon) {
                if ($icon->name === 'Expense') {
                    $icon->parameters = 'Driver';
                }
                return $icon;
            });
            return $item;
        });

        if ($storeAppIcons->isNotEmpty()) {
            return response()->json(['success' => $storeAppIcons, 'messages' => []]);
        } else {
            return response()->json(['success' => false, 'messages' => ['No data found']]);
        }
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'messages' => [$e->getMessage()]]);
    }
}

    public function icons_store(Request $request)
{
    if ($r = $this->custom($request, 'Store')) return $r;
    try {
        // Fetch the data with the relationship filtered by 'parameters = Home'
        $storeAppIcons = StoreAppicon::with(['icon' => function ($query) {
            $query->where('parameters', 'Store');
        }])
        ->Store($request->store_id)
        ->get()
        ->filter(function ($item) {
            return $item->icon->isNotEmpty(); // Exclude items where 'icon' relationship is empty
        });

        if ($storeAppIcons->isNotEmpty()) {
            return response()->json(['success' => $storeAppIcons, 'messages' => []]);
        } else {
            return response()->json(['success' => false, 'messages' => ['No data found']]);
        }
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'messages' => [$e->getMessage()]]);
    }
}
}
