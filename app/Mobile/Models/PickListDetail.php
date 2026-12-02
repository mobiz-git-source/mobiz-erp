<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PickListDetail extends Model
{
    protected $table = 'pick_list_detail';
       protected $fillable = ['id','goods_out_id', 'customer_id','so_id','so_detail_id','item_id','unit','quantity','driver_id','van_id','user_id','store_id','status'];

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
       
       return $this->hasMany('App\Mobile\Models\User','id','user_id');
    }
    public function master(){
       
       return $this->hasMany('App\Mobile\Models\GoodsOutApi','id','goods_out_id');
    }
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
//      public function product(){
        
//      return $this->hasMany(Product::class,'id','item_id');
//   }
  public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}


  public function product()
    {
        return $this->belongsTo(Product::class, 'item_id')
                    ->select('id','name','code','supply_type'); // Only these fields
    }

    public function unitData()
    {
        return $this->belongsTo(Unit::class, 'unit')
                    ->select('id','name'); // Only these fields
    }
    public function picklist()
    {
        return $this->belongsTo(PickList::class, 'goods_out_id');
    }
   
}
