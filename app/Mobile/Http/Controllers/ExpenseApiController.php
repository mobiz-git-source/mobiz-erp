<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\ExpenseDetail;
use App\Mobile\Models\ExpenseMaster;
use DB;
class ExpenseApiController extends Controller
{
    //
    public function get_expense_master(Request $request)
    {
        
        try {
           
            $results = ExpenseMaster::store($request->store_id)->orderBy('id', 'desc')->get();

            if ($results->isNotEmpty()) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => []]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }

    
    //     public function store(Request $request)
    // {
    //     try {
    //     //   return $request->all();
          
    //     DB::transaction(function () use ($request,&$results) {
    //         $results=ExpenseDetail::create_expense($request);
          
    //     });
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


public function store(Request $request)
{ 
    try {
        $results = null;
        
        // Start transaction manually
        DB::beginTransaction();

        $data = $request->all();

        // Only convert van_id to 0 if it's null, "null", or empty
        $data['van_id'] = ($request->van_id === "null" || $request->van_id === null || $request->van_id === "") 
            ? 0 
            : (int)$request->van_id;
        
        // Pass the original request object to preserve uploaded files
        $results = ExpenseDetail::create_expense($request);

        // If everything is successful, commit the transaction
        DB::commit();

        if ($results) {
            // (2026-12-09) tell the people who approve expenses
            $first = $results instanceof \Illuminate\Support\Collection ? $results->first() : (is_array($results) ? ($results[0] ?? null) : $results);
            \App\Mobile\Services\AppAlerts::toApprovers('expense', (int) $request->store_id, (int) $request->user_id,
                'Expense to approve',
                \App\Mobile\Services\AppAlerts::name((int) $request->user_id) . ' sent an expense'
                    . (data_get($first, 'invoice_no') ? ' ' . data_get($first, 'invoice_no') : '')
                    . (data_get($first, 'amount') !== null ? ' of ' . number_format((float) data_get($first, 'amount'), 2) : '') . '. Approve it on the web.',
                ['id' => (string) (data_get($first, 'id') ?? ''), 'invoice_no' => (string) (data_get($first, 'invoice_no') ?? '')]);
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => ['Data Inserted Successfully']
            ]);
        } else {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['No data inserted']
            ]);
        }

    } catch (\Exception $e) {
        // Rollback the transaction on error
        DB::rollBack();
        
        \Log::error('Expense Store Error: ' . $e->getMessage());
        \Log::error('Expense Store Trace: ' . $e->getTraceAsString());

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Error occurred while processing your request: ' . $e->getMessage()]
        ]);
    }
}

            public function get_expense_detail(Request $request)
    {
        
        try {
            if($results = ExpenseDetail::with('expense','documents')->Store($request->store_id)->where('user_id',$request->user_id)->orderBy('id','desc')->get())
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
    public function get_expense_detail_api(Request $request)
    {
        
        try {
            $perPage = $request->input('per_page', 15);
            if($results = ExpenseDetail::with('expense','documents')->Store($request->store_id)->where('user_id',$request->user_id)->orderBy('id','desc')->paginate($perPage))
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
  
    public function get_pending_expense(Request $request)
    {
        
        try {
            if($results = ExpenseDetail::Store($request->store_id)->User($request->user_id)->where('status','Pending')->count('id'))
            {
            return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
            }
            else{
                return response()->json(['data'=>0,'success'=>true,'messages'=>['No data found']]);
            }

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    
      
}
