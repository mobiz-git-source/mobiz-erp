<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class EmployeeMapping extends Model
{
    protected $table = 'employee_mappings';
    use HasFactory,SoftDeletes;
    protected $fillable = [
        'employee_id',
        'machine_master_id',
        'machine_employee_id',
        'store_id',
    ];

    public function employee()
{
    return $this->belongsTo(Payroll::class,'employee_id');
}

public function machine()
{
    return $this->belongsTo(MachineMaster::class, 'machine_master_id');
}
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}
