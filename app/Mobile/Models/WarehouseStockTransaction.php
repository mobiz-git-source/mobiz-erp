<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class WarehouseStockTransaction extends Model
{
    protected $table = 'warehouse_stock_transactions';
    protected $fillable = ['id','group_no', 'in_date','in_time','item_id','in_qty','out_qty','converted_in_qty','converted_out_qty','invoice_number','transaction_id','transaction_type','description','user_id','warehouse_id','store_id','batch_code','expiry','unit','rate'];
    use HasFactory,SoftDeletes;

     public function scopeStore($query)
     {
          return $query->where('warehouse_stock_transactions.store_id',Auth::user()->store_id);
     }
     public function scopeWarehouseData($query,$value)
     {    return $query->where(function($query)use ($value) {
        if ($value>0) {
            $query->where('warehouse_stock_transactions.warehouse_id', $value);
        }
         });
     }
          public function scopeUserData($query,$value)
     {    return $query->where(function($query)use ($value) {
        if ($value>0) {
            $query->where('warehouse_stock_transactions.user_id', $value);
        }
         });
     }
     public function products(){
        
        return $this->hasMany(Product::class,'id','item_id')->select(['id','code','name']);
     }
     public function units(){
        return $this->hasMany(Unit::class,'id','unit')->select(['id','name']);
     }
        public function warehouse(){
        return $this->hasMany(Warehouse::class,'id','warehouse_id')->select(['id','name']);
     }
      public function user(){
        return $this->hasMany(User::class,'id','user_id')->select(['id','name']);
     }
           public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
}
