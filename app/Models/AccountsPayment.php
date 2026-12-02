<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountsPayment extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'accounts_payment';

    protected $fillable = [
       'voucher_no', 'in_date', 'in_time', 'bank_id', 'payment_type',
        'currency_id', 'exchange_rate', 'doc_amount',
        'local_amount', 'narration', 'cheque_date', 'cheque_no',
        'transafer_reference', 'user_id', 'store_id','status','cleared_on','is_advance','cash_registers_id','cash_register_master_id','emp_account_gl_id','account_type','gl_id','vat_amount'
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function currency()
    {
        return $this->belongsTo(Currancy::class, 'currency_id');
    }
    public function details()
{
    return $this->hasMany(AccountsPaymentDetail::class, 'accounts_payment_id');
}
  public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            }); 
   }  
public function resolvePayee()
{
    // (2026-11-25) loaded for a whole list at once by AccountsPayment::preloadPayees() (one query per type, not per row)
    if ($this->relationLoaded('payeePre')) return $this->getRelation('payeePre');
    switch ($this->account_type) {

        case 'Employee':
            return \App\Models\Payroll::find($this->gl_id);

        case 'Supplier':
            return \App\Models\Supplier::find($this->gl_id); 

        case 'Customer':
            return \App\Models\Customer::find($this->gl_id);

        case 'Expense':
            return \App\Models\ServiceType::find($this->gl_id);

        case 'Bank':
            return \App\Models\BankMaster::find($this->gl_id);

        default:
            return null;
    }
}
/** (2026-11-25) resolvePayee() for a whole list: one query per account type instead of one per payment. */
public static function preloadPayees($payments): void
{
    $map = ['Employee' => \App\Models\Payroll::class, 'Supplier' => \App\Models\Supplier::class, 'Customer' => \App\Models\Customer::class,
        'Expense' => \App\Models\ServiceType::class, 'Bank' => \App\Models\BankMaster::class];
    foreach (collect($payments)->groupBy('account_type') as $type => $rows) {
        $cls = $map[$type] ?? null;
        $found = $cls ? $cls::whereIn('id', $rows->pluck('gl_id')->filter()->unique()->values()->all())->get()->keyBy('id') : collect();
        foreach ($rows as $p) $p->setRelation('payeePre', $cls ? ($found[$p->gl_id] ?? null) : null);
    }
}

public function bank()
{
    return $this->belongsTo(BankMaster::class, 'bank_id');

}

public function accountHead()
{
    return $this->belongsTo(AccountHead::class, 'account_id');
}



}
