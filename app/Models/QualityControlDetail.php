<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class QualityControlDetail extends Model
{
    use HasFactory , SoftDeletes;

    protected $fillable = [
        'quality_control_id',
        'qc_parameter_id',
        'observed_value',
        'result',
        'remarks'
    ];

    // Relationships
    public function qualityControl()
    {
        return $this->belongsTo(QualityControl::class, 'quality_control_id');
    }

    public function parameter()
    {
        return $this->belongsTo(QcParameters::class, 'qc_parameter_id');
    }
}