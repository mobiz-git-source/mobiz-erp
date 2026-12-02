<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class InvoiceOutstanding extends Model
{
    protected $table = 'invoice_outstanding';
      protected $fillable = [
        'customer_id',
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
        'status',
        'other_reference',
        'branch_id',
        'is_opening',
        'cr','dr',
        'ccd_id',
        'reversal_invoice_no'
    ];

   use HasFactory,SoftDeletes;
    // This was stripping the time component from created_at/updated_at,
    // producing '2026-05-26 00:00:00' instead of the full datetime.
    // Eloquent's default 'Y-m-d H:i:s' format is correct.

      protected $casts = [
    'invoice_date' => 'date:Y-m-d',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];

    /**
     * invoice_date must always be a plain date, never a date+time value -
     * created_at/updated_at already carry the time via their own
     * 'datetime' casts above, so invoice_date doesn't need to. The
     * 'date:Y-m-d' cast above is meant to enforce this on save, but that
     * only helps if the value reaching it is something Carbon can parse
     * cleanly - if the source (goods_out.in_date, or whatever $request/
     * $master carries) is ever a datetime string or a Carbon instance with
     * a non-midnight time, relying on the cast alone isn't reliable across
     * every write path here. Normalizing explicitly at the point of
     * assignment removes that dependency.
     */
    private static function normalizeInvoiceDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d');
    }

    public static function create_master($request,$invoice_type)
    {
      $master_create=new InvoiceOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
      $master_create->invoice_type=$invoice_type;
      if($invoice_type=='payment_voucher'){
        $master_create->amount=-1*$request->total_amount;
        $master_create->paid=0;
        $master_create->van_id=0;
      
      }elseif($invoice_type=='sales'){
        // (2026-11-18) a foreign-currency invoice is owed in AED at its rate (same as its ledger posting)
        $master_create->amount=\App\Services\SalesInvoicePosting::toBase($request, $request->grand_total);
        $master_create->paid=\App\Services\SalesInvoicePosting::toBase($request, $request->receipt ?? 0);
        $master_create->van_id=$request->van_id;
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

    $master_create = new InvoiceOutstanding;
    $master_create->customer_id = $master->customer_id;
    $master_create->master_id = $master->id;
    $master_create->invoice_no = $master->invoice_no;
    $master_create->invoice_date = self::normalizeInvoiceDate($master->in_date);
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

    $master_create = new InvoiceOutstanding;
    $master_create->customer_id = $master->customer_id;
    $master_create->master_id = $master->id;
    $master_create->invoice_no = $master->invoice_no;
    $master_create->invoice_date = self::normalizeInvoiceDate($master->in_date);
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
    $master_create = InvoiceOutstanding::where('master_id', $master->id)
        ->where('invoice_type', $invoice_type)
        ->where('store_id', $master->store_id)
        ->first();

    if ($master_create) {

        $master_create->customer_id = $master->customer_id;
        $master_create->narration = $master->narration ?? null;
        // ✅ FIX: invoice_date was never synced here - create_master()/
        // create_pos_master()/etc. all set it from $master->in_date on
        // creation, but this update path only ever touched customer_id/
        // narration/amount, so editing an invoice's date left the
        // matching invoice_outstanding row stuck on its original date
        // forever (there was even a commented-out earlier attempt at
        // this - "// $master_create->invoice_date=$request->in_date;" -
        // that was apparently abandoned rather than fixed).
        $master_create->invoice_date = self::normalizeInvoiceDate($master->in_date);

        if ($invoice_type == 'payment_voucher') {
            $master_create->amount = $master->total_amount;
            $master_create->paid   = 0;
            $master_create->van_id = 0;
        } elseif ($invoice_type == 'sales') {
            $master_create->amount = \App\Services\SalesInvoicePosting::toBase($master, $master->grand_total);   // (2026-11-18) AED at the invoice's rate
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
      $master_create=new InvoiceOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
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

// REMOVED: create_master_purchase($request, $invoice_type) -- read
// $request->supplier_id and wrote into invoice_outstanding (the CUSTOMER
// table). Confirmed zero callers anywhere in the codebase (2026-08-31) --
// the real write path for supplier purchases is
// SupplierInvoiceOutstanding::create_master_purchase(), used by
// WarehousePurchaseController. This was a leftover, never-adopted
// duplicate on the wrong model.




     public static function create_remit($request,$invoice_type)
    {
      $master_create=new InvoiceOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->remit_invoice_no ?? null;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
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
      $master_create=new InvoiceOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no ?? null;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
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
    
// REMOVED: create_master_purchase_return($request, $invoice_type) -- same
// issue as create_master_purchase() above (read $request->supplier_id,
// wrote into the Customer-side table). Confirmed zero callers -- the real
// write path is SupplierInvoiceOutstanding::create_master_purchase_return(),
// used by WarehousePurchaseReturnController.

      public static function create_credit_note($request,$invoice_type)
    {
      $master_create=new InvoiceOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
      $master_create->invoice_type=$invoice_type;
      $master_create->amount=-1*$request->total_amount;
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
      $master_create=new InvoiceOutstanding;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
      $master_create->invoice_type=$invoice_type;
      $master_create->amount=$request->total_amount;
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
         return $query->where('customer_id',$customer);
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
