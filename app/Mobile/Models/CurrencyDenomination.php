<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CurrencyDenomination extends Model
{
    use HasFactory,SoftDeletes;

    
    protected $table = 'currency_denominations';
    protected $fillable = ['currency_id', 'denomination','store_id'];

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'parent_id');
    }
}
