<?php

namespace App\Console\Commands;

use App\Models\SalesCommission;
use App\Models\SalesCommissionDetail;
use App\Models\User;
use App\Models\PayrollSetup;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * One-off backfill, three parts:
 *
 * 1. sales_commission.period_start/period_end -- these columns only ever
 *    stored month/year, never the actual calculated date range. Derives
 *    them using the exact same logic as
 *    SalescommissionController::getSalaryPeriod(), so the commission-
 *    period lock (CustomerGroupController::isDateLockedByCommission)
 *    works correctly for historical commission runs too, not just future
 *    ones.
 *
 * 2. sales_commission_details.commission_type -- was missing from
 *    SalesCommissionDetail's $fillable the whole time (fixed 2026-08-02),
 *    so every existing row has commission_type = NULL regardless of what
 *    type actually applied when it was calculated.
 *
 *    CAVEAT (confirmed acceptable, 2026-08-02): this can only backfill by
 *    joining to each user's CURRENT commission_type (users.commission_type),
 *    since there's no historical record of what a user's type was at any
 *    past point in time. If a user's commission_type has since changed,
 *    any of their older rows backfilled here will show the WRONG
 *    (current, not historical) type. Going forward this can't recur --
 *    commission_type is now correctly saved per row at calculation time.
 *
 * 3. sales_commission_details.commission_percentage -- this column is
 *    brand new (2026-08-02), so every existing row has it as NULL. Unlike
 *    commission_type, there's no ambiguity here: before this fix, the
 *    controller had `$percentage = 0.01;` hardcoded for EVERY calculation,
 *    for every user, always -- there was no per-user rate at all until
 *    now. So every existing row is backfilled to exactly 0.01 (1%), which
 *    is not a guess -- it's what was actually, unconditionally used.
 *
 * Run once, after the relevant migrations/model fixes:
 *   php artisan commission:backfill-period
 *
 * Safe to re-run -- all three parts only ever touch rows still missing
 * the relevant column(s).
 */
class BackfillSalesCommissionPeriod extends Command
{
    protected $signature = 'commission:backfill-period';
    protected $description = 'Backfill period_start/period_end on sales_commission, and commission_type/commission_percentage on sales_commission_details';

    public function handle()
    {
        $this->backfillPeriods();
        $this->newLine();
        $this->backfillDetailTypes();
        $this->newLine();
        $this->backfillDetailPercentages();
    }

    private function backfillPeriods()
    {
        $this->info('--- sales_commission.period_start / period_end ---');

        $rows = SalesCommission::whereNull('period_start')
            ->orWhereNull('period_end')
            ->get();

        if ($rows->isEmpty()) {
            $this->info('Nothing to backfill -- all rows already have a period.');
            return;
        }

        $this->info("Backfilling {$rows->count()} row(s)...");
        $bar = $this->output->createProgressBar($rows->count());

        foreach ($rows as $row) {
            [$periodStart, $periodEnd] = $this->getSalaryPeriod($row->month, $row->year, $row->store_id);

            $row->period_start = $periodStart->toDateString();
            $row->period_end = $periodEnd->toDateString();
            $row->save();

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Done.');
    }

    private function backfillDetailTypes()
    {
        $this->info('--- sales_commission_details.commission_type ---');

        $rows = SalesCommissionDetail::whereNull('commission_type')->get();

        if ($rows->isEmpty()) {
            $this->info('Nothing to backfill -- no rows with a NULL commission_type.');
            return;
        }

        $userIds = $rows->pluck('user_id')->unique()->values()->all();
        $usersById = User::whereIn('id', $userIds)->get()->keyBy('id');

        $this->info("Backfilling {$rows->count()} row(s)...");
        $bar = $this->output->createProgressBar($rows->count());

        $updated = 0;
        $skippedNoUser = 0;

        foreach ($rows as $row) {
            $user = $usersById->get($row->user_id);

            if (!$user || empty($user->commission_type)) {
                // No user found, or the user's own commission_type is
                // itself empty/N/A -- nothing sensible to backfill with.
                $skippedNoUser++;
                $bar->advance();
                continue;
            }

            $row->commission_type = $user->commission_type;
            $row->save();
            $updated++;

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done. Updated: {$updated}. Skipped (no matching/usable user): {$skippedNoUser}.");
    }

    private function backfillDetailPercentages()
    {
        $this->info('--- sales_commission_details.commission_percentage ---');

        // ✅ Not a guess -- before this feature existed, every calculation
        // for every user used a hardcoded 0.01 (1%), unconditionally. Any
        // row predating this fix was actually calculated at that rate,
        // full stop -- there's no per-user variation to account for here,
        // unlike commission_type above.
        $updated = SalesCommissionDetail::whereNull('commission_percentage')
            ->update(['commission_percentage' => 0.01]);

        $this->info("Done. Updated: {$updated}.");
    }

    /**
     * Identical logic to SalescommissionController::getSalaryPeriod(),
     * duplicated here only because this needs to run per historical row's
     * own store_id, not the currently-authenticated user's store.
     */
    private function getSalaryPeriod($month, $year, $storeId)
    {
        $setup = PayrollSetup::where('store_id', $storeId)->first();
        $salaryDay = intval($setup->salary_date ?? 25);

        $monthCarbon = Carbon::parse("1 $month $year");
        $resolvedDay = min($salaryDay, $monthCarbon->daysInMonth);
        $periodEnd = Carbon::create($monthCarbon->year, $monthCarbon->month, $resolvedDay);

        $prevMonthCarbon = $monthCarbon->copy()->subMonth();
        $prevResolvedDay = min($salaryDay, $prevMonthCarbon->daysInMonth);
        $periodStart = Carbon::create($prevMonthCarbon->year, $prevMonthCarbon->month, $prevResolvedDay)->addDay();

        return [$periodStart->startOfDay(), $periodEnd->endOfDay()];
    }
}
