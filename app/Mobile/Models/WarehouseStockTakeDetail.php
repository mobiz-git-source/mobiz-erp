<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class WarehouseStockTakeDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'warehouse_stock_take_detail';
    protected $fillable = [
    'stock_take_id',
    'item_id',
    'unit',
    'batch',
    'expiry',
    'quantity',
    'warehouse_id',
    'user_id',
    'store_id',
    'is_missing'
];
    // public function product(){
     
    //     return $this->hasMany(Product::class,'id','item_id');
    //  }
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
//     public function unit()
// {
//     return $this->belongsTo(Unit::class, 'unit');
// }
public function items()
{
    return $this->hasMany(WarehouseStockTakeDetail::class, 'stock_take_id');
}

// WarehouseStockTakeDetail.php
public function product(){
    return $this->belongsTo(Product::class, 'item_id', 'id');
}

public function unit(){
    return $this->belongsTo(Unit::class, 'unit', 'id');
}
}
