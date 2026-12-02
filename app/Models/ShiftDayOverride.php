<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ShiftDayOverride extends Model
{
    protected $table = 'shift_day_overrides';

    use HasFactory;
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
   
}
