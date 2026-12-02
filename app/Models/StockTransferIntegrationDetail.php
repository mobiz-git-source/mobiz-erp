<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class StockTransferIntegrationDetail extends Model
{
    protected $table = 'stock_transfer_detail_integration';
  
    use HasFactory,SoftDeletes;
    
    public static function create_detail($request,$master_id)
    {
      $detail=new StockTransferIntegrationDetail;
      $detail->master_id=$master_id;
      $detail->item=$request->product_id;
      $detail->unit=$request->unit;
      $detail->quantity=$request->quantity;
      $detail->save();
      
    }
   
}
