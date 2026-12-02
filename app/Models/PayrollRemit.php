<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollRemit extends Model
{
    protected $fillable = [
        'store_id',
        'user_id',
        'payroll_calculation_id',
        'invoice_no',
        'remit_date',
        'entity_name',
        'payment_source',
        'bank_gl_id',
        'employee_count',
        'salary_amount',
        'wps_charge',
        'total_amount',
        'narration',
        'status',
    ];
    
    protected $casts = [
        'salary_amount' => 'decimal:3',
        'wps_charge' => 'decimal:3',
        'total_amount' => 'decimal:3',
        'remit_date' => 'date',
    ];
    
    // Relationships
    public function store()
    {
        return $this->belongsTo(Store::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function calculation()
    {
        return $this->belongsTo(PayrollCalculation::class, 'payroll_calculation_id');
    }
    
    public function bankAccount()
    {
        return $this->belongsTo(AccountHead::class, 'bank_gl_id');
    }
    
    public function accountTransactions()
    {
        return $this->hasMany(AccountTransactions::class, 'master_id')
                    ->where('transaction_type', 'Payroll Remit');
    }
}
