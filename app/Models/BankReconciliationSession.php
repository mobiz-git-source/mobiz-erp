<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;


class BankReconciliationSession extends Model
{
    protected $fillable = [
        'bank_account_id', 'from_date', 'to_date',
        'opening_balance', 'closing_balance',
        'status', 'completed_by', 'completed_at','store_id','user_id'
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'completed_at' => 'datetime',
        'opening_balance' => 'decimal:3',
        'closing_balance' => 'decimal:3'
    ];

    public function bankAccount()
    {
        return $this->belongsTo(AccountHead::class, 'bank_account_id');
    }

    public function statementLines()
    {
        return $this->hasMany(BankStatementLine::class, 'session_id');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['draft', 'in_progress']);
    }

    public function getProgressAttribute()
    {
        $total = $this->statementLines()->count();
        if ($total == 0) return 0;
        
        $matched = $this->statementLines()
            ->where('match_status', 'matched')
            ->count();
        
        return round(($matched / $total) * 100);
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
