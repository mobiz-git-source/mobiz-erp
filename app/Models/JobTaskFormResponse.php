<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobTaskFormResponse extends Model
{
    protected $table = 'job_task_form_responses';

    protected $fillable = [
        'job_id',
        'job_task_id',
        'job_master_form_id',
        'response_value',
        'store_id',
        'user_id'
    ];

    protected $casts = [
        'response_value' => 'array'
    ];

    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    public function task()
    {
        return $this->belongsTo(JobActivityTask::class, 'job_task_id');
    }

    public function masterForm()
    {
        return $this->belongsTo(JobMasterTaskForm::class, 'job_master_form_id');
    }
}