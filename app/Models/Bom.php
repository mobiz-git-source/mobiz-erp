<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class Bom extends Model
{
    protected $table = 'bom_master';
    protected $fillable = ['id', 'in_date','in_time','invoice_no','product_id','unit','quantity','work_center','user_id','store_id','production_area'];
    use HasFactory,SoftDeletes;
    protected $dateFormat = 'Y-m-d';
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function detail(){
        return $this->hasMany('App\Models\BomDetail','bom_master')
          ->join('products','products.id','=','bom_detail.bom_product_id')
            ->join('units','units.id','=','bom_detail.bom_unit')
           ->join('taxes','taxes.id','=','products.tax_id')->select('bom_detail.*','units.name as unit','products.*','taxes.percentage');
         
     }
     public function bydetail(){
      return $this->hasMany('App\Models\ByProductDetail','bom_master')
        ->join('products','products.id','=','bom_by_product_detail.by_product_id')
          ->join('units','units.id','=','bom_by_product_detail.by_unit')
         ->join('taxes','taxes.id','=','products.tax_id')->select('bom_by_product_detail.*','units.name as unit','products.*','taxes.percentage');
       
   }
   public function details()
   {
       return $this->hasMany(BomDetail::class, 'bom_master', 'id');
   }
   public function bomdetail()
{
    return $this->hasMany(BomDetail::class, 'bom_master');
}
 
   public function bydetails()
 {
     return $this->hasMany(ByProductDetail::class,'id', 'bom_master');
 }
 
//  public function workCenters()
//  {
//      return $this->belongsTo(WorkCenter::class, 'id','work_center');
//  }
public function workCenters()
{
    return $this->belongsTo(WorkCenter::class, 'work_center', 'id');
}
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    
    public function scopeUser($query,$value)
    {
      return $query->where('user_id',$value);

    }

    public function scopeWithUser($query,$value)
    {
      return $query->where(function($query)use ($value) {
        if ($value) {
            $query->where('user_id', $value);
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
  
   public function user(){
     
     return $this->hasMany(User::class,'id','user_id');
  }
  public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    public function products(){
     
      return $this->hasMany(Product::class,'id','product_id');
   }
   public function workCenter(){
       
    return $this->hasMany(WorkCenter::class,'id','work_center');
  }

    public function productionarea()
    {
        return $this->belongsTo(Warehouse::class, 'production_area');
    }
 
}
