<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\Schedule;
use App\Mobile\Models\User;
use App\Mobile\Models\Route;
use App\Mobile\Models\Customer;
use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\GoodsOutDetailApi;
use App\Mobile\Models\GoodsOutOrderApi;
use App\Mobile\Models\GoodsOutReturnApi;
use App\Mobile\Models\VisitCustomer;
use App\Mobile\Models\EmargencyJourney;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\WarehouseStockTransaction;
use App\Mobile\Models\Warehouse;
use App\Mobile\Models\DeliveryNote;
use Illuminate\Support\Facades\Auth;
use DB;
use Carbon\Carbon;
use App\Mobile\Models\DayCloseApi;
use App\Mobile\Models\Currancy;
use App\Mobile\Models\PaymentCollectionMasterApi;
use App\Mobile\Models\ExpenseDetail;
class ScheduleController extends Controller
{
    //
    
    public function get_customer_delivery_by_driver(Request $request)
    {
        try {
            $results = GoodsOutOrderApi::join('delivery_note', 'delivery_note.so_id', '=', 'goods_out_order.id')->
            select('goods_out_order.*',
             DB::raw("CONCAT(goods_out_order.invoice_no, ' - ', delivery_note.invoice_no) AS invoice_no"))->with('detail','customer')
                ->Store($request->store_id)
                ->where('delivery_note.driver_id', $request->user_id)
                ->where('goods_out_order.customer_id', $request->customer_id)
                // ->where('so_to_sale', 2)
                ->where('delivery_note.status', '!=',0)
                ->where('delivery_note.deliverd', 0)
                ->orderBy('id', 'ASC')
                ->get();
        
            if ($results->isNotEmpty()) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
        } catch (\Exception $e) {
            // Log the exception
            \Log::error('Error fetching goods out: ' . $e->getMessage());
            return response()->json(['data' => [], 'success' => false, 'messages' => ['Error: ' . $e->getMessage()]]);
        }
        }
        public function get_scheduled_delivery_by_driver_pending(Request $request)
        {
            try {
                $results = GoodsOutOrderApi::join('delivery_note', 'delivery_note.so_id', '=', 'goods_out_order.id')->
                select('goods_out_order.*',
                DB::raw("CONCAT(goods_out_order.invoice_no, ' - ', delivery_note.invoice_no) AS invoice_no"))->with('detail','customer')
                    ->Store($request->store_id)
                    ->where('delivery_note.driver_id', $request->user_id)
                    // ->where('so_to_sale', 2)
                    ->where('delivery_note.delivery_loading', 1)
                    ->where('delivery_note.deliverd', 0)
                    ->orderBy('in_date', 'ASC')
                    ->get();
            
                if ($results->isNotEmpty()) {
                    return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
                } else {
                    return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
                }
            } catch (\Exception $e) {
                // Log the exception
                \Log::error('Error fetching goods out: ' . $e->getMessage());
                return response()->json(['data' => [], 'success' => false, 'messages' => ['Error: ' . $e->getMessage()]]);
            }
            }
            public function get_scheduled_delivery_by_driver_delivered(Request $request)
            {
                try {
                    $results = GoodsOutOrderApi::join('delivery_note', 'delivery_note.so_id', '=', 'goods_out_order.id')->
                    select('goods_out_order.*',
                    DB::raw("CONCAT(goods_out_order.invoice_no, ' - ', delivery_note.invoice_no) AS invoice_no"))->with('detail','customer')
                        ->Store($request->store_id)
                        ->where('delivery_note.driver_id', $request->user_id)
                        // ->where('so_to_sale', 3)
                        ->where('delivery_note.status', '!=',0)
                        ->where('delivery_note.deliverd', 1)
                        ->orderBy('in_date', 'DESC')
                        ->get();
                
                    if ($results->isNotEmpty()) {
                        return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
                    } else {
                        return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
                    }
                } catch (\Exception $e) {
                    // Log the exception
                    \Log::error('Error fetching goods out: ' . $e->getMessage());
                    return response()->json(['data' => [], 'success' => false, 'messages' => ['Error: ' . $e->getMessage()]]);
                }
                }
                public function get_scheduled_delivery_by_driver_all(Request $request)
                {
                    try {
                        $results = GoodsOutOrderApi::join('delivery_note', 'delivery_note.so_id', '=', 'goods_out_order.id')->
                        select('goods_out_order.*',
                        DB::raw("CONCAT(goods_out_order.invoice_no, ' - ', delivery_note.invoice_no) AS invoice_no"))->with('detail','customer')
                            ->Store($request->store_id)
                            ->where('delivery_note.driver_id', $request->user_id)
                            // ->where('so_to_sale','>',1)
                            ->where('delivery_note.status', '!=',0)
                            ->orderBy('in_date', 'ASC')
                            ->get();
                    
                        if ($results->isNotEmpty()) {
                            return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
                        } else {
                            return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
                        }
                    } catch (\Exception $e) {
                        // Log the exception
                        \Log::error('Error fetching goods out: ' . $e->getMessage());
                        return response()->json(['data' => [], 'success' => false, 'messages' => ['Error: ' . $e->getMessage()]]);
                    }
                    }
           
