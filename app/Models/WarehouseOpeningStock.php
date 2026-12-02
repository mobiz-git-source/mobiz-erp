<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class WarehouseOpeningStock extends Model
{
    protected $table = 'warehouse_opening_stocks';
    protected $fillable = ['id', 'warehouse_id','invoice_no','store_id','user_id','stock_date','status','grand_total'];
    use HasFactory;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function warehouse(){
        
     return $this->hasMany(Warehouse::class,'id','warehouse_id');
  }
}
