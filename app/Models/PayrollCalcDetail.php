<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollCalcDetail extends Model
{
    protected $table = 'payroll_calc_details';
    protected $fillable = [
        'payroll_calculation_id',
        'employee_id',
        'component',
        'amount',
        'store_id',
        'user_id'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


   public function employee()
{
    return $this->belongsTo(Payroll::class, 'employee_id');
}

public function allowance()
{
    return $this->belongsTo(AllowanceMaster::class, 'component');
}
    
 // Relationship to AllowanceMaster
    public function allowanceMaster()
    {
        return $this->belongsTo(AllowanceMaster::class, 'component', 'id');
        // 'component' is the foreign key in PayrollCalcDetail
        // 'id' is the primary key in AllowanceMaster
    }
    public function salaryDetail()
    {
        return $this->hasOne(PayrollSalary::class, 'payroll_id', 'payroll_id');
    }
public function master()
{
    return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
}

 public function payroll()
    {
        return $this->belongsTo(Payroll::class, 'employee_id');
    }

  
    public function calculation()
    {
        return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
    }

    public function remitDetails()
{
    return $this->hasMany(RemitEmployeeDetail::class, 'payroll_calculation_id');
}
}
