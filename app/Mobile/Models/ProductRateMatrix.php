<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class ProductRateMatrix extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'product_rate_matrices';

    protected $fillable = [
        'product_id',
        'unit_id',
        'unit_type',
        'row_index',
        'min_qty',
        'rate',
        'min_rate',
        'store_id',
        "user_id"
    ];

    protected $casts = [
        'min_qty' => 'decimal:4',
        'rate' => 'decimal:4',
        'min_rate' => 'decimal:4',
        'row_index' => 'integer',
    ];

    // Relationships
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    // Scopes
    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id ?? 0);
    }

    // Accessors
    public function getMinQtyFormattedAttribute()
    {
        return number_format($this->min_qty, 2);
    }

    public function getRateFormattedAttribute()
    {
        return number_format($this->rate, 2);
    }

    public function getMinRateFormattedAttribute()
    {
        return number_format($this->min_rate, 2);
    }
}   