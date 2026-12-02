<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerDocumentDetail extends Model
{
      protected $table = 'customer_douments_details';
    protected $fillable = ['customer_document_id','no_of_packages', 'volume','volume_unit','gross_weight',
    'gross_weight_unit','consignee','net_weight','net_weight_unit','consignee_address',
    'store_id','user_id',];
    use HasFactory,SoftDeletes;

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
}
}
