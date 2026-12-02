<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class BomDetail extends Model
{
    protected $table = 'bom_detail';
    protected $fillable = ['id', 'bom_master','user_id','bom_product_id','bom_unit','bom_quantity','base_quandity','store_id'];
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
     public function bom()
    {
        return $this->belongsTo(Bom::class, 'bom_master', 'id');
    }
   
}
