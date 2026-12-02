<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PayrollMasterHistory extends Model
{
    protected $table = 'payroll_master_history';
    protected $fillable = [
        'effective_date', 'employee_id	','status', 'store_id','user_id'
    ];
    use HasFactory;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

}
