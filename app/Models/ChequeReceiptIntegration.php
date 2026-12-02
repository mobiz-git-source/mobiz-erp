<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ChequeReceiptIntegration extends Model
{
    protected $table = 'cheque_receipts_integration';
    use HasFactory,SoftDeletes;
    protected $fillable = [
        'date', 'voucher_number', 'our_bank', 'amount', 'collection_type', 
        'cheque_no', 'cheque_date', 'bank_name', 'store_code', 'sync_date'
    ];

    public function ledgerAllocations()
    {
        return $this->hasMany(ChequeLedgerAllocationIntegration::class,'receipt_id');
    }

    public function billAllocations()
    {
        return $this->hasMany(ChequeBillAllocationIntegration::class,'receipt_id');
    }
}
