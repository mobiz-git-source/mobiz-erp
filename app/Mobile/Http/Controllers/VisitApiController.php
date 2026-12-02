<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\VisitReason;
use App\Mobile\Models\VisitCustomer;
use DB;
class VisitApiController extends Controller
{
    //
    public function get_visit_reason(Request $request)
    {
        
        try {
            if($results = VisitReason::Store($request->store_id)->Visit()->orderBy('id','desc')->get())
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
        public function get_non_visit_reason(Request $request)
    {
        
        try {
            if($results = VisitReason::Store($request->store_id)->NonVisit()->orderBy('id','desc')->get())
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
        //   return $request->all();
          
        DB::transaction(function () use ($request,&$results) {
            $results=VisitCustomer::create_visit($request);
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
            public function get_customer_visit(Request $request)
    {
        
        try {
            if($results = VisitCustomer::with('reason','customer')->Store($request->store_id)->orderBy('id','desc')->get())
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
    
    
      
}
