<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobSubTask extends Model
{
    protected $table = 'job_sub_tasks';
    
    protected $fillable = [
        'job_task_id',
        'description',
        'assigned_to',
        'status',
        'start_date',
        'end_date',
        'remarks',
        'store_id',
        'user_id',
        'job_master_subtask_id',
        'job_id',
        'name'
    ];
    
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime'
    ];
    
    public function task()
    {
        return $this->belongsTo(JobActivityTask::class, 'job_task_id');
    }
    
    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
    
    public function store()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // In JobTaskSubtask model


public function jobActivity()
{
    return $this->hasOneThrough(JobActivity::class, JobMasterActivityTask::class, 'id', 'id', 'task_id', 'job_activity_id');
}

public function masterSubtask()
{
    return $this->belongsTo(JobTaskSubtask::class, 'job_master_subtask_id', 'id');
}
}