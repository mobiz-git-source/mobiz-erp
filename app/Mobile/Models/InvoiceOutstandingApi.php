<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class InvoiceOutstandingApi extends Model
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
      
    ];

   use HasFactory,SoftDeletes;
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
      $master_create=new InvoiceOutstandingApi;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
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

    $master_create = new InvoiceOutstandingApi;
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

    $master_create = new InvoiceOutstandingApi;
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
    $master_create = InvoiceOutstandingApi::where('master_id', $master->id)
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
    //   $master_create=InvoiceOutstandingApi::where('master_id',$request->id)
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
      $master_create=new InvoiceOutstandingApi;
      $master_create->customer_id=$request->customer_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
      $master_create->invoice_type=$invoice_type;
      $master_create->amount=-1*$request->grand_total;
      $master_create->paid=0;
      $master_create->van_id=0;
      $master_create->store_id=$request->store_id;
      $master_create->user_id=$request->user_id;
      $master_create->narration='';
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }

public static function create_master_purchase($request, $invoice_type)
{
    $master_create = new InvoiceOutstandingApi;
    $master_create->customer_id = $request->supplier_id;
    $master_create->master_id = $request->id;
    $master_create->invoice_no = $request->invoice_no;
    $master_create->invoice_date = self::normalizeInvoiceDate($request->in_date);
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
      $master_create=new InvoiceOutstandingApi;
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
      $master_create=new InvoiceOutstandingApi;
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
    
        public static function create_master_purchase_return($request,$invoice_type)
    {
      $master_create=new InvoiceOutstandingApi;
      $master_create->customer_id=$request->supplier_id;
      $master_create->master_id=$request->id;
      $master_create->invoice_no=$request->invoice_no;
      $master_create->invoice_date=self::normalizeInvoiceDate($request->in_date);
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
      $master_create=new InvoiceOutstandingApi;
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
      $master_create->narration='';
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }
          public static function create_debit_note($request,$invoice_type)
    {
      $master_create=new InvoiceOutstandingApi;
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
      $master_create->narration='';
      $master_create->reference='';
      $master_create->transaction_status=0;
      $master_create->save();
    }
    
     public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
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
      return $this->hasMany(PaymentCollectionApi::class, 'master_id');

    }
    public function collection(){
       
      return $this->hasMany('App\Mobile\Models\PaymentCollectionApi','goods_out_id','master_id');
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

// App\Mobile\Models\Invoice.php
public function purchase()
{
    return $this->belongsTo(Purchase::class, 'master_id');
}

public function purchaseReturn()
{
    return $this->belongsTo(PurchaseReturn::class, 'master_id');
}
   

 


}
