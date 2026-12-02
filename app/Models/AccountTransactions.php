<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class AccountTransactions extends Model
{
   use HasFactory, SoftDeletes;
    protected $table = 'account_transactions';
     protected $dates = ['deleted_at']; // Optional, but good practice
   
       public static function saveaccount($group_no,$reference_no, $date, $account_id, $transaction_id, $description, $transaction_type, $dr = null, $cr = null,$narration=null,$goods_out_detail_id = null,$branch_id = null,$production_detail_id = null,$cost_source = null){
        
            try {  
                $account_transactions = new self;
                
                $account_transactions->group_no = $group_no;
                $account_transactions->date = $date;
                $account_transactions->account_id = $account_id;
                $account_transactions->dr = $dr ?? 0;
                $account_transactions->cr = $cr ?? 0;
                $account_transactions->reference_no=$reference_no;
                $account_transactions->transaction_id = $transaction_id;
                $account_transactions->transaction_type = $transaction_type;
                $account_transactions->description = $description;
                $account_transactions->narration = $narration;
                $account_transactions->branch_id = $branch_id;
                $account_transactions->goods_out_detail_id = $goods_out_detail_id; 
                $account_transactions->production_detail_id = $production_detail_id;
                $account_transactions->cost_source = $cost_source;
                $account_transactions->user_id =Auth::user()->id;
                $account_transactions->store_id=Auth::user()->store_id;
                $account_transactions->in_date = date('Y-m-d', strtotime($date));
                $account_transactions->save();
     } catch (\Exception $e) {
        // Log the error for debugging
        \Log::error('AccountTransactions saveaccount failed: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'data' => compact('group_no', 'reference_no', 'date', 'account_id', 'transaction_id')
        ]);
        
        // Re-throw the exception to be caught in your controller
        throw $e;
    }
    }

    public function scopeStore($query)
    {
         return $query->where('account_transactions.store_id',Auth::user()->store_id);
    }
  public function accountHead()
{
    return $this->belongsTo(AccountHead::class, 'account_id', 'id');
}

   public function getAmountAttribute()
    {
        return $this->dr > 0 ? $this->dr : $this->cr;
    }

    public function getTypeAttribute()
    {
        return $this->dr > 0 ? 'debit' : 'credit';
    }

    public function getRemainingAmountAttribute()
    {
        return $this->amount - $this->reconciled_amount;
    }

    public function getIsFullyReconciledAttribute()
    {
        return $this->remaining_amount <= 0;
    }
}
