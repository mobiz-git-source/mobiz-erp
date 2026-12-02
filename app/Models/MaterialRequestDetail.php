<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** (2026-11-28) a line of a Material Request (was ProductTransferRequestDetail / product_transfer_request_details) */
class MaterialRequestDetail extends Model
{
    protected $table = 'material_request_details';

    protected $fillable = [
        'master_id', 'product_id', 'unit_id', 'batch_code', 'expiry',
        'requested_quantity', 'approved_quantity', 'transferred_quantity',
        'user_id', 'store_id', 'batch_data',
    ];

    public function master()
    {
        return $this->belongsTo(MaterialRequest::class, 'master_id');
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
        return $query->where($this->getTable() . '.store_id', Auth::user()->store_id);
    }
}
