<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class xactSalesOrderIntegrationDetail extends Model
{
    protected $table = 'xact_sales_order_integration_deiail';
  
    use HasFactory,SoftDeletes;
    
  public static function create_detail($request,$master)
    {
      $product=Product::find($request->item_id);
 
      $detail=new xactSalesOrderIntegrationDetail;
      $detail->goods_out_id=$master->id;
      $detail->TRANS_NO=$master->TRANS_NO;
      $detail->PRODUCT_UNIT_ID=$product->code;
      $detail->QTY=$request->quantity;
      $detail->PRICE=$request->mrp;
      $detail->AMOUNT=$request->taxable;
      $detail->save();
      
    }
   
}
