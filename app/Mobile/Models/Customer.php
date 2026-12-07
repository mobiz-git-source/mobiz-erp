<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Customer extends Model
{
    protected $table = 'customers';
    protected $fillable = ['id', 'name','code','address','Building','Flat_no','contact_number','whatsapp_number','email','trn','payment_terms','credit_limit','credit_days','location','route_id','province_id','store_id','status','erp_customer_code','cust_image'];
    use HasFactory,SoftDeletes;
    use \App\Models\Concerns\StoreWiseGeo;   // (2026-12-07) country / province always the company's own
    public static function create_customer($request,$image)
    {
        $request['cust_image']=$image;
       return self::create($request->all());
    }
  
public static function update_customer($request, $image, $customer)
{
    $data = $request->except('cust_image');

    // Always set cust_image to the filename
    $data['cust_image'] = $image;

    return $customer->update($data);
}


    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
     public function scopeRoute($query,$route_id)
    {
         return $query->where(function($query)use ($route_id) {
          if ($route_id!=0) {
              $query->where('route_id', $route_id);
          }
           });
    }
    public function route(){
        
        return $this->hasMany(Category::class,'id','route_id');
     }
     public function province(){
        
        return $this->hasMany(Category::class,'id','province_id');
     }
     public function priceGroup()
     {
         return $this->belongsTo(PriceGroup::class);
     }
}
