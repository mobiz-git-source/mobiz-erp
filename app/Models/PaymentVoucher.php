<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class PaymentVoucher extends Model
{
    protected $table = 'payment_voucher';
    protected $fillable = ['id','customer_id','expense_id', 'invoice_no','in_date','in_time','amount','vat_amount','total_amount','paid_amount','status','description','store_id','user_id'];
    use HasFactory,SoftDeletes;
    public static function create_payment_voucher($request)
    {
   
        $request['store_id']=Auth::user()->store_id;
        $request['user_id']=Auth::user()->id;
        $request['in_time']=date('H:i:s');
        $invoice_no =  InvoiceNumber::nextInvoiceNumber('payment_voucher',Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
        $request['invoice_no']=$invoice_no;
        // Status convention: 2 = Confirmed (set on create), 0 = Cancelled
        // (see PaymentVoucherController::cancel()).
        $request['status']=self::STATUS_CONFIRMED;
        $master=self::create($request->all());
        $master=PaymentVoucher::find($master->id);
        InvoiceOutstanding::create_master($master,"payment_voucher");

        // FIX (2026-10-04): the voucher's invoice_outstanding row was never
        // given a status, so it fell to the column default (0) and looked
        // cancelled to every report and check that filters on status = 1
        // (confirmed: 68 active vouchers in store 18, e.g. PV0108-PV0620
        // for customer 5480). invoice_outstanding uses 1 = active,
        // 0 = cancelled -- set it explicitly here.
        InvoiceOutstanding::where('master_id', $master->id)
            ->where('invoice_type', 'payment_voucher')
            ->where('store_id', $master->store_id)
            ->update(['status' => 1]);

        // (2026-11-18) number already claimed by nextInvoiceNumber() above
        return $master;

    }

    public const STATUS_CANCELLED = 0;
    public const STATUS_CONFIRMED = 2;

    public function getStatusTextAttribute()
    {
        return [
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_CONFIRMED => 'Confirmed',
        ][(int) $this->status] ?? 'Unknown';
    }
    public function customer(){
       
        return $this->hasMany('App\Models\Customer','id','customer_id');
     }
 public function customerr()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}  
 public function expens()
{
    return $this->belongsTo(ExpenseMaster::class, 'expense_id');
} 
     
       public function expense(){
       
          return $this->hasMany('App\Models\ExpenseMaster','id','expense_id');
       }
       
     public function scopeStore($query)
     {
          return $query->where('store_id',Auth::user()->store_id);
     }
     
      public function scopeCustomerData($query,$customer)
     {
          return $query->where('customer_id',$customer);
     }
     public function store(){
        
        return $this->hasMany(Store::class,'id','store_id');
     }
   
     public function user(){
        
        return $this->hasMany(User::class,'id','user_id');
     }
     public function scopeIndate($query,$date)
     {
          return $query->where('in_date',$date);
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
