<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class MachineMaster extends Model
{
    protected $table = 'machine_master';
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
