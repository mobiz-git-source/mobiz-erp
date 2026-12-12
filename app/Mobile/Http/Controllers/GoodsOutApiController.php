<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\GoodsOutReturnApi;
use App\Mobile\Models\GoodsOutDetailApi;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\PaymentCollectionApi;
use App\Mobile\Models\APISystemCounter;
use App\Mobile\Models\PaymentCollectionMasterApi;
use App\Mobile\Models\Product;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\InvoiceOutstandingApi;
use App\Mobile\Models\ProductEmptyAddon;
use App\Mobile\Models\Store;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\AccountHeadApi;
use App\Mobile\Models\Customer;
use App\Mobile\Models\User;
use App\Mobile\Models\Tax;
use Carbon\Carbon;
use DB;
class GoodsOutApiController extends Controller
{
    //
  
    public function get_invoice_outstanding_detail(Request $request)
    {
        
        try {
            // (2026-12-01) receipts / customer of this company only (master_id of an opening balance is not an invoice
            // number, so it matched another company's receipts)
            $sid = (int) ($request->store_id ?: (auth()->user()->store_id ?? 0));
            $results = InvoiceOutstandingApi::with([
                    'collection' => fn ($q) => $sid ? $q->where('store_id', $sid) : $q,
                    'customer' => fn ($q) => $sid ? $q->where('store_id', $sid) : $q,
                ])
            // ->whereColumn('amount', '>', 'paid')
            // ->orWhere('amount', '<', 0)
              ->whereColumn('amount', '!=', 'paid')
    ->CustomerData($request->customer_id)
    ->where('status',1)
    ->orderBy('invoice_date', 'asc')
    ->get();

    $results->transform(function($item) {
        $item->invoice_date = \Carbon\Carbon::parse($item->invoice_date)->format('d-M-y'); // Format to '15-Oct-24'

        // Compute balance server-side, rounded to this row's own store
        // currency decimals, instead of sending raw amount/paid and letting
        // the app subtract them itself. Client-side "9.2 - 5.0" in
        // JS/Dart floating point can produce 4.199999999999999 - rounding
        // once, here, at the source avoids that entirely.
        //
        // IMPORTANT: kept as STRINGS via number_format(), not raw floats -
        // Eloquent normally returns decimal columns as strings and the
        // Flutter app's model expects String fields here. A raw float
        // gets JSON-encoded as a bare number, which breaks Dart's typed
        // deserialization ("type 'double' is not a subtype of type
        // 'String'").
        $decimals = \App\Mobile\Services\LineDiscountAllocatorapi::decimalsFor($item->store_id);
        $amount = round((float) $item->amount, $decimals);
        $paid = round((float) $item->paid, $decimals);
        $item->amount = number_format($amount, $decimals, '.', '');
        $item->paid = number_format($paid, $decimals, '.', '');
        $item->balance = number_format($amount - $paid, $decimals, '.', '');

        return $item;
    });
    if ($results->isNotEmpty()) {
        return response()->json(['data' => $results, 'success' => true, 'messages' => []]);
    } else {
        return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
    }
            // if( $results = InvoiceOutstandingApi::with('collection','customer') ->whereColumn('amount', '>', 'paid')->CustomerData($request->customer_id)->orderBy('id','asc')->get())
            // {
            // return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            // }
            // else{
            //     return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            // }

    } catch (\Exception $e) {
        \Log::error('get_invoice_outstanding_detail failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    public function test_index(Request $request)
    {
        
        try {
            if($results = GoodsOutApi::with('detail','customer')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->get())
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('test_index failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    /**
     * (2026-12-12) The app's invoice list filter: bill_mode=CASH|CREDIT|BILLTOBILL
     * (left out or "ALL" = every invoice).
     */
    private function billModeFilter($query, Request $request): void
    {
        $mode = strtoupper(trim((string) $request->input('bill_mode', '')));
        if (in_array($mode, ['CASH', 'CREDIT', 'BILLTOBILL'], true)) {
            // older invoices carry the customer's terms as typed ("Cash", "Bill to bill")
            $query->whereRaw("UPPER(REPLACE(goods_out.bill_mode, ' ', '')) = ?", [$mode]);
        }
    }

    public function index(Request $request)
{
    try {
        // Define the number of records per page
        $perPage = $request->input('per_page', 15);
        $user=User::find($request->user_id);
        if($user->rol_id==7)
        {
            $results = GoodsOutApi::with('detail','customer')
            ->store($request->store_id)
            ->tap(fn ($q) => $this->billModeFilter($q, $request))
            ->orderBy('id','desc')
            ->paginate($perPage);
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => []
            ]);
        }
        // Fetch the paginated results with only necessary fields
        $results = GoodsOutApi::with('detail','customer')
        ->store($request->store_id)
        ->van($request->van_id)
        ->tap(fn ($q) => $this->billModeFilter($q, $request))
        ->orderBy('id','desc')
        ->paginate($perPage);

        // Return the paginated response
        return response()->json([
            'data' => $results,
            'success' => true,
            'messages' => []
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => [$e->getMessage()]
        ]);
    }
}
    // (2026-11-18) pos_index() removed: the app has no POS (no calls in the server logs)

    // (2026-11-18) pos_hold_index() removed: the app has no POS (no calls in the server logs)

    // (2026-11-18) pos_single() removed: the app has no POS (no calls in the server logs)

    // (2026-11-18) pos_hold_cancel() removed: the app has no POS (no calls in the server logs)



public function index_search(Request $request)
{
    try {
        $value = $request->input('value'); // Search value
        $perPage = $request->input('per_page', 15);
        $user = User::find($request->user_id);

        // Base query
        $query = GoodsOutApi::with(['detail', 'customerdetail'])
            ->store($request->store_id);

        if ($user->rol_id != 7) {
            $query->van($request->van_id);
        }

        // Apply search filter if value is provided
        if (!empty($value)) {
            // PERFORMANCE (2026-11-07): this used to be orWhereHas('customerdetail', ...),
            // i.e. a correlated EXISTS (select * from customers where customers.id =
            // goods_out.customer_id and name like '%x%') evaluated for every goods_out row
            // of the store/van, inside an OR -- 2.6s for the count(*) alone
            // (REQUEST SLOW api/vansale.index.search). The customer names that match are
            // looked up ONCE here, and the sales are filtered with a plain
            // customer_id IN (...). Same rows come back: Customer's own scopes (soft
            // delete) apply exactly as they did inside the relation.
            $like = '%' . $value . '%';
            $matchingCustomerIds = Customer::where('name', 'like', $like)->pluck('id');

            $query->where(function ($q) use ($like, $matchingCustomerIds) {
                $q->where('invoice_no', 'like', $like);
                if ($matchingCustomerIds->isNotEmpty()) {
                    $q->orWhereIn('customer_id', $matchingCustomerIds);
                }
            });
        }

        $this->billModeFilter($query, $request);
        $results = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'data' => $results,
            'success' => true,
            'messages' => []
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => [$e->getMessage()]
        ]);
    }
}

        public function get_product_and_unit_list(Request $request)
    {
        //return Product::with('stockTransactions')->get();
        return $stockSums = \App\Mobile\Models\StockTransaction::select('item_id', 'unit', DB::raw('SUM(in_qty) as total_in_qty'),DB::raw('SUM(out_qty) as total_out_qty'))
    ->groupBy('item_id', 'unit')
    ->get();
        
        try {
            if(Product::with('productUnits')->get())
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('get_product_and_unit_list failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    
        public function get_sales_pending_collection(Request $request)
    {
        
        try {
            if( $results = GoodsOutApi::with('collection','customer') ->whereColumn('grand_total', '>', 'receipt')->where('store_id',$request->store_id)->CustomerData($request->customer_id)->orderBy('id','asc')->get())
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('get_sales_pending_collection failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
            public function get_collection_test_report(Request $request)
    {
        
        try {
            if($results = PaymentCollectionMasterApi::with('sales','customer','van','user')->Store($request->store_id)->User($request->user_id)->orderBy('id','desc')->get())
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('get_collection_test_report failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    
    public function get_collection_report(Request $request)
    {
        
        try {
            $perPage = $request->input('per_page', 15);
            $user=User::find($request->user_id);
            if($user->rol_id==7)
            {
                if($results = PaymentCollectionMasterApi::with('sales','customer','van','user','storeInfo')->Store($request->store_id)->orderBy('id','desc')->paginate($perPage))
            {
            $results->getCollection()->transform(function ($item) {
                $item->setRelation('store', $item->storeInfo);
                unset($item->storeInfo);
                return $item;
            });
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }
            }
            if($results = PaymentCollectionMasterApi::with('sales','customer','van','user','storeInfo')->Store($request->store_id)->User($request->user_id)->orderBy('id','desc')->paginate($perPage))
            {
            $results->getCollection()->transform(function ($item) {
                $item->setRelation('store', $item->storeInfo);
                unset($item->storeInfo);
                return $item;
            });
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('get_collection_report failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    
    public function get_collection_report_search(Request $request)
{
    try {
        $value = $request->input('value'); // Search value
        $perPage = $request->input('per_page', 15);
        $user = User::find($request->user_id);

        // Base query
        $query = PaymentCollectionMasterApi::with(['sales', 'customerdata', 'van', 'user', 'storeInfo'])
            ->store($request->store_id);

        // Role-based filtering
        if ($user->rol_id != 7) {
            $query->user($request->user_id);
        }

        // Apply search filter if value exists
        if (!empty($value)) {
            $query->where(function ($q) use ($value) {
                $q->where('voucher_no', 'like', "%{$value}%")
                  ->orWhereHas('customerdata', function ($q2) use ($value) {
                      $q2->where('name', 'like', "%{$value}%");
                  });
            });
        }

        // Execute the paginated query
        $results = $query->orderBy('id', 'desc')->paginate($perPage);

        $results->getCollection()->transform(function ($item) {
            $item->setRelation('store', $item->storeInfo);
            unset($item->storeInfo);
            return $item;
        });

        return response()->json([
            'data' => $results,
            'success' => true,
            'messages' => []
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => [$e->getMessage()]
        ]);
    }
}

            public function get_sales_pending_outstanding(Request $request)
    {
         
        try {
            
           
                
            $cl_debit_data = InvoiceOutstandingApi::CustomerData($request->customer_id)
                // ->where('invoice_type', 'sales');
                ->where('store_id',$request->store_id)
                ->where('status',1);
                // ->whereIn('invoice_type', ['sales', 'Balance']);
            
            $cl_debit_amount = $cl_debit_data->sum('amount');
            $cl_debit_paid = $cl_debit_data->sum('paid');
            
            // Get total credit amount and paid amount for 'salesreturn' and 'payment_voucher' types
            // $cl_credit_data = InvoiceOutstandingApi::where('customer_id', $request->customer_id)->where('status',1)
            // ->where('store_id',$request->store_id)
            //     ->whereIn('invoice_type', ['salesreturn', 'payment_voucher']);
            
            // $cl_credit_amount = $cl_credit_data->sum('amount');
            // $cl_credit_paid = $cl_credit_data->sum('paid');
            
            // Calculate the closing balance
            // $results = round(($cl_debit_amount - $cl_debit_paid) - ($cl_credit_amount - $cl_credit_paid), 2);
        $currencyDecimals = \App\Mobile\Services\LineDiscountAllocatorapi::decimalsFor($request->store_id);
        $results = round(($cl_debit_amount - $cl_debit_paid), $currencyDecimals);
            return response()->json([
                'data' => $results, // Include the calculated result in the response
                'success' => true,
                'messages' => []
            ]);
                // $results=$sales_total-$sales_return_total;
  
    } catch (\Exception $e) {
        \Log::error('get_sales_pending_outstanding failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }

    public function store(Request $request)
    {
        try {
          

            $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
            if ($storeSettings->account_posting == 'Yes') {
      
                $customer=Customer::find($request->customer_id);
                if (!$customer || $customer->receivable_gl_id === null || $customer->receivable_gl_id == 0) {
              
                    return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found:Customer']]);
               }
    
                // (2026-11-18) revenue goes to each product's Revenue GL, as in the ERP (was one account found by sub_type)
                $itemIds = (array) $request->input('item_id', []);
                $lineAmounts = [];
                foreach ($itemIds as $k => $v) {
                    $isSaleLine = (int) ($request->input('product_type')[$k] ?? 1) === 1;   // FOC / sample lines carry no revenue
                    $lineAmounts[$k] = $isSaleLine ? (float) ($request->input('quantity')[$k] ?? 0) * (float) ($request->input('mrp')[$k] ?? 0) : 0;
                }
                $noRevenueGl = \App\Mobile\Services\ApiProductGl::missing($itemIds, $lineAmounts, 'revenue_gl_id');
                if ($noRevenueGl)
                {
                    return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found: Revenue GL for ' . implode(', ', $noRevenueGl)]]);
                }
                $tax=Tax::where('store_id', $request->store_id)->first();
                // 2026-10-07: Tax Payable only required when this sale has VAT
                if ((((float) ($request->total_tax ?? 0)) > 0 || $request->if_vat == 1) && (!$tax || $tax->payable_gl === null || $tax->payable_gl == 0)) 
                {
                    return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found:Tax Payble']]);
                }
 
                $accountHeadRoundOff=AccountHeadApi::where('store_id', $request->store_id)->where('is_round_off', 1)->first();
                // 2026-10-07: Round Off account only required when this sale has a round off
                if((float) ($request->round_off ?? 0) != 0 && !$accountHeadRoundOff)
                {  
                    \Log::error('GL Link Not Found: Round Off (no account head with is_round_off = 1). Nothing saved.', ['store_id' => $request->store_id, 'user_id' => $request->user_id ?? null, 'customer_id' => $request->customer_id ?? null]);
                    return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found:Round Off']]);
                }
                  
            }

        // Claim the group numbers BEFORE the transaction opens: APISystemCounter::next()
        // keeps its row lock until the surrounding transaction commits, so claiming
        // inside DB::transaction() queued every concurrent sale behind the slowest.
        $stockGroupNo = APISystemCounter::next('stock_transaction_group');
        $accountGroupNo = $storeSettings->account_posting == 'Yes'
            ? APISystemCounter::next('account_transactions_group') : null;

        DB::transaction(function () use ($request,&$results,$stockGroupNo,$accountGroupNo) {
            $results=GoodsOutApi::create_van_sale($request, $stockGroupNo, $accountGroupNo);
        });
        if($results){ 
            return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Inserted']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    } 
        return back();   
    } catch (\Exception $e) {
        // (2026-10-28) amounts from the app differ from the server's: already
        // written to the log with every line by GoodsOutApi, and nothing was
        // saved (transaction rolled back). Answer like the GL-link checks
        // above -- HTTP 200, success false, the reason in messages -- so the
        // app shows it instead of a generic server error.
        if ($e->getCode() === 422) {
            // (2026-11-19) data as an empty object, not an empty list: the app reads data['...'] before it looks at
            // success, and on a list that fails with "type 'String' is not a subtype of type 'int' of 'index'"
            // instead of showing this message
            return response()->json(['data' => new \stdClass(), 'success' => false, 'messages' => [$e->getMessage()]]);
        }
        // (2026-10-28) the stock trigger refused the sale (SIGNAL 45000 / 1644,
        // e.g. "Insufficient van stock for this item"): nothing was saved.
        // Tell the salesman which item, instead of a raw SQL error.
        if ($e instanceof \Illuminate\Database\QueryException && (int) ($e->errorInfo[1] ?? 0) === 1644) {
            return response()->json(['data' => [], 'success' => false, 'messages' => [$this->stockTriggerMessage($e)]]);
        }
        \Log::error('store failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }     
    
    }
    // (2026-11-18) pos_store() removed: the app has no POS (no calls in the server logs)


    
    public function get_sales_return_empty_product(Request $request) 
    {
        try {
            // Fetch all goods out details for the specified goods_out_id
            $goodsOutDetails = GoodsOutDetailApi::where('goods_out_id', $request->id)->get();
    
            $returnCount = 0;
            $productData = null;
    
            foreach ($goodsOutDetails as $detail) {
                // Find an associated addon for the full bottle product in ProductEmptyAddon
                $addon = ProductEmptyAddon::where('store_id', $request->store_id)
                    ->where('full_bottle_product_id', $detail->item_id)
                    ->first();
    
                if ($addon) {
                    // Sum the quantity of empty bottles for the full bottle product
                    $returnCount += GoodsOutDetailApi::where('goods_out_id', $request->id)
                        ->where('item_id', $addon->full_bottle_product_id)
                        ->sum('quantity');
    
                    // Fetch the product details once
                    $product = Product::with('productDetail')->where('id', $addon->empty_bottle_product_id)->first();
    
                    if ($product) {
                        $productData = [
                            'id' => $product->id,
                            'name' => $product->name,
                            'code' => $product->code,
                            'price' => 0,
                            'tax_percentage' => 0,
                            'pro_image' => $product->pro_image,
                            'status' => $product->status,
                            'units' => $product->productDetail->map(function ($detail) use ($returnCount) {
                                return [
                                    'unit' => $detail->unit,
                                    'name' => $detail->name,
                                    'price' => $detail->price,
                                    'min_price' => $detail->min_price,
                                    'stock' => (int) $returnCount,  // Using $returnCount here
                                ];
                            })
                        ];
                    }
                    break;
                }
            }
    
            if ($productData) {
                return response()->json([
                    'data' => $productData,
                    'return_count' => $returnCount,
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
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    
    public function collection_post(Request $request)
    {
        try {
        //   return $request->all();
        $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
        if ($storeSettings->account_posting == 'Yes') {
            $accountHeadRoundOff=AccountHeadApi::where('store_id',$request->store_id)->where('is_round_off', 1)->first();
            // 2026-10-07: Round Off account only required when this collection has a round off
            if((float) ($request->round_off ?? 0) != 0 && !$accountHeadRoundOff)
            {  
                \Log::error('GL Link Not Found: Round Off (no account head with is_round_off = 1). Nothing saved.', ['store_id' => $request->store_id, 'user_id' => $request->user_id ?? null, 'customer_id' => $request->customer_id ?? null]);
                    return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found:Round Off']]);
            }

            $user=User::find($request->user_id);
          if (!$user || $user->gl_id === null || $user->gl_id == 0) {
            return response()->json([
        'data' => [],
        'success' => false,
        'messages' => ['GL Link Not Found: Salesman']
            ]);
            }
           $customer=Customer::find($request->customer_id);
            if (!$customer || $customer->receivable_gl_id === null || $customer->receivable_gl_id == 0) {
                return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found:Customer']]);
            }

            if ( strtolower($request->collection_type) === 'cheque')
            {
                $accountHead=AccountHeadApi::where('store_id',$request->store_id)->where('is_pdc_receivable', 1)->whereNull('deleted_at')->first();   // (2026-11-18) was sub_type
                if(!$accountHead)
                {  
                    return response()->json(['data'=>[],'success'=>false,'messages'=>['GL Link Not Found:PDC Receivable']]);
                }
            }
              
        }

         // Claim the account-transactions group number BEFORE the transaction opens.
         // APISystemCounter::next() locks its row until the surrounding transaction
         // commits, so calling it inside DB::transaction() serialised every
         // collection behind the slowest one (see APISystemCounter header note).
         $groupNo = APISystemCounter::next('account_transactions_group');

         DB::transaction(function () use ($request,&$results,&$collection,$groupNo) {
            $collection=PaymentCollectionApi::create_collection($request, $groupNo);
            $results = GoodsOutApi::with('collection','customer')->CustomerData($request->customer_id)->orderBy('id','asc')->whereColumn('grand_total', '>', 'receipt')->get();
         });
        if($results){ 
            $master=PaymentCollectionMasterApi::where('store_id', $request->store_id)->orderBy('id', 'desc')->first();
            return response()->json(['data'=>$results,'collection_id' => $master->id,'success'=>true,'messages'=>['Data Inserted']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    } 
        return back();   
    } catch (\Exception $e) {
        \Log::error('collection_post failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }     
    
    }
     public function get_sales_invoice(Request $request)
    {
        
        try {
            if($results = GoodsOutApi::with('store','detail','customer','van','user')->find($request->id))
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('get_sales_invoice failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    
    public function get_soa_use_outstanding_for_check(Request $request)
    {
        try {
            // Calculate opening sales amount and receipt
  
            // Retrieve debit entries where amount > paid
            $formDate = date('Y-m-d', strtotime(str_replace('/', '-', $request->from_date)));
            $toDate = date('Y-m-d', strtotime(str_replace('/', '-', $request->to_date)));

            // $formDate = date('Y-m-d', strtotime(str_replace('/', '-', '1-1-2020')));
            //  $toDate = date('Y-m-d'); // today's date

            $op_debit_amount = InvoiceOutstandingApi::CustomerData($request->customer_id)
           ->where('invoice_date', '<=', $formDate)
            ->where('status', 1)
            // ->whereIn('invoice_type', ['sales', 'Balance'])
            ->sum('amount');
        
        $op_debit_paid = InvoiceOutstandingApi::CustomerData($request->customer_id)
        ->where('invoice_date', '<=', $formDate)
            ->where('status', 1)
            // ->whereIn('invoice_type', ['sales', 'Balance'])
            ->sum('paid');
        
        // $op_credit_amount = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
        // ->where('invoice_date', '<=', $formDate)
        //     ->where('status', 1)
        //     ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
        //     ->sum('amount');
        
        // $op_credit_paid = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
        // ->where('invoice_date', '<=', $formDate)
        //     ->where('status', 1)
        //     ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
        //     ->sum('paid');
        
               $opening = ($op_debit_amount - $op_debit_paid);

            $cl_debit_amount = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
                // ->where('invoice_date', '<=', $request->to_date)
                ->where('invoice_date', '<=', $toDate)
                // ->where('invoice_type', 'sales')
                // ->whereIn('invoice_type', ['sales', 'Balance'])
                ->sum('amount');
            $cl_debit_paid = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
                //  ->where('invoice_date', '<=', $request->to_date)
                ->where('invoice_date', '<=', $toDate)
                // ->where('invoice_type', 'sales')
                // ->whereIn('invoice_type', ['sales', 'Balance'])
                ->sum('paid');
    
            // $cl_credit_amount = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            // ->where('status',1)
            //         // ->where('invoice_date', '<=', $request->to_date)
            //         ->where('invoice_date', '<=', $toDate)
            //         ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
            //         ->sum('amount');
            // $cl_credit_paid = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            // ->where('status',1)
            //         // ->where('invoice_date', '<=', $request->to_date)
            //         ->where('invoice_date', '<=', $toDate)
            //         ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
            //         ->sum('paid');

                    $closing=($cl_debit_amount-$cl_debit_paid);

             
            $debit = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
                ->Intwodate($request->from_date, $request->to_date)
                // ->whereIn('invoice_type', ['sales', 'Balance'])
                ->whereRaw('(amount - paid) > 0')
                ->whereColumn('amount', '!=', 'paid')
                ->get();
    
            $data = [];
            foreach ($debit as $res) {
                $data[] = [$res->invoice_date, $res->invoice_no, $res->amount - $res->paid, 0, $res->amount - $res->paid];
            }
    
            // Retrieve credit entries where amount > paid
            $credit = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            ->where('status',1)
                ->Intwodate($request->from_date, $request->to_date)
                // ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
               ->whereRaw('(amount - paid) < 0')
                  ->whereColumn('amount', '!=', 'paid')
                ->get();
    
            foreach ($credit as $pay) {
                $data[] = [$pay->invoice_date, $pay->invoice_no, 0, $pay->amount - $pay->paid, $pay->amount - $pay->paid];
            }
           
      
                return response()->json(['data' => $data, 'opening' => $opening, 'closing' => $closing, 'success' => true, 'messages' => []]);
          
    
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'messages' => [$e->getMessage()]]);
        }
    }

 
    public function get_soa_use_outstanding(Request $request)
{
    try {
        $formDate = date('Y-m-d', strtotime(str_replace('/', '-', $request->from_date)));
        $toDate = date('Y-m-d', strtotime(str_replace('/', '-', $request->to_date)));

        // One aggregate query instead of four separate SUMs (same rows, same filters).
        $totals = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status', 1)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN invoice_date <= ? THEN amount ELSE 0 END), 0) AS op_amount, '
                . 'COALESCE(SUM(CASE WHEN invoice_date <= ? THEN paid ELSE 0 END), 0) AS op_paid, '
                . 'COALESCE(SUM(CASE WHEN invoice_date <= ? THEN amount ELSE 0 END), 0) AS cl_amount, '
                . 'COALESCE(SUM(CASE WHEN invoice_date <= ? THEN paid ELSE 0 END), 0) AS cl_paid',
                [$formDate, $formDate, $toDate, $toDate]
            )->first();

        $opening = ($totals->op_amount - $totals->op_paid);
        $closing = ($totals->cl_amount - $totals->cl_paid);

        $debit = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status', 1)
            ->Intwodate($formDate, $toDate)
            ->whereRaw('(amount - paid) > 0')
            ->whereColumn('amount', '!=', 'paid')
            ->get();

        $data = [];
        foreach ($debit as $res) {
            $data[] = [
                // Format date properly
                date('Y-m-d', strtotime($res->invoice_date)), 
                $res->invoice_no, 
                $res->amount - $res->paid, 
                0, 
                $res->amount - $res->paid
            ];
        }

        $credit = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            ->where('status', 1)
            ->Intwodate($formDate, $toDate)
            ->whereRaw('(amount - paid) < 0')
            ->whereColumn('amount', '!=', 'paid')
            ->get();

        foreach ($credit as $pay) {
            $data[] = [
                // Format date properly
                date('Y-m-d', strtotime($pay->invoice_date)), 
                $pay->invoice_no, 
                0, 
                $pay->amount - $pay->paid, 
                $pay->amount - $pay->paid
            ];
        }

        return response()->json([
            'data' => $data, 
            'opening' => $opening, 
            'closing' => $closing, 
            'success' => true, 
            'messages' => []
        ]);

    } catch (\Exception $e) {
        return response()->json(['success' => false, 'messages' => [$e->getMessage()]]);
    }
}
    
             public function get_soa_use_alltransaction(Request $request)
    {
        // return $request->all();
        try {
     
         $formDate = date('Y-m-d', strtotime(str_replace('/', '-', $request->from_date)));
         $toDate = date('Y-m-d', strtotime(str_replace('/', '-', $request->to_date)));
            $op_debit_amount = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
            ->where('invoice_date', '<=', $formDate)
           
            // ->whereIn('invoice_type', ['sales', 'Balance'])
            ->sum('amount');
            $op_debit_paid = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
            ->where('invoice_date', '<=', $formDate)
           
            // ->whereIn('invoice_type', ['sales', 'Balance'])
            ->sum('paid');

            // $op_credit_amount = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            // ->where('status',1)
            // ->where('invoice_date', '<=', $formDate)
           
            //     ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
            //     ->sum('amount');
            // $op_credit_paid = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            // ->where('status',1)
            // ->where('invoice_date', '<=', $formDate)
           
            //     ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
            //     ->sum('paid');

                $opening=($op_debit_amount-$op_debit_paid);

            $cl_debit_amount = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
            ->where('invoice_date', '<=', $toDate)
           
                // ->whereIn('invoice_type', ['sales', 'Balance'])
                ->sum('amount');
            $cl_debit_paid = InvoiceOutstandingApi::CustomerData($request->customer_id)
            ->where('status',1)
          
                ->where('invoice_date', '<=', $toDate)
                // ->whereIn('invoice_type', ['sales', 'Balance'])
                ->sum('paid');
    
            // $cl_credit_amount = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            // ->where('status',1)
            // ->where('invoice_date', '<=', $toDate)
            
            //         ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
            //         ->sum('amount');
            // $cl_credit_paid = InvoiceOutstandingApi::where('customer_id', $request->customer_id)
            // ->where('status',1)
            // ->where('invoice_date', '<=', $toDate)
           
            //         ->whereIn('invoice_type', ['salesreturn', 'payment_voucher'])
            //         ->sum('paid');

                    $closing=($cl_debit_amount-$cl_debit_paid);

            $debit = InvoiceOutstandingApi::CustomerData($request->customer_id)->Intwodate($formDate,$toDate) 
               ->whereRaw('(amount) > 0')
            ->where('status',1)
            ->get();
            // ->whereIn('invoice_type', ['sales', 'Balance'])->get();
         
            $data=[];
            foreach($debit as $res)
            {
               $data[]=[date('Y-m-d', strtotime($res->invoice_date)), 
               $res->invoice_no,$res->amount,0,$res->amount - $res->paid];
            }
            $credit = InvoiceOutstandingApi::where('customer_id', $request->customer_id) ->where('status',1)
    ->Intwodate($request->from_date, $request->to_date)
       ->whereRaw('(amount) < 0')
    // ->where(function ($query) {
    //     $query->where('invoice_type', 'salesreturn')
    //           ->orWhere('invoice_type', 'payment_voucher');
    // })
    ->get();
            foreach($credit as $pay)
           {
             $data[]=[
             date('Y-m-d', strtotime($pay->invoice_date)), 
             $pay->invoice_no,0,$pay->amount,$pay->amount - $pay->paid];
           }

        //    $payment=PaymentCollectionMasterApi::where('customer_id',$request->customer_id)->Intwodate($formDate,$toDate)->where('status',1)->get();
        //    foreach($payment as $pay)
        //    {
        //      $data[]=[$pay->in_date,$pay->voucher_no,0,$pay->total_amount,$pay->amount - $pay->paid];
        //    }

        //    if($data){
            return response()->json(['data'=>$data,'opening'=>$opening,'closing'=>$closing,'success'=>true,'messages'=>[]]);
            //     }
            // else{
            //     return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            // }

    } catch (\Exception $e) {
        \Log::error('get_soa_use_alltransaction failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }
    
       public function get_customer_sales_report(Request $request)
    {
        
        try {
            // total sale
            $total_sale=GoodsOutApi::CustomerData($request->customer_id)->sum('grand_total');
            // month sale
            $month_start_date=Carbon::now()->startOfMonth()->toDateString();
            $month_end_date=Carbon::now()->endOfMonth()->toDateString();
            $month_sale=GoodsOutApi::CustomerData($request->customer_id)->whereBetween('in_date', [$month_start_date, $month_end_date])->sum('grand_total');
            
            // week sale
            $week_start_date=Carbon::now()->startOfWeek()->toDateString();
            $week_end_date=Carbon::now()->endOfWeek()->toDateString();
            $week_sale=GoodsOutApi::CustomerData($request->customer_id)->whereBetween('in_date', [$week_start_date, $week_end_date])->sum('grand_total');
            
            // today sale
            $today_date=Carbon::now()->toDateString();
            $today_sale=GoodsOutApi::CustomerData($request->customer_id)->where('in_date', $today_date)->sum('grand_total');
            
            // before this month
            $before_this_month_date=Carbon::now()->startOfMonth()->toDateString();
            $before_this_month_sale=GoodsOutApi::CustomerData($request->customer_id)->where('in_date','<', $before_this_month_date)->sum('grand_total');
            
            $results['today_sale']=$today_sale;
            $results['week_sale']=$week_sale;
            $results['month_sale']=$month_sale;
            $results['befor_this_month_sale']=$before_this_month_sale;
            $results['total_sale']=$total_sale;
            if( $results)
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('get_customer_sales_report failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }

    public function sale_return_collection_print(Request $request)
    {
        
        try {

            $return = GoodsOutReturnApi::with('store', 'detail', 'customer', 'van', 'user')->find($request->return);
            $sales = GoodsOutApi::with('store', 'detail', 'customer', 'van', 'user')->find($request->sales);
            $store = Store::find($request->store_id);
            $collection = PaymentCollectionMasterApi::with('sales', 'customer', 'van', 'user')->find($request->collection);
            
            // Check if all data is successfully retrieved
            $results = $return || $sales || $store || $collection;
            
            if ($results) {
                return response()->json([
                    'return' => $return,
                    'sales' => $sales,
                    'store' => $store,
                    'collection' => $collection,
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
        \Log::error('sale_return_collection_print failed: '.$e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]], 500);
      }
    }

    /**
     * Readable text for a stock-trigger refusal: the trigger's own message
     * plus the item and quantity from the refused stock_transactions insert.
     * The refusal is logged as a warning (not an error with a stack trace):
     * it is a normal business rule, not a crash.
     */
    private function stockTriggerMessage(\Illuminate\Database\QueryException $e): string
    {
        $reason = $e->errorInfo[2] ?? 'Insufficient stock';
        $item = null;
        $qty = null;
        if (preg_match('/insert into `(?:warehouse_)?stock_transactions` \(([^)]*)\)/', $e->getSql(), $m)) {
            $cols = array_map(fn ($c) => trim($c, " `"), explode(',', $m[1]));
            $vals = $e->getBindings();
            $row = count($cols) === count($vals) ? array_combine($cols, $vals) : [];
            if (!empty($row['item_id'])) {
                $p = Product::find($row['item_id']);
                $item = $p ? trim(($p->code ? $p->code . ' ' : '') . $p->name) : ('item ' . $row['item_id']);
            }
            $qty = $row['out_qty'] ?? null;
        }
        \Log::warning('Sale refused by the stock check: ' . $reason, ['item' => $item, 'quantity' => $qty, 'bindings' => $e->getBindings()]);
        return $reason . ($item ? ': ' . $item . ($qty !== null ? ' (quantity ' . (float) $qty . ')' : '') : '') . '. Nothing was saved.';
    }
}
