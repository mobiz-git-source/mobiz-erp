<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class LeadSource extends Model
{
    use HasFactory;

      protected $table = 'lead_sources';

    protected $fillable = [
        'source_name',
        'description',
        'store_id','user_id'
    ];

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
