<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FactoryOverheadMonthly extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'factory_overhead_monthly';

    protected $fillable = [
        'overhead_id',
        'store_id',
        'year',
        'month',
        'amount'
    ];

    // Relationship
    public function overhead()
    {
        return $this->belongsTo(FactoryOverhead::class, 'overhead_id');
    }
}
