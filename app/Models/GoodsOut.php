<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class GoodsOut extends Model
{
    protected $table = 'goods_out';
    protected $fillable = ['id', 'customer_id','sale_to','employee_id','bill_mode','in_date','in_time','invoice_no','delivery_no','other_charge','discount','total','total_tax','grand_total','receipt','balance','order_type','if_vat','van_id','user_id','store_id','status','cash_card','bank_charge','bank_reference','amount_paid','bill_type','round_off','narration','warehouse_id','discounted_amount','integration_type','payment_channel_id','bank_id','currency_id','exchange_rate','approval_status','approver_id','approved_by','approved_on','approval_remarks','rejection_reason','rejected_on','is_job_invoice'];
    use HasFactory,SoftDeletes;
  protected $casts = [
    'in_date' => 'date:Y-m-d',
    'created_at' => 'datetime',
    'updated_at' => 'datetime',
];
    public static function create_goods_out($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_goods_out($request,$goods_out)
    {
        $request['store_id']=Auth::user()->store_id;
        $goods_out->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
 public function goodsoutdetail()
{
    return $this->hasMany(GoodsOutDetail::class, 'goods_out_id', 'id');
}
   public function detail(){
        return $this->hasMany('App\Models\GoodsOutDetail','goods_out_id')
          ->join('products','products.id','=','goods_out_detail.item_id')
            ->join('units','units.id','=','goods_out_detail.unit')
            ->join('product_type','product_type.id','=','goods_out_detail.product_type')
           ->join('taxes','taxes.id','=','products.tax_id')->select('goods_out_detail.*','units.id as unit_id','units.name as unit','products.*','taxes.percentage','product_type.name as product_type','product_type.id as product_type_id','goods_out_detail.id as detail_id');
         
     }

 public function invoicetype()
{
    return $this->belongsTo(IntegrationType::class, 'integration_type', 'id');
}

     public function customer(){

       return $this->hasMany('App\Models\Customer','id','customer_id');
    }

    // "Sale to Employee" — populated only when sale_to = 'employee'.
    public function employee()
    {
        return $this->belongsTo(Payroll::class, 'employee_id');
    }
    public function scopeStore($query)
    {
         return $query->where('goods_out.store_id',Auth::user()->store_id);
    }
    public function scopePendingSchedule($query)
    {
         return $query->where('so_to_sale',1);
    }
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }

    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
        }
         });

    }
    public function scopePendingPicklist($query)
    {
         return $query->where('pick_list',1);
    }
    public function scopeDriver($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('driver_id', $value);
        }
         });

    }
    
    public function scopeScheduleDate($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('schedule_date', $value);
                            }
                             });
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
 public function picklist(){
     
  return $this->hasMany(PickList::class,'id','pick_list_id');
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
public function collection()
{
    return $this->belongsTo(PaymentCollection::class, 'id','goods_out_id');


}


// In GoodsOut model
public function collectionMaster()
{
    return $this->hasOneThrough(
        PaymentCollectionMaster::class,
        PaymentCollection::class,
        'goods_out_id', // Foreign key on PaymentCollection table
        'id', // Foreign key on PaymentCollectionMaster table
        'id', // Local key on GoodsOut table
        'master_id' // Local key on PaymentCollection table
    );
}
    
public function warehouse(){
        
  return $this->hasMany(Warehouse::class,'id','warehouse_id');
}
public function invoiceOutstanding()
{
    return $this->hasOne(InvoiceOutstanding::class, 'invoice_no', 'invoice_no');
}
  public function salesman()
    {
        return $this->hasOneThrough(
            User::class,                    // Target model (salesman)
            Customer::class,                // Intermediate model
            'id',                           // Foreign key on Customer table
            'id',                           // Foreign key on User table
            'customer_id',                  // Local key on GoodsOut table
            'route_id'                      // Local key on Customer table
        )->whereHas('assignedRoutes', function ($query) {
            // Join through route_assign table
            $query->join('route_assign', 'route_assign.route_id', '=', 'customers.route_id')
                  ->whereColumn('route_assign.user_id', '=', 'users.id')
                  ->whereNull('route_assign.deleted_at');
        });
    }

    /**
     * Alternative simpler relation for salesman.
     * This uses a subquery to get the salesman directly.
     */
    public function salesmanRelation()
    {
        return $this->hasOneThrough(
            User::class,
            Customer::class,
            'id', // Foreign key on customers table
            'id', // Foreign key on users table
            'customer_id', // Local key on goods_out table
            'route_id' // Local key on customers table
        )->join('route_assign', 'customers.route_id', '=', 'route_assign.route_id')
         ->whereColumn('route_assign.user_id', '=', 'users.id')
         ->whereNull('route_assign.deleted_at'); // (2026-11-06) deleted assignments don't count
    }

    /**
     * Or you can use a custom relation with a join query.
     */
    public function salesmanViaJoin()
    {
        return User::select('users.*')
            ->join('route_assign', 'route_assign.user_id', '=', 'users.id')
            ->join('customers', 'customers.route_id', '=', 'route_assign.route_id')
            ->where('customers.id', $this->customer_id)
            // (2026-11-06) the salesman who had the route on this invoice's date
            ->whereRaw("COALESCE(DATE(route_assign.created_at), '1900-01-01') <= ? AND (route_assign.deleted_at IS NULL OR DATE(route_assign.deleted_at) > ?)",
                [optional($this->in_date)->format('Y-m-d') ?? now()->toDateString(), optional($this->in_date)->format('Y-m-d') ?? now()->toDateString()]);
    }

    public function cust()
{
    return $this->belongsTo(Customer::class, 'customer_id');
}
 public function userdata(){
     
     return $this->belongsTo(User::class,'user_id');
  }
 
   public function bank(){
     
     return $this->belongsTo(BankMaster::class,'bank_id');
  }

  // ✅ NEW: the specific user selected as approver when this invoice was
  // sent for approval (COGS exceeded revenue) - only this user can
  // approve or reject it, see GoodsOutController::approveInvoice()/
  // rejectInvoice().
  public function approver(){
     return $this->belongsTo(User::class,'approver_id');
  }

}
