<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\CustomerGroup;
use App\Mobile\Models\GroupChequeCollection;
use Carbon\Carbon;
use DB;
class CustomerGroupApiController extends Controller
{
    //
    public function get_group(Request $request)
    {
        
        try {
            if($results = CustomerGroup::where('store_id',$request->store_id)->orderBy('id','desc')->get())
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
    public function cheque_collection_index(Request $request)
    {
        
        try {
            
            if($results = GroupChequeCollection::with(['store','van','user','customergroup','customer' => fn ($q) => $q->where('store_id', (int) $request->store_id)])->where('store_id',$request->store_id)   /* (2026-12-01) customer: this company's only */->orderBy('id','desc')->get())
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
    
    public function check_group_post(Request $request)
    {
        try {
        //   return $request->all();
          
        DB::transaction(function () use ($request,&$results) {
            $results=GroupChequeCollection::create_cheque($request);
          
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
}
