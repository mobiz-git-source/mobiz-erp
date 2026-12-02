<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
class WarehouseStockTake extends Model
{
    protected $table = 'warehouse_stock_take';
    protected $fillable = ['id','warehouse_id','user_id','in_date','in_time','invoice_no','approved_date','approved_time','approved_user','store_id','status'];
    use HasFactory,SoftDeletes;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'DESC');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeWarehouse_id($query,$warehouse)
    {
         return $query->where('warehouse_id',$warehouse);
    }
    public function warehouse(){
        
     return $this->hasMany(Warehouse::class,'id','warehouse_id');
  }
  public function approveduser(){
     
     return $this->hasMany(User::class,'id','approved_user');
  }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function detail(){
     return $this->hasMany('App\Mobile\Models\WarehouseStockTakeDetail','stock_take_id')
       ->join('products','products.id','=','warehouse_stock_take_detail.item_id')
       ->join('units','units.id','=','warehouse_stock_take_detail.unit')
       ->select('warehouse_stock_take_detail.*','units.name as unit','units.id as unit_id','products.id as product_id','products.name as product_name','products.code as product_code');
      
  }
  public function details()
{
    return $this->hasMany(WarehouseStockTakeDetail::class, 'stock_take_id');
}

public function items()
{
    return $this->hasMany(WarehouseStockTakeDetail::class, 'stock_take_id');
}

}
