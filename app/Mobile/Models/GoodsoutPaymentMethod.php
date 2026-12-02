<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GoodsoutPaymentMethod extends Model
{
      use HasFactory,SoftDeletes;
   protected $table = 'goodsout_payment_method';

protected $fillable = [
    'goods_out_id',
    'payment_method_id',
    'amount',
    'in_date',
    'store_id',
    'user_id',
    'customer_id',
    'cash_drawer',
    'cash_register_master_id',
    'cash_registers_id'
];
public function scopeStore($query)
{
    return $query->where('store_id', auth()->user()->store_id);
}

public function method()
{
    return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
}  
public function paymentMethod()
{
    return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
}  
public function paymentType()
{
    return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
}
}
