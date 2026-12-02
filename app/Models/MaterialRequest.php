<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * (2026-11-28) Material Request: raw materials requested from a store location to a production location
 * for a production order (was ProductTransferRequest / product_transfer_requests).
 * Status: Draft -> Request -> Approved (stock transferred) | Rejected.
 */
class MaterialRequest extends Model
{
    protected $table = 'material_requests';

    protected $fillable = [
        'request_date', 'request_time', 'request_no', 'from_warehouse_id',
        'to_warehouse_id', 'production_order_id', 'status', 'narration',
        'user_id', 'confirm_user_id', 'confirm_date', 'confirm_time', 'store_id', 'shift_id', 'workcenter_id',
    ];

    protected $dates = ['request_date', 'confirm_date', 'created_at', 'updated_at'];

    public function details()
    {
        return $this->hasMany(MaterialRequestDetail::class, 'master_id');
    }

    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function productionOrder()
    {
        return $this->belongsTo(ProductionOrder::class, 'production_order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function confirmUser()
    {
        return $this->belongsTo(User::class, 'confirm_user_id');
    }

    public function scopeStore($query)
    {
        return $query->where($this->getTable() . '.store_id', Auth::user()->store_id);
    }

    public function workcenter()
    {
        return $this->belongsTo(WorkCenter::class, 'workcenter_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }
}
