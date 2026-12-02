<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\WaterSales;
use App\Mobile\Models\WaterSalesDetail;
use App\Mobile\Models\CustomerStock;
use App\Mobile\Models\CouponMaster;
use App\Mobile\Models\CouponDetail;
use App\Mobile\Models\CustomerCouponStock;
use App\Mobile\Models\StoreSettings;
use App\Mobile\Models\SerialNumber;
use App\Mobile\Models\ApiInvoiceNumber;
use App\Mobile\Models\StockTransaction;
use App\Mobile\Models\xactSalesIntegrationDetail;
use App\Mobile\Models\SalesIntegrationDetail;
use App\Mobile\Models\GoodsOutDetailApi;
use App\Mobile\Models\GoodsOutApi;
use App\Mobile\Models\Product;
use App\Mobile\Models\XactSalesIntegration;
use App\Mobile\Models\SalesIntegration;
use App\Mobile\Models\InvoiceOutstandingApi;
use App\Mobile\Models\Customer;
use App\Mobile\Models\WaterReason;
use App\Mobile\Models\ProductEmptyAddon;
use App\Mobile\Models\ProductDetail;
use App\Mobile\Models\Stock;
use App\Mobile\Models\GoodsOutReturnApi;
use App\Mobile\Models\GoodsOutReturnDetailApi;
use App\Mobile\Models\ReturnType;
use App\Mobile\Models\APISystemCounter;
use Carbon\Carbon;
use DB;
class WaterSaleController extends Controller
{
    //
    
    public function get_water_reason(Request $request)
    {
        
        try {
            if($results = WaterReason::Store($request->store_id)->orderBy('id','ASC')->get())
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
    public function water_coupon_check(Request $request)
    {
        
        try {
            $couponDetails = CouponDetail::where('serial_no', $request->serial_no)
            ->where('store_id', $request->store_id)->where('status','Available')->first();
            
            // Check if the coupon status is 'Redeemed'
            if ($couponDetails && $couponDetails->status === 'Redeemed') {
                return response()->json(['error' => 'Coupon already scanned'], 400);
            }
            if($request->customer_id)
            {

            }
            else{
            $CustomerCouponStock = CustomerCouponStock::where('serial_no', $request->serial_no)
            ->where('coupon_detail_id', $couponDetails->id ?? null)
            ->first();
        
        // Check if the CustomerCouponStock entry exists
        if (!$CustomerCouponStock) {
            return response()->json(['error' => 'Invalid coupon entry'], 400);
        }
    }
       

        $CouponMaster = CouponMaster::find($couponDetails->coupon_master_id);

        if (!$CouponMaster) {
            return response()->json(['error' => 'Coupon master not found'], 404);
        }
        
        $productEmptyAddon=ProductEmptyAddon::where('coupon_product_id',$CouponMaster->product_id)->first();
        $Product = Product::find($productEmptyAddon->full_bottle_product_id);
        
        if ($Product) {
            return response()->json([
                'data' => $Product,
                'success' => true,
                'messages' => []
            ]);
        } else {
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['Product not found for the coupon master']
            ]);
        }
        
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }
    }
    
