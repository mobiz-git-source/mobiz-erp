<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use DB;
class GoodsOutOrder extends Model
{
    protected $table = 'goods_out_order';
    protected $fillable = ['id', 'customer_id','bill_mode','in_date','in_time','invoice_no','delivery_no','other_charge','discount','round_off','total','total_tax','grand_total','receipt','balance','order_type','if_vat','van_id','user_id','store_id','scheduled_date','status','driver_id','schedule_date'];
    use HasFactory,SoftDeletes;
     protected $casts = [
    'in_date' => 'date:Y-m-d',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];

  public static function create_van_sales_order($request)
{
    $request['in_date'] = Carbon::now()->toDateString();
    $request['in_time'] = date('H:i:s');

    $invoice_no = InvoiceNumber::nextInvoiceNumber('sales_order', $request->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
    $request['invoice_no'] = $invoice_no;
    $request['status'] = 1;

    // ── Discount: accept the new select (1 = percentage, 0 = amount) ──
    // Legacy callers may still send the string 'percentage'/'amount' —
    // handle both so nothing already in production breaks.
    $discountTypeRaw = $request->discount_type;
    $isPercentage = ($discountTypeRaw == 1 || $discountTypeRaw === 'percentage');

    $total = (float) $request->total;
    $rawDiscount = (float) $request->discount;

    $discount = $isPercentage
        ? ($total * $rawDiscount) / 100
        : $rawDiscount;

    $request['discount'] = $discount;
    $request['discounted_amount'] = $total - $discount;

    $customer = Customer::find($request->customer_id);
    $request['bill_mode'] = $customer->payment_terms ?? null;
    $request['delivery_note_create'] = 0;
    $request['delivery_note'] = null;
    $request['driver_id'] = null;
    $request['schedule_date'] = null;
    $request['deliverd'] = 0;
    $request['delivery_loading'] = 0;

    // ── Van is optional: default to 0 when not selected ──
    if (empty($request->van_id)) {
        $request['van_id'] = 0;
    }

    $master = self::create($request->all());
    $master = self::find($master->id);

    $itemIds       = $request->input('item_id', []);
    $quantities    = $request->input('quantity', []);
    $mrps          = $request->input('mrp', []);
    $units         = $request->input('unit', []);
    $productTypes  = $request->input('product_type', []);
    $descriptions  = $request->input('description', []);

    foreach ($itemIds as $key => $val) {

        // Skip rows the user left empty (starter row, cleared row, etc.)
        if (empty($val)) {
            continue;
        }

        $qty = $quantities[$key] ?? null;

        // Skip rows with no quantity — these would throw the
        // "Column 'quantity' cannot be null" SQL error.
        if ($qty === null || $qty === '') {
            continue;
        }

        $qty    = (float) $qty;
        $mrp    = (float) ($mrps[$key] ?? 0);
        $type   = $productTypes[$key] ?? null;
        $taxable = $qty * $mrp;

        if ($master->if_vat == 1) {
            $product    = Product::find($val);
            $percentage = $product->tax_percentage ?? 0;
            $tax_amount = round($taxable * $percentage / 100, 2);
            $payble     = $taxable + $tax_amount;
        } else {
            $taxable    = 0;
            $tax_amount = 0;
            $payble     = $qty * $mrp;
        }

        $detail = new GoodsOutOrderDetail;
        $detail->goods_out_id  = $master->id;
        $detail->item_id       = $val;
        $detail->unit          = $units[$key] ?? null;
        $detail->quantity      = $qty;               // ← never null now
        $detail->product_type  = $type;

        if ($type == 2) {
            $detail->mrp      = 0;
            $detail->taxable  = 0;
            $detail->tax_amt  = 0;
            $detail->amount   = 0;
        } else {
            $detail->mrp      = $mrp;
            $detail->taxable  = $taxable;
            $detail->tax_amt  = $tax_amount;
            $detail->amount   = $payble;
        }

        $detail->convert_qty = 0;
        $detail->van_id      = $request->van_id;
        $detail->user_id     = $request->user_id;
        $detail->customer_id = $request->customer_id;
        $detail->in_date     = Carbon::now()->toDateString();
        $detail->store_id    = $request->store_id;
        $detail->status      = 1;
        $detail->description = $descriptions[$key] ?? null;
        $detail->save();
    }

    // (2026-11-18) number already claimed by nextInvoiceNumber() above

    return self::find($master->id);
}
    public static function update_goods_out($request,$goods_out)
    {
        $request['store_id']=Auth::user()->store_id;
        $goods_out->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('goods_out_order.status',1)->orderBy('id', 'asc');
    }
    // public function detail(){
    //     return $this->hasMany('App\Models\GoodsOutOrderDetail','goods_out_id')
    //       ->join('products','products.id','=','goods_out_order_detail.item_id')
    //       ->join('units','units.id','=','goods_out_order_detail.unit')
    //       ->join('product_type','product_type.id','=','goods_out_order_detail.product_type')
    //        ->join('taxes','taxes.id','=','products.tax_id')->select('goods_out_order_detail.*','goods_out_order_detail.id as detail_id','products.*','units.name as unit','taxes.percentage','product_type.name as product_type','units.id as unit_id','goods_out_order_detail.product_type as product_type_id');
         
    //  }
    public function viewdetail()
    {
        return $this->hasMany('App\Models\GoodsOutOrderDetail', 'goods_out_id')
            ->join('products', 'products.id', '=', 'goods_out_order_detail.item_id')
            ->join('units', 'units.id', '=', 'goods_out_order_detail.unit')
            ->join('product_type', 'product_type.id', '=', 'goods_out_order_detail.product_type')
            ->join('taxes', 'taxes.id', '=', 'products.tax_id')
            ->select(
                'goods_out_order_detail.*',
                'goods_out_order_detail.id as detail_id',
                'products.*',
                'units.name as unit',
                'products.id as product_id',
                'taxes.percentage',
                'product_type.name as product_type',
                'units.id as unit_id',
                'goods_out_order_detail.description as itemDescription',
                'goods_out_order_detail.product_type as product_type_id'
            );
    }

    public function detail()
{
    return $this->hasMany('App\Models\GoodsOutOrderDetail', 'goods_out_id')
        ->join('products', 'products.id', '=', 'goods_out_order_detail.item_id')
        ->join('units', 'units.id', '=', 'goods_out_order_detail.unit')
        ->join('product_type', 'product_type.id', '=', 'goods_out_order_detail.product_type')
        ->join('taxes', 'taxes.id', '=', 'products.tax_id')
        // ->whereRaw('ROUND(goods_out_order_detail.quantity, 2) > ROUND(goods_out_order_detail.approved_quantity, 2)')
        // ->whereRaw('ROUND(goods_out_order_detail.quantity, 2) != ROUND(goods_out_order_detail.approved_quantity, 2)')
        ->select(
            'goods_out_order_detail.*',
            'goods_out_order_detail.id as detail_id',
            'products.*',
            'units.name as unit',
            'products.id as product_id',
            'taxes.percentage',
            'product_type.name as product_type',
            'units.id as unit_id',
            'goods_out_order_detail.description as itemDescription',
            'goods_out_order_detail.product_type as product_type_id'
        )
        ->orderBy('products.name', 'ASC'); // Order by product name in ascending order
}
public function details()
{
    return $this->hasMany('App\Models\GoodsOutOrderDetail', 'goods_out_id')
        ->join('pick_list_detail', 'pick_list_detail.so_detail_id', '=', 'goods_out_order_detail.id')
        ->join('pick_list', 'pick_list.id', '=', 'pick_list_detail.goods_out_id')
        ->join('products', 'products.id', '=', 'goods_out_order_detail.item_id')
        ->join('units', 'units.id', '=', 'goods_out_order_detail.unit')
        ->join('product_type', 'product_type.id', '=', 'goods_out_order_detail.product_type')
        ->join('taxes', 'taxes.id', '=', 'products.tax_id')
        ->where('pick_list_detail.status',1)
      
        ->select(
            'goods_out_order_detail.*',
            'goods_out_order_detail.id as detail_id',
            'products.*',
            'units.name as unit',
            'taxes.percentage',
            'products.id as product_id',
            'product_type.name as product_type',
            'units.id as unit_id',
            'goods_out_order_detail.description as itemDescription',
            'goods_out_order_detail.product_type as product_type_id',
            'pick_list.invoice_no as picklistNo',
            'pick_list.id as picklistID'
        )->orderBy('products.name');
}
     public function goodsOutOrderDetails()
     {
         return $this->hasMany(GoodsOutOrderDetail::class, 'goods_out_id', 'id');
     }
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
     public function customerr()
    {
        return $this->belongsTo(Customer::class,'customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('goods_out_order.store_id',Auth::user()->store_id);
    }
    public function scopeOrderStore($query)
    {
         return $query->where('goods_out_order.store_id',Auth::user()->store_id);
    }
    public function scopePending($query)
    {
         return $query->where('convert_to_picklist',0);
    }
    public function pickListDetails()
{
    return $this->hasMany(PickListDetail::class, 'so_id');
}
public function getOrderStatusAttribute()
{
    $dn = DB::table('delivery_note')
        ->where('so_id', $this->id)
        ->where('store_id', $this->store_id)
        ->where('status', 1)
        ->first();

    $pl = DB::table('pick_list_detail')
        ->where('so_id', $this->id)
        ->where('store_id', $this->store_id)
        ->where('status', 1)
        ->first();

    if ($this->status == 0) {
        return 'Cancelled';
    } elseif ($dn && $dn->deliverd == 1) {
        return 'Delivered';
    } elseif ($dn && $dn->convert_to_sale == 1) {
        return 'Invoiced';
    } elseif ($pl && $pl->status == 1) {
        return 'Picking in Progress';
    } else {
        return 'Pending';
    }
}
     public function scopeCustomerData($query,$customer)
    {
        //  return $query->where('customer_id',$customer);
         return $query->where(function($query)use ($customer) {
          if ($customer) {
              $query->where('goods_out_order.customer_id', $customer);
          }
           });
    }
   public function scopeVan($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('goods_out_order.van_id', $value);
                            }
                             });
    }
    public function scopeUser($query,$value)
    {
      // return $query->where('user_id',$value);
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('goods_out_order.user_id', $value);
                            }
                             });
    }
      public function scopeIntwodate($query,$from_date,$to_date)
   {
        return $query->where(function($query)use ($from_date,$to_date) {
                           if ($from_date && $to_date) {
                               $query->whereBetween('goods_out_order.in_date', [$from_date, $to_date]);
                           }
                            });
   } 

    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  public function picklist(){
        
    return $this->hasMany(PickList::class,'id','pick_list_id')->select(['id','invoice_no']);
 }
//    public function store(){
        
//      return $this->hasMany(Store::class,'id','store_id');
//   }

  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function scopeWithUser($query,$value)
  {
    return $query->where(function($query)use ($value) {
      if ($value) {
          $query->where('user_id', $value);
      }
       });

  }
  public function scopeWithDriver($query,$value)
  {
    return $query->where(function($query)use ($value) {
      if ($value) {
          $query->where('driver_id', $value);
      }
       });

  }
  public function driver(){
     
    return $this->hasMany(User::class,'id','driver_id');
 }
 public function deliverynote(){
     
    return $this->hasMany(DeliveryNote::class, 'so_id', 'id');
 }
 public function customerDelivery(){
     
    return $this->hasMany(CustomerDelivery::class,'goods_out_id','id',);
  }
}
