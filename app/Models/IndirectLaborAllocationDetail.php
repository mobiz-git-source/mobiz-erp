<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndirectLaborAllocationDetail extends Model
{
    protected $table = 'indirect_labor_allocation_details';
    protected $fillable = ['master_id', 'employee_id', 'production_units', 'is_present'];

    public function master()
    {
        return $this->belongsTo(IndirectLaborAllocationMaster::class, 'master_id');
    }

    public function employee()
    {
        return $this->belongsTo(Payroll::class, 'employee_id');
    }
}