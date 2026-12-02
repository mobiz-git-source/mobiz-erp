<?php

namespace App\Console\Commands;

use App\Models\Currancy;
use App\Models\GoodsOut;
use App\Models\GoodsOutDetail;
use App\Services\LineDiscountAllocator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repairs goods_out_detail rows hit by the create_van_sale() zero-VAT bug
 * (App\Models\GoodsOutApi::create_van_sale, fixed separately) - unlike the
 * GoodsOutController version of this bug, create_van_sale also zeroed
 * `amount` itself (payble = $taxable, evaluated AFTER $taxable had already
 * been set to 0), not just `taxable`/`tax_amt`. That means the existing
 * `backfill:line-discounts` command / LineDiscountAllocator can't recover
 * these rows - there's no correct `amount` left to derive `taxable` from.
 *
 * Target signature: amount = 0 while quantity > 0 and mrp > 0 on a
 * product_type = 1 (normal, priced) line. A legitimately free/zero line
 * (FOC, product_type != 1) always has mrp = 0 too (see create_van_sale),
 * so this combination should never occur on valid data.
 *
 * Reconstruction: mrp was saved correctly by the buggy code (only
 * taxable/tax_amt/amount were wiped), so quantity * mrp is an exact,
 * lossless recovery of the line's true value - no other data was
 * discarded. Since every affected row has if_vat = 0 for its invoice,
 * tax_amt is correctly 0 and taxable = amount = quantity * mrp.
 *
 * After repairing the raw columns, re-runs LineDiscountAllocator::sync()
 * on every affected invoice so discounted_taxable/discounted_tax_amt/
 * discounted_amount are recomputed from the now-correct amount.
 *
 * Usage:
 *   php artisan repair:zero-amount-lines --store=10 --dry-run
 *   php artisan repair:zero-amount-lines --store=10
 *   php artisan repair:zero-amount-lines            (all stores)
 */
class RepairZeroAmountLines extends Command
{
    protected $signature = 'repair:zero-amount-lines
        {--store= : Only repair invoices for this store_id}
        {--dry-run : List affected rows without changing anything}';

    protected $description = 'Reconstruct amount/taxable/tax_amt on goods_out_detail rows zeroed by the create_van_sale() zero-VAT bug, then re-sync discounted_* figures';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $storeId = $this->option('store');

        $query = GoodsOutDetail::query()
            ->join('goods_out', 'goods_out.id', '=', 'goods_out_detail.goods_out_id')
            ->where('goods_out_detail.amount', 0)
            ->where('goods_out_detail.quantity', '>', 0)
            ->where('goods_out_detail.mrp', '>', 0)
            ->where('goods_out_detail.product_type', 1)
            ->when($storeId, fn ($q) => $q->where('goods_out.store_id', $storeId))
            ->select('goods_out_detail.*', 'goods_out.if_vat', 'goods_out.invoice_no');

        $rows = $query->get();
        $count = $rows->count();

        if ($count === 0) {
            $this->info('No affected rows found.');
            return self::SUCCESS;
        }

        $this->info("Found {$count} affected line(s) across " . $rows->pluck('goods_out_id')->unique()->count() . ' invoice(s).');

        if ($dryRun) {
            $this->table(
                ['detail_id', 'goods_out_id', 'invoice_no', 'if_vat', 'quantity', 'mrp', 'reconstructed_amount'],
                $rows->map(function ($row) {
                    $decimals = $this->decimalsFor($row->store_id);
                    $reconstructed = round((float) $row->quantity * (float) $row->mrp, $decimals);
                    return [$row->id, $row->goods_out_id, $row->invoice_no, $row->if_vat, $row->quantity, $row->mrp, $reconstructed];
                })->toArray()
            );
            $this->info('Dry run - no changes made. Re-run without --dry-run to apply.');
            return self::SUCCESS;
        }

        // Sanity check up front: this repair assumes if_vat = 0 for every
        // affected invoice (that's the only way create_van_sale produced
        // this signature). If any affected row belongs to a VAT-on
        // invoice, stop and flag it rather than guessing what tax_amt
        // should have been.
        $unexpectedVat = $rows->where('if_vat', '!=', 0);
        if ($unexpectedVat->isNotEmpty()) {
            $this->error('Found ' . $unexpectedVat->count() . ' affected row(s) on VAT-ON invoices - refusing to guess tax_amt for these. Investigate manually:');
            $this->table(['detail_id', 'goods_out_id', 'invoice_no'], $unexpectedVat->map(fn ($r) => [$r->id, $r->goods_out_id, $r->invoice_no])->toArray());
            return self::FAILURE;
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $affectedInvoiceIds = [];
        $failed = [];

        foreach ($rows as $row) {
            try {
                DB::transaction(function () use ($row, &$affectedInvoiceIds) {
                    $detail = GoodsOutDetail::find($row->id);
                    $decimals = $this->decimalsFor($detail->store_id);

                    $reconstructed = round((float) $detail->quantity * (float) $detail->mrp, $decimals);

                    $detail->taxable = $reconstructed;
                    $detail->tax_amt = 0; // if_vat = 0 confirmed above
                    $detail->amount = $reconstructed;
                    $detail->save();

                    $affectedInvoiceIds[$detail->goods_out_id] = true;
                });
            } catch (\Throwable $e) {
                $failed[] = $row->id;
                $this->newLine();
                $this->error("Failed to repair detail id {$row->id}: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info('Repaired ' . ($count - count($failed)) . " of {$count} line(s).");

        if (!empty($failed)) {
            $this->warn('Failed detail IDs: ' . implode(', ', $failed));
        }

        // Re-sync discounted_* for every touched invoice now that amount
        // is correct.
        $invoiceIds = array_keys($affectedInvoiceIds);
        $this->info('Re-syncing LineDiscountAllocator for ' . count($invoiceIds) . ' invoice(s)...');
        $syncBar = $this->output->createProgressBar(count($invoiceIds));
        $syncBar->start();

        foreach ($invoiceIds as $goodsOutId) {
            LineDiscountAllocator::sync($goodsOutId);
            $syncBar->advance();
        }

        $syncBar->finish();
        $this->newLine(2);

        // Final verification.
        $remaining = GoodsOutDetail::query()
            ->join('goods_out', 'goods_out.id', '=', 'goods_out_detail.goods_out_id')
            ->where('goods_out_detail.amount', 0)
            ->where('goods_out_detail.quantity', '>', 0)
            ->where('goods_out_detail.mrp', '>', 0)
            ->where('goods_out_detail.product_type', 1)
            ->when($storeId, fn ($q) => $q->where('goods_out.store_id', $storeId))
            ->count();

        if ($remaining > 0) {
            $this->warn("{$remaining} row(s) still match the bad signature after repair - worth investigating manually.");
        } else {
            $this->info('Verified: no rows remain with amount = 0 while quantity/mrp are non-zero on a normal priced line.');
        }

        return empty($failed) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Mirrors LineDiscountAllocator::decimalsFor() (which is private) -
     * looks up the store's default currency, falling back to 2.
     */
    private function decimalsFor(int $storeId): int
    {
        static $cache = [];

        if (array_key_exists($storeId, $cache)) {
            return $cache[$storeId];
        }

        $decimals = Currancy::where('store_id', $storeId)
            ->where('is_default', 1)
            ->value('no_of_decimals');

        return $cache[$storeId] = (int) ($decimals ?? 2);
    }
}
