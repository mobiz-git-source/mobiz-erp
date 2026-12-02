<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class VanOffloadRequestDetailIntegration extends Model
{
    protected $table = 'van_offload_request_detail_integration';
  
    use HasFactory,SoftDeletes;
    
    public static function create_detail($request,$master_id)
    {
      $product=Product::find($request->item_id);
      $unit=Unit::find($request->unit);
      $return_type=ReturnType::find($request->return_type);
      $detail=new VanOffloadRequestDetailIntegration;
      $detail->van_request_id=$master_id;
      $detail->item=$request->item_id;
      $detail->type = $return_type ? $return_type->type : null; // Check if $return_type exists 
      $detail->unit=$unit->name; 
      $detail->quantity=$request->quantity;
      $detail->save();
      
    }
   
}
