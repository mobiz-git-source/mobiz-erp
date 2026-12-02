<?php

namespace App\Models;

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
        'nationality', 'department_id', 'designation_id', 'photo','store_id','user_id',
        'bank_account_no','wps','confidential','wps_entity_id','personal_email','personal_contact_no','code','medical_conditions','payment_source','from_date','personal_home_address','emergency_contact_no','salesman_id'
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
      public function onetimeallowances()
    {
        return $this->hasMany(PayrollOneTimeAllowance::class);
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
public function supplier()
{
    return $this->belongsTo(Supplier::class, 'suplier_id');
}

public function leaveType()
{
    return $this->belongsTo(LeaveTypeMaster::class, 'leave_type_id');
}
  public function shifts()
{
    return $this->belongsToMany(ShiftMaster::class, 'emp_shift_link')
        ->withPivot('is_default')
        ->withTimestamps();
}

public function department()
{
    // 'department' in payroll_master is the foreign key
    return $this->belongsTo(Department::class, 'department_id', 'id');
}

public function salesman()
{
    return $this->belongsTo(User::class, 'salesman_id', 'id');
}
public function designation()
{
    // 'designation' in payroll_master is the foreign key
    return $this->belongsTo(Designation::class, 'designation_id', 'id');
}

  public function wpsEntity()
    {
        return $this->belongsTo(WpsEntity::class, 'wps_entity_id');
    }

 public function bankMaster()
    {
        return $this->belongsTo(BankMaster::class, 'payment_source', 'id');
       
    }

    public function remitDetails()
{
    return $this->hasMany(RemitEmployeeDetail::class, 'employee_id');
}

}
