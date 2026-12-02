<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class StockTransferIntegration extends Model
{
    protected $table = 'stock_transfer_master_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($master)
    {
        
         $store=Store::find($master->store_id);
        $warehouseFrom=Warehouse::find($master->select_from_location);
        $warehouseTo=Warehouse::find($master->select_to_location);
 
      $master_create=new StockTransferIntegration;
      $master_create->in_date=Carbon::now()->toDatestring();
      $master_create->in_time=date('H:i:s');
      $master_create->store_code=$store->code;
      $master_create->stock_transfer_no=$master->invoice_no;
      $master_create->From_warehouse=$warehouseFrom->name;
      $master_create->To_warehouse=$warehouseTo->name;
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
         return $query->where('in_date',$date);
    }
  public function scopeUnSynchData($query)
    {
         return $query->where('sync_data',0);
    }
    public function inventory_stock(){
        return $this->hasMany('App\Models\StockTransferIntegrationDetail','master_id')
        ->join('products','products.id','=','stock_transfer_detail_integration.item')
        ->join('units','units.id','=','stock_transfer_detail_integration.unit')
        ->select('stock_transfer_detail_integration.*','units.name as unit','products.name as item');
         
     }
}
