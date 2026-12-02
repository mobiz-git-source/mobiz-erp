<?php

namespace App\Mobile\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class SalesQuotation extends Model
{
    use \App\Support\HasDiscountInfo;   // (2026-11-20) discount_info in every reply: same rule as the web
    protected $table = 'sales_quotation';
 protected $fillable = [
    'customer_id',
    'bill_mode',
    'in_date',
    'in_time',
    'invoice_no',
    'delivery_no',
    'other_charge',
    'discount_type',
    'discount_percentage',
    'discounted_amount',
    'discount',
    'round_off',
    'total',
    'total_tax',
    'grand_total',
    'receipt',
    'balance',
    'order_type',
    'if_vat',
    'remarks',
    'van_id',
    'user_id',
    'store_id',
    'day_close',
    'day_close_id',
    'so_to_sale',
    'so_reference',
    'driver_id',
    'schedule_date',
    'warehouse_id',
    'integration_type',
    'bill_type',
    'narration',
    'currency_id',
    'reversal_invoice_no',
    'status'
];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
  public static function create_sales_quotation($request)
{
    // Generate quotation number (assuming similar to invoice)
    $quotation_no = ApiInvoiceNumber::ReturnInvoice('sales_quotation', $request->store_id);
    
    // Prepare master data
    $masterData = [
        'customer_id' => $request->customer_id,
        'bill_mode' => $request->bill_mode ?? 'credit',
        'in_date' => Carbon::now()->toDateString(),
        'in_time' => date('H:i:s'),
        'invoice_no' => $quotation_no,
        'delivery_no' => null,
        'other_charge' => $request->other_charge ?? 0,
        'discount_type' => $request->discount_type ?? 'fixed',
        'discount_percentage' => $request->discount_percentage ?? 0,
        'discounted_amount' => $request->discounted_amount ?? 0,
        'discount' => $request->discount ?? 0,
        'round_off' => $request->round_off ?? 0,
        'total' => $request->total ?? 0,
        'total_tax' => $request->total_tax ?? 0,
        'grand_total' => $request->grand_total ?? 0,
        'receipt' => $request->receipt ?? 0,
        'balance' => $request->balance ?? 0,
        'order_type' => $request->order_type ?? 1,
        'if_vat' => $request->if_vat ?? 0,
        'remarks' => $request->remarks,
        'van_id' => $request->van_id ?? 0,
        'user_id' => $request->user_id ?? auth()->id(),
        'store_id' => $request->store_id,
        'day_close' => 0,
        'day_close_id' => 0,
        'so_to_sale' => 0,
        'so_reference' => $request->so_reference,
        'driver_id' => $request->driver_id ?? 0,
        'schedule_date' => $request->schedule_date,
        'warehouse_id' => $request->warehouse_id,
        'integration_type' => $request->integration_type ?? 0,
        'bill_type' => $request->bill_type ?? 'quotation',
        'narration' => $request->narration,
        'currency_id' => $request->currency_id ?? 1,
        'reversal_invoice_no' => $request->reversal_invoice_no,
        'status' => 1 // Active quotation
    ];
    
    // Calculate discount if percentage type
    if(isset($request->discount_type) && $request->discount_type == 'percentage') {
        $discount = ($request->total * $request->discount) / 100;
        $masterData['discount'] = $discount;
        $masterData['discounted_amount'] = $request->total - $discount;
    } else {
        $masterData['discount'] = $request->discount ?? 0;
        $masterData['discounted_amount'] = $request->total - ($request->discount ?? 0);
    }
    
    // Create master quotation
    $master = SalesQuotation::create($masterData);
    $master = SalesQuotation::find($master->id);
    
    // Create quotation details
    if($request->has('item_id') && is_array($request->item_id)) {
        foreach($request->input('item_id') as $key => $val) {
            $qty = $request->input('quantity')[$key] ?? 0;
            $rate = $request->input('rate')[$key] ?? 0;
            $taxable = ($qty * $rate);
            $product_type = $request->input('product_type')[$key] ?? 1;
            
            // Calculate tax if applicable
            if($master->if_vat == 1) {
                $product = Product::find($val);
                $percentage = $product->tax_percentage ?? 0;
                $tax_amount = $taxable * $percentage / 100;
                $tax_amount = round($tax_amount, 2);
                $amount = $taxable + $tax_amount;
            } else {
                $tax_amount = 0;
                $amount = $taxable;
            }
            
            // For free items (type=2), set values to 0
            if($product_type == 2) {
                $rate = 0;
                $taxable = 0;
                $tax_amount = 0;
                $amount = 0;
            }
            
            $detailData = [
                'goods_out_id' => $master->id,
                'item_id' => $val,
                'product_description' => $request->input('product_description')[$key] ?? null,
                'product_type' => $product_type,
                'unit' => $request->input('unit')[$key] ?? 0,
                'convert_qty' => $request->input('convert_qty')[$key] ?? 0,
                'quantity' => $qty,
                'rate' => $rate,
                'prodiscount' => $request->input('prodiscount')[$key] ?? 0,
                'taxable' => $taxable,
                'tax_amt' => $tax_amount,
                'mrp' => $request->input('mrp')[$key] ?? 0,
                'amount' => $amount,
                'van_id' => $request->van_id ?? 0,
                'user_id' => $request->user_id ?? auth()->id(),
                'customer_id' => $request->customer_id,
                'in_date' => Carbon::now()->toDateString(),
                'foc_approval' => $request->input('foc_approval')[$key] ?? 0,
                'goods_out_order_detail_id' => 0,
                'store_id' => $request->store_id,
                'status' => 1
            ];
            
            SalesQuotationDetail::create($detailData);
        }
    }
    
    // Update invoice number sequence
    ApiInvoiceNumber::updateinvoiceNumber('sales_quotation', $request->store_id);
    
    return SalesQuotation::with('detail')->find($master->id);
}
// public function detail()
// {
//     return $this->hasMany(SalesQuotationDetail::class, 'goods_out_id');
// }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail()
{
    return $this->hasMany(SalesQuotationDetail::class, 'goods_out_id', 'id');
}
// public function detail()
// {
//     return $this->hasMany(SalesQuotationDetail::class, 'goods_out_id', 'id')
//         ->join('products', 'products.id', '=', 'sales_quotation_detail.item_id')
//         ->join('units', 'units.id', '=', 'sales_quotation_detail.unit')
//         ->join('product_type', 'product_type.id', '=', 'sales_quotation_detail.product_type')
//         ->leftJoin('taxes', 'taxes.id', '=', 'products.tax_id')
//         ->select(
//             'sales_quotation_detail.*',
//             'units.id as unit_id',
//             'units.name as unit_name', // Changed from 'unit' to avoid conflict
//             'products.name as product_name', // Changed from 'product_name' to avoid conflict
//             'product_type.name as product_type_name',
//             'taxes.percentage as tax_percentage'
//         );
// } 
     public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
    }
    // public function scopeStore($query)
    // {
    //      return $query->where('sales_quotation.store_id',Auth::user()->store_id);
    // }
       public function store(){
        
     return $this->hasMany(Store::class,'id','store_id');
  }
  
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }
    public function warehouse(){
        
      return $this->hasMany(Warehouse::class,'id','warehouse_id');
   }
    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
        }
         });

    }
  
    public function scopeDriver($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('driver_id', $value);
        }
         });

    }
    
   
    //  public function scopeVan($query,$value)
    // {
      
    //       return $query->where(function($query)use ($value) {
    //                         if ($value) {
    //                             $query->where('van_id', $value);
    //                         }
    //                          });
    // }

      public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('in_date', [$from_date, $to_date]);
                           }
                            });
   } 
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
   public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function driver(){
     
    return $this->hasMany(User::class,'id','driver_id');
 }

public function customerDelivery(){
     
  return $this->hasMany(CustomerDelivery::class,'goods_out_id','id',); 
}

public function customers()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}

public function currency()
{
    return $this->belongsTo(Currancy::class, 'currency_id');
}
public function scopeVan($query, $van_id)
{
    if ($van_id && $van_id > 0) {
        return $query->where('van_id', $van_id);
    }
    return $query;
}

public function scopeLast15Days($query)
{
    $date = Carbon::now()->subDays(15)->format('Y-m-d');
    return $query->where('in_date', '>=', $date);
}
public function scopeStore($query, $store_id)
{
    if ($store_id) {
        return $query->where('store_id', $store_id);
    }
    return $query;
}

public function items()
{
    return $this->hasMany(SalesQuotationDetail::class, 'goods_out_id', 'id');
}
}
