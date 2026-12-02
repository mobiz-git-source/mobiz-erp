<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ProductionOrderItem extends Model
{
    use HasFactory;
    
    protected $table = 'production_order_items';
    
    protected $fillable = [
        'invoice_no',
        'goods_out_order_detail_id',
        'planned_qty',
        'warehouse_id',
        'status',
        'user_id',
        'store_id',
    ];
    
    public function goodsOutOrderDetail()
    {
        return $this->belongsTo(GoodsOutOrderDetail::class);
    }
    
    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }
    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

      public function goodsOutOrder()
    {
        return $this->hasOneThrough(
            GoodsOutOrder::class,
            GoodsOutOrderDetail::class,
            'id', // Foreign key on GoodsOutOrderDetail table
            'id', // Foreign key on GoodsOutOrder table
            'goods_out_order_detail_id', // Local key on ProductionOrderItem table
            'goods_out_id' // Local key on GoodsOutOrderDetail table
        );
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    
    // In ProductionOrderItem model
public function productionOrder()
{
    return $this->belongsTo(ProductionOrder::class, 'production_order_id');
}


}