<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SalesmanOpeningCash extends Model
{
    protected $table = 'salesman_opening_cash';

    protected $fillable = [
        'store_id',
        'user_id',
        'opening_cash',
        'is_used',
        'day_close_id',
        'used_at',
        'created_by',
        'remarks',
    ];

    // Matches the Store() scope convention used across the app's other models
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    public function scopeUnused($query)
    {
        return $query->where('is_used', 0);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dayClose()
    {
        return $this->belongsTo(DayClose::class, 'day_close_id');
    }
}
