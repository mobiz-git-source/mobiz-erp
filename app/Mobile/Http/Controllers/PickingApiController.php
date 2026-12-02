<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\PickList;
use App\Mobile\Models\DeliveryNote;
use Illuminate\Support\Facades\Auth;
use App\Mobile\Models\PicklistPickingDetail;
use Illuminate\Support\Facades\Validator;

class PickingApiController extends Controller
{


public function getPendingPickLists(Request $request)
{
    try {
        $storeId = $request->store_id;

        // Only recent pending picklists are returned. Older ones that were never
        // marked complete piled up (16k+ for one store) and made this call take 4s.
        // The app may send ?days=N to change the window; days=0 returns everything.
        $days = $request->has('days') ? max(0, (int) $request->days) : 7;

        $picklists = PickList::with([
            'van:id,name',
            'user:id,name',
            'picklistdetail' => function ($query) {
                $query->select(
                    'id',
                    'goods_out_id',
                    'customer_id',
                    'so_id',
                    'so_detail_id',
                    'item_id',
                    'unit',
                    'quantity',
                    'driver_id',
                    'van_id',
                    'user_id',
                    'store_id',
                    'status'
                )
                ->where('status', 1)
                ->whereNull('deleted_at') // lines replaced when the SO was edited
                ->orderBy('id', 'asc')
                ->with([
                    'customer:id,name',
                    'unitData:id,name', // ✅ fixed relationship name
                    'product:id,name,code'
                ]);
            }
        ])
        ->where('status', 1)
        ->where('picking_status', 'N')
        // ✅ (2026-10-16): only pick lists that still have lines to pick. Ones
        // whose lines are all closed/removed showed "Qty 0" with no customer.
        ->whereHas('picklistdetail', fn ($q) => $q->where('status', 1)->whereNull('pick_list_detail.deleted_at'))
        ->when($storeId, fn($q) => $q->where('store_id', $storeId))
        ->when($days > 0, fn($q) => $q->where('in_date', '>=', now()->subDays((int) ($days))->toDateString()))
        ->orderBy('id', 'desc')
        ->get([
            'id',
            'in_date',
            'in_time',
            'invoice_no',
            'sa_reference',
            'bill_mode',
            'van_id',
            'user_id',
            'store_id',
            'status',
            'picking_status',
            'created_at'
        ]);

        // ✅ (2026-10-16): the customer comes from any line that has one.
        // picked_qty keeps its old meaning (ordered total - the app may read it);
        // scanned_qty is new: what was actually scanned for the ordered products.
      $pickedByList = \DB::table('picklist_picking_detail as pp')
    ->join('pick_list_detail as pld', function ($j) {
        $j->on('pld.id', '=', 'pp.picklist_detail_id')->on('pld.item_id', '=', 'pp.product_id');
    })
    ->whereIn('pp.picklist_id', $picklists->pluck('id'))
    ->whereNull('pp.deleted_at')
    ->groupBy('pp.picklist_id')
    ->selectRaw('pp.picklist_id as picklist_id, SUM(pp.qty) as total_qty')
    ->pluck('total_qty', 'picklist_id');

        $picklists->map(function ($picklist) use ($pickedByList) {
            $withCustomer = $picklist->picklistdetail->first(fn ($d) => $d->customer);
            $picklist->customer_name = optional(optional($withCustomer)->customer)->name;
            $picklist->picked_qty = $picklist->picklistdetail->sum('quantity');
            $picklist->scanned_qty = (float) ($pickedByList[$picklist->id] ?? 0);
            return $picklist;
        });

        return response()->json([
            'status' => true,
            'message' => 'Pending PickLists fetched successfully',
            'data' => $picklists
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}




public function storePicklistPickingDetail(Request $request)
{
    try {
        // location_id is accepted as another name for warehouse_id
        if (!$request->filled('warehouse_id') && $request->filled('location_id')) {
            $request->merge(['warehouse_id' => $request->location_id]);
        }

        // Validation
        $validator = Validator::make($request->all(), [
            'picklist_id' => 'required|exists:pick_list,id',
            'picklist_detail_id' => 'required|exists:pick_list_detail,id',
            'product_id' => 'required|exists:products,id',
            'unit_id' => 'required|exists:units,id',
            'qty' => 'required|numeric|min:0.01',
            'expiry' => 'nullable|date',
            'batch' => 'nullable|string|max:100',
            // ✅ (2026-10-21): the location (warehouse) picked from - mandatory
            'warehouse_id' => 'required|integer',
        ], [
            'warehouse_id.required' => 'Select the location you are picking from.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        // ✅ (2026-10-16): the line must belong to this pick list and the
        // scanned product must be the line's product. PL16848 had 12 scans
        // of 7 other products saved against a line for product 12888, so the
        // ERP showed 0 picked and could not stock out what physically left.
        $line = \DB::table('pick_list_detail')->where('id', $request->picklist_detail_id)
            ->where('goods_out_id', $request->picklist_id)
            ->first();
        if (!$line) {
            return response()->json([
                'status' => false,
                'message' => 'This line does not belong to the selected pick list.'
            ], 422);
        }
        if ((int) $line->item_id !== (int) $request->product_id) {
            $expected = \DB::table('products')->where('id', $line->item_id)->value('name');
            $scanned  = \DB::table('products')->where('id', $request->product_id)->value('name');
            return response()->json([
                'status' => false,
                'message' => 'Wrong product scanned: ' . ($scanned ?: '#' . $request->product_id)
                    . '. This line is for ' . ($expected ?: '#' . $line->item_id) . '.'
            ], 422);
        }
        // ✅ (2026-10-16): never more than the line's quantity. Compared in the
        // product's base unit, so scans in a different unit (box vs piece) count right.
        $factor = function ($productId, $unitId) use ($line) {
            $pd = \DB::table('product_detail')->where('product_id', $productId)->where('unit', $unitId)
                ->where('store_id', $line->store_id)->first();
            return (!$pd || $pd->base_unit === 'YES') ? 1.0 : (float) ($pd->qty ?: 1);
        };
        // (2026-11-30) the quantity is entered in the unit the suggestion shows (the pick list line's unit), so it is
        // saved in that unit whatever unit the scanned barcode belongs to: one carton barcode serves CTN and PCS lines
        if ((int) $request->unit_id !== (int) $line->unit) {
            $request->merge(['unit_id' => (int) $line->unit]);
        }
        $orderedBase = (float) $line->quantity * $factor($line->item_id, $line->unit);
        $pickedBase = 0.0;
        foreach (\DB::table('picklist_picking_detail')->where('picklist_detail_id', $line->id)
                     ->whereNull('deleted_at')->get(['product_id', 'unit_id', 'qty']) as $done) {
            $pickedBase += (float) $done->qty * $factor($done->product_id, $done->unit_id);
        }
        $thisBase = (float) $request->qty * $factor($request->product_id, $request->unit_id);
        if (round($pickedBase + $thisBase, 3) > round($orderedBase, 3)) {
            $lineFactor = $factor($line->item_id, $line->unit) ?: 1;
            return response()->json([
                'status' => false,
                'message' => 'Picking more than ordered: ordered ' . (float) $line->quantity
                    . ', already picked ' . round($pickedBase / $lineFactor, 3)
                    . ', remaining ' . round(max(0, $orderedBase - $pickedBase) / $lineFactor, 3) . ' (in the order unit).'
            ], 422);
        }

        if (\App\Mobile\Models\PickList::where('id', $request->picklist_id)->value('picking_status') === 'Y') {
            return response()->json([
                'status' => false,
                'message' => 'Picking for this pick list is already complete.'
            ], 422);
        }

        // The scanner app sends expiry as dd-mm-yyyy (e.g. 10-10-2027) but the
        // column is a DATE, so MySQL rejected it (SQLSTATE 22007 / 1292). Accept the
        // formats the app is known to send and store a proper Y-m-d value.
        $expiry = null;
        if ($request->filled('expiry')) {
            $expiry = $this->normalizeExpiry($request->expiry);
            if ($expiry === null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid expiry date: ' . $request->expiry . '. Use dd-mm-yyyy or yyyy-mm-dd.'
                ], 422);
            }
        }

        // ✅ (2026-10-21): picking location. Must be a warehouse of the pick
        // list's store; the stock check below is done in that location and
        // the invoice later stocks out from it.
        $warehouseId = (int) $request->warehouse_id;
        $wh = $this->pickWarehouses($line->store_id)->where('id', $warehouseId)->first(['id', 'name', 'store_id']);
        if (!$wh) {
            return response()->json([
                'status' => false,
                'message' => 'Location #' . $warehouseId . ' is not a picking location of this store.'
            ], 422);
        }

        // ✅ (2026-10-19): only stock that is there can be picked. The scanned
        // batch + expiry must have enough balance (warehouse stock, base units)
        // for this scan plus what this pick list already picked of it. Without
        // a batch the product's total stock is checked. The invoice later stocks
        // out exactly the picked batch, so a batch that is not in stock would
        // block the invoice anyway - this stops it at the scanner.
        $stockErr = $this->pickStockError($line, $request, $expiry, $thisBase, $factor, $warehouseId);
        if ($stockErr !== null) {
            return response()->json(['status' => false, 'message' => $stockErr], 422);
        }

        // Insert into picklist_picking_detail
        $pickingDetail = PicklistPickingDetail::create([
            'picklist_id' => $request->picklist_id,
            'picklist_detail_id' => $request->picklist_detail_id,
            'product_id' => $request->product_id,
            'unit_id' => $request->unit_id,
            'qty' => $request->qty,
            'expiry' => $expiry,
            'batch' => $request->batch,
            'user_id' => $request->user_id,
            'store_id' => $request->store_id,
        ]);
        $pickingDetail->forceFill(['warehouse_id' => $warehouseId])->save();

        return response()->json([
            'status' => true,
            'message' => 'Picklist picking detail stored successfully',
            'data' => $pickingDetail
        ], 201);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 500);
    }

}

/**
 * Null when the scan is covered by stock, else the message for the picker.
 * Stock = warehouse_stock_transactions (converted_in_qty - converted_out_qty,
 * base units) of the line's store; the sales order's warehouse when it has one.
 */
private function pickStockError($line, Request $request, ?string $expiry, float $thisBase, callable $factor, ?int $pickWarehouseId = null): ?string
{
    $table = 'warehouse_stock_transactions';
    $batch = trim((string) $request->batch) !== '' ? trim((string) $request->batch) : null;

    // ✅ (2026-10-21): the picking location when the app sends one, else the
    // sales order's warehouse, else the whole store (older app versions)
    $warehouseId = $pickWarehouseId;
    if (!$warehouseId && $line->so_id && \Illuminate\Support\Facades\Schema::hasColumn('goods_out_order', 'warehouse_id')) {
        $warehouseId = (int) \DB::table('goods_out_order')->where('id', $line->so_id)->value('warehouse_id') ?: null;
    }
    $whName = $warehouseId ? (\DB::table('warehouse')->where('id', $warehouseId)->value('name') ?: ('#' . $warehouseId)) : null;

    $base = function () use ($table, $line, $warehouseId) {
        $q = \DB::table($table)->where('item_id', $line->item_id)->where('store_id', $line->store_id);
        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) {
            $q->whereNull('deleted_at');
        }
        if ($warehouseId) {
            $q->where('warehouse_id', $warehouseId);
        }
        return $q;
    };

    $q = $base();
    if ($batch !== null) {
        $q->where('batch_code', $batch);
    }
    if ($expiry !== null) {
        $q->whereDate('expiry', $expiry);
    }
    $available = round((float) $q->sum(\DB::raw('converted_in_qty - converted_out_qty')), 3);

    // ✅ reserved: picked of the same product/batch/expiry on ANY pick list of
    // the store that is not stocked out yet (its delivery note is not
    // invoiced). Once invoiced, the stock-out is already in the balance above;
    // a cancelled invoice resets the DN, so its picks reserve again.
    $S = \Illuminate\Support\Facades\Schema::class;
    $pq = \DB::table('picklist_picking_detail as pp')
        ->join('pick_list_detail as pld', function ($j) {
            $j->on('pld.id', '=', 'pp.picklist_detail_id')->on('pld.item_id', '=', 'pp.product_id');
        })
        ->join('pick_list as pl', 'pl.id', '=', 'pld.goods_out_id')
        ->where('pp.product_id', $line->item_id)
        ->where('pl.store_id', $line->store_id)
        ->where('pl.status', 1)
        ->where('pld.status', 1)
        ->whereNull('pp.deleted_at')
        ->whereNull('pld.deleted_at')
        ->whereNotExists(function ($q) use ($S) {
            $q->select(\DB::raw(1))->from('delivery_note as dn')
              ->whereColumn('dn.picklist_id', 'pld.goods_out_id')
              ->whereColumn('dn.so_id', 'pld.so_id')
              ->where('dn.invoice_id', '>', 0);
            if ($S::hasColumn('delivery_note', 'deleted_at')) {
                $q->whereNull('dn.deleted_at');
            }
        });
    if ($S::hasColumn('pick_list', 'deleted_at')) {
        $pq->whereNull('pl.deleted_at');
    }
    if ($warehouseId && $this->pickHasWarehouse()) {
        // picks from this location; older picks without a location count too
        $pq->where(function ($w) use ($warehouseId) {
            $w->where('pp.warehouse_id', $warehouseId)->orWhereNull('pp.warehouse_id');
        });
    } elseif ($warehouseId) {
        // only pick lists for orders of the same warehouse (orders without one count too)
        $pq->leftJoin('goods_out_order as so', 'so.id', '=', 'pld.so_id')
           ->where(function ($w) use ($warehouseId) {
               $w->where('so.warehouse_id', $warehouseId)->orWhereNull('so.warehouse_id')->orWhere('so.warehouse_id', 0);
           });
    }
    if ($batch !== null) {
        $pq->where('pp.batch', $batch);
    }
    if ($expiry !== null) {
        $pq->whereDate('pp.expiry', $expiry);
    }
    $alreadyBase = 0.0;
    $byList = [];
    foreach ($pq->get(['pl.invoice_no', 'pp.product_id', 'pp.unit_id', 'pp.qty']) as $p) {
        $b = (float) $p->qty * $factor($p->product_id, $p->unit_id);
        $alreadyBase += $b;
        $byList[$p->invoice_no] = ($byList[$p->invoice_no] ?? 0) + $b;
    }

    if (round($alreadyBase + $thisBase, 3) <= $available + 0.0005) {
        return null;
    }

    $unitFactor = $factor($line->item_id, $request->unit_id) ?: 1;
    $product = \DB::table('products')->where('id', $line->item_id)->value('name') ?: ('#' . $line->item_id);
    $what = $batch !== null || $expiry !== null
        ? 'batch ' . ($batch ?? '-') . ($expiry ? ' (exp ' . date('d-m-Y', strtotime($expiry)) . ')' : '')
        : 'this product';
    $msg = 'Not in stock: ' . $product . ', ' . $what . ($whName ? ' in ' . $whName : '') . ' has '
        . round(max(0, $available - $alreadyBase) / $unitFactor, 3) . ' left'
        . ($alreadyBase > 0 ? ' (after ' . round($alreadyBase / $unitFactor, 3) . ' already picked, not yet invoiced: '
            . collect($byList)->map(fn ($q, $pl) => $pl . ' = ' . round($q / $unitFactor, 3))->implode(', ') . ')' : '')
        . ', scanned ' . (float) $request->qty . '.';

    // tell the picker where the stock is: every location of the store
    $aq = \DB::table($table . ' as t')
        ->join('warehouse as w', 'w.id', '=', 't.warehouse_id')
        ->where('w.location', 'Store')->where('w.type', 'Normal')
        ->where('t.item_id', $line->item_id)->where('t.store_id', $line->store_id);
    if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'deleted_at')) {
        $aq->whereNull('t.deleted_at');
    }
    $avail = $aq->select('w.name as wh', 't.batch_code', 't.expiry', \DB::raw('SUM(t.converted_in_qty - t.converted_out_qty) as bal'))
        ->groupBy('w.name', 't.batch_code', 't.expiry')->having('bal', '>', 0.0005)
        ->orderByRaw('t.expiry IS NULL')->orderBy('t.expiry')->limit(6)->get();
    if ($avail->isNotEmpty()) {
        $msg .= ' In stock (before reservations): ' . $avail->map(fn ($r) => ($r->wh ? $r->wh . ': ' : '')
            . ($r->batch_code ?: 'no batch')
            . ($r->expiry ? ' exp ' . date('d-m-Y', strtotime($r->expiry)) : '')
            . ' = ' . round((float) $r->bal / $unitFactor, 3))->implode('; ') . '.';
    } else {
        $msg .= ' There is no stock of this product.';
    }
    return $msg;
}

