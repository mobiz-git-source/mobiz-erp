<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
use App\Models\AccountTransactions;
use App\Http\Controllers\AccountTransactionController;
use Illuminate\Support\Facades\DB;
class GoodsOutReturn extends Model
{ 
    protected $table = 'goods_out_return';
  protected $fillable = [
        'id', 'customer_id', 'bill_mode', 'in_date', 'in_time', 
        'invoice_no', 'delivery_no', 'other_charge', 'discount', 
        'round_off', 'total', 'total_tax', 'grand_total', 'receipt', 
        'balance', 'order_type', 'if_vat', 'van_id', 'user_id', 
        'store_id', 'status', 'discount_amount', 'discount_type'
    ];    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public static function create_van_sales_return($request)
    {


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
    public function detail(){
        return $this->hasMany('App\Models\GoodsOutReturnDetail','goods_out_id')
          ->join('products','products.id','=','goods_out_return_detail.item_id')
          ->join('units','units.id','=','goods_out_return_detail.unit')
          // ✅ FIX: was an unscoped INNER JOIN on return_type.id alone - since
          // return_type ids are unique per row but NOT unique per store
          // (each store defines its own Normal/Damage/Expired rows), a
          // product_type id that belongs to a DIFFERENT store than this
          // return's own store_id was still matching and silently
          // displaying that other store's label (e.g. id=1 is store 10's
          // "Damage", but was showing as "Damage" on a store-9 return with
          // product_type=1 - see goods_out_return_detail.id 30567). Scoping
          // the join to this row's own store_id means a cross-store/invalid
          // id no longer matches at all; switched to a LEFT JOIN (not
          // inner) so the line itself still shows instead of silently
          // disappearing from the return - only its type label goes blank/
          // flagged, which is what should happen so it's actually visible
          // and fixable instead of hidden.
          ->leftJoin('return_type', function ($join) {
              $join->on('return_type.id', '=', 'goods_out_return_detail.product_type')
                   ->on('return_type.store_id', '=', 'goods_out_return_detail.store_id');
          })
           ->join('taxes','taxes.id','=','products.tax_id')
           ->select(
               'goods_out_return_detail.*',
               'products.*',
               'units.name as unit',
               'taxes.percentage',
               DB::raw("COALESCE(return_type.name, 'Invalid Type') as product_type"),
               'goods_out_return_detail.unit as unit_id',
               'goods_out_return_detail.product_type as product_type_id'
           );

     }
     
    // (2026-12-07) same names as SOReturn's, for the van sale report (web and van returns side by side)
    public function soreturndetail(){
        return $this->hasMany(GoodsOutReturnDetail::class, 'goods_out_id');
    }
    public function cust()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
      public function collection(){
       
       return $this->hasMany('App\Models\PaymentCollection','goods_out_id');
    }
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('goods_out_return.store_id',Auth::user()->store_id);
    }
    
     public function scopeCustomerData($query,$customer)
    {
         return $query->where('customer_id',$customer);
    }
    public function scopeVan($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('van_id', $value);
                            }
                             });
    }

   // In your GoodsOutReturn model, check if you have this scope:
public function scopeIntwodate($query, $from_date, $to_date)
{
    if ($from_date && $to_date) {
        // This should filter records between the dates
        return $query->whereDate('in_date', '>=', $from_date)
                     ->whereDate('in_date', '<=', $to_date);
    }
    return $query;
}
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
  
  public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
 
}
