<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActivityGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'activity_groups';

    protected $fillable = [
        'name', 
        'store_id', 
        'user_id'
    ];

    // Global scope for store
    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    // Relationship with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relationship with Quotation Activities
    public function quotationActivities()
    {
        return $this->hasMany(QuotationActivity::class, 'group_id');
    }

    // Get count of activities with In Progress tasks
    public function getInProgressActivityCountAttribute()
    {
        // Get all quotation activities for this group
        $quotationActivityIds = $this->quotationActivities()->pluck('id');
        
        // Get all job activities that have quotation_activity_id in this group
        $jobActivityIds = JobActivity::whereIn('quotation_activity_id', $quotationActivityIds)
            ->pluck('id');
        
        // Count distinct job activities that have at least one task with status 'In Progress'
        return JobActivityTask::whereIn('job_activity_id', $jobActivityIds)
            ->where('status', 'In Progress')
            ->distinct('job_activity_id')
            ->count('job_activity_id');
    }

    // Alternative: Get detailed count with activities and their task counts
    public function getActivityTaskProgressAttribute()
    {
        $quotationActivityIds = $this->quotationActivities()->pluck('id');
        
        $jobActivities = JobActivity::whereIn('quotation_activity_id', $quotationActivityIds)
            ->with(['tasks' => function($query) {
                $query->where('status', 'In Progress');
            }])
            ->get();
        
        $result = [];
        foreach ($jobActivities as $jobActivity) {
            $inProgressTasks = $jobActivity->tasks->count();
            if ($inProgressTasks > 0) {
                $result[] = [
                    'activity_id' => $jobActivity->id,
                    'activity_name' => $jobActivity->name ?? 'Activity #' . $jobActivity->id,
                    'in_progress_tasks' => $inProgressTasks,
                    'total_tasks' => $jobActivity->tasks()->count(),
                ];
            }
        }
        
        return $result;
    }

    // Automatically set user_id and store_id before creating
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (Auth::check()) {
                $model->user_id = Auth::id();
                $model->store_id = Auth::user()->store_id;
            }
        });
    }
}