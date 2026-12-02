<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Http\Controllers\AccountTransactionApiController;
class PaymentCollectionMasterApi extends Model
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
    // NOTE: do NOT set $dateFormat = 'Y-m-d' here. It affects every
    // date-castable attribute on this model, including the automatic
    // created_at/updated_at timestamps - overriding it to date-only
    // silently truncates their time component to 00:00:00 on every save.
    // This exact mistake was already found and reverted once before in
    // App\Mobile\Models\InvoiceOutstandingApi (erp project) - Eloquent's default
    // ('Y-m-d H:i:s') is correct and doesn't need overriding.
  
     public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
    }
    public function customerdata()
{
    return $this->belongsTo('App\Mobile\Models\Customer', 'customer_id', 'id');
}
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function scopeUser($query,$user)
    {
         return $query->where('user_id',$user);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function storeInfo(){

     return $this->hasMany(Store::class,'id','store_id');
  }
  public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 
     public function sales(){
      return $this->hasMany(PaymentCollectionApi::class, 'master_id');

    }
    public function scopeIntwodate($query,$from_date,$to_date)
    {
         return $query->where(function($query)use ($from_date,$to_date) {
                            if ($from_date && $to_date) {
                                $query->whereBetween('in_date', [$from_date, $to_date]);
                            }
                             });
    } 
}
