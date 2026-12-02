<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkCenterMachineAllocation extends Model
{
    use HasFactory;

    protected $table = 'work_center_machine_allocations';

    protected $fillable = [
        'master_id',
        'machine_id',
        'hours',
        'notes',
        'store_id',
        'user_id'
    ]; 

    // Relationships
    public function master()
    {
        return $this->belongsTo(WorkCenterLaborAllocationMaster::class, 'master_id');
    }

    public function machine()
    {
        return $this->belongsTo(ProductionMachine::class, 'machine_id');
    }
}