<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Request diagnostics for the ERP web app - silent on normal traffic.
 *
 * Same behaviour as the API project's LogRequestDuration: successful, fast
 * requests write nothing to storage/logs/laravel.log. Only these are logged:
 *   - an exception escaping the request         -> REQUEST FAILED (error)
 *   - a response with a 5xx status              -> REQUEST ERROR  (error)
 *   - a request slower than the threshold below -> REQUEST SLOW   (warning)
 *
 * Each entry carries method, path (no query string, so no tokens or search
 * text end up in the log), route name, the signed-in user and store, duration,
 * and SQL stats: db_queries / db_ms (number of statements and total time in
 * them) plus the slowest statement (first 150 characters of the SQL, never the
 * bound values). A slow request with db_ms close to duration_seconds is a
 * database problem; a small db_ms means the time went elsewhere.
 */
class LogRequestDuration
{
    // Seconds. Requests slower than this are logged as a warning (.env SLOW_REQUEST_SECONDS, default 2).
    private function threshold(): float { return (float) config('app.slow_request_seconds', 2); }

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

            throw $e; // unchanged: Laravel's handler still renders the error
        }

        $status = $response->getStatusCode();
        $context = $this->context($request, $start) + ['status' => $status];

        if ($status >= 500) {
            \Log::error('REQUEST ERROR', $context);
        } elseif ($context['duration_seconds'] > $this->threshold()) {
            \Log::warning('REQUEST SLOW', $context);
        }

        return $response;
    }

    private function context(Request $request, float $start): array
    {
        $user = $request->user();

        return [
            'method'           => $request->method(),
            'path'             => $request->path(),
            'route'            => optional($request->route())->getName(),
            'store_id'         => $user->store_id ?? null,
            'user_id'          => $user->id ?? null,
            'duration_seconds' => round(microtime(true) - $start, 3),
            'db_queries'       => $this->dbStats['count'],
            'db_ms'            => round($this->dbStats['ms'], 1),
            'slowest_query_ms' => round($this->dbStats['max_ms'], 1),
            'slowest_query'    => $this->dbStats['max_sql'],
        ];
    }
}
