<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class Palletization extends Model
{
    use HasFactory,SoftDeletes;
     protected $table = 'palletization_masters';
     protected $fillable = ['pallet_no', 'length', 'width', 'height', 'weight', 'status','store_id','user_id'];

    public function details()
    {
        return $this->hasMany(PalletizationDetail::class, 'palletization_id');
    }

        public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
