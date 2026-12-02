<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class ReceiveAsnHeader extends Model
{
     use HasFactory,SoftDeletes;
   protected $table = 'receive_asn__masters';

    protected $fillable = [
        'asn_header_id',
        'customer_id',
        'doc_number',
        'reference_no',
        'job_number',
        'status',
        'store_id','user_id',
         'our_reference',
        'customs_doc_required'
        
    ];

    
   public function customer()
{
    return $this->belongsTo(Customer::class);
}
public function subheaders()
{
    return $this->hasMany(AsnSubheader::class, 'asn_header_id', 'id');
}

        public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

       public function user()
{
    return $this->belongsTo(User::class,'user_id');
}

public function details()
{
    return $this->hasMany(ReceiveAsnDetail::class, );
}


public function receiveSubheaders()
{
    return $this->hasMany(ReceiveAsnSubheader::class, 'receive_asn_header_id', 'id');
}

}
