<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobMasterTaskForm extends Model
{
    protected $table = 'job_master_task_form';

    protected $fillable = [
        'job_id',
        'activity_id',
        'task_id',
        'store_id',
        'user_id',
        'field_name',
        'field_type',
        'options',
        'required',
        'report_id',
        'sequence',
        'active',
        'alert_required',
        'alert_value'
    ];

    protected $casts = [
        'options' => 'array', // Automatically cast JSON to array
        'required' => 'boolean',
        'active' => 'boolean',
    ];

    // Relationships
    public function job()
    {
        return $this->belongsTo(JobMaster::class, 'job_id');
    }

    public function activity()
    {
        return $this->belongsTo(JobActivityMaster::class, 'activity_id');
    }

    public function task()
    {
        return $this->belongsTo(JobMasterActivityTask::class, 'task_id');
    }

    public function report()
    {
        return $this->belongsTo(TaskReport::class, 'report_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}