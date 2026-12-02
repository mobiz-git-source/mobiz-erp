<?php
// app/Models/EmployeePrepaidBalanceView.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeePrepaidBalanceView extends Model
{
    use HasFactory;

    protected $table = 'employee_prepaid_balances_view';

    protected $casts = [
        'total_cost' => 'decimal:3',
        'monthly_accrual' => 'decimal:3',
        'accrued_amount' => 'decimal:3',
        'remaining_balance' => 'decimal:3',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Make the view read-only
    public $incrementing = false;
    public $timestamps = false;

    // Scopes for filtering
    public function scopeByStore($query, $storeId)
    {
        return $query->where('store_id', $storeId);
    }

    public function scopeByEmployee($query, $employeeId)
    {
        return $query->where('employee_id', $employeeId);
    }

    public function scopeActive($query)
    {
        return $query->where('end_date', '>=', now());
    }

    public function scopeCompleted($query)
    {
        return $query->where('end_date', '<', now());
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->where(function($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
              ->orWhereBetween('end_date', [$startDate, $endDate])
              ->orWhere(function($q2) use ($startDate, $endDate) {
                  $q2->where('start_date', '<=', $startDate)
                     ->where('end_date', '>=', $endDate);
              });
        });
    }
}