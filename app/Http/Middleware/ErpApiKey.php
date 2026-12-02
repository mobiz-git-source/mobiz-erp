<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * (2026-12-01) A key for the ERP's /api/... addresses (config/erp_api.php). Log first, then enforce.
 * The mobile app's API (routes/mobile.php) has its own login check and is not affected.
 */
class ErpApiKey
{
    public function handle(Request $request, Closure $next)
    {
        if (\App\Mobile\Http\Middleware\UseMobileGuard::isMobile($request)) {
            return $next($request);                       // the app's host: its own login check
        }
        $mode = strtolower((string) config('erp_api.mode', 'log'));
        $rel = preg_replace('#^api/#', '', trim($request->path(), '/'));
        if (in_array($rel, (array) config('erp_api.always_enforce', []), true)) {
            $mode = 'enforce';
        }
        if ($mode === 'off') {
            return $next($request);
        }

        $sent = (string) ($request->header('X-Api-Key') ?? $request->query('api_key', ''));
        $label = null;
        if ($sent !== '') {
            foreach ((array) config('erp_api.keys', []) as $k) {
                $secret = str_contains($k, ':') ? substr($k, strpos($k, ':') + 1) : $k;
                if ($secret !== '' && hash_equals($secret, $sent)) {
                    $label = str_contains($k, ':') ? strstr($k, ':', true) : 'key';
                    break;
                }
            }
        }
        if ($label !== null) {
            $request->attributes->set('erp_api_client', $label);
            return $next($request);
        }

        $problem = $sent === '' ? 'no key' : 'wrong key';
        $path = trim($request->path(), '/');
        // one line per address, caller and hour
        if (Cache::add('erpapikey:' . md5($path . '|' . $request->ip() . '|' . $problem) . ':' . now()->format('YmdH'), 1, 3600)) {
            Log::warning('ErpApiKey ' . ($mode === 'enforce' ? 'refused' : 'would refuse') . ': ' . $problem, [
                'method' => $request->method(), 'path' => $path, 'ip' => $request->ip(),
                'agent' => substr((string) $request->userAgent(), 0, 80),
            ]);
        }
        if ($mode !== 'enforce') {
            return $next($request);
        }
        return response()->json(['data' => [], 'success' => false, 'messages' => ['A valid API key is required.']], 401);
    }
}
