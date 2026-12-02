<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuditStockTransaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'audit_stock_transactions';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'group_no',
        'in_date',
        'in_time',
        'item_id',
        'unit',
        'in_qty',
        'out_qty',
        'converted_in_qty',
        'converted_out_qty',
        'rate',
        'invoice_number',
        'transaction_id',
        'transaction_type',
        'description',
        'user_id',
        'store_id',
    ];

    protected $casts = [
        'in_qty' => 'float',
        'out_qty' => 'float',
        'converted_in_qty' => 'float',
        'converted_out_qty' => 'float',
        'rate' => 'decimal:3',
    ];

    // 🔗 Relationships (optional but recommended)

    public function item()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function unitdata()
    {
        return $this->belongsTo(Unit::class, 'unit');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    // In AuditStockTransaction.php

public function scopeStore($query)
{
    $storeId = auth()->user()->store_id ?? 9;
    return $query->where('store_id', $storeId);
}

public function scopeUserData($query, $userId)
{
    if ($userId && $userId != 0) {
        return $query->where('user_id', $userId);
    }
    return $query;
}




}