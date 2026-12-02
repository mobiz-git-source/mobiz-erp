<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
class VasActivity extends Model
{
    use HasFactory;
      use SoftDeletes;

    protected $fillable = [
        'name',
        'store_id',
        'user_id',
    ];
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
