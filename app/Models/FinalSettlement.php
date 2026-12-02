<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth; 

class FinalSettlement extends Model
{
    use HasFactory;
      protected $table = 'final_settlement';
    protected $fillable = [
        'employee_id', 'type', 'resign_date','last_working_date','total_amount','store_id','user_id','status','invoice_no'
    ];
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

    public function payroll()
    {
        return $this->belongsTo(Payroll::class ,'employee_id');
    }
    
  public function details()
    {
        return $this->hasMany(FinalSettlementDetail::class);
    }
    public function allowanceMaster()
{
    return $this->belongsTo(AllowanceMaster::class, 'allowance_id');
}
}
