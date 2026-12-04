<?php

namespace App\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * (2026-12-04) Minimum app version. With MOBILE_MIN_APP_VERSION set (e.g. 3.4.155), an app call whose app-version
 * header (or app_version field) is older gets HTTP 426 and "Please update the Mobiz app ..." - login included, so an
 * old build is stopped at the door instead of failing screen by screen.
 *
 * MOBILE_MIN_APP_VERSION     empty = off (default)
 * MOBILE_REQUIRE_APP_VERSION true  = a call that sends no version at all is treated as old (builds before the header
 *                            was added). Default false: such calls pass (and are logged once an hour per endpoint).
 * Not checked: the customer app (customer/... and store_app_icons_customer), which has its own version numbers.
 */
class MobileMinVersion
{
    public function handle(Request $request, Closure $next)
    {
        $min = trim((string) config('mobile.min_app_version', ''));
        if ($min === '') return $next($request);
        $path = trim($request->path(), '/');
        if (preg_match('~(^|/)customer/~', $path) || str_ends_with($path, 'store_app_icons_customer')) return $next($request);

        $sent = trim((string) ($request->header('app-version') ?? $request->input('app_version') ?? ''));
        $version = preg_replace('/[+\s(].*$/', '', $sent);   // "3.4.155+155" / "3.4.155 (155)" -> "3.4.155"
        if ($version === '') {
            $this->logOnce($request, $path, 'no app-version sent', $sent);
            if (!config('mobile.require_app_version')) return $next($request);
        } elseif (!version_compare($version, $min, '<')) {
            return $next($request);
        }

        $this->logOnce($request, $path, 'app ' . ($sent !== '' ? $sent : '(no version)') . ' is below ' . $min . ': refused', $sent);
        return response()->json([
            'data' => new \stdClass(),
            'success' => false,
            'update_required' => true,
            'min_version' => $min,
            'messages' => ['This version of the Mobiz app is no longer supported. Please update the app to version ' . $min . ' or later.'],
        ], 426);
    }

    private function logOnce(Request $request, string $path, string $what, string $sent): void
    {
        $key = 'mver:' . md5($path . '|' . $what) . ':' . now()->format('YmdH');
        if (Cache::add($key, 1, 3600)) {
            Log::warning('MobileVersion ' . $what, ['path' => $path, 'app_version' => $sent, 'ip' => $request->ip(), 'user_id' => $request->input('user_id')]);
        }
    }
}
