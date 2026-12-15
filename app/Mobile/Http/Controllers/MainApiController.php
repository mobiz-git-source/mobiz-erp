<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Mobile\Models\Customer;
use App\Mobile\Models\Product;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\RouteAssign;
use App\Mobile\Models\ProductType;
use App\Mobile\Models\Store;
use App\Mobile\Models\Route;
use App\Mobile\Models\Province;
use App\Mobile\Models\ApiInvoiceNumber;
use App\Mobile\Models\ReturnType;
use App\Mobile\Models\Van;
use App\Mobile\Models\VisitCustomer;
use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\GoodsOutOrderApi;
use App\Mobile\Models\GoodsOutReturnApi;
use App\Mobile\Models\PaymentCollectionMasterApi;
use App\Mobile\Models\DayCloseApi;
use App\Mobile\Models\CheckInAndOut;
use App\Mobile\Models\StockTransaction;
use App\Mobile\Models\PaymentVoucher;
use App\Mobile\Models\CustomerDelivery;
use App\Mobile\Models\ExpenseDetail;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\InternalCustomerTally;
use App\Mobile\Models\Currancy;
use App\Mobile\Models\GroupChequeCollection;
use App\Mobile\Models\User;
use App\Mobile\Models\PettyCash;
use App\Mobile\Models\InvoiceOutstandingApi;
use DB;
use App\Helper\File;
class MainApiController extends Controller
{
      use File;
    public function manager_dashboard(Request $request)
    {
        // (2026-12-06) only for users given the "Management dashboard" program on App access (users with no list yet: as before)
        try {
            $u = auth('api')->user();
            if ($u && \App\Services\AppAccess::has($u, \App\Services\AppAccess::MANAGEMENT_DASHBOARD) === false) {
                return response()->json(['success' => false, 'messages' => ['You do not have the management dashboard. Ask your admin (App access).']], 403);
            }
        } catch (\Throwable $e) { /* access check is extra: carry on as before */ }
        try {
            $store_id = $request->store_id;
            $month_start_date = Carbon::now()->startOfMonth()->toDateString();
            $month_end_date = Carbon::now()->endOfMonth()->toDateString();

            $todayOrder = round(GoodsOutOrderApi::where('store_id', $store_id)
                ->where('status', 2)
                ->where('in_date', Carbon::now()->toDateString())
                ->sum('grand_total'), 2);

            $thisMonthOrder = round(GoodsOutOrderApi::where('store_id', $store_id)
                ->where('status', 2)
                ->whereBetween('in_date', [$month_start_date, $month_end_date])
                ->sum('grand_total'), 2);

            $todaySales = round(GoodsOutApi::where('store_id', $store_id)
                ->where('status', 2)
                ->where('in_date', Carbon::now()->toDateString())
                ->sum('grand_total'), 2);

            $thisMonthSales = round(GoodsOutApi::where('store_id', $store_id)
                ->where('status', 2)
                ->whereBetween('in_date', [$month_start_date, $month_end_date])
                ->sum('grand_total'), 2);

// ✅ Today Collection
// (2026-12-07) confirmed receipts only (status 2), by receipt date: cancelled receipts were counted
$todayCollection = round(
    GroupChequeCollection::where('store_id', $store_id)->where('status', 2)
        ->where('in_date', Carbon::now()->toDateString())
        ->sum('amount')
    + PaymentCollectionMasterApi::query()->store($store_id)->where('status', 2)
        ->where('in_date', Carbon::now()->toDateString())
        ->sum('total_amount'),
    2
);

           // ✅ This Month Collection
// (2026-12-07) confirmed only, by receipt date (created_at BETWEEN dates also missed the month's last day)
$thisMonthCollection = round(
    GroupChequeCollection::where('store_id', $store_id)->where('status', 2)
        ->whereBetween('in_date', [$month_start_date, $month_end_date])
        ->sum('amount')
    + PaymentCollectionMasterApi::query()->store($store_id)->where('status', 2)
        ->whereBetween('in_date', [$month_start_date, $month_end_date])
        ->sum('total_amount'),
    2
);
            $salesManandExecutive = User::SalesExecutive()
                ->where('store_id', $store_id)
                ->get();

            $todaySalesOrderGraph = [];
            $thisMonthSalesOrderGraph = [];
            $todayCreditGraph = [];
            $thisMonthCreditGraph = [];
            $todaySalesGraph = [];
            $thisMonthSalesGraph = [];

            foreach ($salesManandExecutive as $man) {
                $totalUserSalesOrderToday = round(GoodsOutOrderApi::where('store_id', $store_id)
                    ->where('status', 2)
                    ->where('user_id', $man->id)
                    ->where('in_date', Carbon::now()->toDateString())
                    ->sum('grand_total'), 2);

                $totalUserSalesOrderMonth = round(GoodsOutOrderApi::where('store_id', $store_id)
                    ->where('status', 2)
                    ->where('user_id', $man->id)
                    ->whereBetween('in_date', [$month_start_date, $month_end_date])
                    ->sum('grand_total'), 2);

               $queryToday = DB::table('goods_out')
    ->join('customers', 'goods_out.customer_id', '=', 'customers.id')
    ->join('route_assign', 'customers.route_id', '=', 'route_assign.route_id')
    ->where('goods_out.store_id', $store_id)
    ->where('route_assign.user_id', $man->id)
    ->where('goods_out.status', 2)
    ->where('goods_out.in_date', Carbon::now()->toDateString());

$todayUserCredit = round(
    $queryToday->sum('goods_out.grand_total') - $queryToday->sum('goods_out.receipt'),
    2
);


                $queryMonth = GoodsOutApi::where('store_id', $store_id)
                    ->where('user_id', $man->id)
                    ->where('status', 2)
                    ->whereBetween('in_date', [$month_start_date, $month_end_date]);

                $monthUserCredit = round(
                    $queryMonth->sum('grand_total') - $queryMonth->sum('receipt'), 2
                );

             $todayUserSales = DB::table('goods_out')
    ->join('customers', 'goods_out.customer_id', '=', 'customers.id')
    ->join('route_assign', 'customers.route_id', '=', 'route_assign.route_id')
    ->where('goods_out.store_id', $store_id)
    ->where('goods_out.status', 2)
    ->where('route_assign.user_id', $man->id)
    ->where('goods_out.in_date', Carbon::now()->toDateString())
    ->sum('goods_out.grand_total');

              $thisMonthUserSales = DB::table('goods_out')
    ->join('customers', 'goods_out.customer_id', '=', 'customers.id')
    ->join('route_assign', 'customers.route_id', '=', 'route_assign.route_id')
    ->where('goods_out.store_id', $store_id)
    ->where('goods_out.status', 2)
    ->where('route_assign.user_id', $man->id)
    ->whereBetween('goods_out.in_date', [$month_start_date, $month_end_date])
    ->sum('goods_out.grand_total');


                $todaySalesOrderGraph[] = [$man->id, $man->name, $totalUserSalesOrderToday];
                $thisMonthSalesOrderGraph[] = [$man->id, $man->name, $totalUserSalesOrderMonth];
                $todayCreditGraph[] = [$man->id, $man->name, $todayUserCredit];
                $thisMonthCreditGraph[] = [$man->id, $man->name, $monthUserCredit];
                $todaySalesGraph[] = [$man->id, $man->name, $todayUserSales];
                $thisMonthSalesGraph[] = [$man->id, $man->name, $thisMonthUserSales];
            }

            $results = [
                'today_order_total' => $todayOrder,
                'month_order_total' => $thisMonthOrder,
                'today_sales_total' => $todaySales,
                'month_sales_total' => $thisMonthSales,
                'today_collection_total' => $todayCollection,
                'month_collection_total' => $thisMonthCollection,
                // (2026-12-07) was always 0: pending customer cheques (receipts not yet cleared, bounced or returned)
                'pdc' => $this->managerPendingPdc((int) $store_id),
                'credit_amount' => 0,
                'today_sales_order_graph' => $todaySalesOrderGraph,
                'month_sales_order_graph' => $thisMonthSalesOrderGraph,
                'today_sales_graph' => $todaySalesGraph,
                'month_sales_graph' => $thisMonthSalesGraph,
                'today_credit_graph' => $todayCreditGraph,
                'month_credit_graph' => $thisMonthCreditGraph,
            ];

            return response()->json([
                'data' => $results,
                'success' => true,
                'message' => 'Data retrieved successfully.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /** (2026-12-07) value of customer cheques still pending (for the old dashboard's PDC tile) */
    private function managerPendingPdc(int $storeId): float
    {
        try {
            $q = DB::table('pdc_realisation')->where('store_id', $storeId)
                ->whereIn('transaction_type', ['sales_payment_collection', 'cheque_collection_group_customer', 'opening pdc'])
                ->where(fn ($w) => $w->whereNull('payment_type')->orWhere('payment_type', 'Receipt'))
                ->where(fn ($w) => $w->whereNull('status')->orWhere('status', '<>', 0))
                ->whereNotNull('cheque_no')->where('cheque_no', '<>', '');
            if (\Illuminate\Support\Facades\Schema::hasColumn('pdc_realisation', 'current_state')) {
                $q->where('current_state', 'pending');
            } else {
                $q->whereNull('cleared_on');
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('pdc_realisation', 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            return round((float) $q->sum('amount'), 2);
        } catch (\Throwable $e) {
            return 0.0;
        }
    }

    // day close
    public function get_dayclose_outstanding_report(Request $request)
     {
       
         try {
             $in_date=Carbon::now()->toDatestring();
             $van=Van::find($request->van_id);
             $user=User::find($request->user_id);
             $currencyDecimals=$this->resolveCurrencyDecimals($request->store_id);
          
             $sales=GoodsOutApi::with('customer')->select('customer_id','invoice_no','grand_total')->where('day_close',0)->where('user_id',$request->user_id)->where('status','>',0)->where('store_id',$request->store_id)->get();
             $amount_of_sales=round(GoodsOutApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->sum('grand_total'), $currencyDecimals);
             
           
             $sales_return=GoodsOutReturnApi::with('customer')->select('customer_id','invoice_no','grand_total')->where('day_close',0)->where('user_id',$request->user_id)->where('status','>',0)->where('store_id',$request->store_id)->get();
             $amount_of_sales_return=round(GoodsOutReturnApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->sum('grand_total'), $currencyDecimals);
             
             $collection=PaymentCollectionMasterApi::with('customer')->where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status',2)->get();
             $amount_of_collection=round(PaymentCollectionMasterApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status',2)->sum('total_amount'), $currencyDecimals);

             $expense=ExpenseDetail::select('total_amount as amount','id','invoice_no','in_date','in_time','expense_id','vat_amount','total_amount','description','status','day_close','day_close_id','store_id','van_id','user_id')
             ->with('expense')->where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','Approved')->get();
             $amount_of_expense=round(ExpenseDetail::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','Approved')->sum('total_amount'), $currencyDecimals);
             
             $last_day_balance=DayCloseApi::where('store_id',$request->store_id)->where('user_id',$request->user_id)->where('user_id',$request->user_id)->where('approvel',1)->orderBy('id','DESC')->first();
             $pettyCash=round(PettyCash::where('salesman_id',$request->user_id)->sum('amount')?? 0, $currencyDecimals);
             if($last_day_balance)
             {
                 $last_day_balance_amount=$last_day_balance->balance_cash_in_hand;
               
             }
             else
             {
                 // No previous approved day close for this user — this is their
                 // first ever day close, so pull opening cash if one is waiting.
                 $last_day_balance_amount=0;
                 $openingCash=DB::table('salesman_opening_cash')
                     ->where('user_id',$request->user_id)
                     ->where('store_id',$request->store_id)
                     ->where('is_used',0)
                     ->orderBy('id','asc')
                     ->first();
                 if($openingCash)
                 {
                     $last_day_balance_amount=round(floatval($openingCash->opening_cash), $currencyDecimals);
                 }
             }
             
            $results['van']=$van->name;
            $results['user']=$user->name;
            $results['date']=$in_date;
            $results['petty_cash']=floatval($pettyCash);
            $results['amount_of_sales']=floatval($amount_of_sales);
            $results['amount_of_sales_return']=floatval($amount_of_sales_return);
            $results['amount_of_collection_cash']=floatval($amount_of_collection);
            $results['amount_of_expense']=floatval($amount_of_expense);
            $results['net_cash_balance']=round(floatval(($last_day_balance_amount+$amount_of_collection)-$amount_of_expense), $currencyDecimals);

             if($results){ 
                 return response()->json(['data'=>$results,'sales'=>$sales,'sales_return'=>$sales_return,'collection'=>$collection,'expense'=>$expense,'success'=>true,'messages'=>['Data']]);
             }
             else{
                 return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
         }
             return back();   
         } catch (\Exception $e) {
             return \App\Mobile\Support\ApiReply::error($e);
           }     
     }
      public function get_dayclose_outstanding(Request $request)
    {
        try {
            // $in_date=Carbon::now()->toDatestring();
            $in_date=$request->in_date;
            $van=Van::find($request->van_id);
            $currencyDecimals=$this->resolveCurrencyDecimals($request->store_id);
            $sheduled=10;
            $vist_customer=VisitCustomer::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('vistit_type','visit')->count();
            $non_vist_customer=VisitCustomer::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('vistit_type','non-visit')->count();
            $pending=$sheduled-($vist_customer+$non_vist_customer);
            $no_of_sales=GoodsOutApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->count();
            $amount_of_sales=round(GoodsOutApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->sum('grand_total'), $currencyDecimals);
            
            $no_of_sales_order=GoodsOutOrderApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->count();
            $amount_of_sales_order=round(GoodsOutOrderApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->sum('grand_total'), $currencyDecimals);
            
            $no_of_sales_return=GoodsOutReturnApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->count();
            $amount_of_sales_return=round(GoodsOutReturnApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->sum('grand_total'), $currencyDecimals);
            
            $collection_cash=round(PaymentCollectionMasterApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('collection_type','Cash')->where('status',2)->sum('total_amount'), $currencyDecimals);
            $collection_cheque=round(PaymentCollectionMasterApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('collection_type','cheque')->where('status',2)->sum('total_amount'), $currencyDecimals);
            $collection_no_cheque=PaymentCollectionMasterApi::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('collection_type','cheque')->where('status',2)->count();
            
            $expense=round(ExpenseDetail::where('day_close',0)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','Approved')->sum('total_amount'), $currencyDecimals);

            $pettyCash=round(PettyCash::where('salesman_id',$request->user_id)->sum('amount')?? 0, $currencyDecimals);
            $last_day_balance=DayCloseApi::where('store_id',$request->store_id)->where('user_id',$request->user_id)->where('van_id',$request->van_id)->where('approvel',1)->orderBy('id','DESC')->first();
            if($last_day_balance)
            {
                $last_day_balance_amount=$last_day_balance->balance_cash_in_hand;
                $last_day_balance_no_of_cheque=$last_day_balance->no_of_cheque_in_hand;
                $last_day_balance_cheque_amount=$last_day_balance->cheque_amount_in_hand;
            }
            else
            {
                // First ever day close for this user — pull opening cash if one is waiting.
                $last_day_balance_amount=0;
                $last_day_balance_no_of_cheque=0;
                $last_day_balance_cheque_amount=0;

                $openingCash=DB::table('salesman_opening_cash')
                    ->where('user_id',$request->user_id)
                    ->where('store_id',$request->store_id)
                    ->where('is_used',0)
                    ->orderBy('id','asc')
                    ->first();
                if($openingCash)
                {
                    $last_day_balance_amount=round(floatval($openingCash->opening_cash), $currencyDecimals);
                }
            }
            
            $results['van']=$van->name;
            $results['sheduled']=$sheduled;
             $results['vist_customer']=$vist_customer;
              $results['non_vist_customer']=$non_vist_customer;
               $results['pending']=$pending;
                $results['no_of_sales']=$no_of_sales;
                 $results['amount_of_sales']=$amount_of_sales;
                  $results['no_of_sales_order']=$no_of_sales_order;
                   $results['amount_of_sales_order']=$amount_of_sales_order;
                    $results['no_of_sales_return']=$no_of_sales_return;
                     $results['amount_of_sales_return']=floatval($amount_of_sales_return);
                      $results['collection_cash']=floatval($collection_cash);
                       $results['net_cash_balance']=round(floatval($collection_cash-$expense), $currencyDecimals);
                       $results['collection_cheque']=floatval($collection_cheque);
                        $results['collection_no_cheque']=$collection_no_cheque;
                         $results['last_day_balance_amount']=floatval($last_day_balance_amount);
                          $results['last_day_balance_no_of_cheque']=floatval($last_day_balance_no_of_cheque);
                           $results['last_day_balance_cheque_amount']=floatval($last_day_balance_cheque_amount);
                           $results['expense']=floatval($expense);
                           $results['petty_cash']=floatval($pettyCash);
            if($results){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    
      public function get_dayclose_outstanding_by_date(Request $request)
    {
        try {
            // $in_date=Carbon::now()->toDatestring();
            $in_date=$request->in_date;

            if($results=DayCloseApi::select('id','cash_deposited','cash_hand_over','no_of_cheque_deposited','cheque_deposited_amount','cheque_deposited_amount','no_of_cheque_hand_over','cheque_hand_over_amount','balance_cash_in_hand','no_of_cheque_in_hand','cheque_amount_in_hand')->Date($in_date)->where('van_id',$request->van_id)->where('approvel', 3)->where('store_id',$request->store_id)->first()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function get_dayclose(Request $request)
    {
        try {
            // $in_date=Carbon::now()->toDatestring();
           

            if($results=DayCloseApi::select('id','in_date','invoice_no','approvel')->where('user_id',$request->user_id)->where('store_id',$request->store_id)->orderBy('id','DESC')->get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function get_dayclose_api(Request $request)
    {
        try {
            // $in_date=Carbon::now()->toDatestring();
            $perPage = $request->input('per_page', 15);

            if($results=DayCloseApi::select('id','in_date','invoice_no','approvel')->where('user_id',$request->user_id)->where('store_id',$request->store_id)->orderBy('id','DESC')->paginate($perPage)){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    
    public function get_dayclose_by_id(Request $request)
    {
        try {
            // $in_date=Carbon::now()->toDatestring();
            $id=$request->id;
            $currencyDecimals=$this->resolveCurrencyDecimals($request->store_id);
      
            $sales=GoodsOutApi::with('customer')->select('customer_id','invoice_no','grand_total')->where('day_close_id',$id)->where('user_id',$request->user_id)->where('status','>',0)->where('so_reference',null)->where('store_id',$request->store_id)->get();
            $amount_of_sales=round(GoodsOutApi::where('day_close_id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('so_reference',null)->sum('grand_total'), $currencyDecimals);
            
          
            $sales_return=GoodsOutReturnApi::with('customer')->select('customer_id','invoice_no','grand_total')->where('day_close_id',$id)->where('user_id',$request->user_id)->where('status','>',0)->where('store_id',$request->store_id)->get();
            $amount_of_sales_return=round(GoodsOutReturnApi::where('day_close_id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','>',0)->sum('grand_total'), $currencyDecimals);
            
            $collection=PaymentCollectionMasterApi::with('customer','sales')->where('day_close_id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status',2)->get();
            $amount_of_collection=round(PaymentCollectionMasterApi::where('day_close_id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status',2)->sum('total_amount'), $currencyDecimals);
          
            
            $expense=ExpenseDetail::with('expense')->where('day_close_id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','Approved')
            ->select('id','invoice_no','in_date','in_time','expense_id','vat_amount','total_amount','total_amount as amount','description','status','day_close','day_close_id','rejected_reason','approved_reason','store_id','van_id','user_id')->get();
            $amount_of_expense=round(ExpenseDetail::where('day_close_id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('status','Approved')->sum('total_amount'), $currencyDecimals);
            $pettyCash=round(PettyCash::where('salesman_id',$request->user_id)->sum('amount')?? 0, $currencyDecimals);

            

            if($results=DayCloseApi::with('van')->where('id',$id)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->first()){ 
            $results['amount_of_sales']=floatval($amount_of_sales);
            $results['amount_of_sales_return']=floatval($amount_of_sales_return);
            $results['amount_of_collection_cash']=floatval($amount_of_collection);
            $results['amount_of_expense']=floatval($amount_of_expense);
            $results['petty_cash']=floatval($pettyCash);
                return response()->json(['data'=>$results,'sales'=>$sales,'sales_return'=>$sales_return,'collection'=>$collection,'expense'=>$expense,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function user_customers_overdue(Request $request)
{
    $store_id = $request->input('store_id');
    $userId = $request->input('user_id');
    $as_on_date = $request->input('as_on_date') ?? Carbon::today();

    // Get route IDs assigned to the user
    $routeIds = RouteAssign::where('user_id', $userId)->pluck('route_id');

    // Get customers for the user
    $customers = Customer::where('store_id', $store_id)
        ->whereIn('route_id', $routeIds)
        ->get();

    $totalOverdue = 0;

    foreach ($customers as $customer) {
        $creditDays = $customer->credit_days ?? 0;

        // Get customer's outstanding invoices
        $invoices = InvoiceOutstandingApi::where('store_id', $store_id)
            ->where('customer_id', $customer->id)
            ->where('status', 1)
            ->whereRaw('amount - paid != 0')
            ->get();

        foreach ($invoices as $invoice) {
            $invoiceDate = Carbon::parse($invoice->invoice_date);
            $dueDate = $invoiceDate->copy()->addDays((int) ($creditDays));

            // Check if overdue
            if ($dueDate->lte($as_on_date)) {
                $totalOverdue += ($invoice->amount - $invoice->paid);
            }
        }
    }

    return response()->json([
        'status' => true,
        'total_overdue_amount' => round($totalOverdue, 2),  // round to 2 decimal places
    ]);
}

public function users_customers_overdue(Request $request)
{
    // (2026-12-09) one query instead of one per customer (985 queries / 4.7 s for company 16). Same figures:
    // per salesman, the customers of his routes, open outstanding rows; overdue = invoice date + credit days on or
    // before the date asked (default today). A customer on a route of two salesmen counts for both, as before.
    $store_id = (int) $request->input('store_id');
    $asOn = $request->input('as_on_date') ? Carbon::parse($request->input('as_on_date'))->toDateString() : Carbon::today()->toDateString();

    $routes = DB::table('route_assign')->whereNull('deleted_at')->select('user_id', 'route_id')->distinct();
    $bal = '(io.amount - io.paid)';
    $rows = DB::table('users as u')
        ->joinSub($routes, 'ra', 'ra.user_id', '=', 'u.id')
        ->join('customers as c', fn ($j) => $j->on('c.route_id', '=', 'ra.route_id')->where('c.store_id', $store_id)->whereNull('c.deleted_at'))
        ->join('invoice_outstanding as io', fn ($j) => $j->on('io.customer_id', '=', 'c.id')->where('io.store_id', $store_id)
            ->where('io.status', 1)->whereNull('io.deleted_at')->whereRaw('io.amount - io.paid != 0'))
        ->where('u.store_id', $store_id)
        ->groupBy('u.id', 'u.name')
        ->selectRaw("u.id user_id, u.name user_name, SUM($bal) balance,
            SUM(CASE WHEN DATE_ADD(DATE(io.invoice_date), INTERVAL COALESCE(c.credit_days, 0) DAY) <= ? THEN $bal ELSE 0 END) overdue", [$asOn])
        ->orderBy('u.id')
        ->get();

    $report = [];
    foreach ($rows as $r) {
        if ((float) $r->balance > 0) {
            $report[] = [
                'user_id' => (int) $r->user_id,
                'user_name' => $r->user_name,
                'overdue_amount' => round((float) $r->overdue, 2),
                'balance_amount' => round((float) $r->balance, 2),
            ];
        }
    }

    return response()->json([
        'status' => true,
        'data' => $report,
    ]);
}
    
       public function agingReport(Request $request)
{
    $store_id = $request->input('store_id');
    $userId =  $request->input('user_id');
    $as_on_date = $request->input('as_on_date') ?? now()->toDateString();
    $searchQuery = $request->input('searchQuery');
    $reportType = $request->input('reportType', 'All');

    // Get customer IDs assigned to the logged-in user via RouteAssign
    $routeIds = RouteAssign::where('user_id', $userId)->pluck('route_id');

    // Get customers in those routes
    $customers = Customer::where('store_id', $store_id)
        ->whereIn('route_id', $routeIds)
        ->when($reportType === 'Receivable', fn($q) => $q->where('is_customer', 'Yes'))
        ->when($reportType === 'Payable', fn($q) => $q->where('is_supplier', 'Yes'))
        ->when(!empty($searchQuery), function ($query) use ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'LIKE', "%{$searchQuery}%")
                  ->orWhere('id', 'LIKE', "%{$searchQuery}%");
            });
        })
        ->orderBy('name', 'ASC')
        ->get();

    $customer_ids = $customers->pluck('id');

    $invoice_data = InvoiceOutstandingApi::where('store_id', $store_id)
        ->whereIn('customer_id', $customer_ids)
        ->where('status', 1)
        ->whereDate('created_at', '<=', $as_on_date)
        ->whereRaw('amount - paid != 0')
        ->get();

    $grouped_invoices = $invoice_data->groupBy('customer_id');

    $data = [];
    $grandTotals = [
        'balance' => 0,
        '0_30' => 0,
        '31_60' => 0,
        '61_90' => 0,
        '91_120' => 0,
        '120_plus' => 0,
    ];

    foreach ($customers as $cust) {
        $invoices = $grouped_invoices->get($cust->id, collect());

        $customerAging = [
            'balance' => 0,
            '0_30' => 0,
            '31_60' => 0,
            '61_90' => 0,
            '91_120' => 0,
            '120_plus' => 0,
        ];

        $invoice_details = [];

        foreach ($invoices as $inv) {
            $unpaid = $inv->amount - $inv->paid;
            $days = (int) abs(Carbon::parse($inv->invoice_date)->diffInDays(Carbon::parse($as_on_date)));
            $bucket = '';

            if ($days <= 30) {
                $bucket = '0_30';
            } elseif ($days <= 60) {
                $bucket = '31_60';
            } elseif ($days <= 90) {
                $bucket = '61_90';
            } elseif ($days <= 120) {
                $bucket = '91_120';
            } else {
                $bucket = '120_plus';
            }

            $customerAging['balance'] += $unpaid;
            $customerAging[$bucket] += $unpaid;
            $grandTotals['balance'] += $unpaid;
            $grandTotals[$bucket] += $unpaid;

            $invoice_details[] = [
                'invoice_no' => $inv->invoice_no,
                'invoice_date' => $inv->invoice_date,
                'amount' => $inv->amount,
                'paid' => $inv->paid,
                'unpaid' => $unpaid,
                'days' => $days,
                'bucket' => $bucket,
            ];
        }
 if ($customerAging['balance'] != 0) {
        $data[] = [
            'id' => $cust->id,
            'name' => $cust->name,
            'invoices' => $invoice_details,
            'total' => $customerAging,
        ];
        }
      
    }

    return response()->json([
        'status' => true,
        'as_on_date' => $as_on_date,
        'report_type' => $reportType,
        'data' => $data,
        'grand_totals' => $grandTotals,
    ]);
}
            
        public function day_close_store(Request $request)
    {
        try {
        //   return $request->all();
          
        DB::transaction(function () use ($request,&$results) {
            $results=DayCloseApi::create_dayclose($request);
        });
        if($results){ 
            // (2026-12-09) tell the people who approve day closes
            \App\Mobile\Services\AppAlerts::toApprovers('day_close', (int) $request->store_id, (int) $request->user_id,
                'Day close to approve',
                \App\Mobile\Services\AppAlerts::name((int) $request->user_id) . ' closed the day'
                    . (data_get($results, 'invoice_no') ? ' (' . data_get($results, 'invoice_no') . ')' : '') . '. Approve it on the web.',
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
    public function get_dayclose_user_pending(Request $request)
    {
        try {
            // Count the number of records matching the conditions
            $count = DayCloseApi::where('user_id', $request->user_id)
                ->where('store_id', $request->store_id)
                ->where('approvel', 0)
                ->count();
    
            // Determine the status based on the count
            if ($count > 0) {
                return response()->json([
                    'data' => 'pending', 
                    'success' => true, 
                    'messages' => ['Pending approvals found']
                ]);
            } else {
                return response()->json([
                    'data' => 'complete', 
                    'success' => true, 
                    'messages' => ['All approvals complete']
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'data' => null,
                'success' => false,
                'messages' => [$e->getMessage()]
            ], 500);
        }
    }
    
    
     public function get_today_check_in_and_out(Request $request)
    {
        try {
            $in_date=Carbon::now()->toDatestring();
            $van=Van::find($request->van_id);
            $sheduled=10;
            $vist_customer=VisitCustomer::where('in_date',$in_date)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('vistit_type','visit')->count();
            $non_vist_customer=VisitCustomer::where('in_date',$in_date)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->where('vistit_type','non-visit')->count();
            $pending=$sheduled-($vist_customer+$non_vist_customer);

            $last_day_check_in_out=CheckInAndOut::where('in_date','!=',$in_date)->where('user_id',$request->user_id)->where('store_id',$request->store_id)->orderBy('id','DESC')->first();
            if($last_day_check_in_out)
            {
                $last_odometer_in=$last_day_check_in_out->check_in_odometer;
                $last_odometer_out=$last_day_check_in_out->check_out_odo_meter;
               
            }
            else
            {
                $last_odometer_in=0;
                $last_odometer_out=0;
                
            }
            if($van){$results['van']=$van->name;}else{$results['van']='Van Not Allocated';}
            
            $results['sheduled']=$sheduled;
            $results['vist_customer']=$vist_customer;
            $results['non_vist_customer']=$non_vist_customer;
            $results['pending']=$pending;
            $results['last_odometer_in']=$last_odometer_in;
            $results['last_odometer_out']=$last_odometer_out;

            if($results){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
         public function get_today_check_in_detail(Request $request)
    {
        try {
            $in_date=Carbon::now()->toDatestring();
           
            $results = CheckInAndOut::where('in_date', $in_date)
            ->where('store_id', $request->store_id)
            ->where('user_id', $request->user_id)
            ->orderBy('id', 'DESC')
            ->first();
        
       
        
        // Use $results here without saving it to the database
            if($results){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function getLastOdometerReading(Request $request)
    {
        $lastOdometerReadingEntry = CheckInAndOut::where('store_id', $request->store_id)
        ->where('van_id',$request->van_id)
        ->orderBy('in_date', 'desc')
        ->first();

        
            if ($lastOdometerReadingEntry && $lastOdometerReadingEntry->reset === 'Yes') {
            
                $lastOdometerReading = CheckInAndOut::selectRaw("1 as id,0 as last_odometer_reading")
                ->first();
            } else {
                $lastOdometerReading = CheckInAndOut::selectRaw("id, COALESCE(check_out_odo_meter, check_in_odometer) as last_odometer_reading")
                ->where('store_id', $request->store_id)
                ->where('van_id',$request->van_id)
                
                ->orderBy('in_date', 'desc')
                ->first();
            }

        if ($lastOdometerReading) {
            return response()->json([
                'success' => true,
                'data' => $lastOdometerReading
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No records found'
            ]);
        }
    }
     public function check_in_store(Request $request)
    {
        try {
        //   return $request->all();
          
        DB::transaction(function () use ($request,&$results) {
            $results=CheckInAndOut::create_in($request);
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
    
      public function check_out_store(Request $request)
    {
        try {
        //   return $request->all();
          
        DB::transaction(function () use ($request,&$results) {
            $results=CheckInAndOut::create_out($request);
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
           public function get_route(Request $request)
    {
        try {
            $routeAssign=RouteAssign::where('user_id',$request->user_id)->first();
            if($results=Route::where('store_id',$request->store_id)->where('id',$routeAssign->route_id)->get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }

         public function get_province(Request $request, $store_id = null)
    {
        try {

           if ($store_id) {
            $results = Province::where('store_id', $store_id)->orderBy('name', 'ASC')->get();
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    
                  public function get_customer_data(Request $request)
    {
        try {

            if($results=Customer::with('route','province')->find($request->id)){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
              public function get_customer_code(Request $request)
    {
        try {

            if($results=ApiInvoiceNumber::ReturnInvoice('customer_code_generation',$request->store_id)){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
      public function get_store_detail(Request $request)
    {
        try {

            if($results=Store::find($request->store_id)){ 
                // (2026-12-12) the app's home header shows "Van 12 · Route Deira" under
                // the company name: names of the user's van and route when the app sends them
                $vanName = $request->filled('van_id')
                    ? Van::where('id', $request->van_id)->where('store_id', $results->id)->value('name') : null;
                $routeName = $request->filled('route_id')
                    ? Route::where('id', $request->route_id)->where('store_id', $results->id)->value('name') : null;
                return response()->json(['data'=>$results,'van_name'=>$vanName,'route_name'=>$routeName,
                    'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
        public function customer_post(Request $request)
    {
        try {
          
             if( $file = $request->file('image') ) {
                $path = 'uploads/customer';
                $image = $this->file($file,$path,150,150);
            }else{$image='defalut.jpg';}
        DB::transaction(function () use (&$results,$request,$image) {
            $results=Customer::create_customer($request,$image);
               ApiInvoiceNumber::updateinvoiceNumber('customer_code_generation',$request->store_id);
               $oldCustomer='';
               $flag='New';
               InternalCustomerTally::createData($results,$flag,$oldCustomer);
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
    public function customer_delivery_store(Request $request)
    {
        try {
        //  return $request->all();
           
        DB::transaction(function () use (&$results,$request) {
            $results=CustomerDelivery::create_customer_delivery($request);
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
    
      
public function customer_edit_post(Request $request)
{
    try {

        $customer = Customer::findOrFail($request->id);

        // Existing image
        $image = $customer->cust_image;

        // New image uploaded
        if ($request->hasFile('cust_image')) {

            $file = $request->file('cust_image');

            $path = public_path('uploads/customer');

            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }

            // This MUST return only the filename
            $image = $this->file($file, $path, 150, 150);
        }

        DB::transaction(function () use (&$results, $request, $image, $customer) {
            $oldCustomer = $customer->name;
            $flag = 'Update';

            Customer::update_customer(
                $request,
                $image,
                $customer
            );

            $results = Customer::find($customer->id);

            InternalCustomerTally::createData(
                $results,
                $flag,
                $oldCustomer
            );
        });

        return response()->json([
            'data' => $results,
            'success' => true,
            'messages' => ['Data Updated']
        ]);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {

        // (2026-11-07) the id sent by the app is not a customer (wrong id, or the
        // customer was deleted): findOrFail() threw this as a 500 "REQUEST ERROR"
        // with the raw model name. Answer like the other not-found cases in this
        // controller: success false and a readable message the app can show.
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => ['Customer not found (id ' . ($request->id ?? '?') . '). It may have been deleted - please refresh the customer list.']
        ]);

    } catch (\Exception $e) {

        // (2026-11-07) this handler wrote nothing to the log, so the 500 could not be
        // traced to its cause.
        \Log::error('customer_edit_post failed: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'customer_id' => $request->id ?? null,
            'store_id' => $request->store_id ?? null,
        ]);

        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => [$e->getMessage()]
        ], 500);
    }
}


    public function get_customer(Request $request)
    {
        try {

            // (2026-12-09) the app sometimes asks before it has loaded the user's route / company (store_id=null,
            // route_id=null): 'null' matched no customer and the Shops screen said "No Data" until the app was reopened.
            // Fill them in from the signed-in user instead.
            $storeId = $request->store_id;
            $routeId = $request->route_id;
            // (2026-12-15) Cheque collection asks without a route (and may send all=1): a cheque can be collected from any
            // customer of the company on the way, not only the salesman's route. The Shops screens always send route_id.
            $wholeStore = !$request->has('route_id') || $request->boolean('all');
            if ($wholeStore) $routeId = 0;
            if (!is_numeric($storeId) || !is_numeric($routeId)) {
                try {
                    $u = \Illuminate\Support\Facades\Auth::guard('api')->user();
                } catch (\Throwable $e) {
                    $u = null;
                }
                if ($u) {
                    if (!is_numeric($storeId)) {
                        $storeId = $u->store_id;
                    }
                    if (!is_numeric($routeId)) {
                        $routeId = in_array((int) $u->rol_id, [4, 5], true)
                            ? (\App\Mobile\Models\RouteAssign::where('user_id', $u->id)->value('route_id') ?? 0)
                            : \App\Mobile\Models\RouteAssign::where('user_id', $u->id)->value('route_id');
                    }
                }
            }
            if (!is_numeric($storeId) || !is_numeric($routeId)) {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['Your route is not loaded yet. Please try again.']], 422);
            }
            if($results=Customer::Store($storeId)->Route($routeId)->orderBy('name', 'ASC')->get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
        public function get_product_type(Request $request)
    {
      
        try {

            if($results=ProductType::get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
            public function get_product_return_type(Request $request)
    {
      
        try {

            if($results=ReturnType::where('store_id',$request->store_id)->get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function get_product(Request $request)
    {
      
        try {
            $perPage = 15; 
            $products = Product::with(['productDetail' => function($query) {
    $query->where('active', 1);
}])->Store($request->store_id)->Active()->paginate($perPage);
              // $products = Product::with('productDetail')->Store($request->store_id)->get();
     
      $result = $products->map(function ($product) use($request){
      return [
          'id' => $product->id,
           'code' => $product->code,
           'name' => $product->name,
            'pro_image' => $product->pro_image,
            'tax_percentage'=>$product->tax_percentage,
            'price'=>$product->price,
             'store_id'=>$product->store_id,
             'status'=>$product->status,
     
          
          'units' => $product->productDetail->map(function ($unit) use($product,$request) {
      $stock_in=StockTransaction::where('item_id','=',$product->id)->where('unit','=',$unit->unit)->where('van_id',$request->van_id)->sum('in_qty');
      $stock_out=StockTransaction::where('item_id','=',$product->id)->where('unit','=',$unit->unit)->where('van_id',$request->van_id)->sum('out_qty');
       $stock=$stock_in-$stock_out;
      //  if($stock>0){
              return [
                  // 'product_id'=>$unit->product_id,
                  'unit' => $unit->unit,
                  'id' => $unit->id,
                  'name' => $unit->name,
                  'price' => $unit->price,
                  'min_price' =>$unit->min_price,
                  'stock'=>$stock,
                 
              ];
      //  }
          })
      ];
  });
    $paginatedResult = new \Illuminate\Pagination\LengthAwarePaginator(
  $result,
  $products->total(),
  $products->perPage(),
  $products->currentPage(),
  ['path' => $request->url(), 'query' => $request->query()]
);
       if($result)
    
       {
      return response()->json(['data'=>$paginatedResult,'success'=>true,'messages'=>[]]);
      }
      else{
          return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
      }

        //     if($results=Product::with('productDetail')->Store($request->store_id)->get()){ 
        //         return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
        //     }
        //     else{
        //         return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        // }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function get_product_detail(Request $request)
    {
      
        try {

            if($results=ProductDetail::select('id','product_id','unit','qty','price','discount as minimum_price')->with('units')->where('product_id',$request->product_id)->orderBy('id','DESC')->get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }

       public function get_user_detail(Request $request)
{
    try {
        $user = User::find($request->user_id);

        // Check if user exists
        if (!$user) {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['User not found']
            ]);
        }

        // If user role is 4 or 5
        if (in_array($user->rol_id, [4, 5])) {

            $results = RouteAssign::where('user_id', $request->user_id)->get();

            // If routes are found for the user
            if ($results->count() > 0) {
                return response()->json([
                    'data' => $results,
                    'success' => true,
                    'messages' => ['Data found']
                ]);
            }

            // If no routes found, return a default response
            $defaultData = [
                "id" => 1,
                "route_id" => 0,
                "van_id" => 1, // default van id
                "user_id" => $user->id,
                "description" => null,
                "status" => 1,
                "store_id" => $user->store_id,
                "created_at" => now(),
                "updated_at" => now(),
                "deleted_at" => null,
            ];

            return response()->json([
                'data' => [$defaultData],
                'success' => true,
                'messages' => ['Default route returned - no assigned route found']
            ]);
        }

        // For users with other roles
        $results = RouteAssign::where('user_id', $request->user_id)->get();

        if ($results->count() > 0) {
            return response()->json([
                'data' => $results,
                'success' => true,
                'messages' => ['Data found']
            ]);
        } else {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['No data found']
            ]);
        }

    } catch (\Exception $e) {
        return response()->json([
            'data' => [],
            'success' => false,
            'messages' => [$e->getMessage()]
        ]);
    }
}

    public function get_van_by_store(Request $request)
    {
      
        try {

            if($results=Van::Store($request->store_id)->where('id','!=',$request->van_id)->get()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function get_van_detail(Request $request)
    {
      
        try {

            if($results=Van::find($request->van_id)){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function store_settings(Request $request)
    {
      
        try {

            if($results=StoreSettings::where('store_id',$request->store_id)->first()){ 
                return response()->json(['data'=>$results,'success'=>true,'messages'=>['Data']]);
            }
            else{
                return response()->json(['data'=>[],'success'=>false,'messages'=>['No data found']]);
        }
            return back();   
        } catch (\Exception $e) {
            return \App\Mobile\Support\ApiReply::error($e);
          }     
    }
    public function customer_price_group(Request $request)
    {
        try {
            $results = Customer::where('id', $request->customer_id)
                               ->where('price_group_id', '!=', 0)
                               ->first();
    
            if ($results) {
                return response()->json(['data' => $results, 'success' => true, 'messages' => ['Data']]);
            } else {
                return response()->json(['data' => [], 'success' => false, 'messages' => ['No data found']]);
            }
        } catch (\Exception $e) {
            return response()->json(['data' => [], 'success' => false, 'messages' => [$e->getMessage()]]);
        }
    }

    /**
     * Every store has a default currency (currancy table, is_default = 1)
     * with its own no_of_decimals - 2 for AED, but could be 3 for a Gulf
     * currency like KWD/BHD/OMR on a different store. Day-close totals
     * (sales, returns, collections, expenses, cash balances) must round to
     * THIS precision, not a hardcoded value - the same lookup
     * App\Http\Controllers\GoodsOutController::resolveCurrencyDecimals()
     * uses for invoice/tax rounding.
     */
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
