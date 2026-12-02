<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\AuditStockTransaction;

class ProcessStockAudit extends Command
{
    /**
     * php artisan audit:process-stock
     */
    protected $signature = 'audit:process-stock';

    protected $description = 'Insert audit stock transactions from warehouse_stock_take (adjusted_status=3) and warehouse_opening_stocks (status=3), then reset each back to 1';

    public function handle()
    {
        $totalInserted = 0;

        $totalInserted += $this->processStockTakes();
        $totalInserted += $this->processOpeningStocks();

        $this->info("═══════════════════════════════════════");
        $this->info("Total audit records inserted: {$totalInserted}");

        return 0;
    }

    // -------------------------------------------------------------------------
    //  SECTION 1 — warehouse_stock_take  (adjusted_status = 3 → reset to 1)
    // -------------------------------------------------------------------------
    private function processStockTakes(): int
    {
        $this->info("── Stock Takes (warehouse_stock_take) ──");

        $stockTakes = DB::table('warehouse_stock_take')
            ->where('adjusted_status', 3)
            ->whereNull('deleted_at')
            ->get();

        if ($stockTakes->isEmpty()) {
            $this->line('  No stock takes with adjusted_status = 3. Skipping.');
            return 0;
        }

        $this->info("  Found {$stockTakes->count()} stock take(s) to process.");
        $totalInserted = 0;

        foreach ($stockTakes as $stockTake) {

            $details = DB::table('warehouse_stock_take_detail')
                ->where('stock_take_id', $stockTake->id)
                ->whereNull('deleted_at')
                ->get();

            if ($details->isEmpty()) {
                $this->warn("  Stock Take ID {$stockTake->id} ({$stockTake->invoice_no}) has no detail lines — skipping.");
                continue;
            }

            $this->line("  Processing Stock Take ID {$stockTake->id} | Invoice: {$stockTake->invoice_no} | {$details->count()} line(s)");

            $groupNo = $this->nextGroupNo();
            $inserted = 0;

            DB::transaction(function () use ($stockTake, $details, $groupNo, &$inserted) {

                foreach ($details as $detail) {

                    if ((float) $detail->quantity == 0) {
                        Log::info("ProcessStockAudit [StockTake]: Skipping detail ID {$detail->id} — quantity is zero.");
                        continue;
                    }

                    if (!$this->existsInBom($detail->item_id, $stockTake->store_id)) {
                        Log::info("ProcessStockAudit [StockTake]: Skipping detail ID {$detail->id} — item_id {$detail->item_id} not in bom_master for store {$stockTake->store_id}.");
                        continue;
                    }

                    $convertedQty = $this->resolveConvertedQty(
                        $detail->item_id,
                        $detail->unit,
                        $detail->quantity,
                        $stockTake->store_id
                    );

                    $audit = new AuditStockTransaction();
                    $audit->group_no          = $groupNo;
                    $audit->in_date           = $stockTake->in_date;
                    $audit->in_time           = $stockTake->in_time;
                    $audit->item_id           = $detail->item_id;
                    $audit->unit              = $detail->unit;
                    $audit->in_qty            = (float) $detail->quantity;
                    $audit->out_qty           = 0;
                    $audit->converted_in_qty  = $convertedQty;
                    $audit->converted_out_qty = 0;
                    $audit->rate              = 0;
                    $audit->invoice_number    = $stockTake->invoice_no;
                    $audit->transaction_id    = $stockTake->id;
                    $audit->transaction_type  = 'Stock Take';
                    $audit->description       = 'Stock Take';
                    $audit->user_id           = $stockTake->user_id;
                    $audit->store_id          = $stockTake->store_id;
                    $audit->save();

                    $inserted++;

                    Log::info('ProcessStockAudit [StockTake]: Audit inserted', [
                        'group_no'      => $groupNo,
                        'stock_take_id' => $stockTake->id,
                        'invoice_no'    => $stockTake->invoice_no,
                        'detail_id'     => $detail->id,
                        'item_id'       => $detail->item_id,
                        'in_qty'        => $detail->quantity,
                        'converted_qty' => $convertedQty,
                    ]);
                }

                DB::table('warehouse_stock_take')
                    ->where('id', $stockTake->id)
                    ->update(['adjusted_status' => 1, 'updated_at' => now()]);

                Log::info("ProcessStockAudit [StockTake]: ID {$stockTake->id} adjusted_status reset to 1.");
            });

            $this->info("    ✔ Inserted {$inserted} audit record(s). adjusted_status → 1.");
            $totalInserted += $inserted;
        }

        return $totalInserted;
    }

