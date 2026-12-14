<?php

namespace App\Mobile\Http\Controllers;


use App\Http\Controllers\Controller;
use App\Mobile\Models\ProductionOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Mobile\Models\ProductionOrderDetail;
use App\Mobile\Models\ProductionOrderByProductDetail;
use App\Mobile\Models\Product;
use App\Mobile\Models\Unit;
use App\Mobile\Models\ApiInvoiceNumber;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\BomDetail;
use App\Mobile\Models\Bom;
use App\Mobile\Models\ByProductDetail;
use App\Mobile\Models\WorkCenter;
use App\Mobile\Models\Warehouse;

class ProductionOrderApiController extends Controller
{


public function productionOrders(Request $request)
{
    $storeId = $request->input('store_id'); 
    $id = $request->input('id'); 

    if (!$storeId) {
        return response()->json([
            'status' => false,
            'message' => 'store_id parameter is required'
        ], 400);
    }

    $query = ProductionOrder::with([
        'product:id,name',
        'detail.product:id,name',
        'detail.units:id,name',
        'bydetail.product:id,name',
        'bydetail.units:id,name',
        'shift:id,name',
        'warehouse:id,name'
    ])->where('store_id', $storeId);

    // If 'id' is passed, fetch single record
    if ($id) {
        $data = $query->find($id);

        if (!$data) {
            return response()->json([
                'status' => false,
                'message' => 'Production Order not found for this store'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }

    // The list used to return EVERY production order the store ever created, each with
    // six nested relations (took 18s for store 16). Now it returns:
    //   - orders from the last 30 days, PLUS
    //   - any older order that is still open: not manually closed (close_status 0)
    //     AND not fully produced yet (quantity > produced_qty),
    // so nothing that still needs producing disappears from the app.
    // The app may send ?days=N to change the window; days=0 returns everything as before.
    // Single-order fetch (?id=) above is unchanged.
    $days = $request->has('days') ? max(0, (int) $request->input('days')) : 30;
    if ($days > 0) {
        $sinceDate = now()->subDays((int) ($days))->toDateString();
        $query->where(function ($q) use ($sinceDate) {
            $q->where('in_date', '>=', $sinceDate)
              ->orWhere(function ($open) {
                  $open->where(function ($c) {
                          $c->where('close_status', 0)->orWhereNull('close_status');
                      })
                      ->whereColumn('quantity', '>', 'produced_qty');
              });
        });
    }

    // Return records in ID DESC
    $data = $query->orderBy('id', 'desc')->get();

    return response()->json([
        'status' => true,
        'count' => $data->count(),
        'data' => $data
    ]);
}


public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'product_id' => 'required|integer',
        'unit' => 'required|integer',
        'quantity' => 'required|numeric|min:0.01',
        'production_store' => 'required|integer',
        'store_id' => 'required|integer',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status' => false,
            'errors' => $validator->errors(),
        ], 422);
    }

