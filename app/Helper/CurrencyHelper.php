<?php

use App\Models\Currancy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

if (!function_exists('currency_number_format')) {

    function currency_number_format($number, $decimals = null)
    {
        // If decimals explicitly passed, use it
        if ($decimals !== null) {
            return number_format((float)$number, $decimals, '.', '');
        }

        // Get decimal places from currency
        $decimalPlaces = 2; // Default fallback
        
        try {
            if (Auth::check()) {
                $storeId = Auth::user()->store_id;
                
                // Cache for performance
                $cacheKey = "currency_decimals_store_{$storeId}";
                
                $decimalPlaces = Cache::remember($cacheKey, 86400, function () use ($storeId) {
                    // Get default currency for this store
                    $defaultCurrency = Currancy::where('store_id', $storeId)
                       ->whereNull('deleted_at')
                        ->where('is_default', '1')
                        ->first();
                    
                    // IMPORTANT: Use default currency decimals even if no_of_decimals is 0
                    if ($defaultCurrency && isset($defaultCurrency->no_of_decimals)) {
                        return (int)$defaultCurrency->no_of_decimals;
                    }
                    
                    // If no default currency, get any currency with no_of_decimals
                    $anyCurrency = Currancy::where('store_id', $storeId)
                        ->whereNull('deleted_at')
                        ->whereNotNull('no_of_decimals')
                        ->first();
                    
                    if ($anyCurrency && isset($anyCurrency->no_of_decimals)) {
                        return (int)$anyCurrency->no_of_decimals;
                    }
                    
                    return 2;
                });
            }
        } catch (\Exception $e) {
            \Log::error('Currency formatting error: ' . $e->getMessage());
        }

        return number_format((float)$number, $decimalPlaces, '.', '');
    }
}

if (!function_exists('format_with_currency')) {
    
    function format_with_currency($number, $currency = null)
    {
        $decimalPlaces = 2; // Default fallback
        
        // If currency is provided and has no_of_decimals, use it
        if ($currency && isset($currency->no_of_decimals)) {
            $decimalPlaces = (int)$currency->no_of_decimals;
        } 
        // If currency exists but no_of_decimals is null OR no currency provided, use default currency decimals
        else {
            $decimalPlaces = get_default_currency_decimals();
        }
        
        return number_format((float)$number, $decimalPlaces, '.', '');
    }
}

if (!function_exists('get_default_currency_decimals')) {
    
    function get_default_currency_decimals()
    {
        $defaultDecimals = 2; // Default fallback
        
        try {
            if (Auth::check()) {
                $storeId = Auth::user()->store_id;
                $cacheKey = "default_currency_decimals_{$storeId}";
                
                $defaultDecimals = Cache::remember($cacheKey, 86400, function () use ($storeId) {
                    // Get default currency for this store
                    $defaultCurrency = Currancy::where('store_id', $storeId)
                    ->whereNull('deleted_at')
                        ->where('is_default', '1')
                        ->first();
                    
                    // Use default currency decimals even if it's 0
                    if ($defaultCurrency && isset($defaultCurrency->no_of_decimals)) {
                        return (int)$defaultCurrency->no_of_decimals;
                    }
                    
                    // If no default currency, get any currency with no_of_decimals
                    $anyCurrency = Currancy::where('store_id', $storeId)
                    ->whereNull('deleted_at')
                        ->whereNotNull('no_of_decimals')
                        ->first();
                    
                    if ($anyCurrency && isset($anyCurrency->no_of_decimals)) {
                        return (int)$anyCurrency->no_of_decimals;
                    }
                    
                    return 2;
                });
            } else {
                // If not logged in, get first default currency from any store? Or return 2
                $defaultCurrency = Currancy::where('is_default', '1')->whereNull('deleted_at')->first();
                if ($defaultCurrency && isset($defaultCurrency->no_of_decimals)) {
                    return (int)$defaultCurrency->no_of_decimals;
                }
            }
        } catch (\Exception $e) {
            \Log::error('Error getting default currency decimals: ' . $e->getMessage());
        }
        
        return $defaultDecimals;
    }
}