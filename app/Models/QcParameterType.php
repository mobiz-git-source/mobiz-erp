<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class QcParameterType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'qc_parameter_types';

    protected $fillable = [
        'name',
        'store_id',
        'user_id',
    ];

    public function scopeStore($query)
    {
        return $query->where('store_id', Auth::user()->store_id);
    }

    public function parameters()
    {
        return $this->hasMany(QcParameters::class, 'qc_parameter_type_id');
    }

    public function qualityControls()
    {
        return $this->hasMany(QualityControl::class, 'qc_parameter_type_id');
    }
}
