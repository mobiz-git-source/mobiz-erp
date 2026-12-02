<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AccountsBankTransfer extends Model
{
    use HasFactory,SoftDeletes;

    protected $table = 'accounts_bank_transfer';

    protected $fillable = [
        'in_date', 'in_time', 'bank_id_from','bank_id_to', 'payment_type',
        'currency_id', 'exchange_rate', 'doc_amount','voucher_no',
        'local_amount', 'narration', 'cheque_date', 'cheque_no',
        'transafer_reference', 'user_id', 'store_id','status','cleared_on','reversal_invoice_no'
    ];
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function currency()
    {
        return $this->belongsTo(Currancy::class, 'currency_id');
    }
   
  public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 

public function bankfrom()
{
    return $this->belongsTo(BankMaster::class, 'bank_id_from');

}
public function bankto()
{
    return $this->belongsTo(BankMaster::class, 'bank_id_to');

}

}
