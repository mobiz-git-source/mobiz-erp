<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductStockTranserDetail extends Model
{
    protected $table = 'product_stock_transfer_detail';
    // protected $fillable = ['id', 'bom_master','user_id','bom_product_id','bom_unit','bom_quantity','bom_actual_quantity','store_id','batch_code','expiry','remarks'];
        protected $fillable = ['id', 'master_id','product_id','unit','batch_code','quantity','expiry','store_id','remarks','user_id','batch_data','transferred_quantity '];

    use HasFactory,SoftDeletes;
    
  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
 

      public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }
    public function master(){
       
       return $this->hasMany('App\Models\GoodsOut','id','goods_out_id');
    }
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
     public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
  }
   
    public function masterr()
    {
        return $this->belongsTo(ProductStockTranser::class, 'master_id');
    }
     public function item()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
      public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit');
    }
     public function unitRelation()
    {
        return $this->belongsTo(Unit::class, 'unit');
    }
}
