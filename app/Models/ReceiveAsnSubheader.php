<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class ReceiveAsnSubheader extends Model
{
    use HasFactory;
      protected $table = 'receive_asn_subheader';

    protected $fillable = [
        'receive_asn_header_id',
        'asn_subheader_id',
        'asn_header_id',
        'vessel_name',
        'voyage',
        'hbl_no',
        'mbl_no',
        'be_no',
        'be_date',
        'container_type_id',
        'container_no',
        'seal',
        'store_id',
        'user_id'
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
    public function receiveDetails()
{
    return $this->hasMany(ReceiveAsnDetail::class, 'receive_asn_subheader_id');
}
}
