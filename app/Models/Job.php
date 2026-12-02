<?php

namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class Job extends Model 
{
    use HasFactory, SoftDeletes; 

    protected $table = 'jobs';

    protected $fillable = [
        'store_id',
        'user_id',
        'quotation_id',
        'quotation_detail_id',
        'customer_id',
        'job_number',
        'job_master_id', 
        'country_id',
        'class_id',
        'trademark_id',
        'assigned_type',
        'assigned_to',
        'status',
        'start_date',
        'end_date',
        'approved_by',
        'approved_at',
        'remarks',
        'total_cost',
        'total_time',
        'created_by',
        'expected_date',
        'party_id'
    ];

    /* ================= RELATIONSHIPS ================= */
    public function jobDetails()
{
    return $this->hasMany(JobDetail::class, 'job_id');
}
    public function activities()
    {
        return $this->hasMany(JobActivity::class, 'job_id');
    }
 public function party()
    {
        return $this->belongsTo(Customer::class, 'party_id');
    }
    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function assignedDepartment()
    {
        return $this->belongsTo(Department::class, 'assigned_to');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /* ================= SCOPES ================= */
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }




public function country()
{
    return $this->belongsTo(Country::class);
}

public function class()
{
    return $this->belongsTo(ClassMaster::class, 'class_id');
}

public function trademark()
{
    return $this->belongsTo(Trademark::class, 'trademark_id');
}

public function jobMaster()
{
    return $this->belongsTo(JobMaster::class, 'job_master_id');
}

 public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
    public function getCalculatedTimeAttribute()
{
    $tasks = collect();

    foreach ($this->activities as $activity) {
        foreach ($activity->tasks as $task) {
            if ($task->start_date) {
                $tasks->push($task);
            }
        }
    }

    if ($tasks->isEmpty()) {
        return '0 Hours';
    }

    // Get the earliest start date from any task (job start time)
    $jobStart = Carbon::parse($tasks->min('start_date'));

    // Check if ALL tasks across ALL activities are completed
    $allTasksCompleted = $tasks->every(function ($task) {
        return $task->status == 'Completed';
    });

    if ($allTasksCompleted) {
        // If all tasks are completed, use the latest end date
        $jobEnd = Carbon::parse($tasks->max('end_date'));
    } else {
        // If ANY task is incomplete (Pending or In Progress), use current time
        $jobEnd = now();
    }

    // Calculate total duration from first task start to job end (either last task end or current time)
    $totalMinutes = $jobStart->c2DiffInMinutes($jobEnd);

    // Convert total minutes to days, hours, minutes
    $days = floor($totalMinutes / (24 * 60));
    $hours = floor(($totalMinutes % (24 * 60)) / 60);
    $minutes = $totalMinutes % 60;

    // Format the output
    $result = [];
    
    if ($days > 0) {
        $result[] = $days . ' D' . ($days > 1 ? '' : '');
    }
    
    if ($hours > 0 || $days > 0) {
        $result[] = $hours . ' H' . ($hours > 1 ? '' : '');
    }
    
    if ($minutes > 0) {
        $result[] = $minutes . ' M' . ($minutes > 1 ? '' : '');
    }

    return empty($result) ? '0 H' : implode(' ', $result);
}

public function getFirstTaskStartDateAttribute()
{
    $tasks = collect();

    foreach ($this->activities as $activity) {
        foreach ($activity->tasks as $task) {
            if ($task->start_date) {
                $tasks->push($task->start_date);
            }
        }
    }

    if ($tasks->isEmpty()) {
        return null;
    }

    return \Carbon\Carbon::parse($tasks->min())->format('Y-m-d');
}

public function getLastTaskEndDateAttribute()
{
    $endDate = $this->activities
        ->flatMap->tasks
        ->pluck('end_date')
        ->filter() // remove null values
        ->max();

    return $endDate 
        ? \Carbon\Carbon::parse($endDate)->format('Y-m-d')
        : null;
}

public function getLastTaskNameAttribute()
{
    $task = $this->tasks()
        ->whereNotNull('job_activity_tasks.assigned_to') // ✅ only assigned tasks
        ->with('jobMasterActivityTask')
        ->orderByDesc('job_activity_tasks.id') // ✅ latest by ID
        ->first();

    if (!$task) {
        return '-';
    }

    // Priority 1: Master Task Name
    if ($task->jobMasterActivityTask && $task->jobMasterActivityTask->name) {
        return $task->jobMasterActivityTask->name;
    }

    // Priority 2: Custom Task Name
    if ($task->task_name) {
        return $task->task_name;
    }

    return '-';
}

// public function getLastTaskNameAttribute()
// {
//     $task = $this->tasks()
//         ->with('jobMasterActivityTask') // IMPORTANT
//         ->orderByDesc('job_activity_tasks.end_date')
//         ->orderByDesc('job_activity_tasks.start_date')
//         ->first();

//     if (!$task) {
//         return '-';
//     }

//     // Priority 1: Master Task Name
//     if ($task->jobMasterActivityTask && $task->jobMasterActivityTask->name) {
//         return $task->jobMasterActivityTask->name;
//     }

//     // Priority 2: Custom Task Name
//     if ($task->task_name) {
//         return $task->task_name;
//     }

//     return '-';
// }


public function tasks()
{
    return $this->hasManyThrough(
        JobActivityTask::class,
        JobActivity::class,
        'job_id', // Foreign key on JobActivity
        'job_activity_id', // Foreign key on JobActivityTask
        'id', // Local key on Job
        'id'  // Local key on JobActivity
    );
}

public function getLatestExpectedEndDateAttribute()
{
    return $this->tasks()
        ->orderByDesc('expected_end_date')
        ->value('expected_end_date');
}

public function getCalculatedTime()
{
    $tasks = collect();

    foreach ($this->activities as $activity) {
        foreach ($activity->tasks as $task) {
            if ($task->start_date) {
                $tasks->push($task);
            }
        }
    }

    if ($tasks->isEmpty()) {
        return '0 Hours';
    }

    // Get the earliest start date from any task (job start time)
    $jobStart = Carbon::parse($tasks->min('start_date'));
    
    // Check if ALL tasks across ALL activities are completed
    $allTasksCompleted = $tasks->every(function ($task) {
        return $task->status == 'Completed';
    });

    if ($allTasksCompleted) {
        // If all tasks are completed, use the latest end date
        // Only consider tasks that have an end date
        $endDates = $tasks->pluck('end_date')->filter();
        
        if ($endDates->isNotEmpty()) {
            $jobEnd = Carbon::parse($endDates->max());
        } else {
            // If no end dates found (unlikely for completed tasks), use current date
            $jobEnd = now();
        }
    } else {
        // If ANY task is incomplete (Pending or In Progress), use current time
        $jobEnd = now();
    }

    // Calculate total duration from first task start to job end
    $totalMinutes = $jobStart->c2DiffInMinutes($jobEnd);

    // Convert total minutes to days, hours, minutes
    $days = floor($totalMinutes / (24 * 60));
    $hours = floor(($totalMinutes % (24 * 60)) / 60);
    $minutes = $totalMinutes % 60;

    // Format the output
    $result = [];
    
    if ($days > 0) {
        $result[] = $days . ' D' . ($days > 1 ? 's' : '');
    }
    
    if ($hours > 0) {
        $result[] = $hours . ' H' . ($hours > 1 ? 's' : '');
    }
    
    if ($minutes > 0 && $days == 0) {
        $result[] = $minutes . ' M' . ($minutes > 1 ? 's' : '');
    }

    return empty($result) ? '0 H' : implode(' ', $result);
}


}
