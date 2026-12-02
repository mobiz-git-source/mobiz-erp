<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PartyOffset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'supplier_customer_id', 'voucher_no', 'in_date', 'amount', 'vat',
        'supplier_debit_note_id', 'credit_note_id', 'group_no', 'narration',
        'branch_id', 'store_id', 'user_id', 'status', 'reversal_invoice_no',
    ];

    public function supplierCustomer()
    {
        return $this->belongsTo(SupplierCustomer::class, 'supplier_customer_id');
    }

    public function supplierDebitNote()
    {
        return $this->belongsTo(SupplierDebitNote::class, 'supplier_debit_note_id');
    }

    public function creditNote()
    {
        return $this->belongsTo(CreditNote::class, 'credit_note_id');
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }
}
