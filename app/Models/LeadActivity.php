<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeadActivity extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'lead_activities';
     protected $fillable = ['lead_id', 'contact_id', 'activity_type', 'activity_date', 'description', 'follow_up_date', 'created_by','store_id','user_id'];

    public function lead() {
        return $this->belongsTo(Lead::class);
    }

    public function contact() {
        return $this->belongsTo(LeadContact::class);
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