/** ✅ (2026-10-21): picklist_picking_detail.warehouse_id exists */
private function pickHasWarehouse(): bool
{
    static $has = null;
    return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('picklist_picking_detail', 'warehouse_id');
}

/** ✅ (2026-10-21): picking locations of a store - location 'Store', type 'Normal' */
private function pickWarehouses($storeId)
{
    return \DB::table('warehouse')
        ->where('store_id', $storeId)
        ->where('location', 'Store')
        ->where('type', 'Normal');
}

/**
 * ✅ (2026-10-21): picking locations.
 *  - without product_id: the store's picking locations (id, name)
 *  - with product_id: stock per location, batch and expiry (base units, and
 *    in unit_id when sent) - only picking locations
 * GET pick-locations?store_id=&product_id=(optional)&unit_id=(optional)
 */
public function getPickLocations(Request $request)
{
    $validator = Validator::make($request->all(), [
        'store_id'   => 'required|integer',
        'product_id' => 'nullable|integer',
        'unit_id'    => 'nullable|integer',
    ]);
    if ($validator->fails()) {
        return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
    }
    if (!$request->filled('product_id')) {
        $list = $this->pickWarehouses($request->store_id)->orderBy('name')->get(['id', 'name']);
        return response()->json(['status' => true, 'message' => 'Pick locations fetched successfully', 'data' => $list]);
    }
    $factor = 1.0;
    if ($request->filled('unit_id')) {
        $pd = \DB::table('product_detail')->where('product_id', $request->product_id)
            ->where('unit', $request->unit_id)->where('store_id', $request->store_id)->first();
        $factor = (!$pd || $pd->base_unit === 'YES') ? 1.0 : (float) ($pd->qty ?: 1);
    }
    $q = \DB::table('warehouse_stock_transactions as t')
        ->join('warehouse as w', 'w.id', '=', 't.warehouse_id')
        ->where('t.store_id', $request->store_id)
        ->where('t.item_id', $request->product_id)
        ->where('w.location', 'Store')
        ->where('w.type', 'Normal');
    if (\Illuminate\Support\Facades\Schema::hasColumn('warehouse_stock_transactions', 'deleted_at')) {
        $q->whereNull('t.deleted_at');
    }
    $rows = $q->select('t.warehouse_id', 'w.name as warehouse', 't.batch_code', 't.expiry',
                       \DB::raw('SUM(t.converted_in_qty - t.converted_out_qty) as balance'))
        ->groupBy('t.warehouse_id', 'w.name', 't.batch_code', 't.expiry')
        ->having('balance', '>', 0.0005)
        ->orderBy('w.name')->orderByRaw('t.expiry IS NULL')->orderBy('t.expiry')
        ->get()
        ->map(fn ($r) => [
            'warehouse_id' => (int) $r->warehouse_id,
            'warehouse'    => $r->warehouse,
            'batch'        => $r->batch_code ?: null,
            'expiry'       => $r->expiry ? substr((string) $r->expiry, 0, 10) : null,
            'base_qty'     => round((float) $r->balance, 3),
            'qty'          => round((float) $r->balance / ($factor ?: 1), 3),
        ])->values();

    return response()->json(['status' => true, 'message' => 'Pick locations fetched successfully', 'data' => $rows]);
}

