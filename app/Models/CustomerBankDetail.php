<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerBankDetail extends Model
{
    protected $table = 'customer_bank_details';
    
    protected $fillable = [
        'customer_id',
        'bank_code',
        'bank_name',
        'bank_country',
        'branch',
        'swift_code',
        'account_no',
        'iban_no',
        'store_id',
        'user_id'
    ];
    
    // Relationship with Customer
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}