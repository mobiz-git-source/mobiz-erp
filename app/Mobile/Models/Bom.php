<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bom extends Model
{
    protected $table = 'bom_master';
    protected $fillable = ['id', 'in_date','in_time','invoice_no','product_id','unit','quantity','work_center','user_id','store_id'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    
    // Clean detail relationship without joins
    public function detail()
    {
        return $this->hasMany(BomDetail::class, 'bom_master');
    }
    
    // Clean bydetail relationship without joins  
    public function bydetail()
    {
        return $this->hasMany(ByProductDetail::class, 'bom_master');
    }
    
    // New relationships for eager loading
    public function detailWithProduct()
    {
        return $this->hasMany(BomDetail::class, 'bom_master')
            ->join('products', 'products.id', '=', 'bom_detail.bom_product_id')
            ->join('units', 'units.id', '=', 'bom_detail.bom_unit')
            ->select(
                'bom_detail.*',
                'units.name as unit_name',
                'products.name as product_name'
            );
    }
    
    public function bydetailWithProduct()
    {
        return $this->hasMany(ByProductDetail::class, 'bom_master')
            ->join('products', 'products.id', '=', 'bom_by_product_detail.by_product_id')
            ->join('units', 'units.id', '=', 'bom_by_product_detail.by_unit')
            ->select(
                'bom_by_product_detail.*',
                'units.name as unit_name', 
                'products.name as product_name'
            );
    }
    
    public function workCenter()
    {
        return $this->belongsTo(WorkCenter::class, 'work_center', 'id');
    }
    
    public function scopeStore($query)
    {
         return $query->where('store_id', Auth::user()->store_id);
    }
    
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    public function products(){
     
      return $this->hasMany(Product::class,'id','product_id');
   }
  //  public function workCenter(){
       
  //   return $this->hasMany(WorkCenter::class,'id','work_center');
  // }
 
}
