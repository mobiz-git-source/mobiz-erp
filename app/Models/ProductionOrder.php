<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductionOrder extends Model
{ 
    protected $table = 'production_order_master';
    protected $fillable = ['id', 'in_date','in_time','invoice_no','product_id','quantity','user_id','store_id','no_of_labourse','shift_id','production_store','production_plan_item_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Models\ProductionOrderDetail','bom_master')
          ->join('products','products.id','=','production_order_detail.bom_product_id')
            ->join('units','units.id','=','production_order_detail.bom_unit')
          ->select('production_order_detail.*','units.name as unit','products.name as producName');
         
     }
     public function bydetail(){
      return $this->hasMany('App\Models\ProductionOrderByProductDetail','bom_master')
        ->join('products','products.id','=','production_order_by_product_detail.by_product_id')
          ->join('units','units.id','=','production_order_by_product_detail.by_unit')
          ->select('production_order_by_product_detail.*','units.name as unit','products.name as producName');
       
   }
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }

    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
        }
         });

    }
    public function scopeWithProductionStore($query)
    {
      $storeId=Auth::user()->production_store;
      return $query->where(function($query)use ($storeId) {
        if ($storeId) {
            $query->where('production_store', $storeId);
        }
         });

    }
    
    
  
      public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
  
   public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    public function products(){
     
      return $this->hasMany(Product::class,'id','product_id');
   }
   public function units(){
     
    return $this->hasMany(Unit::class,'id','unit');
 }
   public function shift(){
     
    return $this->hasMany(Shift::class,'id','shift_id');
 }
 public function warehouse(){
        
  return $this->hasMany(Warehouse::class,'id','production_store');
}

// In ProductionOrder model
public function productionPlanItem()
{
    return $this->belongsTo(ProductionOrderItem::class, 'production_plan_item_id');
}

public function details()
{
    return $this->hasMany(ProductionOrderDetail::class, 'bom_master');
}

public function byProducts()
{
    return $this->hasMany(ProductionOrderByProductDetail::class, 'bom_master');
}
}