    // -------------------------------------------------------------------------
    //  SECTION 2 — warehouse_opening_stocks  (status = 3 → reset to 1)
    // -------------------------------------------------------------------------
    private function processOpeningStocks(): int
    {
        $this->info("── Opening Stocks (warehouse_opening_stocks) ──");

        $openingStocks = DB::table('warehouse_opening_stocks')
            ->where('status', 3)
            ->get();

        if ($openingStocks->isEmpty()) {
            $this->line('  No opening stocks with status = 3. Skipping.');
            return 0;
        }

        $this->info("  Found {$openingStocks->count()} opening stock(s) to process.");
        $totalInserted = 0;

        foreach ($openingStocks as $openingStock) {

            $details = DB::table('warehouse_opening_stock_details')
                ->where('warehouse_opening_stock_id', $openingStock->id)
                ->get();

            if ($details->isEmpty()) {
                $this->warn("  Opening Stock ID {$openingStock->id} ({$openingStock->invoice_no}) has no detail lines — skipping.");
                continue;
            }

            $this->line("  Processing Opening Stock ID {$openingStock->id} | Invoice: {$openingStock->invoice_no} | {$details->count()} line(s)");

            $groupNo  = $this->nextGroupNo();
            $inserted = 0;

            DB::transaction(function () use ($openingStock, $details, $groupNo, &$inserted) {

                foreach ($details as $detail) {

                    if ((float) $detail->quantity == 0) {
                        Log::info("ProcessStockAudit [OpeningStock]: Skipping detail ID {$detail->id} — quantity is zero.");
                        continue;
                    }

                    if (!$this->existsInBom($detail->product_id, $openingStock->store_id)) {
                        Log::info("ProcessStockAudit [OpeningStock]: Skipping detail ID {$detail->id} — product_id {$detail->product_id} not in bom_master for store {$openingStock->store_id}.");
                        continue;
                    }

                    $convertedQty = $this->resolveConvertedQty(
                        $detail->product_id,
                        $detail->unit_id,
                        $detail->quantity,
                        $openingStock->store_id
                    );

                    $audit = new AuditStockTransaction();
                    $audit->group_no          = $groupNo;
                    $audit->in_date           = $openingStock->stock_date;
                    $audit->in_time           = date('H:i:s', strtotime($openingStock->created_at));
                    $audit->item_id           = $detail->product_id;
                    $audit->unit              = $detail->unit_id;
                    $audit->in_qty            = (float) $detail->quantity;
                    $audit->out_qty           = 0;
                    $audit->converted_in_qty  = $convertedQty;
                    $audit->converted_out_qty = 0;
                    $audit->rate              = (float) $detail->rate;
                    $audit->invoice_number    = $openingStock->invoice_no;
                    $audit->transaction_id    = $openingStock->id;
                    $audit->transaction_type  = 'Stock Adjustment';
                    $audit->description       = 'Stock Adjustment';
                    $audit->user_id           = $openingStock->user_id;
                    $audit->store_id          = $openingStock->store_id;
                    $audit->save();

                    $inserted++;

                    Log::info('ProcessStockAudit [OpeningStock]: Audit inserted', [
                        'group_no'        => $groupNo,
                        'opening_stock_id'=> $openingStock->id,
                        'invoice_no'      => $openingStock->invoice_no,
                        'detail_id'       => $detail->id,
                        'product_id'      => $detail->product_id,
                        'in_qty'          => $detail->quantity,
                        'converted_qty'   => $convertedQty,
                    ]);
                }

                DB::table('warehouse_opening_stocks')
                    ->where('id', $openingStock->id)
                    ->update(['status' => 1, 'updated_at' => now()]);

                Log::info("ProcessStockAudit [OpeningStock]: ID {$openingStock->id} status reset to 1.");
            });

            $this->info("    ✔ Inserted {$inserted} audit record(s). status → 1.");
            $totalInserted += $inserted;
        }

        return $totalInserted;
    }

    // -------------------------------------------------------------------------
    //  Helpers
    // -------------------------------------------------------------------------

    /**
     * Get the next group_no by incrementing the current max.
     */
    private function nextGroupNo(): int
    {
        $max = AuditStockTransaction::max('group_no');
        return ($max ?? 0) + 1;
    }

    /**
     * Check whether the item exists in bom_master for the given store.
     * Only BOM items (finished production goods) should be audited.
     */
    private function existsInBom(int $itemId, int $storeId): bool
    {
        return DB::table('bom_master')
            ->where('product_id', $itemId)
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->exists();
    }

    /**
     * Resolve the converted quantity using product_detail — mirrors the
     * conversion logic in MobizErpController::production_store.
     *
     * base_unit = YES  → converted qty = entered qty (already base)
     * otherwise        → converted qty = entered qty × unit.qty
     */
    private function resolveConvertedQty(int $itemId, int $unitId, $enteredQty, int $storeId): float
    {
        $enteredQty = (float) $enteredQty;

        $productDetail = DB::table('product_detail')
            ->where('product_id', $itemId)
            ->where('unit', $unitId)
            ->where('store_id', $storeId)
            ->whereNull('deleted_at')
            ->first();

        if (!$productDetail) {
            Log::warning("ProcessStockAudit: No product_detail for item_id={$itemId}, unit={$unitId}, store={$storeId}. Using raw qty.");
            return $enteredQty;
        }

        if ($productDetail->base_unit === 'YES') {
            return $enteredQty;
        }

        if (empty($productDetail->qty) || $productDetail->qty <= 0) {
            Log::warning("ProcessStockAudit: Invalid conversion qty for item_id={$itemId}, unit={$unitId}. Using raw qty.");
            return $enteredQty;
        }

        return $enteredQty * (float) $productDetail->qty;
    }
}
