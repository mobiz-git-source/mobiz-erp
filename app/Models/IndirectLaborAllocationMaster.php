<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IndirectLaborAllocationMaster extends Model
{
    use SoftDeletes;

    protected $table = 'indirect_labor_allocation_master';
    protected $fillable = ['from_date', 'to_date', 'total_qty_kg', 'store_id', 'user_id'];

       protected $casts = [
        'from_date' => 'date',
        'to_date'   => 'date',
    ];

    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }

    public function details()
    {
        return $this->hasMany(IndirectLaborAllocationDetail::class, 'master_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}