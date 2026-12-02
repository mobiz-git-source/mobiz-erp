<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class JournalEntryMaster extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'journal_entry_master';

    protected $fillable = [
        'date',
        'currency_id',
        'ex_rate',
        'doc_amount',
        'local_amount',
        'balance_amount',
        'narration',
        'store_id',
        'user_id',
        'total_amount',
        'status',
        'reversal_invoice_no'
    ];

    public function entries()
    {
        return $this->hasMany(JournalEntryDetail::class, 'journal_id');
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
