<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Request;
use Illuminate\Database\Eloquent\Relations\Relation;
class AppServiceProvider extends ServiceProvider

{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
    require_once app_path('helpers.php');
    \App\Support\CarbonCompat::register();   // (2026-11-18) Carbon-2 style date differences (see the class)
    // (2026-11-20) company guard: records of another company loaded in a request (log first, then enforce)
    \App\Support\StoreGuard::register();
    // (2026-11-18) admin site views: view('admin::store.index') = resources/views/_admin/store/index.blade.php
    \Illuminate\Support\Facades\View::addNamespace('admin', resource_path('views/_admin'));
    if (Request::server('HTTP_HOST') === 'erp.mobiz.ae' || (config('admin.host') && Request::server('HTTP_HOST') === config('admin.host'))) {   // (2026-11-18) + admin site
        URL::forceScheme('https');
    }
    //
        Relation::morphMap([
            'BankMaster' => \App\Models\BankMaster::class,
            'AccountHead' => \App\Models\AccountHead::class,
            'Customer' => \App\Models\Customer::class,
            'Payroll' => \App\Models\Payroll::class,
            'CustomerGroup' => \App\Models\CustomerGroup::class,
            // add more as needed
        ]);
    }
}
