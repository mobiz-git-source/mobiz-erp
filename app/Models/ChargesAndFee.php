<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChargesAndFee extends Model
{
   
    protected $table = 'charges_fee_master';

    protected $fillable = ['charge_name','store_id','user_id'];
    use HasFactory,SoftDeletes;


    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
