<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryDetail extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'delivery_details';

    protected $fillable = [
        'delivery_master_id',
        'order_id',
        'doc_number',
        'type',
        'carton_barcode',
        'item_id',
        'pallet_id',
        'qty',
        'status',
        'store_id',
        'user_id',
    ];

    // 🔹 Scope to filter by current store
    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }

    // 🔹 Relationships
    public function master()
    {
        return $this->belongsTo(DeliveryMaster::class, 'delivery_master_id');
    }

    public function order()
    {
        return $this->belongsTo(OutboundMaster::class, 'order_id');
    }

    public function item()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

    public function pallet()
    {
        return $this->belongsTo(Palletization::class, 'pallet_id');
    }

      public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }
}
