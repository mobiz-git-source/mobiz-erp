<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobTaskChecklist extends Model
{
      use SoftDeletes;
    protected $fillable = [
        'job_id',
        'activity_id',
        'task_id',
        'store_id',
        'user_id',
        'name',
        'sequence',
        'active',
        'validity_required',
        
    ];
}