<?php

namespace App\Mobile\Models;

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
    
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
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
         return $query->where('in_van',0)->orderBy('id', 'asc');
    }
    public function scopeInVanStock($query)
    {
         return $query->where('in_van','<',2)->orderBy('id', 'asc');
    }
     public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
   
}
