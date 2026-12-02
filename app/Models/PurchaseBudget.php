<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PurchaseBudget extends Model
{
    use SoftDeletes;

    protected $table = 'purchase_budgets';

    const PERIOD_MONTHLY = 1;
    const PERIOD_YEARLY  = 2;

    protected $fillable = [
        'store_id',
        'product_id',
        'supplier_id',
        'period_type',
        'period_year',
        'period_month',
        'budget_amount',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'budget_amount' => 'decimal:2',
    ];

    /**
     * Matches the Store() convention used on Purchase / Currancy etc.
     * ::Store() -> current user's store, ::Store($id) -> explicit store.
     */
    public function scopeStore($query, $storeId = null)
    {
        return $query->where('store_id', $storeId ?? (Auth::check() ? Auth::user()->store_id : null));
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public static function periodLabel(int $type): string
    {
        return $type === self::PERIOD_YEARLY ? 'Yearly' : 'Monthly';
    }
}
