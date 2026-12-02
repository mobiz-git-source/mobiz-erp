<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkCenterLaborAllocationDetail extends Model
{
    use HasFactory;

    protected $table = 'work_center_labor_allocation_details';
    
    protected $fillable = [
        'master_id',
        'employee_id',
        'total_qty_kg',
        'is_present'
    ];

    protected $casts = [
        'total_qty_kg' => 'decimal:3',
        'is_present' => 'boolean'
    ];

    // Relationships
    public function master()
    {
        return $this->belongsTo(WorkCenterLaborAllocationMaster::class, 'master_id');
    }

    public function employee()
    {
        return $this->belongsTo(Payroll::class, 'employee_id');
    }
}