<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Unit;
class xactSalesOrderIntegrationDetail extends Model
{
    protected $table = 'xact_sales_order_integration_deiail';
  
    use HasFactory,SoftDeletes;
    
  public static function create_detail($request,$master)
    {
      $product=Product::find($request->item_id);
      $unit=Unit::find($request->unit);
      $ProductDetail=ProductDetail::where('product_id',$product->id)->where('unit',$unit->id)->first();
      $detail=new xactSalesOrderIntegrationDetail;
      $detail->goods_out_id=$master->id;
      $detail->TRANS_NO=$master->TRANS_NO;
      $detail->PRODUCT_UNIT_ID=$ProductDetail->ProductUnitId;
      $detail->QTY=$request->quantity;
      $detail->PRICE=$request->mrp;
      $detail->AMOUNT=$request->taxable;
      $detail->save();
      
    }
   
}
