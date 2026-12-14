<?php

namespace App\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * (2026-11-20) The app API's endpoints did not check the login: only AuthController did, so anyone who knew the
 * address could read or post any company's data by passing a store_id. This checks the app's login token on every
 * call and that the store_id sent belongs to the token's user.
 *
 * MOBILE_AUTH_MODE: off | log (default: allow, write "MobileAuth" lines to laravel.log, once per endpoint per hour)
 *                   | enforce (refuse: 401 no / bad login, 403 another company's store_id).
 * Not checked: login / register / refresh / logout, the customer app's own login.
 */
class MobileAuthCheck
{
    private const OPEN = ['login', 'register', 'refresh', 'logout', 'customer/login', 'customer/register', 'customer/signup', 'app-log'];   // (2026-12-10) + app-log (the app's connection log, also when its login has expired)   // (2026-12-01) + signup (the customer app's form, before any login)

    public function handle(Request $request, Closure $next)
    {
        $mode = strtolower((string) config('mobile.auth_mode', 'log'));
        if ($mode === 'off') return $next($request);
        $path = trim($request->path(), '/');
        foreach (self::OPEN as $o) {
            if ($path === $o || str_ends_with($path, '/' . $o)) return $next($request);
        }

        $problem = null;
        $user = null;
        try {
            $user = Auth::guard('api')->user();
        } catch (\Throwable $e) {
            $problem = 'bad token: ' . $e->getMessage();
        }
        if (!$problem && !$user) {
            $problem = $request->bearerToken() ? 'token not valid / expired' : 'no token sent';
        }
        // (2026-12-01) a login that belongs to no company (e.g. made through the old open "register") sees nothing
        if (!$problem && empty($user->store_id) && (int) ($user->is_super_admin ?? 0) !== 1) {
            $problem = 'store_id the login has no company';
        }
        if (!$problem && $request->filled('store_id') && (int) $request->input('store_id') !== (int) $user->store_id) {
            $problem = 'store_id ' . (int) $request->input('store_id') . ' is not the user\'s company (' . (int) $user->store_id . ')';
        }
        // (2026-12-09) a Web user, or a company without the mobile app, may not use the app: signed-in phones are logged
        // out (401: the app goes back to its login page, where the login itself says why). Always, whatever the mode.
        // (2026-12-14) + a user with no app programs (App access saved with none, or no list and no app role)
        if (!$problem && $user instanceof \App\Models\User
            && (strtolower((string) ($user->user_type ?? '')) === 'web' || !\App\Support\StoreApp::allowed((int) $user->store_id)
                || \App\Services\AppAccess::noAccess($user))) {
            return response()->json(['data' => new \stdClass(), 'success' => false,
                'messages' => ['This login can no longer use the app. Please log in again.']], 401);
        }
        if (!$problem) return $next($request);

        // (2026-12-10) also into app_logs (ERP: App connection log), one per user / call / minute
        \App\Mobile\Support\AppLog::record([
            'source' => 'server', 'kind' => 'auth', 'method' => $request->method(), 'path' => $path, 'query' => $request->query(),
            'store_id' => $user->store_id ?? $request->input('store_id'), 'user_id' => $user->id ?? $request->input('user_id'),
            'app_version' => $request->header('app-version') ?? $request->input('app_version'),
            'status' => $mode === 'enforce' ? (str_starts_with($problem, 'store_id') ? 403 : 401) : 200,
            'message' => ($mode === 'enforce' ? 'refused: ' : 'allowed (log mode): ') . $problem,
        ]);
        // one line per endpoint and problem per hour (log mode would otherwise write one per call)
        $key = 'mauth:' . md5($request->method() . $path . explode(':', $problem)[0]) . ':' . now()->format('YmdH');
        if (Cache::add($key, 1, 3600)) {
            Log::warning('MobileAuth ' . ($mode === 'enforce' ? 'refused' : 'would refuse') . ': ' . $problem, [
                'method' => $request->method(), 'path' => $path, 'ip' => $request->ip(),
                'user_id' => $user->id ?? $request->input('user_id'), 'store_id' => $request->input('store_id'),
                'app_version' => $request->header('app-version') ?? $request->input('app_version'),
            ]);
        }
        if ($mode !== 'enforce') return $next($request);
        $isStore = str_starts_with($problem, 'store_id');
        return response()->json(['data' => new \stdClass(), 'success' => false,
            'messages' => [$isStore ? 'Not allowed for this company.' : 'Please log in again.']], $isStore ? 403 : 401);
    }
}
