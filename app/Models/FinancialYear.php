<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class FinancialYear extends Model
{
    use HasFactory;

    protected $table = 'financial_years';

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'status',
        'store_id'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}