<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class XactSalesOrderIntegration extends Model
{
    protected $table = 'xact_sales_order_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
     $store=Store::find($master->store_id);
     $customer = Customer::find($master->customer_id);
   
      $master_create=new XactSalesOrderIntegration;
      $master_create->ClientCode=$store->code;
      $master_create->TRANS_DATE=$master->in_date;
      $master_create->TRANS_NO=$master->invoice_no;
      $master_create->REF_NO='';
      $master_create->PARTY_ID=$customer->erp_customer_code;
      $master_create->TAX_AMOUNT=$master->total_tax;
      $master_create->ROUND_OFF=$master->round_off;
      $master_create->GROSS_AMOUNT=$master->grand_total;
      $master_create->save();
      return $master_create;
      
    }
    
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
  
    public function scopeSynchData($query)
    {
         return $query->where('sync_data',1);
    }
     public function scopeStore($query,$store)
    {
         return $query->where('ClientCode',$store);
    }
    public function scopeDate($query,$date)
    {
         return $query->where('TRANS_DATE',$date);
    }
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }

    public function lines(){
        return $this->hasMany('App\Mobile\Models\xactSalesOrderIntegrationDetail','goods_out_id')
        ->select('xact_sales_order_integration_deiail.*');
         
     }
}
