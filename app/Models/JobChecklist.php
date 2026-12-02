<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobChecklist extends Model
{
    use HasFactory,SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'job_checklists';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'job_id',
        'job_task_id',
        'job_master_checklist_id',
        'store_id',
        'user_id',
        'remarks',
        'valid_until'
    ];

    /**
     * Get the job that owns the checklist.
     */
    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * Get the task that owns the checklist.
     */
    public function task()
    {
        return $this->belongsTo(JobActivityTask::class, 'job_task_id');
    }

    /**
     * Get the master checklist.
     */
    public function masterChecklist()
    {
        return $this->belongsTo(JobTaskChecklist::class, 'job_master_checklist_id');
    }

    /**
     * Get the store that owns the checklist.
     */
    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Get the user who created the checklist.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}