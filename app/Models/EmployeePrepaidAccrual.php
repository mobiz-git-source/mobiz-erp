<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeePrepaidAccrual extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'employee_prepaid_accruals';

    protected $fillable = [
        'store_id',
        'employee_id',
        'expense_type_id',
        'description',
        'total_cost',
        'monthly_accrual',
        'start_date',
        'end_date',
        'supplier_id',
        'purchase_invoice_id'
    ];

    protected $casts = [
        'total_cost' => 'decimal:3',
        'monthly_accrual' => 'decimal:3',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Relationships
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function employee()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Customer::class);
    }

    public function purchaseInvoice()
    {
        return $this->belongsTo(Purchase::class, 'purchase_invoice_id');
    }

   public function expenseType()
{
    return $this->belongsTo(Product::class, 'expense_type_id');
}


    // Scopes
    public function scopeActive($query)
    {
        return $query->where('end_date', '>=', now());
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }
}