<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\StockTake;
use App\Mobile\Models\StockTakeDetail;
use App\Mobile\Models\RouteAssign;
use App\Mobile\Models\StockTransaction;
use DB;
use Carbon\Carbon;
use App\Mobile\Models\WarehouseStockTake;
use App\Mobile\Models\ScanWHStockTake;
use Illuminate\Support\Facades\Validator;
use App\Mobile\Models\Product;
class StockTakeApiController extends Controller
{
    /** (2026-11-28) a label date as Y-m-d: 2027-11-16, 16-11-2027, 16/11/2027, 16.11.27, 16-Nov-2027, 20271116 */
    private function ymd($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') return null;
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $v, $m)) return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        if (preg_match('/^(\d{1,2})[-\/. ](\d{1,2})[-\/. ](\d{2,4})$/', $v, $m)) {
            $y = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
            if (checkdate((int) $m[2], (int) $m[1], $y)) return sprintf('%04d-%02d-%02d', $y, $m[2], $m[1]);
        }
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return "$m[1]-$m[2]-$m[3]";
        try { return Carbon::parse($v)->toDateString(); } catch (\Throwable $e) { return null; }
    }

    //
    public function index(Request $request)
    {
        try {
          
            if($results = StockTake::with('detail')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->where('status','Pending')->get())
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }

    public function store(Request $request)
    {
        try {
          
          
        DB::transaction(function () use ($request,&$results) {
            $results=StockTake::create_stock_take($request);
        });
        if($results){ 
            return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Inserted']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    } 
        return back();   
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }     
    
    }
    public function complete(Request $request)
    {
        try {
          
          
        DB::transaction(function () use ($request,&$results) {
            $results=StockTake::create_stock_take_complete($request);
        });
        if($results){ 
            return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Inserted']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    } 
        return back();   
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }     
    
    }
    public function pending(Request $request)
    {
        try {
          
            if($results = StockTake::Store($request->store_id)->Van($request->van_id)->where('status',1)->where('approved_user',0)->count('id'))
            {
            return response()->json(['success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    
    public function destroy(StockTake $stockTake) 
    {
       
        try {
            DB::transaction(function () use ($category) {
            $stockTake->delete();
        }); 
            return redirect()->route('category.index')->with('success','Category deleted successfully');
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }
      
    }

public function getPendingStockTakes(Request $request)
{
    try {
        $storeId = $request->store_id;

        $stockTakes = WarehouseStockTake::with([
            'warehouse:id,name',
            'user:id,name',
         
        ])
        // Pending = status column literally equals 'Pending'
        ->where('status', 'Pending')
        ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
        ->orderBy('id', 'desc')
        ->get([
            'id',
            'in_date',
            'in_time',
            'invoice_no',
            'warehouse_id',
            'user_id',
            'store_id',
            'status',
            'approved_date',
            'approved_time',
            'approved_user',
            'created_at',
        ]);

        // Flatten warehouse + user into the main object (they're hasMany
        // in the model, so with() gives collections — take the first row).
        $stockTakes->each(function ($st) {
            $wh = $st->warehouse->first();
            $st->warehouse_name = optional($wh)->name;

            $st->user_name = optional($st->user->first())->name;

            // Drop the nested relations, keep the flattened fields
            unset($st->warehouse, $st->user);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Pending Warehouse Stock Takes fetched successfully',
            'data'    => $stockTakes,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}

public function storeScan(Request $request)
{
    try {
        $validated = $request->validate([
            'stock_take_id'        => 'required|integer|exists:warehouse_stock_take,id',
            'product_id'           => 'required|integer|exists:products,id',
            'unit_id'              => 'required|integer|exists:units,id',
            'qty'                  => 'required|numeric|min:0',
            'expiry_date'          => 'nullable|date',
            'batch_no'             => 'nullable|string|max:255',
            'production_date'      => 'nullable|date',
            'user_id'              => 'nullable|integer|exists:users,id',
            'store_id'             => 'nullable|integer',
        ]);

        // (2026-11-28) the scanner sends label dates day-first (16-11-2027): the database needs 2027-11-16
        foreach (['expiry_date', 'production_date'] as $f) {
            if (!empty($validated[$f])) $validated[$f] = $this->ymd($validated[$f]);
        }

        // Auto-fill user / store from the authenticated session if not sent
        $validated['user_id']  = $validated['user_id']  ?? auth()->id();
        $validated['store_id'] = $validated['store_id'] ?? (auth()->user()->store_id ?? null);

        $scan = ScanWHStockTake::create($validated);

        // Reload with useful relations so the app can display it right away
        $scan->load([
            'product:id,name,code',
            'unit:id,name',
            'user:id,name',
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Scan saved successfully',
            'data'    => $scan,
        ], 201);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'status'  => false,
            'message' => 'Validation failed',
            'errors'  => $e->errors(),
        ], 422);

    } catch (\Exception $e) {
        // (2026-12-01) the reason was only sent to the scanner: keep it in the log too
        \Illuminate\Support\Facades\Log::error('Stock take scan failed: ' . $e->getMessage(), [
            'stock_take_id' => $request->input('stock_take_id'), 'product_id' => $request->input('product_id'),
            'expiry_date' => $request->input('expiry_date'), 'production_date' => $request->input('production_date'),
        ]);
        return response()->json([
            'status'  => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}


public function getScans(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'stock_take_id' => 'nullable|integer|exists:warehouse_stock_take,id',
            'store_id'      => 'nullable|integer',
            'user_id'       => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $scans = ScanWHStockTake::with([
            'product:id,name,code',
            'unit:id,name',
            'user:id,name',
            'stockTake:id,invoice_no,in_date,in_time,status',
            // 'stockTakeDetail:id,stock_take_id,item_id,unit,quantity,batch,expiry',
        ])
        ->when($request->filled('stock_take_id'),
            fn ($q) => $q->where('stock_take_id', $request->stock_take_id))
        ->when($request->filled('store_id'),
            fn ($q) => $q->where('store_id', $request->store_id))
        ->when($request->filled('user_id'),
            fn ($q) => $q->where('user_id', $request->user_id))
        ->orderBy('id', 'desc')
        ->get([
            'id',
            'stock_take_id',
            'product_id',
            'unit_id',
            'qty',
            'expiry_date',
            'batch_no',
            'production_date',
            'user_id',
            'store_id',
            'created_at',
            'updated_at',
        ]);

        $summary = [
            'total_rows' => $scans->count(),
            'total_qty'  => (float) $scans->sum('qty'),
        ];

        return response()->json([
            'status'  => true,
            'message' => 'Scans fetched successfully',
            'summary' => $summary,
            'data'    => $scans,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
public function completeStockTake(Request $request)
{
    try {
        // Accept either 'stock_take_id' or 'id' from request
        $stockTakeId = $request->stock_take_id ?? $request->id;

        // Validation
        $validator = Validator::make(['stock_take_id' => $stockTakeId], [
            'stock_take_id' => 'required|exists:warehouse_stock_take,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Find the stock take record
        $stockTake = WarehouseStockTake::find($stockTakeId);

        if (! $stockTake) {
            return response()->json([
                'status'  => false,
                'message' => 'Warehouse stock take not found.',
            ], 404);
        }

        // Already completed — return early instead of overwriting the audit trail
        if ($stockTake->status === 'Complete') {
            return response()->json([
                'status'  => true,
                'message' => 'Warehouse stock take is already marked as complete.',
                'data'    => $stockTake,
            ], 200);
        }

        // Optional guard: don't allow completing a stock take with zero scans.
        // Remove this block if you want to allow empty completions.
        $hasScans = ScanWHStockTake::where('stock_take_id', $stockTake->id)
            ->whereNull('deleted_at')
            ->exists();

        if (! $hasScans) {
            return response()->json([
                'status'  => false,
                'message' => 'Cannot complete: no scanned items found for this stock take.',
            ], 422);
        }

        // Update status + approval audit fields
        $stockTake->status        = 'Complete';
   
        $stockTake->save();

        return response()->json([
            'status'  => true,
            'message' => 'Warehouse stock take marked as complete successfully.',
            'data'    => $stockTake,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
public function getPurchasedProducts(Request $request)
    {
        try {
            $storeId = $request->store_id ?? (auth()->user()->store_id ?? null);

            $products = Product::with([
                'category:id,name',
                'tax:id,name,percentage',
                'baseunit:id,name',
                'productDetails' => function ($q) {
                    $q->select('id','product_id','unit','qty','price','minimum_rate',
                               'barcode')
                      ->with('unitRelation:id,name');
                },
            ])
            ->where('supply_type', 'Purchased')
            ->where('status', 1)
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->when($request->filled('category_id'),
                fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($sq) use ($s) {
                    $sq->where('name', 'LIKE', "%{$s}%")
                       ->orWhereHas('productDetails', fn ($p) =>
                            $p->where('barcode', 'LIKE', "%{$s}%"));
                });
            })
            ->orderBy('name', 'asc')
            ->get([
                'id','name','pro_image','category_id','sub_category_id',
                'tax_id','tax_percentage','tax_inclusive',
                'price','base_unit_id','base_unit_qty',
                'is_multiple_unit','product_qty','store_id',
                'status','product_type','supply_type',
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'Purchased products fetched successfully',
                'data'    => $products,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }


    public function deleteScan(Request $request)
{
    try {
        // Accept either 'id' / 'scan_id' (delete one row)
        // or 'stock_take_id' (delete all scans for a stock take)
        $scanId      = $request->scan_id ?? $request->id;
        $stockTakeId = $request->stock_take_id;

        if (! $scanId && ! $stockTakeId) {
            return response()->json([
                'status'  => false,
                'message' => 'Provide either scan_id (or id) or stock_take_id.',
            ], 422);
        }

        // ---- Delete a single scan row ----
        if ($scanId) {
            $validator = Validator::make(['scan_id' => $scanId], [
                'scan_id' => 'required|integer|exists:rf_warehouse_stock_take,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            $scan = ScanWHStockTake::find($scanId);

            if (! $scan) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Scan not found (or already deleted).',
                ], 404);
            }

            $scan->delete();  // soft delete

            return response()->json([
                'status'  => true,
                'message' => 'Scan deleted successfully.',
                'data'    => ['id' => $scan->id],
            ], 200);
        }

        // ---- Delete all scans for a stock take ----
        $validator = Validator::make(['stock_take_id' => $stockTakeId], [
            'stock_take_id' => 'required|integer|exists:warehouse_stock_take,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // Block deleting scans on a completed stock take
        $stockTake = WarehouseStockTake::find($stockTakeId);
        if ($stockTake && $stockTake->status === 'Complete') {
            return response()->json([
                'status'  => false,
                'message' => 'Cannot delete scans of a completed stock take.',
            ], 422);
        }

        $deletedCount = ScanWHStockTake::where('stock_take_id', $stockTakeId)->delete();

        return response()->json([
            'status'  => true,
            'message' => "{$deletedCount} scan(s) deleted successfully.",
            'data'    => [
                'stock_take_id' => (int) $stockTakeId,
                'deleted_count' => $deletedCount,
            ],
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => false,
            'message' => $e->getMessage(),
        ], 500);
    }
}
}
