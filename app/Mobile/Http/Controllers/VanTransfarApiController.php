<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\VanTransfar;
use App\Mobile\Models\VanTransfarDetail;
use App\Mobile\Models\StockTransaction;
use DB;
use Carbon\Carbon;
use App\Mobile\Models\Stock;
use App\Mobile\Models\APISystemCounter;
class VanTransfarApiController extends Controller
{
    //
    
    public function in_stock(Request $request)
    {
        try {
          
            if($results = StockTransaction::where('in_qty','>',0)->get())
            {
                foreach($results as $detail)
                {
                $storeId=$detail->store_id;
                $productId=$detail->item_id;
                $vanId=$detail->van_id;
                $unitId=$detail->unit;
                $quantityToAdd=$detail->in_qty;
                $stock = Stock::addStock($storeId,$productId, $vanId, $unitId, $quantityToAdd);
                }
                
            return response()->json(['data'=>[],'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }

    public function out_stock(Request $request)
    {
        try {
          
            if($results = StockTransaction::where('out_qty','>',0)->get())
            {
                foreach($results as $detail)
                {
                    $storeId=$detail->store_id;
                    $productId=$detail->item_id;
                    $vanId=$detail->van_id;
                    $unitId=$detail->unit;
                    $quantityToSubtract=$detail->out_qty;
                    $stock = Stock::subtractStock($storeId,$productId, $vanId, $unitId, $quantityToSubtract);
    
                }
                
            return response()->json(['data'=>[],'success'=>true,'messages'=>[]]);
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
          
            if($results = VanTransfar::with('detail')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->get())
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

    
    public function recieve_index(Request $request)
    {
        try {
          
            if($results = VanTransfar::with('detail')->Store($request->store_id)->ToVan($request->van_id)->Approved()->orderBy('id','desc')->get())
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
    public function confirm_index(Request $request)
    {
        try {
          
            if($results = VanTransfar::with('detail')->Store($request->store_id)->ToVan($request->van_id)->Confirm()->orderBy('id','desc')->get())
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
    
    public function confirm(Request $request)
    {
        try {
          
  
        // DB::transaction(function () use ($request,&$results) {
            $master=VanTransfar::find($request->id);
            $master->status=3;
            $master->save();
           
            VanTransfarDetail::where('van_transfar_id',$request->id)->update(['status'=>3]);
            $requestDetail=VanTransfarDetail::where('van_transfar_id',$request->id)->get();
           
            $group_no = APISystemCounter::next('stock_transaction_group');
             
            foreach($requestDetail as $detail)
            {
                // return $detail;
                $storeId=$master->store_id;
                $productId=$detail->item_id;
                $vanId=$master->from_van_id;
                $unitId=$detail->unit;
                $quantityToSubtract=$detail->quantity;
                $stock = Stock::subtractStock($storeId,$productId, $vanId, $unitId, $quantityToSubtract);

            $stock_transactions_from = new StockTransaction;
            $stock_transactions_from->in_date =Carbon::now()->toDateString();
            $stock_transactions_from->in_time=date('H:i:s');
            $stock_transactions_from->group_no = $group_no;
            $stock_transactions_from->item_id = $detail->item_id;
            $stock_transactions_from->unit =$detail->unit;
            $stock_transactions_from->in_qty = 0;
            $stock_transactions_from->out_qty = $detail->quantity;
            $stock_transactions_from->converted_in_qty = 0;
            $stock_transactions_from->converted_out_qty = $detail->convert_qty;
            $stock_transactions_from->invoice_number = $master->invoice_no;
            $stock_transactions_from->transaction_id = $master->id;
            $stock_transactions_from->transaction_type = 'van_transfar';
            $stock_transactions_from->description ='Van Transfar No:'.$master->invoice_no;
            $stock_transactions_from->user_id =$master->user_id;
            $stock_transactions_from->van_id =$master->from_van_id;
            $stock_transactions_from->store_id =$master->store_id;
            $stock_transactions_from->save();


                $storeId=$master->store_id;
                $productId=$detail->item_id;
                $vanId=$master->to_van_id;
                $unitId=$detail->unit;
                $quantityToAdd=$detail->quantity;
                $stock = Stock::addStock($storeId,$productId, $vanId, $unitId, $quantityToAdd);

            $stock_transactions = new StockTransaction;
            $stock_transactions->in_date =Carbon::now()->toDateString();
            $stock_transactions->in_time=date('H:i:s');
            $stock_transactions->group_no = $group_no;
            $stock_transactions->item_id = $detail->item_id;
            $stock_transactions->unit =$detail->unit;
            $stock_transactions->in_qty = $detail->quantity;
            $stock_transactions->out_qty = 0;
            $stock_transactions->converted_in_qty = $detail->convert_qty;
            $stock_transactions->converted_out_qty = 0;
            $stock_transactions->invoice_number = $master->invoice_no;
            $stock_transactions->transaction_id = $master->id;
            $stock_transactions->transaction_type = 'van_transfar';
            $stock_transactions->description ='Van Transfar No:'.$master->invoice_no;
            $stock_transactions->user_id =$master->user_id;
            $stock_transactions->van_id =$master->to_van_id;
             $stock_transactions->store_id =$master->store_id;
            $stock_transactions->save();
            
                // StockTransaction::stocksave($group_no,$detail->item_id,$detail->unit,$detail->in_qty,0,$detail->convert_qty,0,$master->invoice_no,$master->id,'van_stock_request','Van Stock Request No:'.$master->invoice_no,$master->user_id,$master->van_id);
            }
         
            $results=VanTransfar::find($request->id);
        // });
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
    public function store(Request $request)
    {
        try {
          
          
        DB::transaction(function () use ($request,&$results) {
            $results=VanTransfar::create_van_transfar($request);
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
    public function receive_store(Request $request)
    {
        try {
          
           $group_no = APISystemCounter::next('stock_transaction_group');
         DB::transaction(function () use ($request, &$results, $group_no) {
          
            $master=VanTransfar::find($request->id);
            $master->status=3;
            $master->save();
           
           foreach($request->input('detail_id') as $key=>$val)
           {
            //send
                $detail = VanTransfarDetail::find($val);
                $detail->convert_qty=$request->input('quantity')[$key];
                $detail->quantity=$request->input('quantity')[$key];
                $detail->status=3;
                $detail->save();

                $storeId=$master->store_id;
                $productId=$detail->item_id;
                $vanId=$master->to_van_id;
                $unitId=$detail->unit;
                $quantityToSubtract=$request->input('quantity')[$key];
                $stock = Stock::subtractStock($storeId,$productId, $vanId, $unitId, $quantityToSubtract);

            $stock_transactions_from = new StockTransaction;
            $stock_transactions_from->in_date =Carbon::now()->toDateString();
            $stock_transactions_from->in_time=date('H:i:s');
            $stock_transactions_from->group_no = $group_no;
            $stock_transactions_from->item_id = $detail->item_id;
            $stock_transactions_from->unit =$detail->unit;
            $stock_transactions_from->in_qty = 0;
            $stock_transactions_from->out_qty = $detail->quantity;
            $stock_transactions_from->converted_in_qty = 0;
            $stock_transactions_from->converted_out_qty = $detail->quantity;
            $stock_transactions_from->invoice_number = $master->invoice_no;
            $stock_transactions_from->transaction_id = $master->id;
            $stock_transactions_from->transaction_type = 'van_transfar';
            $stock_transactions_from->description ='Van Transfar No:'.$master->invoice_no;
            $stock_transactions_from->user_id =$master->user_id;
            $stock_transactions_from->van_id =$master->to_van_id;
            $stock_transactions_from->store_id =$master->store_id;
            $stock_transactions_from->save();



            //recive
            $storeId=$master->store_id;
            $productId=$detail->item_id;
            $vanId=$master->from_van_id;
            $unitId=$detail->unit;
            $quantityToAdd=$request->input('quantity')[$key];
            $stock = Stock::addStock($storeId,$productId, $vanId, $unitId, $quantityToAdd);

        $stock_transactions = new StockTransaction;
        $stock_transactions->in_date =Carbon::now()->toDateString();
        $stock_transactions->in_time=date('H:i:s');
        $stock_transactions->group_no = $group_no;
        $stock_transactions->item_id = $detail->item_id;
        $stock_transactions->unit =$detail->unit;
        $stock_transactions->in_qty = $detail->quantity;
        $stock_transactions->out_qty = 0;
        $stock_transactions->converted_in_qty = $detail->quantity;
        $stock_transactions->converted_out_qty = 0;
        $stock_transactions->invoice_number = $master->invoice_no;
        $stock_transactions->transaction_id = $master->id;
        $stock_transactions->transaction_type = 'van_transfar';
        $stock_transactions->description ='Van Transfar No:'.$master->invoice_no;
        $stock_transactions->user_id =$master->user_id;
        $stock_transactions->van_id =$master->from_van_id;
        $stock_transactions->store_id =$master->store_id;
        $stock_transactions->save();

           }
          
        });
        if($results = VanTransfar::with('detail')->where('id',$request->id)->get()){ 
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
  
    
}
