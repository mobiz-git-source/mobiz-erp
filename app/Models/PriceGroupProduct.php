<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceGroupProduct extends Model
{
    protected $table = 'price_group_product';
     protected $fillable = [
        'price_group_id',
        'product_id',
        'unit_id',
        'rate',
        'min_qty',
        'min_rate',
        'store_id',
        'user_id',
    ];
    use HasFactory;
}
