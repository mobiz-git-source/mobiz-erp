<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;



use Redirect; 
use DB;
use Request;
use App\Http\Requests;
use App\Mobile\Models\AccountTransactionsApi;
use Auth;
class AccountTransactionApiController extends Controller
{
    /**
     * Handle the incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */

   public static function save($group_no, $date, $client_id, $transaction_id, $client_id1, $description, $transaction_type, $dr = null, $cr = null,$narration=null){
        
            try {  
                $account_transactions = new AccountTransactionsApi;
                
                $account_transactions->group_no = $group_no;
                $account_transactions->date = $date;
                $account_transactions->client_id = $client_id;
                $account_transactions->dr = $dr;
                $account_transactions->cr = $cr;
                $account_transactions->transaction_id = $transaction_id;
                $account_transactions->transaction_type = $transaction_type;
                $account_transactions->client_id1 = $client_id1;
                $account_transactions->description = $description;
                $account_transactions->narration = $narration;
                $account_transactions->user_id =1;
                $account_transactions->save();
      } catch (\Exception $e) {
   
    return \App\Mobile\Support\ApiReply::error($e);
  }
    }

}
