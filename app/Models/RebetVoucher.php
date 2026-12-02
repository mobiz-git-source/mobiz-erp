<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class RebetVoucher extends Model
{
    protected $table = 'rebet_voucher';
    protected $fillable = ['id','customer_id', 'invoice_no','in_date','year','month','in_time','amount','vat_amount','total_amount','paid_amount','status','description','store_id','user_id'];
    use HasFactory,SoftDeletes;
    public static function create_payment_voucher($request)
    {
   
      $inDate = \Carbon\Carbon::parse($request->in_date);
        $request['store_id']=Auth::user()->store_id;
        $request['user_id']=Auth::user()->id;
        $request['in_time']=date('H:i:s');
        $request['month'] = $inDate->format('M'); // e.g., "Aug"
        $request['year'] = $inDate->format('Y');  // e.g., "2025"
        $invoice_no =  InvoiceNumber::nextInvoiceNumber('rebet_voucher',Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
        $request['invoice_no']=$invoice_no;
        $master=self::create($request->all());
        // (2026-11-18) number already claimed by nextInvoiceNumber() above
        return $master; 

    }
    public function customergroup(){
       
        return $this->hasMany('App\Models\CustomerGroup','id','customer_id');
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
