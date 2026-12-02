<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-01) The subscription rule was checked only at login, so a user who was already signed in kept working
 * after the company's subscription ended with "allow access" = No. This checks it on every page (cached 5 minutes per
 * company; the cache is cleared when the company is saved in the admin site) and sends a blocked company to the
 * "no access" page, which signs the user out.
 * Not checked: super admins, users without a company, the login / logout / no-access pages.
 */
class SubscriptionGate
{
    private const OPEN = ['login', 'logout', 'no-access'];

    public static function cacheKey(int $storeId): string
    {
        return 'subgate:' . $storeId;
    }

    public function handle(Request $request, Closure $next)
    {
        $u = Auth::user();
        if (!$u || empty($u->store_id) || (int) ($u->is_super_admin ?? 0) === 1) {
            return $next($request);
        }
        if (in_array(trim($request->path(), '/'), self::OPEN, true)) {
            return $next($request);
        }

        $storeId = (int) $u->store_id;
        $blocked = Cache::remember(self::cacheKey($storeId), 300, function () use ($storeId) {
            $s = DB::table('store')->where('id', $storeId)->first(['suscription_end_date', 'allow_access']);
            if (!$s || empty($s->suscription_end_date)) return 0;
            try {
                $end = Carbon::parse($s->suscription_end_date)->startOfDay();
            } catch (\Throwable $e) {
                return 0;
            }
            return ($end->lt(Carbon::today()) && $s->allow_access !== 'Yes') ? 1 : 0;
        });
        if (!$blocked) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => 'Your subscription has ended. Please contact Mobiz to renew.'], 401);
        }
        return redirect('no-access');
    }
}
