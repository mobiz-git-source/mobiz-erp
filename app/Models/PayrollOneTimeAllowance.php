<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollOneTimeAllowance extends Model
{
    protected $table = 'payroll_one_time_allowances';
    protected $fillable = [
        'payroll_id', 'allowance_id', 'date','status','store_id','user_id','amount','narration' 
    ];
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class);
    }

    public function allowanceMaster()
{
    return $this->belongsTo(AllowanceMaster::class, 'allowance_id');
}
}
