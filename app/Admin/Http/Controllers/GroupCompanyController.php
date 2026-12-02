<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-25) Admin site > Stores > Group: mark a company as a GROUP (store.is_group) and tick its member companies
 * (company_group_members). Everything else (users, inter-company accounts, transfers) is done by the client in the
 * group login (App\Http\Controllers\GroupController). A company can be in one group only.
 */
class GroupCompanyController extends Controller
{
    private function ready(): bool
    {
        return Schema::hasColumn('store', 'is_group') && Schema::hasTable('company_group_members');
    }

    public function edit($id)
    {
        $store = DB::table('store')->where('id', (int) $id)->first();
        abort_unless($store, 404);
        if (!$this->ready()) {
            return redirect()->route('admin.store.index')->with('error', 'Run group_company_v1.sql first.');
        }
        $members = DB::table('company_group_members')->where('group_store_id', $store->id)->pluck('member_store_id')->all();
        $inOther = DB::table('company_group_members')->where('group_store_id', '!=', $store->id)->pluck('group_store_id', 'member_store_id');
        $groups = DB::table('store')->where('is_group', 1)->pluck('name', 'id');
        $stores = DB::table('store')->where('id', '!=', $store->id)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'status', 'is_group']);
        $memberOf = DB::table('company_group_members')->where('member_store_id', $store->id)->value('group_store_id');
        return view('admin::store.group', compact('store', 'members', 'inOther', 'groups', 'stores', 'memberOf'));
    }

    public function update(Request $request, $id)
    {
        $store = DB::table('store')->where('id', (int) $id)->first();
        abort_unless($store, 404);
        if (!$this->ready()) return back()->with('error', 'Run group_company_v2.sql first.');
        $err = self::saveGroup((int) $store->id, $request->boolean('is_group'), (array) $request->input('members', []));
        if ($err) return back()->with('error', $err);
        $n = DB::table('company_group_members')->where('group_store_id', $store->id)->count();
        return back()->with('success', $request->boolean('is_group') ? "Saved: {$store->name} is a group with $n member compan" . ($n === 1 ? 'y' : 'ies') . '.' : "Saved: {$store->name} is a normal company.");
    }

    /** companies a group may take as members: not a group, not in another group */
    public static function candidates(int $groupId = 0)
    {
        if (!Schema::hasColumn('store', 'is_group') || !Schema::hasTable('company_group_members')) return collect();
        return DB::table('store')->whereNull('deleted_at')->where('is_group', 0)->where('id', '!=', $groupId)
            ->whereNotIn('id', DB::table('company_group_members')->where('group_store_id', '!=', $groupId)->select('member_store_id'))
            ->orderBy('name')->get(['id', 'name', 'status']);
    }

    /** make a company a group (or not) with these members; returns an error text, or null when saved */
    public static function saveGroup(int $storeId, bool $isGroup, array $members): ?string
    {
        if (!Schema::hasColumn('store', 'is_group') || !Schema::hasTable('company_group_members')) return 'Run group_company_v2.sql first.';
        $ids = collect($members)->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0 && $v !== $storeId)->unique()->values();
        if ($isGroup && DB::table('company_group_members')->where('member_store_id', $storeId)->exists()) {
            return 'This company is a member of a group, so it cannot be a group itself.';
        }
        if ($ids->isNotEmpty()) {
            $bad = DB::table('store')->whereIn('id', $ids)->where('is_group', 1)->pluck('name')->all();
            if ($bad) return 'A group cannot be a member of another group: ' . implode(', ', $bad) . '.';
            $taken = DB::table('company_group_members as m')->join('store as s', 's.id', '=', 'm.group_store_id')
                ->whereIn('m.member_store_id', $ids)->where('m.group_store_id', '!=', $storeId)->pluck('s.name')->unique()->all();
            if ($taken) return 'Some of these companies are already in another group (' . implode(', ', $taken) . '). Remove them there first.';
        }
        $hasTransfers = Schema::hasTable('ic_transfers') && DB::table('ic_transfers')->where('group_store_id', $storeId)->exists();
        if (!$isGroup && $hasTransfers) return 'This group has fund transfers, so it stays a group.';
        DB::transaction(function () use ($storeId, $isGroup, $ids) {
            DB::table('store')->where('id', $storeId)->update(['is_group' => $isGroup ? 1 : 0]);
            DB::table('company_group_members')->where('group_store_id', $storeId)->whereNotIn('member_store_id', $isGroup ? ($ids->all() ?: [0]) : [0])->delete();
            if ($isGroup) {
                foreach ($ids as $mid) {
                    DB::table('company_group_members')->insertOrIgnore(['group_store_id' => $storeId, 'member_store_id' => $mid, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
        return null;
    }
}
