<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-09) Is the mobile app part of a company's plan? Set per company in erpadmin (Companies > edit > Mobile app).
 * When it is not: users can only be Web users, and nobody of the company can sign in to the app.
 * Before SQL 49 adds store.app_allowed every company counts as allowed (as before).
 */
class StoreApp
{
    public static function allowed(?int $storeId = null): bool
    {
        static $hasCol = null;
        static $memo = [];
        $storeId = $storeId ?? (int) (Auth::user()->store_id ?? 0);
        if ($storeId <= 0) return true;
        try {
            $hasCol ??= Schema::hasColumn('store', 'app_allowed');
            if (!$hasCol) return true;
            return $memo[$storeId] ??= ((int) (DB::table('store')->where('id', $storeId)->value('app_allowed') ?? 1)) === 1;
        } catch (\Throwable $e) {
            return true;
        }
    }

    public static function hasColumn(): bool
    {
        try {
            return Schema::hasColumn('store', 'app_allowed');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
