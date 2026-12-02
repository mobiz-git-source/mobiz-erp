<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class OutboundDetail extends Model
{
use HasFactory,SoftDeletes;
    protected $table = 'outbound_details';
    protected $fillable = ['outbound_master_id','item_id','qty','coo','be_number','serial_barcode','batch','expiry','pallet_id','store_id','user_id'];

    public function master()
    {
        return $this->belongsTo(OutboundMaster::class, 'outbound_master_id');
    }
     public function item()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

      // ✅ Computed stock attribute
    public function getStockAttribute()
    {
        return WMSstocktransaction::where('item_id', $this->item_id)
            ->where('store_id', $this->store_id)
            ->when($this->coo, fn($q) => $q->where('coo', $this->coo))
            ->when($this->be_number, fn($q) => $q->where('be_number', $this->be_number))
            ->when($this->serial_barcode, fn($q) => $q->where('serial_barcode', $this->serial_barcode))
            ->when($this->batch, fn($q) => $q->where('batch', $this->batch))
            ->when($this->expiry, fn($q) => $q->where('expiry', $this->expiry))
            ->when($this->pallet_id, fn($q) => $q->where('pallet_id', $this->pallet_id))
            ->selectRaw('COALESCE(SUM(in_qty - out_qty),0) as stock')
            ->value('stock');
    }
}
