<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class WmsPackingDetail extends Model
{
    use HasFactory,SoftDeletes;
      protected $table = 'wms_packing_detail';
      protected $fillable = ['id','packing_master_id',
      'item_id','cartoon_barcode',
      'qty','packing_qty',
      'store_id','user_id','status'
    ];    
      
    public function item()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }
    public function packingMaster()
{
    return $this->belongsTo(WmsPackingMaster::class, 'packing_master_id');
}
public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
