<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * Money received back from a supplier (Collections -> Supplier Refund).
 *
 * Ledger:      one supplier_outstanding row, invoice_type = 'SupplierRefund',
 *              master_id = this id, amount = -refund (a debit, like a
 *              purchase).
 * Allocations: accounts_payment_allocation rows with
 *              funding_source_type = 'SupplierRefund',
 *              funding_source_id   = this id,
 *              accounts_payment_id = 0 (same convention as credit-note
 *              funded rows), transaction_id = the supplier row refunded
 *              (an advance payment, credit note, purchase return or
 *              positive opening balance).
 * GL:          transaction_type = 'SupplierRefund', transaction_id = this id.
 *              Cash/Transfer: Dr Cash/Bank, Cr supplier payable.
 *              Cheque: Dr PDC Receivable, Cr supplier payable, plus a
 *              bank_reconciliation row (transaction_type 'supplier_refund',
 *              payment_type 'Receipt', master_id = this id) that the PDC
 *              module clears / bounces / returns like any received cheque.
 *
 * Nothing is ever written to a customer table.
 */
class SupplierRefund extends Model
{
    use HasFactory, SoftDeletes;

    public const SOURCE = 'SupplierRefund';

    protected $table = 'supplier_refund';

    protected $fillable = [
        'invoice_no', 'in_date', 'in_time', 'supplier_id', 'collection_type', 'amount',
        'bank_id', 'bank', 'cheque_date', 'cheque_no', 'transfer_id', 'bank_reference', 'narration', 'status',
        'reversal_invoice_no', 'reversed_at', 'user_id', 'store_id',
    ];

    public function scopeStore($query)
    {
        return $query->where('supplier_refund.store_id', Auth::user()->store_id);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
