<?php
// app/Models/LoanManagementEmiDetail.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class LoanManagementEmiDetail extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'loan_management_emi_details';

    protected $fillable = [
        'loan_management_emi_id',
        'loan_id',
        'emi_no',
        'due_date',
        'principal',
        'interest',
        'insurance',
        'total_emi',
        'status',
        'store_id',
        'user_id',
        'paid_date',
        'payment_mode',
        'reference_no',
        'remarks',
    ];

    protected $casts = [
        'due_date' => 'date',
        'principal' => 'decimal:3',
        'interest' => 'decimal:3',
        'insurance' => 'decimal:3',
        'total_emi' => 'decimal:3',
    ];

    public function loan()
    {
        return $this->belongsTo(LoanManagment::class, 'loan_id');
    }

    public function emiMaster()
    {
        return $this->belongsTo(LoanManagmentEMI::class, 'loan_management_emi_id');
    }
     public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
}