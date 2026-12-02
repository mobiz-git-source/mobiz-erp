<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class ReceiptIntegration extends Model
{
    protected $table = 'receipt_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
    //      $store=Store::find($master->store_id);
    //     $customer=Customer::find($master->customer_id);
    //     $province=Province::find($customer->province_id);
        
    //   $master_create=new SalesOrderIntegration;
    //   $master_create->store_code=$store->code;
    //   $master_create->date=$master->in_date;
    //   $master_create->voucher_number=$master->invoice_no;
    //   $master_create->ledger_id=$customer->name;
    //   $master_create->consignee_address=$customer->address;
    //   $master_create->buyer_address=$customer->address;
    //   $master_create->buyer_country='UAE';
    //   $master_create->buyer_state=$province->name;
    //   $master_create->buyer_gstin_number=$customer->trn;
    //   $master_create->invoice_amount=$master->total;
    //   $master_create->vat_amount=$master->total_tax;
    //   $master_create->discount_amount=$master->discount;
    //   $master_create->round_off=$master->round_off;
    //   $master_create->grand_amount=$master->grand_total;
    //   $master_create->save();
    //   return $master_create;
      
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
    
     public function scopeDate($query,$date)
    {
         return $query->where('date',$date);
    }
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    public function bill_allocation(){
        return $this->hasMany('App\Models\ReceiptIntegrationDetail','receipt_id')
        ->select('receipt_integration_detail.*');
         
     }
}
