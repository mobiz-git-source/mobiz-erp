<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchasePayrollDeduction extends Model
{
   use HasFactory,SoftDeletes;

    protected $table = 'purchase_payroll_deductions';

    protected $fillable = [
        'purchase_id',
        'product_id',
        'employee_id',
        'allowance_id',
        'deduction_date',
        'amount',
        'narration',
        'product_type',
        'expense_type',
        'store_id',
        'user_id',
        'line_no',   // (2026-12-18, SQL 119) position of the purchase line it belongs to
    ];

    /** SQL 119 has been run */
    public static function hasLineNo(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('purchase_payroll_deductions', 'line_no');
    }

    // Relationships
    public function purchase()
    {
        return $this->belongsTo(WarehousePurchase::class, 'purchase_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function employee()
    {
        return $this->belongsTo(Payroll::class, 'employee_id');
    }

    public function allowance()
    {
        return $this->belongsTo(AllowanceMaster::class, 'allowance_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}