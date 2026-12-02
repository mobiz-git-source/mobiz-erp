<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class EmployeeOpeningBalance extends Model
{
    protected $table = 'employee_opening_balance';
    protected $fillable = ['id', 'invoice_date','customer_id','invoice_no','balance_amount','narration','store_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
   
    public function employee(){
       
     return $this->hasMany('App\Models\Payroll','id','employee_id');
  }
  public function scopeStore($query)
  {
       return $query->where('store_id',Auth::user()->store_id);
  }
  
   public function scopeemployeeData($query,$employee)
  {
       return $query->where('employee_id',$employee);
  }
}
