<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductionOrderDetail extends Model
{
    protected $table = 'production_order_detail';
    protected $fillable = ['id', 'bom_master','user_id','bom_product_id','bom_unit','bom_quantity','bom_actual_quantity','store_id'];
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
       
       return $this->hasMany('App\Mobile\Models\User','id','user_id');
    }
    public function master(){
       
       return $this->hasMany('App\Mobile\Models\GoodsOutApi','id','goods_out_id');
    }
//      public function units(){
        
//      return $this->hasMany(Unit::class,'id','unit');
//   }
//      public function product(){
        
//      return $this->hasMany(Product::class,'id','item_id');
//   }


 public function product()
    {
        return $this->belongsTo(Product::class, 'bom_product_id');
    }

    public function units()
    {
        return $this->belongsTo(Unit::class, 'bom_unit');
    }

    
   
}
