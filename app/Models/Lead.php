<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'leads';
     protected $fillable = ['name', 'source_id', 'status_id', 'assigned_to', 'potential_value','store_id','user_id','lead_owner','brands','class','country_jurisdiction','type_of_service','lead_type',
        // (2026-12-15) prospect profile (SQL 98)
        'category','company_size','presence','need','budget_signal','qualify_reason','ask_for','instagram',
        'website'];   // (2026-12-16) SQL 103

    public function source() {
        return $this->belongsTo(LeadSource::class);
    }

    public function status() {
        return $this->belongsTo(LeadStatus::class);
    }

    public function contacts() {
        return $this->hasMany(LeadContact::class);
    }

    public function activities() {
        return $this->hasMany(LeadActivity::class);
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function assignedUser()
{
    return $this->belongsTo(User::class, 'assigned_to');
}
    public function leadowner()
{
    return $this->belongsTo(User::class, 'lead_owner');
}

public function latestActivity()
{
    return $this->hasOne(LeadActivity::class)->latestOfMany();
}

}
