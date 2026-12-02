<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChargeMaster extends Model
{
    protected $table = 'charge_masters';

    use HasFactory,SoftDeletes;
     protected $fillable = [
        'name',
        'gl_id',
        'store_id',
        'user_id',
    ];

    public function glAccount()
    {
        return $this->belongsTo(AccountHead::class, 'gl_id');
    }

      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
