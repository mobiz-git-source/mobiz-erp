<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BankStatementLine extends Model
{
protected $fillable = [
    'session_id',
    'txn_date',
    'value_date',
    'transaction_id',
    'cheque_number',
    'description',
    'details',
    'additional_details',
    'withdrawal',
    'deposit',
    'balance',
    'store_id',
    'user_id',
    'matched_amount',
    'match_status'
];

    protected $casts = [
        'txn_date' => 'date',
        'debit' => 'decimal:3',
        'credit' => 'decimal:3',
        'matched_amount' => 'decimal:3'
    ];

    public function session()
    {
        return $this->belongsTo(BankReconciliationSession::class, 'session_id');
    }

    public function matches()
    {
        return $this->hasMany(BankReconciliationMatch::class, 'statement_line_id');
    }

    
    public function getAmountAttribute()
    {
        return $this->debit > 0 ? $this->debit : $this->credit;
    }

    public function getTypeAttribute()
    {
        return $this->debit > 0 ? 'debit' : 'credit';
    }

    public function getRemainingAmountAttribute()
    {
        return $this->amount - $this->matched_amount;
    }

    public function getIsFullyMatchedAttribute()
    {
        return $this->remaining_amount <= 0;
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
