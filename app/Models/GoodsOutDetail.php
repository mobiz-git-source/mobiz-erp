<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class GoodsOutDetail extends Model
{
    protected $table = 'goods_out_detail';
    protected $fillable = ['id', 'goods_out_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','discounted_taxable','discounted_tax_amt','discounted_amount','store_id','status','product_type','customer_id','in_date','cost_amount','job_activity_id'];
    use HasFactory,SoftDeletes;
    
    public static function create_goods_out_detail($request)
    {
        $request['store_id']=Auth::user()->store_id;
        self::create($request->all());
    }
    public static function update_goods_out_detail($request,$goods_out)
    {
        $request['store_id']=Auth::user()->store_id;
        $goods_out->update($request->all());
    }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('goods_out_detail.store_id',Auth::user()->store_id);
    }
   public function scopeExhange($query)
    {
         return $query->where('product_type',3);
    }
    public function scopeFOC($query)
    {
         return $query->where('product_type',2);
    }
    public function scopeIntwodate($query,$from_date,$to_date)
    {
         return $query->where(function($query)use ($from_date,$to_date) {
                            if ($from_date && $to_date) {
                                $query->whereBetween('goods_out_detail.in_date', [$from_date, $to_date]);
                            }
                             });
    } 
public function scopeIntwodateCreated($query, $from_date, $to_date)
{
    if ($from_date && $to_date) {
        $query->whereDate('goods_out.in_date', '>=', $from_date)
              ->whereDate('goods_out.in_date', '<=', $to_date);
    }

    return $query;
}


public function scopeProducts($query, $value)
{
    if (!empty($value) && $value > 0) {
        $query->where('goods_out_detail.item_id', $value);
    }
    return $query;
}

public function scopeCustomer($query, $value)
{
    if (!empty($value) && $value > 0) {
        $query->where('goods_out_detail.customer_id', $value);
    }
    return $query;
}
    public function scopeTypes($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('goods_out_detail.product_type', $value);
                            }
                             });
    }
      public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
 public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }
    public function master(){
       
       return $this->hasMany('App\Models\GoodsOut','id','goods_out_id');
    }
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
     public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
  }
  public function type(){
        
   return $this->hasMany(ProductType::class,'id','product_type');
}
  public function cust()
{
    return $this->belongsTo(Customer::class, 'customer_id', 'id');
}

public function prodt()
{
    return $this->belongsTo(Product::class, 'item_id', 'id');
}

public function unitRel()
{
    return $this->belongsTo(Unit::class, 'unit', 'id');
}
}
