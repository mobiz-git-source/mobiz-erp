<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SalesOrderIntegrationDetail extends Model
{
    protected $table = 'sales_order_integration_deiail';
  
    use HasFactory,SoftDeletes;
    
  public static function create_detail($request,$master_id)
    {
        $product=Product::find($request->item_id);
        $unit=Unit::find($request->unit);
        $productType=ProductType::find($request->product_type);
        
       $detail=new SalesOrderIntegrationDetail;
      $detail->goods_out_id=$master_id;
      $detail->stock_item_name=$request->item_id;
      $detail->unit=$unit->name;
      $detail->actual_qty=$request->quantity;
      $detail->billed_qty=$request->quantity;
      $detail->rate=$request->mrp;
      $detail->disc_per=0;
      $detail->amount=$request->taxable;
      $detail->product_type=$productType->name;
      $detail->save();
      
    }
   
}
