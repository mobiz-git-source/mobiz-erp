<?php

namespace App\Console\Commands;

use App\Models\GoodsOutDetail;
use App\Services\LineDiscountAllocator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backfills discounted_taxable/discounted_tax_amt/discounted_amount on
 * goods_out_detail for invoices affected by the zero-VAT `taxable` bug in
 * GoodsOutController (taxable was wrongly zeroed alongside tax_amt when VAT
 * was off, so LineDiscountAllocator::sync() persisted discounted_amount=0
 * for perfectly valid, non-zero lines).
 *
 * Target signature: discounted_amount = 0 AND amount > 0. A line that is
 * legitimately worth zero (FOC, cancelled, etc.) always has amount = 0 too,
 * so this combination should never occur on valid data - it's exactly what
 * the bug produced.
 *
 * Must be run AFTER both fixes are deployed:
 *   - GoodsOutController.php (stops writing new bad rows)
 *   - LineDiscountAllocator.php (derives taxable from amount - tax_amt,
 *     so re-syncing old rows actually produces correct output instead of
 *     reading the same bad `taxable` column and writing 0 right back)
 *
 * Usage:
 *   php artisan backfill:line-discounts --dry-run   # list affected invoices, change nothing
 *   php artisan backfill:line-discounts              # actually re-sync them
 */
class BackfillLineDiscounts extends Command
{
    protected $signature = 'backfill:line-discounts {--dry-run : List affected invoices without changing anything}';

    protected $description = 'Re-sync discounted_taxable/discounted_tax_amt/discounted_amount for invoices hit by the zero-VAT taxable bug';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $affectedIds = GoodsOutDetail::where('discounted_amount', 0)
            ->where('amount', '>', 0)
            ->distinct()
            ->pluck('goods_out_id');

        $count = $affectedIds->count();

        if ($count === 0) {
            $this->info('No affected invoices found. Nothing to do.');
            return self::SUCCESS;
        }

        $this->info("Found {$count} affected invoice(s).");

        if ($dryRun) {
            $this->table(['goods_out_id'], $affectedIds->map(fn ($id) => [$id])->toArray());
            $this->info('Dry run - no changes made. Re-run without --dry-run to apply.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $failed = [];

        foreach ($affectedIds as $goodsOutId) {
            try {
                DB::transaction(function () use ($goodsOutId) {
                    LineDiscountAllocator::sync($goodsOutId);
                });
            } catch (\Throwable $e) {
                $failed[] = $goodsOutId;
                $this->newLine();
                $this->error("Failed to sync goods_out_id {$goodsOutId}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $succeeded = $count - count($failed);
        $this->info("Re-synced {$succeeded} of {$count} invoice(s).");

        if (!empty($failed)) {
            $this->warn('Failed invoice IDs: ' . implode(', ', $failed));
            return self::FAILURE;
        }

        // Sanity check: confirm nothing matching the bad signature remains.
        $remaining = GoodsOutDetail::where('discounted_amount', 0)
            ->where('amount', '>', 0)
            ->count();

        if ($remaining > 0) {
            $this->warn("{$remaining} row(s) still match the bad signature after sync - worth investigating manually.");
        } else {
            $this->info('Verified: no rows remain with discounted_amount = 0 and amount > 0.');
        }

        return self::SUCCESS;
    }
}
