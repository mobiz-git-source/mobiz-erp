<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobTaskSubtask extends Model
{
      use SoftDeletes;
    protected $fillable = [
        'job_id',
        'activity_id',
        'task_id',
        'store_id',
        'user_id',
        'name',
        'sequence',
        'active'
    ];

    // In JobTaskSubtask model
public function task()
{
    return $this->belongsTo(JobActivityMaster::class, 'task_id');
}

public function jobActivity()
{
    return $this->hasOneThrough(JobActivity::class, JobActivityMaster::class, 'id', 'id', 'task_id', 'job_activity_id');
}
}