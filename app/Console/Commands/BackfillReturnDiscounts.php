<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\LineDiscountAllocator;

/**
 * One-off: fills discounted_taxable / discounted_tax_amt / discounted_amount
 * on goods_out_return_detail rows that are still NULL (returns confirmed from
 * the web before GoodsOutReturnController::update() called syncReturn()).
 *
 *   php artisan returns:backfill-discounts --dry     (count only)
 *   php artisan returns:backfill-discounts           (apply)
 */
class BackfillReturnDiscounts extends Command
{
    protected $signature = 'returns:backfill-discounts {--dry}';
    protected $description = 'Backfill discounted_* columns on sales return lines';

    public function handle()
    {
        $ids = DB::table('goods_out_return_detail')
            ->whereNull('deleted_at')
            ->whereNull('discounted_amount')
            ->distinct()
            ->pluck('goods_out_id');

        $this->info('Returns to process: ' . $ids->count());
        if ($this->option('dry')) {
            return 0;
        }

        foreach ($ids as $id) {
            LineDiscountAllocator::syncReturn((int) $id);
        }
        $this->info('Done.');
        return 0;
    }
}
