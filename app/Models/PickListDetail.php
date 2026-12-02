<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PickListDetail extends Model
{
    protected $table = 'pick_list_detail';
   
    use HasFactory,SoftDeletes;
  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('pick_list_detail.store_id',Auth::user()->store_id);
    }
    public function deliveryNote()
{
    return $this->hasOne(DeliveryNote::class, 'picklist_id', 'goods_out_id');
}
   public function scopeExhange($query)
    {
         return $query->where('product_type',3);
    }
 public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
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
  public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
   
}
