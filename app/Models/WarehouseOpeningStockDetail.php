<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class WarehouseOpeningStockDetail extends Model
{
    protected $table = 'warehouse_opening_stock_details';
    protected $fillable = ['id', 'warehouse_opening_stock_id','product_id','unit_id','quantity','store_id','user_id','expiry','batch_code','rate','total'];
    use HasFactory;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function product(){
        
     return $this->hasMany(Product::class,'id','product_id');
  }
  public function units(){
        
     return $this->hasMany(Unit::class,'id','unit_id');
  }
}
