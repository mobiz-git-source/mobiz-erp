<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChequeLedgerAllocationIntegration extends Model
{
    protected $table = 'cheque_ledger_allocations_integration';
    protected $fillable = [
        'receipt_id', 'ledger_id', 'amount'
    ];

    public function receipt()
    {
        return $this->belongsTo(Receipt::class);
    }
}