    public function get_scheduled_delivery_customer_by_driver_with_date(Request $request)
    {
        try {
            $store_id=$request->store_id;
            $user_id=$request->user_id;
             $date=$request->date;
            $carbonDate = Carbon::parse($date);
            $schedule = GoodsOutOrderApi::join('delivery_note', 'delivery_note.so_id', '=', 'goods_out_order.id')->
            where('delivery_note.schedule_date',$date)->Store($request->store_id)
            ->where('delivery_note.driver_id',$user_id)
            ->where('delivery_note.deliverd',0)->where('delivery_note.status',1) ->where('delivery_note.delivery_loading', 1)->pluck('goods_out_order.customer_id');
            $perPage = 15; 
            $customer=Customer::Store($request->store_id)->whereIn('id',$schedule)->get();
            $results = $customer->map(function ($customer) use($request){
                return [
                    'id' => $customer->id,
                     'name' => $customer->name,
                     'code' => $customer->code,
                      'address' => $customer->address,
                      'contact_number'=>$customer->contact_number,
                      'whatsapp_number'=>$customer->whatsapp_number,
                      'email'=>$customer->email,
                       'trn'=>$customer->trn,
                       'cust_image'=>$customer->cust_image,
                       'payment_terms'=>$customer->payment_terms,
                       'credit_limit'=>0,
                       'credit_days'=>0,
                       'location'=>$customer->location,
                       'route_id'=>0,
                       'province_id'=>0,
                       'store_id'=>0,
                       'status'=>0,
                       'created_at'=>'',
                       'updated_at'=>'',
                       'deleted_at'=>'',
                       'erp_customer_code'=>'',
               
                    ];
            });
            if($results){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Found']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
        } 
           
    
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }
        }
    
        
        public function get_emargency_scheduled_customer_by_user_with_date(Request $request)
        {
            try {
               
                $store_id=$request->store_id;
                $user_id=$request->user_id;
                $date=$request->date;
              
           $schedule = EmargencyJourney::where('in_date',$date)->Store($request->store_id)->User($request->user_id)->pluck('customer_id');
           $perPage = 15; 
           $customer=Customer::Store($request->store_id)->whereIn('id',$schedule)->get();
           $results = $customer->map(function ($customer) use($request){
             $day_count=0;
            $sa_count=GoodsOutApi::CustomerData($customer->id)->Indate($request->date)->count('id');
            $so_count=GoodsOutOrderApi::CustomerData($customer->id)->Indate($request->date)->count('id');
            $sr_count=GoodsOutReturnApi::CustomerData($customer->id)->Indate($request->date)->count('id');
            $vs_count=VisitCustomer::CustomerData($customer->id)->Indate($request->date)->count('id');
            $day_count=$sa_count+$so_count+$sr_count+$vs_count;
            if($day_count>0){$visit='Complete';}else{$visit='Pending';}
            return [
                'id' => $customer->id,
                 'name' => $customer->name,
                 'code' => $customer->code,
                  'address' => $customer->address,
                  'contact_number'=>$customer->contact_number,
                  'whatsapp_number'=>$customer->whatsapp_number,
                  'email'=>$customer->email,
                   'trn'=>$customer->trn,
                   'cust_image'=>$customer->cust_image,
                   'payment_terms'=>$customer->payment_terms,
                   'credit_limit'=>0,
                   'credit_days'=>0,
                   'location'=>$customer->location,
                   'route_id'=>0,
                   'province_id'=>0,
                   'store_id'=>0,
                   'status'=>0,
                   'created_at'=>'',
                   'updated_at'=>'',
                   'deleted_at'=>'',
                   'erp_customer_code'=>'',
                   'Building'=>$customer->Building,
                   'Flat_no'=>$customer->Flat_no,
                   'visit'=>$visit,
                ];
            });
            if($results){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Found']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
        } 
           
    
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }
        }
    
