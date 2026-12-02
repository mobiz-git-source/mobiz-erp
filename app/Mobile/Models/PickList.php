<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PickList extends Model
{
    protected $table = 'pick_list';
    protected $fillable =  ['id', 'customer_id','in_date','in_time','invoice_no'.'bill_mode','van_id','user_id','store_id','status','picking_status'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    
    
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Mobile\Models\PickListDetail','goods_out_id')
          ->join('products','products.id','=','pick_list_detail.item_id')
            ->join('units','units.id','=','pick_list_detail.unit')
           ->select('pick_list_detail.*','units.name as unit','products.*')->orderBy('pick_list_detail.id');
         
     }
     public function customer(){
       
       return $this->hasMany('App\Mobile\Models\Customer','id','customer_id');
    }
    public function scopeStore($query)
    {
         return $query->where('pick_list.store_id',Auth::user()->store_id);
    }
    public function scopeLoadingPending($query)
    {
         return $query->where('delivery_loading',0);
    }
    public function scopeLoadingComplete($query)
    {
         return $query->where('delivery_loading',1);
    }
//     public function scopeUser($query,$value)
//     {
//       return $query->where('user_id',$value);

//     }
    public function scopeUser($query,$value)
    {    return $query->where(function($query)use ($value) {
       if ($value>0) {
           $query->where('user_id', $value);
       }
        });
    }
    // public function scopeDriver($query,$value)
    // {
    //   return $query->where('driver_id',$value);

    // }
    
    public function scopeDriver($query,$value)
    {
      
          return $query->where(function($query)use ($value) {
                            if ($value) {
                                $query->where('driver_id', $value);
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


 public function picklistdetail()
{
    return $this->hasMany(PickListDetail::class, 'goods_out_id', 'id')
                ->select(
                    'pick_list_detail.id',
                    'pick_list_detail.goods_out_id',
                    'pick_list_detail.customer_id',
                    'pick_list_detail.so_id',
                    'pick_list_detail.so_detail_id',
                    'pick_list_detail.item_id',
                    'pick_list_detail.unit',
                    'pick_list_detail.quantity',
                    'pick_list_detail.driver_id',
                    'pick_list_detail.van_id',
                    'pick_list_detail.user_id',
                    'pick_list_detail.store_id',
                    'pick_list_detail.status'
                )
                ->orderBy('pick_list_detail.id', 'asc');
}

}
