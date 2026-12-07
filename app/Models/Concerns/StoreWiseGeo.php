<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-07) Country and province (emirate) are kept per company (country / province have a store_id). The
 * country and province pages in erpadmin are for admin use and are NOT the companies' lists, but rows of another
 * company (or of the admin) could be saved on a customer / supplier (customer import, external sync, the app, a
 * stale form) - the sales summary then showed "Dubai" twice. On every save, a country_id / province_id that is not
 * the record's own company's is swapped for the own company's row of the same name (spaces and case ignored); when
 * the company has no row of that name the value is kept and logged (add it to the company's list, then save again).
 */
trait StoreWiseGeo
{
    public static function bootStoreWiseGeo(): void
    {
        static::saving(function ($m) {
            $sid = (int) ($m->store_id ?? 0);
            if ($sid <= 0) return;
            foreach (['province_id' => 'province', 'country_id' => 'country'] as $col => $table) {
                if (!array_key_exists($col, $m->getAttributes()) || !($m->exists ? $m->isDirty($col) : true)) continue;
                $id = (int) $m->{$col};
                if ($id <= 0) continue;
                $m->{$col} = self::storeWiseGeoId($table, $id, $sid, $m);
            }
        });
    }

    /** the company's own row for $id: itself when it is the company's, else the company's row of the same name */
    public static function storeWiseGeoId(string $table, int $id, int $storeId, $model = null): int
    {
        static $hasStore = [];
        $hasStore[$table] ??= Schema::hasColumn($table, 'store_id');
        if (!$hasStore[$table]) return $id;
        $row = DB::table($table)->where('id', $id)->first(['id', 'name', 'store_id']);
        if (!$row || (int) $row->store_id === $storeId) return $id;
        // spaces / case ignored; "Ras Al Khaima" = "Ras Al Khaimah" (both spellings are in use)
        $norm = fn ($n) => str_replace('khaimah', 'khaima', mb_strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $n)));
        $own = DB::table($table)->where('store_id', $storeId)
            ->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->orderBy('id')->get(['id', 'name'])
            ->first(fn ($r) => $norm($r->name) === $norm($row->name));
        if ($own) return (int) $own->id;
        Log::warning("StoreWiseGeo: {$table} #{$id} '{$row->name}' belongs to store {$row->store_id}, store {$storeId} has no {$table} of that name", [
            'model' => $model ? get_class($model) . '#' . ($model->id ?? 'new') : null,
        ]);
        return $id;
    }
}
