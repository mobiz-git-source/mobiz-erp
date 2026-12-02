<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ExternalExactCustomer extends Model
{
    protected $table = 'external_exact_customer';
    protected $fillable = ['id','store_code','CustomerId','CustomerCode','CustomerName','LeagalName','ContactPerson','ContactNo','EmailId','Address01','Address02','Address03','EmirateName','TaxType','RcmMode','VatRegistrationNo','CreditLimit','CreditDays'];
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
