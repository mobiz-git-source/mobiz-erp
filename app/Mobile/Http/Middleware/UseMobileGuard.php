<?php

namespace App\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * (2026-11-18) Mobile API requests use the JWT guard by default (the API project's config/auth.php default),
 * so Auth::user() / auth()->user() in the mobile code read the app's token, as before the move.
 */
class UseMobileGuard
{
    public function handle(Request $request, Closure $next)
    {
        // the app's tokens were signed with the API project's secret: use it for these requests
        // (2026-12-02) the app's own login lifetime (config/mobile.php), not the ERP's 60 minutes
        config(['jwt.ttl' => max(60, (int) config('mobile.jwt_ttl', 43200)),
                'jwt.refresh_ttl' => max(60, (int) config('mobile.jwt_refresh_ttl', 86400))]);
        foreach (['tymon.jwt.claim.factory', 'tymon.jwt.payload.factory', 'tymon.jwt.manager', 'tymon.jwt', 'tymon.jwt.auth'] as $abstract) {
            app()->forgetInstance($abstract);   // the login lifetime is read when these are built
        }
        if ($secret = config('mobile.jwt_secret')) {
            config(['jwt.secret' => $secret]);
            foreach (['tymon.jwt.provider.jwt', 'tymon.jwt.provider.jwt.lcobucci', 'tymon.jwt.provider.jwt.namshi', 'tymon.jwt.manager', 'tymon.jwt', 'tymon.jwt.auth'] as $abstract) {
                app()->forgetInstance($abstract);   // built later with the secret above (nothing has used them yet)
            }
        }
        Auth::shouldUse('api');
        $request->attributes->set('mobile_api', true);
        return $next($request);
    }

    /** a request to a mobile API host (also before routing, e.g. for a 404) */
    public static function isMobile(Request $request): bool
    {
        return $request->attributes->get('mobile_api') === true
            || in_array($request->getHost(), (array) config('mobile.hosts', []), true);
    }
}
