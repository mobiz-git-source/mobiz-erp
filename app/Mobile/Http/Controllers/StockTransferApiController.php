<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\ProductStockTranserApi;
use App\Mobile\Models\ProductStockTranserDetailApi;
use App\Mobile\Models\ProductQrScan;
use App\Mobile\Models\StockTransaction;
use App\Mobile\Models\Warehouse;
use App\Mobile\Models\ApiInvoiceNumber;
use DB;
use Carbon\Carbon;
use App\Mobile\Models\Store;
use App\Mobile\Models\Product;
use App\Mobile\Models\Unit;
use App\Mobile\Models\ProductDetail;

class StockTransferApiController extends Controller
{
    //
public function index(Request $request)
{
    try {
        $results = ProductStockTranserApi::with('detail','fromLocation','toLocation')
            ->where('status', 'Draft') 
            ->Store($request->store_id)
            ->orderBy('id', 'desc')
            ->get();

        if ($results->isNotEmpty()) {
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => []
            ]);
        } else {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['No data found']
            ]);
        }

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 500);
    }
}


     public function storeScanMaster(Request $request)
    {
        // Validate input
        $request->validate([
            'select_from_location' => 'required',
            'select_to_location'    => 'required',        
            'user_id'    => 'required',
            'store_id'   => 'required',
        ]);


      
            $invoice_no = ApiInvoiceNumber::ReturnInvoice('product_stock_transfer',$request->store_id);
            $master=new ProductStockTranserApi;
            $master->in_date=Carbon::now();
            $master->in_time=date('H:i:s');
            $master->invoice_no=$invoice_no;
            $master->transfer_type=0;
            $master->production_order_no=0;
            $master->select_from_location=$request->select_from_location;
            $master->select_to_location=$request->select_to_location;
            $master->user_id=$request->user_id;
            $master->store_id=$request->store_id;
            $master->van_id=$request->van_id;
            $master->status='Draft';
            $master->narration='';
            $master->save();
           
     
            ApiInvoiceNumber::updateinvoiceNumber('product_stock_transfer',$request->store_id);

        return response()->json([
            'status'  => true,
            'message' => 'Scan stored successfully.',
            'data'    => $master
        ], 201);
    }
     public function storeScan(Request $request)
    {
        // Validate input
        $request->validate([
            'product_id' => 'required',
            'unit_id'    => 'required',
             'quantity' => 'required',           
              'user_id'    => 'required',
            'store_id'   => 'required',
        ]);

        // Store in DB
        $scan = ProductQrScan::create([
            'product_id' => $request->product_id,
            'unit_id'    => $request->unit_id,
            'quantity'   => $request->quantity,
            'user_id'    => $request->user_id,
            'store_id'   => $request->store_id,
        ]);


      // FIX 2026-10-15: request values arrive as strings, so the old
      // `$request->id === 0` check below was never true and the invoice
      // counter was never advanced for masters created here.
      $isNewMaster = (int) $request->id === 0;

 if(!$isNewMaster)
      {
         $master=ProductStockTranserApi::find($request->id);

         // FIX 2026-10-15: never add lines to a transfer that is already
         // approved or rejected.
         if (!$master || $master->status !== 'Draft') {
             return response()->json([
                 'status'  => false,
                 'message' => $master
                     ? "Transfer {$master->invoice_no} is already {$master->status}. Lines can no longer be added."
                     : 'Transfer not found.',
             ], 422);
         }
      }
      else{
      
            $invoice_no = ApiInvoiceNumber::ReturnInvoice('product_stock_transfer',$request->store_id);
            $master=new ProductStockTranserApi;
            $master->in_date=Carbon::now();
            $master->in_time=date('H:i:s');
            $master->invoice_no=$invoice_no;
            $master->transfer_type=0;
            $master->production_order_no=0;
            $master->select_from_location=0;
            $master->select_to_location=0;
            $master->user_id=$request->user_id;
            $master->store_id=$request->store_id;
            $master->status='Draft';
            $master->narration=$request->remarks;
            $master->save();
      }
           
                $detail = new ProductStockTranserDetailApi;
                $detail->master_id=$master->id;
                $detail->product_id=$request->product_id;
                $detail->unit= $request->unit_id;
                $detail->batch_code= $request->batch_code;
                $detail->quantity =  $request->quantity;
                $detail->expiry=$request->expiry;
                $detail->user_id=$request->user_id;
                $detail->store_id=$request->store_id;
                $detail->status=1;
                $detail->remarks=$request->remarks;
                $detail->save();
           if($isNewMaster)
           {
            ApiInvoiceNumber::updateinvoiceNumber('product_stock_transfer',$request->store_id);

           }
        return response()->json([
            'status'  => true,
            'message' => 'Scan stored successfully.',
            'data'    => $scan
        ], 201);
    }

    public function complete(Request $request)
    {
        // FIX 2026-10-15: errors now come back as JSON the app can show,
        // instead of a bare text string with HTTP 200.
        if ((int) $request->id <= 0) {
            return response()->json(['data' => [], 'success' => false, 'messages' => ['Transfer id is required.']], 422);
        }

        try {
            $results = null;

            DB::transaction(function () use ($request, &$results) {
                $results = ProductStockTranserApi::create_stock_transfer_complete($request);
            });

            if ($results) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Inserted']]);
            }

            return response()->json(['data' => [], 'success' => false, 'messages' => ['No data Inserted']]);

        } catch (\Illuminate\Database\QueryException $e) {
            // 1644 = SQLSTATE 45000 from the stock check trigger (not enough stock)
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1644) {
                return response()->json([
                    'data' => [], 'success' => false,
                    'messages' => ['Not enough stock at the source location. Please refresh and try again.'],
                ], 422);
            }
            return response()->json(['data' => [], 'success' => false, 'messages' => ['Database error: ' . $e->getMessage()]], 500);

        } catch (\Exception $e) {
            return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]], 422);
        }
    }

    public function pending(Request $request)
    {
        try {
            // FIX 2026-10-15: status is text ('Draft' / 'Approved' / 'Rejected'),
            // so the old where('status', 1) never matched anything.
            $count = ProductStockTranserApi::Store($request->store_id)
                ->Van($request->van_id)
                ->where('status', 'Draft')
                ->count('id');

            if ($count) {
                return response()->json(['success' => true, 'count' => $count, 'messages' => []]);
            }

            return response()->json(['success' => false, 'count' => 0, 'messages' => ['No data found']]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'messages' => [$e->getMessage()]], 500);
        }
    }

    // FIX 2026-10-15: used an undefined $category and redirected to the
    // category page. Now deletes only a Draft transfer (with its lines) and
    // answers in JSON like the rest of this API.
    public function destroy($id)
    {
        try {
            $transfer = ProductStockTranserApi::find($id);

            if (!$transfer) {
                return response()->json(['success' => false, 'messages' => ['Transfer not found.']], 404);
            }

            if ($transfer->status !== 'Draft') {
                return response()->json([
                    'success'  => false,
                    'messages' => ["Transfer {$transfer->invoice_no} is already {$transfer->status} and cannot be deleted."],
                ], 422);
            }

            DB::transaction(function () use ($transfer) {
                ProductStockTranserDetailApi::where('master_id', $transfer->id)->delete();
                $transfer->delete();
            });

            return response()->json(['success' => true, 'messages' => ['Stock transfer deleted successfully.']]);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'messages' => [$e->getMessage()]], 500);
        }
    }

    public function getWarehouses($store_id)
{
    $warehouses = Warehouse::where('store_id', $store_id)
        ->where('type', '!=', 'Bin')
        ->select('id', 'name', )
        ->orderBy('name')
        ->get();

    return response()->json([
        'success' => true,
        'data' => $warehouses,
    ]);
}
public function scanBarcode(Request $request)
{
    try {
        $scanData = $request->query('scanData');
        $storeId = $request->query('store_id');
        $userId = $request->query('user_id');

        if (!$scanData) {
            return response()->json([
                'status' => false,
                'message' => 'No scan data received.'
            ], 400);
        }

        $product = null;
        $splitedProductId = null;
        $splitedUnit = null;
        $splitedBatch = null;
        $splitedExpire = null;

        // Case 1: QR code contains key-value pairs separated by ';'
        if (strpos($scanData, ';') !== false) {
            // Parse key=value pairs into an array
            $pairs = explode(';', $scanData);
            $data = [];

            foreach ($pairs as $pair) {
                [$key, $value] = array_pad(explode('=', $pair, 2), 2, null);
                if ($key && $value) {
                    $data[trim($key)] = trim($value);
                }
            }

            $splitedProductId = $data['product_id'] ?? null;
            $splitedUnit = $data['unit'] ?? null;
            $splitedBatch = $data['batch'] ?? null;
            $splitedExpire = $data['expiry'] ?? null;

            if (!$splitedProductId || !$splitedUnit) {
                return response()->json([
                    'status' => false,
                    'message' => 'Invalid QR data: Missing product_id or unit.'
                ], 400);
            }

            // Find by product_id + unit
            $product = ProductDetail::where('product_id', $splitedProductId)
                                    ->where('unit', $splitedUnit)
                                    ->first();
        } 
        // Case 2: QR code is a plain barcode
        else {
            $product = ProductDetail::where('barcode', $scanData)->first();
        }

        if (!$product) {
            return response()->json([
                'status' => false,
                'message' => 'Product not found.'
            ], 404);
        }

        // Fetch product & unit names
        $productName = Product::where('id', $product->product_id)->value('name');
        $unitName = Unit::where('id', $product->unit)->value('name');
        
        // Fetch store name if store_id is provided
        $storeName = null;
        if ($storeId) {
            $storeName = Store::where('id', $storeId)->value('name');
        }
        
        // Check if there's a draft transfer for this user/store
        $draftTransfer = ProductStockTranserApi::where('user_id', $userId)
                                           ->where('store_id', $storeId)
                                           ->where('status', 'Draft')
                                           ->first();
        
        // Check if product already exists in the draft transfer details
        $existingDetail = null;
        if ($draftTransfer) {
            $existingDetail = ProductStockTranserDetailApi::where('master_id', $draftTransfer->id)
                                                      ->where('product_id', $product->product_id)
                                                      ->where('unit', $product->unit)
                                                      ->where('batch_code', $splitedBatch ?? $product->batch ?? null)
                                                      ->first();
        }

        return response()->json([
            'status'          => true,
            'product_id'      => $product->product_id,
            'product_name'    => $productName,
            'unit'            => $product->unit,
            'unit_name'       => $unitName,
            'batch'           => $splitedBatch ?? $product->batch ?? null,
            'expire'          => $splitedExpire ?? $product->expiry ?? null,
            'quantity'        => number_format(1, 2),
            'store_id'        => $storeId,
            'store_name'      => $storeName,
            'user_id'         => $userId,
            'draft_exists'    => $draftTransfer ? true : false,
            'draft_id'        => $draftTransfer ? $draftTransfer->id : null,
            'draft_invoice'   => $draftTransfer ? $draftTransfer->invoice_no : null,
            'already_added'   => $existingDetail ? true : false,
            'existing_qty'    => $existingDetail ? number_format($existingDetail->quantity, 2) : '0.00'
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
}
