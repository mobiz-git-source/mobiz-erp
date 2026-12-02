<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SalesIntegrationDetail extends Model
{
    protected $table = 'sales_integration_deiail';
  
    use HasFactory,SoftDeletes;
    
    public static function create_detail($request,$master_id)
    {
        $product=Product::find($request->item_id);
        $unit=Unit::find($request->unit);
        $productType=ProductType::find($request->product_type);
        
       $detail=new SalesIntegrationDetail;
      $detail->goods_out_id=$master_id;
      if ($product && $unit) { // Ensure $product and $unit are not null
        $detail->stock_item_name = $request->item_id;
        $detail->unit = $unit->name;
    } else {
        // Handle the error or fallback logic if $product or $unit is null
        // Example:
        $detail->stock_item_name =$request->item_id;
        $detail->unit = $unit ? $unit->name : 'Unknown Unit';
    }
      $detail->actual_qty=$request->quantity;
      $detail->billed_qty=$request->quantity;
      $detail->rate=$request->mrp;
      $detail->disc_per=0;
      $detail->amount=$request->taxable;
      if ($productType) { // Ensure $productType is not null
        $detail->product_type = $productType->name;
    } else {
        // Handle the case where $productType is null
        $detail->product_type = 'Unknown Product Type'; // Optional fallback value
    }
      $detail->save();
      
    }
   
}
