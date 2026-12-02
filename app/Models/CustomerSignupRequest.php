<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;

class CustomerSignupRequest extends Authenticatable
{
    protected $table = 'customer_signup_requests';

    protected $fillable = [
        'full_name',
        'company_name',
        'email',
        'mobile',
        'password',
        'status',
        'erp_customer_id',
        'store_id'
    ];

    protected $hidden = [
        'password'
    ];
         public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

       public function customer()
{
    return $this->belongsTo(Customer::class, 'erp_customer_id');
}
}

