<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use App\Models\Store;
use Carbon\Carbon;

class SetStoreTimezone
{
    public function handle($request, Closure $next)
    {
        if (Auth::check()) {
            $store = Auth::user()->store; // use relationship
            $storeTimezone = $store->timezone ?? config('app.timezone');

            // Store timezone in request for later use
            $request->attributes->set('store_timezone', $storeTimezone);

            // Optional: set Carbon locale for language (not timezone)
            Carbon::setLocale('en');
        }

        return $next($request);
    }
}