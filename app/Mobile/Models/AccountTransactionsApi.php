<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
class AccountTransactionsApi extends Model
{
    protected $table = 'account_transactions';
    use HasFactory;
       public static function saveaccount($group_no,$reference_no, $date, $account_id, $transaction_id, $description, $transaction_type, $dr = null, $cr = null,$narration=null,$storeId,$userId){
        
            try {  
                $account_transactions = new self;
                
                $account_transactions->group_no = $group_no;
                $account_transactions->date = $date;
                $account_transactions->in_date = $date;
                $account_transactions->account_id = $account_id;
                $account_transactions->dr = $dr?? 0;
                $account_transactions->cr = $cr?? 0;
                $account_transactions->reference_no=$reference_no;
                $account_transactions->transaction_id = $transaction_id;
                $account_transactions->transaction_type = $transaction_type;
                $account_transactions->description = $description;
                $account_transactions->narration = $narration;
                $account_transactions->user_id =$userId ?? 0;
                $account_transactions->store_id=$storeId ?? 0;
                $account_transactions->save();
      } catch (\Exception $e) {
   
    return $e->getMessage();
  }
    }

    public function scopeStore($query)
    {
         return $query->where('account_transactions.store_id',1);
    }
}
