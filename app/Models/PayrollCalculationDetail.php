<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollCalculationDetail extends Model
{
    protected $table = 'payroll_calculation_details';
    protected $fillable = [
        'payroll_calculation_id',
        'employee_name',
        'employee_id',
        'basic',
        'allowance',
        'deduction',
        'total',
        'store_id',
        'OT',
        'commission',
        'user_id',
        'component_id'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


    public function allowances()
    {
        return $this->hasMany(PayrollAllowance::class, 'payroll_id');
    }
    
    
    public function salaryDetail()
    {
        return $this->hasOne(PayrollSalary::class, 'payroll_id', 'payroll_id');
    }
public function payroll()
{
    return $this->belongsTo(Payroll::class, 'employee_id', 'id');
}

public function master()
{
    return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
}
}
