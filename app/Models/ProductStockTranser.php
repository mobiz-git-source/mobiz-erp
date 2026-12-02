<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductStockTranser extends Model
{
    protected $table = 'product_stock_transfer';
    protected $fillable = ['id', 'in_date','in_time','invoice_no','product_id','quantity','user_id','store_id','no_of_labourse','shift_id','narration'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Models\ProductStockTranserDetail','master_id')
          ->join('products','products.id','=','product_stock_transfer_detail.product_id')
            ->join('units','units.id','=','product_stock_transfer_detail.unit')
          ->select('product_stock_transfer_detail.*','units.name as unit','units.id as unit_id','products.name as producName');
         
     }

    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }

    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
        }
         });

    }
   
    
  
      public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
 public function user()
{
    return $this->belongsTo(User::class, 'user_id'); // ✅ only one user
}

public function confirmuser()
{
    return $this->belongsTo(User::class, 'confirm_user'); // ✅ only one confirm user
}
  public function fromLocation()
    {
        return $this->belongsTo(Warehouse::class, 'select_from_location');
    }
    public function toLocation()
    {
        return $this->belongsTo(Warehouse::class, 'select_to_location');
    }
   public function productionOrder(){
     
    return $this->hasMany(ProductionOrder::class,'id','production_order_no');
 }
}
