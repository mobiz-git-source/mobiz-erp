<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;


class WpsEntity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'store_id',
        'user_id',
    ];

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

     public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'wps_entity_id');
    }
}

