<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class DayClose extends Model
{
    protected $table = 'day_close';
   protected $fillable = [
    'in_date',
    'in_time',
    'invoice_no',
    'store_id',
    'van_id',
    'user_id',
    'scheduled',
    'visited',
    'not_visited',
    'visit_pending',
    'no_of_sales',
    'amount_of_sales',
    'no_of_order',
    'amount_of_order',
    'no_of_returns',
    'amount_of_returns',
    'collection_cash_amount',
    'collection_no_of_cheque',
    'collection_cheque_amount',
    'last_day_balance_amount',
    'last_day_balance_no_of_cheque',
    'last_day_balance_cheque_amount',
    'expense',
    'cash_deposited',
    'cash_hand_over',
    'no_of_cheque_deposited',
    'cheque_deposited_amount',
    'no_of_cheque_hand_over',
    'cheque_hand_over_amount',
    'balance_cash_in_hand',
    'no_of_cheque_in_hand',
    'cheque_amount_in_hand',
    'approvel'
]; 
    use HasFactory,SoftDeletes;
     public function setInDateAttribute($value)
{
    $this->attributes['in_date'] = Carbon::parse($value)->format('Y-m-d');
}
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
      public function scopePending($query)
    {
         return $query->where('approvel',0);
    }
    
     public function scopeApproved($query)
    {
         return $query->where('approvel',1);
    }
     public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }

    public function documents()
{
    return $this->hasMany(DayCloseDocument::class, 'day_close_id');
}
}
