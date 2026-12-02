<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UnitsDetail extends Model
{
    use SoftDeletes;

    protected $table='units_detail';

    protected $fillable=[
        'units_id',
        'document',
        'doc_type',
        'doc_number',
        'doc_issue_date',
        'doc_expiry_date',
        'store_id',
        'user_id'
    ];

    public function unit()
    {
        return $this->belongsTo(Units::class,'units_id');
    }
       public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id);
    }
}