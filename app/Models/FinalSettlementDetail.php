<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class FinalSettlementDetail extends Model
{
    protected $table = 'final_settlement_details';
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
    

    public function salaryDetail()
    {
        return $this->hasOne(PayrollSalary::class, 'payroll_id', 'payroll_id');
    }
public function master()
{
    return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
}
}