    public function get_scheduled_customer_by_user_with_date(Request $request)
    {
        try {
           
            $store_id=$request->store_id;
            $user_id=$request->user_id;
            $date=$request->date;
            $carbonDate = Carbon::parse($date);
             $weekDay= $carbonDate->format('l');
   
            $dayOfWeek = $carbonDate->dayOfWeek; // 0 (for Sunday) through 6 (for Saturday)
            $firstDayOfMonth = $carbonDate->copy()->startOfMonth();
            
             // Find the first occurrence of the specific day of the week in the month
        $firstOccurrence = $firstDayOfMonth->copy();
        if ($firstOccurrence->dayOfWeek != $dayOfWeek) {
            $firstOccurrence = $firstDayOfMonth->copy()->next($dayOfWeek);
        }

        // Calculate the occurrence number
        $occurrence = 1;
        while ($firstOccurrence->lessThan($carbonDate)) {
            $firstOccurrence->addWeek();
            $occurrence++;
        }

        // Check if the given date is exactly the first occurrence
        if ($firstOccurrence->eq($carbonDate)) {
           
             $occurrence;
        }
      
        // If the given date is past the first occurrence but in the same week, return the calculated occurrence
        $day='sun';
        if($weekDay=='Monday'){$day='mon';}
        if($weekDay=='Tuesday'){$day='tue';}
        if($weekDay=='Wednesday'){$day='wed';}
        if($weekDay=='Thursday'){$day='thu';}
        if($weekDay=='Friday'){$day='fri';}
        if($weekDay=='Saturday'){$day='sat';}
        if($weekDay=='Sunday'){$day='sun';}
        $week='week1_';
        if($occurrence==1){$week='week1_';}
        if($occurrence==2){$week='week2_';}
        if($occurrence==3){$week='week3_';}
        if($occurrence==4){$week='week4_';}
        if($occurrence==5){$week='week5_';}
          $column=$week.$day;
           $schedule = Schedule::where($column,'checked')->Store($request->store_id)->User($request->user_id)->pluck('customer_id');
       $perPage = 15; 
       $customer=Customer::Store($request->store_id)->whereIn('id',$schedule)->get();
       $results = $customer->map(function ($customer) use($request){
         $day_count=0;
        $sa_count=GoodsOutApi::CustomerData($customer->id)->Indate($request->date)->count('id');
        $so_count=GoodsOutOrderApi::CustomerData($customer->id)->Indate($request->date)->count('id');
        $sr_count=GoodsOutReturnApi::CustomerData($customer->id)->Indate($request->date)->count('id');
        $vs_count=VisitCustomer::CustomerData($customer->id)->Indate($request->date)->count('id');
        $day_count=$sa_count+$so_count+$sr_count+$vs_count;
        if($day_count>0){$visit='Complete';}else{$visit='Pending';}
        return [
            'id' => $customer->id,
             'name' => $customer->name,
             'code' => $customer->code,
              'address' => $customer->address,
              'contact_number'=>$customer->contact_number,
              'whatsapp_number'=>$customer->whatsapp_number,
              'email'=>$customer->email,
               'trn'=>$customer->trn,
               'cust_image'=>$customer->cust_image,
               'payment_terms'=>$customer->payment_terms,
               'credit_limit'=>0,
               'credit_days'=>0,
               'location'=>$customer->location,
               'route_id'=>0,
               'province_id'=>0,
               'store_id'=>0,
               'status'=>0,
               'created_at'=>'',
               'updated_at'=>'',
               'deleted_at'=>'',
               'erp_customer_code'=>'',
               'Building'=>$customer->Building,
               'Flat_no'=>$customer->Flat_no,
               'visit'=>$visit,
            ];
        });
        if($results){ 
            return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data Found']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    } 
       

    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }

    public function update(Request $request)
    {
        //  return $request->all();
        $validated = $request->validate([
            'shops' => 'required|array',
            'shops.*.week1' => 'array',
            'shops.*.week2' => 'array',
            'shops.*.week3' => 'array',
            'shops.*.week4' => 'array',
            'shops.*.week5' => 'array',
        ]);

        // Process the validated data
        $shops = $validated['shops'];
        try {
            DB::table('schedule')->where('route_id', $request->route_id)->where('user_id', $request->user_id)->delete();
            foreach ($shops as $shopId => $weeks) {
               $shopId=$shopId;
            //   return $shopId;
            DB::table('schedule')->where('customer_id', $shopId)->delete();

                $schedule_new = new Schedule();
                $schedule_new->customer_id = $shopId;
                $schedule_new->route_id=$request->route_id;
                $schedule_new->user_id=$request->user_id;
                $schedule_new->store_id=Auth::user()->store_id;
                $schedule_new->save();

               

                foreach ($weeks as $week => $days) {
                    $week=$week;
                   
                    foreach ($days as $day => $status) {
                        $day=$day;
                        $status=$status;
                        $week_day=$week.'_'.$day;
                        $schedule = Schedule::where('customer_id', $shopId)
                           ->where('route_id', $request->route_id)
                           ->where('user_id', $request->user_id)
                           ->first();
                          $schedule->$week_day='checked';
                           $schedule->save();

                    }
                }
            }



    
    
            return redirect('schedule');
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delivery_loading_pending(Request $request)
        {
            try {
                $results = GoodsOutOrderApi::join('delivery_note', 'delivery_note.so_id', '=', 'goods_out_order.id')
                ->select('goods_out_order.*',
                DB::raw("CONCAT(goods_out_order.invoice_no, ' - ', delivery_note.invoice_no) AS invoice_no"))->
                with('detail','customer')
                    ->Store($request->store_id)
                    ->where('delivery_note.driver_id', $request->user_id)
                    // ->where('so_to_sale', 2)
                    ->where('delivery_note.status', '!=',0)
                     ->where('delivery_note.delivery_loading', 0)
                    ->orderBy('in_date', 'ASC')
                    ->get();
            
                if ($results->isNotEmpty()) {
                    return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
                } else {
                    return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
                }
            } catch (\Exception $e) {
                // Log the exception
                \Log::error('Error fetching goods out: ' . $e->getMessage());
                return response()->json(['data' => [], 'success' => false, 'messages' => ['Error: ' . $e->getMessage()]]);
            }
            }
    public function delivery_driver_confirm(Request $request)
    {
        try {
            $results=DeliveryNote::where('so_id',$request->id)
            ->where('delivery_loading',0)->first();
            // $results = GoodsOutOrderApi::find($request->id);
            $results->delivery_loading=1;
            $results->save();
            // $requestDetail=GoodsOutDetailApi::where('goods_out_id',$request->id)->get();
           
            // $warehousegroup_no = WarehouseStockTransaction::orderBy('id','desc')->max('group_no');
            // $warehousegroup_no += 1;
             
            // foreach($requestDetail as $detail)
            // {
                // return $detail;
                // $baseProductDetail=ProductDetail::where('product_id',$detail->item_id)->where('base_unit','YES')->first();
                // $productDetail=ProductDetail::where('product_id',$detail->item_id)->where('unit',$detail->unit)->first();
                // if($productDetail->base_unit=='YES'){
                //     $quantityToAdd=$detail->quantity;
                //     $unitId=$detail->unit;
                // }else{
                //     $quantityToAdd=$detail->quantity*$productDetail->qty;
                //     $unitId=$baseProductDetail->unit;
                // }
                // $storeId=$results->store_id;
                // $productId=$detail->item_id;
                // $vanId=$results->van_id;

            // $warehouse=Warehouse::where('type','Normal')->where('store_id',$results->store_id)->first();
            // if($warehouse){
            // $stock_transactions = new WarehouseStockTransaction;
            // $stock_transactions->in_date =Carbon::now()->toDateString();
            // $stock_transactions->in_time=date('H:i:s');
            // $stock_transactions->group_no = $warehousegroup_no;
            // $stock_transactions->item_id =$detail->item_id;
            // $stock_transactions->unit =$unitId;
            // $stock_transactions->in_qty = 0;
            // $stock_transactions->out_qty = $quantityToAdd;
            // $stock_transactions->converted_in_qty = 0;
            // $stock_transactions->converted_out_qty = $quantityToAdd;
            // $stock_transactions->invoice_number =  $results->invoice_no;
            // $stock_transactions->transaction_id = $results->id;
            // $stock_transactions->transaction_type = 'Sales';
            // $stock_transactions->description ='Sales No:'.$results->invoice_no;
            // $stock_transactions->user_id =$results->user_id;
            // $stock_transactions->warehouse_id =$warehouse->id;
            // $stock_transactions->store_id =$results->store_id;
            // $stock_transactions->save();
            // }
            // }
            if ($results) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    public function delivery_driver_confirm_report(Request $request)
    {
        try {

            $results = GoodsOutApi::with('driver')->where('store_id',$request->store_id)->where('so_to_sale',2)->where('delivery_loading',1)->Driver($request->user_id)->orderBy('id','desc')->get();
           
            if ($results->isNotEmpty()) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data Found']]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
            
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    public function second_dashbord(Request $request)
    {
        try {
            // Input parameters
            $store_id = $request->store_id;
            $user_id = $request->user_id;
            $date = $request->date;
            $carbonDate = Carbon::parse($date);
            $weekDay = $carbonDate->format('l');
            $dayOfWeek = $carbonDate->dayOfWeek; // 0 (for Sunday) through 6 (for Saturday)
            $firstDayOfMonth = $carbonDate->copy()->startOfMonth();
    
            // Calculate the occurrence of the weekday in the month
            $firstOccurrence = $firstDayOfMonth->copy();
            if ($firstOccurrence->dayOfWeek != $dayOfWeek) {
                $firstOccurrence = $firstDayOfMonth->copy()->next($dayOfWeek);
            }
            $occurrence = 1;
            while ($firstOccurrence->lessThan($carbonDate)) {
                $firstOccurrence->addWeek();
                $occurrence++;
            }
    
            // Determine week-day column name
            $dayMapping = [
                'Monday' => 'mon',
                'Tuesday' => 'tue',
                'Wednesday' => 'wed',
                'Thursday' => 'thu',
                'Friday' => 'fri',
                'Saturday' => 'sat',
                'Sunday' => 'sun',
            ];
            $weekPrefix = 'week' . $occurrence . '_';
            $column = $weekPrefix . $dayMapping[$weekDay] ?? 'sun';
    
            // Today's Schedule
            $todayScheduleCustomers = Schedule::where($column, 'checked')
                ->Store($store_id)
                ->User($user_id)
                ->pluck('customer_id');
    
            $todayCompleted = $this->getCustomerActivityCount($todayScheduleCustomers, $date);
            $todayTotal = count($todayScheduleCustomers);
    
            // Emergency's Schedule
            $emergencyScheduleCustomers = EmargencyJourney::where('in_date', $date)
                ->Store($store_id)
                ->User($user_id)
                ->pluck('customer_id');
    
            $emergencyCompleted = $this->getCustomerActivityCount($emergencyScheduleCustomers, $date);
            $emergencyTotal = count($emergencyScheduleCustomers);
            
            $couponSale = 1000; // Example value
            $usedCoupons = 10;
            $expenses = 500;
            $filledBottle = 30;
            $emptyBottle = 15;
             $currencyDecimals=$this->resolveCurrencyDecimals($request->store_id);
              $last_day_balance = DayCloseApi::where('store_id',$request->store_id)
            ->where('user_id',$request->user_id)
            // ->where('van_id',$request->van_id)
            ->where('approvel',1)
            ->orderBy('id','DESC')
            ->first();
            
        if($last_day_balance) {
            $lastDayBalance = $last_day_balance->balance_cash_in_hand;
        } else {
            $lastDayBalance = 0;
            $openingCash = DB::table('salesman_opening_cash')
                ->where('user_id',$request->user_id)
                ->where('store_id',$request->store_id)
                ->where('is_used',0)
                ->orderBy('id','asc')
                ->first();
            if($openingCash) {
                $lastDayBalance = round(floatval($openingCash->opening_cash), $currencyDecimals);
            }
        }
        
        // Get today's collections and expenses
        $collectionCash = round(PaymentCollectionMasterApi::where('day_close',0)
        ->where('user_id',$request->user_id)
        ->where('store_id',$request->store_id)
        ->where('status',2)->sum('total_amount'), $currencyDecimals);
            
        $expense = round(ExpenseDetail::where('day_close',0)->where('user_id',$request->user_id)
        ->where('store_id',$request->store_id)
        ->where('status','Approved')
        ->sum('total_amount'), $currencyDecimals);
        
        // Calculate current cash in hand (Last day balance + today's collections - today's expenses)
        $cashInHand = floatval($lastDayBalance) + floatval($collectionCash) - floatval($expense);
        
            $cashSale = 1500;
            $creditSale = 500;
            $amountPending = 300;
            $amountCollected = 2000;
             $totalSale = GoodsOutApi::where('store_id', $store_id)
            ->where('user_id', $user_id)
            ->where('status', 2)
            ->where('in_date', Carbon::parse($date)->toDateString())
            ->sum('grand_total');

            // =============================================================
// NEW CALCULATIONS FOR VISIT, ORDERS, INVOICE, COLLECTION
// =============================================================

// 1. VISIT COUNT = VisitCustomer count + GoodsOutOrderApi count + GoodsOutApi count
$visitCount = VisitCustomer::where('store_id', $store_id)
    ->where('user_id', $user_id)
    ->where('in_date', Carbon::parse($date)->toDateString())
    ->count();
    
$ordersCount = GoodsOutOrderApi::where('store_id', $store_id)
    ->where('user_id', $user_id)
    ->where('in_date', Carbon::parse($date)->toDateString())
    ->where('status', 2)
    ->count();
    
$invoiceCount = GoodsOutApi::where('store_id', $store_id)
    ->where('user_id', $user_id)
    ->where('in_date', Carbon::parse($date)->toDateString())
    ->where('status', 2)
    ->count();
    
$totalVisitCount = $visitCount + $ordersCount + $invoiceCount;

// 2. ORDERS = GoodsOutOrderApi count
$orderCount = GoodsOutOrderApi::where('store_id', $store_id)
    ->where('user_id', $user_id)
    ->where('in_date', Carbon::parse($date)->toDateString())
    ->where('status', 2)
    ->count();

// 3. INVOICE = GoodsOutApi count
$invoiceTotalCount = GoodsOutApi::where('store_id', $store_id)
    ->where('user_id', $user_id)
    ->where('in_date', Carbon::parse($date)->toDateString())
    ->where('status', 2)
    ->count();
                $collection=round(PaymentCollectionMasterApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('collection_type','Cash')->where('status',2)->sum('total_amount'), $currencyDecimals);

            // API Response
            return response()->json([
                'data' => [
                    'todays_schedule' => [
                        'completed' => $todayCompleted,
                        'total' => $todayTotal,
                    ],
                    'emergency_schedule' => [
                        'completed' => $emergencyCompleted,
                        'total' => $emergencyTotal,
                    ],
                    'coupon_sale' => $couponSale,
                    'used_coupons' => $usedCoupons,
                    'expenses' => $expenses,
                    'filled_bottle' => $filledBottle,
                    'empty_bottle' => $emptyBottle,
                    'cash_in_hand' => $cashInHand,
                    'cash_sale' => $cashSale,
                    'credit_sale' => $creditSale,
                    'amount_pending' => $amountPending,
                    'amount_collected' => $amountCollected,
                    'total_sale' => $totalSale,
                    'visit' => $totalVisitCount,
'orders' => $orderCount,
'invoice' => $invoiceTotalCount,
'collection' => $collection,
                ],
                'success' => true,
                'messages' => ['Data Found'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Error: ' . $e->getMessage()],
            ]);
        }
    }
    
    /**
     * Helper function to calculate the completed activities for a list of customers.
     */
    private function getCustomerActivityCount($customerIds, $date)
    {
        return Customer::whereIn('id', $customerIds)
            ->get()
            ->filter(function ($customer) use ($date) {
                $sa_count = GoodsOutApi::CustomerData($customer->id)->Indate($date)->count('id');
                $so_count = GoodsOutOrderApi::CustomerData($customer->id)->Indate($date)->count('id');
                $sr_count = GoodsOutReturnApi::CustomerData($customer->id)->Indate($date)->count('id');
                $vs_count = VisitCustomer::CustomerData($customer->id)->Indate($date)->count('id');
                return ($sa_count + $so_count + $sr_count + $vs_count) > 0;
            })
            ->count();
    }
    
     private function resolveCurrencyDecimals($storeId)
    {
        static $storeDefaults = [];

        if (!array_key_exists($storeId, $storeDefaults)) {
            $storeDefaults[$storeId] = Currancy::where('store_id', $storeId)
                ->where('is_default', 1)
                ->value('no_of_decimals');
        }

        return (int) ($storeDefaults[$storeId] ?? 2);
    }
}
