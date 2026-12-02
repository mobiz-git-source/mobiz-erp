<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SupplierInvoiceOutstanding extends Model
{
    use HasFactory;
      protected $table = 'supplier_outstanding';
     protected $fillable = [
    'supplier_id',
    'old_customer_id',
    'master_id',
    'invoice_no',
    'invoice_date',
    'invoice_type',
    'amount',
    'paid',
    'store_id',
    'van_id',
    'user_id',
    'transaction_status',
    'narration',
    'reference',
    'other_reference',
    'status',
    'branch_id',
    'is_opening',
    'reversal_invoice_no'
];

   use HasFactory,SoftDeletes;
    // REMOVED: protected $dateFormat = 'Y-m-d'
    // This was stripping the time component from created_at/updated_at,
    // producing '2026-05-26 00:00:00' instead of the full datetime.
    // Eloquent's default 'Y-m-d H:i:s' format is correct.
    public static function create_master($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
      if($invoice_type=='payment_voucher'){
        $master_create->amount=-1*$request->total_amount;
        $master_create->paid=0;
        $master_create->van_id=0;
      
      }else{
        $master_create->amount=$request->grand_total;
        $master_create->paid=$request->receipt;
        $master_create->van_id=$request->van_id;
      }
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->narration = $request->narration; 
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }
 public static function create_pos_master_credit($master, $invoice_type)
{
    $total = $master->total;
    $totalTax = $master->total_tax;
    $discount = $master->discount;
    $round_off = $master->round_off;
    $amountInvoice = (float) $master->grand_total;

    $master_create = new SupplierInvoiceOutstanding;
    $master_create->customer_id = $master->customer_id;
    $master_create->master_id = $master->id;
    $master_create->invoice_no = $master->invoice_no;
    $master_create->invoice_date = $master->in_date;
    $master_create->invoice_type = $invoice_type;
    $master_create->amount = $amountInvoice;
    $master_create->paid = 0;
    $master_create->van_id = 0;
    $master_create->store_id = $master->store_id;
    $master_create->user_id = $master->user_id;
    $master_create->narration = $master->narration; // ✅ correct source
    $master_create->reference = '';
    $master_create->transaction_status = 0;
    $master_create->save();
}

  public static function create_pos_master($master, $invoice_type)
{
    $total = $master->total;
    $totalTax = $master->total_tax;
    $discount = $master->discount;
    $round_off = $master->round_off;
    $amountInvoice = (float) $master->grand_total;

    $master_create = new SupplierInvoiceOutstanding;
    $master_create->customer_id = $master->customer_id;
    $master_create->master_id = $master->id;
    $master_create->invoice_no = $master->invoice_no;
    $master_create->invoice_date = $master->in_date;
    $master_create->invoice_type = $invoice_type;
    $master_create->amount = $amountInvoice;
    $master_create->paid = $amountInvoice;
    $master_create->van_id = 0;
    $master_create->store_id = $master->store_id;
    $master_create->user_id = $master->user_id;
    $master_create->narration = $master->narration; 
    $master_create->reference = '';
    $master_create->transaction_status = 0;
    $master_create->save();
}

  public static function update_master($master, $invoice_type)
{
    $master_create = SupplierInvoiceOutstanding::where('master_id', $master->id)
        ->where('invoice_type', $invoice_type)
        ->where('store_id', $master->store_id)
        ->first();

    if ($master_create) {

        $master_create->customer_id = $master->customer_id;
        $master_create->narration = $master->narration ?? null;

        if ($invoice_type == 'payment_voucher') {
            $master_create->amount = $master->total_amount;
            $master_create->paid   = 0;
            $master_create->van_id = 0;
        } else {
            $master_create->amount = $master->grand_total;
        }

        $master_create->transaction_status = 0;
        $master_create->save();
    }
}
  
    // public static function update_master($request,$invoice_type)
    // {
    //   $master_create=InvoiceOutstanding::where('master_id',$request->id)
    //   ->where('invoice_type',$invoice_type)->where('store_id',$request->store_id)->first();
    //   if($master_create){
    //   $master_create->customer_id=$request->customer_id;
    //   $master->narration = $request->narration ?? null;
    //   // $master_create->invoice_date=$request->in_date;
    //   if($invoice_type=='payment_voucher'){
    //     $master_create->amount=$request->total_amount;
    //     $master_create->paid=0;
    //     $master_create->van_id=0;
      
    //   }else{
    //     $master_create->amount=$request->grand_total;
    //   }
    //   $master_create->transaction_status=0;
    //   $master_create->save();
   
    // }
  
    // }

    public static function create_So_return_master($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
      $master_create->amount=-1*$request->grand_total;
      $master_create->paid=-1*$request->receipt;  // FIX: was hardcoded 0; use actual receipt amount
      $master_create->van_id=$request->van_id ?? 0; // FIX: was hardcoded 0; use actual van_id from master
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      // BUG FIX (2026-09-07): was hardcoded '', ignoring the source
      // document's own narration -- should always reflect what the user
      // actually entered, never a blank/null placeholder.
      $master_create->narration=$request->narration ?? '';
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }

public static function create_master_purchase($request, $invoice_type)
{
    $master_create = new SupplierInvoiceOutstanding;
    $master_create->supplier_id = $request->supplier_id;
    $master_create->master_id = $request->id;
    $master_create->invoice_no = $request->invoice_no;
    $master_create->invoice_date = $request->in_date;
    $master_create->invoice_type = $invoice_type;

    // 🔹 Store amount as negative
    $master_create->amount = -abs($request->grand_total);

    // 🔹 Store paid as negative (if any)
    $paidAmount = is_array($request->paid) ? array_sum($request->paid) : ($request->paid ?? 0);
    $master_create->paid = $paidAmount ? -abs($paidAmount) : 0;

    $master_create->van_id = 0;
    $master_create->store_id = $request->store_id ?? Auth::user()->store_id;
    $master_create->user_id = $request->user_id ?? Auth::id();
    $master_create->narration = $request->narration;
    $master_create->reference = $request->ref_no;
    $master_create->transaction_status = 0;
    $master_create->save();

    return $master_create;
}



     public static function create_remit($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->remit_invoice_no ?? null;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
        $master_create->amount=-1*$request->wps_grand_total;
        $master_create->paid=0;
         $master_create->van_id=0;
        // $master_create->warehouse_id=$request->warehouse_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->narration=$request->narration;
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }

     public static function create_leased_labour($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->supplier_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no ?? null;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
        $master_create->amount=-1*$request->grand_total;
        $master_create->paid=0;
         $master_create->van_id=0;
        // $master_create->warehouse_id=$request->warehouse_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->narration=$request->narration;
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }
    
        public static function create_master_purchase_return($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->supplier_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
        $master_create->amount=$request->grand_total;
        $master_create->paid=0;
         $master_create->van_id=0;
        // $master_create->warehouse_id=$request->warehouse_id;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->narration=$request->narration;
      $master_create->reference=$request->ref_no;
      $master_create->transaction_status=0;
      $master_create->save();
    }
      public static function create_credit_note($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
      // BUG FIX (2026-09-29): was -1*total_amount. This table's sign
      // convention (see create_master_purchase(): a normal purchase
      // invoice we owe the supplier for is NEGATIVE; create_master_purchase_
      // return(): a purchase return that reduces what we owe is POSITIVE)
      // plus the store owner's own rule -- "supplier credit note debits
      // supplier", i.e. it REDUCES the payable, same direction as a
      // purchase return -- means this must be POSITIVE. Negating it made a
      // credit note INCREASE the outstanding payable instead of reducing
      // it, the exact same direction bug just fixed on the GL side in
      // CreditNoteSupplierController::update(). (create_debit_note() below
      // is the opposite case -- it INCREASES the payable, so it's now
      // NEGATIVE; the two were swapped in the original code.)
      $master_create->amount=$request->total_amount;
      $master_create->paid=0;
      $master_create->van_id=0;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      // BUG FIX (2026-09-07): was hardcoded '', ignoring the note's own
      // narration entirely.
      $master_create->narration=$request->narration ?? '';
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->other_reference= $request->other_reference ?? '';
      $master_create->branch_id = $request->branch_id;
      $master_create->save();
    }
          public static function create_debit_note($request,$invoice_type)
    {
      $master_create=new SupplierInvoiceOutstanding;
      $master_create->supplier_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=$request->in_date;
      $master_create->invoice_type=$invoice_type;
      // BUG FIX (2026-09-29): was positive. Per this table's sign
      // convention (create_master_purchase(): a normal purchase invoice,
      // which INCREASES what we owe the supplier, is NEGATIVE;
      // create_master_purchase_return(): a reduction is POSITIVE) and the
      // store owner's own rule -- "supplier debit note credits supplier",
      // i.e. it INCREASES the payable, the same direction as an ordinary
      // purchase invoice -- this must be NEGATIVE, not positive. Positive
      // was the correct sign for create_credit_note() (a reduction), not
      // this one; the two were swapped in the original code.
      $master_create->amount=-1*$request->total_amount;
      $master_create->paid=0;
      $master_create->van_id=0;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      // BUG FIX (2026-09-07): was hardcoded '', ignoring the note's own
      // narration entirely.
      $master_create->narration=$request->narration ?? '';
      $master_create->reference='';
      $master_create->other_reference= $request->other_reference ?? '';
      $master_create->transaction_status=0;
      $master_create->branch_id = $request->branch_id;
      $master_create->save();
    }
    
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
 public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function scopeCustomerData($query,$customer)
    {
         return $query->where('supplier_id',$customer);
    }
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 
     public function sales(){
      return $this->hasMany(PaymentCollection::class, 'master_id');

    }
    public function collection(){
       
      return $this->hasMany('App\Models\PaymentCollection','goods_out_id','master_id');
   }
   public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('invoice_date', [$from_date, $to_date]);
                           }
                            });
   } 


   public function payment()
{
    return $this->belongsTo(AccountsPayment::class, 'master_id', 'id');
}

// App\Models\Invoice.php
public function purchase()
{
    return $this->belongsTo(Purchase::class, 'master_id');
}

public function purchaseReturn()
{
    return $this->belongsTo(PurchaseReturn::class, 'master_id');
}
} 

