<?php

namespace App\Mobile\Models; 

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashRegisterMaster extends Model
{
    use HasFactory,SoftDeletes;
      protected $table = 'cash_register_master';
    protected $fillable = ['code','description','status','user_id','store_id','printer'];

    public function scopeStore($query)
{
    return $query->where('store_id', auth()->user()->store_id);
}
}
