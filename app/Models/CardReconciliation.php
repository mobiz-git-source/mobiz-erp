<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class CardReconciliation extends Model
{
    use HasFactory;

  
    protected $table = 'card_reconciliation';

    protected $fillable = [
        'store_id',
        'user_id',
        'receipt_id',
        'total_amount',
        'invoice_amount',
        'commission_amount',
        'settled_amount',
        'applied_commission',
        'settlement_date',
        'settlement_no',
        'status',
        'created_at',
        'updated_at',
        'receipt_source',
        'payment_channel_id',
        'reversal_invoice_no',
        'reversal_date',
        'reversal_reason',
        'reversed_by',
        'reversed_at',
        'fee_allocation',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'total_amount' => 'decimal:3',
        'invoice_amount' => 'decimal:3',
        'commission_amount' => 'decimal:3',
        'settled_amount' => 'decimal:3',
        'applied_commission' => 'decimal:3',
        'settlement_date' => 'date',
        'status' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'reversal_date' => 'date',
        'reversed_at' => 'datetime',
        'fee_allocation' => 'decimal:3',
    ];

    /**
     * display_date (from getDisplayDateAttribute) must be appended explicitly,
     * otherwise it won't be included when this model is serialized via @json()
     * for the create() settlement page's JS table.
     */
    protected $appends = ['display_date'];


public function receipt1()
{
    return $this->belongsTo(GroupChequeCollection::class, 'receipt_id');
}

public function receipt2()
{
    return $this->belongsTo(PaymentCollectionMaster::class, 'receipt_id');
}

public function getInvoiceNoAttribute()
{
    if ($this->receipt_source === 'pos-sales') {
        return optional($this->receipt2)->voucher_no;
    }

    if ($this->receipt_source === 'payment-collection-new') {
        return optional($this->receipt1)->invoice_no;
    }

    return null;
}

/**
 * Formatted created_at for display in JS-rendered tables (e.g. the create()
 * settlement page), where the raw timestamp is sent over @json() and the
 * frontend can't call the sys_date() Blade/PHP helper directly. Computing it
 * here means the JS just reads $reconciliation->display_date instead of doing
 * its own new Date(...).toLocaleDateString() formatting.
 */
public function getDisplayDateAttribute()
{
    return $this->created_at ? sys_date($this->created_at) : null;
}




    public function scopePending($query)
    {
        return $query->where('status', 1); // Assuming 1 = pending
    }


    public function scopeSettled($query)
    {
        return $query->where('status', 2); // Assuming 2 = settled
    }


    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


    public function markAsSettled($settlementNo, $settlementDate, $appliedCommission = null)
    {
        $this->status = 2; // Settled
        $this->settlement_no = $settlementNo;
        $this->settlement_date = $settlementDate;
        $this->settled_amount = $this->total_amount;
        
        if ($appliedCommission !== null) {
            $this->applied_commission = $appliedCommission;
        }
        
        $this->save();
    }

    public function getStatusTextAttribute()
    {
        $statuses = [
            1 => 'Pending',
            2 => 'Settled',
            0 => 'Cancelled'
        ];
        
        return $statuses[$this->status] ?? 'Unknown';
    }

    public function getNetAmountAttribute()
    {
        return $this->total_amount - $this->commission_amount;
    }

     public function paymentChannel()
    {
        return $this->belongsTo(PaymentChannel::class, 'payment_channel_id');
    }

    public function reversedBy()
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }

     public function settlementDetails()
    {
        return $this->hasMany(CardReconciliationDetail::class, 'card_reconciliation_id', 'id')
                    ->where('settlement_no', $this->settlement_no);
    }
    
    // OR if you want all details regardless of settlement_no:
    public function cardReconciliationDetails()
    {
        return $this->hasMany(CardReconciliationDetail::class, 'card_reconciliation_id', 'id');
    }
}