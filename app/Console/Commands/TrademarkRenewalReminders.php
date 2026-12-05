<?php

namespace App\Console\Commands;

use App\Models\Trademark;
use App\Models\TrademarkReminder;
use App\Services\SystemSetupService;
use App\Services\TrademarkRenewal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * (2026-12-05) Daily: for each company with System setup "trademark_renewal_reminders" = yes, email the client of every
 * mark whose renewal is 90, 60, 30 or 7 days away (once per mark per step; a missed day is caught up while still
 * inside the step). The team is told in the app (notification to the mark's creator).
 *   php artisan trademarks:renewal-reminders [--dry-run]
 */
class TrademarkRenewalReminders extends Command
{
    protected $signature = 'trademarks:renewal-reminders {--dry-run}';
    protected $description = 'Email clients before their trademark renewals (90 / 60 / 30 / 7 days)';
    private const STEPS = [90, 60, 30, 7];

    public function handle(): int
    {
        $stores = Trademark::whereNotNull('renewal_date')->whereBetween('renewal_date', [now()->toDateString(), now()->addDays(90)->toDateString()])
            ->distinct()->pluck('store_id');
        $sent = 0; $failed = 0;
        foreach ($stores as $sid) {
            if (strtolower((string) SystemSetupService::getOptional($sid, 'trademark_renewal_reminders', 'no')) !== 'yes') continue;
            $marks = Trademark::with(['customer', 'classMaster', 'country'])->where('store_id', $sid)
                ->whereBetween('renewal_date', [now()->toDateString(), now()->addDays(90)->toDateString()])
                ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '<>', 'Expired'))->get();
            foreach ($marks as $t) {
                $days = $t->renewal_days;
                $step = collect(self::STEPS)->filter(fn ($s) => $days <= $s)->min();   // the closest step already reached
                if ($step === null) continue;
                $done = TrademarkReminder::where('trademark_id', $t->id)->where('channel', 'auto-email')->where('days_before', '<=', $step)
                    ->where('created_at', '>=', now()->subDays(120))->exists();
                if ($done) continue;
                if ($this->option('dry-run')) { $this->line("would remind: store $sid · {$t->trademark} · {$days} days · step $step"); $sent++; continue; }
                try {
                    TrademarkRenewal::emailClient($t, null, 'auto-email', $step);
                    \App\Services\NotificationService::sendUserNotification($t->user_id, 'Renewal reminder sent',
                        "{$t->trademark}: renewal in {$days} days, the client was emailed.", ['trademark_id' => $t->id], $t->id, 'Trademark');
                    $sent++;
                } catch (\Throwable $e) {
                    $failed++;
                    Log::warning('Trademark renewal reminder not sent', ['trademark_id' => $t->id, 'error' => $e->getMessage()]);
                }
            }
        }
        $this->info(($this->option('dry-run') ? 'Would send ' : 'Sent ') . $sent . ' reminder(s)' . ($failed ? ', ' . $failed . ' failed (see laravel.log)' : '') . '.');
        return 0;
    }
}
