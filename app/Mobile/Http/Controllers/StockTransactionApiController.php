<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Mobile\Models\StockTransaction;
class StockTransactionApiController extends Controller
{
    //
    public static function save($group_no, $item_id, $in_qty, $out_qty, $converted_in_qty, $converted_out_qty, $invoice_number, $transaction_id , $transaction_type,$description,$user_id,$van_id){
        
        try {  
            $stock_transactions = new StockTransaction;
            $stock_transactions->in_date =Carbon::now()->toDateString();
            $stock_transactions->in_time=date('H:i:s');
            $stock_transactions->group_no = $group_no;
            $stock_transactions->item_id = $item_id;
            $stock_transactions->in_qty = $in_qty;
            $stock_transactions->out_qty = $out_qty;
            $stock_transactions->converted_in_qty = $converted_in_qty;
            $stock_transactions->converted_out_qty = $converted_out_qty;
            $stock_transactions->invoice_number = $invoice_number;
            $stock_transactions->transaction_id = $transaction_id;
            $stock_transactions->transaction_type = $transaction_type;
            $stock_transactions->description =$description;
            $stock_transactions->user_id =$user_id;
            $stock_transactions->van_id =$van_id;
            $stock_transactions->save();
     } catch (\Exception $e) {

     return \App\Mobile\Support\ApiReply::error($e);
        }
    }
}
