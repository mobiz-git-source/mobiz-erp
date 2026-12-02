<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class StockTake extends Model
{
    protected $table = 'stock_take';
    protected $fillable = ['id','van_id','user_id','in_date','in_time','invoice_no','approved_date','approved_time','approved_user','store_id','status'];
    use HasFactory,SoftDeletes;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'DESC');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function approveduser(){
     
     return $this->hasMany(User::class,'id','approved_user');
  }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function detail(){
     return $this->hasMany('App\Models\StockTakeDetail','stock_take_id')
       ->join('products','products.id','=','stock_take_detail.item_id')
       ->join('units','units.id','=','stock_take_detail.unit')
       ->select('stock_take_detail.*','units.name as unit','products.id as product_id','products.name as product_name','products.code as product_code');
      
  }
}
