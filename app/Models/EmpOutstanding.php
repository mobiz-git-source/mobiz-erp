<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class EmpOutstanding extends Model
{
    protected $table = 'emp_outstanding';
    protected $fillable = [
    'customer_id',
    'master_id',
    'invoice_no',
    'invoice_date',
    'invoice_type',
    'amount',
    'paid',
    'store_id',
    'user_id', 
    'transaction_status',
    'reversal_invoice_no',
    'is_opening'
];

   use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_master($request,$invoice_type)
    {
      $master_create=new EmpOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
      $master_create->amount=$request->grand_total;
      $master_create->paid=$request->receipt;
      $master_create->van_id=$request->van_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->remarks=$request->remarks;
      $master_create->transaction_status=0;
      $master_create->save();
    }

    /**
     * Posts the "invoice" leg of a "Sale to Employee" POS sale to the
     * employee's outstanding ledger (feeds SoaReportEmpController /
     * EmpOpeningListController) — always posted unpaid (paid = 0 by
     * default), same two-row pattern as InvoiceOutstanding::create_pos_master()
     * for a customer sale:
     *   - Cash/Card: PosSalesController::store() posts this row unpaid here,
     *     then a second row (invoice_type = 'Receipt', amount/paid negative,
     *     master_id = the receipt's PaymentCollectionMaster id) nets it to
     *     zero once the collection is processed - see the COLLECTION
     *     PROCESSING block.
     *   - Credit: this method is never called at all - the sale is
     *     recovered via payroll deduction instead and never touches this
     *     ledger.
     *
     * $paidAmount is kept as an optional parameter for any future caller
     * that needs to post an already-part-paid invoice row directly; the
     * current caller always uses the default (0).
     */
    public static function create_pos_master($goodsOut, $invoiceType = 'sales', $paidAmount = 0)
    {
        $master_create = new EmpOutstanding;
        $master_create->customer_id = $goodsOut->employee_id; // column is customer_id but holds the employee id here
        $master_create->master_id = $goodsOut->id;
        $master_create->invoice_no = $goodsOut->invoice_no;
        $master_create->invoice_date = Carbon::parse($goodsOut->in_date)->format('Y-m-d');
        $master_create->invoice_type = $invoiceType;
        $master_create->amount = (float) $goodsOut->grand_total;
        $master_create->paid = (float) $paidAmount;
        $master_create->store_id = $goodsOut->store_id;
        $master_create->user_id = $goodsOut->user_id;
        // Table uses 'remarks', not 'narration' (see create_master() above) —
        // EmpOpeningListController/SoaReportEmpController both read $row->remarks.
        $master_create->remarks = $goodsOut->narration;
        $master_create->transaction_status = 0;
        $master_create->is_opening = 0;
        // 'status' isn't in $fillable but is a real column every existing
        // reader filters on (1 = valid, 0 = cancelled) with no DB default
        // this code path can rely on — set explicitly, same as PosSales_cancel
        // should set it to 0 on cancellation.
        $master_create->status = 1;
        $master_create->save();

        return $master_create;
    }


     public function customer(){
       
       return $this->hasMany('App\Models\PayrollSalary','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }


  public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 
   public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('invoice_date', [$from_date, $to_date]);
                           }
                            });
   } 

    public function employee()
    {
        return $this->belongsTo(Payroll::class, 'customer_id', 'id');
    }
}
