<?php

namespace App\Mobile\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-10) App connection log: why an app screen came back empty ("No products found" / "No Data" that goes away
 * after reopening the app). Rows in mobiz_van.app_logs (SQL 62), from two sides:
 *   source = server : the API refused or failed a call (no / expired login, another company's store_id, 429, 5xx, slow)
 *   source = app    : the phone could not reach the server (no network, timeout, TLS), got an error status, or sent a
 *                     call with a missing store / route / van / user (store_id=null)
 * Seen on the ERP at /app-logs. Never breaks a request: without the table, or on any error, nothing is written.
 */
class AppLog
{
    public static function ready(): bool
    {
        static $ok = null;
        if ($ok !== null) return $ok;
        try {
            return $ok = Cache::remember('app_logs_table', 600, fn () => Schema::hasTable('app_logs'));
        } catch (\Throwable $e) {
            return $ok = false;
        }
    }

    /** one row; the same user / kind / path is written at most once a minute (a failing screen retries a lot) */
    public static function record(array $row, bool $throttle = true): void
    {
        if (!self::ready()) return;
        try {
            $row = self::clean($row);
            if ($throttle) {
                $key = 'applog:' . md5(($row['source'] ?? '') . '|' . ($row['user_id'] ?? '') . '|' . ($row['kind'] ?? '') . '|' . ($row['path'] ?? '') . '|' . ($row['status'] ?? ''))
                    . ':' . now()->format('YmdHi');
                if (!Cache::add($key, 1, 120)) return;
            }
            DB::table('app_logs')->insert($row + ['created_at' => now()]);
        } catch (\Throwable $e) {
            // never let the log break the app's request
        }
    }

    public static function clean(array $r): array
    {
        $cut = fn ($v, $n) => $v === null ? null : mb_substr((string) $v, 0, $n);
        $int = fn ($v) => is_numeric($v) ? (int) $v : null;
        return [
            'source'      => $cut($r['source'] ?? 'server', 10),
            'store_id'    => $int($r['store_id'] ?? null),
            'user_id'     => $int($r['user_id'] ?? null),
            'app_version' => $cut($r['app_version'] ?? null, 30),
            'device'      => $cut($r['device'] ?? null, 80),
            'network'     => $cut($r['network'] ?? null, 20),
            'kind'        => $cut($r['kind'] ?? 'other', 30),
            'method'      => $cut($r['method'] ?? null, 8),
            'path'        => $cut($r['path'] ?? null, 190),
            'query'       => $cut(self::safeQuery($r['query'] ?? null), 500),
            'status'      => $int($r['status'] ?? null),
            'ms'          => $int($r['ms'] ?? null),
            'message'     => $cut($r['message'] ?? null, 500),
            'happened_at' => self::when($r['happened_at'] ?? null),
        ];
    }

    /** the query string without anything secret (token, password, otp) */
    private static function safeQuery($q): ?string
    {
        if ($q === null || $q === '') return null;
        if (is_array($q)) $q = http_build_query($q);
        parse_str(ltrim((string) $q, '?'), $p);
        foreach ($p as $k => $v) {
            if (preg_match('/token|pass|otp|secret|key|auth/i', (string) $k)) $p[$k] = '***';
            elseif (is_array($v)) $p[$k] = '[' . count($v) . ']';
            elseif (mb_strlen((string) $v) > 60) $p[$k] = mb_substr((string) $v, 0, 60) . '…';
        }
        return urldecode(http_build_query($p));
    }

    private static function when($v): string
    {
        try {
            return $v ? \Carbon\Carbon::parse($v)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return now()->format('Y-m-d H:i:s');
        }
    }
}