    public function cash_sale_serial_checking(Request $request)
    {
        try {
            $CouponMaster = CouponMaster::where('store_id',$request->store_id)->where('product_serial',$request->product_serial)->where('status','Approved')->first();

            if (!$CouponMaster) {
                return response()->json(['error' => 'Coupon  not found'], 404);
            }
            if ($CouponMaster) {
                return response()->json([
                    'data' => $CouponMaster,
                    'success' => true,
                    'messages' => []
                ]);
            } else {
                return response()->json([
                    'data' => [],
                    'success' => false,
                    'messages' => ['Product not found for the coupon master']
                ]);
            }
        } catch (\Exception $e) {
           
            return \App\Mobile\Support\ApiReply::error($e);
          }    
        } 
    public function store(Request $request)
    {
        try {
          
            $count = count($request->input('item_id'));

            foreach ($request->input('item_id') as $key => $val) {
                // Retrieve the CouponDetail by serial number
                $couponDetails = CouponDetail::where('serial_no', $val)->where('status','Available')->first();
            
                // Check if the coupon status is 'Redeemed'
                if ($couponDetails && $couponDetails->status === 'Redeemed') {
                    return response()->json(['error' => 'Coupon already scanned'], 400);
                }
            
                // Fetch CustomerCouponStock based on serial number and coupon detail ID
                $CustomerCouponStock = CustomerCouponStock::where('serial_no', $val)
                    ->where('coupon_detail_id', $couponDetails->id ?? null)
                    ->first();
                
                // Check if the CustomerCouponStock entry exists
                if($request->customer_id)
                {
                    if (!$CustomerCouponStock) {
                        $CustomerCouponStock=null;
                    }
                }else{
                if (!$CustomerCouponStock) {
                    return response()->json(['error' => 'Invalid coupon entry'], 400);
                }
            }
                $productId=$request->input('product_id')[$key];
                $productEmptyAddon=ProductEmptyAddon::where('full_bottle_product_id',$productId)->where('store_id',$request->store_id)->first();
                if (!$productEmptyAddon) {
                    return response()->json(['error' => 'This Product Not Linked'], 400);
                }
            }
           
            // After validating all items, check customer stock
            // $custStock = CustomerStock::where('customer_id', $CustomerCouponStock->customer_id)->first();
            
            // if ($custStock && $custStock->stock < $count) {
            //     return response()->json(['error' => 'Insufficient stock available for this customer'], 400);
            // }
 $group_no = APISystemCounter::next('stock_transaction_group');

        DB::transaction(function () use ($request, $CustomerCouponStock, &$WaterSales, $group_no) {
        $invoice_no =  ApiInvoiceNumber::ReturnInvoice('sales_invoice',$request->store_id);
        $count = count($request->input('item_id'));
        if($request->customer_id)
        {
            $customerID=$request->customer_id ?? 0;
        }else{
            $customerID=$CustomerCouponStock->customer_id ?? 0;
        }
       
        $WaterSales=new WaterSales;
        $WaterSales->customer_id=$customerID;
        $WaterSales->no_of_coupon=$count;
        $WaterSales->in_date=Carbon::now()->toDatestring();
        $WaterSales->in_time=date('H:i:s');
        $WaterSales->no_of_empty_bottile=$request->no_of_empty_bottile;
        $WaterSales->store_id=$request->store_id;
        $WaterSales->user_id=$request->user_id;
        $WaterSales->save();
     
        $goodsOut=new GoodsOut;
        $goodsOut->customer_id=$customerID;
        $goodsOut->bill_mode='CASH';
        $goodsOut->in_date=Carbon::now()->toDatestring();
        $goodsOut->in_time=date('H:i:s');
        $goodsOut->invoice_no=$invoice_no;
        $goodsOut->van_id=$request->van_id;
        $goodsOut->user_id=$request->user_id;
        $goodsOut->store_id=$request->store_id;
        $goodsOut->save();
        foreach($request->input('item_id') as $key=>$val)
        {
            $couponDetails = CouponDetail::where('serial_no', $val)->where('status','Available')->first();
            $CustomerCouponStock=CustomerCouponStock::where('serial_no',$val)->where('coupon_detail_id',$couponDetails->id)->where('status','Available')->first();

            $couponDetails->status='Redeemed';
            $couponDetails->save();

            $CustomerCouponStock->status='Redeemed';
            $CustomerCouponStock->save();

        $WaterSalesDetail=new WaterSalesDetail;
        $WaterSalesDetail->water_coupon_sale_id=$WaterSales->id;
        $WaterSalesDetail->serial_id=$couponDetails->id;
        $WaterSalesDetail->serial_no=$val;
        $WaterSalesDetail->customer_id=$customerID;
        $WaterSalesDetail->store_id=$request->store_id;
        $WaterSalesDetail->user_id=$request->user_id;
        $WaterSalesDetail->reason_id=$request->reason_id;
        $WaterSalesDetail->save();  
        $productId=$request->input('product_id')[$key];
        $productDetail=ProductDetail::where('product_id',$productId)->where('store_id',$request->store_id)->first();
        $productEmptyAddon=ProductEmptyAddon::where('full_bottle_product_id',$productId)->where('store_id',$request->store_id)->first();
        $detail = new GoodsOutDetailApi;
        $detail->goods_out_id=$goodsOut->id;
        $detail->item_id=$productEmptyAddon->full_bottle_product_id;
        $detail->unit=$productDetail->unit;
        $detail->quantity = 1;
        $detail->product_type=1;
        $detail->mrp = 0;
        $detail->taxable=0;
        $detail->tax_amt=0;
        $detail->amount=0;
        $detail->convert_qty=0;
        $detail->van_id=$request->van_id;
        $detail->user_id=$request->user_id;
        $detail->customer_id=$customerID;
        $detail->in_date=Carbon::now()->toDatestring();
        $detail->store_id=$request->store_id;
        $detail->status=2;
        $detail->save();

      

        $storeId=$request->store_id;
        $productId=$productEmptyAddon->full_bottle_product_id;
        $vanId=$request->van_id;
        $unitId=$productDetail->unit;
        $quantityToSubtract=1;
        $stock = Stock::subtractStock($storeId,$productId, $vanId, $unitId, $quantityToSubtract);
        $stock_transactions = new StockTransaction;
        $stock_transactions->in_date =Carbon::now()->toDateString();
        $stock_transactions->in_time=date('H:i:s');
        $stock_transactions->group_no = $group_no;
        $stock_transactions->item_id = $productEmptyAddon->full_bottle_product_id;
        $stock_transactions->unit =$productDetail->unit;
        $stock_transactions->in_qty = 0;
        $stock_transactions->out_qty = 1;
        $stock_transactions->converted_in_qty = 0;
        $stock_transactions->converted_out_qty = 1;
        $stock_transactions->invoice_number = $invoice_no;
        $stock_transactions->transaction_id = $goodsOut->id;
        $stock_transactions->transaction_type = 'van_sales';
        $stock_transactions->description ='Van Sale No:'.$invoice_no;
        $stock_transactions->user_id =$request->user_id;
        $stock_transactions->van_id =$request->van_id;
        $stock_transactions->store_id =$request->store_id;
        $stock_transactions->save();
        $empty_bottle_product_id=$productEmptyAddon->empty_bottle_product_id;

        $CustomerStock = new CustomerStock;
        $CustomerStock->customer_id = $customerID;
        $CustomerStock->stock = $detail->quantity;  // Set initial stock
        $CustomerStock->deposit = $detail->amount;  // Set initial deposit
        $CustomerStock->product_id=$productEmptyAddon->empty_bottle_product_id;
        $CustomerStock->save();
      
        }
       
        $CustomerStock = new CustomerStock;
        $CustomerStock->customer_id = $customerID;
        $CustomerStock->out_stock = $request->no_of_empty_bottile;  // Set initial stock
        $CustomerStock->deposit = $detail->amount;  // Set initial deposit
        $CustomerStock->product_id=$empty_bottle_product_id;
        $CustomerStock->save();
       


        $returnInvoice_no =  ApiInvoiceNumber::ReturnInvoice('sales_return',$request->store_id);
        $goodsOutReturn=new GoodsOutReturnApi;
        $goodsOutReturn->customer_id=$customerID;
        $goodsOutReturn->bill_mode='CASH';
        $goodsOutReturn->in_date=Carbon::now()->toDatestring();
        $goodsOutReturn->in_time=date('H:i:s');
        $goodsOutReturn->invoice_no=$returnInvoice_no;
        $goodsOutReturn->van_id=$request->van_id;
        $goodsOutReturn->user_id=$request->user_id;
        $goodsOutReturn->store_id=$request->store_id;
        $goodsOutReturn->save();
        
        $returnProduct=Product::find($empty_bottle_product_id);
        $returnProductDetail=ProductDetail::where('product_id',$empty_bottle_product_id)->where('store_id',$request->store_id)->first();
        $returnType=ReturnType::where('store_id',$request->store_id)->first();
        $returnDetail = new GoodsOutReturnDetailApi;
        $returnDetail->goods_out_id=$goodsOutReturn->id;
        $returnDetail->item_id=$empty_bottle_product_id;
        $returnDetail->unit=$returnProductDetail->unit;
        $returnDetail->quantity = $request->no_of_empty_bottile;
        $returnDetail->product_type=$returnType->id;
        $returnDetail->mrp = 0;
        $returnDetail->taxable=0;
        $returnDetail->tax_amt=0;
        $returnDetail->amount=0;
        $returnDetail->convert_qty=0;
        $returnDetail->van_id=$request->van_id;
        $returnDetail->user_id=$request->user_id;
        $returnDetail->customer_id=$customerID;
        $returnDetail->in_date=Carbon::now()->toDatestring();
        $returnDetail->store_id=$request->store_id;
        $returnDetail->status=1;
        $returnDetail->save();

        ApiInvoiceNumber::updateinvoiceNumber('sales_return',$request->store_id);
        ApiInvoiceNumber::updateinvoiceNumber('sales_invoice',$request->store_id);
        });
        if($WaterSales){ 
            return response()->json(['data'=>$WaterSales,'success'=>true,'messages'=>['Data Inserted']]);
        }
        else{
            return response()->json(['data'=>[],'success'=>false,'messages'=>['No data Inserted']]);
    } 
        return back();   
    } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }     
    
    }
    public function get_customer_stock(Request $request)
    {
        try {
            // Step 1: Get unique coupon_master_id values from CustomerCouponStock
            $uniqueCouponMasterIds = CustomerCouponStock::where('customer_id', $request->customer_id)
                ->where('status', 'Available')
                ->pluck('coupon_master_id')
                ->unique();
        
            // Step 2: Retrieve CouponMaster records along with related CouponDetail data
            $couponMasters = CouponMaster::whereIn('id', $uniqueCouponMasterIds)
                ->with('couponDetails') // Assuming a hasMany relationship in CouponMaster model
                ->get();
        
            // Step 3: Retrieve CustomerStock data
            $customerStock = CustomerStock::where('customer_id', $request->customer_id)
            ->selectRaw('SUM(stock) - SUM(out_stock) as stock')
            ->first();
        
            // Check if any couponMasters and customerStock data was found
            return response()->json([
                'data' => $customerStock,
                'stock' => $couponMasters,
                'success' => true,
                'messages' => []
            ]);
            
            if ($couponMasters->isNotEmpty() && $customerStock) {
               
            } else {
                return response()->json([
                    'data' => [],
                    'success' => false,
                    'messages' => ['No data found']
                ]);
            }
        } catch (\Exception $e) {
            // Log the exception message if needed
            \Log::error('Error retrieving data: ' . $e->getMessage());
            
            return response()->json([
                'data' => [],
                'success' => false,
                'messages' => ['An error occurred: ' . $e->getMessage()]
            ], 500); // Respond with a 500 Internal Server Error status
        }
        
    }
    
}
