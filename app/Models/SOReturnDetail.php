<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class SOReturnDetail extends Model
{
    protected $table = 'so_return_detail';
    protected $fillable = ['id', 'goods_out_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','store_id','status',
        // line-wise discount (2026-10-12) - filled by the server, see
        // GoodsOutController::soReturnApplyHeaderFromLines()
        'discounted_taxable','discounted_tax_amt','discounted_amount'];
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
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
     
 public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }
    public function master(){
       
       return $this->hasMany('App\Models\GoodsOutReturn','id','goods_out_id');
    }
     public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }
     public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
  }
   public function returntype(){
        
     return $this->hasMany(ReturnType::class,'id','product_type');
  }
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
   
public function unitData()
{
    return $this->belongsTo(Unit::class, 'unit');
}
}
