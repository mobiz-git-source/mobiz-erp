<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class StockTakeDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'stock_take_detail';
   public function product(){
     
        return $this->hasMany(Product::class,'id','item_id');
     }
     public function units(){
        
        return $this->hasMany(Unit::class,'id','unit');
     }
         public function products()
{
    return $this->belongsTo(Product::class, 'item_id');
}
}
