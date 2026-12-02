<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ShiftBreakWindow extends Model
{
    protected $table = 'shift_break_windows';

    use HasFactory,SoftDeletes;
   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
   
}
