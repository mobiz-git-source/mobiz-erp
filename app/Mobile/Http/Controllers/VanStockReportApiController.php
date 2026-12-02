<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\Van;
use App\Mobile\Models\StockTransaction;
use App\Mobile\Models\Product;
use App\Mobile\Models\Unit;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\GoodsOutReturnDetailApi;
use App\Mobile\Models\GoodsOutChangeDetail;
use App\Mobile\Models\Stock;
use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\GoodsOutDetailApi;
use App\Mobile\Models\GoodsOutOrderDetailApi;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\Store;
use App\Mobile\Models\ApiInvoiceNumber;

use App\Mobile\Models\Customer;
use App\Mobile\Models\PriceGroup;
use App\Mobile\Models\PriceGroupProduct;
use App\Mobile\Models\WarehouseStockTransaction;
use DB;
use App\Mobile\Models\ProductRateMatrix;
use App\Mobile\Models\PriceGroupCustomer;
class VanStockReportApiController extends Controller
{
    //
    
    public function invoice_number(Request $request)
{
    try {
        $stores = Store::all();  // Use all() instead of get() for clarity
        $billModes = [
            ['bill_type' => 'Van Stock Request', 'bill_mode' => 'van_stock_request', 'bill_prefix' => 'VS'],
            ['bill_type' => 'Offload Request', 'bill_mode' => 'Offload_request', 'bill_prefix' => 'OL'],
            ['bill_type' => 'Sales Invoice', 'bill_mode' => 'sales_invoice', 'bill_prefix' => 'SI'],
            ['bill_type' => 'Purchase Return', 'bill_mode' => 'purchase_return', 'bill_prefix' => 'PR'],
            ['bill_type' => 'Sales Return', 'bill_mode' => 'sales_return', 'bill_prefix' => 'SR'],
            ['bill_type' => 'Sales Order', 'bill_mode' => 'sales_order', 'bill_prefix' => 'SO'],
            ['bill_type' => 'Customer Code Generation', 'bill_mode' => 'customer_code_generation', 'bill_prefix' => 'AR'],
            ['bill_type' => 'Receipt Voucher', 'bill_mode' => 'receipt_voucher', 'bill_prefix' => 'RV'],
            ['bill_type' => 'Expense Voucher', 'bill_mode' => 'expense_voucher', 'bill_prefix' => 'EX'],
            ['bill_type' => 'Day Close', 'bill_mode' => 'day_close', 'bill_prefix' => 'DC'],
            ['bill_type' => 'Supplier Code Generation', 'bill_mode' => 'supplier_code_generation', 'bill_prefix' => 'AP'],
            ['bill_type' => 'Payment Voucher', 'bill_mode' => 'payment_voucher', 'bill_prefix' => 'AP'],
            ['bill_type' => 'Pick List', 'bill_mode' => 'pick_list', 'bill_prefix' => 'PL'],
            ['bill_type' => 'Van Transfer', 'bill_mode' => 'van_transfar', 'bill_prefix' => 'VT'],
        ];

        foreach($stores as $store) {
            foreach($billModes as $billMode) {
                $exists = ApiInvoiceNumber::where('store_id', $store->id)
                    ->where('bill_mode', $billMode['bill_mode'])
                    ->exists();

                if (!$exists) {
                    ApiInvoiceNumber::create([
                        'bill_type' => $billMode['bill_type'],
                        'bill_mode' => $billMode['bill_mode'],
                        'bill_no' => 0,
                        'bill_prefix' => $billMode['bill_prefix'],
                        'store_id' => $store->id,
                        'financial_year' => 1,
                    ]);
                }
            }
        }
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }

    return response()->json(['message' => 'Invoice numbers created successfully.'], 200);
}

