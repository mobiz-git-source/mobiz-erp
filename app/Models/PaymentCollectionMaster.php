<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\AccountTransactions;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AccountTransactionController;
class PaymentCollectionMaster extends Model
{
    protected $table = 'payment_collection_master';
protected $fillable = [
    'customer_id',
    'in_date',
    'in_time',
    'collection_type',
    'bank',
    'bank_id',
    'cheque_date',
    'cheque_no',
    'voucher_no',
    'total_amount',
    'bank_charge',
    'van_id',
    'user_id',
    'store_id',
    'day_close',
    'day_close_id',
    'account_type',
    'round_off',
    'status',
    'reversal_invoice_no',
    'narration',
    'allocationType',
];    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    
       public function detail(){
        return $this->hasMany('App\Models\PaymentCollection','master_id')
          ->join('goods_out','goods_out.id','=','sales_payment_collection.goods_out_id')
        ->select('sales_payment_collection.*','goods_out.invoice_no as invoice_no');
         
     }
  
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
      public function employee()
    {
        return $this->belongsTo(Payroll::class, 'customer_id');
    }
     public function sales(){
      return $this->hasMany(PaymentCollection::class, 'master_id');

    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }

  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }

  public function scopeUserData($query,$user_id)
  {
       return $query->where(function($query)use ($user_id) {
                          if ($user_id) {
                              $query->where('user_id',$user_id);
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
           public function scopeIntwodateCreated($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('created_at', [$from_date, $to_date]);
                           }
                            });
   } 
   public function scopeCustomerData($query,$customer)
   {
        return $query->where('customer_id',$customer);
   }
   public function goodsOut()
{
    return $this->belongsTo(GoodsOut::class, 'master_id', 'id');
}
 
}
