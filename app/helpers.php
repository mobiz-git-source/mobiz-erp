<?php

if (!function_exists('sys_date')) {
    /**
     * Format a date using the store's configured date format.
     *
     * Format is read from store_settings.date_format for the current user's store.
     * Falls back to 'd-M-Y' if not configured.
     *
     * To change the format for the whole system:
     *   UPDATE store_settings SET date_format = 'd/m/Y' WHERE store_id = 16;
     *   Then: php artisan cache:clear
     *
     * Usage in Blade:   {{ sys_date($model->in_date) }}
     * Usage in PHP:     sys_date($someDate)
     */
    function sys_date($date, ?string $overrideFormat = null): string
    {
        if (!$date) {
            return '';
        }

        if ($overrideFormat) {
            $fmt = $overrideFormat;
        } else {
            // Cache the format per-store so we don't hit DB on every date render.
            // (2026-11-20) also kept in memory for the rest of the request: with the cache in the database every
            // Cache::remember is a query, i.e. one query per date shown (2,700 on the sales order list)
            static $memo = [];
            $storeId = auth()->user()->store_id ?? 16;
            $fmt = $memo[$storeId] ??= \Illuminate\Support\Facades\Cache::remember(
                "sys_date_format_{$storeId}",
                3600, // 1 hour
                function () use ($storeId) {
                    return \Illuminate\Support\Facades\DB::table('store_settings')
                        ->where('store_id', $storeId)
                        ->value('date_format') ?? 'd-M-Y';
                }
            );
        }

        try {
            return \Carbon\Carbon::parse($date)->format($fmt);
        } catch (\Exception $e) {
            return (string) $date;
        }
    }
}

if (!function_exists('sys_date_format')) {
    /** (2026-11-20) the company's date format (store_settings.date_format, PHP style, default d-M-Y): the date boxes use it too */
    function sys_date_format(): string
    {
        static $memo = [];   // (2026-11-20) once per request (see sys_date)
        $storeId = auth()->user()->store_id ?? 16;
        return $memo[$storeId] ??= (string) \Illuminate\Support\Facades\Cache::remember("sys_date_format_{$storeId}", 3600, function () use ($storeId) {
            return \Illuminate\Support\Facades\DB::table('store_settings')->where('store_id', $storeId)->value('date_format') ?? 'd-M-Y';
        });
    }
}

if (!function_exists('sys_datetime')) {
    /**
     * Format a datetime using the system date format + time.
     * Usage: {{ sys_datetime($model->created_at) }} → 14-Jul-2026 09:30
     */
    function sys_datetime($date, string $timeFormat = 'H:i'): string
    {
        if (!$date) {
            return '';
        }

        $dateStr = sys_date($date);
        try {
            $time = \Carbon\Carbon::parse($date)->format($timeFormat);
            return $dateStr . ' ' . $time;
        } catch (\Exception $e) {
            return (string) $date;
        }
    }
}

if (!function_exists('discount_info')) {
    /**
     * (2026-11-20) A document's header discount, read the same way everywhere (App\Support\Discount):
     * ['type' => 'percent'|'amount'|null, 'percent', 'amount', 'text' => '10% = 25.38' | '25.38', 'label' => 'Discount (10%)'].
     * Usage: @php $d = discount_info($invoice, $currencyDecimals); @endphp {{ $d['label'] }}: {{ $d['text'] }}
     * A sales return (goods_out_return) given as a plain row: discount_info($row, $dec, 'return').
     */
    function discount_info($record, ?int $decimals = null, ?string $kind = null): array
    {
        return \App\Support\Discount::of($record, $kind, $decimals);
    }
}
