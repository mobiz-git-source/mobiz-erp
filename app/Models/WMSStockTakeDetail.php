<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class WMSStockTakeDetail extends Model
{
      use HasFactory,SoftDeletes;
    protected $table = 'wms_stock_take_detail';
    protected $fillable = [
    'stock_take_id',
    'item_id',
    'product_type',
     'bin_id',
    'unit',
    'batch',
    'expiry',
    'quantity',
    'warehouse_id',
    'user_id',
    'store_id',
    'approved_quantity',
    'warehouse_qty',
    'stock_deffrence',
    'convert_qty',
    'status'
];
    public function product(){
     
        return $this->hasMany(Product::class,'id','item_id');
     }
     public function units(){
        
        return $this->hasMany(Unit::class,'id','unit');
     }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function products()
{
    return $this->belongsTo(Product::class, 'item_id');
}

   public function bins()
{
    return $this->hasMany(Warehouse::class,'id','bin_id');

}


public function unitRelation()
{
    return $this->belongsTo(Unit::class, 'unit', 'id');
}


}
 