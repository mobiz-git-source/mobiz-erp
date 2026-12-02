<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SalesIntegration extends Model
{
    protected $table = 'sales_integration';
   
    use HasFactory,SoftDeletes;
         protected $casts = [
    'date' => 'date:Y-m-d',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
    public static function create_master($master)
    {
        
         $store=Store::find($master->store_id);
        $customer=Customer::find($master->customer_id);
     //    $customer->name
        $province=Province::find($customer->province_id);
        $provinceName = $province ? $province->name : 'Unknown';
        
          $IntegrationType=IntegrationType::find($master->integration_type);
          if($IntegrationType)
          {
          if($IntegrationType->integration_type =='Integration_value'){
               $userName = $IntegrationType ? $IntegrationType->integration_value : 'Unknown';
          }
          else{
               $user = User::find($master->user_id);
               $userName = $user ? $user->name : 'Unknown';  
          }
     }
     else{
          $user = User::find($master->user_id);
          $userName = $user ? $user->name : 'Unknown';   
     }
         

        
       
     //    $van=Van::find($master->van_id);
     //      $vanName=$van ? $van->name : 'Unknown';
          if($master->so_to_sale==0){
        $van=Van::find($master->van_id);
        $vanName=$van ? $van->name : 'Unknown';
          }
          else{
               $van=Warehouse::find($master->warehouse_id);
               // $van=Warehouse::where('is_default','Yes')->where('store_id',$master->store_id)->first();
               $vanName=$van ? $van->name : 'Unknown';
          }

      $master_create=new SalesIntegration;
      $master_create->store_code=$store->code;
      $master_create->salesman=$userName;
      $master_create->date = Carbon::parse($master->in_date)->format('Y-m-d');
      $master_create->bill_type=$master->bill_mode;
      $master_create->voucher_number=$master->invoice_no;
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
      $master_create->van_name=$vanName;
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
        ->join('products','products.id','=','sales_integration_deiail.stock_item_name')
        ->select('sales_integration_deiail.*','products.name as stock_item_name');
         
     }
}
