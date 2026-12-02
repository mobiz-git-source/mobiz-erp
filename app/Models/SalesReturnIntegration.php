<?php

namespace App\Models;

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
        $province = Province::find($customer->province_id);
        $provinceName = $province ? $province->name : 'Unknown';
        
        $user = User::find($master->user_id);
        $userName = $user ? $user->name : 'Unknown';

        $van=Van::find($master->van_id);
        
      $master_create=new SalesReturnIntegration;
      $master_create->store_code=$store->code;
      $master_create->salesman=$userName;
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->invoice_no;
      $master_create->bill_type=$master->bill_mode;
      $master_create->ledger_id=$master->customer_id;
      $master_create->consignee_address=$customer->address;
      $master_create->buyer_address=$customer->address;
      $master_create->buyer_country='UAE';
      $master_create->buyer_state=$provinceName;
      $master_create->buyer_gstin_number=$customer->trn;
      $master_create->invoice_amount=$master->total;
      $master_create->vat_amount=$master->total_tax;
      $master_create->discount_amount = $master->discount_amount;
      $master_create->round_off=$master->round_off;
      $master_create->grand_amount=$master->grand_total;
      $master_create->van_name=$van->name ?? null;
      $master_create->save();
      return $master_create;
      
    }
    public static function create_so_master($master)
    {
        
         $store=Store::find($master->store_id);
        $customer=Customer::find($master->customer_id);
        $province = Province::find($customer->province_id);
        $provinceName = $province ? $province->name : 'Unknown';
        
        $user = User::find($master->user_id);
        $userName = $user ? $user->name : 'Unknown';

        $warehouse=Warehouse::find($master->warehouse_id);
        // $van=Warehouse::where('is_default','Yes')->where('store_id',$master->store_id)->first();
        $warehouseName=$warehouse ? $warehouse->name : 'Unknown';
        
      $master_create=new SalesReturnIntegration;
      $master_create->store_code=$store->code;
      $master_create->salesman=$userName;
      $master_create->date=$master->in_date;
      $master_create->voucher_number=$master->invoice_no;
      $master_create->bill_type=$master->bill_mode;
      $master_create->ledger_id=$master->customer_id;
      $master_create->consignee_address=$customer->address;
      $master_create->buyer_address=$customer->address;
      $master_create->buyer_country='UAE';
      $master_create->buyer_state=$provinceName;
      $master_create->buyer_gstin_number=$customer->trn;
      $master_create->invoice_amount=$master->total;
      $master_create->vat_amount=$master->total_tax;
      $master_create->discount_amount=$master->discount;
      $master_create->round_off=$master->round_off;
      $master_create->grand_amount=$master->grand_total;
      $master_create->van_name=$warehouseName ?? null;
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
    
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    public function scopeDate($query,$date)
    {
         return $query->where('date',$date);
    }
    public function inventory_allocation(){
        return $this->hasMany('App\Models\SalesReturnIntegrationDetail','goods_out_id')
        ->join('products','products.id','=','sales_return_integration_deiail.stock_item_name')
        ->select('sales_return_integration_deiail.*','products.name as stock_item_name');
         
     }
}
