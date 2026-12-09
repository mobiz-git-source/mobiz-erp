<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\VanStockRequest;
use App\Mobile\Models\VanStockRequestDetail;
use App\Mobile\Models\RouteAssign;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\StockTransaction;
use App\Mobile\Models\Warehouse;
use App\Mobile\Models\WarehouseStockTransaction;
use DB;
use Carbon\Carbon;
use App\Mobile\Models\Stock;
use App\Mobile\Models\ApiInvoiceNumber;
use App\Mobile\Models\APISystemCounter;
class VanRequestApiController extends Controller
{
    //
    public function index(Request $request)
    {
        try {

            if($results = VanStockRequest::with('detail')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->get())
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('VanRequest index failed', [
            'store_id' => $request->store_id,
            'van_id'   => $request->van_id,
            'error'    => $e->getMessage(),
            'file'     => $e->getFile(),
            'line'     => $e->getLine(),
            'trace'    => $e->getTraceAsString(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]]);
      }
    }


    public function index_search(Request $request)
    {
        try {
            $value = $request->input('value'); // Search value
            $perPage = $request->input('per_page', 15);

            $results = VanStockRequest::with('detail')
                ->Store($request->store_id)
                ->Van($request->van_id)
                ->when($value, function ($query, $value) {
                    $query->where('invoice_no', 'like', '%' . $value . '%');
                })
                ->orderBy('id', 'desc')
                ->paginate($perPage);

            if ($results->count() > 0) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
        } catch (\Exception $e) {
            \Log::error('VanRequest index_search failed', [
                'store_id' => $request->store_id,
                'van_id'   => $request->van_id,
                'value'    => $request->input('value'),
                'error'    => $e->getMessage(),
                'file'     => $e->getFile(),
                'line'     => $e->getLine(),
                'trace'    => $e->getTraceAsString(),
            ]);
            return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]]);
        }
    }

    public function index_api(Request $request)
    {
        try {
            $perPage = $request->input('per_page', 15);
            if($results = VanStockRequest::with('detail')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->paginate($perPage))
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('VanRequest index_api failed', [
            'store_id' => $request->store_id,
            'van_id'   => $request->van_id,
            'error'    => $e->getMessage(),
            'file'     => $e->getFile(),
            'line'     => $e->getLine(),
            'trace'    => $e->getTraceAsString(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]]);
      }
    }

    public function store(Request $request)
    {
        // return $request->all();
        try {


        DB::transaction(function () use ($request,&$results) {
            $results=VanStockRequest::create_van_request($request);
        });
        if($results){
            // (2026-12-09) tell the people who approve stock requests
            \App\Mobile\Services\AppAlerts::toApprovers('van_request', (int) $request->store_id, (int) $request->user_id,
                'New stock request',
                \App\Mobile\Services\AppAlerts::name((int) $request->user_id) . ' sent stock request ' . ($results->invoice_no ?? '') . '. Approve it on the web.',
                ['id' => (string) ($results->id ?? ''), 'invoice_no' => (string) ($results->invoice_no ?? '')]);
            return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Inserted']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    }
        return back();
    } catch (\Exception $e) {
        \Log::error('VanRequest store failed', [
            'payload' => $request->all(),
            'error'   => $e->getMessage(),
            'file'    => $e->getFile(),
            'line'    => $e->getLine(),
            'trace'   => $e->getTraceAsString(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }

    }

    // public function confirm(Request $request)
    // {
    //     try {

    //         $results = null;

    //         DB::transaction(function () use ($request, &$results) {

    //             // 1. Lock master row (prevents parallel confirm)
    //             $master = VanStockRequest::where('id', $request->id)
    //                 ->lockForUpdate()
    //                 ->first();

    //             if (!$master) {
    //                 throw new \Exception("Van stock request not found");
    //             }

    //             // 2. Idempotency check (MOST IMPORTANT)
    //             if ($master->status == 3) {
    //                 $results = $master;
    //                 return;
    //             }

    //             // 3. Mark as processed FIRST (prevents re-entry)
    //             $master->status = 3;
    //             $master->save();

    //             VanStockRequestDetail::where('van_request_id', $request->id)
    //                 ->update(['status' => 3]);

    //             $requestDetail = VanStockRequestDetail::where('van_request_id', $request->id)->get();

    //             /*
    //             -------------------------------------------------
    //             SAFE GROUP NO GENERATION (LOCKED)
    //             -------------------------------------------------
    //             */
    //             $group_no = DB::table('stock_transactions')
    //                 ->lockForUpdate()
    //                 ->max('group_no');

    //             $group_no = ($group_no ?? 0) + 1;

    //             $warehousegroup_no = DB::table('warehouse_stock_transactions')
    //                 ->lockForUpdate()
    //                 ->max('group_no');

    //             $warehousegroup_no = ($warehousegroup_no ?? 0) + 1;

    //             $warehouse = Warehouse::where('type', 'Normal')
    //                 ->where('store_id', $master->store_id)
    //                 ->first();

    //             foreach ($requestDetail as $detail) {

    //                 // 4. Resolve product units
    //                 $baseProductDetail = ProductDetail::where('product_id', $detail->item_id)
    //                     ->where('base_unit', 'YES')
    //                     ->first();

    //                 $productDetail = ProductDetail::where('product_id', $detail->item_id)
    //                     ->where('unit', $detail->unit)
    //                     ->first();

    //                 if (!$productDetail) {
    //                     continue;
    //                 }

    //                 if ($productDetail->base_unit == 'YES') {
    //                     $quantityToAdd = $detail->approved_quantity;
    //                     $unitId = $detail->unit;
    //                 } else {
    //                     $quantityToAdd = $detail->approved_quantity * ($productDetail->qty ?? 1);
    //                     $unitId = $baseProductDetail->unit ?? $detail->unit;
    //                 }

    //                 /*
    //                 -------------------------------------------------
    //                 5. DUPLICATE GUARD (critical safety net)
    //                 -------------------------------------------------
    //                 */
    //                 $exists = StockTransaction::where('transaction_type', 'van_stock_request')
    //                     ->where('transaction_id', $master->id)
    //                     ->where('item_id', $detail->item_id)
    //                     ->where('unit', $unitId)
    //                     ->first();

    //                 if ($exists) {
    //                     continue;
    //                 }

    //                 /*
    //                 -------------------------------------------------
    //                 STOCK TRANSACTION INSERT
    //                 -------------------------------------------------
    //                 */
    //                 StockTransaction::create([
    //                     'in_date' => now()->toDateString(),
    //                     'in_time' => now()->format('H:i:s'),
    //                     'group_no' => $group_no,
    //                     'item_id' => $detail->item_id,
    //                     'unit' => $unitId,
    //                     'in_qty' => $detail->approved_quantity,
    //                     'out_qty' => 0,
    //                     'converted_in_qty' => $quantityToAdd,
    //                     'converted_out_qty' => 0,
    //                     'invoice_number' => $master->invoice_no,
    //                     'transaction_id' => $master->id,
    //                     'transaction_type' => 'van_stock_request',
    //                     'description' => 'Van Stock Request No:' . $master->invoice_no,
    //                     'user_id' => $master->user_id,
    //                     'van_id' => $master->van_id,
    //                     'store_id' => $master->store_id,
    //                 ]);

    //                 /*
    //                 -------------------------------------------------
    //                 WAREHOUSE TRANSACTION (SAFE)
    //                 -------------------------------------------------
    //                 */
    //                 if ($warehouse) {

    //                     $whExists = WarehouseStockTransaction::where('transaction_type', 'van_stock_request')
    //                         ->where('transaction_id', $master->id)
    //                         ->where('item_id', $detail->item_id)
    //                         ->first();

    //                     if (!$whExists) {
    //                         WarehouseStockTransaction::create([
    //                             'in_date' => now()->toDateString(),
    //                             'in_time' => now()->format('H:i:s'),
    //                             'group_no' => $warehousegroup_no,
    //                             'item_id' => $detail->item_id,
    //                             'unit' => $unitId,
    //                             'in_qty' => 0,
    //                             'out_qty' => $quantityToAdd,
    //                             'converted_in_qty' => 0,
    //                             'converted_out_qty' => $quantityToAdd,
    //                             'invoice_number' => $master->invoice_no,
    //                             'transaction_id' => $master->id,
    //                             'transaction_type' => 'van_stock_request',
    //                             'description' => 'Van Stock Request No:' . $master->invoice_no,
    //                             'user_id' => $master->user_id,
    //                             'warehouse_id' => $warehouse->id,
    //                             'store_id' => $master->store_id,
    //                         ]);
    //                     }
    //                 }
    //             }

    //             $results = $master->fresh();

    //         });

    //         return response()->json([
    //             'success' => true,
    //             'data' => $results,
    //             'messages' => ['Data processed successfully']
    //         ]);

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    public function confirm(Request $request)
    {
        try {

            $results = null;

            // ---- Performance/correctness fix (2026-09-16): group_no and
            // warehousegroup_no used to be computed via
            // DB::table(...)->lockForUpdate()->max('group_no') with no
            // WHERE clause. group_no is NOT the leading column on any index
            // on either table (confirmed via SHOW INDEX), so MySQL can't
            // seek straight to the max value -- it has to scan, and
            // lockForUpdate() locks every row it touches during that scan.
            // Worse: this was called from INSIDE the outer DB::transaction()
            // below, which (same lesson as the GoodsOutReturnApi fix)
            // downgrades a nested lockForUpdate to a SAVEPOINT that doesn't
            // release its lock until the OUTER commit -- so the scan-lock
            // was held for this whole method's duration, for EVERY confirm()
            // call system-wide, since this counter isn't scoped per store.
            //
            // Fixed 2026-09-16 by claiming both counters atomically, in
            // their own quick transactions, BEFORE the outer transaction
            // opens -- originally via InvoiceNumber::ReturnNextNumber(),
            // which borrowed two rows (store_id=0, bill_type='system') in
            // invoice_numbers for this purpose.
            //
            // ✅ FIX (2026-09-30): moved off invoice_numbers entirely, onto
            // a dedicated SystemCounter table/model. invoice_numbers is a
            // general-purpose, admin-editable voucher-numbering config
            // table (bill_type/bill_mode/bill_prefix per store) -- nothing
            // in its schema distinguished these two global, non-voucher
            // counter rows from a real one, so any future bulk correction,
            // new UNIQUE constraint, or admin screen built against
            // invoice_numbers could touch or duplicate them without anyone
            // knowing they were load-bearing for stock-transaction group
            // numbering. SystemCounter is a table with exactly one purpose,
            // so that can't happen again. Same atomic lock-increment-save
            // pattern as before -- see APISystemCounter::next() for the full
            // note on why it must be called before the outer transaction.
            // (Named APISystemCounter, not SystemCounter, because erp's own
            // copy of this same class -- pointed at the same shared
            // system_counters table -- is called SystemCounter; the two
            // class names are kept distinct across the two codebases even
            // though the table itself is one shared table.)
            $group_no = APISystemCounter::next('stock_transaction_group');
            $warehousegroup_no = APISystemCounter::next('warehouse_stock_transaction_group');

            // (2026-11-18) phase 2: the load itself is shared with the ERP's Product Transfer confirm (App\Services\VanLoad)
            DB::transaction(function () use ($request, &$results, $group_no, $warehousegroup_no) {
                $results = \App\Services\VanLoad::confirm((int) $request->id, null, (int) $group_no, (int) $warehousegroup_no);
            });

            return response()->json([
                'success'  => true,
                'data'     => $results,
                'messages' => ['Data processed successfully']
            ]);

        } catch (\Exception $e) {
            \Log::error('VanRequest confirm failed', [
                'request_id' => $request->id,
                'error'      => $e->getMessage(),  // ✅ shows exact field + record that failed
                'file'       => $e->getFile(),
                'line'       => $e->getLine(),
                'trace'      => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Category $category)
    {

        try {
            DB::transaction(function () use ($category) {
            $category->delete();
        });
            return redirect()->route('category.index')->with('success','Category deleted successfully');
        } catch (\Exception $e) {
            \Log::error('VanRequest destroy category failed', [
                'category_id' => $category->id ?? null,
                'error'       => $e->getMessage(),
                'file'        => $e->getFile(),
                'line'        => $e->getLine(),
                'trace'       => $e->getTraceAsString(),
            ]);
            return redirect()->route('category.index')->with('error', $e->getMessage());
          }

    }
}
