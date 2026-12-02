<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentMethod extends Model
{
       use HasFactory,SoftDeletes;
    protected $table = 'payment_methods';
    protected $fillable = ['name', 'type', 'store_id','user_id'];

    public function scopeStore($query)
{
    return $query->where('store_id', auth()->user()->store_id);
}
}
