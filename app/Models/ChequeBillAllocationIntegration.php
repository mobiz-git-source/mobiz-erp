<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChequeBillAllocationIntegration extends Model
{
    protected $table = 'cheque_bill_allocations_integration';
    protected $fillable = [
        'receipt_id', 'bill_type', 'bill_date', 'bill_number', 'bill_amount', 
        'is_deemed_positive'
    ];

    public function receipt()
    {
        return $this->belongsTo(Receipt::class);
    }
}
