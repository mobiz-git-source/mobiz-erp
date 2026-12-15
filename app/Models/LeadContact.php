<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadContact extends Model
{
  use HasFactory,SoftDeletes;
     protected $table = 'lead_contacts';
     protected $fillable = ['lead_id', 'contact_name', 'email', 'phone', 'role','linkedin','store_id','user_id'];

    public function lead() {
        return $this->belongsTo(Lead::class);
    }

     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
