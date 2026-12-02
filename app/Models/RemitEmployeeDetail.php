<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RemitEmployeeDetail extends Model
{
        protected $table = 'remit_employee_details';

    protected $fillable = [
        'remit_date',
        'payroll_calculation_id',
        'remit_invoice_no',
        'employee_id',
        'net_salary',
        'cash_amount',
        'wps_amount',
        'store_id',
        'user_id'
    ];

    public function employee()
{
    return $this->belongsTo(Payroll::class, 'employee_id');
}

public function calculation()
{
    return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
}
}


