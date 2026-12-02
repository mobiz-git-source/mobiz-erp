<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerContact extends Model
{
    use HasFactory;

    protected $table = 'customer_contacts';
    
    protected $fillable = [
        'customer_id',
        'name',
        'email',
        'phone',
        'date_of_birth',
        'role',
        'store_id',
        'user_id'
    ];

    protected $dates = [
        'date_of_birth'
    ];

    // Relationship with Customer
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
    // In your Customer model
public function contacts()
{
    return $this->hasMany(CustomerContact::class, 'customer_id');
}
}