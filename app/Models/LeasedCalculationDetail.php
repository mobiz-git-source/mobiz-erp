<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class LeasedCalculationDetail extends Model
{
    protected $table = 'leased_calc_details';
  
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }



    
    public function salaryDetail()
    {
        return $this->hasOne(PayrollSalary::class, 'payroll_id', 'payroll_id');
    }
    public function payroll()
{
    return $this->belongsTo(Payroll::class, 'employee_id');
}
public function master()
{
    return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
}
}
