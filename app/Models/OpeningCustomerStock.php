<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class OpeningCustomerStock extends Model
{
    protected $table = 'opening_customer_stock';
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
    public function customer(){
       
     return $this->hasMany('App\Models\Customer','id','customer_id');
  }
  public function product(){
       
     return $this->hasMany('App\Models\Product','id','product_id');
  }
  public function unit(){
       
     return $this->hasMany('App\Models\Unit','id','unit_id');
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
