<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactoryOverheads extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'factory_overheads';

    protected $fillable = [
        'overhead_name',
        'store_id',
        'is_active',
        'created_at',
        'updated_at'
    ];

    /**
     * Relationship: One overhead has many monthly amounts
     */
    public function monthly()
    {
        return $this->hasMany(FactoryOverheadMonthly::class, 'overhead_id');
    }

    /**
     * Scope: Filter by logged-in store & only active and not deleted
     */
    public function scopeStore($query)
    {
        return $query
            ->where('store_id', Auth::user()->store_id)
            ->where('is_active', 1)
            ->whereNull('deleted_at');
    }
}
