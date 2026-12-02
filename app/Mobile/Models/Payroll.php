<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Payroll extends Model
{
    protected $table = 'payroll_master';
    protected $fillable = [
        'name', 'status', 'dob', 'contract_start_date', 'contract_end_date',
        'type', 'blood_group', 'marital_status', 'contact_no', 'email', 'address',
        'nationality', 'department', 'designation', 'photo','store_id','user_id',
        'bank_account_no','wps'
    ];   
     use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function salaryy()
    {
        return $this->hasOne(PayrollSalary::class);
    }
    public function allowances()
    {
        return $this->hasMany(PayrollAllowance::class);
    }
     public function deduction()
    {
        return $this->hasMany(PayrollDeduction::class);
    }

    public function leaves()
    {
        return $this->hasMany(PayrollLeave::class);
    }

    public function documents()
    {
        return $this->hasMany(PayrollDocument::class);
    }

    public function salary()
    {
        return $this->hasMany(PayrollSalary::class);
    }

    public function documentsWithAttachments()
{
    return $this->documents()->with('attachments');
}


public function leaveType()
{
    return $this->belongsTo(LeaveTypeMaster::class, 'leave_type_id');
}

}
