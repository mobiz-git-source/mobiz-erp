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

if (!function_exists('aging_buckets')) {
    /**
     * (2026-11-29) The age buckets of the ageing reports, per company: System setup key "aging_buckets" (string),
     * the cut-off days separated by commas, e.g. "30,60,90,120" (the default) gives 0-30, 31-60, 61-90, 91-120, 120+.
     * 1 to 8 cut-offs, each larger than the one before; anything else falls back to the default.
     * Returns [key => ['label' => '0–30', 'long' => '0–30 days', 'from' => 0, 'to' => 30 (null for the last), 'heat' => 'h0'..'h4',
     *                  'late' => bool (the last two buckets, shown in red)]].
     * Keys are "{from}_{to}" and "{last}_plus", so the default keeps the old keys 0_30 ... 120_plus.
     */
    function aging_buckets(?int $storeId = null): array
    {
        static $memo = [];
        $storeId = $storeId ?? (int) (auth()->user()->store_id ?? 0);
        if (isset($memo[$storeId])) return $memo[$storeId];
        $raw = null;
        try {
            $raw = \App\Services\SystemSetupService::getOptional($storeId, 'aging_buckets');
        } catch (\Throwable $e) {
            $raw = null;
        }
        $cuts = aging_bucket_cuts($raw);
        $out = []; $prev = -1; $n = count($cuts) + 1; $i = 0;
        foreach ($cuts as $c) {
            $from = $prev + 1;
            $out[$from . '_' . $c] = ['label' => $from . '–' . $c, 'long' => $from . '–' . $c . ' days', 'from' => $from, 'to' => $c];
            $prev = $c;
        }
        $out[$prev . '_plus'] = ['label' => $prev . '+', 'long' => 'Over ' . $prev . ' days', 'from' => $prev + 1, 'to' => null];
        foreach ($out as $k => &$b) {
            $b['heat'] = 'h' . ($n <= 1 ? 0 : (int) round($i * 4 / ($n - 1)));
            $b['late'] = $n >= 3 && $i >= $n - 2;
            $i++;
        }
        unset($b);
        return $memo[$storeId] = $out;
    }

    /** the cut-off days from the setting text; the default 30,60,90,120 when empty or not valid */
    function aging_bucket_cuts($raw): array
    {
        $def = [30, 60, 90, 120];
        if ($raw === null || trim((string) $raw) === '') return $def;
        $parts = preg_split('/[\s,;]+/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY);
        $cuts = [];
        foreach ($parts as $p) {
            if (!ctype_digit($p)) return $def;
            $v = (int) $p;
            if ($v < 1 || ($cuts && $v <= end($cuts))) return $def;
            $cuts[] = $v;
        }
        return (count($cuts) >= 1 && count($cuts) <= 8) ? $cuts : $def;
    }

    /** the bucket key for an age in days */
    function aging_bucket_key(int $days, ?array $buckets = null): string
    {
        $buckets = $buckets ?? aging_buckets();
        foreach ($buckets as $k => $b) {
            if ($b['to'] === null || $days <= $b['to']) return $k;
        }
        return array_key_last($buckets);
    }

    /** [key => 0] for every bucket */
    function aging_zero(?array $buckets = null): array
    {
        return array_fill_keys(array_keys($buckets ?? aging_buckets()), 0);
    }
}

if (!function_exists('amount_in_words')) {
    /** (2026-12-05) "1250.5" -> "One Thousand Two Hundred Fifty and 50/100" (for invoices and proformas) */
    function amount_in_words($amount, int $dec = 2): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $three = function (int $n) use ($ones, $tens) {
            $w = [];
            if ($n >= 100) { $w[] = $ones[intdiv($n, 100)] . ' Hundred'; $n %= 100; }
            if ($n >= 20) { $w[] = $tens[intdiv($n, 10)] . ($n % 10 ? ' ' . $ones[$n % 10] : ''); } elseif ($n > 0) { $w[] = $ones[$n]; }
            return implode(' ', $w);
        };
        $amount = round(abs((float) $amount), $dec);
        $int = (int) floor($amount);
        $frac = (int) round(($amount - $int) * (10 ** $dec));
        if ($int === 0) { $words = 'Zero'; } else {
            $parts = []; $scales = ['', ' Thousand', ' Million', ' Billion'];
            for ($i = 0; $int > 0 && $i < 4; $i++) { $chunk = $int % 1000; if ($chunk) array_unshift($parts, $three($chunk) . $scales[$i]); $int = intdiv($int, 1000); }
            $words = implode(' ', $parts);
        }
        return $words . ($frac ? ' and ' . str_pad((string) $frac, $dec, '0', STR_PAD_LEFT) . '/' . (10 ** $dec) : '');
    }
}
