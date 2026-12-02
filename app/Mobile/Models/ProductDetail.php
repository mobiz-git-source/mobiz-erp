<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductDetail extends Model
{
    protected $table = 'product_detail';
    protected $fillable = ['id', 'product_id','unit','qty','minimum_rate','op_stock','price','stock_in','stock_out','return_price','barcode'];
    use HasFactory,SoftDeletes;
   
     public function scopeStore($query)
    {
         return $query->where('product_detail.store_id',Auth::user()->store_id);
    }
    public function scopeUnit($query,$unit)
    {
         return $query->where('unit',$unit);
    }
    public function scopeProduct($query,$product)
    {
         return $query->where('product_id',$product);
    }
    public function product()
{
    return $this->belongsTo(Product::class, 'product_id');
}
    public function units(){
        
        return $this->hasMany(Unit::class,'id','unit')->select('id','name');
     }

public function unitRelation()
{
    return $this->belongsTo(Unit::class, 'unit', 'id')->select('id', 'name');
}
}
