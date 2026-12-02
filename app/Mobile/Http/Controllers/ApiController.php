<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\ExternalCustomer;
use App\Http\Requests\ExternalCustomerRequest;
use App\Mobile\Models\ExternalProduct;
use App\Mobile\Models\ExternalStock;
use App\Mobile\Models\Customer;
use App\Mobile\Models\Product;
use DB;
class ApiController extends Controller
{
    //
    public function add_customer(ExternalCustomerRequest $request)
    {
        // return $request->all();
      
        try {

            DB::transaction(function () use ($request,&$results) {
                $results=ExternalCustomer::create_customer($request);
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
    public function add_stock(Request $request)
    {
        // return $request->all();
      
        try {

            DB::transaction(function () use ($request,&$results) {
                $results=ExternalStock::create_stock($request);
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
    public function add_product_master(Request $request)
    {
        // return $request->all();
      
        try {

            DB::transaction(function () use ($request,&$results) {
                $results=ExternalProduct::create_product($request);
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
