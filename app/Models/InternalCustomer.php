<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class InternalCustomer extends Model
{
    protected $table = 'internalcustomer';
    protected $fillable = ['id','store_code','code','erp_code','name','address','province','emirates','country','contact','email','trn','bill_type','credit_limit','credit_days','status'];
    use HasFactory,SoftDeletes;
    public static function create_customer($request)
    {
   
       return self::create($request->all());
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
