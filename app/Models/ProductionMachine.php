<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionMachine extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'production_machine_masters';

    protected $fillable = [
        'name',
        'production_area_id',
        'work_center_id',
        'store_id',
        'user_id',
    ];

    // Relationships
    public function productionArea()
    {
        return $this->belongsTo(Warehouse::class, 'production_area_id');
    }

    public function workCenter()
    {
        return $this->belongsTo(WorkCenter::class, 'work_center_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scope for warehouses with production
    public function scopeWithProductionArea($query)
    {
        return $query->whereHas('productionArea', function($q) {
            $q->where('location', 'production'); // Adjust based on your warehouse type field
        });
    }
}