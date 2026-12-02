<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InterBranchStockTransferDetail extends Model
{
    use SoftDeletes;
    
    protected $table = 'inter_branch_stock_transfer_detail';
    
    protected $fillable = [
        'master_id', 'product_id', 'unit_id', 'quantity', 'transferred_quantity',
        'batch_data', 'batch_code', 'expiry', 'remarks', 'user_id', 'store_id', 'user_branch_id'
    ];
    
    protected $casts = [
        'batch_data' => 'array',
        'quantity' => 'decimal:3',
        'transferred_quantity' => 'decimal:3',
    ];
    
    public function master()
    {
        return $this->belongsTo(InterBranchStockTransfer::class, 'master_id');
    }
    
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    
    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
      public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
}