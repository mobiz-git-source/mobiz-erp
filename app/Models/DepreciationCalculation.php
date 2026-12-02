<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class DepreciationCalculation extends Model
{
    use HasFactory;
    protected $table = 'depreciation_calculations';
    protected $fillable = [
        'month',
        'year',
        'net_total',
        'store_id',
        'user_id',
        'in_date',
        'invoice_no',
        'narration',
        'status'
        ];
    use HasFactory,SoftDeletes;
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function details()
    {
        return $this->hasMany(DepreciationCalculationDetail::class,'depreceation_calculation_id');
    }
}
