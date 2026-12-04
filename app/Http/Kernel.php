<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // \App\Http\Middleware\TrustHosts::class,
        \App\Http\Middleware\TrustProxies::class,
        \Illuminate\Http\Middleware\HandleCors::class,
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
         \Illuminate\Http\Middleware\HandleCors::class,
        //  \App\Http\Middleware\ValidateDateYear::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\HandleTokenMismatch::class,   // (2026-11-16) before VerifyCsrfToken, so it catches the 419
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\SetStoreTimezone::class,
            \App\Http\Middleware\SubscriptionGate::class,   // (2026-12-01) subscription ended + allow access No -> no-access on every page, not only at login
            \App\Http\Middleware\LogRequestDuration::class,   // (2026-11-20) slow pages (> SLOW_REQUEST_SECONDS) -> laravel.log "REQUEST SLOW"
            \App\Http\Middleware\MenuAccess::class,   // (2026-11-18) pages of a menu need that menu (MENU_ACCESS_MODE)
            //  \App\Http\Middleware\ValidateDateYear::class,
        ],

        'api' => [
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            'throttle:api',
            \App\Http\Middleware\ErpApiKey::class,   // (2026-12-01) these addresses had no login: key in X-Api-Key (config/erp_api.php, log then enforce)
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        // (2026-11-18) Mobiz admin site (routes/admin.php): its own session cookie and guard (UseAdminSite runs first);
        // none of the ERP's store / menu middleware
        'admin' => [
            \App\Admin\Http\Middleware\UseAdminSite::class,
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        // (2026-11-18) the mobile app's API (routes/mobile.php), as the API project's 'api' group had it
        'mobile' => [
            \App\Mobile\Http\Middleware\UseMobileGuard::class,
            \App\Mobile\Http\Middleware\LogRequestDuration::class,
            \App\Mobile\Http\Middleware\MobileMinVersion::class,  // (2026-12-04) MOBILE_MIN_APP_VERSION: older builds get "please update" (200, success false)
            \App\Mobile\Http\Middleware\MobileAuthCheck::class,   // (2026-11-20) login + company check (log, then enforce)
            \App\Mobile\Http\Middleware\MobileIdempotency::class, // (2026-11-21) Idempotency-Key: a repeated save gets the original reply
            'throttle:mobile',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's route middleware.
     *
     * These middleware may be assigned to groups or used individually.
     *
     * @var array<string, class-string|string>
     */
    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \App\Http\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
    ];
}
