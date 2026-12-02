<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class AsnSubheaderDetail extends Model
{
     use HasFactory,SoftDeletes;
    protected $table = 'asn_subheader_details';

    protected $fillable = [
        'header_id',
        'subheader_id',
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
        'store_id','user_id',
        'package_type_id',
        'gross_weight',
        'unit'
    ];

public function product()
{
    return $this->belongsTo(Product::class, 'item_id');
}
    public function header()
    {
        return $this->belongsTo(AsnHeader::class, 'asn_header_id');
    }

    public function subheader()
    {
        return $this->belongsTo(AsnSubheader::class, 'subheader_id');
    }
    
        public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function package()
{
    return $this->belongsTo(PackageType::class, 'package_type_id');
}

public function receiveDetails()
{
    return $this->hasMany(ReceiveAsnDetail::class, 'asn_subheader_detail_id');
}

public function getRemainingQtyAttribute()
{
    return $this->qty - $this->receiveDetails()->sum('receive_qty');
}
public function unitData()
{
    return $this->belongsTo(Unit::class, 'unit', 'id');
}                           
}
