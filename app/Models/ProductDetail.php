<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductDetail extends Model
{
    protected $table = 'product_detail';
    // protected $fillable = ['id','barcode', 'product_id','unit','qty','discount','op_stock','price','base_unit'];
    protected $fillable = ['id','barcode', 'product_id','unit','qty','minimum_rate','op_stock','price','base_unit',
                            'ProductUnitId','stock_in','stock_out','return_price','convert_qty','store_id','active','is_sellable'];
    use HasFactory,SoftDeletes;
   
    public function warehouseStockTransactions()
    {
        return $this->hasMany(WarehouseStockTransaction::class, 'item_id', 'product_id');
    }
    public function StockTransactions()
{
    return $this->hasMany(StockTransaction::class, 'item_id', 'product_id');
              
}
    public function scopeStore($query)
    {
         return $query->where('product_detail.store_id',Auth::user()->store_id);
    }
   public function units(){
        
          return $this->hasMany(Unit::class,'id','unit');
       }
       public static function getProductDetails($id)
       {
           return self::with('unit')->where('product_id', $id)->get();
       }   
       
       public function product() {
    return $this->belongsTo(Product::class, 'product_id');
}
public function unit()
{
    return $this->belongsTo(Unit::class, 'unit', 'id');
}


    public function unitDetail()
    {
        return $this->belongsTo(Unit::class, 'unit'); 
    }


}
