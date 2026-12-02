<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ByProductDetail extends Model
{
    protected $table = 'bom_by_product_detail';
    protected $fillable = ['id', 'bom_master','user_id','by_product_id','by_unit','by_quantity','base_quandity','store_id'];
    use HasFactory,SoftDeletes;
    
 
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
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
     public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
  }
   
}
