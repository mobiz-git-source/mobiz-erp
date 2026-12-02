<?php

namespace App\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Mobile\Models\AccountsPayment;
use App\Mobile\Models\AccountTransactionsApi;
use App\Mobile\Models\AccountHeadApi;
use App\Mobile\Models\BankMaster;
use App\Mobile\Models\BankReconciliation;
use App\Mobile\Models\ApiInvoiceNumber;
use App\Mobile\Models\StoreSettings;
use DB;
use App\Mobile\Models\APISystemCounter; 

class BankReconciliationApiController extends Controller
{
    public function bank_reconciliation(Request $request)
{
        $payments = BankReconciliation::with('accountsPayment','from', 'to')->where('store_id',$request->store_id)
        ->where('user_id',$request->user_id)
        ->whereIn('transaction_type', ['accounts_payment', 'BankTransfer'])
        ->where('cleared_on', null)
        ->get();
        $receiptCollection = BankReconciliation::with('customer')->where('store_id',$request->store_id)
         ->where('user_id',$request->user_id)
        ->where('transaction_type','sales_payment_collection')
        ->where('cleared_on', null)
        ->get();

        $receiptCollectionGroup = BankReconciliation::with('group')->where('store_id',$request->store_id)
         ->where('user_id',$request->user_id)
        ->where('transaction_type','cheque_collection_group_customer')
        ->where('cleared_on', null)
        ->get();

        $receiptCollectionindividual = BankReconciliation::with('customer')->where('store_id',$request->store_id)
         ->where('user_id',$request->user_id)
        ->where('transaction_type','cheque_collection_group_customer')
        ->where('cleared_on', null)
        ->get();

     return response()->json([
        'payments' => $payments,
        'receipt_collection' => $receiptCollection,
        'receipt_collection_group' => $receiptCollectionGroup,
        'receipt_collection_individual' => $receiptCollectionindividual,
    ]);
}

public function update(Request $request, $id)
{
 
    $request->validate([
        'cleared_on' => 'required|date',
    ]);
 try {
//    DB::transaction(function () use ($request, $id) {
 $group_no = APISystemCounter::next('account_transactions_group');
    $payment = BankReconciliation::findOrFail($id);
    $invoice_no =  ApiInvoiceNumber::ReturnInvoice('BankReco',Auth::user()->store_id);
  $payment->update([
    'cleared_on' => $request->cleared_on ?? null,
    'invoice_no' => $invoice_no
]);
   ApiInvoiceNumber::updateinvoiceNumber('BankReco',Auth::user()->store_id);

    $payment = BankReconciliation::findOrFail($id);

    if ($payment->status == '1') {

             // group no
    $storeSettings = StoreSettings::where('store_id', Auth::user()->store_id)->first();
    if ($storeSettings->account_posting == 'Yes') {               
   

   if($payment->payment_type === 'Payment')
   {
       
    // PDC Payable
    $accountHead=AccountHeadApi::Store()->where('is_pdc_payable', 1)->whereNull('deleted_at')->first();   // (2026-11-18) was sub_type
    if(!$accountHead)
    {
          return  'Missing Gl Link: PDC Payable';
    }
  if($accountHead)
  {
  AccountTransactionsApi::saveaccount($group_no,$payment->invoice_no, $payment->cleared_on, $accountHead->id, $payment->id, null, 'BankReco', $payment->amount, null,'BankReco'.$payment->invoice_no);
 
  }
    // BankMaster
    $bankMaster=BankMaster::Store()->where('type','BANK')->where('is_default','Yes')->first();
         if(!$bankMaster || $bankMaster->gl === null || $bankMaster->gl == 0){

                return  'Missing Gl Link: Bank';
             }        
    if($bankMaster)
    {     
  AccountTransactionsApi::saveaccount($group_no,$payment->invoice_no, $payment->cleared_on, $bankMaster->gl, $payment->id, null, 'BankReco', null,$payment->amount,'BankReco'.$payment->invoice_no);
    }
        return redirect()->back()->with('success', 'Payment updated successfully.');
    }


    if($payment->payment_type === 'Receipt')
   {

    // BankMaster
    $bankMaster=BankMaster::Store()->where('type','BANK')->where('is_default','Yes')->first();
 if(!$bankMaster || $bankMaster->gl === null || $bankMaster->gl == 0){

                return  'Missing Gl Link: Bank';
             }

  if($bankMaster)
  {
  AccountTransactionsApi::saveaccount($group_no,$payment->invoice_no, $payment->cleared_on, $bankMaster->gl, $payment->id, null, 'BankReco', $payment->amount, null,'BankReco'.$payment->invoice_no);

  }

    // PDC Receivable
    $accountHead=AccountHeadApi::Store()->where('is_pdc_receivable', 1)->whereNull('deleted_at')->first();   // (2026-11-18) was sub_type
    if(!$accountHead)
    {  
          return  'Missing Gl Link: PDC Receivable';  
    }        
    if($accountHead)
    {     
  AccountTransactionsApi::saveaccount($group_no,$payment->invoice_no, $payment->cleared_on, $accountHead->id, $payment->id, null, 'BankReco', null,$payment->amount,'BankReco'.$payment->invoice_no);
    }
       
    }

  }
    
 $payment->update([
    'status' => 2,
]);
}
//   }); 
  } catch (\Exception $e) {
        return \App\Mobile\Support\ApiReply::error($e);
      }     
    return redirect()->back()->with('error', 'This payment cannot be updated.');
}
}
