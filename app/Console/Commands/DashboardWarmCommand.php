<?php

namespace App\Console\Commands;

use App\Http\Controllers\MobizErpController;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * (2026-11-30) Rebuilds the heavy dashboard widgets (receivables / KPIs / attention / ageing / inactive customers)
 * in the background for each company whose dashboard was opened in the last 2 hours, before their caches run out,
 * so a viewer never waits 2+ s for a cold widget. Same data and visibility as that company's last viewer, same period.
 * Scheduled every 4 minutes (Kernel); safe to run by hand: php artisan dashboard:warm
 */
class DashboardWarmCommand extends Command
{
    protected $signature = 'dashboard:warm';
    protected $description = 'Rebuild the slow dashboard widgets of recently used companies in the background';

    private const WIDGETS = ['kpis', 'attention', 'aging', 'inactive', 'trend'];

    public function handle(): int
    {
        $list = Cache::get('dash:warm', []);
        $keep = [];
        foreach ($list as $sid => $w) {
            if (($w['at'] ?? 0) < time() - 7200) continue;            // nobody looked for 2 hours: stop warming
            $keep[$sid] = $w;
            $user = User::find($w['uid'] ?? 0);
            if (!$user || (int) $user->store_id !== (int) $sid) continue;
            Auth::setUser($user);
            $ctl = app(MobizErpController::class);
            $t = microtime(true);
            foreach (self::WIDGETS as $i => $key) {
                try {
                    // the first rebuilds the shared receivables too; the rest reuse them
                    $req = Request::create('/dashboard/widget/' . $key, 'GET',
                        ['period' => $w['period'] ?? 'month', 'fresh' => 1, 'warm' => 1] + ($i > 0 ? ['keep_rec' => 1] : []));
                    app()->instance('request', $req);
                    $ctl->dashboard_widget($req, $key);
                } catch (\Throwable $e) {
                    Log::warning('dashboard:warm ' . $sid . ' ' . $key . ': ' . $e->getMessage());
                }
            }
            $this->line("store {$sid}: " . round(microtime(true) - $t, 2) . ' s');
        }
        Cache::put('dash:warm', $keep, 86400);
        return self::SUCCESS;
    }
}
