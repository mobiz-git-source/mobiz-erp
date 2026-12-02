<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobGroup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'job_id',
        'activity_group_id',
        'store_id',
        'user_id'
    ];

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    public function job()
    {
        return $this->belongsTo(JobMaster::class, 'job_id');
    }

    public function activityGroup()
    {
        return $this->belongsTo(ActivityGroup::class, 'activity_group_id');
    }


public function activities()
{
    return $this->hasMany(JobActivityMaster::class, 'group_id');
}
}