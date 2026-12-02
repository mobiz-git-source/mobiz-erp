<?php

namespace App\Services\Reconciliation;

/**
 * (2026-11-20) Slow pages for the hourly reconciliation email.
 *
 * Reads the "REQUEST SLOW" lines (written by App\Http\Middleware\LogRequestDuration for ERP pages and
 * App\Mobile\Http\Middleware\LogRequestDuration for the app) that were added to storage/logs/laravel*.log since the
 * last run, and groups them by company and page. Where each log file was read up to is kept in
 * storage/app/reconciliation-slow-offsets.json, so every slow request is reported once.
 *
 *   collect()  -> ['rows' => [...], 'offsets' => [...]]   (nothing is saved)
 *   save($offsets)                                        after the email went out (or there is nothing to send)
 */
class SlowRequestReport
{
    private const STATE = 'reconciliation-slow-offsets.json';
    private const MAX_ROWS = 25;

    public function collect(): array
    {
        $state = $this->state();
        $offsets = [];
        $groups = [];

        foreach (glob(storage_path('logs/laravel*.log')) ?: [] as $file) {
            $name = basename($file);
            $size = @filesize($file);
            if ($size === false) continue;
            // a file not seen before starts from its end (no flood of old lines); a smaller file was rotated: from the start
            $from = $state[$name] ?? $size;
            if ($from > $size) $from = 0;
            $offsets[$name] = $size;
            if ($size === $from) continue;

            $fh = @fopen($file, 'rb');
            if (!$fh) continue;
            fseek($fh, $from);
            $read = 0;
            while ($read < $size - $from && ($line = fgets($fh)) !== false) {
                $read += strlen($line);
                $pos = strpos($line, 'REQUEST SLOW {');
                if ($pos === false) continue;
                $c = json_decode(trim(substr($line, $pos + 13)), true);
                if (!is_array($c)) continue;

                // one row per company + page (record ids in the path become {id}, so /invoice/123 and /invoice/456 group)
                $path = preg_replace('#/\d+(?=/|$)#', '/{id}', '/' . ltrim((string) ($c['path'] ?? ''), '/'));
                $key = ($c['store_id'] ?? '-') . '|' . ($c['method'] ?? '') . ' ' . $path;
                $g = &$groups[$key];
                $g['store'] = $c['store_id'] ?? null;
                $g['page'] = trim(($c['method'] ?? '') . ' ' . $path);
                $g['n'] = ($g['n'] ?? 0) + 1;
                $g['sum'] = ($g['sum'] ?? 0) + (float) ($c['duration_seconds'] ?? 0);
                $g['db'] = ($g['db'] ?? 0) + (float) ($c['db_ms'] ?? 0) / 1000;
                $g['q'] = max($g['q'] ?? 0, (int) ($c['db_queries'] ?? 0));
                if ((float) ($c['duration_seconds'] ?? 0) >= ($g['max'] ?? 0)) {
                    $g['max'] = (float) ($c['duration_seconds'] ?? 0);
                    $g['last'] = substr($line, 1, 19);
                }
                if ((float) ($c['slowest_query_ms'] ?? 0) >= ($g['sq_ms'] ?? 0)) {
                    $g['sq_ms'] = (float) ($c['slowest_query_ms'] ?? 0);
                    $g['sq'] = (string) ($c['slowest_query'] ?? '');
                }
                unset($g);
            }
            fclose($fh);
        }

        uasort($groups, fn ($a, $b) => $b['sum'] <=> $a['sum']);   // most time lost first
        $rows = [];
        foreach (array_slice($groups, 0, self::MAX_ROWS) as $g) {
            $avg = $g['sum'] / $g['n'];
            $rows[] = [
                'Company' => $g['store'] ?? '—',
                'Page' => $g['page'],
                'Times' => $g['n'],
                'Average (s)' => number_format($avg, 1),
                'Slowest (s)' => number_format($g['max'], 1),
                'In database' => $g['sum'] > 0 ? round(min(100, $g['db'] / $g['sum'] * 100)) . '%' : '—',
                'Queries' => $g['q'],
                'Slowest query' => ($g['sq_ms'] ? number_format($g['sq_ms'] / 1000, 1) . ' s: ' : '') . $g['sq'],
            ];
        }
        return ['rows' => $rows, 'more' => max(0, count($groups) - self::MAX_ROWS), 'offsets' => $offsets];
    }

    public function save(array $offsets): void
    {
        file_put_contents(storage_path('app/' . self::STATE), json_encode($offsets));
    }

    private function state(): array
    {
        $p = storage_path('app/' . self::STATE);
        return is_file($p) ? (json_decode((string) file_get_contents($p), true) ?: []) : [];
    }
}
