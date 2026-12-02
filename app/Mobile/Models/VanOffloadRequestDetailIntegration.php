<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class VanOffloadRequestDetailIntegration extends Model
{
    protected $table = 'van_request_detail_integration';
  
    use HasFactory,SoftDeletes;
    
  public static function create_detail($request,$master_id)
    {
        $product=Product::find($request->item_id);
        $unit=Unit::find($request->unit);
        
      $detail=new VanRequestDetailIntegration;
      $detail->van_request_id=$master_id;
      $detail->item=$request->item_id;
      $detail->unit=$unit->name;
      $detail->quantity=$request->quantity;
      $detail->save();
      
    }
   
}
