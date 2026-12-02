<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class Currancy extends Model
{
    protected $table = 'currency';
      protected $fillable = ['code', 'country_name', 'currency','is_default', 'store_id','store_id','no_of_decimals','idempotency_token','minor_unit',
];
    use HasFactory,SoftDeletes;
        public function scopeStore($query)  
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

     public function denominations()
    {
        return $this->hasMany(CurrencyDenomination::class, 'currency_id');
    }
    public function exchangeRates()
{
    return $this->hasMany(CurrencyExRate::class, 'currency_id');
}
}
