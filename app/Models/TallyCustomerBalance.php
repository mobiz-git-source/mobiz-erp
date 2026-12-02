<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Customer;
use App\Models\InvoiceOutstanding;
class TallyCustomerBalance extends Model
{
    protected $table = 'tally_customer_balance';
    protected $fillable = ['id','store_code','code','erp_code','name','balance','date','sync_data'];
    use HasFactory,SoftDeletes;
    public static function create_balance($request)
    {
      $master=TallyCustomerBalance::updateOrCreate(
        ['erp_code' => $request['erp_code']],
        [
            'store_code' => $request['store_code'],
            'code' => $request['code'],
            'name' => $request['name'],
            'balance' => $request['balance'],
            'date' => $request['date'],
            'sync_data' => 0,
        ]
     
    );
    return $master;
    }
    public static function UnSync_Data_to_Product()
    {
        $update_balance=TallyCustomerBalance::where('sync_data',0)->get();
         foreach($update_balance as $master){
             
               $store=Store::where('code',$master->store_code)->first();
       if($store)
       {
      $customer=Customer::where('erp_customer_code',$master->erp_code)->first();
      if($customer)
      {
      $master_create=InvoiceOutstanding::where('customer_id',$customer->id)->first();
      if($master_create){}else{$master_create=new InvoiceOutstanding;}
      $master_create->customer_id=$customer->id;
      $master_create->master_id=$master->id;
      $master_create->invoice_no='Balance';
      $master_create->invoice_date=$master->date;
      $master_create->invoice_type='Balance';
      $master_create->amount=$master->balance;
      $master_create->paid=0;
      $master_create->van_id=0;
      $master_create->store_id=$store->id;
      $master_create->user_id=0;
      $master_create->narration='Opening Balance Tally';
      $master_create->reference='';
      $master_create->transaction_status=0;
      // $master_create->save();
 
    }
       }
       $master->sync_data=1;
         }
      return  $update_balance;
    }
    public function scopeSynchData($query)
    {
         return $query->where('sync_data',1);
    }
    public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
}
