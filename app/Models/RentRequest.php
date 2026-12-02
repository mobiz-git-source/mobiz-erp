<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** (2026-11-24) Rentbiz: a Cheques / Cash request sent to the landlord for one month (batch 1, 2, ...). */
class RentRequest extends Model
{
    protected $table = 'rent_requests';

    protected $fillable = [
        'store_id', 'req_type', 'period', 'batch_no', 'gen_no', 'request_no', 'serial_from', 'serial_to',
        'line_count', 'total_amount', 'is_opening', 'created_by',
    ];

    protected $casts = ['period' => 'date', 'total_amount' => 'decimal:2'];

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    public function entries()
    {
        return $this->hasMany(RentChequeEntry::class, 'request_id')->orderBy('serial_no')->orderBy('cheque_date')->orderBy('id');
    }

    /** "Cheques Request · November 2026 · Batch 2" style label */
    public function label(): string
    {
        $t = $this->req_type === 'Cash' ? 'Cash Request' : 'Cheques Request';
        return $t . ' · ' . $this->period->format('F Y') . ($this->is_opening ? ' · sent before Mobiz' : ' · Batch ' . $this->batch_no);
    }
}
