<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; 
use Illuminate\Support\Facades\Auth;

class JobActivityMaster extends Model
{
   use HasFactory,SoftDeletes; 
     protected $table = 'job_activity_master';
    protected $fillable = ['job_id','store_id','user_id','name','description','cost','expected_days','requires_approval','prerequisites','payment_required','active','group_id','sequence','is_skippable','include_in_quotation'];



      public function documents()
    {
        return $this->hasMany(JobActivityDocsMaster::class, 'activity_id');
    }
      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
       public function product()
    {
        return $this->belongsTo(Product::class, 'name');
    }
    public function tasks()
{
    return $this->hasMany(JobMasterActivityTask::class, 'activity_id');
}
 public function jobMaster()
    {
        return $this->belongsTo(JobMaster::class, 'job_id');
    }
   
  public function job()
    {
        return $this->belongsTo(JobMaster::class, 'job_id');
    }
    public function group()
{
    return $this->belongsTo(ActivityGroup::class, 'group_id');
}

public function tax()
{
    return $this->belongsTo(Tax::class,'tax_id');
}

public function isSkippable()
{
    return $this->is_skippable == 1 || $this->is_skippable == 'Yes';
}

}
