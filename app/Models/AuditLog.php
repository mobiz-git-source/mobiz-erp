<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class AuditLog extends Model
{
   use HasFactory, SoftDeletes;
    protected $table = 'audit_log';
     protected $dates = ['deleted_at']; // Optional, but good practice
   
       public static function saveaccount($reference_no, $referece_id, $remarks, $internal_remarks, $program, $in_date = null){
        
            try {  
                $audit_log = new self;
                
                $audit_log->reference_no = $reference_no;
                $audit_log->referece_id = $referece_id;
                $audit_log->remarks=$remarks;
                $audit_log->internal_remarks = $internal_remarks;
                $audit_log->program = $program;
                $audit_log->user_id = Auth::user()->id;
                $audit_log->date = $in_date ?? Carbon::now()->toDateString(); // Format: 'YYYY-MM-DD'
                $audit_log->time = Carbon::now()->toTimeString();  // Format: 'HH:MM:SS'
                $audit_log->store_id=Auth::user()->store_id;
                $audit_log->save();
      } catch (\Exception $e) {
   
    return $e->getMessage();
  }
    }

    public function scopeStore($query)
    {
         return $query->where('audit_log.store_id',Auth::user()->store_id);
    }
    public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}
}
