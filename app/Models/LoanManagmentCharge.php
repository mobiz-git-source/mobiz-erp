<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class LoanManagmentCharge extends Model
{
    protected $table = 'loan_managment_chargefee';

    protected $fillable = ['loan_id', 'charge_id', 'amount', 'payment_mode','store_id','user_id'];
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


public function loan() {
    return $this->belongsTo(LoanManagment::class);
}

public function charge()
{
    return $this->belongsTo(ChargesAndFee::class, 'charge_id');
}
}
