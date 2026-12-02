<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobTaskReport extends Model
{
    use HasFactory;

    protected $table = 'job_task_reports';

    protected $fillable = [
        'job_id',
        'activity_id',
        'task_id',
        'store_id',
        'user_id',
        'report_id',
        'sequence',
        'active'
    ];

    protected $casts = [
        'active' => 'boolean',
        'sequence' => 'float',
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

  


}