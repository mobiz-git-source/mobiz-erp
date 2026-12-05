<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class DmsDocuments extends Model
{
    protected $fillable = ['dms_type_id', 'reference_no', 'issue_date', 'expired_date',  'status','store_id','user_id',
        // (2026-12-05) renewal chain, responsible person, own reminder, cost, notes, last alert
        'renewed_from_id', 'renewed_at', 'renewed_by', 'owner_user_id', 'remind_days', 'renewal_cost', 'notes', 'last_alert_days', 'last_alert_at'];

    public function owner() { return $this->belongsTo(User::class, 'owner_user_id'); }
    public function renewedFrom() { return $this->belongsTo(self::class, 'renewed_from_id'); }
    public function renewedBy() { return $this->belongsTo(User::class, 'renewed_by'); }
  
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function files()
{
    return $this->hasMany(DmsDocumentDetail::class, 'dms_document_id');
}


public function scopeActive($query)
{
    return $query->where('status', 'Active');
}

public function type()
{
    return $this->belongsTo(DmsType::class, 'dms_type_id');
}

public function details()
{
    return $this->hasMany(DmsDocumentDetail::class, 'dms_document_id');
}




}
