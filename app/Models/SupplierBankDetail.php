<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierBankDetail extends Model
{
    use HasFactory;


     protected $table = 'supplier_bank_details';
    
    protected $fillable = [
        'supplier_id',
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
        return $this->belongsTo(Supplier::class,'supplier_id');
    }
}
