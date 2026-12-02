<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * NEW (2026-09-25): one row per real-world event in a PDC's lifecycle
 * (cleared / bounced / returned). Append-only -- never updated or deleted
 * by PdcController, so the full attempt-by-attempt history (including
 * multiple bounce/redeposit cycles) is always reconstructable. See the
 * migration that creates this table for the full rationale.
 */
class PdcPresentmentEvent extends Model
{
    protected $table = 'pdc_presentment_events';

    protected $fillable = [
        'bank_reconciliation_id',
        'store_id',
        'attempt_no',
        'event_type',
        'event_date',
        'invoice_no',
        'reason',
        'charges',
        'group_no',
        'reversed_group_no',
        'new_voucher_no',
        'created_by',
    ];

    protected $casts = [
        'event_date' => 'date',
        'charges' => 'decimal:3',
    ];

    public function bankReconciliation()
    {
        return $this->belongsTo(BankReconciliation::class, 'bank_reconciliation_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}
