<?php

namespace App\Mobile\Models;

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
        
         $store=Store::find($master->store_id);
        $customer=Customer::find($master->customer_id);
        $user=User::find($master->user_id);
    //     $province=Province::find($customer->province_id);
        
      $master_create=new ReceiptIntegration;
      $master_create->store_code=$store->code;
      $master_create->salesman=$user->name;
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->voucher_no;
      $master_create->ledger_id=$master->customer_id;
      $master_create->amount=$master->total_amount - $master->round_off;
      $master_create->round_off=$master->round_off;
      $master_create->collection_type=$master->collection_type;
      $master_create->cheque_no=$master->cheque_no;
      $master_create->cheque_date=$master->cheque_date;
      $master_create->bank_name=$master->bank;
      $master_create->save();
      return $master_create;
      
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
    public function bill_allocation(){
        return $this->hasMany('App\Mobile\Models\ReceiptIntegrationDetail','receipt_id')
        ->select('receipt_integration_detail.*');
         
     }
}
