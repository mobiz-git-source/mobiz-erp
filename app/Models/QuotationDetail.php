<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class QuotationDetail extends Model
{
   use HasFactory,SoftDeletes;

    protected $table = 'quotation_details'; // Correct table
    protected $fillable = [
        'store_id', 'user_id', 'quotation_id', 'job_id',
        'country_id', 'class_id', 'status','class_description','trademark_id','currency_id'
    ];

    public function quotation() {
        return $this->belongsTo(Quotation::class);
    }

    public function activities() {
        return $this->hasMany(QuotationActivity::class, 'quotation_detail_id');
    }

    // public function job() {
    //     return $this->belongsTo(JobMaster::class);
    // }

     public function country() {
        return $this->belongsTo(Country::class);
    }
       public function currency() {
        return $this->belongsTo(Currancy::class,'currency_id');
    }

     public function class() {
        return $this->belongsTo(ClassMaster::class);
    }

    public function scopeStore($query) {
        return $query->where('store_id', Auth::user()->store_id);
    }
    public function trademark()
{
    return $this->belongsTo(Trademark::class,'trademark_id');
}

  public function job()
    {
        return $this->belongsTo(JobMaster::class, 'job_id');
    }
  

// public function quotationActivities()
// {
//     return $this->hasMany(QuotationActivity::class);
// }

public function quotationActivities()
    {
        return $this->hasMany(QuotationActivity::class, 'quotation_detail_id');
    }
}
