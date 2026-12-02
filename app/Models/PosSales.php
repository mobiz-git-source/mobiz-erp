<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PosSales extends Model
{
    protected $table = 'goods_out';
    protected $fillable = ['id', 'customer_id','bill_mode','in_date','in_time','invoice_no','delivery_no','other_charge','discount','total','total_tax','grand_total','receipt','balance','order_type','if_vat','van_id','user_id','store_id','status','warehouse_id','bank_charge','bank_reference','amount_paid','narration'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Models\PosSalesDetail','goods_out_id')
          ->join('products','products.id','=','pos_sales_detail.item_id')
            ->join('units','units.id','=','pos_sales_detail.unit')
            ->join('product_type','product_type.id','=','pos_sales_detail.product_type')
           ->join('taxes','taxes.id','=','products.tax_id')->select('pos_sales_detail.*','units.id as unit_id','units.name as unit','products.*','taxes.percentage','product_type.name as product_type','product_type.id as product_type_id','pos_sales_detail.id as detail_id');
         
     }
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('pos_sales.store_id',Auth::user()->store_id);
    }
  
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }
    public function warehouse(){
        
      return $this->hasMany(Warehouse::class,'id','warehouse_id');
   }
    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
        }
         });

    }
  
    public function scopeDriver($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('driver_id', $value);
        }
         });

    }
    
   
     public function scopeVan($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('van_id', $value);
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
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
   public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function driver(){
     
    return $this->hasMany(User::class,'id','driver_id');
 }

public function customerDelivery(){
     
  return $this->hasMany(CustomerDelivery::class,'goods_out_id','id',);
}

public function customers()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
}
