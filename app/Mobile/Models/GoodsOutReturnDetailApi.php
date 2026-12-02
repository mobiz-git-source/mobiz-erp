<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class GoodsOutReturnDetailApi extends Model
{
    protected $table = 'goods_out_return_detail';
    protected $fillable = ['id', 'goods_out_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','store_id','status'];
    use HasFactory,SoftDeletes;
    
    public static function create_goods_out_return_detail($request)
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
        
     return $this->hasMany(ReturnType::class,'id','product_type');
  }
    // public function detail(){
    //     return $this->hasMany('App\Mobile\Models\Product','id','item_id')
    //     //   ->join('products','products.id','=','goods_out_return_detail.item_id')
    //       ->join('units','units.id','=','goods_out_return_detail.unit')
    //       ->join('product_type','product_type.id','=','goods_out_return_detail.product_type')
    //       ->select('products.','units.name as unit','product_type.name as product_type');
         
    //  }
      public function scopeInVan($query)
    {
         return $query->where('in_van',0)->orderBy('id', 'asc');
    }
    public function scopeInVanStock($query)
    {
     return $query->whereIn('in_van', [0, 1])->orderBy('id', 'asc');

    }
     public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
   
}
