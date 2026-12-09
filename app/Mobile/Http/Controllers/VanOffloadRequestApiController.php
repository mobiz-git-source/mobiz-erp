<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\VanOffloadStockRequest;
use App\Mobile\Models\VanOffloadStockRequestDetail;
use App\Mobile\Models\GoodsOutReturnDetailApi;
use App\Mobile\Models\RouteAssign;
use App\Mobile\Models\StockTransaction;
use DB;
use Carbon\Carbon;
class VanOffloadRequestApiController extends Controller
{
    //
    public function index(Request $request)
    {
        try {
          
            if($results = VanOffloadStockRequest::with('detail')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->get())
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
    public function index_api(Request $request)
    {
        try {
            $perPage = $request->input('per_page', 15);
            if($results = VanOffloadStockRequest::with('detail')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->paginate($perPage))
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
            $results=VanOffloadStockRequest::create_van_request($request);
        });
        if($results){ 
            // (2026-12-09) tell the people who approve offload requests
            \App\Mobile\Services\AppAlerts::toApprovers('offload_request', (int) $request->store_id, (int) $request->user_id,
                'New offload request',
                \App\Mobile\Services\AppAlerts::name((int) $request->user_id) . ' sent offload request ' . (data_get($results, 'invoice_no') ?? '') . '. Approve it on the web.',
                ['id' => (string) (data_get($results, 'id') ?? ''), 'invoice_no' => (string) (data_get($results, 'invoice_no') ?? '')]);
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
          
            if($results = VanOffloadStockRequest::Store($request->store_id)->Van($request->van_id)->where('status',1)->where('approved_user',0)->count('id'))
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
    public function cancel(Request $request)
    {
    
        try {
            DB::transaction(function () use ($request,&$results) {
                        $results=VanOffloadStockRequest::where('id', $request->id)->lockForUpdate()->first();
                        // (2026-11-18) only a pending offload can be cancelled: an approved one has already
                        // taken the goods off the van (and into the warehouse), and cancelling it here
                        // reversed nothing -- the van and warehouse stock went wrong
                        if ($results && (int) $results->status !== 1) {
                            throw new \RuntimeException("Offload {$results->invoice_no} is already " . ((int) $results->status === 2 ? 'approved' : 'closed') . ' and cannot be cancelled from the app.');
                        }
                        if($results){
                        $results->status=0;
                        $results->save();
                       
                        VanOffloadStockRequestDetail::where('van_request_id',$request->id)->update(['status'=>0]);
                        $returnIds = VanOffloadStockRequestDetail::where('van_request_id', $request->id)
                        ->pluck('goods_return_id');
                    
                        GoodsOutReturnDetailApi::whereIn('goods_out_id', $returnIds)
                        ->update(['in_van' => 0]);
                    
                        
                        }
                });
            
                if($results)
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        \Log::error('Van offload cancel failed', ['id' => $request->id, 'error' => $e->getMessage()]);
        return response()->json(['data'=>[],'success'=>false,'messages'=>[$e->getMessage()]]);   // (2026-11-18) was a bare string
      }
    }
    
    // public function confirm(Request $request)
    // {
    //     try {
          
  
    //     // DB::transaction(function () use ($request,&$results) {
    //         $master=VanStockRequest::find($request->id);
    //         $master->status=3;
    //         $master->save();
           
    //         VanStockRequestDetail::where('van_request_id',$request->id)->update(['status'=>3]);
    //         $requestDetail=VanStockRequestDetail::where('van_request_id',$request->id)->get();
           
    //         $group_no = StockTransaction::orderBy('id','desc')->max('group_no');
    //         $group_no += 1;
             
    //         foreach($requestDetail as $detail)
    //         {
    //             // return $detail;
    //              $stock_transactions = new StockTransaction;
    //         $stock_transactions->in_date =Carbon::now()->toDateString();
    //         $stock_transactions->in_time=date('H:i:s');
    //         $stock_transactions->group_no = $group_no;
    //         $stock_transactions->item_id = $detail->item_id;
    //         $stock_transactions->unit =$detail->unit;
    //         $stock_transactions->in_qty = $detail->approved_quantity;
    //         $stock_transactions->out_qty = 0;
    //         $stock_transactions->converted_in_qty = $detail->convert_qty;
    //         $stock_transactions->converted_out_qty = 0;
    //         $stock_transactions->invoice_number = $master->invoice_no;
    //         $stock_transactions->transaction_id = $master->id;
    //         $stock_transactions->transaction_type = 'van_stock_request';
    //         $stock_transactions->description ='Van Stock Request No:'.$master->invoice_no;
    //         $stock_transactions->user_id =$master->user_id;
    //         $stock_transactions->van_id =$master->van_id;
    //          $stock_transactions->store_id =$master->store_id;
    //         $stock_transactions->save();
            
    //             // StockTransaction::stocksave($group_no,$detail->item_id,$detail->unit,$detail->in_qty,0,$detail->convert_qty,0,$master->invoice_no,$master->id,'van_stock_request','Van Stock Request No:'.$master->invoice_no,$master->user_id,$master->van_id);
    //         }
    //         return $requestDetail;
    //         $results=VanStockRequest::find($request->id);
    //     // });
    //     if($results){ 
    //         return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Inserted']]);
    //     }
    //     else{
    //         return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    // } 
    //     return back();   
    // } catch (\Exception $e) {
    //     return \App\Mobile\Support\ApiReply::error($e);
    //   }     
    
    // }
    // public function update(Request $request) {
   
    //     try {
           
    //         DB::transaction(function () use ($request,&$results) {
    //             $results=VanStockRequest::update_van_request($request);
    //         });
    //         if($results){ 
    //             return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Inserted']]);
    //         }
    //         else{
    //             return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    //     } 
       
    // } catch (\Exception $e) {
    //     return \App\Mobile\Support\ApiReply::error($e);
    //   }    
    // }  
    public function destroy(Category $category) 
    {
       
        try {
            DB::transaction(function () use ($category) {
            $category->delete();
        }); 
            return redirect()->route('category.index')->with('success','Category deleted successfully');
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }
      
    }
}
