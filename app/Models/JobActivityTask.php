<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;



class JobActivityTask extends Model
{
    use HasFactory,SoftDeletes;
        protected $table = 'job_activity_tasks';

    protected $fillable = [
        'job_activity_id',
        'job_master_activity_task_id',
        'task_name',
        'status',
        'start_date',
        'end_date',
        'sequence',
        'assigned_to',
         'store_id',
        'user_id',
        'expected_end_date',
        'skip_used'
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime'
    ];

     public function job()
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function jobActivity()
    {
        return $this->belongsTo(JobActivity::class, 'job_activity_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function jobMasterActivityTask()
    {
        return $this->belongsTo(JobMasterActivityTask::class, 'job_master_activity_task_id');
    }
      public function getStartDateDubaiAttribute()
    {
        if (!$this->start_date) return '';
        return Carbon::parse($this->start_date)
            ->setTimezone('Asia/Dubai')
            ->format('Y-m-d\TH:i');
    }

    // Accessor for Dubai start date (for display)
    public function getStartDateDisplayAttribute()
    {
        if (!$this->start_date) return 'Not Started';
        return Carbon::parse($this->start_date)
            ->setTimezone('Asia/Dubai')
            ->format('Y-m-d H:i');
    }

    // Accessor for Dubai end date (for datetime-local input)
    public function getEndDateDubaiAttribute()
    {
        if (!$this->end_date) return '';
        return Carbon::parse($this->end_date)
            ->setTimezone('Asia/Dubai')
            ->format('Y-m-d\TH:i');
    }

    // Accessor for Dubai end date (for display)
    public function getEndDateDisplayAttribute()
    {
        if (!$this->end_date) return 'Not Completed';
        return Carbon::parse($this->end_date)
            ->setTimezone('Asia/Dubai')
            ->format('Y-m-d H:i');
    }


    // app/Models/JobTask.php
public function subTasks()
{
    return $this->hasMany(JobSubTask::class, 'job_task_id');
}
public function checklists()
{
    return $this->hasMany(JobChecklist::class, 'job_task_id');
}

public function masterTask()
{
    return $this->belongsTo(JobMasterActivityTask::class, 'job_master_activity_task_id');
}
public function activity()
{
    return $this->belongsTo(JobActivity::class, 'job_activity_id');
}

}
