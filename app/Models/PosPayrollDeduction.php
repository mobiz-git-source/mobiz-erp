<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Staging record for a "Sale to Employee" POS invoice's payroll deduction —
 * the POS-side counterpart of PurchasePayrollDeduction, linked to a
 * goods_out row instead of a purchase row. Created together with its
 * matching PayrollDeduction row (source_type = 'pos') inside
 * PosSalesController::store(), so it's traceable back to the exact invoice
 * from the employee's deduction/payroll records.
 */
class PosPayrollDeduction extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pos_payroll_deductions';

    protected $fillable = [
        'goods_out_id',
        'employee_id',
        'allowance_id',
        'deduction_date',
        'amount',
        'narration',
        'store_id',
        'user_id',
    ];

    public function goodsOut()
    {
        return $this->belongsTo(GoodsOut::class, 'goods_out_id');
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

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}
