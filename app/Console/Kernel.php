<?php
namespace App\Console;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Storage;
use App\Console\Commands\CallGetProductXactAPI; // Import the command class
use App\Console\Commands\CallGetCustomersXactAPI; // Import the command class
class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Schedule CallGetProductXactAPI to run every minute-- commnted as xact integration is not used now
        //  $schedule->command('command:get-product')->everyThreeMinutes();
        // Schedule CallGetCustomersXactAPI to run every minute
        // $schedule->command('command:get-customers')->everyThreeMinutes();
        //  $schedule->command('sales-orders:sync')->everyThreeMinutes();
        //  $schedule->command('stock:update')->everyThreeMinutes();
        // $schedule->command('fetch:customer-balances')->everyThreeMinutes();
        // $schedule->command('check:inactive-leads')->daily();

        // Hourly reconciliation check: receivables, payables, and GL balance.
        // Emails active recipients (reconciliation_alert_recipients table)
        // ONLY if a discrepancy is found — silent otherwise. Add future
        // checks via config/reconciliation.php, not here.
        $schedule->command('reconciliation:check')->hourly()->withoutOverlapping();

        // (2026-12-05) trademark renewal emails to clients (companies with System setup trademark_renewal_reminders = yes)
        $schedule->command('trademarks:renewal-reminders')->dailyAt('09:00')->withoutOverlapping();
        // (2026-12-05) company document expiry alerts (System setup document_expiry_alerts = yes)
        $schedule->command('documents:expiry-alerts')->dailyAt('08:15')->withoutOverlapping();
        // (2026-12-05) morning digest of job tasks and expiring documents (System setup jobs_daily_digest = yes)
        $schedule->command('jobs:daily-digest')->dailyAt('07:30')->withoutOverlapping();

        // (2026-11-30) keep the slow dashboard widgets of companies in use warm (see DashboardWarmCommand)
        $schedule->command('dashboard:warm')->everyFourMinutes()->withoutOverlapping(10)->runInBackground();

        // Delete any file in storage/app/exports/ older than 24 hours.
        // This folder is used for background-generated exports (currently
        // the Sales Margin report, via GenerateSalesMarginExport) — cleans
        // up ALL files here regardless of which feature created them, so
        // if other exports start using this same folder later, they're
        // covered too. Runs once a day; safe to re-run manually any time
        // since it only ever deletes files older than the cutoff.
        $schedule->call(function () {
            $cutoff = now()->subHours(24)->timestamp;
            foreach (Storage::disk('local')->files('exports') as $file) {
                if (Storage::disk('local')->lastModified($file) < $cutoff) {
                    Storage::disk('local')->delete($file);
                }
            }
        })->daily()->name('cleanup-sales-margin-exports')->withoutOverlapping();
    }
    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
