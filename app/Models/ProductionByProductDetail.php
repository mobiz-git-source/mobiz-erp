<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductionByProductDetail extends Model
{
    protected $table = 'production_by_product_detail';
    protected $fillable = ['id', 'bom_master','user_id','by_product_id','by_unit','by_quantity','by_actual_quantity','store_id'];
    use HasFactory,SoftDeletes;
    
  
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
  public function unitRelation()
{
    return $this->belongsTo(Unit::class, 'by_unit', 'id');
}  


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function master()
    {
        return $this->belongsTo(GoodsOut::class, 'goods_out_id', 'id');
    }
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
     public function product(){
      return $this->belongsTo(Product::class, 'by_product_id', 'id');
   //   return $this->hasMany(Product::class,'id','by_product_id');
  }
   
}
