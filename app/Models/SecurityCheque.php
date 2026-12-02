<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SecurityCheque extends Model
{
    use SoftDeletes;

    protected $table = 'security_cheques';

    protected $fillable = [
        'party_type',
        'party_id',
        'cheque_number',
        'bank_id',
        'cheque_date',
        'amount',
        'cheque_type',
        'direction',
        'purpose',
        'contract_id',
        'received_issued_date',
        'maturity_deposit_date',
        'status',
        'remarks',
        'attachment',
        'original_cheque_id',
        'store_id',
        'user_id',
    ];

    protected $casts = [
        'cheque_date' => 'date',
        'received_issued_date' => 'date',
        'maturity_deposit_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'bank_id');
    }

    public function originalCheque()
    {
        return $this->belongsTo(
            SecurityCheque::class,
            'original_cheque_id'
        );
    }

    public function replacements()
    {
        return $this->hasMany(
            SecurityCheque::class,
            'original_cheque_id'
        );
    }

    public function audits()
    {
        return $this->hasMany(
            SecurityChequeAudit::class,
            'security_cheque_id'
        )->latest();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isEditable()
    {
        return in_array($this->status, [
            'Draft',
            'Received / Held',
            'Issued / Held',
        ]);
    }
}