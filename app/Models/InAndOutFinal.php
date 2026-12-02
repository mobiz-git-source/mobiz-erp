<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class InAndOutFinal extends Model
{
    protected $table = 'employee_in_and_out_final';
   protected $fillable = [
    'employee_id',
    'payroll_id',
    'date', 
    'in_time',
    'out_time',
    'shift',
    'total_hours',
    'rounded_hours',
    'normal_hours',
    'ot_hours',
    'monthly_salary',
    'ot_rate',
    'ot_amount',
    'normal_amount',
    'net_amount',
    'store_id',
    'is_holiday'
];

      use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
  public function employee()
{
    return $this->belongsTo(Payroll::class, 'payroll_id', 'id');
}
}
