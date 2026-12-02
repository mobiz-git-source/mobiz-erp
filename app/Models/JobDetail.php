<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobDetail extends Model
{
    protected $table = 'job_details';

    protected $fillable = [
        'job_id',
        'quotation_id',
        'job_master_id',
        'country_id',
        'class_id',
        'trademark_id',
        'store_id',
        'user_id',
        'quotation_detail_id'
    ];

    // 🔹 RELATIONSHIPS (optional but recommended)

    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function jobMaster()
    {
        return $this->belongsTo(JobMaster::class, 'job_master_id');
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
        return $this->belongsTo(Trademark::class);
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
