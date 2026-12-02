<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\AuditStockTransaction;
use App\Models\ProductDetail;

class ProcessStockTakeAudit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * php artisan audit:stock-take
     */
    protected $signature = 'audit:stock-take';

    /**
     * The console command description.
     */
    protected $description = 'Insert audit stock transactions from warehouse_stock_take where adjusted_status = 3, then reset adjusted_status to 1';

    public function handle()
    {
        // Fetch all stock takes pending audit (adjusted_status = 3)
        $stockTakes = DB::table('warehouse_stock_take')
            ->where('adjusted_status', 3)
            ->whereNull('deleted_at')
            ->get();

        if ($stockTakes->isEmpty()) {
            $this->info('No stock takes found with adjusted_status = 3. Nothing to process.');
            return 0;
        }

        $this->info("Found {$stockTakes->count()} stock take(s) to process.");

        $totalInserted = 0;
        $totalSkipped  = 0;

        foreach ($stockTakes as $stockTake) {

            // Fetch all detail lines for this stock take
            $details = DB::table('warehouse_stock_take_detail')
                ->where('stock_take_id', $stockTake->id)
                ->whereNull('deleted_at')
                ->get();

            if ($details->isEmpty()) {
                $this->warn("  Stock Take ID {$stockTake->id} ({$stockTake->invoice_no}) has no detail lines — skipping.");
                continue;
            }

            $this->line("  Processing Stock Take ID {$stockTake->id} | Invoice: {$stockTake->invoice_no} | {$details->count()} line(s)");

            // Get next group_no (same pattern as ProductionController)
            $groupNo = AuditStockTransaction::orderBy('id', 'desc')->max('group_no');
            $groupNo = ($groupNo ?? 0) + 1;

            $insertedForThisTake = 0;

            DB::transaction(function () use ($stockTake, $details, $groupNo, &$insertedForThisTake) {

                foreach ($details as $detail) {

                    // Skip lines with zero quantity — nothing to audit
                    if ((float) $detail->quantity == 0) {
                        Log::info("ProcessStockTakeAudit: Skipping detail ID {$detail->id} — quantity is zero.");
                        continue;
                    }

                    // Resolve converted qty from product_detail (same logic as ProductionController)
                    $convertedQty = $this->resolveConvertedQty(
                        $detail->item_id,
                        $detail->unit,
                        $detail->quantity,
                        $stockTake->store_id
                    );

                    // This is a pure audit trail — always insert as IN
                    $auditTransaction = new AuditStockTransaction();
                    $auditTransaction->group_no           = $groupNo;
                    $auditTransaction->in_date            = $stockTake->in_date;
                    $auditTransaction->in_time            = $stockTake->in_time;
                    $auditTransaction->item_id            = $detail->item_id;
                    $auditTransaction->unit               = $detail->unit;
                    $auditTransaction->in_qty             = (float) $detail->quantity;
                    $auditTransaction->out_qty            = 0;
                    $auditTransaction->converted_in_qty   = $convertedQty;
                    $auditTransaction->converted_out_qty  = 0;
                    $auditTransaction->rate               = 0;
                    $auditTransaction->invoice_number     = $stockTake->invoice_no;
                    $auditTransaction->transaction_id     = $stockTake->id;
                    $auditTransaction->transaction_type   = 'Stock Take';
                    $auditTransaction->description        = 'Stock Take';
                    $auditTransaction->user_id            = $stockTake->user_id;
                    $auditTransaction->store_id           = $stockTake->store_id;
                    $auditTransaction->save();

                    $insertedForThisTake++;

                    Log::info('ProcessStockTakeAudit: Audit transaction created', [
                        'group_no'      => $groupNo,
                        'stock_take_id' => $stockTake->id,
                        'invoice_no'    => $stockTake->invoice_no,
                        'detail_id'     => $detail->id,
                        'item_id'       => $detail->item_id,
                        'in_qty'        => $detail->quantity,
                        'converted_qty' => $convertedQty,
                    ]);
                }

                // Reset adjusted_status back to 1 after successful insert
                DB::table('warehouse_stock_take')
                    ->where('id', $stockTake->id)
                    ->update([
                        'adjusted_status' => 1,
                        'updated_at'      => now(),
                    ]);

                Log::info("ProcessStockTakeAudit: Stock Take ID {$stockTake->id} adjusted_status reset to 1.");
            });

            $this->info("    ✔ Inserted {$insertedForThisTake} audit record(s). adjusted_status → 1.");
            $totalInserted += $insertedForThisTake;
        }

        $this->info("Done. Total audit records inserted: {$totalInserted}.");

        return 0;
    }

    /**
     * Resolve the converted quantity using product_detail — mirrors the
     * conversion logic in MobizErpController::production_store.
     *
     * If the unit is the base unit → converted qty = entered qty.
     * Otherwise                   → converted qty = entered qty × unit.qty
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
            // Fallback: return as-is
            Log::warning("ProcessStockTakeAudit: No product_detail found for item_id={$itemId}, unit={$unitId}, store={$storeId}. Using raw qty.");
            return $enteredQty;
        }

        if ($productDetail->base_unit === 'YES') {
            return $enteredQty;
        }

        if (empty($productDetail->qty) || $productDetail->qty <= 0) {
            Log::warning("ProcessStockTakeAudit: Invalid conversion qty for item_id={$itemId}, unit={$unitId}. Using raw qty.");
            return $enteredQty;
        }

        return $enteredQty * (float) $productDetail->qty;
    }
}
