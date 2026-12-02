<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/** (2026-11-24) Rentbiz: one cheque / cash payment of a tenancy contract (Cheque & Cash Requests). */
class RentChequeEntry extends Model
{
    use SoftDeletes;

    protected $table = 'rent_cheque_entries';

    protected $fillable = [
        'store_id', 'contract_id', 'tenant_name', 'building', 'unit_no', 'pay_type', 'cheque_no', 'cheque_date', 'amount', 'bank',
        'details', 'request_id', 'serial_no', 'created_by', 'updated_by',
    ];

    protected $casts = ['cheque_date' => 'date', 'amount' => 'decimal:2'];

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    public function contract()
    {
        return $this->belongsTo(RentContract::class, 'contract_id');
    }

    public function request()
    {
        return $this->belongsTo(RentRequest::class, 'request_id');
    }
}
