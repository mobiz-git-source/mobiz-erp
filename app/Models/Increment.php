<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Increment extends Model
{
    use HasFactory;
       protected $table = 'increments';
        protected $fillable = [
        'invoice_no',
        'payroll_id',
        'joining_date',
        'effective_from_date',
        'total',
        'store_id',
        'user_id',
        'status'
    ];

    public function payroll()
{
    return $this->belongsTo(Payroll::class, 'payroll_id');
}

 public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
     public function details()
    {
        return $this->hasMany(IncrementDetail::class, 'increment_id');
    }
}
