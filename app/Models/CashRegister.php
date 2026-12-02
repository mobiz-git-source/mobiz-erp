<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashRegister extends Model
{
     protected $table = 'cash_registers';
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

    protected $dates = ['opened_at', 'closed_at'];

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
    return $this->hasMany(GoodsOut::class, 'cash_registers_id');
}
}
