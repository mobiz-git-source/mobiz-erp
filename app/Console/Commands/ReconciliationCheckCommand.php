<?php

namespace App\Console\Commands;

use App\Mail\ReconciliationDiscrepancyMail;
use App\Models\ReconciliationAlertRecipient;
use App\Services\Reconciliation\ReconciliationRunnerService;
use App\Services\Reconciliation\SlowRequestReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Hourly reconciliation (app/Console/Kernel.php). (2026-11-20) Each email lists every open problem: the ones new since the
 * last run marked NEW and listed first, older ones with the date they were first found, until they are corrected.
 * (RECONCILIATION_ONLY_NEW=true in .env: only the new ones.)
 * What was found is kept in storage/app/reconciliation-seen.json.
 * (2026-11-20) The email also lists the pages that were slow since the last run ("REQUEST SLOW" in laravel.log, see
 * SlowRequestReport); slow pages alone also send the email.
 *
 *   php artisan reconciliation:check              hourly run (new problems only)
 *   php artisan reconciliation:check --all        email everything that is open now
 *   php artisan reconciliation:check --baseline   record what is open now as known, no email (after a deploy)
 *   php artisan reconciliation:check --test       send a test email to the recipients
 */
class ReconciliationCheckCommand extends Command
{
    protected $signature = 'reconciliation:check {--all : email every open problem} {--baseline : record open problems as known, no email} {--test : send a test email}';
    protected $description = 'Run receivables/payables/GL reconciliation checks and email new discrepancies';

    private const STATE = 'reconciliation-seen.json';

    public function handle(ReconciliationRunnerService $runner, SlowRequestReport $slowReport): int
    {
        $recipients = ReconciliationAlertRecipient::where('is_active', true)->pluck('email');

        if ($this->option('test')) {
            if ($recipients->isEmpty()) { $this->error('No active recipients in reconciliation_alert_recipients.'); return self::FAILURE; }
            try {
                Mail::to($recipients->all())->send(new ReconciliationDiscrepancyMail([], 'Test: the reconciliation alert email works. No action needed.'));
            } catch (\Throwable $e) {
                $this->error('Email failed: ' . $e->getMessage());
                Log::error('Reconciliation test email failed: ' . $e->getMessage());
                return self::FAILURE;
            }
            $this->info('Test email sent to ' . $recipients->implode(', '));
            return self::SUCCESS;
        }

        $results = $runner->run();
        try {
            $slow = $slowReport->collect();
        } catch (\Throwable $e) {
            Log::error('Reconciliation: slow page report failed: ' . $e->getMessage());
            $slow = ['rows' => [], 'more' => 0, 'offsets' => null];
        }
        $saveSlow = fn () => $slow['offsets'] !== null && $slowReport->save($slow['offsets']);

        // fingerprint every row; compare with the last run
        $path = storage_path('app/' . self::STATE);
        $seen = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        $now = [];
        $new = [];
        $marked = [];
        $stillOpen = 0;
        foreach ($results as $storeId => $checks) {
            foreach ($checks as $checkName => $data) {
                foreach ($data['rows'] as $row) {
                    $key = md5($storeId . '|' . $checkName . '|' . json_encode($row));
                    $now[$key] = $seen[$key] ?? now()->toDateTimeString();
                    // (2026-11-20) every email lists all open items: NEW ones first, older ones with the date first found
                    $isNew = !isset($seen[$key]);
                    $marked[$storeId][$checkName]['headers'] = $data['headers'];
                    $marked[$storeId][$checkName]['rows'][] = $row + ['_new' => $isNew, '_since' => $now[$key]];
                    if (!$isNew) { $stillOpen++; continue; }
                    $new[$storeId][$checkName]['headers'] = $data['headers'];
                    $new[$storeId][$checkName]['rows'][] = $row;
                }
            }
        }
        file_put_contents($path, json_encode($now));

        if ($this->option('baseline')) {
            $saveSlow();
            $this->info(count($now) . ' open item(s) recorded as known. From now on only new ones are emailed.');
            return self::SUCCESS;
        }

        // new rows first within each check
        foreach ($marked as &$checks) foreach ($checks as &$data) {
            usort($data['rows'], fn ($a, $b) => [$b['_new'], $a['_since']] <=> [$a['_new'], $b['_since']]);
        }
        unset($checks, $data);
        $send = ($this->option('all') || !config('reconciliation.only_new', false)) ? $marked : $new;
        if (empty($send) && empty($slow['rows'])) {
            $saveSlow();
            $this->info('Reconciliation check complete: nothing new' . ($stillOpen ? " ({$stillOpen} known item(s) still open)." : ', everything reconciles.'));
            return self::SUCCESS;
        }

        if ($recipients->isEmpty()) {
            $saveSlow();
            $this->warn('Discrepancies found but no active recipients are configured in reconciliation_alert_recipients.');
            Log::warning('Reconciliation discrepancies found but no alert recipients configured.', ['results' => $send]);
            return self::SUCCESS;
        }

        $newCount = count($now) - $stillOpen;
        $note = empty($send) ? 'No reconciliation problems. Slow pages since the last check are listed below.' : (($send === $new)
            ? 'New since the last hourly check.' . ($stillOpen ? " {$stillOpen} item(s) reported earlier are still open and are not repeated here." : '')
            : 'All open items as of ' . now()->format('d-M-Y H:i') . ': ' . $newCount . ' new (marked NEW, listed first), ' . $stillOpen . ' still open from earlier (with the date first found). Each disappears from this email once it is corrected.');
        try {
            Mail::to($recipients->all())->send(new ReconciliationDiscrepancyMail($send, $note, $slow['rows'], $slow['more']));
        } catch (\Throwable $e) {
            // not sent: forget the new ones so the next hour tries again
            foreach ($send as $storeId => $checks) foreach ($checks as $checkName => $data) foreach ($data['rows'] as $row) {
                if (!array_key_exists('_new', $row) || $row['_new']) {   // only the new ones: the next hour reports them as new again
                    unset($row['_new'], $row['_since']);
                    unset($now[md5($storeId . '|' . $checkName . '|' . json_encode($row))]);
                }
            }
            file_put_contents($path, json_encode($now));
            Log::error('Reconciliation alert email failed: ' . $e->getMessage());
            $this->error('Email failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        $saveSlow();
        $this->warn('Alert email sent to ' . $recipients->count() . ' recipient(s): ' . count($send) . ' store(s) with discrepancies, ' . count($slow['rows']) . ' slow page(s).');
        return self::SUCCESS;
    }
}
