<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class AsnHeader extends Model
{
    use HasFactory,SoftDeletes;
   protected $table = 'asn_header_masters';

    protected $fillable = [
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
    
}
