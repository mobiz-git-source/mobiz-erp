<?php

namespace App\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * (2026-11-18) Mobiz admin site (was the separate erpadmin project), served by the ERP on its own address
 * (config/admin.php ADMIN_HOST, e.g. erpadmin.mobiz.ae). First in the 'admin' middleware group, before the session starts:
 *   - its own session cookie, kept to that address only, so an ERP sign-in never carries over (and back);
 *   - its own guard 'admin' (same users table): its sign-in and "remember me" are separate from the ERP's.
 */
class UseAdminSite
{
    public function handle(Request $request, Closure $next)
    {
        config([
            'session.cookie' => (string) config('admin.session_cookie', 'mobiz_admin_session'),
            'session.domain' => null,
            'auth.guards.admin' => ['driver' => 'session', 'provider' => 'users'],
        ]);
        Auth::shouldUse('admin');
        return $next($request);
    }

    /** is this request for the admin site? (exception handler) */
    public static function isAdmin(Request $request): bool
    {
        $host = (string) config('admin.host', '');
        return $host !== '' && strcasecmp($request->getHost(), $host) === 0;
    }
}
