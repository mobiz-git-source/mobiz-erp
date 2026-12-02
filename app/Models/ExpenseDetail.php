<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use DB;
class ExpenseDetail extends Model
{
    protected $table = 'expense_detail';
   protected $fillable = [
        'invoice_no',
        'in_date',
        'in_time',
        'expense_id',
        'vat_amount',
        'total_amount',
        'amount',
        'description',
        'status',
        'day_close',
        'day_close_id',
        'rejected_reason',
        'approved_reason',
        'store_id',
        'van_id',
        'user_id',
        'reversal_invoice_no'
    
    ];
    use HasFactory,SoftDeletes;
    public static function create_expense($request)
    {
         $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_expense($request,$expensemaster)
    {
         $request['store_id']=Auth::user()->store_id;
        $expensemaster->update($request->all());
    }
   
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
      public function scopePending($query)
    {
         return $query->where('status','Pending');
    }
     public function scopeRejected($query)
    {
         return $query->where('status','Rejected');
    }
     public function scopeApproved($query)
    {
         return $query->where('status','Approved');
    }

     public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }
      public function expense(){
       
       return $this->hasMany('App\Models\ExpenseMaster','id','expense_id');
    }
     public function expenses()
    {
        return $this->belongsTo(ExpenseMaster::class ,'expense_id');
    }
    
    //      public function documents(){
       
    //   return $this->hasMany('App\Models\ExpenseDocumentDetail','id','expense_detail_id');
    // }
     public function documents(){
        return $this->hasMany('App\Models\ExpenseDocumentDetail','expense_detail_id')
    ->select('expense_document_detail.*');
         
     }
     public function scopeIntwodateIn($query, $from, $to)
{
    if ($from && $to) {
        return $query->whereBetween(DB::raw("STR_TO_DATE(in_date, '%Y-%m-%d')"), [$from, $to]);
    }
    return $query;
}
     public function scopeVan($query,$value)
     {
       
           return $query->where(function($query)use ($value) {
                             if ($value) {
                                 $query->where('van_id', $value);
                             }
                              });
     }
       public function scopeIntwodate($query,$from_date,$to_date)
    {
         return $query->where(function($query)use ($from_date,$to_date) {
                            if ($from_date && $to_date) {
                              $to_date = date('Y-m-d 23:59:59', strtotime($to_date));
                                $query->whereBetween('in_date', [$from_date, $to_date]);
                            }
                             });
    } 
   public function scopeCancellable($query)
{
    return $query->where('status', 'Approved')
        ->where('day_close', '!=', 1)
        ->whereNull('reversal_invoice_no');
}

// Add scope for cancelled expenses
public function scopeCancelled($query)
{
    return $query->where('status', 'Cancelled');
}

// Add relationship for audit logs
public function auditLogs()
{
    return $this->hasMany('App\Models\AuditLog', 'transaction_id')
        ->where('transaction_type', 'Expense Reversal');
}
    
}
