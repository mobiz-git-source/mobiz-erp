<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class HolidayMaster extends Model
{
    protected $table = 'holiday_masters';
     use SoftDeletes;
    protected $fillable = ['date', 'name', 'store_id'];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
