<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class GoodsOutChangeDetail extends Model
{
    protected $table = 'goods_out_change_detail';
    use HasFactory,SoftDeletes;
    
    public static function create_van_sales_change_detail($detail,$master)
    {
      $changeDetail=new GoodsOutChangeDetail;
      $changeDetail->goods_out_id=$master->id;
      $changeDetail->customer_id=$master->customer_id;
      $changeDetail->in_date=$master->in_date;
      $changeDetail->in_time=$master->in_time;
      $changeDetail->invoice_no=$master->invoice_no;
      $changeDetail->item_id=$detail->item_id;
      $changeDetail->product_type=3;
      $changeDetail->unit=$detail->unit;
      $changeDetail->convert_qty=0;
      $changeDetail->quantity=$detail->quantity;
      $changeDetail->van_id=$master->van_id;
      $changeDetail->user_id=$master->user_id;
      $changeDetail->store_id=$master->store_id;
      $changeDetail->save();
    }
    public function detail(){
     return $this->hasMany('App\Models\GoodsOutChangeDetail','goods_out_id')
       ->join('products','products.id','=','goods_out_return_detail.item_id')
       ->join('units','units.id','=','goods_out_return_detail.unit')
       ->join('return_type','return_type.id','=','goods_out_return_detail.product_type')
        ->join('taxes','taxes.id','=','products.tax_id')->select('goods_out_return_detail.*','products.*','units.name as unit','taxes.percentage','return_type.name as product_type','goods_out_return_detail.unit as unit_id','goods_out_return_detail.product_type as product_type_id');
      
  }
    public function scopeActive($query)
    {
         return $query->where('goods_out_change_detail.status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('goods_out_change_detail.store_id',Auth::user()->store_id);
    }
    public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function customer(){
       
     return $this->hasMany('App\Models\Customer','id','customer_id');
  }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function product(){
        
     return $this->hasMany(Product::class,'id','item_id')->select('id','code','name','pro_image');
  }
   public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
   public function returntype(){
        
     return $this->hasMany(ProductType::class,'id','product_type');
  }
   
      public function scopeInVan($query)
    {
         return $query->where('in_van',1)->orderBy('id', 'asc');
    }
    public function scopeInVanStock($query)
    {
         return $query->where('in_van','<',2)->orderBy('id', 'asc');
    }
    
   
}