    try {
        DB::beginTransaction();

        $storeId = $request->store_id;
        $userId  = $request->user_id;

        // 👉 GET AUTO INVOICE NUMBER HERE
        $invoice_no = ApiInvoiceNumber::ReturnInvoice('production_order', $storeId);

        // (2026-12-14) made in a packing unit of the product
        if ($e = \App\Http\Controllers\MobizErpController::productionOrderUnitProblem((int) $request->product_id, (int) $request->unit, (int) $storeId)) {
            return response()->json(['status' => false, 'message' => $e], 422);
        }

        // Fetch BOM (2026-12-14: the one in the order's unit first)
        $bom = Bom::with(['detail', 'bydetail'])
            ->where('store_id', $storeId)
            ->where('product_id', $request->product_id)
            ->orderByRaw('unit = ? DESC', [(int) $request->unit])
            ->orderBy('id')
            ->first();

        if (!$bom) {
            return response()->json([
                'status' => false,
                'message' => 'No BOM found for this product in this store'
            ], 400);
        }

        // Create production order
        $order = new ProductionOrder();
        $order->in_date = now()->toDateString();
        $order->in_time = now()->format('H:i:s');
        $order->invoice_no = $invoice_no;   // ✔ Auto-generated
        $order->product_id = $request->product_id;
        $order->unit = $request->unit;
        $order->quantity = $request->quantity;
        $order->no_of_labourse = $request->no_of_labourse ?? 0;
        $order->shift_hours = $request->shift_hours ?? 0;
        $order->labor_hour_cost = $request->labor_hour_cost ?? 0;
        $order->labor_cost = $request->labor_cost ?? 0;
        $order->shift_id = $request->shift_id ?? 0;

        $order->production_store = $request->production_store;
        $order->store_id = $storeId;
        $order->user_id = $userId;

        $order->bom_no = $bom->id;
        $order->produced_qty = 0.00;
        $order->close_status = 0;
        $order->save();

        // (2026-12-13) the BOM's lines are for its header quantity: required = order quantity × line ÷ header quantity
        // (it saved the BOM line quantity as the required quantity, whatever the order quantity)
        $bomHeader = (float) ($bom->getAttributes()['quantity'] ?? 1) > 0 ? (float) $bom->getAttributes()['quantity'] : 1;
        $orderQty  = (float) $request->quantity;

        // BOM details
        foreach ($bom->detail as $bomDetail) {
            ProductionOrderDetail::create([
                'bom_master' => $order->id,
                'user_id' => $userId,
                'bom_product_id' => $bomDetail->bom_product_id,
                'bom_unit' => $bomDetail->bom_unit,
                'bom_quantity' => $bomDetail->bom_quantity,
                'bom_actual_quantity' => round($orderQty * (float) $bomDetail->bom_quantity / $bomHeader, 3),
                'store_id' => $storeId,
            ]);
        }

        // By-product details
        foreach ($bom->bydetail as $byProductDetail) {
            ProductionOrderByProductDetail::create([
                'bom_master' => $order->id,
                'user_id' => $userId,
                'by_product_id' => $byProductDetail->by_product_id,
                'by_unit' => $byProductDetail->by_unit,
                'by_quantity' => $byProductDetail->by_quantity,
                'by_actual_quantity' => round($orderQty * (float) $byProductDetail->by_quantity / $bomHeader, 3),
                'store_id' => $storeId,
            ]);
        }

        // Update invoice number series
        ApiInvoiceNumber::updateInvoiceNumber('production_order', $storeId);

        DB::commit();

        return response()->json([
            'status' => true,
            'message' => 'Production Order created successfully',
            'data' => $order->fresh()
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'status' => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}




public function getFinishedProducts(Request $request)
{
    $storeId = $request->store_id;

    if (!$storeId) {
        return response()->json([
            'status' => false,
            'message' => 'store_id parameter is required'
        ], 400);
    }

    try {
        $products = Product::with([
            'baseunit:id,name',
            'boms' => function($query) use ($storeId) {
                $query->where('store_id', $storeId)
                      ->with([
                          'detail' => function($detailQuery) {
                              $detailQuery->select(
                                  'bom_detail.*',
                                  'units.name as unit_name',
                                  'products.name as product_name',
                                  'products.id as product_id'
                              )
                              ->join('units', 'units.id', '=', 'bom_detail.bom_unit')
                              ->join('products', 'products.id', '=', 'bom_detail.bom_product_id');
                          },
                          'bydetail' => function($byDetailQuery) {
                              $byDetailQuery->select(
                                  'bom_by_product_detail.*',
                                  'units.name as unit_name',
                                  'products.name as product_name',
                                  'products.id as product_id'
                              )
                              ->join('units', 'units.id', '=', 'bom_by_product_detail.by_unit')
                              ->join('products', 'products.id', '=', 'bom_by_product_detail.by_product_id');
                          },
                          'workCenter:id,name',
                          'product:id,name'
                      ]);
            }
        ])
        ->store($storeId)
        ->whereHas('boms', function($query) use ($storeId) {
            $query->where('store_id', $storeId);
        })
        ->get();

        // (2026-12-14) each product's packing units (the unit an order is made in): the app lists only these
        $packingByProduct = \Illuminate\Support\Facades\DB::table('product_detail as pd')->join('units as u', 'u.id', '=', 'pd.unit')
            ->whereIn('pd.product_id', $products->pluck('id'))->where('pd.store_id', $storeId)->whereNull('pd.deleted_at')
            ->where('u.is_packing_unit', 1)->orderBy('u.name')->get(['pd.product_id', 'u.id', 'u.name'])
            ->unique(fn ($r) => $r->product_id . '-' . $r->id)->groupBy('product_id');

        // Format the response to include BOM details
        $formattedProducts = $products->map(function($product) use ($packingByProduct) {
            $boms = $product->boms->map(function($bom) {
                return [
                    'bom_id' => $bom->id,
                    'product_id' => $bom->product_id,
                    'product_name' => $bom->product->name ?? '',
                    'unit' => $bom->unit,
                    'quantity' => $bom->quantity,
                    'work_center' => $bom->work_center,
                    'work_center_name' => $bom->workCenter->name ?? '',
                    'bom_details' => $bom->detail->map(function($detail) {
                        return [
                            'bom_product_id' => $detail->bom_product_id,
                            'product_name' => $detail->product_name,
                            'bom_unit' => $detail->bom_unit,
                            'unit_name' => $detail->unit_name,
                            'bom_quantity' => $detail->bom_quantity
                        ];
                    }),
                    'by_product_details' => $bom->bydetail->map(function($byDetail) {
                        return [
                            'by_product_id' => $byDetail->by_product_id,
                            'product_name' => $byDetail->product_name,
                            'by_unit' => $byDetail->by_unit,
                            'unit_name' => $byDetail->unit_name,
                            'by_quantity' => $byDetail->by_quantity
                        ];
                    })
                ];
            });

            // (2026-12-14) the default unit is a packing unit: the base unit when it is one, else the BOM's, else the first
            $packing = collect($packingByProduct[$product->id] ?? [])->map(fn ($u) => ['id' => (int) $u->id, 'name' => $u->name])->values();
            $default = $packing->firstWhere('id', (int) $product->base_unit_id)
                ?? $packing->firstWhere('id', (int) optional($product->boms->first())->unit)
                ?? $packing->first();
            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'base_unit_id' => $default['id'] ?? $product->base_unit_id,
                'base_unit_name' => $default['name'] ?? ($product->baseunit->name ?? ''),
                'packing_units' => $packing,
                'boms' => $boms
            ];
        });

        return response()->json([
            'status' => true,
            'products' => $formattedProducts
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}



public function getUnitsBom($productId)
{
    $bom=Bom::where('product_id',$productId)->first();
    $boms=Bom::where('product_id',$productId)->get();
    $units = ProductDetail::where('product_id', $productId)
                ->where('unit',$bom->unit)
               ->join('units', 'units.id', '=', 'product_detail.unit')
               ->select('units.id', 'units.name')
               ->get();

    return response()->json(['units' => $units,'boms'=>$boms]);

} 
public function getUnits($productId)
{ 
    $units = ProductDetail::where('product_id', $productId)
               ->join('units', 'units.id', '=', 'product_detail.unit')
               ->select('units.id', 'units.name','product_detail.price')
               ->get();
     $product = Product::findOrFail($productId);

    return response()->json(['units' => $units,
        'batch_code_required' => $product->batch_code_required,]);
}






public function getLocation($store_id)
{
    $warehouses = Warehouse::where('store_id', $store_id)
        ->where('type', '!=', 'Bin')
        ->where('location', 'Production')   // ← filter only Production
        ->select('id', 'name')              // ← return only ID + Name
        ->orderBy('name')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $warehouses,
    ]);
}




}
