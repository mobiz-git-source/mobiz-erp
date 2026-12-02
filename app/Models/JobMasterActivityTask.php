<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobMasterActivityTask extends Model
{
    use HasFactory, SoftDeletes; 

    protected $table = 'job_master_activity_tasks';

    protected $fillable = [
        'activity_id',
        'store_id',
        'user_id',
        'task_name',
        'sequence',
        'active',
        'is_skippable',
        'allow_without_complete',
        'department_id'
    ];

    /**
     * Each task belongs to an activity
     */
    public function activity()
    {
        return $this->belongsTo(JobActivityMaster::class, 'activity_id');
    }

    /**
     * Scope for current store
     */
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }
   

    public function jobActivityTasks()
    {
        return $this->hasMany(JobActivityTask::class, 'job_master_activity_task_id');
    }
    public function jobActivityMaster(): BelongsTo
    {
        return $this->belongsTo(JobActivityMaster::class, 'activity_id');
    }
    
    public function jobMaster()
    {
        return $this->hasOneThrough(
            JobMaster::class,
            JobActivityMaster::class,
            'id', // Foreign key on JobActivityMaster table
            'id', // Foreign key on JobMaster table
            'activity_id', // Local key on JobMasterActivityTask table
            'job_id' // Local key on JobActivityMaster table
        );
    }
      public function activityMaster(): BelongsTo
    {
        return $this->belongsTo(JobActivityMaster::class, 'activity_id');
    }

    public function subtasks()
{
    return $this->hasMany(JobTaskSubtask::class, 'task_id');
}

public function checklists()
{
    return $this->hasMany(JobTaskChecklist::class, 'task_id');
}

 public function taskForms()
    {
        return $this->hasMany(JobMasterTaskForm::class, 'task_id');
    }

    public function reports()
    {
        return $this->hasMany(JobTaskReport::class, 'task_id');
    }

    public function department()
{
    return $this->belongsTo(Department::class, 'department_id');
}

}