    public function get_product_with_warehouse_stock(Request $request)
    {
        try {

            $perPage = 15; 
                  $products = Product::with(['productDetail' => function ($q) use ($request) {
                          $q->where('product_detail.store_id', $request->store_id);
                      }])->Store($request->store_id)->paginate($perPage);
           
            $result = $products->map(function ($product) use($request){
                $basein = WarehouseStockTransaction::where('item_id',$product->id)->sum('converted_in_qty');
                $baseout =WarehouseStockTransaction::where('item_id',$product->id)->sum('converted_out_qty');
               $basestock=$basein-$baseout;
            return [
                'id' => $product->id,
                 'code' => $product->code,
                 'name' => $product->name,
                  'pro_image' => $product->pro_image,
                  'tax_percentage'=>$product->tax_percentage,
                  'price'=>$product->price,
                   'store_id'=>$product->store_id,
                   'status'=>$product->status,
           
                
                'units' => $product->productDetail->map(function ($unit) use($product,$request,$basestock) {
          
                    return [
                        // 'product_id'=>$unit->product_id,
                        'unit' => $unit->unit,
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'price' => $unit->price,
                        'min_price' =>$unit->min_price,
                        'stock'=>($unit->qty > 0) ? self::stockQty($basestock / $unit->qty) : 0,
                       
                    ];
          
                })
            ];
        });
          $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
        $result,
        $products->total(),
        $products->perPage(),
        $products->currentPage(),
        ['path' => $request->url(), 'query' => $request->query()]
    );
             if($result)
          
             {
            return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }
           
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    //
    public function get_product_with_van_stock_and_sales(Request $request)
    {
        try {
            $perPage = 250; // You can adjust this value as needed
            // $customerId=$request->customer_id;
            // if($customerId!=0){    
            //     $customer=Customer::find($customerId);
            //     $priceGroupProduct=PriceGroupProduct::where('price_group_id',$customer->price_group_id)->pluck('product_id');
            //     $results = Product::Store($request->store_id)->whereIn('id',$priceGroupProduct)
            //     ->select('id', 'code', 'name', 'pro_image','serial_barcode_required','batch_code_required','expiry_required')
            //     ->paginate($perPage);
            // }
            // else{
            //     $results = Product::Store($request->store_id)
            //     ->select('id', 'code', 'name', 'pro_image','serial_barcode_required','batch_code_required','expiry_required')
            //     ->paginate($perPage);
            // }
            $customerId = $request->customer_id;

            // Check if a per-page value is set, or use a default
            
            if (isset($customerId) && $customerId != 0) {    
                // Retrieve the customer and check if the customer exists
               $priceGroupCustomer = PriceGroupCustomer::where('customer_id', $customerId)
    ->where('store_id', $request->store_id)
    ->whereNull('deleted_at')
    ->first();

if ($priceGroupCustomer && $priceGroupCustomer->price_group_id) {
    $priceGroupProductIds = PriceGroupProduct::where('price_group_id', $priceGroupCustomer->price_group_id)
        ->pluck('product_id');

            
                    $results = Product::Store($request->store_id)
                        ->whereIn('id', $priceGroupProductIds)
                        ->select('id', 'code', 'name', 'pro_image', 'tax_percentage', 'serial_barcode_required', 'batch_code_required', 'expiry_required')
                        ->paginate($perPage);
                } else {
                    // If customer or price group doesn't exist, return empty results or handle as needed
                    $results = collect(); // or return empty pagination structure
                }
            } else {
                // Fetch all products for the store if no specific customer is specified
                $results = Product::Store($request->store_id)
                    ->select('id', 'code', 'name', 'pro_image', 'tax_percentage', 'serial_barcode_required', 'batch_code_required', 'expiry_required')
                    ->paginate($perPage);
            }
            

    // Fetch paginated results


    // Check if there are any results
    if ($results->isNotEmpty()) {
        return response()->json([
            'data' => $results->items(), // The current page's items
            'pagination' => [
                'current_page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'last_page' => $results->lastPage(),
            ],
            'success' => true,
            'messages' => []
        ]);
    } else {
        return response()->json([
            'data' => [],
            'pagination' => [
                'current_page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'total' => 0,
                'last_page' => 0,
            ],
            'success' => false,
            'messages' => ['No data found']
        ]);
    }
  
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function get_product_with_units_by_product_without_unit_price(Request $request)
    {
        try {
 
         
            // Fetch the product with its details
               $product = Product::with(['productDetail' => function ($q) use ($request) {
                       $q->where('product_detail.store_id', $request->store_id);
                   }])
                ->where('id', $request->id)
                ->Store($request->store_id)
                ->first();

            // Guard against a missing product before touching its relations,
            // instead of looping over $product->productDetail unconditionally.
            if (!$product) {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }

    foreach ($product->productDetail as $detail) {
    $stock_in = StockTransaction::where('item_id', $request->id)
        ->where('van_id', $request->van_id)
        ->sum('converted_in_qty');

    $stock_out = StockTransaction::where('item_id', $request->id)
        ->where('van_id', $request->van_id)
        ->sum('converted_out_qty');

    $baseStock = $stock_in - $stock_out;

    $detail->op_stock = self::stockQty($baseStock / ($detail->qty ?: 1)); // Or use your actual logic for opening stock
    $detail->stock = self::stockQty($baseStock / ($detail->qty ?: 1)); // Avoid division by zero
}
            // ✅ Only include units marked sellable (is_sellable = 1), matching the
            // pattern used in get_product_with_units_by_products.
            $product->setRelation(
                'productDetail',
                $product->productDetail->where('is_sellable', 1)->values()
            );

            return response()->json(['data' => $product,  'success' => true, 'messages' => []]);
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function get_product_with_units_by_products(Request $request)
    {
        try {
            $lastSale = [];
            $customerId = $request->customer_id;
            // Fetch the product with its details
            $product = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id);
                }])
                ->where('id', $request->id)
                ->Store($request->store_id)
                ->first();

    
            // Fetch the last goods out detail for the given product and customer
            $goods_out_detail = GoodsOutDetailApi::where('item_id', $request->id)
                ->where('customer_id', $request->customer_id)
                ->orderBy('id', 'DESC')
                ->first();
    
            // Prepare the last sale details if available
            if ($goods_out_detail) {
                $unit = Unit::find($goods_out_detail->unit);
                $lastSale = [
                    'date' => $goods_out_detail->in_date,
                    'unit' => $unit ? $unit->name : null,
                    'price' => $goods_out_detail->mrp,
                ];
            }

            // ---- Performance fix (2026-09-16): the loop below used to run 7
            // separate queries PER UNIT (product_details x2, stock_transactions
            // x2, goods_out_detail, store_settings, product_rate_matrix), most
            // of which don't actually vary per unit -- they returned the exact
            // same row on every iteration. On a 2-unit product that was ~16
            // round-trips to the remote DB for a single screen, ~1-3s of pure
            // network latency. Everything below is fetched ONCE, before the
            // loop, and the loop itself now only does in-memory lookups.
            // Every branch of business logic (price groups, rate matrix
            // fallback, validate_qty_in_sales) is preserved exactly as before.

            $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();

            $baseProductDetail = ProductDetail::where('product_id', $request->id)
                ->where('base_unit', 'YES')
                ->first();

            // Stock in/out was queried per-unit but never actually filtered by
            // unit (only item_id + van_id) -- it's the same total every time,
            // only the division by each unit's ->qty differed. Compute once.
            $baseStock = null;
            if ($baseProductDetail) {
                $stock_in = StockTransaction::where('item_id', $request->id)
                    ->where('van_id', $request->van_id)
                    ->sum('converted_in_qty');
                $stock_out = StockTransaction::where('item_id', $request->id)
                    ->where('van_id', $request->van_id)
                    ->sum('converted_out_qty');
                $baseStock = $stock_in - $stock_out;
            }

            // All ProductDetail rows for this product, keyed by unit -- covers
            // the unfiltered lookup (line 334 originally) used for the stock
            // qty divisor.
            $productDetailsByUnit = ProductDetail::where('product_id', $request->id)
                ->get()
                ->keyBy('unit');

            // Store-scoped ProductDetail rows, keyed by unit -- covers the
            // rate-matrix-fallback lookup (line 381 originally), which
            // additionally filtered by store_id.
            $productDetailsByStoreUnit = ProductDetail::where('store_id', $request->store_id)
                ->where('product_id', $request->id)
                ->get()
                ->keyBy('unit');

            // Last goods-out row per unit, for this item+customer. Fetch all
            // matching rows ordered newest-first, then keep only the first
            // (i.e. newest) per unit in PHP -- one query instead of one per unit.
            $goodsOutByUnit = GoodsOutDetailApi::where('item_id', $request->id)
                ->where('customer_id', $request->customer_id)
                ->orderBy('id', 'DESC')
                ->get()
                ->groupBy('unit')
                ->map(fn ($rows) => $rows->first());

            // Rate matrix rows for every unit of this product at once, grouped
            // by unit_id -- one query instead of one per unit.
            $rateMatrixByUnit = ProductRateMatrix::where('store_id', $request->store_id)
                ->where('product_id', $request->id)
                ->orderBy('row_index')
                ->get()
                ->groupBy('unit_id');

            // Price group lookup doesn't vary by unit -- fetch once, not once
            // per iteration.
            $priceGroup = null;
            if (!empty($customerId) && $customerId != 0) {
                $priceGroupCustomer = PriceGroupCustomer::where('customer_id', $customerId)
                    ->where('store_id', $request->store_id)
                    ->first();

                if ($priceGroupCustomer && $priceGroupCustomer->price_group_id) {
                    $priceGroup = PriceGroupProduct::where('price_group_id', $priceGroupCustomer->price_group_id)
                        ->where('product_id', $request->id)
                        ->first();
                }
            }

            // Fetch and filter units based on stock availability
            // Only include units marked sellable. `active` is a structural
            // flag (the base unit must stay active for conversions) and is
            // intentionally NOT used to gate this listing — is_sellable is
            // the flag that controls what's offered for sale.
            $units = $product->productDetail->where('is_sellable', 1)->map(function ($unitDetail) use (
                $request,
                $baseProductDetail,
                $baseStock,
                $productDetailsByUnit,
                $productDetailsByStoreUnit,
                $goodsOutByUnit,
                $rateMatrixByUnit,
                $storeSettings,
                $priceGroup,
            ) {
                $stock = 0;
                $productDetail = $productDetailsByUnit->get($unitDetail->unit);
                if ($baseProductDetail && $productDetail) {
                    $stock = self::stockQty($baseStock / $productDetail->qty);
                }

                $goods_out_detail = $goodsOutByUnit->get($unitDetail->unit);

                $price = $goods_out_detail ? $goods_out_detail->mrp : $unitDetail->price;
                $minPrice = $unitDetail->min_price;

                $minimumRateMatrix = $rateMatrixByUnit->get($unitDetail->unit) ?? collect();

                if ($minimumRateMatrix->isNotEmpty()) {
                    // Get from product_rate_matrices
                    $minimumRateMatrixString = $minimumRateMatrix
                        ->map(function ($row) {
                            return number_format($row->min_qty, 2, '.', '') . ':' .
                       number_format($row->min_rate, 2, '.', '');
                        })
                        ->implode('|');
                } else {
                    // Fallback to product_detail
                    $fallbackProductDetail = $productDetailsByStoreUnit->get($unitDetail->unit);

                    if ($fallbackProductDetail) {
                        $minimumRateMatrixString =
                            number_format($fallbackProductDetail->qty, 2, '.', '') .
                            ':' .
                            number_format($fallbackProductDetail->minimum_rate, 2, '.', '');
                    } else {
                        $minimumRateMatrixString = '';
                    }
                }
                     // Check if a per-page value is set, or use a default
                     
                    
                     if ($storeSettings) {
                         if ($storeSettings->sales_rate == 'LastRate') {
                             $price = $goods_out_detail ? $goods_out_detail->mrp : $unitDetail->price;
                         } else {
                             $price = $unitDetail->price;
                         }
                     }
                     if ($priceGroup) {
                                $price = $priceGroup->rate;
                                $minPrice = $priceGroup->min_rate;
                                return [
                                'unit' => $unitDetail->unit,
                                'id' => $unitDetail->id,
                                'name' => $unitDetail->name,
                                'price' => $price,
                               'min_price' => $minPrice,
                                'stock' => $stock,
                                'is_sellable' => (int) $unitDetail->is_sellable,
                                 'minimum_rate_matrix' => $minimumRateMatrixString,
                            ];
                    }
                    if($storeSettings->validate_qty_in_sales=='Yes')
                    {
                 if ($stock > 0) {
                    return [
                        'unit' => $unitDetail->unit,
                        'id' => $unitDetail->id,
                        'name' => $unitDetail->name,
                        'price' => $price,
                        'min_price' => $minPrice,
                        'stock' => $stock,
                        'is_sellable' => (int) $unitDetail->is_sellable,
                         'minimum_rate_matrix' => $minimumRateMatrixString,
                    ];
                }
                }
                else{
                    return [
                        'unit' => $unitDetail->unit,
                        'id' => $unitDetail->id,
                        'name' => $unitDetail->name,
                        'price' => $price,
                        'min_price' => $minPrice,
                        'stock' => $stock,
                        'is_sellable' => (int) $unitDetail->is_sellable,
                         'minimum_rate_matrix' => $minimumRateMatrixString,
                    ];
                }
            })->filter(); // Use filter to remove null values
    
            // Check if units are available and return response
            if ($units->isNotEmpty()) {
                return response()->json(['data' => $units, 'lastsale' => $lastSale, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
            
        } catch (\Exception $e) {
            \Log::error('get_product_with_units_by_products failed: '.$e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'product_id' => $request->id ?? null,
                'store_id' => $request->store_id ?? null,
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    

     public function get_product_stock_take(Request $request)
    {
        try {
            $lastSale = [];
         
            // Fetch the product with its details
            $product = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id);
                }])
                ->where('id', $request->id)
                ->Store($request->store_id)
                ->first();
    
        
        
            // Fetch and filter units based on stock availability
            $units = $product->productDetail->map(function ($unitDetail) use ($request) {
               
              
      // multi unit
                $stock=0;
                $baseProductDetail=ProductDetail::where('product_id', $request->id)->where('base_unit','YES')->first();
                $productDetail=ProductDetail::where('product_id', $request->id)->where('unit', $unitDetail->unit)->first();
                   if($baseProductDetail){
                  
                $stock_in = StockTransaction::where('item_id', $request->id)
                    // ->where('unit', $baseProductDetail->unit)
                    ->where('van_id', $request->van_id)
                    ->sum('converted_in_qty');
                $stock_out = StockTransaction::where('item_id', $request->id)
                    // ->where('unit', $baseProductDetail->unit)
                    ->where('van_id', $request->van_id)
                    ->sum('converted_out_qty');
                $baseStock = $stock_in - $stock_out;
                    $stock = self::stockQty($baseStock / $productDetail->qty);
                   }
                   // multi unit end
                    return [
                        'unit' => $unitDetail->unit,
                        'id' => $unitDetail->id,
                        'name' => $unitDetail->name,
                        'price' => 0,
                        'min_price' => 0,
                        'stock' => $stock,
                    ];

               
             
            })->filter(); // Use filter to remove null values
    
            // Check if units are available and return response
            if ($units->isNotEmpty()) {
                return response()->json(['data' => $units, 'lastsale' =>  $lastSale, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    public function get_product_with_units_for_order(Request $request)
    {
        try {
            $lastSale = [];
       
            // Fetch the product with its details
            $product = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id);
                }])
                ->where('id', $request->id)
                ->Store($request->store_id)
                ->first();
    
            // Fetch the last goods out detail for the given product and customer
            $goods_out_detail = GoodsOutOrderDetailApi::where('item_id', $request->id)
                ->where('customer_id', $request->customer_id)
                ->orderBy('id', 'DESC')
                ->first();
    
            // Prepare the last sale details if available
            if ($goods_out_detail) {
                $unit = Unit::find($goods_out_detail->unit);
                $lastSale = [
                    'date' => $goods_out_detail->in_date,
                    'unit' => $unit ? $unit->name : null,
                    'price' => $goods_out_detail->mrp,
                ];
            }
            else{
                $lastSale = [];
            }
            $basein = WarehouseStockTransaction::where('item_id',$request->id)->sum('converted_in_qty');
            $baseout =WarehouseStockTransaction::where('item_id',$request->id)->sum('converted_out_qty');
           $basestock=$basein-$baseout;
            // Fetch and filter units based on stock availability
            $units = $product->productDetail->map(function ($unitDetail) use ($request,$basestock) {
               
               $stock = ($unitDetail->qty > 0) ? self::stockQty($basestock / $unitDetail->qty) : 0;
                //  $stock =$unitDetail->stock;
                   
                $goods_out_detail = GoodsOutOrderDetailApi::where('item_id', $request->id)
                    ->where('customer_id', $request->customer_id)
                    ->where('unit', $unitDetail->unit)
                    ->orderBy('id', 'DESC')
                    ->first();
    
                     $price = $goods_out_detail ? $goods_out_detail->mrp : $unitDetail->price;
                     $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();

                     if ($storeSettings) {
                         if ($storeSettings->so_rate == 'LastRate') {
                             $price = $goods_out_detail ? $goods_out_detail->mrp : $unitDetail->price;
                         } else {
                             $price = $unitDetail->price;
                         }
                     }
              
                    return [
                        'unit' => $unitDetail->unit,
                        'id' => $unitDetail->id,
                        'name' => $unitDetail->name,
                        'price' => $price,
                        'min_price' => $unitDetail->min_price,
                        'stock' => $stock,
                    ];
             
            })->filter(); // Use filter to remove null values
    
            // Check if units are available and return response
            if ($units->isNotEmpty()) {
                return response()->json(['data' => $units, 'lastsale' => $lastSale, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
            
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function get_product_for_order(Request $request)
    {
        try {

            $perPage = 250; 
                  $products = Product::select('id','code','name','pro_image','tax_percentage','price','store_id','status')->Store($request->store_id)->paginate($perPage);
           
            $result = $products->map(function ($product) use($request){
               

                $date ="";
                $lastunit ="";
                $lastprice = 0;
            return [
                'id' => $product->id,
                 'code' => $product->code,
                 'name' => $product->name,
                  'pro_image' => $product->pro_image,
                  'tax_percentage'=>$product->tax_percentage,
                  'price'=>(float) $product->price,
                   'store_id'=>$product->store_id,
                   'status'=>$product->status,
                  'lastdate'=>$date,
                  'lastunit'=>$lastunit,
                  'lastprice'=>$lastprice,
                  'units'=>[]
             
            ];
        });
          $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
        $result,
        $products->total(),
        $products->perPage(),
        $products->currentPage(),
        ['path' => $request->url(), 'query' => $request->query()]
    );
             if($result)
          
             {
            return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }
          
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }

    public function get_product_with_warehouse_stock_for_order(Request $request)
    {
        try {

            $perPage = 250; 
                  $products = Product::with(['productDetail' => function ($q) use ($request) {
                          $q->where('product_detail.store_id', $request->store_id);
                      }])->Store($request->store_id)->paginate($perPage);
                    // $products = Product::with('productDetail')->Store($request->store_id)->get();
           
            $result = $products->map(function ($product) use($request){
                $basein = WarehouseStockTransaction::where('item_id',$product->id)->sum('converted_in_qty');
                $baseout =WarehouseStockTransaction::where('item_id',$product->id)->sum('converted_out_qty');
                $basestock=$basein-$baseout;
            // Fetch the last goods out detail for the given product and customer
            $goods_out_detail = GoodsOutOrderDetailApi::where('item_id', $product->id)
                ->where('customer_id', $request->customer_id)
                ->orderBy('id', 'DESC')
                ->first();
                if ($goods_out_detail) {
                    $unit = Unit::find($goods_out_detail->unit);
                    $date = $goods_out_detail->in_date;
                    $lastunit = $unit ? $unit->name : null;
                    $lastprice = $goods_out_detail->mrp;
                }
                else{
                    $date ="";
                    $lastunit ="";
                    $lastprice = 0;
                }
            return [
                'id' => $product->id,
                 'code' => $product->code,
                 'name' => $product->name,
                  'pro_image' => $product->pro_image,
                  'tax_percentage'=>$product->tax_percentage,
                  'price'=>(float) $product->price,
                   'store_id'=>$product->store_id,
                   'status'=>$product->status,
                  'lastdate'=>$date,
                  'lastunit'=>$lastunit,
                  'lastprice'=>$lastprice,
                  
           
                
                'units' => $product->productDetail->map(function ($unit) use($product,$request,$basestock) {
          
                  
                    
         
                    return [
                        // 'product_id'=>$unit->product_id,
                        'unit' => $unit->unit,
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'price' =>  $unit->price,
                        'min_price' =>$unit->min_price,
                        'stock' => ($unit->qty > 0) ? self::stockQty($basestock / $unit->qty) : 0,
                        // ($unit->qty > 0) ? (int) ($basestock / $unit->qty) : 0,
                        // 'stock'=>(int) $unit->op_stock,
                        
                       
                    ];
       
                })
            ];
        });
          $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
        $result,
        $products->total(),
        $products->perPage(),
        $products->currentPage(),
        ['path' => $request->url(), 'query' => $request->query()]
    );
             if($result)
          
             {
            return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }
          
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
     public function get_product_with_van_stock(Request $request)
    {
        try {

            $perPage = 15; 
                  // ✅ Only list products that have at least one product_detail
                  // row with a real unit, and only include those valid unit
                  // rows in the 'units' array. Rows with unit NULL/empty are
                  // exactly what caused van request confirmation to fail
                  // downstream, so they should never be selectable here.
                  $products = Product::with(['productDetail' => function ($q) use ($request) {
                          $q->where('product_detail.store_id', $request->store_id)
                            ->whereNotNull('unit')->where('unit', '!=', '');
                      }])
                      ->whereHas('productDetail', function ($q) use ($request) {
                          $q->where('product_detail.store_id', $request->store_id)
                            ->whereNotNull('unit')->where('unit', '!=', '');
                      })
                      ->Store($request->store_id)
                      ->paginate($perPage);

                    // $products = Product::with('productDetail')->Store($request->store_id)->get();
           
            $result = $products->map(function ($product) use($request){
          
            return [
                'id' => $product->id,
                 'code' => $product->code,
                 'name' => $product->name,
                  'pro_image' => $product->pro_image,
                  'tax_percentage'=>$product->tax_percentage,
                  'price'=>$product->price,
                   'store_id'=>$product->store_id,
                   'status'=>$product->status,
                  
           
                
                // ✅ Only include units marked sellable (is_sellable = 1), matching the
                // pattern used in get_product_with_units_by_products.
                'units' => $product->productDetail->where('is_sellable', 1)->map(function ($unit) use($product,$request) {
           
                    $stock = $unit->op_stock;
            //  if($stock>0){
                    return [
                        // 'product_id'=>$unit->product_id,
                        'unit' => $unit->unit,
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'price' => $unit->price,
                        'min_price' =>$unit->min_price,
                        'stock'=>self::stockQty($stock),
                       
                    ];
            //  }
                })->values()
            ];
        });
          $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
        $result,
        $products->total(),
        $products->perPage(),
        $products->currentPage(),
        ['path' => $request->url(), 'query' => $request->query()]
    );
             if($result)
          
             {
            return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }
          
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    public function get_product_with_van_stock_for_search(Request $request)
    {
        try {
            // Fetch products with the related product details
            // $products = Product::with('productDetail')
            // ->Store($request->store_id)
            // ->where(function($query) use ($request) {
            //     $query->where('products.name', 'like', '%' . $request->value . '%')
            //           ->orWhere('products.code', 'like', '%' . $request->value . '%');
            // })
            // ->orderBy('products.name', 'ASC')
            // ->get();

            $products = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id)
                      ->whereNotNull('unit')->where('unit', '!=', '');
                }])
            ->Store($request->store_id)
            ->whereHas('productDetail', function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id)
                      ->whereNotNull('unit')->where('unit', '!=', '');
                })
            ->where(function ($query) use ($request) {
                $words = preg_split('/\s+/', trim($request->value)); // split search string by spaces
        
                foreach ($words as $word) {
                    $query->where(function ($subQuery) use ($word) {
                        $subQuery->where('products.name', 'like', '%' . $word . '%')
                                 ->orWhere('products.code', 'like', '%' . $word . '%');
                    });
                }
            })
            ->orderBy('products.name', 'ASC')
            ->get();
    
            // $products = Product::with(['productDetail' => function ($query) use ($request) {
            //     $query->where('name', 'like', '%' . $request->value . '%');
            // }])
            // ->Store($request->store_id)
            // ->where(function ($query) use ($request) {
            //     $query->where('products.name', 'like', '%' . $request->value . '%')
            //           ->orWhere('products.code', 'like', '%' . $request->value . '%');
            // })
            // ->orderBy('products.name', 'ASC')
            // ->get();
            // Map the products to the desired structure
            // Performance fix (2026-10-09): this used to run 2 WarehouseStockTransaction
            // SUM queries PER matching product inside the map() below. Search is not
            // paginated, so ~20 matches meant ~40 round-trips to the remote DB
            // (~3.8s observed in REQUEST SLOW). One grouped query now returns every
            // product's in/out totals at once; the per-product math is unchanged
            // (a product with no transactions still gets 0).
            // 2026-11-07: USE INDEX (idx_wst_item_qty). Left to itself MySQL picked
            // idx_wst_deleted_groupno (deleted_at, group_no), read ~38,000 rows and then
            // fetched each row from the table (3.0s in REQUEST SLOW, store 16). The
            // covering index (item_id, deleted_at, converted_in_qty, converted_out_qty)
            // answers the same query from the index alone: measured 0.9s -> 0.014s.
            $stockTotals = WarehouseStockTransaction::from(DB::raw('`warehouse_stock_transactions` USE INDEX (`idx_wst_item_qty`)'))
                ->whereIn('item_id', $products->pluck('id'))
                ->selectRaw('item_id, SUM(converted_in_qty) as stock_in, SUM(converted_out_qty) as stock_out')
                ->groupBy('item_id')
                ->get()
                ->keyBy('item_id');

            $result = $products->map(function ($product) use ($request, $stockTotals) {
                $totals = $stockTotals->get($product->id);
                $basestock = $totals ? ($totals->stock_in - $totals->stock_out) : 0;
            return [
                    'id' => $product->id,
                    'code' => $product->code,
                    'name' => $product->name,
                    'pro_image' => $product->pro_image,
                    'tax_percentage' => $product->tax_percentage,
                    'price' => $product->price,
                    'store_id' => $product->store_id,
                    'status' => $product->status,
                    // ✅ Only include units marked sellable (is_sellable = 1), matching the
                    // pattern used in get_product_with_units_by_products.
                    'units' => $product->productDetail->where('is_sellable', 1)->map(function ($unit) use($basestock) {
                        // Calculate stock (assuming $stock_in and $stock_out are defined elsewhere)
                        $stock = ($unit->qty > 0) ? ($basestock / $unit->qty) : 0; // Example: Replace with actual logic
    
                        return [
                            'unit' => $unit->unit,
                            'id' => $unit->id,
                            'name' => $unit->name,
                            'price' => $unit->price,
                            'min_price' => $unit->min_price,
                            'stock' => self::stockQty($stock)
                        ];
                    })->values(),
                ];
            });
    
            // Return the response without pagination
            if ($result->isNotEmpty()) {
                return response()->json(['data' => $result, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
    
        } catch (\Exception $e) {
            return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]]);
        }
    }
    
    public function van_stock(Request $request)
    {
        try {
            // Fetch all products without pagination
            $products = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id);
                }])
                ->Store($request->store_id)
                ->get(); // Replaced paginate() with get()

            // ---- Performance fix (2026-09-16): this used to run 2
            // StockTransaction sum queries PER PRODUCT (in/out), plus a third,
            // entirely redundant ProductDetail::where(...)->first() PER UNIT --
            // redundant because $unit already IS that exact ProductDetail row
            // (it comes straight from the eager-loaded $product->productDetail
            // relation, so ->qty was already in memory). On a store with a few
            // hundred products this was 1,000+ round-trips to the remote DB for
            // one screen load -- ~7s observed. Batched below: one grouped query
            // gets every product's stock in/out totals at once, and the
            // redundant per-unit lookup is removed entirely.

            $productIds = $products->pluck('id');

            $stockTotals = StockTransaction::where('van_id', $request->van_id)
                ->whereIn('item_id', $productIds)
                ->selectRaw('item_id, SUM(converted_in_qty) as stock_in, SUM(converted_out_qty) as stock_out')
                ->groupBy('item_id')
                ->get()
                ->keyBy('item_id');

            // Process the collection and map units
            $result = $products->map(function ($product) use ($stockTotals) {

                $totals = $stockTotals->get($product->id);
                $baseStock = $totals ? ($totals->stock_in - $totals->stock_out) : 0;

                $units = $product->productDetail->map(function ($unit) use ($baseStock) {
                    // $unit IS the ProductDetail record for this product+unit
                    // already -- no need to re-query it, ->qty is right here.
                    $stock = self::stockQty($baseStock / $unit->qty);
                    // Return unit details if needed
                    return [
                        'unit' => $unit->unit,
                        'id' => $unit->id,
                        'name' => $unit->name,
                        'price' => $unit->price,
                        'min_price' => $unit->min_price,
                        'stock' => $stock,
                    ];
                })->filter()->values(); // Use filter() to remove null values and reindex
        
                if ($units->isNotEmpty()) { // Only include products with non-empty units
                    return [
                        'id' => $product->id,
                        'code' => $product->code,
                        'name' => $product->name,
                        'pro_image' => $product->pro_image,
                        'tax_percentage' => $product->tax_percentage,
                        'price' => $product->price,
                        'store_id' => $product->store_id,
                        'status' => $product->status,
                        'units' => $units,
                    ];
                }
            })->filter()->values(); // Use filter() to remove null products and reindex
        
            // Respond with the final result
            if ($result->isNotEmpty()) {
                return response()->json(['data' => $result, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
        
    }
//     public function van_stock(Request $request)
//     {
//         try {
           
//             $perPage = 15; 
//             $products = Product::with('productDetail')->Store($request->store_id)->Active()->paginate($perPage);
//               // $products = Product::with('productDetail')->Store($request->store_id)->get();
     
//       $result = $products->map(function ($product) use($request){
//       return [
//           'id' => $product->id,
//            'code' => $product->code,
//            'name' => $product->name,
//             'pro_image' => $product->pro_image,
//             'tax_percentage'=>$product->tax_percentage,
//             'price'=>$product->price,
//              'store_id'=>$product->store_id,
//              'status'=>$product->status,
     
          
//           'units' => $product->productDetail->map(function ($unit) use($product,$request) {
//       $stock_in=StockTransaction::where('item_id','=',$product->id)->where('unit','=',$unit->unit)->where('van_id',$request->van_id)->sum('in_qty');
//       $stock_out=StockTransaction::where('item_id','=',$product->id)->where('unit','=',$unit->unit)->where('van_id',$request->van_id)->sum('out_qty');
//        $stock=$stock_in-$stock_out;
//        if($stock>0){
//               return [
//                   // 'product_id'=>$unit->product_id,
//                   'unit' => $unit->unit,
//                   'id' => $unit->id,
//                   'name' => $unit->name,
//                   'price' => $unit->price,
//                   'min_price' =>$unit->min_price,
//                   'stock'=>$stock,
                 
//               ];
//         }
//           })
//       ];
//   });
//     $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
//   $result,
//   $products->total(),
//   $products->perPage(),
//   $products->currentPage(),
//   ['path' => $request->url(), 'query' => $request->query()]
// );
//        if($result)
    
//        {
//       return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
//       }
//       else{
//           return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
//       }
           
            
//     } catch (\Exception $e) {
//         return \App\Mobile\Support\ApiReply::error($e);
//       }
//     }
        public function get_van_stock_detail(Request $request)
    {
        try {
            $stock_in=StockTransaction::where('item_id','=',$request->product_id)->where('unit','=',$request->unit)->where('van_id',$request->van_id)->sum('in_qty');
            
            $stock_out=StockTransaction::where('item_id','=',$request->product_id)->where('unit','=',$request->unit)->where('van_id',$request->van_id)->sum('out_qty');
             $results=$stock_in-$stock_out;
        if($results)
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
    
    public function current_stock(Request $request)
    {
        try {
            
             $results = StockTransaction::with('products')->Store()
            ->select('item_id', DB::raw('((SUM(converted_in_qty))-(SUM(converted_out_qty)) )as quandity'))
            ->groupBy('item_id')
            ->get();
            return view('stock-reports.current-stock',['results'=>$results]);
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    public function product_history(Request $request)
    {
        
        try {
            $product=Product::Store()->Active()->get();
            $results = StockTransaction::with('products','units')->Store()
             ->where('item_id',$request->product_id)->orderBy('in_date','DESC')
            ->get();
            return view('stock-reports.product-history',['results'=>$results,'product'=>$product]);
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
     public function get_van_stock_return(Request $request)
    {
        try {
             $return=GoodsOutReturnDetailApi::select('item_id')->Store($request->store_id)->Van($request->van_id)->InVanStock()->get();
             $return_product=[];
             foreach($return as $ret)
            {$return_product[]=[$return=$ret->item_id];}
            
            $change=GoodsOutChangeDetail::select('item_id')->Store($request->store_id)->Van($request->van_id)->InVanStock()->get();
            foreach($change as $ret)
            {$return_product[]=[$return=$ret->item_id];}
            

            $perPage = 15; 
            $products = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id);
                }])->Store($request->store_id)->Active()->whereIn('id',$return_product)->paginate($perPage);
              // $products = Product::with('productDetail')->Store($request->store_id)->get();
     
      $result = $products->map(function ($product) use($request){
      return [
          'id' => $product->id,
           'code' => $product->code,
           'name' => $product->name,
            'pro_image' => $product->pro_image,
            'tax_percentage'=>$product->tax_percentage,
            'price'=>$product->price,
             'store_id'=>$product->store_id,
             'status'=>$product->status,
     
          
          'units' => $product->productDetail->map(function ($unit) use($product,$request) {
     
            $stock_in_return=GoodsOutReturnDetailApi::where('item_id','=',$product->id)->where('unit','=',$unit->unit)->where('van_id',$request->van_id)->InVanStock()->sum('quantity');
            $stock_in_change=GoodsOutChangeDetail::where('item_id','=',$product->id)->where('unit','=',$unit->unit)->where('van_id',$request->van_id)->InVanStock()->sum('quantity');
     
       $stock=$stock_in_return+$stock_in_change;
      //  if($stock>0){
              return [
                  // 'product_id'=>$unit->product_id,
                  'unit' => $unit->unit,
                  'id' => $unit->id,
                  'name' => $unit->name,
                  'price' => $unit->price,
                  'min_price' =>$unit->min_price,
                  'stock'=>$stock,
                 
              ];
      //  }
          })
      ];
  });
    $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
  $result,
  $products->total(),
  $products->perPage(),
  $products->currentPage(),
  ['path' => $request->url(), 'query' => $request->query()]
);
       if($result)
    
       {
      return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
      }
      else{
          return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
      }

            //  if($results=Product::select('products.id','products.name','products.code','products.pro_image')->with('productDetail')->Store($request->store_id)->whereIn('id',$return_product)->get()) 
            //  {
            // return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            // }
            // else{
            //     return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            // }
          
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
        public function get_van_stock_return_detail(Request $request)
    {
        try {
        
            $stock_in=GoodsOutReturnDetailApi::where('item_id','=',$request->product_id)->where('unit','=',$request->unit)->where('van_id',$request->van_id)->where('store_id',$request->store_id)->InVan()->sum('quantity');
             $results=$stock_in;
        if($results)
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

    public function get_stock(Request $request)
    {
        try {
            $perPage = 1000; 
             $item_id=StockTransaction::where('store_id',$request->store_id)->pluck('item_id');
            $products = Product::with(['productDetail' => function ($q) use ($request) {
                    $q->where('product_detail.store_id', $request->store_id);
                }])->whereIn('id',$item_id)->Store($request->store_id)->paginate($perPage);
    
            $result = $products->map(function ($product) use ($request) {
                $units = $product->productDetail->map(function ($unit) use ($product, $request) {
                    $stock_in = StockTransaction::where('item_id', $product->id)
                        ->where('unit', $unit->unit)
                        ->where('van_id', $request->van_id)
                        ->sum('in_qty');
                    $stock_out = StockTransaction::where('item_id', $product->id)
                        ->where('unit', $unit->unit)
                        ->where('van_id', $request->van_id)
                        ->sum('out_qty');
                    $stock = $stock_in - $stock_out;
    
                    if ($stock > 0) {
                        return [
                            'unit' => $unit->unit,
                            'id' => $unit->id,
                            'name' => $unit->name,
                            'price' => $unit->price,
                            'min_price' => $unit->min_price,
                            'stock' => $stock,
                        ];
                     }
                })->filter()->values(); // Use filter() to remove null values and values() to reindex
    
                if ($units->isNotEmpty()) { // Only include products with non-empty units
                    return [
                        'id' => $product->id,
                        'code' => $product->code,
                        'name' => $product->name,
                        'pro_image' => $product->pro_image,
                        'tax_percentage' => $product->tax_percentage,
                        'price' => $product->price,
                        'store_id' => $product->store_id,
                        'status' => $product->status,
                        'units' => $units,
                    ];
                }
            })->filter()->values(); // Use filter() to remove null products and values() to reindex
    
            $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
                $result,
                $products->total(),
                $products->perPage(),
                $products->currentPage(),
                ['path' => $request->url(), 'query' => $request->query()]
            );
    
            if ($result->isNotEmpty()) {
                return response()->json(['data' => $paginatedResult, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * (2026-10-28) Stock quantity for the app: 3 decimals (the quantity
     * columns' precision), never rounded UP. It was round(x, 2), which
     * turned 1.495 into 1.50 -- the app then offered stock the van did not
     * have and the database stock trigger refused the sale (RF33002).
     */
    private static function stockQty($value): float
    {
        $v = (float) $value;
        $r = floor(abs($v) * 1000 + 1e-7) / 1000;   // + 1e-7: 1.495 held as 1.49499.. stays 1.495
        return $v < 0 ? -$r : $r;
    }
}
