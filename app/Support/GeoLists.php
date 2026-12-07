<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-07) Countries with their emirates / provinces on one page (a province is part of its country, so it has
 * no page of its own). Used by the ERP (a company's own lists: store_id = the company) and by erpadmin (Mobiz's own
 * list: store_id 0, used for the companies' address on the Companies page; not the companies' lists).
 */
class GeoLists
{
    public static function norm(?string $n): string
    {
        return str_replace('khaimah', 'khaima', mb_strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $n)));
    }

    private static function scope($q, int $storeId)
    {
        return $storeId > 0 ? $q->where('store_id', $storeId) : $q->where(fn ($w) => $w->whereNull('store_id')->orWhere('store_id', 0));
    }

    /** countries of the list, each with ->provinces (id, name, status, used) and ->used (customers / suppliers / stores) */
    public static function countries(int $storeId)
    {
        $cq = self::scope(DB::table('country'), $storeId)->whereNull('deleted_at')->orderByDesc(Schema::hasColumn('country', 'is_default') ? 'is_default' : 'id')->orderBy('name');
        $countries = $cq->get();
        $provinces = self::scope(DB::table('province'), $storeId)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name', 'country_id', 'status']);
        $pIds = $provinces->pluck('id')->all() ?: [0];
        $cIds = $countries->pluck('id')->all() ?: [0];
        $count = function ($table, $col, $ids) use ($storeId) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $col)) return collect();
            return DB::table($table)->whereIn($col, $ids)->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
                ->groupBy($col)->selectRaw("$col AS k, COUNT(*) AS n")->pluck('n', 'k');
        };
        if ($storeId > 0) {
            $pUse = [$count('customers', 'province_id', $pIds), $count('suppliers', 'province_id', $pIds)];
            $cUse = [$count('customers', 'country_id', $cIds), $count('suppliers', 'country_id', $cIds), $count('quality_controls', 'country_id', $cIds)];
        } else {
            $pUse = [DB::table('store')->whereIn('emirate', array_map('strval', $pIds))->groupBy('emirate')->selectRaw('emirate AS k, COUNT(*) AS n')->pluck('n', 'k')];
            $cUse = [];
        }
        $use = fn ($maps, $id) => array_sum(array_map(fn ($m) => (int) ($m[$id] ?? 0), $maps));
        $byCountry = $provinces->map(function ($p) use ($use, $pUse) { $p->used = $use($pUse, $p->id); return $p; })->groupBy('country_id');
        return $countries->map(function ($c) use ($byCountry, $use, $cUse) {
            $c->provinces = $byCountry[$c->id] ?? collect();
            $c->used = $use($cUse, $c->id);
            return $c;
        })->values()->concat(isset($byCountry[0]) || $provinces->whereNotIn('country_id', $cIds)->isNotEmpty()
            ? [(object) ['id' => 0, 'name' => '(no country)', 'iso_code' => null, 'status' => 1, 'is_default' => 0, 'phone_digits' => null, 'used' => 0,
                'provinces' => $provinces->whereNotIn('country_id', $cIds)->values()->map(function ($p) use ($use, $pUse) { $p->used = $use($pUse, $p->id); return $p; })]]
            : []);
    }

    /** add an emirate / province to a country of the list; returns an error message or null */
    public static function addProvince(int $storeId, int $countryId, string $name, ?int $userId = null): ?string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '' || mb_strlen($name) > 100) return 'Enter a name (up to 100 characters).';
        $country = self::scope(DB::table('country'), $storeId)->where('id', $countryId)->whereNull('deleted_at')->first();
        if (!$country) return 'Country not found.';
        $clash = self::scope(DB::table('province'), $storeId)->whereNull('deleted_at')->get(['name'])->first(fn ($p) => self::norm($p->name) === self::norm($name));
        if ($clash) return '"' . $clash->name . '" is already in the list.';
        $row = ['name' => $name, 'country_id' => $countryId, 'status' => 1, 'store_id' => $storeId, 'created_at' => now(), 'updated_at' => now()];
        if (Schema::hasColumn('province', 'user_id')) $row['user_id'] = $userId;
        DB::table('province')->insert($row);
        return null;
    }

    public static function renameProvince(int $storeId, int $id, string $name, ?int $status = null): ?string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '' || mb_strlen($name) > 100) return 'Enter a name (up to 100 characters).';
        $p = self::scope(DB::table('province'), $storeId)->where('id', $id)->whereNull('deleted_at')->first();
        if (!$p) return 'Not found.';
        $clash = self::scope(DB::table('province'), $storeId)->whereNull('deleted_at')->where('id', '!=', $id)->get(['name'])->first(fn ($x) => self::norm($x->name) === self::norm($name));
        if ($clash) return '"' . $clash->name . '" is already in the list.';
        $upd = ['name' => $name, 'updated_at' => now()];
        if ($status !== null) $upd['status'] = $status ? 1 : 0;
        DB::table('province')->where('id', $id)->update($upd);
        return null;
    }

    public static function deleteProvince(int $storeId, int $id): ?string
    {
        $p = self::scope(DB::table('province'), $storeId)->where('id', $id)->whereNull('deleted_at')->first();
        if (!$p) return 'Not found.';
        $used = $storeId > 0
            ? DB::table('customers')->where('province_id', $id)->whereNull('deleted_at')->count() + (Schema::hasColumn('suppliers', 'province_id') ? DB::table('suppliers')->where('province_id', $id)->whereNull('deleted_at')->count() : 0)
            : DB::table('store')->where('emirate', (string) $id)->count();
        if ($used) return '"' . $p->name . '" is used by ' . $used . ($storeId > 0 ? ' customer(s) / supplier(s)' : ' company(ies)') . ': it cannot be deleted. Switch it off instead.';
        DB::table('province')->where('id', $id)->update(['deleted_at' => now()]);
        return null;
    }
}
