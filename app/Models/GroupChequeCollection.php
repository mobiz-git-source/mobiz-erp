<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class GroupChequeCollection extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'cheque_collection_group_customer';
   
    protected $fillable = ['in_date','in_time','customer_group_id', 'collection_type','cheque_date','bank','cheque_no','description','van_id','user_id','store_id','day_close','status','invoice_no','payment_channel_id','isadvanceAmount'];
   
    public function scopeStore($query)
    {
        
         return $query->where('cheque_collection_group_customer.store_id',Auth::user()->store_id);
    }
    public function customergroup(){
     
        return $this->hasMany(CustomerGroup::class,'id','customer_group_id');
     }
     public function customer(){
     
          return $this->hasMany(Customer::class,'id','customer_group_id');
       }
       public function user(){
     
          return $this->hasMany(User::class,'id','user_id');
       }
             public function scopeIntwodate($query,$from_date,$to_date)
        {
             return $query->where(function($query)use ($from_date,$to_date) {
                                if ($from_date && $to_date) {
                                    $query->whereBetween('cheque_collection_group_customer.in_date', [$from_date, $to_date]);
                                }
                                 });
        } 
  public function scopeIntwodateCreated($query, $from_date, $to_date)
{
    return $query->where(function ($query) use ($from_date, $to_date) {
        if ($from_date && $to_date) {
            $from = Carbon::parse($from_date)->startOfDay(); // 00:00:00
            $to = Carbon::parse($to_date)->endOfDay();       // 23:59:59
            $query->whereBetween('cheque_collection_group_customer.created_at', [$from, $to]);
        }
    });
}
        public function van(){
        
          return $this->hasMany(Van::class,'id','van_id');
       }
}
