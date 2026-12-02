<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskReport extends Model
{
    use HasFactory;

    protected $table = 'task_reports';

    protected $fillable = [
        'name',
    ];

     public function jobTaskReports()
{
    return $this->hasMany(JobTaskReport::class, 'report_id');
}
}