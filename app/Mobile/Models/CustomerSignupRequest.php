<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;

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
    public function store()
{
    return $this->belongsTo(Store::class, 'store_id');
}

}

