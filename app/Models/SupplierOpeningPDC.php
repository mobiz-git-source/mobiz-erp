<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class SupplierOpeningPDC extends Model
{
    use HasFactory ,SoftDeletes;
      protected $table = 'supplier_opening_pdc';
    
    protected $fillable = [
        'supplier_id',
        'type', // Receipt/Payment
        'date',
        'reference_no',
        'amount',
        'cheque_no',
        'cheque_date',
        'bank',
        'remarks',
        'status', // Pending, Cleared, Bounced
        'store_id',
        'user_id'
    ];

    protected $casts = [
        'date' => 'date',
        'cheque_date' => 'date',
        'amount' => 'decimal:3'
    ];

    // Relationships
    public function businessPartner()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

   public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'bank', 'id');
    }

    public function pdcRealisation()
    {
        return $this->hasMany(BankReconciliation::class, 'master_id')
            ->where('payment_type', 'opening_pdc');
    }


    public function getBankNameAttribute()
    {
        if ($this->relationLoaded('bank') && $this->bank) {
            return $this->bank->bank_name;
        }
        
        // If bank relationship is not loaded or doesn't exist
        $bank = BankMaster::find($this->bank);
        return $bank ? $bank->bank_name : 'N/A';
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
