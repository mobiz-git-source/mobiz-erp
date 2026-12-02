<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\GoodsOutReturnApi;
use App\Mobile\Models\GoodsOutReturnDetailApi;
use App\Mobile\Models\GoodsOutChangeDetail;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\PaymentCollectionApi;
use App\Mobile\Models\StoreSettings;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use DB;
class GoodsOutReturnApiController extends Controller
{
    //
    
    public function get_sales_change_in_van(Request $request)
    {
        
        try {
            $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
            if ($storeSettings->auto_offload_for_return == 'Yes') {
                return response()->json(['data'=>[],'success'=>true,'messages'=>[]]);
            }
            if($results = GoodsOutChangeDetail::with('product','units','returntype')->Store($request->store_id)->Van($request->van_id)->InVan()->orderBy('id','desc')->get())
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
        public function get_sales_return_in_van(Request $request)
    {
        
        try {
            $storeSettings = StoreSettings::where('store_id', $request->store_id)->first();
            if ($storeSettings->auto_offload_for_return == 'Yes') {
                return response()->json(['data'=>[],'success'=>true,'messages'=>[]]);
            }
            if($results = GoodsOutReturnDetailApi::with('product','units','returntype')
            ->Store($request->store_id)->Van($request->van_id)->InVan()
            ->whereNull('deleted_at') 
        ->orderBy('id','desc')->get())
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
    
    public function test_index(Request $request)
    {
        
        try {
            if($results = GoodsOutReturnApi::with('detail','customer')->Store($request->store_id)->User($request->user_id)->orderBy('id','desc')->get())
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
        
    public function index(Request $request)
    {
        
        try {
            $perPage = $request->input('per_page', 15);
            if($results = GoodsOutReturnApi::with('detail','customer')->Store($request->store_id)->User($request->user_id)->orderBy('id','desc')->paginate($perPage))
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
    
        public function get_sales_return_pending_collection(Request $request)
    {
        
        try {
            if($results = GoodsOutReturnApi::with('collection','customer')->CustomerData($request->customer_id)->orderBy('id','asc')->where('grand_total','>','receipt')->get())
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
            public function get_collection_report(Request $request)
    {
        
        try {
            if($results = PaymentCollectionApi::with('sales','customer')->orderBy('id','asc')->get())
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
    
            public function get_sales_return_pending_outstanding(Request $request)
    {
        
        try {
            if($grand_total = GoodsOutReturnApi::CustomerData($request->customer_id)->sum('grand_total'))
            {
                
                $receipt = GoodsOutReturnApi::CustomerData($request->customer_id)->sum('receipt');
                $results=$grand_total-$receipt;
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
            // --- Idempotency guard ---
            // The client should send a unique idempotency_token per submission attempt.
            // We lock on it for 60 s; a duplicate request within that window gets the
            // cached response instead of a second DB write.
            $idempotencyToken = $request->input('idempotency_token');

            if ($idempotencyToken) {
                $cacheKey = 'sales_return_store:' . $idempotencyToken;

                if (Cache::has($cacheKey)) {
                    return response()->json([
                        'data'     => Cache::get($cacheKey),
                        'success'  => true,
                        'messages' => ['Duplicate request — original response returned'],
                    ]);
                }
            }

            // --- Timestamp safety: ensure now() carries full datetime ---
            // Prevents dates like '2026-05-23 00:00:00' caused by date('Y-m-d') usage.
            $request->merge(['created_at' => Carbon::now(), 'updated_at' => Carbon::now()]);

            DB::transaction(function () use ($request, &$results) {
                $results = GoodsOutReturnApi::create_van_sales_return($request);
            });

            if ($results) {
                // Cache the result keyed to the idempotency token (TTL: 24 hours)
                if ($idempotencyToken) {
                    Cache::put($cacheKey, json_decode(json_encode($results), true), now()->addHours(24));
                }

                return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Inserted']]);
            }

            return response()->json(['data' => [], 'success' => false, 'messages' => ['No data Inserted']]);

        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
        }
    }
    public function collection_post(Request $request)
    {
        try {
          
          
        DB::transaction(function () use ($request,&$results) {
            $results=PaymentCollectionApi::create_collection($request);
            $results = GoodsOutReturnApi::with('collection','customer')->CustomerData($request->customer_id)->orderBy('id','asc')->where('grand_total','>','receipt')->get();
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
public function get_sales_return_invoice(Request $request)
{
    try {

        $results = GoodsOutReturnApi::with(
            'store',
            'detail',
            'customer',
            'van',
            'user'
        )->find($request->id);

        if ($results) {

            $currencyDecimals = \App\Mobile\Models\Currancy::where('store_id', $results->store_id)
                ->where('is_default', 1)
                ->whereNull('deleted_at')
                ->value('no_of_decimals') ?? 2;

            $decimalFields = [
                'total_tax',
                'total',
                'grand_total',
                'other_charge',
                'discount',
                'discount_amount',
                'round_off',
                'receipt',
                'balance',
            ];

            foreach ($decimalFields as $field) {
                if ($results->{$field} !== null && is_numeric($results->{$field})) {
                    $results->{$field} = number_format(
                        (float) $results->{$field},
                        $currencyDecimals,
                        '.',
                        ''
                    );
                }
            }

            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => []
            ]);
        }

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['No data found']
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => [$e->getMessage()]
        ]);
    }
}

}
