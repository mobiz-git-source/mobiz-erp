<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class LoanManagment extends Model
{
    protected $table = 'loan_managment_master';
    protected $fillable = [
        'invoice_no', 'loan_type', 'borrower_lender', 'principal', 'interest',
        'charges_fee', 'total', 'paid', 'outstanding', 'status', 'repayment_term',
        'next_emi', 'start_date', 'end_date', 'repayment_method','store_id','user_id','loan_nature','loan_liability_gl','interest_expense_gl_id','date','narration','insurance_expense_gl_id'
    ];   
     use HasFactory,SoftDeletes;

    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }

   
    // LoanManagment Model
public function chargefees()
{
    return $this->hasMany(LoanManagmentCharge::class,'loan_id');
}

    public function emis() {
        return $this->hasMany(LoanManagmentEMI::class,'loan_id');
    }

    public function employee()
    {
        return $this->belongsTo(Payroll::class, 'borrower_lender'); // adjust foreign key if needed
    }

    // Business Loan → Bank
    public function bank()
    {
        return $this->belongsTo(BankMaster::class, 'borrower_lender'); // adjust foreign key if needed
    }
     public function emiDetails()
    {
        return $this->hasMany(LoanManagementEmiDetail::class, 'loan_id');
    }

public function loanLiabilityAccount()
{
    return $this->belongsTo(AccountHead::class, 'loan_liability_gl');
}
public function interestExpenseAccount()
{
    return $this->belongsTo(AccountHead::class, 'interest_expense_gl_id');
}

public function insurance()
{
    return $this->belongsTo(AccountHead::class, 'insurance_expense_gl_id');
}




// In LoanManagmentCharge model
public function charge()
{
    return $this->belongsTo(Charges::class, 'charge_id');
}

}
