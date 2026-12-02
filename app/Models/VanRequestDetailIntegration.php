<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class VanRequestDetailIntegration extends Model
{
    protected $table = 'van_request_detail_integration';
  
    use HasFactory,SoftDeletes;
    
    public static function create_detail($request,$master_id)
    {
        $product=Product::find($request->item_id);
        $unit=Unit::find($request->unit);
        if(!$product){return 'Product Not Found';}
        if(!$unit){return 'Unit Not Found';}
      $detail=new VanRequestDetailIntegration;
      $detail->van_request_id=$master_id;
      $detail->item=$request->item_id ?? null;
      $detail->unit=$unit->name ?? null;
      $detail->quantity=$request->approved_quantity;
      $detail->save();
      
    }
   
}
