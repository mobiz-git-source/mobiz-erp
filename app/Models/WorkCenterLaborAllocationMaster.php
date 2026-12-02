<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkCenterLaborAllocationMaster extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'work_center_labor_allocation_master';
    
    protected $fillable = [
        'date',
        'shift_id',
        'work_center_id',
        'total_qty_kg',
        'store_id',
        'user_id',
        'total_machine_hours',
        'supervisor_id',
        'production_manager_id'


    ];

    protected $casts = [
        'date' => 'date',
        'total_qty_kg' => 'decimal:3'
    ];

    // Relationships
    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function workCenter()
    {
        return $this->belongsTo(WorkCenter::class);
    }
     public function payroll()
    {
        return $this->belongsTo(Payroll::class,'supervisor_id');
    }
     public function prodmanager()
    {
        return $this->belongsTo(Payroll::class,'production_manager_id');
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function details()
    {
        return $this->hasMany(WorkCenterLaborAllocationDetail::class, 'master_id');
    }

    // Scopes
    public function scopeStore($query)
    {
        return $query->where('store_id', auth()->user()->store_id);
    }
    public function batchProducts()
{
    return $this->hasMany(BatchProduct::class, 'work_center_id', 'work_center_id')
                ->whereDate('production_date', $this->date);
}
 public function machineAllocations()
    {
        return $this->hasMany(WorkCenterMachineAllocation::class, 'master_id');
    }
}