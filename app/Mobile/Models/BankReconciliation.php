<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class BankReconciliation extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'pdc_realisation';
   protected $guarded = []; // to allow all
    protected $fillable = [
        'master_id',
        'invoice_no',
        'payment_type',
        'transaction_type',
        'in_date',
        'bank',
        'cheque_date',
        'cheque_no',
        'reference_no',
        'amount',
        'party_id',
        'party_table',
        'from_id',
        'to_id',
        'from_type',
        'to_type',
        'mode_of_payment',
        'store_id',
        'user_id',
        'cleared_on',
         'status',

    ];
    protected $casts = [
    'in_date' => 'date:Y-m-d',
    'cheque_date' => 'date:Y-m-d',
];
  
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function accountsPayment()
    {
        
        return $this->belongsTo(BankMaster::class, 'party_id');
    }
    public function customer()
    {
        
        return $this->belongsTo(Customer::class, 'party_id');
    }
    public function group(){
     
        return $this->belongsTo(CustomerGroup::class, 'party_id');
     }
    public function from()
{
    return $this->morphTo(__FUNCTION__, 'from_type', 'from_id');
}

public function to()
{
    return $this->morphTo(__FUNCTION__, 'to_type', 'to_id');
}
}
