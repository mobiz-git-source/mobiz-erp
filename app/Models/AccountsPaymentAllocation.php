<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountsPaymentAllocation extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'accounts_payment_allocation';

    protected $fillable = [
        'accounts_payment_id',
        'transaction_id',
        // funding_source_type/funding_source_id (added for the DebitNote/
        // purchase_return/CreditNote funding fix — see
        // RebuildSupplierAllocations::CREDIT_FUNDING_TYPES). Without these
        // in $fillable, a mass-assigned create()/update() silently drops
        // them and the column falls back to its DEFAULT 'accounts_payment',
        // even if the caller intended a credit-type funding source.
        // funding_source_type is one of: 'accounts_payment' (default —
        // accounts_payment_id is the real FK), 'DebitNote', 'purchase_return',
        // 'CreditNote' (funding_source_id points at debit_note.id /
        // purchase_return.id / credit_note.id instead — accounts_payment_id
        // is 0 for these, since none of those tables have a real
        // accounts_payment row).
        'funding_source_type',
        'funding_source_id',
        'currancy',
        'exchange_rate',
        'doc_amount',
        'local_amount',
        'paid_amount',
        'balance',
        'user_id',
        'store_id',
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
   public function invoices()
{
    return $this->belongsTo(SupplierInvoiceOutstanding::class, 'transaction_id')
     ->where('store_id', Auth::user()->store_id);
}

public function outstanding()
{
    return $this->morphTo('outstanding', 'transaction_type', 'transaction_id');
}

public function invoiceOutstanding()
{
    return $this->belongsTo(SupplierInvoiceOutstanding::class, 'transaction_id')
        ->where('store_id', Auth::user()->store_id);
}

public function empOutstanding()
{
    return $this->belongsTo(EmpOutstanding::class, 'transaction_id')
        ->where('store_id', Auth::user()->store_id);
}


public function getOutstandingAttribute()
{
 
    if ($this->payment && $this->payment->account_type === 'Employee') {
        return $this->empOutstanding;
    }
    
    return $this->invoiceOutstanding;
}


// NOTE: for a credit-funded row (funding_source_type != 'accounts_payment'),
// accounts_payment_id is stored as 0 and there is no real accounts_payment
// row — this relation correctly returns null for those rows. Use
// funding_source (below) to resolve the actual funding record regardless
// of type.
public function payment()
{
    return $this->belongsTo(AccountsPayment::class, 'accounts_payment_id');
}

// Real relations for the credit-type funding sources (see
// RebuildSupplierAllocations::CREDIT_FUNDING_TYPES for the full rationale).
// UPDATED: debit_note/credit_note were split into dedicated
// customer_debit_note/supplier_debit_note (and the credit_note equivalent)
// — DebitNote::class and CreditNote::class now point at the CUSTOMER
// tables. Since CREDIT_FUNDING_TYPES is supplier-side funding only, these
// two relations must use SupplierDebitNote::class/SupplierCreditNote::class
// instead — original row ids were preserved across the migration, so
// existing funding_source_id values on already-created allocations still
// resolve correctly against these new models. Each relation is only
// meaningful when funding_source_type matches — e.g. debitNoteSource()
// will resolve funding_source_id against supplier_debit_note.id even on a
// row that's actually accounts_payment-funded, so always check
// funding_source_type (or just use funding_source / is_credit_funded below)
// rather than calling these directly.
public function debitNoteSource()
{
    return $this->belongsTo(SupplierDebitNote::class, 'funding_source_id');
}

public function purchaseReturnSource()
{
    return $this->belongsTo(PurchaseReturn::class, 'funding_source_id');
}

public function creditNoteSource()
{
    return $this->belongsTo(SupplierCreditNote::class, 'funding_source_id');
}

/**
 * Resolves the actual funding source record, whatever it is —
 * AccountsPayment (funding_source_type='accounts_payment', the default/
 * original case), or one of the three credit-funding relations above.
 * NOTE: this dispatches per-row, so it does NOT support eager loading via
 * ->with('fundingSource') across a mixed-type collection — call
 * ->load(['payment', 'debitNoteSource', 'purchaseReturnSource', 'creditNoteSource'])
 * up front instead if eager-loading a mixed batch matters for performance.
 * A true polymorphic morphTo() would need funding_source_type to store
 * fully-qualified class names (or a Relation::morphMap() entry per type) —
 * not done here since RebuildSupplierAllocations.php already writes the
 * plain strings 'accounts_payment'/'DebitNote'/'purchase_return'/'CreditNote'
 * directly; register a morph map instead if eager loading becomes worth it.
 */
public function getFundingSourceAttribute()
{
    return match ($this->funding_source_type) {
        'DebitNote'       => $this->debitNoteSource,
        'purchase_return' => $this->purchaseReturnSource,
        'CreditNote'      => $this->creditNoteSource,
        default           => $this->payment, // covers 'accounts_payment' and null/legacy rows
    };
}

/**
 * True when this allocation is funded by a DebitNote/purchase_return/
 * CreditNote instead of a real accounts_payment (Payment) row.
 */
public function getIsCreditFundedAttribute(): bool
{
    return $this->funding_source_type && $this->funding_source_type !== 'accounts_payment';
}
}
