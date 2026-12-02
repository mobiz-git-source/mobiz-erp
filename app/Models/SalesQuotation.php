<?php

namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SalesQuotation extends Model
{
    protected $table = 'sales_quotation';
    protected $fillable = ['id', 'customer_id','bill_mode','in_date','in_time','invoice_no','delivery_no','other_charge','discount','total','total_tax','grand_total','receipt','balance','order_type','if_vat','van_id','user_id','store_id','status','warehouse_id','narration',
  'currency_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail()
{
    return $this->hasMany(SalesQuotationDetail::class, 'goods_out_id', 'id');
}
// public function detail()
// {
//     return $this->hasMany(SalesQuotationDetail::class, 'goods_out_id', 'id')
//         ->join('products', 'products.id', '=', 'sales_quotation_detail.item_id')
//         ->join('units', 'units.id', '=', 'sales_quotation_detail.unit')
//         ->join('product_type', 'product_type.id', '=', 'sales_quotation_detail.product_type')
//         ->leftJoin('taxes', 'taxes.id', '=', 'products.tax_id')
//         ->select(
//             'sales_quotation_detail.*',
//             'units.id as unit_id',
//             'units.name as unit_name', // Changed from 'unit' to avoid conflict
//             'products.name as product_name', // Changed from 'product_name' to avoid conflict
//             'product_type.name as product_type_name',
//             'taxes.percentage as tax_percentage'
//         );
// }
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('sales_quotation.store_id',Auth::user()->store_id);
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

public function currency()
{
    return $this->belongsTo(Currancy::class, 'currency_id');
}
}
