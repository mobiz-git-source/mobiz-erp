<?php

namespace App\Mobile\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Request diagnostics - silent on normal traffic.
 *
 * Originally added 2026-09-15 to log REQUEST START / REQUEST END for every
 * request while investigating an intermittent app freeze. That cause is
 * resolved, so the per-request logging has been removed: successful requests
 * now write nothing to storage/logs.
 *
 * Only these cases are logged:
 *   - an exception escaping the request         -> REQUEST FAILED (error)
 *   - a response with a 5xx status              -> REQUEST ERROR  (error)
 *   - a request slower than the threshold below -> REQUEST SLOW   (warning)
 *
 * Each entry carries request_id, path, store/user/van and duration so the
 * failing call can be traced without START/END pairs.
 *
 * 2026-10-24: entries also carry db_queries / db_ms (number of SQL statements
 * and total time spent in them) and the slowest statement, so a slow request
 * shows whether the time went to the database or elsewhere. Bindings are NOT
 * logged (no customer data or tokens end up in the log), only the first 150
 * characters of the SQL text.
 */
class LogRequestDuration
{
    // Seconds. Requests slower than this are logged as a warning.
    private const SLOW_THRESHOLD = 3;

    // Per-request SQL stats filled by the DB::listen callback in handle().
    private array $dbStats = ['count' => 0, 'ms' => 0.0, 'max_ms' => 0.0, 'max_sql' => null];

    public function handle(Request $request, Closure $next)
    {
        $start = microtime(true);

        DB::listen(function ($query) {
            $this->dbStats['count']++;
            $this->dbStats['ms'] += $query->time;
            if ($query->time > $this->dbStats['max_ms']) {
                $this->dbStats['max_ms']  = $query->time;
                $this->dbStats['max_sql'] = substr(preg_replace('/\s+/', ' ', $query->sql), 0, 150);
            }
        });

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            \Log::error('REQUEST FAILED', $this->context($request, $start) + [
                'exception' => get_class($e),
                'error'     => $e->getMessage(),
            ]);
            $this->appLog($request, $start, 'server_error', 500, get_class($e) . ': ' . $e->getMessage());

            throw $e; // unchanged: Laravel's handler still renders the error
        }

        $status = $response->getStatusCode();
        $context = $this->context($request, $start) + ['status' => $status];

        if ($status >= 500) {
            \Log::error('REQUEST ERROR', $context);
            $this->appLog($request, $start, 'server_error', $status, 'HTTP ' . $status);
        } elseif ($context['duration_seconds'] > self::SLOW_THRESHOLD) {
            \Log::warning('REQUEST SLOW', $context);
            $this->appLog($request, $start, 'slow', $status, $context['db_queries'] . ' queries, ' . $context['db_ms'] . ' ms in the database; slowest: ' . $context['slowest_query']);
        }
        if ($status === 429) {
            $this->appLog($request, $start, 'throttled', 429, 'too many calls in a minute');
        }

        return $response;
    }

    /** (2026-12-10) the same cases into app_logs (ERP: App connection log) */
    private function appLog(Request $request, float $start, string $kind, int $status, string $message): void
    {
        $u = null;
        try { $u = \Illuminate\Support\Facades\Auth::guard('api')->user(); } catch (\Throwable $e) {}
        \App\Mobile\Support\AppLog::record([
            'source' => 'server', 'kind' => $kind, 'method' => $request->method(), 'path' => $request->path(), 'query' => $request->query(),
            'store_id' => $u->store_id ?? $request->input('store_id'), 'user_id' => $u->id ?? $request->input('user_id'),
            'app_version' => $request->header('app-version') ?? $request->input('app_version'),
            'status' => $status, 'ms' => (int) round((microtime(true) - $start) * 1000), 'message' => $message,
        ]);
    }

    private function context(Request $request, float $start): array
    {
        return [
            'method'           => $request->method(),
            'path'             => $request->path(),
            'store_id'         => $request->input('store_id'),
            'user_id'          => $request->input('user_id'),
            'van_id'           => $request->input('van_id'),
            'duration_seconds' => round(microtime(true) - $start, 3),
            'db_queries'       => $this->dbStats['count'],
            'db_ms'            => round($this->dbStats['ms'], 1),
            'slowest_query_ms' => round($this->dbStats['max_ms'], 1),
            'slowest_query'    => $this->dbStats['max_sql'],
        ];
    }
}
