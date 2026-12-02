<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class ReceiveAsnDetail extends Model
{
    use HasFactory;
      protected $table = 'receive_asn_details';

    protected $fillable = [
        'receive_asn_subheader_id',
        'header_id',
        'subheader_id',
        'asn_subheader_detail_id',
        'item_id',
        'description',
        'qty',
        'coo',
        'currency',
        'price',
        'serial_no',
        'pallet_id',
        'unit_weight',
        'unit_volume',
        'length',
        'width',
        'height',
        'storage_basis',
        'serial_barcode',
        'batch',
        'expiry',
        'receive_qty',
        'excess_flag',
        'damage_remarks',
        'damage_reason',   // (2026-11-18)
        'store_id','user_id',
        'bin_id',
        'package_type_id',
        'gross_weight',
        'warehouse_id',
        'damage_flag',
        'damage_qty',
        'unit'
       
    ];

public function product()
{
    return $this->belongsTo(Product::class, 'item_id');
}




public function subheader()
{
    return $this->belongsTo(ReceiveAsnSubheader::class, 'receive_asn_subheader_id');
}
    
        public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function putawayDetails()
{
    return $this->hasMany(ReceivePutawayDetail::class, 'receive_asn_detail_id');
}

public function header()
{
    return $this->hasOneThrough(
        ReceiveAsnHeader::class,
        ReceiveAsnSubheader::class,
        'id',                     
        'id',                     
        'receive_asn_subheader_id', 
        'receive_asn_header_id'     
    );
}

public function warehouse()
{
    return $this->belongsTo(Warehouse::class, 'warehouse_id');
}

public function bin()
{
    return $this->belongsTo(Warehouse::class, 'bin_id');
}


public function asnSubheaderDetail()
{
    return $this->belongsTo(AsnSubheaderDetail::class, 'asn_subheader_detail_id');
}

public function unitData()
{
    return $this->belongsTo(Unit::class, 'unit', 'id');
}                           
}
