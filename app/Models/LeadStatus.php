<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class LeadStatus extends Model
{
    use HasFactory;
      protected $table = 'lead_status';

    protected $fillable = [
        'status_name',
        'description',
        'update_mode',
    ];

    //  public function scopeStore($query)
    // {
    //      return $query->where('store_id',Auth::user()->store_id);
    // }
}
