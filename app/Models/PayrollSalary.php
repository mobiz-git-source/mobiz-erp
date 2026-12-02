<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollSalary extends Model
{
    protected $table = 'payroll_salary_detail';
    protected $fillable = ['id', 'payroll_id', 'calculation_type','basic_amount', 'hourly_rate', 'ot_applicable', 'ot_rate', 'total','store_id','user_id','no_of_hours','basic_component_id'
    ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

   

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }


    public function basicComponent()
{
    return $this->belongsTo(AllowanceMaster::class, 'basic_component_id');
}

}
