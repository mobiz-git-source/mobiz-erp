<?php

namespace App\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * (2026-11-18) Every admin page: signed in (admin guard) AND users.is_super_admin = 1. Anyone else is signed out.
 */
class SuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $u = Auth::user();
        if ($u && (int) $u->is_super_admin === 1) {
            return $next($request);
        }
        if ($u) {
            Log::warning('admin site: refused a user who is not a super admin', ['user_id' => $u->id, 'path' => $request->path(), 'ip' => $request->ip()]);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => $u ? 'Mobiz administrators only.' : 'Please sign in.'], $u ? 403 : 401);
        }
        if (!$u && $request->isMethod('get')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }
        return redirect()->route('admin.login')->withErrors($u ? ['email' => 'This site is for Mobiz administrators only.'] : []);
    }
}
