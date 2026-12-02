<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\User;
use App\Models\Store;
use Carbon\Carbon;
use App\Models\UserLoginHistory;
class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * If someone is already authenticated and visits the login page,
     * we force-logout them first so a new user can log in cleanly.
     * This handles the case: logged in as Store A → type URL → log in as Store B.
     */
    public function create(Request $request): View
    {
        if (Auth::check()) {
            // Fully destroy the existing session before showing the login form
             $this->recordLogout(Auth::user());
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Pass store logo for the left panel (from session if set, else null)
        $store = null;
        if ($request->session()->has('store_id_for_logo')) {
            $store = Store::find($request->session()->get('store_id_for_logo'));
        }

        return view('login', compact('store'));
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(Request $request)
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'The email field is required.',
            'email.email'       => 'Please provide a valid email address.',
            'password.required' => 'The password field is required.',
        ]);

        // Always wipe any existing session before attempting a new login.
        // This is the key fix: prevents Store A's session from persisting
        // when a Store B user submits the login form in the same browser.
        if (Auth::check()) {
             $this->recordLogout(Auth::user());
            Auth::guard('web')->logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // (2026-12-01) at most 5 wrong passwords a minute for one e-mail from one address (there was no limit, so a
        // password could be guessed by trying many); the limit is cleared by a good login
        $throttleKey = 'weblogin:' . \Illuminate\Support\Str::lower((string) $request->input('email')) . '|' . $request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $wait = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
            return redirect()->back()->withInput($request->only('email'))
                ->with('error', 'Too many wrong passwords. Please try again in ' . max(1, (int) ceil($wait / 60)) . ' minute(s).');
        }

        if (Auth::attempt($request->only('email', 'password'))) {
            \Illuminate\Support\Facades\RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = Auth::user();

            // Block Drivers (rol_id = 4) from web login
            if ($user->rol_id == 4) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('error', 'Web access is not allowed for drivers. Please use the Mobile App.');
            }

            $store = Store::find($user->store_id);

            if (! $store) {
                // (2026-12-01) sign out first: the user used to stay signed in without a company
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('login')->with('error', 'This login is not linked to a company. Please contact your administrator.');
            }
            $this->recordLogin($user, $store, $request);

            // Persist store ID so create() can pass $store to the login view
            // on the next visit (e.g. after logout) for the logo LocalStorage update.
            $request->session()->put('store_id_for_logo', $store->id);

            // (2026-12-01) subscription alert, worked out from the subscription end date (no hand-typed date):
            //   ended + allow access Yes -> the alert, then on to the ERP; ended + No -> no access;
            //   7 days or less to go -> a reminder with the date, then on to the ERP
            $end = null;
            try { $end = $store->suscription_end_date ? Carbon::parse($store->suscription_end_date)->startOfDay() : null; } catch (\Throwable $e) { $end = null; }
            if ($end) {
                $daysLeft = (int) Carbon::today()->diffInDays($end, false);
                if ($daysLeft < 0) {
                    if ($store->allow_access === 'Yes') {
                        return view('store.subscription_expired', ['store' => $store, 'end' => $end, 'daysLeft' => $daysLeft, 'state' => 'expired',
                            'next' => \App\Http\Controllers\MobizErpController::homeUrl(Auth::user())]);
                    }
                    return redirect('no-access');
                }
                if ($daysLeft <= 7) {
                    return view('store.subscription_expired', ['store' => $store, 'end' => $end, 'daysLeft' => $daysLeft, 'state' => 'expiring',
                        'next' => \App\Http\Controllers\MobizErpController::homeUrl(Auth::user())]);
                }
            }

            // (2026-11-18) the user's own home page (a dashboard chosen on their user record), else the dashboard
            return redirect(\App\Http\Controllers\MobizErpController::homeUrl(Auth::user()));
        }

        \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60);
        return redirect()->back()
            ->withInput($request->only('email'))
            ->with('error', 'The provided credentials are incorrect.');
    }

    /**
     * Destroy an authenticated session.
     */
   public function destroy(Request $request): RedirectResponse
{
    if (Auth::check()) {
        $this->recordLogout(Auth::user());
    }

    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
}

     private function recordLogin(User $user, Store $store, Request $request): void
    {
        // Optional: Set the last login session to logout if it's still active
        // (in case of unexpected browser closure)
        UserLoginHistory::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->update(['logout_at' => now()]);

        UserLoginHistory::create([
            'user_id' => $user->id,
            'store_id' => $store->id,
            'login_at' => now(),
            'logout_at' => null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

  
    private function recordLogout(User $user): void
    {
        // Find the most recent login record without logout time
        $loginHistory = UserLoginHistory::where('user_id', $user->id)
            ->whereNull('logout_at')
            ->latest('login_at')
            ->first();

        if ($loginHistory) {
            $loginHistory->update(['logout_at' => now()]);
        }
    }
}
