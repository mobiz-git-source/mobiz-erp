<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\GoodsOutOrderApi;
use App\Mobile\Models\GoodsOutOrderDetailApi;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\PaymentCollectionApi;
use App\Mobile\Models\User;
use DB;
use App\Mobile\Models\ProformaOrderApi;
use App\Mobile\Models\MerchandiseOrderApi;
class GoodsOutOrderApiController extends Controller
{
    public function index(Request $request)
{
    try {
        $user = User::find($request->user_id);
        
        // Base query with scope
        $query = GoodsOutOrderApi::with('detail', 'customer')
                    ->last15Days()
                    ->Store($request->store_id)
                    ->orderBy('id', 'desc');

        if ($user->rol_id == 5) {
            $results = $query->where('user_id', $request->user_id)->get();
        } elseif ($user->rol_id == 7) {
            $results = $query->get();
        } else {
            $results = $query->Van($request->van_id)->get();
        }

        if ($results->count() > 0) {
            return response()->json(['data' => $results, 'success' => true, 'messages' => []]);
        } else {
            return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
        }

    } catch (\Exception $e) {
        return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]]);
    }
}
    //
    // public function index(Request $request)
    // {
        
    //     try {
    //         $user=User::find($request->user_id);
    //         if($user->rol_id==5)
    //         {
    //             if($results = GoodsOutOrderApi::with('detail','customer')->Store($request->store_id)->where('user_id',$request->user_id)->orderBy('id','desc')->get())
    //             {
    //             return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
    //             }
    //             else{
    //                 return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
    //             } 
    //         }
    //         if($user->rol_id==7)
    //         {
    //             if($results = GoodsOutOrderApi::with('detail','customer')->Store($request->store_id)->orderBy('id','desc')->get())
    //             {
    //             return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
    //             }
    //             else{
    //                 return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
    //             } 
    //         }
    //         if($results = GoodsOutOrderApi::with('detail','customer')->Store($request->store_id)->Van($request->van_id)->orderBy('id','desc')->get())
    //         {
    //         return response()->json(['data'=>$results,'success'=>true,'messages'=>[]]);
    //         }
    //         else{
    //             return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
    //         }

    // } catch (\Exception $e) {
    //     return \App\Mobile\Support\ApiReply::error($e);
    //   }
    // }

    public function status(Request $request)
    {
        try {
            $data = DB::table('goods_out_order as go')
                ->select(
                    'go.invoice_no',
                    'go.id',
                    DB::raw("
                        CASE 
                            WHEN go.status = 0 THEN 'Cancelled'
                            WHEN dn.deliverd = 1 THEN 'Delivered'
                            WHEN dn.convert_to_sale = 1 THEN 'Invoiced'
                            WHEN pl.status = 1 THEN 'Picking'
                            ELSE 'Pending'
                        END AS status
                    ")
                )
                ->leftJoin('delivery_note as dn', function ($join) {
                    $join->on('go.id', '=', 'dn.so_id')
                         ->on('go.store_id', '=', 'dn.store_id')
                         ->where('dn.status', '=', 1);
                })
                ->leftJoin('pick_list_detail as pl', function ($join) {
                    $join->on('go.id', '=', 'pl.so_id')
                         ->on('go.store_id', '=', 'pl.store_id')
                         ->where('pl.status', '=', 1);
                    // Uncomment below if you only want rn = 1
                    // ->where('pl.rn', '=', 1);
                })
                ->where('go.id', $request->id)
                ->orderByDesc('go.id')
                ->get();
    
            return response()->json(['data' => $data, 'success' => true, 'messages' => []]);
    
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
    


    public function store(Request $request)
    {
        try {
          
          
        DB::transaction(function () use ($request,&$results) {
            $results=GoodsOutOrderApi::create_van_sales_order($request);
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

    public function proformaOrderstore(Request $request)
{
    try {
        DB::transaction(function () use ($request, &$results) {
            $results = ProformaOrderApi::create_proforma_order($request);
        });

        if ($results) {
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => ['Data Inserted']
            ]);
        }

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['No data Inserted']
        ]);
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
    }
}

public function merchandiseOrderstore(Request $request)
{
    try {
        DB::transaction(function () use ($request, &$results) {
            $results = MerchandiseOrderApi::create_merchandise_order($request);
        });

        if ($results) {
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => ['Data Inserted']
            ]);
        }

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['No data Inserted']
        ]);
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
    }
}

     public function get_sales_order_invoice(Request $request)
    {
        
        try {
            if($results = GoodsOutOrderApi::with('store','detail','customer','van','user')->find($request->id))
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


       public function proforma_index(Request $request)
{
    try {
        $user = User::find($request->user_id);
        
        // Base query with scope
        $query = ProformaOrderApi::with('detail', 'customer')
                    ->last15Days()
                    ->Store($request->store_id)
                    ->orderBy('id', 'desc');

        if ($user->rol_id == 5) {
            $results = $query->where('user_id', $request->user_id)->get();
        } elseif ($user->rol_id == 7) {
            $results = $query->get();
        } else {
            $results = $query->Van($request->van_id)->get();
        }

        if ($results->count() > 0) {
            return response()->json(['data' => $results, 'success' => true, 'messages' => []]);
        } else {
            return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
        }

    } catch (\Exception $e) {
        return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]]);
    }
}


  public function proforma_status(Request $request)
    {
        try {
            $data = DB::table('proforma_order as go')
                ->select(
                    'go.invoice_no',
                    'go.id',
                    DB::raw("
                        CASE 
                            WHEN go.status = 0 THEN 'Cancelled'
                            WHEN dn.deliverd = 1 THEN 'Delivered'
                            WHEN dn.convert_to_sale = 1 THEN 'Invoiced'
                            WHEN pl.status = 1 THEN 'Picking'
                            ELSE 'Pending'
                        END AS status
                    ")
                )
                ->leftJoin('delivery_note as dn', function ($join) {
                    $join->on('go.id', '=', 'dn.so_id')
                         ->on('go.store_id', '=', 'dn.store_id')
                         ->where('dn.status', '=', 1);
                })
                ->leftJoin('pick_list_detail as pl', function ($join) {
                    $join->on('go.id', '=', 'pl.so_id')
                         ->on('go.store_id', '=', 'pl.store_id')
                         ->where('pl.status', '=', 1);
                    // Uncomment below if you only want rn = 1
                    // ->where('pl.rn', '=', 1);
                })
                ->where('go.id', $request->id)
                ->orderByDesc('go.id')
                ->get();
    
            return response()->json(['data' => $data, 'success' => true, 'messages' => []]);
    
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

         public function get_proforma_order_print(Request $request)
    {
        
        try {
            if($results = ProformaOrderApi::with('store','detail','customer','van','user')->find($request->id))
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



           public function merchandise_index(Request $request)
{
    try {
        $user = User::find($request->user_id);
        
        // Base query with scope
        $query = MerchandiseOrderApi::with('detail', 'customer')
                    ->last15Days()
                    ->Store($request->store_id)
                    ->orderBy('id', 'desc');

        if ($user->rol_id == 5) {
            $results = $query->where('user_id', $request->user_id)->get();
        } elseif ($user->rol_id == 7) {
            $results = $query->get();
        } else {
            $results = $query->Van($request->van_id)->get();
        }

        if ($results->count() > 0) {
            return response()->json(['data' => $results, 'success' => true, 'messages' => []]);
        } else {
            return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
        }

    } catch (\Exception $e) {
        return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]]);
    }
}


  public function merchandise_status(Request $request)
    {
        try {
            $data = DB::table('merchandise_order as go')
                ->select(
                    'go.invoice_no',
                    'go.id',
                    DB::raw("
                        CASE 
                            WHEN go.status = 0 THEN 'Cancelled'
                            WHEN dn.deliverd = 1 THEN 'Delivered'
                            WHEN dn.convert_to_sale = 1 THEN 'Invoiced'
                            WHEN pl.status = 1 THEN 'Picking'
                            ELSE 'Pending'
                        END AS status
                    ")
                )
                ->leftJoin('delivery_note as dn', function ($join) {
                    $join->on('go.id', '=', 'dn.so_id')
                         ->on('go.store_id', '=', 'dn.store_id')
                         ->where('dn.status', '=', 1);
                })
                ->leftJoin('pick_list_detail as pl', function ($join) {
                    $join->on('go.id', '=', 'pl.so_id')
                         ->on('go.store_id', '=', 'pl.store_id')
                         ->where('pl.status', '=', 1);
                    // Uncomment below if you only want rn = 1
                    // ->where('pl.rn', '=', 1);
                })
                ->where('go.id', $request->id)
                ->orderByDesc('go.id')
                ->get();
    
            return response()->json(['data' => $data, 'success' => true, 'messages' => []]);
    
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }


public function get_merchandise_print(Request $request)
{
    try {
        $results = MerchandiseOrderApi::with([
            'store',
            'detail',
            'customer',
            'van',
            'user'
        ])->find($request->id);

        if (!$results) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['No data found']
            ], 404);
        }

        return response()->json([
            'data' => $results,
            'success' => true,
            'messages' => []
        ]);

    } catch (\Throwable $e) {
        \Log::error('Merchandise print error', [
            'id' => $request->id,
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine()
        ]);

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Unable to retrieve merchandise print data']
        ], 500);
    }
}



    

}
