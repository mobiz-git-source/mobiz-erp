<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SalesCancelIntegration extends Model
{
    protected $table = 'sales_cancel_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
      $store=Store::find($master->store_id);
      
      $master_create=new SalesCancelIntegration;
      $master_create->store_code=$store->code;
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->invoice_no;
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
    public function inventory_allocation(){
        return $this->hasMany('App\Models\SalesIntegrationDetail','goods_out_id')
        ->select('sales_integration_deiail.*');
         
     }
}
