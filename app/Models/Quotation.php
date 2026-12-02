<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Quotation extends Model
{
    use HasFactory,SoftDeletes;

      protected $table = 'quotations';

    protected $fillable = [
        'store_id', 'user_id', 'customer_id', 'valid_until','fast_track',
        'total_cost', 'status','quotation_no','contact_person_id','job_id','revision_remarks','approver_id','customer_status ','rejection_remarks','remarks'
    ];

    public function details() {
        return $this->hasMany(QuotationDetail::class);
    }

    public function customer() {
        return $this->belongsTo(Customer::class);
    }

       public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
        protected $dates = ['deleted_at'];
public function store()
{
    return $this->belongsTo(Store::class);
}

public function contactPerson()
{
    return $this->belongsTo(CustomerContact::class, 'contact_person_id');
}
// In Quotation model
public function jobActivities()
{
    return $this->hasManyThrough(
        JobActivityMaster::class,
        QuotationDetail::class,
        'quotation_id',
        'id',
        'id',
        'job_activity_id' // Adjust based on your actual foreign key
    );
}
public function jobActivity()
{
    return $this->hasManyThrough(
        JobActivityMaster::class,
        QuotationDetail::class,
        'quotation_id',
        'id',
        'id',
        'activity_id' // Adjust based on your actual foreign key
    );
}

public function quotationDetails()
{
    return $this->hasMany(QuotationDetail::class);
}

public function user()
{
    return $this->belongsTo(User::class);
}

protected $casts = [
    'tax' => 'float',
    'amount' => 'float',
    'total_amount' => 'float',
];

public function approver()
{
    return $this->belongsTo(User::class, 'approver_id');
}
public function auditLogs()
{
    return $this->hasMany(QuotationAuditLog::class, 'quotation_id');
}
}
