<?php

namespace App\Models; 

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class WarehousePurchaseAccrualAmount extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = [
        'purchase_id',
        'purchase_detail_id',
        'product_id',
        'month_no',
        'accrual_date',
        'accrual_account_id',
        'amount',
        'store_id',
        'user_id',
         'product_type',
    ];
    
    protected $table = 'warehouse_purchase_accrual_amount';

     public function account()
    {
        return $this->belongsTo(AccountHead::class, 'accrual_account_id');
    }
      protected $casts = [
        'amount' => 'decimal:3',
        'deleted_at' => 'datetime', // ← add this
    ];
    

    // Relationships
    public function purchase()
    {
        return $this->belongsTo(WarehousePurchase::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function accrualAccount()
    {
        return $this->belongsTo(AccountHead::class, 'accrual_account_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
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
