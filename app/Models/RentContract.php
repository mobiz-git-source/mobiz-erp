<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/** (2026-11-24) Rentbiz Cheque & Cash Requests: a tenancy contract (RC-00001) and its cheque / cash lines. */
class RentContract extends Model
{
    use SoftDeletes;

    protected $table = 'rent_contracts';

    protected $fillable = [
        'store_id', 'contract_no', 'tenant_name', 'building', 'unit_no', 'bank', 'start_date', 'end_date', 'remarks',
        'created_by', 'updated_by',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    public function lines()
    {
        return $this->hasMany(RentChequeEntry::class, 'contract_id')->orderBy('cheque_date')->orderBy('id');
    }
}
