<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CardReconciliationDetail extends Model
{
    use HasFactory;


    protected $table = 'card_reconciliation_details';

    protected $fillable = [
        'card_reconciliation_id',
        'settlement_no',
        'type',
        'posted_amount',
        'bank_id',
        'posted_by',
        'posted_at',
        'store_id',
        'user_id'
    ];


    protected $casts = [
        'posted_amount' => 'decimal:3',
        'posted_at' => 'datetime',
    ];


    public function cardReconciliation()
    {
        return $this->belongsTo(CardReconciliation::class, 'card_reconciliation_id');
    }

    public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'bank_id');
    }


    public function scopeByReconciliation($query, $cardReconciliationId)
    {
        return $query->where('card_reconciliation_id', $cardReconciliationId);
    }


    public function scopeBySettlementNo($query, $settlementNo)
    {
        return $query->where('settlement_no', $settlementNo);
    }


    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }


    public function scopeByBank($query, $bankId)
    {
        return $query->where('bank_id', $bankId);
    }


    public function scopeByPostedBy($query, $userId)
    {
        return $query->where('posted_by', $userId);
    }


    public function scopePostedBetween($query, $startDate, $endDate = null)
    {
        if ($endDate === null) {
            return $query->whereDate('posted_at', $startDate);
        }

        return $query->whereBetween('posted_at', [$startDate, $endDate]);
    }

 
    public static function getTotalPostedAmount($cardReconciliationId)
    {
        return self::where('card_reconciliation_id', $cardReconciliationId)
            ->sum('posted_amount');
    }


    public static function getDetailsGroupedByType($cardReconciliationId)
    {
        return self::where('card_reconciliation_id', $cardReconciliationId)
            ->selectRaw('type, COUNT(*) as count, SUM(posted_amount) as total_amount')
            ->groupBy('type')
            ->get();
    }

 
    public static function settlementNoExists($settlementNo, $excludeId = null)
    {
        $query = self::where('settlement_no', $settlementNo);
        
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }
        
        return $query->exists();
    }
}