<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\Menu; 
use App\Admin\Models\MenuPrimary;
use App\Admin\Models\MenuDetails;
use App\Admin\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


class MenuController extends Controller
{
  


// public function index($id)
// {
//     // Fetch menus with the primary name from the 'menu_primary' table.
//     $menus = \DB::table('menus as m')
//         ->leftJoin('menu_details as md', function($join) use ($id) {
//             $join->on('m.id', '=', 'md.secondary_id')
            
//                  ->where('md.store_id', '=', $id);
//         })
//         ->leftJoin('menu_primary as p', 'm.primary', '=', 'p.id') // Join to get primary name from 'menu_primary'
//         ->select(
//             'm.id',
//             'm.primary',
//             'm.secondary',
//             'p.primary as primary_name', // Get primary name from menu_primary table
//             'md.checked',
//             \DB::raw('COALESCE(md.checked, 1) as checked')
//         )->where('m.status',1)
//         ->where('md.is_admin',1)
//         ->get();

//     return view('admin::store.menu', compact('menus', 'id'));
// }

public function index($id)
{
    $menus = \DB::table('menus as m')
        ->leftJoin('menu_details as md', function ($join) use ($id) {
            $join->on('m.id', '=', 'md.secondary_id')
                 ->where('md.store_id',  '=', $id)
                 ->where('md.is_admin', '=', 1);   // ← moved here
        })
        ->leftJoin('menu_primary as p', 'm.primary_id', '=', 'p.id')
        ->select(
            'm.id',
            'm.primary_id',
            'm.secondary',
            'm.url',
            'p.name as primary_name',
            // default 0 so new rows come back unchecked
            \DB::raw('COALESCE(md.checked, 0) as checked')
        )
        ->where('m.status', 1)
        ->orderBy('p.name')   // optional: keep groups predictable
        ->orderBy('m.secondary')
        ->get();

    // (2026-11-25) the Group section only for a group company (and first there); other companies never see it
    $store = \DB::table('store')->where('id', $id)->first();
    $isGroup = $store && (int) ($store->is_group ?? 0) === 1;
    $menus = $menus->filter(fn ($m) => $isGroup || $m->primary_name !== 'Group')
        ->sortBy(fn ($m) => ($m->primary_name === 'Group' ? '0' : '1') . strtolower((string) $m->primary_name) . '|' . strtolower((string) $m->secondary))->values();
    return view('admin::store.menu', compact('menus', 'id', 'store', 'isGroup'));
}
public function store(Request $request)
{
    // Get the authenticated user
    
    // return $request->all();

    $menuDetails = $request->input('menu_details', []); // selected secondary ids
    $primaries = $request->input('primary', []); // primary ids mapped to secondary ids
    $storeId = $request->input('store_id');

    // Get all menu ids (secondary ids)
    $allMenuIds = \DB::table('menus')->pluck('id');
    // (2026-11-18) the company's menu rows are kept under the shop admin user
    $user = User::where('is_shop_admin', 1)->where('store_id', $storeId)->orderBy('id')->first();
    if (!$user) {
        return redirect()->back()->with('error', 'Menus not saved: this company has no shop admin user. Create one first.');
    }
    $userId = $user->id;
    foreach ($allMenuIds as $menuId) {
        $isChecked = in_array($menuId, $menuDetails) ? 1 : 0;

        $primaryId = $primaries[$menuId] ?? 0; // Get primary ID for this secondary menu

        // Insert or update the menu details
        // (2026-11-18) the company row only (is_admin = 1). Matching on store + menu alone picked up a user's row
        // (is_admin = 0) and turned it into the company row, losing that user's tick.
        \DB::table('menu_details')->updateOrInsert(
            [
                'store_id' => $storeId,
                'secondary_id' => $menuId,
                'is_admin' => 1,
            ],
            [
                'primary_id' => $primaryId,
                'checked' => $isChecked,
                'user_id' => $userId,
            ]
        );
    }

    // (2026-11-25) menu access keeps a 5-minute list of each user's menus and of the menu addresses: without clearing it,
    // menus just ticked here showed in the sidebar and were then hidden again by the page's link check
    \Illuminate\Support\Facades\Cache::forget('menu_access_paths');
    foreach (User::where('store_id', $storeId)->pluck('id') as $uid) {
        \Illuminate\Support\Facades\Cache::forget('menu_access_user_' . $storeId . '_' . $uid);
    }

    return redirect()->back()->with('success', 'Menu saved successfully.');
}


// public function store(Request $request)
// {
//     $menuDetails = $request->input('menu_details', []); // selected secondary ids
//     $primaries = $request->input('primary', []); // primary ids mapped to secondary ids
//     $storeId = $request->input('store_id');

//     // Get all menu ids (secondary ids)
//     $allMenuIds = \DB::table('menus')->pluck('id');

//     foreach ($allMenuIds as $menuId) {
//         $isChecked = in_array($menuId, $menuDetails) ? 1 : 0;

//         $primaryId = $primaries[$menuId] ?? null; // Get primary ID for this secondary menu

//         \DB::table('menu_details')->updateOrInsert(
//             [
//                 'store_id' => $storeId,
//                 'secondary_id' => $menuId, // Always store secondary ID
//             ],
//             [
//                 'primary_id' => $primaryId, // Store primary ID
//                 'checked' => $isChecked,
//             ]
//         );
//     }

//     return redirect()->back()->with('success', 'Menu saved successfully.');
// }




public function menu_detail_updation($id)
{
    // Fetch menus with the primary name from the 'menu_primary' table.

       
        $menuDetails=MenuDetails::where('store_id',$id)->get();
        foreach($menuDetails as $detail){
            $menuPrimary=MenuPrimary::where('name',$detail->primary)->first();
            if(!$menuPrimary){return 'Prinary not Found';}

            $menu=Menu::where('secondary',$detail->secondary)->first();
            if(!$menu){return 'Secondary not Found';}

            // foreach($menu as $men)
            // {
            //     $menuDetails=MenuDetails::where('primary',$primary->primary)
            //     ->where('secondary',$men->secondary)->first();
                if($detail)
                {
                    $user=User::where('is_shop_admin',1)->where('store_id',$detail->store_id)->first();
                    if(!$user){
                        $user=User::where('is_shop_admin',1)->where('store_id',$detail->store_id)->first();  
                    }
                    if($user){
                    $detail->primary_id=$menuPrimary->id;
                    $detail->secondary_id=$menu->id;
                    $detail->user_id=$user->id;
                    $detail->save();
                    }
                    else{
                        return 'Admin User  Not Found'.$detail->store_id;
                    }
                // }
            }
        }
        return 'ok complete';
}

public function menu_index()
{
    // (2026-11-26) menus grouped by section in sidebar order, with how many companies have each one ticked
    $menus = DB::table('menus')
        ->leftJoin('menu_primary', 'menus.primary_id', '=', 'menu_primary.id')
        ->select('menus.*', 'menu_primary.name as primary_name', 'menu_primary.display_order as primary_order')
        ->orderBy('menus.Display_Order', 'ASC')
        ->orderBy('menus.id', 'ASC')
        ->get();
    $usage = DB::table('menu_details')->where('checked', 1)->whereNotNull('secondary_id')
        ->groupBy('secondary_id')->selectRaw('secondary_id, COUNT(DISTINCT store_id) n')->pluck('n', 'secondary_id');
    $primaries = DB::table('menu_primary')->orderBy('display_order')->orderBy('id')->get();

    return view('admin::menus.index', compact('menus', 'usage', 'primaries'));
}

/**
 * (2026-11-26) Drag-and-drop order: ids[] in the new order. kind=menu: menus of one section (Display_Order 10, 20, 30...);
 * kind=primary: the sections (menu_primary.display_order). Saved together, so the gaps leave room for a number typed later.
 */
public function menu_reorder(Request $request)
{
    $request->validate(['kind' => 'required|in:menu,primary', 'ids' => 'required|array|min:1', 'ids.*' => 'integer']);
    $ids = array_values(array_unique(array_map('intval', $request->input('ids'))));
    try {
        DB::transaction(function () use ($request, $ids) {
            foreach ($ids as $i => $id) {
                if ($request->kind === 'menu') DB::table('menus')->where('id', $id)->update(['Display_Order' => ($i + 1) * 10, 'updated_at' => now()]);
                else DB::table('menu_primary')->where('id', $id)->update(['display_order' => ($i + 1) * 10, 'updated_at' => now()]);
            }
        });
    } catch (\Throwable $e) {
        \Log::error('Menu order not saved', ['kind' => $request->kind, 'error' => $e->getMessage()]);
        return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
    }
    return response()->json(['ok' => true, 'saved' => count($ids)]);
}

public function create()
{
    $primaryMenus = DB::table('menu_primary')->orderBy('id', 'ASC')->get();
    return view('admin::menus.create', compact('primaryMenus'));
}

public function menu_store(Request $request)
{
    \Log::info('menu_store: ENTERED', [
        'request'    => $request->except('_token'),
        'store_id'   => auth()->check() ? auth()->user()->store_id : null,
        'user_id'    => auth()->id(),
        'has_token'  => $request->filled('idempotency_token'),
    ]);

    $validated = $request->validate([
        'primary'       => 'required|exists:menu_primary,id',
        'secondary'     => 'required|string|max:255',
        'menu_url'      => 'nullable|string|max:100',
        'display_order' => 'nullable|numeric|between:-9999,9999',   // (2026-11-26) negative allowed: -1 puts a menu first
    ]);

    \Log::info('menu_store: VALIDATED', ['validated' => $validated]);

    // ✅ IDEMPOTENCY GUARD
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        \Log::warning('menu_store: MISSING TOKEN — aborting');
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        \Log::info('menu_store: DUPLICATE TOKEN', ['token_row' => $existing]);
        $message = $existing->result_invoice_no
            ? "Menu already created (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This creation request was already processed. Duplicate request ignored.';

        return redirect()->route('admin.menus.index')->with('info', $message);
    }

