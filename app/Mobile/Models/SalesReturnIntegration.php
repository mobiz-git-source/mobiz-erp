<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SalesReturnIntegration extends Model
{
    protected $table = 'sales_return_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
         $store=Store::find($master->store_id);
        $customer=Customer::find($master->customer_id);
        $province=Province::find($customer->province_id);
        $user=User::find($master->user_id);
        $van=Van::find($master->van_id);
        
      $master_create=new SalesReturnIntegration;
      $master_create->store_code=$store->code;
      $master_create->salesman=$user->name;
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->invoice_no;
      $master_create->bill_type=$master->bill_mode;
      $master_create->ledger_id=$customer->name;
      $master_create->consignee_address=$customer->address;
      $master_create->buyer_address=$customer->address;
      $master_create->buyer_country='UAE';
      $master_create->buyer_state=$province->name;
      $master_create->buyer_gstin_number=$customer->trn;
      $master_create->invoice_amount=$master->total;
      $master_create->vat_amount=$master->total_tax;
      $master_create->discount_amount=$master->discount;
      $master_create->round_off=$master->round_off;
      $master_create->grand_amount=$master->grand_total;
      $master_create->van_name=$van->name;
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
    
  public function scopeUnSynchData($query,$store)
    {
         return $query->where('sync_data',0);
    }

    public function inventory_allocation(){
        return $this->hasMany('App\Mobile\Models\SalesReturnIntegrationDetail','goods_out_id')
        ->select('sales_return_integration_deiail.*');
         
     }
}
