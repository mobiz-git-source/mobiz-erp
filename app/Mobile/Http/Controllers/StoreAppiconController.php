<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\StoreAppicon;
use App\Mobile\Models\AppIcon;
class StoreAppiconController extends Controller
{
    //
    public function icons(Request $request)
{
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
