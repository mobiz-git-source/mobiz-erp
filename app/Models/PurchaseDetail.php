<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class PurchaseDetail extends Model
{
    protected $table = 'purchase_detail';
    protected $fillable = ['id', 'purchase_id','item_id','quantity','unit','convert_qty','rate','prodiscount','taxable','tax_amt','mrp','amount','store_id','user_id',
    'supplier_id','status','product_type','grn_id','grn_detail_id','product_description','job_activity_id','currency_id','exchange_rate',
    'discounted_taxable','discounted_tax_amt','discounted_amount'];
    use HasFactory,SoftDeletes;
   
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
    public function product(){
        
     return $this->hasMany(Product::class,'id','item_id');
  }
  public function units(){
        
     return $this->hasMany(Unit::class,'id','unit');
  }

   public function master(){
       
       return $this->hasMany('App\Models\Purchase','id','purchase_id');
    }


  public function customer(){
       
       return $this->hasMany('App\Models\Supplier','id','supplier_id');
    }

  public function supplier(){
       
       return $this->hasMany('App\Models\Supplier','id','supplier_id');
    }

    public function scopeProducts($query, $value)
{
    if (!empty($value) && $value > 0) {
        $query->where('purchase_detail.item_id', $value);
    }
    return $query;
}

public function scopeCustomer($query, $value)
{
    if (!empty($value) && $value > 0) {
        $query->where('purchase_detail.supplier_id', $value);
    }
    return $query;
}
 public function user(){
       
       return $this->hasMany('App\Models\User','id','user_id');
    }
      public function item(){
        
     return $this->belongsTo(Product::class,'item_id');
  }
   public function unitData()
    {
        return $this->belongsTo(Unit::class, 'unit');
    }
     public function grn()
    {
        return $this->belongsTo(PurchaseGrn::class, 'grn_id');
    }
}
