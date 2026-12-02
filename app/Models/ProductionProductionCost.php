<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionProductionCost extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'production_production_cost';

    protected $fillable = [
        'production_id',
        'item_id',
        'unit_id',
        'unit_cost',
        'cost',
        'quantity',
        'source',
        'source_reference',
        'invoice_no',
        'source_unit_name',
        'source_unit_cost',
        'store_id',
        'user_id'
    ];

    protected $casts = [
        'unit_cost' => 'decimal:3',
        'cost' => 'decimal:3',
        'quantity' => 'decimal:3',
        'source_unit_cost' => 'decimal:3'
    ];

    // Relationships
    public function production()
    {
        return $this->belongsTo(Production::class, 'production_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
      public function item()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }
}