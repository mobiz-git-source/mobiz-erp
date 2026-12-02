<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class xactSalesIntegrationDetail extends Model
{
    protected $table = 'xact_sales_integration_deiail';
  
    use HasFactory,SoftDeletes;
    
  public static function create_detail($request,$master)
    {
      $product=Product::find($request->item_id);
 
      $detail=new xactSalesIntegrationDetail;
      $detail->goods_out_id=$master->id;
      $detail->TRANS_NO=$master->TRANS_NO;
      $detail->PRODUCT_UNIT_ID=$product->ProductUnitId;
      $detail->QTY=$request->quantity;
      $detail->PRICE=$request->mrp;
      $detail->AMOUNT=$request->taxable;
      $detail->save();
      
    }
   
}
