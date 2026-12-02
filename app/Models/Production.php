<?php
 
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Production extends Model
{
    protected $table = 'production_master';
    protected $fillable = ['id', 'in_date','in_time','invoice_no','product_id','quantity','user_id','store_id','no_of_labourse','shift_id','production_store','unit','production_cost','type','distributor_id','expiry_date','manufacturer_details_required'];
    use HasFactory,SoftDeletes;
    // ✅ FIX (2026-08-27): removed `protected $dateFormat = 'Y-m-d';`.
    // This setting is model-WIDE — it formats every date/datetime attribute
    // the same way, including the automatic created_at/updated_at
    // timestamps, not just in_date as presumably intended. That silently
    // stripped the time off created_at/updated_at on every save (storing
    // e.g. "2026-08-27 00:00:00" instead of the real time). in_date is
    // already a DATE-typed column in MySQL, so it discards any time
    // component on its own — this override was unnecessary for it and
    // harmful for the timestamps.
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    
    public function detail(){
        return $this->hasMany('App\Models\ProductionDetail','production_id')
         ->whereNull('production_detail.deleted_at')
          ->join('products','products.id','=','production_detail.bom_product_id')
            ->join('units','units.id','=','production_detail.bom_unit')
          ->select('production_detail.*','units.name as detail_unit_name','products.name as producName','products.product_type as product_type')->orderBy('products.name','ASC');
         
     }
     public function bydetail(){
      return $this->hasMany('App\Models\ProductionByProductDetail','bom_master')
      ->whereNull('production_by_product_detail.deleted_at')
        ->join('products','products.id','=','production_by_product_detail.by_product_id')
          ->join('units','units.id','=','production_by_product_detail.by_unit')
          ->select('production_by_product_detail.*','units.name as unit','products.name as producName','products.product_type as product_type')->orderBy('products.name','ASC');
       
   }

        public function combonetDetail(){
          $consumed = ShiftWiseProduct::Store()->where('type', 'Consumed')->pluck('product_id')->toArray();

        return $this->hasMany('App\Models\ProductionDetail','production_id')
          ->join('products','products.id','=','production_detail.bom_product_id')
          ->whereIn('bom_product_id', $consumed)
          ->select('production_detail.*','products.name as producName','products.id as productId','products.product_type as product_type')->orderBy('products.name','ASC');
         
     }

     public function byproductdetail(){
      $produced = ShiftWiseProduct::Store()->where('type', 'Produced')->pluck('product_id')->toArray();

      return $this->hasMany('App\Models\ProductionByProductDetail','bom_master')
        ->join('products','products.id','=','production_by_product_detail.by_product_id')
        ->whereIn('by_product_id', $produced)
          ->select('production_by_product_detail.*','products.name as producName','products.id as productId','products.product_type as product_type')->orderBy('products.name','ASC');
       
   }
    public function scopeStore($query)
    {
         return $query->where('production_master.store_id',Auth::user()->store_id);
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
    public function scopeWithProduct($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('product_id', $value);
        }
         });

    }
    public function scopeWithShift($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('shift_id', $value);
        }
         });

    }
    // public function scopeWithProductionStore($query)
    // {
    //   $storeId=Auth::user()->production_store;
    //   return $query->where(function($query)use ($storeId) {
    //     if ($storeId) {
    //         $query->where('production_store', $storeId);
    //     }
    //      });

    // }
    public function scopeWithProductionStore($query,$storeId)
    {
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
  public function unit()
{
    return $this->belongsTo(Unit::class, 'unit');
}

     
   public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function mainproducts()
    {
        return $this->belongsTo(Product::class, 'product_id','id');
    }
    public function products(){
     
      return $this->hasMany(Product::class,'id','product_id');
   }
   public function shift(){
     
    return $this->hasMany(Shift::class,'id','shift_id');
 }
 public function workCenter(){
     
  return $this->hasMany(WorkCenter::class,'id','work_center_id');
}
public function bom(){
     
  return $this->hasMany(Bom::class,'id','bom_id');
}
public function productionOrder(){
     
  return $this->hasMany(ProductionOrder::class,'id','production_order_id');
}
public function warehouse(){
        
  return $this->hasMany(Warehouse::class,'id','production_store');
}

 public function unitData()
{
    return $this->belongsTo(Unit::class, 'unit', 'id');
}

    
  public function getUnitNameAttribute()
{
    return $this->unitData->name ?? '';
}

    
    // Or add this computed attribute
    public function getUnitIdForConversionAttribute()
    {
        return $this->unit_id; // Uses the getUnitIdAttribute() above
    }
  public function shifts()
    {
        return $this->belongsTo(Shift::class, 'shift_id', 'id');
    }
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    public function workCenters()
    {
        return $this->belongsTo(WorkCenter::class, 'work_center_id', 'id');
    }

    public function warehouses()
    {
        return $this->belongsTo(Warehouse::class, 'production_store', 'id');
    }

    public function users()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

public function productionOrders(){
    return $this->belongsTo(ProductionOrder::class, 'production_order_id', 'id');
}

  public function productionDetail()
    {
        return $this->hasMany(ProductionDetail::class, 'production_id', 'id');
    }

    public function shiftt()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function workCenterr()
    {
        return $this->belongsTo(WorkCenter::class, 'work_center_id');
    }

    public function warehousee()
    {
        return $this->belongsTo(Warehouse::class, 'production_store');
    }

public function productionCosts()
{
    return $this->hasMany(ProductionProductionCost::class, 'production_id');
}

}
