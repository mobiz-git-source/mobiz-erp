<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollCalculation extends Model
{
    use HasFactory;
    protected $table = 'payroll_calculations';
    protected $fillable = [
        'in_date',
        'month',
        'year',
        'net_total',
        'store_id',
        'user_id',
        'in_date',
        'invoice_no',
        'narration',
        'wpsTotal',
        'nonWpsTotal',
        'status',
        'type',
        'bank'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function details()
    {
        return $this->hasMany(PayrollCalcDetail::class);
    }
      public function detail()
    {
        return $this->hasMany(PayrollCalcDetail::class);
    }

     public function employees()
    {
        return $this->hasManyThrough(
            Payroll::class,
            PayrollCalcDetail::class,
            'payroll_calculation_id', // Foreign key on PayrollCalcDetail table
            'id', // Foreign key on Payroll table
            'id', // Local key on PayrollCalculation table
            'employee_id' // Local key on PayrollCalcDetail table
        );
    }

     public function remits()
    {
        return $this->hasMany(PayrollCalculation::class, 'parent_calculation_id');
    }

      public function parentCalculation()
    {
        return $this->belongsTo(PayrollCalculation::class, 'parent_calculation_id');
    }
 
    
    // Or if you want to ensure it's always handled as array
    public function getRemitInvoiceNoAttribute($value)
    {
        return $value ? json_decode($value, true) : [];
    }
    
    public function setRemitInvoiceNoAttribute($value)
    {
        $this->attributes['remit_invoice_no'] = is_array($value) ? json_encode($value) : $value;
    }

    // In your PayrollCalculation model or a helper
public function getRemitInvoicesAttribute()
{
    if (!$this->remit_invoice_no) {
        return [];
    }
    
    try {
        return json_decode($this->remit_invoice_no, true) ?? [];
    } catch (\Exception $e) {
        return [];
    }
}

// Add to PayrollCalculation model
protected $casts = [
    'remit_invoice_no' => 'array', // This will automatically cast JSON to array
];

public function remitDetails()
{
    return $this->hasMany(RemitEmployeeDetail::class, 'payroll_calculation_id');
}
}
