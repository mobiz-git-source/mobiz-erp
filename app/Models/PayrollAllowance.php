<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class PayrollAllowance extends Model
{
    protected $table = 'payroll_allowances';
    protected $fillable = [
        'payroll_id', 'salary_detail_id	','allowance_id', 'amount','store_id','user_id',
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
