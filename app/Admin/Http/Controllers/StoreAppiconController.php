<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\StoreAppicon;
use App\Admin\Models\AppIcon;

class StoreAppiconController extends Controller
{
    
    public function index($storeId)
    {
        $appIcons = AppIcon::orderBy('id','desc')->get();

        // IDs already attached to this store
        $assigned = StoreAppicon::where('store_id', $storeId)
            ->pluck('app_icons_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        // (2026-12-01) grouped by the icon's menu (the "parameters" shown in brackets, e.g. Customer), A-Z;
        // icons without one at the end under "Other"
        $groups = $appIcons->sortBy(fn ($i) => strtolower((string) $i->name))
            ->groupBy(fn ($i) => trim((string) $i->parameters) !== '' ? ucwords(trim((string) $i->parameters)) : 'Other')
            ->sortBy(fn ($g, $m) => ($m === 'Other' ? 'zzz' : '') . strtolower($m));
        $store = \App\Models\Store::find($storeId);
        $menus = self::menus();

        return view('admin::store_app_icons.index', compact('appIcons', 'assigned', 'storeId', 'groups', 'store', 'menus'));
    }

    /** (2026-12-01) the app's icon menus: the screens the mobile app reads (Home, Customer, Driver, Store) + any in use */
    public static function menus(): array
    {
        $m = ['Home', 'Customer', 'Driver', 'Store'];
        foreach (AppIcon::query()->whereNotNull('parameters')->distinct()->pluck('parameters') as $p) {
            $p = trim((string) $p);
            if ($p !== '' && !in_array($p, $m, true)) $m[] = $p;
        }
        return $m;
    }

    /**
     * (2026-12-01) add a new app icon, or change one (name, menu, address, icon, image). Icons are shared by every
     * company; which ones a company sees is the toggle on this page.
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'id'         => 'nullable|integer|exists:app_icons,id',
            'name'       => 'required|string|max:120',
            'parameters' => ['required', 'string', 'max:60', \Illuminate\Validation\Rule::in(self::menus())],
            'url'        => 'nullable|string|max:255',
            'icon'       => 'nullable|string|max:255',
            'image'      => 'nullable|string|max:255',
            'store_id'   => 'nullable|integer',
        ], ['parameters.in' => 'Choose the menu from the list.']);
        $row = ['name' => trim($data['name']), 'parameters' => $data['parameters'], 'url' => $data['url'] ?? null,
                'icon' => $data['icon'] ?? null, 'image' => $data['image'] ?? null];
        $ts = \Illuminate\Support\Facades\Schema::hasColumn('app_icons', 'updated_at');
        if ($ts) $row['updated_at'] = now();
        if (!empty($data['id'])) {
            \DB::table('app_icons')->where('id', $data['id'])->update($row);
            $msg = 'App icon "' . $row['name'] . '" updated.';
        } else {
            $id = \DB::table('app_icons')->insertGetId($row + ($ts ? ['created_at' => now()] : []));
            if (!empty($data['store_id'])) StoreAppicon::firstOrCreate(['store_id' => $data['store_id'], 'app_icons_id' => $id]);
            $msg = 'App icon "' . $row['name'] . '" added' . (!empty($data['store_id']) ? ' and switched on for this company.' : '.');
        }
        return back()->with('success', $msg);
    }

    public function create($storeId)
    {
        $appIcon = AppIcon::get();
        return view('admin::store_app_icons.create', ['appIcon' => $appIcon, 'storeId' => $storeId]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'store_id'     => 'required|exists:store,id',
            'app_icons_id' => 'required|exists:app_icons,id',
        ]);

        StoreAppicon::firstOrCreate([
            'store_id'     => $request->store_id,
            'app_icons_id' => $request->app_icons_id,
        ]);

        return back()->with('success', 'Store App Icon created successfully.');
    }

    /**
     * AJAX toggle: status=1 -> attach, status=0 -> detach.
     */
    public function toggle(Request $request, $storeId)
    {
        $data = $request->validate([
            'app_icons_id' => 'required|exists:app_icons,id',
            'status'       => 'required|in:0,1',
        ]);

        if ((int) $data['status'] === 1) {
            StoreAppicon::firstOrCreate([
                'store_id'     => $storeId,
                'app_icons_id' => $data['app_icons_id'],
            ]);
            $state = true;
        } else {
            StoreAppicon::where('store_id', $storeId)
                ->where('app_icons_id', $data['app_icons_id'])
                ->delete();
            $state = false;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'state'   => $state,
                'message' => $state ? 'Icon enabled for this store.' : 'Icon removed from this store.',
            ]);
        }

        return back()->with('success', 'Store App Icon updated successfully.');
    }

    public function destroy($id)
    {
        $storeAppicon = StoreAppicon::findOrFail($id);
        $storeAppicon->delete();

        return back()->with('success', 'Store App Icon deleted successfully.');
    }
}