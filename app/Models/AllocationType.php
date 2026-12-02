<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class AllocationType extends Model
{
    protected $table = 'allocation_types';
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
