<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobMaster extends Model 
{
    use HasFactory,SoftDeletes; 
     
    protected $table = 'job_master';
    protected $fillable = ['store_id','user_id','name','description','active',];

     public function activities()
    {
        return $this->hasMany(JobActivityMaster::class, 'job_id');
    }

      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function groups()
{
    return $this->hasMany(ActivityGroup::class, 'job_id');
}

public function subtasks()
{
    return $this->hasManyThrough(JobTaskSubtask::class, JobMasterActivityTask::class, 'job_id', 'task_id');
}

public function checklists()
{
    return $this->hasManyThrough(JobTaskChecklist::class, JobMasterActivityTask::class, 'job_id', 'task_id');
}

    
}
