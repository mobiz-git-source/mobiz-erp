<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountsPaymentDetail extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'accounts_payment_detail';

   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function payment()
{
    return $this->belongsTo(AccountsPayment::class, 'accounts_payment_id');
}

public function accountHead()
{
    return $this->belongsTo(AccountHead::class, 'account_id');
}


   
}
