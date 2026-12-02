<?php
// app/Models/VasConsumedProduct.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VasConsumedProduct extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'vas_consumed_products';
    
    protected $fillable = [
        'vas_id',
        'product_id',
        'unit_id',
        'planned_quantity',
        'actual_quantity',
        'wastage_quantity',
           'store_id',
        'user_id'
    ];
    
    public function vas(): BelongsTo
    {
        return $this->belongsTo(Vas::class);
    }
    
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
    
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}