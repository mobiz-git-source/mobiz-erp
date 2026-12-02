<?php
namespace App\Services;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Central place for checking warehouse_stock_balance before any stock-out
 * operation (purchase return, sales invoice, stock transfer-out, production
 * consumption, etc.). Mirrors the exact lookup key used by the
 * trg_stock_check_before_insert / before_update triggers on
 * warehouse_stock_transactions, so a shortage is caught here — with a
 * friendly message — before it ever reaches the DB trigger.
 */
class StockAvailabilityService
{
    /**
     * Check whether enough stock exists for a list of items in a given
     * store/warehouse.
     *
     * @param  int    $storeId
     * @param  int    $warehouseId
     * @param  array  $items  Each item: ['product_id' => int, 'quantity' => float (BASE unit,
     *                         i.e. already multiplied by product_detail.qty — it is compared
     *                         directly with warehouse_stock_balance.balance_qty),
     *                         'batch_code' => string|null, 'expiry' => string|null]
     * @param  int    $branchId  Defaults to 0, matching COALESCE(NEW.branch_id, 0) in triggers
     * @return array  ['success' => bool, 'shortages' => array]
     */
    public static function check(int $storeId, int $warehouseId, array $items, int $branchId = 0): array
    {
        // ---------------------------------------------------------------
        // CRITICAL: aggregate requirements per balance-table key FIRST.
        //
        // A transfer (or production) can reference the same item_id in
        // multiple rows — e.g. once as CTN and once as PCS. Both converted
        // qtys drain the SAME warehouse_stock_balance row (keyed on
        // store/item/warehouse/branch/batch/expiry). Checking each line
        // independently lets both pass even when their combined total
        // exceeds the balance — the second DB INSERT then hits the trigger
        // with a raw SQLSTATE[45000].
        //
        // Summing all requirements for the same key first catches the
        // shortfall here, with a friendly message, before any row is
        // written to warehouse_stock_transactions.
        // ---------------------------------------------------------------
        $requirements = [];

        foreach ($items as $item) {
            $productId = $item['product_id'] ?? null;
            $quantity  = (float) ($item['quantity'] ?? 0);

            if (!$productId || $quantity <= 0) {
                continue;
            }

            $product = Product::find($productId);

            if (!$product || in_array($product->product_type, ['Service', 'Asset'])) {
                continue;
            }

            // Mirror trigger: COALESCE(batch_code,'') and COALESCE(expiry,'1900-01-01')
            // BUGFIX 2026-10-15: an empty-string expiry ('') stayed '' instead of
            // the '1900-01-01' key, and a datetime ('2027-06-29 00:00:00') never
            // matched the DATE column — both reported 0 available (false shortage).
            $batchCode = trim((string) ($item['batch_code'] ?? ''));
            $expiry    = trim((string) ($item['expiry'] ?? ''));
            if ($expiry === '' || strtolower($expiry) === 'null') {
                $expiry = '1900-01-01';
            } else {
                $ts = strtotime($expiry);
                $expiry = $ts ? date('Y-m-d', $ts) : '1900-01-01';
            }
            if (strtolower($batchCode) === 'null') {
                $batchCode = '';
            }

            $key = implode('|', [$productId, $batchCode, $expiry]);

            if (!isset($requirements[$key])) {
                $requirements[$key] = [
                    'product_id'   => $productId,
                    'product_name' => $product->name,
                    'batch_code'   => $batchCode,
                    'expiry'       => $expiry,
                    'required'     => 0,
                ];
            }

            $requirements[$key]['required'] += $quantity;
        }

        // Check each aggregated requirement against the balance once.
        $shortages = [];

        foreach ($requirements as $req) {
            $available = DB::table('warehouse_stock_balance')
                ->where('store_id',     $storeId)
                ->where('item_id',      $req['product_id'])
                ->where('warehouse_id', $warehouseId)
                ->where('branch_id',    $branchId)
                ->where('batch_code',   $req['batch_code'])
                ->where('expiry',       $req['expiry'])
                ->value('balance_qty') ?? 0;

            if ($available < $req['required']) {
                $shortages[] = [
                    'product_id'   => $req['product_id'],
                    'product_name' => $req['product_name'],
                    'batch_code'   => $req['batch_code'] ?: null,
                    'available'    => (float) $available,
                    'required'     => $req['required'],
                ];
            }
        }

        return [
            'success'   => empty($shortages),
            'shortages' => $shortages,
        ];
    }
}
