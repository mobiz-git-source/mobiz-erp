<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class JobActivityDocsMaster extends Model
{
   use HasFactory,SoftDeletes; 

  
      protected $table = 'job_activity_docs_master';
    protected $fillable = ['activity_id','store_id','user_id','document_name','mandatory'];

      public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
