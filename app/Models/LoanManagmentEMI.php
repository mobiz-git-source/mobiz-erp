<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class LoanManagmentEMI extends Model
{
    protected $table = 'loan_managment_emi';

    protected $fillable = ['loan_id', 'emi_no', 'due_date', 'principal', 'interest', 'total_emi', 'status','store_id','user_id'];
    use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


public function loan() {
    return $this->belongsTo(LoanManagment::class);
}
 public function emiDetails()
    {
        return $this->hasMany(LoanManagementEmiDetail::class, 'loan_management_emi_id');
    }
}