    // ✅ Insert the token — LOG THE RESULT. insertOrIgnore hides every error.
    $tokenRow = [
        'token'      => $idempotencyToken,
        'form_type'  => 'menu_create',
        'store_id'   => auth()->user()->store_id,
        'user_id'    => auth()->id(),
        'created_at' => now(),
        'updated_at' => now(),
    ];

    \Log::info('menu_store: TOKEN INSERT ATTEMPT', ['values' => $tokenRow]);

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore($tokenRow);

    \Log::info('menu_store: TOKEN INSERT RESULT', [
        'inserted' => $inserted,      // 0 = silently failed (column missing / NOT NULL / duplicate)
        'token'    => $idempotencyToken,
    ]);

    if (!$inserted) {
        // DIAGNOSTIC: re-run the insert WITHOUT ignoring so the real error
        // surfaces in the log. This block only fires when insertOrIgnore
        // returned 0, so it won't run on the happy path.
        try {
            DB::table('idempotency_tokens')->insert($tokenRow);
            \Log::warning('menu_store: insertOrIgnore returned 0 but plain insert succeeded — investigate schema/unique constraint');
        } catch (\Exception $schemaEx) {
            \Log::error('menu_store: TOKEN INSERT FAILED — actual reason', [
                'message' => $schemaEx->getMessage(),
                'sql_state' => $schemaEx->getCode(),
            ]);
        }

        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        \Log::info('menu_store: MENU INSERT ATTEMPT', [
            'primary'       => $validated['primary'],
            'secondary'     => $validated['secondary'],
            'url'           => $validated['menu_url'] ?? '',
            'display_order' => $validated['display_order'] ?? 0,
        ]);

        $menuId = DB::table('menus')->insertGetId([
            'primary_id'    => $validated['primary'],
            'secondary'     => $validated['secondary'],
            'url'           => $validated['menu_url'] ?? '',
            'Display_Order' => $validated['display_order'] ?? 0,
            'status'        => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ] + self::dashboardField($request));

        \Log::info('menu_store: MENU INSERT SUCCEEDED', ['menu_id' => $menuId]);

        $updated = DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $menuId,
                'updated_at'        => now(),
            ]);

        \Log::info('menu_store: TOKEN UPDATE RESULT', ['rows_affected' => $updated]);

        DB::commit();
        \Log::info('menu_store: COMMITTED', ['menu_id' => $menuId]);

        return redirect()
            ->route('admin.menus.index')
            ->with('success', 'Menu created successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        \Log::error('menu_store: EXCEPTION', [
            'message' => $e->getMessage(),
            'class'   => get_class($e),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
            'trace'   => $e->getTraceAsString(),
            'menu_payload' => $validated,
        ]);

        return back()->withInput()
            ->with('error', 'Error creating menu: ' . $e->getMessage());
    }
}
/** (2026-11-18) menus.is_dashboard (ERP: the section's dashboard / home page choice), when the column exists */
private static function dashboardField(Request $request): array
{
    return \Illuminate\Support\Facades\Schema::hasColumn('menus', 'is_dashboard') ? ['is_dashboard' => $request->boolean('is_dashboard') ? 1 : 0] : [];
}

