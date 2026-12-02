<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyData extends Model
{
    protected $table = 'monthly_data_target';
    protected $fillable = ['executive_id', 'year', 'month', 'volume', 'amount', 'target_volume', 'target_amount', 'actual_volume', 'actual_amount'];
    use HasFactory;
    public function salesExecutive()
    {
        return $this->belongsTo(User::class, 'executive_id');
    }
}
