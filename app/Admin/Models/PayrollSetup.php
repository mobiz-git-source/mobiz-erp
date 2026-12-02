<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PayrollSetup extends Model
{
    protected $table = 'payroll_setup_table';
    
    protected $fillable = [
        'weekly_holiday',
        'round_off_minutes',
        'commission_id',
        'overtime_id',
        'annual_leave',
        'min_hours_per_day',
        'max_hours_per_day',
        'basic_salary_expense_gl',
        'wps_payble_gl',
        'non_wps_payble_gl',
        'salary_advance_gl',
        'wps_charge_gl_id',
        'leased_expense_gl_id',
        'emp_payable_gl',
        'valid_checkout_from',
        'lunch_break_minutes',
        'shift',
        'valid_checkout_to',
        'commission_required',
        'prod_incentive_id',
        'prod_incentive_required',
        'salary_editable',
        'store_id',
        'salary_date'
    ];

    // Remove the casts array or modify it
    // protected $casts = [
    //     'weekly_holiday' => 'array'
    // ];

    // Instead, use accessor and mutator
    public function getWeeklyHolidayAttribute($value)
    {
        // If it's already an array, return it
        if (is_array($value)) {
            return $value;
        }
        // If it's JSON string, decode it
        if (is_string($value)) {
            return json_decode($value, true) ?? [];
        }
        // Return empty array if null
        return [];
    }

    public function setWeeklyHolidayAttribute($value)
    {
        // If it's an array, encode to JSON
        if (is_array($value)) {
            $this->attributes['weekly_holiday'] = json_encode($value);
        } else {
            $this->attributes['weekly_holiday'] = $value;
        }
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    // Relationships
    public function commission()
    {
        return $this->belongsTo(AllowanceMaster::class, 'commission_id');
    }

    public function overtime()
    {
        return $this->belongsTo(AllowanceMaster::class, 'overtime_id');
    }

    public function prodIncentive()
    {
        return $this->belongsTo(AllowanceMaster::class, 'prod_incentive_id');
    }

    public function basicSalaryExpenseGl()
    {
        return $this->belongsTo(AccountHead::class, 'basic_salary_expense_gl');
    }

    public function wpsPayableGl()
    {
        return $this->belongsTo(AccountHead::class, 'wps_payble_gl');
    }

    public function nonWpsPayableGl()
    {
        return $this->belongsTo(AccountHead::class, 'non_wps_payble_gl');
    }

    public function salaryAdvanceGl()
    {
        return $this->belongsTo(AccountHead::class, 'salary_advance_gl');
    }

    public function wpsChargeGl()
    {
        return $this->belongsTo(AccountHead::class, 'wps_charge_gl_id');
    }

    public function leasedExpenseGl()
    {
        return $this->belongsTo(AccountHead::class, 'leased_expense_gl_id');
    }

    public function empPayableGl()
    {
        return $this->belongsTo(AccountHead::class, 'emp_payable_gl');
    }
}