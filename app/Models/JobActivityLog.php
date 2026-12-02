<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobActivityLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'job_activity_log';

    protected $fillable = [
        'store_id',
        'user_id',
        'job_activity_id',
        'status',
        'remarks',
        'logged_by',
        'logged_at'
    ];

    /* ================= RELATIONSHIPS ================= */
    public function activity()
    {
        return $this->belongsTo(JobActivity::class, 'job_activity_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'logged_by');
    }

    /* ================= SCOPES ================= */
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }


    public function department()
{
    return $this->belongsTo(Department::class);
}

public function assignedUser()
{
    return $this->belongsTo(User::class, 'assigned_to');
}

public function documents()
{
    return $this->hasMany(JobActivityDocument::class);
}

public function logs()
{
    return $this->hasMany(JobActivityLog::class);
}

}
