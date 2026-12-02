<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

/**
 * Turns an expired form token (419 Page Expired) into a normal page with a message.
 *
 * (2026-11-16) The real handling is in App\Exceptions\Handler::render(): the router turns an exception
 * into a response inside each middleware stage, so this catch only works for code that throws directly
 * in later stages. Kept (now before VerifyCsrfToken) as a second line; same messages as the Handler.
 *  - sign-in form: back to the sign-in page with the username kept and a short message
 *  - ajax: 419 JSON with a message
 *  - any other form: back to the same page with what was typed, and a message that nothing was saved
 */
class HandleTokenMismatch
{
    public function handle(Request $request, Closure $next)
    {
        try {
            return $next($request);
        } catch (TokenMismatchException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message'  => 'Your session expired. Please reload the page and try again.',
                    'redirect' => route('login'),
                ], 419);
            }

            if ($request->is('login')) {
                return redirect()->route('login')
                    ->withInput($request->only('email'))
                    ->with('error', 'The sign-in page was open for a long time. Please sign in again.');
            }

            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
                ->with('error', 'Your session expired while this page was open, so nothing was saved. Please submit again.');
        }
    }
}
