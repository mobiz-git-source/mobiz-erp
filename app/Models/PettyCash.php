<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class PettyCash extends Model
{
    protected $table = 'petty_cash';
    protected $fillable = ['id','salesman_id', 'invoice_no','in_date','in_time','amount','status','description','store_id','user_id','day_close'];
    use HasFactory,SoftDeletes;
    public static function create_petty_cash($request)
    {
   
        $invoice_no =  InvoiceNumber::nextInvoiceNumber('petty_cash',Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
        
        $master=new PettyCash;
        $master->invoice_no=$invoice_no;
        $master->in_date=$request->in_date;
        $master->in_time=date('H:i:s');
        $master->salesman_id=$request->salesman_id;
        $master->bank_id=$request->bank_id;
        $master->amount=$request->amount;
        $master->description=$request->description;
        $master->store_id=Auth::user()->store_id;
        $master->user_id=Auth::user()->id;
        $master->save();
        // (2026-11-18) number already claimed by nextInvoiceNumber() above
        return $master;

    }
    public function salesman(){
       
        return $this->hasMany('App\Models\User','id','salesman_id');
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
    public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'bank_id');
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
