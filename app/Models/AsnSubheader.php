<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class AsnSubheader extends Model
{
    use HasFactory,SoftDeletes;
   protected $table = 'asn_subheader';

    protected $fillable = [
        'asn_header_id',
        'vessel_name',
        'voyage',
        'hbl_no',
        'mbl_no',
        'be_no',
        'be_date',
        'container_type_id',
        'container_no',
        'seal', 'store_id', 'user_id',
        'shipping_line', 'pol', 'pod', 'eta'   // (2026-11-21)
    ];

public function details()
{
    return $this->hasMany(AsnSubheaderDetail::class, 'subheader_id');
}
 public function containerType()
    {
        return $this->belongsTo(ContainerMaster::class, 'container_type_id', 'id');
    }
   public function header()
    {
        return $this->belongsTo(AsnHeader::class, 'asn_header_id', 'id');
    }
      
}
