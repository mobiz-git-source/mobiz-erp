<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class JournalEntryDetail extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'journal_entry_details';

    protected $fillable = [
        'journal_id',
        'posting_type',
        'account_id',
        'currency_id',
        'ex_rate',
        'doc_amount',
        'local_amount',
        'store_id',
        'user_id'
    ];

    public function journal(): BelongsTo
    {
        return $this->belongsTo(JournalEntryMaster::class, 'journal_id');
    }

    public function account()
    {
        return $this->belongsTo(AccountHead::class, 'account_id');
    }

    public function currency()
    {
        return $this->belongsTo(Currancy::class, 'currency_id');
    }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
