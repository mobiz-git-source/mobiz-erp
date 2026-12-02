<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class VanRequestIntegration extends Model
{
    protected $table = 'van_request_integration';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_integration($invoice_no,$store_id,$van_id)
    {
        $store=Store::find($store_id);
        $van=Van::find($van_id);
        if(!$van){return 'Van Not Found';}
        if(!$store){return 'Store Not Found';}
        $integration=new self;
        $integration->in_date=Carbon::now()->toDatestring();
        $integration->in_time=date('H:i:s');
        $integration->invoice_no=$invoice_no;
        $integration->store_code=$store->code;
        $integration->van=$van->name ?? null;
        $integration->save();
         return $integration;
   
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
    public function inventory(){
        return $this->hasMany('App\Models\VanRequestDetailIntegration','van_request_id')
        ->join('products','products.id','=','van_request_detail_integration.item')
        ->select('van_request_detail_integration.*','products.name as item');
         
     }
}
