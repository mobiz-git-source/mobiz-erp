<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\StockTransaction;
use App\Models\VanStockRequest;
use App\Models\VanStockRequestDetail;
use App\Models\Warehouse;
use App\Models\WarehouseStockTransaction;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Van load confirm -- the approved van request goes into the van -- shared by the mobile app
 * (vanrequest.confirm) and the ERP (Product Transfer > confirm). Before, the two did it differently:
 * the ERP wrote the van line in the base unit with the requested-unit quantity, took the warehouse out without
 * batches or a stock check, and ignored the company's inventory setting.
 *
 * One rule now (the app's, which was the corrected one):
 *   - only an approved request (status 2) loads; one already loaded (status 3) is returned as it is;
 *   - the van ledger (stock_transactions, type van_stock_request) gets each line in its own unit, with the
 *     base-unit quantity in converted_in_qty;
 *   - companies that keep inventory in the ERP (store_settings.inventory_required = Yes): the same quantity leaves
 *     the request's warehouse at the same moment (warehouse_stock_transactions), the batch chosen on the line
 *     first, then the oldest batches; nothing is saved when the warehouse does not hold enough;
 *   - safe to run again: lines already written are not written twice.
 * Call inside a DB transaction; claim the two group numbers before it opens (SystemCounter keeps its lock
 * until the outer commit).
 */
class VanLoad
{
    public static function confirm(int $requestId, ?int $storeId, int $groupNo, int $whGroupNo): VanStockRequest
    {
        $q = VanStockRequest::where('id', $requestId)->lockForUpdate();
        if ($storeId) $q->where('store_id', $storeId);
        $master = $q->first();
        if (!$master) {
            throw new \Exception("Van stock request not found: {$requestId}");
        }
        if (!$master->store_id) {
            throw new \Exception("store_id is empty on van stock request {$master->invoice_no} (id {$master->id}).");
        }
        if ((int) $master->status === 3) {
            return $master;   // already loaded
        }
        if ((int) $master->status !== 2) {
            throw new \Exception("Van request {$master->invoice_no} is not approved yet (status {$master->status}). It can be loaded after it is approved.");
        }
        $sid = (int) $master->store_id;

        $master->status = 3;
        $master->save();
        VanStockRequestDetail::where('van_request_id', $master->id)->update(['status' => 3]);
        $lines = VanStockRequestDetail::where('van_request_id', $master->id)->orderBy('id')->get();
        if ($lines->isEmpty()) {
            throw new \Exception("Van request {$master->invoice_no} has no lines.");
        }

        $inventoryOn = strtolower((string) DB::table('store_settings')->where('store_id', $sid)->value('inventory_required')) === 'yes';
        $warehouse = null;
        if ($inventoryOn) {
            $warehouse = ($master->warehouse_id ? Warehouse::where('store_id', $sid)->find($master->warehouse_id) : null)
                ?? Warehouse::where('type', 'Normal')->where('store_id', $sid)->where('is_default', 'Yes')->first()
                ?? Warehouse::where('type', 'Normal')->where('store_id', $sid)->first();
            if (!$warehouse) {
                throw new \Exception('No warehouse for this company: create a Normal warehouse (default Yes).');
            }
        }

        // lines already written (a re-run): counted per item+unit / item, so two lines of the same item both load
        $doneVan = StockTransaction::where('transaction_type', 'van_stock_request')->where('transaction_id', $master->id)->where('store_id', $sid)
            ->selectRaw('item_id, unit, count(*) as cnt')->groupBy('item_id', 'unit')->get()
            ->mapWithKeys(fn ($r) => [$r->item_id . '_' . $r->unit => (int) $r->cnt]);
        // the warehouse side was already taken out for this request (older ERP confirm): not again
        $whDone = WarehouseStockTransaction::where('transaction_type', 'van_stock_request')->where('transaction_id', $master->id)->where('store_id', $sid)->exists();
        $seenVan = [];
        $now = now();

        foreach ($lines as $d) {
            $qty = (float) $d->approved_quantity;
            if ($qty <= 0) continue;
            if (!$d->unit) {
                throw new \Exception("Unit missing on van request line {$d->id} (item {$d->item_id}).");
            }
            $pd = self::unitRow($d->item_id, $d->unit, $sid);
            if (!$pd) {
                throw new \Exception('Unit ' . $d->unit . ' is not set up for ' . (Product::where('id', $d->item_id)->value('name') ?? 'item ' . $d->item_id) . '.');
            }
            $factor = $pd->base_unit === 'YES' ? 1.0 : (float) ($pd->qty ?: 1);
            $baseQty = round($qty * $factor, 6);

            $k = $d->item_id . '_' . $d->unit;
            $seenVan[$k] = ($seenVan[$k] ?? 0) + 1;
            if ($seenVan[$k] <= ($doneVan[$k] ?? 0)) continue;   // written on an earlier run

            $t = new StockTransaction;
            $t->in_date = $now->toDateString();
            $t->in_time = $now->format('H:i:s');
            $t->group_no = $groupNo;
            $t->item_id = $d->item_id;
            $t->unit = $d->unit;                 // the line's own unit
            $t->in_qty = $qty;
            $t->out_qty = 0;
            $t->converted_in_qty = $baseQty;     // base unit
            $t->converted_out_qty = 0;
            $t->invoice_number = $master->invoice_no;
            $t->transaction_id = $master->id;
            $t->transaction_type = 'van_stock_request';
            $t->description = 'Van Stock Request No:' . $master->invoice_no;
            $t->user_id = $master->user_id;
            $t->van_id = $master->van_id;
            $t->store_id = $sid;
            $t->save();

            if (!$warehouse || $whDone) continue;
            $product = Product::find($d->item_id);
            if (!$product || in_array($product->product_type, ['Service', 'Asset'], true)) continue;   // not stocked
            self::takeFromWarehouse($master, $d, $product, $warehouse, $factor, $baseQty, $whGroupNo, $now);
        }

        return $master->fresh();
    }

    private static function unitRow($itemId, $unitId, int $storeId)
    {
        return ProductDetail::where('product_id', $itemId)->where('unit', $unitId)->where('store_id', $storeId)->whereNull('deleted_at')->first()
            ?? ProductDetail::where('product_id', $itemId)->where('unit', $unitId)->first();
    }

    /** out of the warehouse: the line's batch first (if one was chosen), then the oldest batches */
    private static function takeFromWarehouse($master, $d, $product, $warehouse, float $factor, float $need, int $groupNo, $now): void
    {
        $batches = WarehouseStockTransaction::where('item_id', $d->item_id)
            ->where('warehouse_id', $warehouse->id)
            ->where('store_id', $master->store_id)
            ->select(
                DB::raw('MIN(batch_code) as batch_code'),
                DB::raw('MIN(expiry) as expiry'),
                DB::raw('SUM(converted_in_qty - converted_out_qty) as balance'),
                DB::raw('MIN(in_date) as first_in'),
                DB::raw('MIN(id) as first_id')
            )
            ->groupBy(DB::raw("COALESCE(batch_code, '')"), DB::raw("COALESCE(expiry, '1900-01-01')"))
            ->having('balance', '>', 0.001)
            ->orderBy('first_in')->orderBy('first_id')
            ->get();
        $chosen = trim((string) ($d->batch_code ?? ''));
        if ($chosen !== '') {
            $batches = $batches->sortBy(fn ($b) => (string) $b->batch_code === $chosen ? 0 : 1)->values();
        }
        $have = (float) $batches->sum('balance');
        if ($have + 0.0005 < $need) {
            throw new \Exception("Not enough {$product->name} in {$warehouse->name}: needs " . round($need, 3) . ', has ' . round($have, 3) . ' (base unit). Load not confirmed.');
        }
        foreach ($batches as $b) {
            if ($need <= 0.0005) break;
            $take = round(min($need, (float) $b->balance), 3);
            if ($take < 0.0005) continue;
            $w = new WarehouseStockTransaction;
            $w->in_date = $now->toDateString();
            $w->in_time = $now->format('H:i:s');
            $w->group_no = $groupNo;
            $w->item_id = $d->item_id;
            $w->unit = $d->unit;
            $w->in_qty = 0;
            $w->out_qty = round($take / $factor, 3);   // in the line's unit
            $w->converted_in_qty = 0;
            $w->converted_out_qty = $take;             // base unit
            $w->invoice_number = $master->invoice_no;
            $w->transaction_id = $master->id;
            $w->transaction_type = 'van_stock_request';
            $w->description = 'Van Stock Request No:' . $master->invoice_no;
            $w->batch_code = $b->batch_code ?: null;
            $w->expiry = ($b->expiry && $b->expiry !== '1900-01-01') ? $b->expiry : null;
            $w->user_id = $master->user_id;
            $w->warehouse_id = $warehouse->id;
            $w->store_id = $master->store_id;
            $w->save();
            $need = round($need - $take, 3);
        }
    }
    /**
     * (2026-11-18) Cancel a van request.
     *   pending (1) / approved, not loaded (2): nothing has moved (approval only picks the warehouse) -> cancelled.
     *   loaded (3): the goods go back -- out of the van, into the warehouse they came from (same batches), as
     *   long as the van still holds them all; otherwise refused (offload what is left instead).
     * Call inside a DB transaction; claim the two group numbers before it opens.
     */
    public static function cancel(int $requestId, int $storeId, string $reason, int $groupNo, int $whGroupNo, ?int $userId = null): VanStockRequest
    {
        $m = VanStockRequest::where('store_id', $storeId)->where('id', $requestId)->lockForUpdate()->first();
        if (!$m) throw new \Exception("Van request not found: {$requestId}");
        $st = (int) $m->status;
        if ($st === 0) throw new \Exception("Van request {$m->invoice_no} is already cancelled.");
        if (!in_array($st, [1, 2, 3], true)) throw new \Exception("Van request {$m->invoice_no} cannot be cancelled (status {$st}).");
        $now = now();
        $desc = 'Cancelled Van Stock Request No:' . $m->invoice_no . ' - ' . $reason;

        if ($st === 3) {
            // what this request put into the van, net of anything already reversed
            $vanRows = StockTransaction::where('store_id', $storeId)->where('transaction_type', 'van_stock_request')->where('transaction_id', $m->id)->get();
            $net = [];
            foreach ($vanRows as $r) {
                $k = $r->item_id . '|' . $r->unit;
                $net[$k] ??= ['item' => $r->item_id, 'unit' => $r->unit, 'qty' => 0.0, 'base' => 0.0];
                $net[$k]['qty'] += (float) $r->in_qty - (float) $r->out_qty;
                $net[$k]['base'] += (float) $r->converted_in_qty - (float) $r->converted_out_qty;
            }
            // the van must still hold them (base units, per item)
            $needBase = [];
            foreach ($net as $n) if ($n['base'] > 0.0005) $needBase[$n['item']] = ($needBase[$n['item']] ?? 0) + $n['base'];
            $short = [];
            foreach ($needBase as $itemId => $q) {
                $have = (float) StockTransaction::where('store_id', $storeId)->where('van_id', $m->van_id)->where('item_id', $itemId)
                    ->selectRaw('COALESCE(SUM(converted_in_qty - converted_out_qty), 0) AS b')->value('b');
                if ($have + 0.0005 < $q) $short[] = (Product::where('id', $itemId)->value('name') ?? '#' . $itemId) . ' (loaded ' . round($q, 3) . ', van has ' . round($have, 3) . ')';
            }
            if ($short) {
                throw new \Exception("Van request {$m->invoice_no} cannot be cancelled: the van no longer holds all of it -- " . implode('; ', $short)
                    . '. Offload what is left with a van offload request instead.');
            }
            foreach ($net as $n) {
                if ($n['base'] <= 0.0005) continue;
                $t = new StockTransaction;
                $t->in_date = $now->toDateString(); $t->in_time = $now->format('H:i:s'); $t->group_no = $groupNo;
                $t->item_id = $n['item']; $t->unit = $n['unit'];
                $t->in_qty = 0; $t->out_qty = round($n['qty'], 3);
                $t->converted_in_qty = 0; $t->converted_out_qty = round($n['base'], 6);
                $t->invoice_number = $m->invoice_no; $t->transaction_id = $m->id; $t->transaction_type = 'van_stock_request';
                $t->description = $desc; $t->user_id = $userId ?? $m->user_id; $t->van_id = $m->van_id; $t->store_id = $storeId;
                $t->save();
            }
            // back into the warehouse rows it came out of (same warehouse, unit, batch, expiry)
            $whNet = [];
            foreach (WarehouseStockTransaction::where('store_id', $storeId)->where('transaction_type', 'van_stock_request')->where('transaction_id', $m->id)->get() as $r) {
                $k = implode('|', [$r->warehouse_id, $r->item_id, $r->unit, $r->batch_code ?? '', $r->expiry ?? '']);
                $whNet[$k] ??= ['r' => $r, 'qty' => 0.0, 'base' => 0.0];
                $whNet[$k]['qty'] += (float) $r->out_qty - (float) $r->in_qty;
                $whNet[$k]['base'] += (float) $r->converted_out_qty - (float) $r->converted_in_qty;
            }
            foreach ($whNet as $n) {
                if ($n['base'] <= 0.0005) continue;
                $r = $n['r'];
                $w = new WarehouseStockTransaction;
                $w->in_date = $now->toDateString(); $w->in_time = $now->format('H:i:s'); $w->group_no = $whGroupNo;
                $w->item_id = $r->item_id; $w->unit = $r->unit;
                $w->in_qty = round($n['qty'], 3); $w->out_qty = 0;
                $w->converted_in_qty = round($n['base'], 6); $w->converted_out_qty = 0;
                $w->invoice_number = $m->invoice_no; $w->transaction_id = $m->id; $w->transaction_type = 'van_stock_request';
                $w->description = $desc; $w->batch_code = $r->batch_code; $w->expiry = $r->expiry;
                $w->user_id = $userId ?? $m->user_id; $w->warehouse_id = $r->warehouse_id; $w->store_id = $storeId;
                $w->save();
            }
        }

        $m->status = 0;
        $m->save();
        VanStockRequestDetail::where('van_request_id', $m->id)->update(['status' => 0]);
        return $m->fresh();
    }
}
