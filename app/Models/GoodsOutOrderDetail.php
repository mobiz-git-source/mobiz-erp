<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class GoodsOutOrderDetail extends Model
{
    protected $table = 'goods_out_order_detail';
    protected $fillable = ['id', 'goods_out_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','store_id','status','planned_qty','invoiced_quantity'];
    use HasFactory,SoftDeletes;
    
   
  
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('goods_out_order_detail.store_id',Auth::user()->store_id);
    }
 
    public function goodsOutOrder()
    {
        return $this->hasMany(GoodsOutOrder::class, 'id', 'goods_out_id');
    }
     public function goodsOutOrderr()
    {
        return $this->belongsTo(GoodsOutOrder::class, 'goods_out_id', 'id');
    }
    public function product()
    {
        return $this->hasMany(Product::class, 'id', 'item_id');
    }
    public function units()
    {
        return $this->hasMany(Unit::class, 'id', 'unit');
    }
    public function user()
    {
        return $this->hasMany(User::class, 'id', 'user_id');
    }
   public function productt()
    {
        return $this->belongsTo(Product::class, 'item_id', 'id');
    }
    
    // CORRECTED: Changed from hasMany to belongsTo and renamed to unit (singular)
    public function unitData()
    {
        return $this->belongsTo(Unit::class, 'unit', 'id');
    }
    
    public function userr()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
    public function getRequiredQtyAttribute()
    {
        // Using invoiced_quantity instead of quantity
        return max(0, $this->invoiced_quantity - $this->planned_qty);
    }
    
    public function scopeWherePlannedLessThanInvoiced($query)
    {
        return $query->whereRaw('goods_out_order_detail.planned_qty < goods_out_order_detail.invoiced_quantity')
                     ->where('goods_out_order_detail.invoiced_quantity', '>', 0);
    }
    
    // Add relationship for planned quantity history
    public function plannedHistory()
    {
        return $this->hasMany(ProductionOrderItem::class, 'goods_out_order_detail_id', 'id')
                    ->orderBy('created_at', 'desc');
    }
}
