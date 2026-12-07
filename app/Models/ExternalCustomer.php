<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalCustomer extends Model
{
    protected $table = 'externalcustomer';
    protected $fillable = ['id','store_code','code','erp_code','name','address','province','emirates','country','contact','email','trn','bill_type','credit_limit','credit_days','status'];
    use HasFactory,SoftDeletes;
    public static function create_customer($request)
    {
   
       $master= self::create($request);
       return $master;
    }
    public static function UnSync_Data_to_Customer($code)
    {
        $external_customer=ExternalCustomer::UnSynchData()->where('store_code',$code)->get();
        foreach($external_customer as $master){
             $store=Store::where('code',$master->store_code)->first();
       if($store)
       {
       // (2026-12-07) the company's own emirate (provinces are per company)
       $province=Province::where('store_id',$store->id)->where('name',$master->emirates)->first();
       if($province)
       {
           $province_id=$province->id;
       }else{$province_id=0;}
       $existing_customer=Customer::where('store_id',$store->id)->where('erp_customer_code',$master->erp_code)->first();
       if($existing_customer)
       {
     //   $customer= Customer::find($existing_customer->id);
     //   $customer->name=$master->name;
     //   $customer->trn=$master->trn;
     //   $customer->cust_image='defalut.jpg';
     //   $customer->address=$master->address;
     //   $customer->contact_number=$master->contact;
     //   $customer->whatsapp_number=$master->contact;
     //   $customer->email=$master->email;
     //   $customer->payment_terms='';
     //   $customer->credit_limit=floatval($master->credit_limit);
     //   $customer->credit_days=floatval($master->credit_days);
     //   $customer->province_id=$province_id;
     //   $customer->store_id=$store->id;
     //   $customer->erp_customer_code=$master->erp_code;
     //   $customer->save();
       $ex_data=ExternalCustomer::find($master->id);
       $ex_data->sync_data=2;
       $ex_data->save();
       }
       else{
       $invoice_no =  InvoiceNumber::nextInvoiceNumber('customer_code_generation',$store->id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
       $customer=new Customer;
       $customer->name=$master->name;
       $customer->code=$invoice_no;
       $customer->trn=$master->trn;
       $customer->cust_image='';
       $customer->address=$master->address;
       $customer->contact_number=$master->contact;
       $customer->whatsapp_number=$master->contact;
       $customer->email=$master->email;
       $customer->payment_terms='';
       $customer->credit_limit=$master->credit_limit;
       $customer->credit_days=$master->credit_days;
       $customer->province_id=$province_id;
       $customer->store_id=$store->id;
       $customer->erp_customer_code=$master->erp_code;
       $customer->save();
       $ex_data=ExternalCustomer::find($master->id);
       $ex_data->sync_data=1;
       $ex_data->save();
       // (2026-11-18) number already claimed by nextInvoiceNumber() above
       }
       }
        }
    }
    public static function update_customer($request,$customer)
    {
        $customer->update($request->all());
    }
     public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
  
    public function scopeSynchData($query,$store)
    {
         return $query->where('sync_data',1);
    }
     public function scopeStore($query,$store)
    {
         return $query->where('store_code',$store);
    }
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
}
