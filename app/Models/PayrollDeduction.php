<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollDeduction extends Model 
{
    protected $table = 'payroll_deduction';
    protected $fillable = [
        'payroll_id', 'allowance_id', 'loan_id', 'loan_emi_detail_id',
        'date', 'amount', 'status', 'store_id', 'user_id', 'narration',
        'purchase_deduction_id', 'source_type', 'pos_deduction_id'
    ];

    // `date` is now a real DATE column (was varchar - see the
    // 2026_09_23_184300 migration). Casting it explicitly keeps it a plain
    // "Y-m-d" string wherever it's read (array/json export, blade, etc.)
    // and, just as importantly, means assigning a Carbon instance (as
    // PosSalesController@store does) is stored as a date, not stringified
    // with a time component the column can no longer even hold.
    protected $casts = [
        'date' => 'date:Y-m-d',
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

    public function allowanceMaster()
{
    return $this->belongsTo(AllowanceMaster::class, 'allowance_id');
}

    public function purchasePayrollDeduction()
    {
        return $this->belongsTo(PurchasePayrollDeduction::class, 'purchase_deduction_id');
    }

    public function posPayrollDeduction()
    {
        return $this->belongsTo(PosPayrollDeduction::class, 'pos_deduction_id');
    }

    /**
     * Human label for source_type, for anywhere this list is displayed
     * (e.g. an employee deduction history screen).
     */
    public function getSourceLabelAttribute(): string
    {
        return match ($this->source_type) {
            'purchase' => 'Purchase Invoice',
            'pos'      => 'POS Sale to Employee',
            'loan'     => 'Loan',
            default    => 'Manual',
        };
    }

}
