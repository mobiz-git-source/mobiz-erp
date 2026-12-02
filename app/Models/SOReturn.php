<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\AccountTransactions;
use App\Http\Controllers\AccountTransactionController;
class SOReturn extends Model
{
    protected $table = 'so_return';
    protected $fillable = ['id', 'customer_id','bill_mode','in_date','in_time','invoice_no','delivery_no','other_charge','discount','round_off','total','total_tax','grand_total','receipt','balance','order_type','if_vat','user_id','store_id','status','return_date'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Models\SOReturnDetail','goods_out_id')
          ->join('products','products.id','=','so_return_detail.item_id')
          ->join('units','units.id','=','so_return_detail.unit')
          ->join('return_type','return_type.id','=','so_return_detail.product_type')
           ->join('taxes','taxes.id','=','products.tax_id')->select('so_return_detail.*','products.*','units.name as unit','taxes.percentage','return_type.name as product_type','so_return_detail.unit as unit_id','so_return_detail.product_type as product_type_id');
         
     }
        public function soreturndetail(){
    return $this->hasMany(SOReturnDetail::class, 'goods_out_id');
}
   
    
      public function collection(){
       
       return $this->hasMany('App\Models\PaymentCollection','goods_out_id');
    }
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('so_return.store_id',Auth::user()->store_id);
    }
    
     public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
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
    
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 
     public function cust()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
//  new code
}
