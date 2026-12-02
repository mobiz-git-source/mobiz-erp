<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            // (2026-11-18) the mobile app's API, only on its own host(s) (config/mobile.php); registered first so that
            // on those hosts /api/get_customer etc. are the app's routes. Names are prefixed: they never replace the ERP's.
            // (2026-12-02) several hosts (the IP the current app uses + the new https name): the first keeps the names
            // "mobile.*", the others get "mobile2.*", ... so no name is used twice (php artisan route:cache refuses that)
            foreach (array_values((array) config('mobile.hosts', [])) as $i => $host) {
                Route::domain($host)->middleware('mobile')->prefix('api')->name($i === 0 ? 'mobile.' : 'mobile' . ($i + 1) . '.')
                    ->group(base_path('routes/mobile.php'));
            }

            // (2026-11-18) Mobiz admin site (was the erpadmin project), only on its own address (config/admin.php);
            // registered before the ERP's routes, and ends with a 404 for anything else on that address.
            if ((string) config('admin.host', '') !== '') {
                Route::domain(config('admin.host'))->middleware('admin')->name('admin.')
                    ->group(base_path('routes/admin.php'));
            }

            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
        // (2026-11-18) mobile app API: the limit the API project had
        RateLimiter::for('mobile', function (Request $request) {
            return Limit::perMinute(max(60, (int) config('mobile.per_minute', 600)))->by($request->user()?->id ?? $request->ip());
        });
    }
}
