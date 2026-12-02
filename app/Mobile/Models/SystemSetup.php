<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;


class SystemSetup extends Model
{
    protected $table = 'system_setups'; // adjust if your table name differs

    protected $fillable = [
        'store_id',
        'key',
        'value_type',
        'account_id',
        'flag_value',
        'number_value',
        'string_value',
        'description',
        'restrict_creditors_from_bp'
    ];

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}