<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegister extends Model
{
    protected $fillable = [
        'store_id',
        'user_id',
        'register_id',
        'opening_amount',
        'closing_amount',
        'system_sales_cash',
        'system_sales_card',
        'system_sales_qr',
        'total_expenses',
        'total_refunds',
        'difference',
        'opened_at',
        'closed_at',
        'status',
        'notes',
    ];

    protected $casts = ['opened_at' => 'datetime', 'closed_at' => 'datetime'];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
        public function goodsOut()
    {
    return $this->hasMany(GoodsOutApi::class, 'cash_registers_id');
    }
}
