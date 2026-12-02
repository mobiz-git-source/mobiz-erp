<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * (2026-11-20) Company guard. Many screens load a record by its number alone (invoice/12345, payroll/88/delete ...)
 * without checking that it belongs to the signed-in user's company, so changing the number in the address could
 * open (or change) another company's record. This listens to every record Eloquent loads during a web / app
 * request and compares its store_id with the user's.
 *
 * STORE_GUARD_MODE: off | log (default: allow, write "StoreGuard" lines to laravel.log) | enforce (refuse: 404).
 * Not checked: console / scheduler, signed-out requests, super admins, the admin site (App\Admin), records
 * without a store_id or with store_id 0 / empty (shared rows), and the tables listed in config/store_guard.php.
 */
class StoreGuard
{
    private static array $seen = [];
    private static bool $busy = false;

    public static function register(): void
    {
        $mode = strtolower((string) config('store_guard.mode', 'log'));
        if ($mode === 'off' || app()->runningInConsole()) return;
        \Illuminate\Support\Facades\Event::listen('eloquent.retrieved: *', function ($event, $data) use ($mode) {
            if (self::$busy || empty($data[0])) return;
            self::check($data[0], $mode);
        });
    }

    private static function check($model, string $mode): void
    {
        if ($model instanceof \Illuminate\Contracts\Auth\Authenticatable) return;          // the users themselves
        if (str_starts_with(get_class($model), 'App\\Admin\\')) return;                     // admin site
        $attrs = $model->getAttributes();
        if (!array_key_exists('store_id', $attrs)) return;
        $sid = $attrs['store_id'];
        if ($sid === null || $sid === '' || (int) $sid === 0) return;                      // shared rows
        self::$busy = true;
        try {
            $guard = Auth::guard();
            if (!$guard->hasUser()) return;                                                 // never loads the user here
            $u = $guard->user();
            if (!$u || empty($u->store_id) || (int) ($u->is_super_admin ?? 0) === 1) return;
            if ((int) $sid === (int) $u->store_id) return;
            if (in_array($model->getTable(), (array) config('store_guard.shared_tables', []), true)) return;

            $key = get_class($model) . '#' . $model->getKey();
            if (!isset(self::$seen[$key])) {
                self::$seen[$key] = true;
                $r = request();
                Log::warning('StoreGuard ' . ($mode === 'enforce' ? 'refused' : 'would refuse') . ': another company\'s record', [
                    'model' => get_class($model), 'table' => $model->getTable(), 'id' => $model->getKey(), 'record_store' => (int) $sid,
                    'user_id' => $u->id, 'user_store' => (int) $u->store_id,
                    'method' => $r ? $r->method() : null, 'path' => $r ? $r->path() : null,
                ]);
            }
            if ($mode === 'enforce') {
                throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Not found.');
            }
        } finally {
            self::$busy = false;
        }
    }
}