public function menu_destroy($id)
{
    // (2026-11-18) a menu that companies or users have is switched off (Status: Inactive), not deleted
    $inUse = DB::table('menu_details')->where('secondary_id', $id)->where('checked', 1)->count();
    if ($inUse) {
        return redirect()->route('admin.menus.index')->with('error', 'Not deleted: ' . $inUse . ' company / user menu ticks use this menu. Edit it and set Status to Inactive instead.');
    }
    DB::table('menu_details')->where('secondary_id', $id)->delete();   // only unticked rows are left
    DB::table('menus')->where('id', $id)->delete();

    return redirect()->route('admin.menus.index')->with('success', 'Menu deleted successfully.');
}


public function edit($id)
{
    $menu = DB::table('menus')->where('id', $id)->first();

    if (! $menu) {
        return redirect()->route('admin.menus.index')->with('error', 'Menu not found.');
    }

    $primaryMenus = DB::table('menu_primary')->orderBy('id', 'ASC')->get();
    // (2026-11-26) the other menus of every section, to show where this one will sit
    $siblings = DB::table('menus')->orderBy('Display_Order')->orderBy('id')->get(['id', 'primary_id', 'secondary', 'Display_Order', 'status'])->groupBy('primary_id');

    return view('admin::menus.edit', compact('menu', 'primaryMenus', 'siblings'));
}