/**
 * Converts an expiry date sent by the app to Y-m-d, or null if it is not a
 * recognised date. Dashes/slashes with the day first are the app's format
 * (dd-mm-yyyy); ISO yyyy-mm-dd is also accepted. Strict parsing: a value that
 * only matches after "overflow" (e.g. 31-02-2027) is rejected.
 */
private function normalizeExpiry($value): ?string
{
    $value = trim((string) $value);
    foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'd-M-Y', 'd-M-y', 'd.m.Y'] as $format) {
        $date = \DateTime::createFromFormat('!' . $format, $value);
        $errors = \DateTime::getLastErrors();
        if ($date && (!$errors || ($errors['warning_count'] == 0 && $errors['error_count'] == 0))) {
            return $date->format('Y-m-d');
        }
    }
    return null;
}

public function getPicklistPickingDetails(Request $request)
{
    try {
        $storeId = $request->query('store_id');
        $picklistId = $request->query('picklist_id');

        // Start query with eager loading - include 'unit' relationship
        $query = PicklistPickingDetail::with(['product', 'unit']);

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        if ($picklistId) {
            $query->where('picklist_id', $picklistId);
        }

        $cols = ['id', 'picklist_id', 'picklist_detail_id', 'product_id', 'unit_id',
                 'qty', 'expiry', 'batch', 'user_id', 'store_id'];
        if ($this->pickHasWarehouse()) {
            $cols[] = 'warehouse_id';   // ✅ (2026-10-21) picking location
        }
        $pickingDetails = $query->orderBy('id', 'desc')->get($cols);
        if ($this->pickHasWarehouse()) {
            $names = \DB::table('warehouse')->whereIn('id', $pickingDetails->pluck('warehouse_id')->filter()->unique())->pluck('name', 'id');
            $pickingDetails->each(fn ($d) => $d->setAttribute('warehouse_name', $names[$d->warehouse_id] ?? null));
        }

        return response()->json([
            'status' => true,
            'message' => 'Picklist picking details fetched successfully',
            'data' => $pickingDetails
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}


public function completePicklist(Request $request)
{
    try {
        // Accept either 'picklist_id' or 'id' from request
        $picklistId = $request->picklist_id ?? $request->id;

        // Validation
        $validator = Validator::make(['picklist_id' => $picklistId], [
            'picklist_id' => 'required|exists:pick_list,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Find the picklist record
        $picklist = PickList::find($picklistId);

        if (!$picklist) {
            return response()->json([
                'status' => false,
                'message' => 'Picklist not found.',
            ], 404);
        }

        // Update picking_status to 'Y'
        $picklist->picking_status = 'Y';
        $picklist->save();

        return response()->json([
            'status' => true,
            'message' => 'Picklist marked as complete successfully.',
            'data' => $picklist,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

public function getPicklistSuggestions(Request $request, $picklist_id = null)
{
    $picklistId   = $picklist_id ?? $request->input('picklist_id');
    $fromDetailId = $request->input('from_detail_id');

    if (!$picklistId) {
        return response()->json(['status' => false, 'message' => 'picklist_id is required'], 422);
    }

    $picklist = PickList::with([
            'picklistdetail' => fn ($q) => $q->where('status', 1)->whereNull('deleted_at'),
            'picklistdetail.product',
            'picklistdetail.unitData',
        ])
        ->find($picklistId);

    if (!$picklist) {
        return response()->json(['status' => false, 'message' => 'Picklist not found'], 404);
    }

    $allDetails = $picklist->picklistdetail;

    // ✅ Filter FIRST: drop zero-qty lines. Everything below is based on this list.
    $validDetails = $allDetails
        ->filter(fn ($d) => (float) $d->quantity > 0)
        ->values();

    $totalDetails = $validDetails->count();

    // Optional slice for from_detail_id (applies to the filtered list)
    $details = $validDetails;
    if ($fromDetailId) {
        $pos = $details->search(fn ($d) => $d->id == $fromDetailId);
        if ($pos !== false) {
            $details = $details->slice($pos + 1)->values();
        }
    }

    $factor = function ($productId, $unitId, $storeId) {
        $pd = \DB::table('product_detail')
            ->where('product_id', $productId)
            ->where('unit', $unitId)
            ->where('store_id', $storeId)
            ->first();
        return (!$pd || $pd->base_unit === 'YES') ? 1.0 : (float) ($pd->qty ?: 1);
    };

    $scans = \DB::table('picklist_picking_detail')
        ->whereIn('picklist_detail_id', $allDetails->pluck('id'))
        ->whereNull('deleted_at')
        ->get(['picklist_detail_id', 'product_id', 'unit_id', 'qty'])
        ->groupBy('picklist_detail_id');

    $pickedOf = function ($d) use ($scans, $factor) {
        $base = 0.0;
        foreach ($scans->get($d->id, collect()) as $sc) {
            if ((int) $sc->product_id === (int) $d->item_id) {
                $base += (float) $sc->qty * $factor($sc->product_id, $sc->unit_id, $d->store_id);
            }
        }
        return round($base / ($factor($d->item_id, $d->unit, $d->store_id) ?: 1), 3);
    };

    $items = $details->map(function ($d) use ($validDetails, $pickedOf, $picklist, $totalDetails) {
        $done = $pickedOf($d);

        // ✅ Position inside the FILTERED list, not the raw list
        $idx      = $validDetails->search(fn ($x) => $x->id == $d->id);
        $position = $idx === false ? null : $idx + 1;

        return [
            'picklist_detail_id' => $d->id,
            'picklist_no'        => $picklist->invoice_no,
            'picklist_id'        => $d->goods_out_id,
            'product_id'         => $d->item_id,
            'product_name'       => optional($d->product)->name,
            'product_code'       => optional($d->product)->code,
            'supply_type'        => optional($d->product)->supply_type,
            'unit_id'            => $d->unit,
            'unit_name'          => optional($d->unitData)->name,
            'picked_qty'         => (float) $d->quantity,
            'qty'                => round((float) $d->quantity, 3),
            'picked'             => $done,
            'balance_qty'        => round(max(0, (float) $d->quantity - $done), 3),

            'total_details'      => $totalDetails,
            'position'           => $position,
            'position_label'     => $position ? ($position . ' / ' . $totalDetails) : null,
        ];
    })->values();

    return response()->json([
        'status'  => true,
        'message' => 'Picklist items',
        'data'    => $items,
    ], 200);
}


    public function deletePicklistPickingDetail(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:picklist_picking_detail,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $detail = PicklistPickingDetail::whereNull('deleted_at')->find($request->id);

        if (!$detail) {
            return response()->json([
                'status'  => false,
                'message' => 'Picking detail not found or already deleted.',
            ], 404);
        }

        // ✅ Block when picking for the pick list is already marked complete.
        $picklist = PickList::find($detail->picklist_id);
        if ($picklist && $picklist->picking_status === 'Y') {
            return response()->json([
                'status'  => false,
                'message' => 'Cannot delete: picking for this pick list is already complete.',
            ], 422);
        }

        // ✅ Block when the pick list has already been invoiced (stock already
        // stocked out). Deleting a scan after invoicing would make the ERP
        // stock-out disagree with what was scanned.
        $line = \DB::table('pick_list_detail')->where('id', $detail->picklist_detail_id)->first();
        if ($line) {
            $invoiced = \DB::table('delivery_note')
                ->where('picklist_id', $detail->picklist_id)
                ->where('so_id', $line->so_id)
                ->where('invoice_id', '>', 0)
                ->when(
                    \Illuminate\Support\Facades\Schema::hasColumn('delivery_note', 'deleted_at'),
                    fn ($q) => $q->whereNull('deleted_at')
                )
                ->exists();

            if ($invoiced) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Cannot delete: this pick list has already been invoiced.',
                ], 422);
            }
        }

        // Soft delete (the model uses SoftDeletes). Fallback to a direct update
        // just in case the model does not use the trait.
        if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($detail))) {
            $detail->delete();
        } else {
            \DB::table('picklist_picking_detail')
                ->where('id', $detail->id)
                ->update(['deleted_at' => now()]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Picking detail deleted successfully.',
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

}
