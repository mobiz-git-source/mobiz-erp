<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class ScanWHStockTake extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'rf_warehouse_stock_take';

    protected $fillable = [
        'stock_take_id',
        'product_id',
        'unit_id',
        'qty',
        'expiry_date',
        'batch_no',
        'production_date',
        'user_id',
        'store_id',
    ];

  

    // ---------- Relations ----------

    public function stockTake()
    {
        return $this->belongsTo(WarehouseStockTake::class, 'stock_take_id');
    }

    public function stockTakeDetail()
    {
        return $this->belongsTo(WarehouseStockTakeDetail::class, 'stock_take_detail_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ---------- Scopes ----------

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
    
}