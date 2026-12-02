<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class CustomerStock extends Model
{
    protected $table = 'customer_stock';
    protected $fillable = ['id', 'customer_id','product_id','stock','out_stock','store_id','deposit'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
    public function customer(){
       
     return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
  }
  public function product(){
       
     return $this->hasMany('App\Mobile\Models\Product','id','product_id');
  }
  public function unit(){
       
     return $this->hasMany('App\Mobile\Models\Unit','id','unit_id');
  }
  public function scopeStore($query)
  {
       return $query->where('store_id',Auth::user()->store_id);
  }
  
   public function scopeCustomerData($query,$customer)
  {
       return $query->where('customer_id',$customer);
  }
}