public function update(Request $request, $id)
{
    $menu = DB::table('menus')->where('id', $id)->first();

    if (! $menu) {
        return redirect()->route('admin.menus.index')->with('error', 'Menu not found.');
    }

    $validated = $request->validate([
        'primary'       => 'required|exists:menu_primary,id',
        'secondary'     => 'required|string|max:255',
        'menu_url'      => 'nullable|string|max:100',
        'display_order' => 'nullable|numeric|between:-9999,9999',   // (2026-11-26) negative allowed: -1 puts a menu first
        'status'        => 'required',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Menu already updated (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This update request was already processed. Duplicate request ignored.';

        return redirect()->route('admin.menus.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'menu_update',
        'store_id'   => auth()->user()->store_id ?? 0,
        'user_id'    => auth()->id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        DB::table('menus')->where('id', $id)->update([
            'primary_id'    => $validated['primary'],
            'secondary'     => $validated['secondary'],
            'url'           => $validated['menu_url'] ?? '',
            'Display_Order' => $validated['display_order'] ?? 0,
            'status'        => $validated['status'],
            'updated_at'    => now(),
        ] + self::dashboardField($request));

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()
            ->route('admin.menus.index')
            ->with('success', 'Menu updated successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->withInput()
            ->with('error', 'Error updating menu: ' . $e->getMessage());
    }
}

public function primary_index()
{
    $primaryMenus = DB::table('menu_primary')
        ->orderBy('display_order', 'ASC')
        ->orderBy('id', 'ASC')
        ->get();
    // (2026-12-01) how many menus each section has (a section without menus can be deleted)
    $menuCount = DB::table('menus')->whereNotNull('primary_id')->groupBy('primary_id')->selectRaw('primary_id p, COUNT(*) n')->pluck('n', 'p');
    $activeCount = DB::table('menus')->whereNotNull('primary_id')->where('status', 1)->groupBy('primary_id')->selectRaw('primary_id p, COUNT(*) n')->pluck('n', 'p');

    return view('admin::menus.primary.index', compact('primaryMenus', 'menuCount', 'activeCount'));
}

/** (2026-12-01) delete a section (primary menu) - only when no menu is in it */
public function primary_destroy($id)
{
    $menu = DB::table('menu_primary')->where('id', $id)->first();
    if (!$menu) return redirect()->route('admin.menu-primary.index')->with('error', 'Primary menu not found.');
    $n = DB::table('menus')->where('primary_id', $id)->count();
    if ($n > 0) return redirect()->route('admin.menu-primary.index')->with('error', '"' . $menu->name . '" still has ' . $n . ' menu(s): move or delete them first.');
    DB::transaction(function () use ($id) {
        if (\Illuminate\Support\Facades\Schema::hasColumn('menu_details', 'primary_id')) DB::table('menu_details')->where('primary_id', $id)->delete();
        DB::table('menu_primary')->where('id', $id)->delete();
    });
    return redirect()->route('admin.menu-primary.index')->with('success', 'Primary menu "' . $menu->name . '" deleted.');
}

public function primary_create()
{
    return view('admin::menus.primary.create');
}

public function primary_store(Request $request)
{
    $validated = $request->validate([
        'primary'       => 'required|string|max:255|unique:menu_primary,name',
        'display_order' => 'nullable|numeric|between:-9999,9999',   // (2026-11-26) negative allowed: -1 puts a menu first
    ]);

    DB::table('menu_primary')->insert([
        'name'          => $validated['primary'],
        'status'        => 1,
        'display_order' => $validated['display_order'] ?? 0,
        'created_at'    => now(),
        'updated_at'    => now(),
    ]);

    return redirect()
        ->route('admin.menu-primary.index')
        ->with('success', 'Primary menu created successfully.');
}

public function primary_edit($id)
{
    $menu = DB::table('menu_primary')->where('id', $id)->first();

    if (! $menu) {
        return redirect()->route('admin.menu-primary.index')
            ->with('error', 'Primary menu not found.');
    }

    return view('admin::menus.primary.edit', compact('menu'));
}

public function primary_update(Request $request, $id)
{
    $menu = DB::table('menu_primary')->where('id', $id)->first();

    if (! $menu) {
        return redirect()->route('admin.menu-primary.index')
            ->with('error', 'Primary menu not found.');
    }

    $validated = $request->validate([
        'primary'       => 'required|string|max:255|unique:menu_primary,name,' . $id,
        'display_order' => 'nullable|numeric|between:-9999,9999',   // (2026-11-26) negative allowed: -1 puts a menu first
         'status'     => 'required',
    ]);

    DB::table('menu_primary')->where('id', $id)->update([
        'name'          => $validated['primary'],
        'status'        => $validated['status'],
        'display_order' => $validated['display_order'] ?? 0,
        'updated_at'    => now(),
        // 'created_at' untouched
    ]);

    return redirect()
        ->route('admin.menu-primary.index')
        ->with('success', 'Primary menu updated successfully.');
}
    
}    
