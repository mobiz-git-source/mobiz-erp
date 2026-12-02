<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class BankReconciliationMatch extends Model
{
    protected $fillable = [
        'statement_line_id', 
        'account_transaction_id', 
        'matched_amount',
        'match_type',
        'match_confidence',
        'status',
        'matched_by',
        'matched_at',
        'store_id',
        'user_id'
    ];

    protected $casts = [
        'matched_amount' => 'decimal:3',
        'matched_at' => 'datetime'
    ];

    public function statementLine()
    {
        return $this->belongsTo(BankStatementLine::class, 'statement_line_id');
    }

    public function accountTransaction()
    {
        return $this->belongsTo(AccountTransactions::class, 'account_transaction_id');
    }
    
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
    
}