<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Mobile\Models\Tax;
use DB;
class Product extends Model
{
    protected $table = 'products';
    protected $fillable = ['id', 'name','pro_image','category_id','sub_category_id','tax_id','tax_percentage','tax_inclusive','price','base_unit_id','base_unit_qty','base_unit_discount','base_unit_op_stock','second_unit_price','second_unit_id','second_unit_qty','second_unit_discount','second_unit_op_stock','third_unit_price','third_unit_id','third_unit_qty','third_unit_discount','third_unit_op_stock','fourth_unit_price','fourth_unit_id','fourth_unit_qty','fourth_unit_discount','is_multiple_unit','fourth_unit_op_stock','description','product_qty','store_id','status','product_type'];
    use HasFactory,SoftDeletes;
   
    public function stockTransactions(){
        
return $this->hasMany(StockTransaction::class,'item_id')->select('unit','in_qty');//,'stock_transactions','item_id','unit')->withPivot('in_qty','out_qty');
    //return $this->belogsToMany(Unit::class,'stock_transactions');
   
 }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeDeactive($query)
    {
         return $query->where('status',0)->orderBy('id', 'asc');
    }
    public function scopeStockOut($query)
    {
         return $query->where('product_qty',0)->orderBy('id', 'asc');
    }
    public function scopeStore($query,$store_id)
    {
         return $query->where('store_id',$store_id)->where('product_type','Finished')->where('status',1); 
    }
    public function category(){
        
        return $this->hasMany(Category::class,'id','category_id');
     }
     public function tax(){
        
        return $this->hasMany(Tax::class,'id','tax_id');
     }
    
       public function units(){
        
          return $this->hasMany(Unit::class,'id','product_id');
       }
          public function productDetail(){
        
   return $this->hasMany(ProductDetail::class, 'product_id')->select([
      
      'product_detail.product_id',
      'product_detail.unit',
      'units.id',
      'units.id as unit',
      'product_detail.qty as qty',
      'units.name as name',
      'units.name as unit_name',
      'product_detail.price',
      'product_detail.minimum_rate as min_price',
      'product_detail.return_price',
      'product_detail.convert_qty',
      'product_detail.active',
      'product_detail.is_sellable',
       \DB::raw('0 as op_stock'),
        \DB::raw('0 as stock'),
      // \DB::raw('(product_detail.stock_in - product_detail.stock_out) as stock')
  ])->join('units', 'units.id', '=', 'product_detail.unit')
  ->orderBy('product_detail.id', 'ASC');
 }
 public function priceGroups()
 {
     return $this->belongsToMany(PriceGroup::class, 'price_group_product')->withPivot('rate', 'min_rate');
 }
public function productDetails()
{
    return $this->hasMany(ProductDetail::class, 'product_id');
}

public function fullunit()
{
    return $this->hasMany(ProductDetail::class, 'product_id', 'id');
}

 public function boms()
 {
     return $this->hasMany(Bom::class, 'product_id');
 }

   public function baseunit(){
        
        return $this->belongsTo(Unit::class,'base_unit_id');
 }

 // In Product.php model

public function productType()
{
    return $this->belongsTo(ProductType::class, 'product_type', 'id');
}

}
