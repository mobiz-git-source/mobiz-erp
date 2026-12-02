<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\WarehouseStockTransaction;
use App\Models\Production;
use App\Models\QualityControl;
use App\Models\QualityControlDetail;
use App\Models\ProductionByProductDetail;

/**
 * Indexes for the QC dashboard and batch traceability
 * (QualityControllController::dashboard / batchTraceData / batchSearch).
 *
 * Table names are read from the models, so this works whatever the tables
 * are actually called. An index whose name already exists is skipped, and
 * a column that doesn't exist on a table is skipped with a log line instead
 * of failing the whole migration.
 *
 * MySQL 5.6+/MariaDB 10+ add these online (InnoDB, no table lock), but the
 * stock transaction table is large — run it outside business hours.
 */
return new class extends Migration
{
    private function indexes(): array
    {
        return [
            // ── Stock movements: the backbone of every trace ───────────────
            (new WarehouseStockTransaction)->getTable() => [
                // all movements of one item + batch (trace, on-hand, expiry watch)
                'qc_wst_store_item_batch' => ['store_id', 'item_id', 'batch_code'],
                // "which products have this batch number" (ask-which-item step)
                'qc_wst_store_batch'      => ['store_id', 'batch_code'],
                // component rows of one production / sales rows of one invoice / one GRN
                'qc_wst_txn'              => ['transaction_id', 'transaction_type'],
                // dashboard: GRN receipts in a date range (receipt QC coverage)
                'qc_wst_store_type_date'  => ['store_id', 'transaction_type', 'in_date'],
            ],

            // ── Productions ────────────────────────────────────────────────
            (new Production)->getTable() => [
                // production(s) that made a batch
                'qc_pm_store_batch'        => ['store_id', 'batch_no'],
            ],

            (new ProductionByProductDetail)->getTable() => [
                // by-products of a production / productions that made a by-product
                'qc_pbd_bom_master'        => ['bom_master'],
                'qc_pbd_store_by_product'  => ['store_id', 'by_product_id'],
            ],

            // ── Quality control ────────────────────────────────────────────
            (new QualityControl)->getTable() => [
                // QC records for a product + batch (trace, coverage, GRN QC check)
                'qc_qc_store_product_batch' => ['store_id', 'product_id', 'batch_lot_no'],
                // dashboard period filters, trend chart
                'qc_qc_store_date'          => ['store_id', 'date_time'],
                // open hold queue, expiry watch
                'qc_qc_store_status'        => ['store_id', 'status', 'expiry_date'],
            ],

            (new QualityControlDetail)->getTable() => [
                // pass / fail counts per inspection
                'qc_qcd_qc_result'          => ['quality_control_id', 'result'],
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->indexes() as $table => $list) {
            if (!Schema::hasTable($table)) {
                logger()->warning("QC indexes: table {$table} not found, skipped.");
                continue;
            }
            foreach ($list as $name => $columns) {
                if ($this->indexExists($table, $name)) {
                    continue;
                }
                $missing = array_filter($columns, fn($c) => !Schema::hasColumn($table, $c));
                if ($missing) {
                    logger()->warning("QC indexes: {$table} has no column(s) " . implode(', ', $missing) . ", index {$name} skipped.");
                    continue;
                }
                $cols = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
                DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$name}` ({$cols})");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as $table => $list) {
            if (!Schema::hasTable($table)) continue;
            foreach (array_keys($list) as $name) {
                if ($this->indexExists($table, $name)) {
                    DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$name}`");
                }
            }
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        return !empty(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name]));
    }
};
