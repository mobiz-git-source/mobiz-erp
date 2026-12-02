<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class CurrencyExRate extends Model
{
      protected $table = 'currency_ex_rates';
      protected $fillable = ['currency_id', 'buying_rate', 'selling_rate','effective_date', 'store_id',];
    use HasFactory,SoftDeletes;
        public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

}
