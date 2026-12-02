<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PaymentChannel extends Model
{
    use HasFactory;

    protected $table = 'payment_channels';
    
    protected $fillable = [
        'store_id',
        'channel_name',
        'channel_type',
        'provider_name',
        'supplier_id',
        'bank_id',
        'user_id',
        'commission_percent',
        'merchant_id',
        'terminal_id',
        'is_active'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'commission_percent' => 'decimal:2',
    ];
    
    // Relationships
    public function store()
    {
        return $this->belongsTo(Store::class);
    }
    
    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
    
    public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'bank_id');
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}