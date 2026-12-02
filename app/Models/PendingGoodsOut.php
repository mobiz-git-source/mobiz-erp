<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PendingGoodsOut extends Model
{
    protected $table = 'pending_goods_out';
    protected $fillable = ['id', 'customer_id','bill_mode','in_date','in_time','invoice_no','delivery_no','other_charge','discount','total','total_tax','grand_total','receipt','balance','order_type','if_vat','van_id','user_id','store_id','status'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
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
    public function detail(){
        return $this->hasMany('App\Models\PendingGoodsOutDetail','goods_out_id')
          ->join('products','products.id','=','pending_goods_out_detail.item_id')
            ->join('units','units.id','=','pending_goods_out_detail.unit')
            ->join('product_type','product_type.id','=','pending_goods_out_detail.product_type')
           ->join('taxes','taxes.id','=','products.tax_id')->select('pending_goods_out_detail.*','units.name as unit','products.*','taxes.percentage','product_type.name as product_type','product_type.id as product_type_id');
         
     }
     public function customer(){
       
       return $this->hasMany('App\Models\Customer','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function scopePendingSchedule($query)
    {
         return $query->where('so_to_sale',1);
    }
    
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }
    public function scopePendingPicklist($query)
    {
         return $query->where('pick_list',1);
    }
    public function scopePendingInvoice($query)
    {
         return $query->where('pick_list',2);
    }
    public function scopeDriver($query,$value)
    {
      return $query->where('driver_id',$value);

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
}
