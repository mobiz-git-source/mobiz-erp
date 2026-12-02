<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollLeave extends Model
{
    protected $table = 'payroll_leave_detail';
    protected $fillable = [
        'payroll_id', 'leave_type_id', 'date', 'no_of_days', 'from_date', 'to_date', 'status','store_id','user_id','invoice_no'
    ];
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function leaveType()
{
    return $this->belongsTo(LeaveTypeMaster::class, 'leave_type_id');
}
}
