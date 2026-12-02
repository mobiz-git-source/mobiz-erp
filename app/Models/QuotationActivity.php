<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class QuotationActivity extends Model
{
   use HasFactory,SoftDeletes;
    protected $table = 'quotation_activities'; // Correct table
    protected $fillable = [
        'store_id', 'user_id', 'quotation_detail_id',
        'activity_id', 'cost', 'expected_time','amount','status','group_id','currency_id','total_amount','tax','vat_type'
    ];  
 
    public function detail() {
        return $this->belongsTo(QuotationDetail::class, 'quotation_detail_id');
    }

    public function activity() {
        return $this->belongsTo(JobActivityMaster::class, 'activity_id');
    }

    public function scopeStore($query) {
        return $query->where('store_id', Auth::user()->store_id);
    }

     public function jobActivity()
    {
        return $this->belongsTo(JobActivityMaster::class, 'activity_id', 'id');
    }
    protected $dates = ['deleted_at'];
 public function group()
    {
        return $this->belongsTo(ActivityGroup::class, 'group_id');
    }

     public function currency() {
        return $this->belongsTo(Currancy::class,'currency_id');
    }

 public function jobActivities()
    {
        return $this->hasMany(JobActivity::class, 'quotation_activity_id');
    }


}
