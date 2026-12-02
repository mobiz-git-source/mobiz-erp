<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierContact extends Model
{
    use HasFactory;

    protected $table = 'supplier_contacts';
    
    protected $fillable = [
        'supplier_id',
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
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
    // In your Customer model
public function contacts()
{
    return $this->hasMany(SupplierContact::class, 'supplier_id');
}
}
